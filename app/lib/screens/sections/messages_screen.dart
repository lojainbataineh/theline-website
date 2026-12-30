import 'dart:async';

import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../api/api_client.dart';
import '../../l10n.dart';
import '../../state/app_state.dart';
import '../../theme.dart';
import '../../widgets/common.dart';
import 'orders_screen.dart';
import 'paged_list.dart';

/// Messages from the site's contact form. The server lists them unread first (bold), then the read ones, then the
/// replied ones last. Opening a message marks it read. «رد واتساب» and «رد إيميل» open WhatsApp or the phone's mail
/// app with the links the server made (wa.me with a greeting, mailto: with the subject): the owner writes and sends
/// there, the app sends nothing. Back in the app it asks «هل تم الرد؟» and marks the message replied only on yes.
class MessagesScreen extends StatefulWidget {
  const MessagesScreen({super.key});

  @override
  State<MessagesScreen> createState() => _MessagesScreenState();
}

/// What the message sheet asks the list to do when it closes.
enum MessageAction { delete, replyWhatsapp, replyEmail }

/// The reply link of a message for one way, or null when the message has no phone (WhatsApp) or no email.
String? replyLink(Map<String, dynamic> message, MessageAction action) {
  final link = switch (action) {
    MessageAction.replyWhatsapp => message['whatsapp_url'],
    MessageAction.replyEmail => message['mailto_url'],
    MessageAction.delete => null,
  };
  return link is String && link.isNotEmpty ? link : null;
}

class _MessagesScreenState extends State<MessagesScreen> {
  static const _tabs = ['all', 'unread', 'replied'];

  final _list = GlobalKey<PagedJsonListState>();
  String _tab = 'all';
  int _unread = 0;
  int _replied = 0;

  void _refreshBadge() => unawaited(AppScope.read(context).refreshCounts());

  Future<void> _open(Map<String, dynamic> message) async {
    final api = AppScope.read(context).api;
    if (message['read'] != true) {
      try {
        await api.sendJson('POST', '/contact-messages/${message['id']}/read');
        message['read'] = true;
        if (mounted) setState(() => _unread = (_unread - 1).clamp(0, 1 << 30));
        if (mounted) _refreshBadge();
      } on ApiException catch (_) {}
    }
    if (!mounted) return;
    final action = await showModalBottomSheet<MessageAction>(
      context: context,
      isScrollControlled: true,
      builder: (context) => MessageSheet(message: message),
    );
    if (action == null || !mounted) return;
    if (action == MessageAction.delete) {
      await _delete(message);
    } else {
      await _reply(message, action);
    }
  }

  /// Opens WhatsApp or the mail app, then asks whether the reply was sent. Only a yes marks the message replied.
  Future<void> _reply(Map<String, dynamic> message, MessageAction action) async {
    final link = replyLink(message, action);
    if (link == null) return;
    var opened = false;
    try {
      opened = await launchUrl(Uri.parse(link), mode: LaunchMode.externalApplication);
    } catch (_) {
      opened = false;
    }
    if (!mounted) return;
    if (!opened) {
      toast(context, tr(context, 'msg_no_app'));
      return;
    }
    final yes = await showDialog<bool>(
      context: context,
      barrierDismissible: false,
      builder: (context) => AlertDialog(
        title: Text(tr(context, 'msg_replied_q')),
        content: Text(tr(context, 'msg_replied_q_hint')),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context, false), child: Text(tr(context, 'msg_replied_no'))),
          FilledButton(onPressed: () => Navigator.pop(context, true), child: Text(tr(context, 'msg_replied_yes'))),
        ],
      ),
    );
    if (yes != true || !mounted) return;
    try {
      await AppScope.read(context).api.sendJson('POST', '/contact-messages/${message['id']}/replied', {
        'via': action == MessageAction.replyWhatsapp ? 'whatsapp' : 'email',
      });
      if (!mounted) return;
      toast(context, tr(context, 'msg_replied_toast'));
      _list.currentState?.reload();
      _refreshBadge();
    } on ApiException catch (e) {
      if (mounted) toast(context, e.message);
    }
  }

  Future<void> _delete(Map<String, dynamic> message) async {
    final sure = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: Text(tr(context, 'message_delete_q')),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context, false), child: Text(tr(context, 'back'))),
          FilledButton(onPressed: () => Navigator.pop(context, true), child: Text(tr(context, 'delete'))),
        ],
      ),
    );
    if (sure == true && mounted) {
      try {
        await AppScope.read(context).api.sendJson('DELETE', '/contact-messages/${message['id']}');
        if (mounted) toast(context, tr(context, 'deleted'));
        _list.currentState?.reload();
        if (mounted) _refreshBadge();
      } on ApiException catch (e) {
        if (mounted) toast(context, e.message);
      }
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: Text(tr(context, 'sec_messages'))),
    body: PagedJsonList(
      key: _list,
      path: '/contact-messages',
      query: {if (_tab == 'unread') 'unread': 1, if (_tab == 'replied') 'replied': 1},
      emptyIcon: Icons.mark_email_read_outlined,
      emptyText: tr(context, 'no_messages'),
      emptyHint: tr(context, 'no_messages_hint'),
      onLoaded: (body) => setState(() {
        _unread = (body['unread'] as num?)?.toInt() ?? 0;
        _replied = (body['replied'] as num?)?.toInt() ?? 0;
      }),
      header: Padding(
        padding: const EdgeInsets.only(bottom: 8),
        child: Wrap(
          spacing: 6,
          runSpacing: 6,
          children: [
            for (final tab in _tabs)
              ChoiceChip(
                label: Text(switch (tab) {
                  'unread' => '${tr(context, 'unread')} ($_unread)',
                  'replied' => '${tr(context, 'msg_replied')} ($_replied)',
                  _ => tr(context, 'all'),
                }),
                selected: _tab == tab,
                onSelected: (_) => setState(() => _tab = tab),
              ),
          ],
        ),
      ),
      itemBuilder: (context, row, _) {
        final unread = row['read'] != true;
        final replied = row['replied'] == true;
        final at = DateTime.tryParse(row['created_at'] ?? '')?.toLocal();

        return Card(
          margin: const EdgeInsets.only(bottom: 8),
          child: ListTile(
            onTap: () => _open(row),
            leading: Icon(
              replied
                  ? Icons.mark_email_read
                  : unread
                  ? Icons.mark_email_unread
                  : Icons.drafts_outlined,
              color: replied
                  ? Brand.green
                  : unread
                  ? Brand.orange
                  : Brand.ash,
            ),
            title: Text(row['name'] ?? '', style: TextStyle(fontWeight: unread ? FontWeight.w900 : FontWeight.w600)),
            subtitle: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  row['message'] ?? '',
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(color: Brand.ash),
                ),
                if (replied)
                  Padding(
                    padding: const EdgeInsets.only(top: 4),
                    child: Chip2(tr(context, 'msg_replied'), color: Brand.green),
                  ),
              ],
            ),
            trailing: Text(
              '${day(at)}\n${clock(at)}',
              textAlign: TextAlign.end,
              style: const TextStyle(color: Brand.ash, fontSize: 12),
            ),
          ),
        );
      },
    ),
  );
}

