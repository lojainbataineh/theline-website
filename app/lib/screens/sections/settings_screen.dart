import 'package:flutter/services.dart';
import 'package:material_ui/material_ui.dart';

import '../../api/api_client.dart';
import '../../l10n.dart';
import '../../state/app_state.dart';
import '../../theme.dart';
import '../../widgets/common.dart';
import '../../widgets/list_states.dart';
import '../../widgets/powered_by.dart';

/// One field of a settings page, by its dotted key (docs/API.md, "Settings").
class SettingField {
  const SettingField.toggle(this.key, this.label) : kind = 'toggle', hint = null, ltr = false, lines = 1;
  const SettingField.text(this.key, this.label, {this.hint, this.ltr = false, this.lines = 1}) : kind = 'text';
  const SettingField.number(this.key, this.label, {this.hint}) : kind = 'number', ltr = true, lines = 1;
  const SettingField.heading(this.label) : key = '', kind = 'heading', hint = null, ltr = false, lines = 1;

  final String key;
  final String label;
  final String kind;
  final String? hint;
  final bool ltr;
  final int lines;
}

const paymentFields = [
  SettingField.heading('pay_methods'),
  SettingField.toggle('payments.cash.enabled', 'pay_cash'),
  SettingField.toggle('payments.visa_on_delivery.enabled', 'pay_visa'),
  SettingField.toggle('payments.cliq.enabled', 'pay_cliq'),
  SettingField.text('payments.cliq.alias', 'cliq_alias', ltr: true),
  SettingField.text('payments.cliq.account_name', 'cliq_name'),
];

const storefrontFields = [
  SettingField.heading('st_tables'),
  SettingField.toggle('sales_units.call_waiter', 'call_waiter_on'),
  SettingField.number('sales_units.per_person_fee', 'per_person_fee', hint: 'per_person_fee_hint'),
  SettingField.text('sales_units.per_person_note.ar', 'per_person_note_ar', hint: 'site_wording_hint', lines: 3),
  SettingField.text('sales_units.per_person_note.en', 'per_person_note_en', hint: 'site_wording_hint', lines: 3, ltr: true),
  SettingField.text('sales_units.order_popup.title.ar', 'popup_title_ar', hint: 'site_wording_hint'),
  SettingField.text('sales_units.order_popup.title.en', 'popup_title_en', hint: 'site_wording_hint', ltr: true),
  SettingField.text('sales_units.order_popup.text.ar', 'popup_text_ar', hint: 'site_wording_hint', lines: 3),
  SettingField.text('sales_units.order_popup.text.en', 'popup_text_en', hint: 'site_wording_hint', lines: 3, ltr: true),
  SettingField.heading('st_contact'),
  SettingField.text('contact.phone', 'c_phone', ltr: true),
  SettingField.text('contact.whatsapp', 'c_whatsapp', ltr: true),
  SettingField.text('contact.email', 'email', ltr: true),
  SettingField.text('contact.instagram', 'c_instagram', ltr: true),
  SettingField.text('contact.facebook', 'c_facebook', ltr: true),
  SettingField.text('contact.address.ar', 'c_address_ar'),
  SettingField.text('contact.address.en', 'c_address_en', ltr: true),
  SettingField.text('contact.hours.ar', 'c_hours_ar'),
  SettingField.text('contact.hours.en', 'c_hours_en', ltr: true),
];

