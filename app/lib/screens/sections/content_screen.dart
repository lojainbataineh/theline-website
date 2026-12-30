import 'package:material_ui/material_ui.dart';

import '../../api/api_client.dart';
import '../../l10n.dart';
import '../../state/app_state.dart';
import '../../theme.dart';
import '../../widgets/common.dart';
import '../../widgets/list_states.dart';
import '../../widgets/powered_by.dart';
import 'settings_screen.dart';

/// «محتوى الموقع» (owner only): the site's pages whose texts the shop writes. Each opens the web admin's page as a
/// form (settings groups content_*); an empty box keeps the site's own wording. «الشروط والأحكام» opens its own editor.
class SiteContentScreen extends StatelessWidget {
  const SiteContentScreen({super.key});

  static const pages = [
    ('header', Icons.menu),
    ('home', Icons.home_outlined),
    ('about', Icons.info_outline),
    ('branches', Icons.place_outlined),
    ('footer', Icons.vertical_align_bottom),
    ('legal', Icons.gavel_outlined),
  ];

  static void open(BuildContext context, String group) {
    final Widget screen = group == 'legal'
        ? const LegalScreen()
        : SettingsScreen(
            group: 'content_$group',
            title: tr(context, 'cg_$group'),
            fields: contentFields[group]!,
          );
    Navigator.push(context, MaterialPageRoute<void>(builder: (_) => screen));
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: Text(tr(context, 'sec_content'))),
    body: ListView(
      padding: const EdgeInsets.fromLTRB(14, 4, 14, 20),
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(4, 4, 4, 12),
          child: Text(
            tr(context, 'card_content_hint'),
            style: const TextStyle(color: Brand.ash, fontSize: 15),
          ),
        ),
        for (final (group, icon) in pages)
          AdminCard(
            icon: icon,
            title: tr(context, 'cg_$group'),
            subtitle: group == 'about' ? tr(context, 'card_about_hint') : null,
            onTap: () => open(context, group),
          ),
        const PoweredBy(),
      ],
    ),
  );
}

/// One card of the admin tab and its sub-pages: an icon, a big title, an optional line under it and the arrow.
class AdminCard extends StatelessWidget {
  const AdminCard({
    super.key,
    required this.icon,
    required this.title,
    this.subtitle,
    required this.onTap,
  });

  final IconData icon;
  final String title;
  final String? subtitle;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) => Card(
    margin: const EdgeInsets.only(bottom: 12),
    child: ListTile(
      contentPadding: const EdgeInsetsDirectional.fromSTEB(16, 10, 10, 10),
      onTap: onTap,
      leading: Icon(icon, color: Brand.orange, size: 32),
      title: Text(
        title,
        style: const TextStyle(fontSize: 19, fontWeight: FontWeight.w900),
      ),
      subtitle: subtitle == null
          ? null
          : Padding(
              padding: const EdgeInsets.only(top: 4),
              child: Text(
                subtitle!,
                style: const TextStyle(color: Brand.ash, fontSize: 14.5),
              ),
            ),
      trailing: Icon(
        Directionality.of(context) == TextDirection.rtl
            ? Icons.chevron_left
            : Icons.chevron_right,
        color: Brand.ash,
      ),
    ),
  );
}

/// «الشروط والأحكام»: the terms, privacy and cancellation-and-refund texts as the site shows them now, in Arabic and English. "## " starts a
/// section, "- " a point. A box sent back as the automatic text stays automatic on the site (it keeps following
/// the shop's settings); «رجّع النص التلقائي» puts it back. One save button at the bottom.
class LegalScreen extends StatefulWidget {
  const LegalScreen({super.key});

  @override
  State<LegalScreen> createState() => _LegalScreenState();
}

class _LegalScreenState extends State<LegalScreen> {
  static const _keys = [
    'content.legal.terms.ar',
    'content.legal.terms.en',
    'content.legal.privacy.ar',
    'content.legal.privacy.en',
    'content.legal.refunds.ar',
    'content.legal.refunds.en',
  ];

