import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../api/api_client.dart';
import '../../l10n.dart';
import '../../state/app_state.dart';
import '../../theme.dart';
import '../../widgets/common.dart';
import 'orders_screen.dart';
import 'paged_list.dart';

/// Messages from the site's contact form: unread first in bold, open to read (marks it read), reply by phone,
/// WhatsApp or email, delete.
class MessagesScreen extends StatefulWidget {
  const MessagesScreen({super.key});

  @override
  State<MessagesScreen> createState() => _MessagesScreenState();
}

class _MessagesScreenState extends State<MessagesScreen> {
  final _list = GlobalKey<PagedJsonListState>();
  bool _unreadOnly = false;
  int _unread = 0;

  Future<void> _open(Map<String, dynamic> message) async {
    final api = AppScope.read(context).api;
    if (message['read'] != true) {
      try {
        await api.sendJson('POST', '/contact-messages/${message['id']}/read');
        message['read'] = true;
        if (mounted) setState(() => _unread = (_unread - 1).clamp(0, 1 << 30));
      } on ApiException catch (_) {}
    }
    if (!mounted) return;
    final delete = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      builder: (context) => _MessageSheet(message: message),
    );
    if (delete != true || !mounted) return;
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
        await api.sendJson('DELETE', '/contact-messages/${message['id']}');
        if (mounted) toast(context, tr(context, 'deleted'));
        _list.currentState?.reload();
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
      query: {if (_unreadOnly) 'unread': 1},
      emptyIcon: Icons.mark_email_read_outlined,
      emptyText: tr(context, 'no_messages'),
      emptyHint: tr(context, 'no_messages_hint'),
      onLoaded: (body) => setState(() => _unread = body['unread'] ?? 0),
      header: Padding(
        padding: const EdgeInsets.only(bottom: 8),
        child: Row(
          children: [
            ChoiceChip(label: Text(tr(context, 'all')), selected: !_unreadOnly, onSelected: (_) => setState(() => _unreadOnly = false)),
            const SizedBox(width: 6),
            ChoiceChip(
              label: Text('${tr(context, 'unread')} ($_unread)'),
              selected: _unreadOnly,
              onSelected: (_) => setState(() => _unreadOnly = true),
            ),
          ],
        ),
      ),
      itemBuilder: (context, row, _) {
        final unread = row['read'] != true;
        final at = DateTime.tryParse(row['created_at'] ?? '')?.toLocal();

        return Card(
          margin: const EdgeInsets.only(bottom: 8),
          child: ListTile(
            onTap: () => _open(row),
            leading: Icon(unread ? Icons.mark_email_unread : Icons.drafts_outlined, color: unread ? Brand.orange : Brand.ash),
            title: Text(row['name'] ?? '', style: TextStyle(fontWeight: unread ? FontWeight.w900 : FontWeight.w600)),
            subtitle: Text(
              row['message'] ?? '',
              maxLines: 2,
              overflow: TextOverflow.ellipsis,
              style: const TextStyle(color: Brand.ash),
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

class _MessageSheet extends StatelessWidget {
  const _MessageSheet({required this.message});

  final Map<String, dynamic> message;

  @override
  Widget build(BuildContext context) {
    final phone = (message['phone'] as String? ?? '').trim();
    final email = (message['email'] as String? ?? '').trim();
    final whatsapp = phone.startsWith('0') ? '962${phone.substring(1)}' : phone;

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
            const SizedBox(height: 14),
            Flexible(
              child: SingleChildScrollView(
                child: SelectableText(message['message'] ?? '', style: const TextStyle(fontSize: 16, height: 1.5)),
              ),
            ),
            const SizedBox(height: 16),
            Wrap(
              spacing: 8,
              runSpacing: 8,
              children: [
                if (phone.isNotEmpty)
                  OutlinedButton.icon(
                    onPressed: () => launchUrl(Uri.parse('tel:$phone')),
                    icon: const Icon(Icons.phone),
                    label: Text(tr(context, 'call')),
                  ),
                if (phone.isNotEmpty)
                  OutlinedButton.icon(
                    onPressed: () => launchUrl(Uri.parse('https://wa.me/$whatsapp'), mode: LaunchMode.externalApplication),
                    icon: const Icon(Icons.chat),
                    label: const Text('WhatsApp'),
                  ),
                if (email.isNotEmpty)
                  OutlinedButton.icon(
                    onPressed: () => launchUrl(Uri.parse('mailto:$email')),
                    icon: const Icon(Icons.email_outlined),
                    label: Text(tr(context, 'email')),
                  ),
                TextButton.icon(
                  onPressed: () => Navigator.pop(context, true),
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