/// «محتوى الموقع»: each page's switches, then every text in Arabic and English (docs/API.md, content_* groups).
const contentFields = <String, List<SettingField>>{
  'header': [
    SettingField.toggle('content.header.branches_link', 'cf_header_branches_link'),
    SettingField.heading('cf_header_nav_home'),
    SettingField.text('content.header.nav_home.ar', 'in_ar'),
    SettingField.text('content.header.nav_home.en', 'in_en', ltr: true),
    SettingField.heading('cf_header_nav_menu'),
    SettingField.text('content.header.nav_menu.ar', 'in_ar'),
    SettingField.text('content.header.nav_menu.en', 'in_en', ltr: true),
    SettingField.heading('cf_header_nav_order_ways'),
    SettingField.text('content.header.nav_order_ways.ar', 'in_ar'),
    SettingField.text('content.header.nav_order_ways.en', 'in_en', ltr: true),
    SettingField.heading('cf_header_nav_about'),
    SettingField.text('content.header.nav_about.ar', 'in_ar'),
    SettingField.text('content.header.nav_about.en', 'in_en', ltr: true),
    SettingField.heading('cf_header_nav_branches'),
    SettingField.text('content.header.nav_branches.ar', 'in_ar'),
    SettingField.text('content.header.nav_branches.en', 'in_en', ltr: true),
    SettingField.heading('cf_header_nav_contact'),
    SettingField.text('content.header.nav_contact.ar', 'in_ar'),
    SettingField.text('content.header.nav_contact.en', 'in_en', ltr: true),
  ],
  'home': [
    SettingField.heading('cf_home_menu_h'),
    SettingField.text('content.home.menu_h.ar', 'in_ar'),
    SettingField.text('content.home.menu_h.en', 'in_en', ltr: true),
    SettingField.heading('cf_home_menu_teaser'),
    SettingField.text('content.home.menu_teaser.ar', 'in_ar', lines: 3),
    SettingField.text('content.home.menu_teaser.en', 'in_en', ltr: true, lines: 3),
    SettingField.heading('cf_home_full_menu'),
    SettingField.text('content.home.full_menu.ar', 'in_ar'),
    SettingField.text('content.home.full_menu.en', 'in_en', ltr: true),
  ],
  'about': [
    SettingField.toggle('content.about.show_ratings', 'cf_about_show_ratings'),
    SettingField.heading('cf_about_headline'),
    SettingField.text('content.about.headline.ar', 'in_ar'),
    SettingField.text('content.about.headline.en', 'in_en', ltr: true),
    SettingField.heading('cf_about_kicker'),
    SettingField.text('content.about.kicker.ar', 'in_ar'),
    SettingField.text('content.about.kicker.en', 'in_en', ltr: true),
    SettingField.heading('cf_about_intro'),
    SettingField.text('content.about.intro.ar', 'in_ar', lines: 5),
    SettingField.text('content.about.intro.en', 'in_en', ltr: true, lines: 5),
    SettingField.heading('cf_about_menu_h'),
    SettingField.text('content.about.menu_h.ar', 'in_ar'),
    SettingField.text('content.about.menu_h.en', 'in_en', ltr: true),
    SettingField.heading('cf_about_menu_l'),
    SettingField.text('content.about.menu_l.ar', 'in_ar', lines: 3),
    SettingField.text('content.about.menu_l.en', 'in_en', ltr: true, lines: 3),
    SettingField.heading('cf_about_cta'),
    SettingField.text('content.about.cta.ar', 'in_ar'),
    SettingField.text('content.about.cta.en', 'in_en', ltr: true),
    SettingField.heading('cf_about_ratings_h'),
    SettingField.text('content.about.ratings_h.ar', 'in_ar'),
    SettingField.text('content.about.ratings_h.en', 'in_en', ltr: true),
    SettingField.heading('cf_about_title'),
    SettingField.text('content.about.title.ar', 'in_ar'),
    SettingField.text('content.about.title.en', 'in_en', ltr: true),
  ],
  'branches': [
    SettingField.heading('cf_branches_title'),
    SettingField.text('content.branches.title.ar', 'in_ar'),
    SettingField.text('content.branches.title.en', 'in_en', ltr: true),
    SettingField.heading('cf_branches_intro'),
    SettingField.text('content.branches.intro.ar', 'in_ar', lines: 3),
    SettingField.text('content.branches.intro.en', 'in_en', ltr: true, lines: 3),
  ],
  'footer': [
    SettingField.heading('cf_footer_line'),
    SettingField.text('content.footer.line.ar', 'in_ar'),
    SettingField.text('content.footer.line.en', 'in_en', ltr: true),
    SettingField.heading('cf_footer_rights'),
    SettingField.text('content.footer.rights.ar', 'in_ar'),
    SettingField.text('content.footer.rights.en', 'in_en', ltr: true),
  ],
};

/// A settings page of the web admin (payments or storefront): loads the saved values, edits them and saves the whole
/// page back, so a value the owner did not touch stays as it was. The site applies the web page's own checks.
class SettingsScreen extends StatefulWidget {
  const SettingsScreen({super.key, required this.group, required this.title, required this.fields});

  final String group;
  final String title;
  final List<SettingField> fields;

  @override
  State<SettingsScreen> createState() => _SettingsScreenState();
}

class _SettingsScreenState extends State<SettingsScreen> {
  Map<String, dynamic>? _data;