  final Map<String, TextEditingController> _text = {
    for (final k in _keys) k: TextEditingController(),
  };
  Map<String, dynamic> _defaults = {};
  bool _loaded = false;
  bool _saving = false;
  String? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    for (final c in _text.values) {
      c.dispose();
    }
    super.dispose();
  }

  Future<void> _load() async {
    try {
      final body = await AppScope.read(context).api
          .getJson('/settings/content_legal');
      if (!mounted) return;
      final data = (body['data'] as Map).cast<String, dynamic>();
      setState(() {
        _defaults = (body['defaults'] as Map?)?.cast<String, dynamic>() ?? {};
        for (final key in _keys) {
          final own = readPath(data, key) as String?;
          _text[key]!.text = (own == null || own.isEmpty)
              ? '${_defaults[key] ?? ''}'
              : own;
        }
        _loaded = true;
        _error = null;
      });
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    }
  }

  Future<void> _save() async {
    final data = <String, dynamic>{};
    for (final key in _keys) {
      writePath(data, key, _text[key]!.text);
    }
    setState(() => _saving = true);
    try {
      await AppScope.read(context).api
          .sendJson('PUT', '/settings/content_legal', data);
      if (mounted) toast(context, tr(context, 'saved'));
      await _load();
    } on ApiException catch (e) {
      if (mounted) toast(context, e.message);
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  Widget _box(String key, String label, bool ltr) => Padding(
    padding: const EdgeInsets.only(bottom: 12),
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Row(
          children: [
            Expanded(
              child: Text(
                label,
                style: const TextStyle(
                  fontSize: 16.5,
                  fontWeight: FontWeight.w800,
                ),
              ),
            ),
            TextButton(
              onPressed: _saving
                  ? null
                  : () => setState(
                      () => _text[key]!.text = '${_defaults[key] ?? ''}',
                    ),
              child: Text(tr(context, 'legal_reset')),
            ),
          ],
        ),
        TextField(
          controller: _text[key],
          minLines: 8,
          maxLines: 18,
          maxLength: 20000,
          enabled: !_saving,
          textDirection: ltr ? TextDirection.ltr : TextDirection.rtl,
          style: const TextStyle(fontSize: 14.5, height: 1.5),
        ),
      ],
    ),
  );

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: Text(tr(context, 'cg_legal'))),
    bottomNavigationBar: !_loaded
        ? null
        : SafeArea(
            child: Padding(
              padding: const EdgeInsets.fromLTRB(16, 8, 16, 12),
              child: FilledButton(
                onPressed: _saving ? null : _save,
                style: FilledButton.styleFrom(
                  minimumSize: const Size.fromHeight(56),
                ),
                child: _saving
                    ? const SizedBox(
                        width: 22,
                        height: 22,
                        child: CircularProgressIndicator(strokeWidth: 2.5),
                      )
                    : Text(
                        tr(context, 'save'),
                        style: const TextStyle(
                          fontSize: 17,
                          fontWeight: FontWeight.w800,
                        ),
                      ),
              ),
            ),
          ),
    body: !_loaded
        ? (_error != null
              ? ErrorState(message: _error!, onRetry: _load)
              : const Center(child: CircularProgressIndicator()))
        : ListView(
            padding: const EdgeInsets.fromLTRB(14, 8, 14, 20),
            children: [
              Text(
                tr(context, 'legal_help'),
                style: const TextStyle(color: Brand.ash, fontSize: 14.5),
              ),
              const SizedBox(height: 14),
              Text(
                tr(context, 'legal_terms'),
                style: const TextStyle(
                  fontSize: 19,
                  fontWeight: FontWeight.w900,
                ),
              ),
              const SizedBox(height: 6),
              _box('content.legal.terms.ar', tr(context, 'in_ar'), false),
              _box('content.legal.terms.en', tr(context, 'in_en'), true),
              Text(
                tr(context, 'legal_privacy'),
                style: const TextStyle(
                  fontSize: 19,
                  fontWeight: FontWeight.w900,
                ),
              ),
              const SizedBox(height: 6),
              _box('content.legal.privacy.ar', tr(context, 'in_ar'), false),
              _box('content.legal.privacy.en', tr(context, 'in_en'), true),
              Text(
                tr(context, 'legal_refunds'),
                style: const TextStyle(
                  fontSize: 19,
                  fontWeight: FontWeight.w900,
                ),
              ),
              const SizedBox(height: 6),
              _box('content.legal.refunds.ar', tr(context, 'in_ar'), false),
              _box('content.legal.refunds.en', tr(context, 'in_en'), true),
              const PoweredBy(),
            ],
          ),
  );
}