/// One message, opened: the customer's words, then the reply buttons. «رد واتساب» shows only with a phone and
/// «رد إيميل» only with an email.
class MessageSheet extends StatelessWidget {
  const MessageSheet({super.key, required this.message});

  final Map<String, dynamic> message;

  @override
  Widget build(BuildContext context) {
    final phone = (message['phone'] as String? ?? '').trim();
    final email = (message['email'] as String? ?? '').trim();
    final whatsapp = replyLink(message, MessageAction.replyWhatsapp);
    final mail = replyLink(message, MessageAction.replyEmail);
    final via = message['replied'] == true ? message['replied_via'] : null;

    return SafeArea(
      child: Padding(
        padding: const EdgeInsets.fromLTRB(20, 16, 20, 20),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(message['name'] ?? '', style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w900)),
            const SizedBox(height: 4),
            Text(
              [phone, email].where((s) => s.isNotEmpty).join(' · '),
              textDirection: TextDirection.ltr,
              textAlign: TextAlign.end,
              style: const TextStyle(color: Brand.ash),
            ),
            if (via != null)
              Padding(
                padding: const EdgeInsets.only(top: 8),
                child: Align(
                  alignment: AlignmentDirectional.centerStart,
                  child: Chip2(tr(context, via == 'email' ? 'msg_replied_via_email' : 'msg_replied_via_whatsapp'), color: Brand.green),
                ),
              ),
            const SizedBox(height: 14),
            Flexible(
              child: SingleChildScrollView(
                child: SelectableText(message['message'] ?? '', style: const TextStyle(fontSize: 16, height: 1.5)),
              ),
            ),
            const SizedBox(height: 16),
            if (whatsapp != null)
              Padding(
                padding: const EdgeInsets.only(bottom: 8),
                child: FilledButton.icon(
                  key: const Key('reply-whatsapp'),
                  onPressed: () => Navigator.pop(context, MessageAction.replyWhatsapp),
                  style: FilledButton.styleFrom(backgroundColor: Brand.green, minimumSize: const Size.fromHeight(50)),
                  icon: const Icon(Icons.chat),
                  label: Text(tr(context, 'msg_reply_whatsapp')),
                ),
              ),
            if (mail != null)
              Padding(
                padding: const EdgeInsets.only(bottom: 8),
                child: FilledButton.icon(
                  key: const Key('reply-email'),
                  onPressed: () => Navigator.pop(context, MessageAction.replyEmail),
                  style: FilledButton.styleFrom(minimumSize: const Size.fromHeight(50)),
                  icon: const Icon(Icons.email_outlined),
                  label: Text(tr(context, 'msg_reply_email')),
                ),
              ),
            Row(
              children: [
                if (phone.isNotEmpty)
                  OutlinedButton.icon(
                    onPressed: () => launchUrl(Uri.parse('tel:$phone')),
                    icon: const Icon(Icons.phone),
                    label: Text(tr(context, 'call')),
                  ),
                const Spacer(),
                TextButton.icon(
                  onPressed: () => Navigator.pop(context, MessageAction.delete),
                  icon: const Icon(Icons.delete_outline, color: Brand.red),
                  label: Text(tr(context, 'delete'), style: const TextStyle(color: Brand.red)),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}