  /// The site's own wording for each text key (content pages): shown under the box, kept when the box is empty.
  Map<String, dynamic> _defaults = {};
  final Map<String, TextEditingController> _text = {};
  String? _error;
  bool _saving = false;
  bool _dirty = false;

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    for (final controller in _text.values) {
      controller.dispose();
    }
    super.dispose();
  }

  Future<void> _load() async {
    try {
      final body = await AppScope.read(context).api.getJson('/settings/${widget.group}');
      if (!mounted) return;
      final data = (body['data'] as Map).cast<String, dynamic>();
      setState(() {
        _data = data;
        _defaults = (body['defaults'] as Map?)?.cast<String, dynamic>() ?? {};
        _error = null;
        _dirty = false;
        for (final field in widget.fields.where((f) => f.kind == 'text' || f.kind == 'number')) {
          final value = readPath(data, field.key);
          (_text[field.key] ??= TextEditingController()).text = value == null ? '' : '$value';
        }
      });
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    }
  }

  Future<void> _save() async {
    final data = _data;
    if (data == null) return;
    for (final field in widget.fields) {
      final controller = _text[field.key];
      if (controller == null) continue;
      final raw = controller.text.trim();
      writePath(data, field.key, field.kind == 'number' ? (double.tryParse(raw) ?? raw) : (raw.isEmpty ? null : raw));
    }
    setState(() => _saving = true);
    try {
      await AppScope.read(context).api.sendJson('PUT', '/settings/${widget.group}', data);
      if (mounted) toast(context, tr(context, 'saved'));
      await _load();
    } on ApiException catch (e) {
      if (mounted) {
        await showDialog<void>(
          context: context,
          builder: (context) => AlertDialog(
            title: Text(tr(context, 'not_saved')),
            content: Text(e.message),
            actions: [TextButton(onPressed: () => Navigator.pop(context), child: Text(tr(context, 'back')))],
          ),
        );
      }
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final data = _data;

    return PopScope(
      canPop: !_dirty,
      onPopInvokedWithResult: (popped, _) async {
        if (popped) return;
        final leave = await showDialog<bool>(
          context: context,
          builder: (context) => AlertDialog(
            title: Text(tr(context, 'discard_q')),
            actions: [
              TextButton(onPressed: () => Navigator.pop(context, false), child: Text(tr(context, 'back'))),
              FilledButton(onPressed: () => Navigator.pop(context, true), child: Text(tr(context, 'discard'))),
            ],
          ),
        );
        if (leave == true && context.mounted) {
          setState(() => _dirty = false);
          Navigator.pop(context);
        }
      },
      child: Scaffold(
        appBar: AppBar(title: Text(widget.title)),
        bottomNavigationBar: data == null
            ? null
            : SafeArea(
                child: Padding(
                  padding: const EdgeInsets.fromLTRB(14, 6, 14, 10),
                  child: FilledButton.icon(
                    onPressed: _saving || !_dirty ? null : _save,
                    icon: _saving
                        ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2))
                        : const Icon(Icons.check),
                    label: Text(tr(context, 'save')),
                  ),
                ),
              ),
        body: data == null
            ? (_error != null ? ErrorState(message: _error!, onRetry: _load) : const Center(child: CircularProgressIndicator()))
            : ListView(
                padding: const EdgeInsets.fromLTRB(14, 6, 14, 20),
                children: [for (final field in widget.fields) _field(context, data, field), const PoweredBy()],
              ),
      ),
    );
  }

  Widget _field(BuildContext context, Map<String, dynamic> data, SettingField field) {
    switch (field.kind) {
      case 'heading':
        return Padding(
          padding: const EdgeInsets.fromLTRB(4, 16, 4, 6),
          child: Text(
            tr(context, field.label),
            style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w900, color: Brand.cream),
          ),
        );
      case 'toggle':
        return Card(
          margin: const EdgeInsets.only(bottom: 8),
          child: SwitchListTile(
            title: Text(tr(context, field.label)),
            value: readPath(data, field.key) == true,
            onChanged: (on) => setState(() {
              writePath(data, field.key, on);
              _dirty = true;
            }),
          ),
        );
      default:
        return Padding(
          padding: const EdgeInsets.only(bottom: 10),
          child: TextField(
            controller: _text[field.key],
            minLines: field.lines,
            maxLines: field.lines == 1 ? 1 : 6,
            textDirection: field.ltr ? TextDirection.ltr : null,
            keyboardType: field.kind == 'number' ? const TextInputType.numberWithOptions(decimal: true) : null,
            inputFormatters: field.kind == 'number' ? [FilteringTextInputFormatter.allow(RegExp(r'[0-9.]'))] : null,
            decoration: InputDecoration(
              labelText: tr(context, field.label),
              helperText: field.hint != null
                  ? tr(context, field.hint!)
                  : (_defaults[field.key] != null ? '${tr(context, 'site_wording_now')}: ${_defaults[field.key]}' : null),
              helperMaxLines: 4,
            ),
            onChanged: (_) {
              if (!_dirty) setState(() => _dirty = true);
            },
          ),
        );
    }
  }
}

/// The value at a dotted key ("payments.cliq.alias") in nested settings.
dynamic readPath(Map<String, dynamic> data, String key) {
  dynamic node = data;
  for (final part in key.split('.')) {
    if (node is! Map) return null;
    node = node[part];
  }
  return node;
}

/// Sets the value at a dotted key, making the maps on the way.
void writePath(Map<String, dynamic> data, String key, dynamic value) {
  final parts = key.split('.');
  Map node = data;
  for (final part in parts.take(parts.length - 1)) {
    node = (node[part] ??= <String, dynamic>{}) as Map;
  }
  node[parts.last] = value;
}
