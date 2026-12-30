import 'package:flutter/services.dart';
import 'package:material_ui/material_ui.dart';

import '../../api/api_client.dart';
import '../../l10n.dart';
import '../../state/app_state.dart';
import '../../theme.dart';
import '../../widgets/common.dart';
import '../../widgets/list_states.dart';
import '../../widgets/form_fields.dart';
import '../../widgets/powered_by.dart';

/// One field of a settings page, by its dotted key (docs/API.md, "Settings").
class SettingField {
  const SettingField.toggle(this.key, this.label) : kind = 'toggle', hint = null, ltr = false, lines = 1;
  const SettingField.text(this.key, this.label, {this.hint, this.ltr = false, this.lines = 1}) : kind = 'text';
  const SettingField.number(this.key, this.label, {this.hint}) : kind = 'number', ltr = true, lines = 1;
  const SettingField.heading(this.label) : key = '', kind = 'heading', hint = null, ltr = false, lines = 1;
  const SettingField.bands(this.key, this.label, {this.hint}) : kind = 'bands', ltr = true, lines = 1;
  const SettingField.hours(this.key, this.label, {this.hint}) : kind = 'hours', ltr = true, lines = 1;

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

const deliveryFields = [
  SettingField.heading('dl_channels'),
  SettingField.toggle('pickup.enabled', 'dl_pickup'),
  SettingField.toggle('delivery.enabled', 'dl_delivery'),
  SettingField.heading('dl_bands'),
  SettingField.bands('delivery.bands', 'dl_bands', hint: 'dl_bands_hint'),
  SettingField.heading('dl_min_h'),
  SettingField.number('delivery.min_order', 'dl_min', hint: 'dl_min_hint'),
  SettingField.heading('dl_origin'),
  SettingField.number('delivery.origin.lat', 'branch_lat', hint: 'branch_pin_example'),
  SettingField.number('delivery.origin.lng', 'branch_lng', hint: 'branch_pin_example'),
  SettingField.text('delivery.origin.address', 'dl_origin_address'),
];

/// Working hours (protocol Step 10, item 10), the web admin's «ساعات العمل» page.
const hoursFields = [
  SettingField.heading('hours_week'),
  SettingField.hours('hours.days', 'hours_week', hint: 'hours_hint'),
  SettingField.heading('hours_stop_h'),
  SettingField.number('hours.stop_before_minutes', 'hours_stop', hint: 'hours_stop_hint'),
];

/// Order times (protocol Step 10, item 12), the web admin's «أوقات الطلبات» page.
const timesFields = [
  SettingField.heading('times_settings'),
  SettingField.number('times.item_minutes', 'item_minutes', hint: 'item_minutes_hint'),
  SettingField.number('times.minutes_per_km', 'minutes_per_km', hint: 'minutes_per_km_hint'),
  SettingField.number('times.handover_minutes', 'handover_minutes', hint: 'handover_minutes_hint'),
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
          // Content pages: an empty box opens with the site's current wording, ready to edit.
          final shown = (value == null || '$value'.isEmpty) ? (_defaults[field.key] ?? '') : value;
          (_text[field.key] ??= TextEditingController()).text = '$shown';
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
      case 'bands':
        return _Bands(
          bands: ((readPath(data, field.key) as List?) ?? const []).map((b) => (b as Map).cast<String, dynamic>()).toList(),
          hint: field.hint == null ? null : tr(context, field.hint!),
          onChanged: (bands) => setState(() {
            writePath(data, field.key, bands);
            _dirty = true;
          }),
        );
      case 'hours':
        return _Hours(
          days: ((readPath(data, field.key) as List?) ?? const []).map((d) => (d as Map).cast<String, dynamic>()).toList(),
          hint: field.hint == null ? null : tr(context, field.hint!),
          onChanged: (days) => setState(() {
            writePath(data, field.key, days);
            _dirty = true;
          }),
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
              helperText: field.hint != null ? tr(context, field.hint!) : null,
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

/// The distances no delivery band covers before the last band ends: a first band that does not start at 0 and any gap
/// between two bands, as (from, to) in km. Rows still being typed (no number yet) are skipped. The site saves such
/// bands and gives the same warning (DeliveryPricing::gaps).
List<(double, double)> bandGaps(List<Map<String, dynamic>> bands) {
  final rows = [
    for (final b in bands)
      if (b['from'] is num && b['to'] is num) ((b['from'] as num).toDouble(), (b['to'] as num).toDouble()),
  ]..sort((a, b) => a.$1.compareTo(b.$1));
  final gaps = <(double, double)>[];
  var covered = 0.0;
  for (final (from, to) in rows) {
    if (from > covered) gaps.add((covered, from));
    if (to > covered) covered = to;
  }
  return gaps;
}

/// 3.0 as "3", 1.5 as "1.5".
String kmText(double km) => km == km.roundToDouble() ? km.toStringAsFixed(0) : km.toString();

/// The delivery distance bands: each row "from km, to km, fee JOD", in order, with a button to add one and a delete
/// button per row. The site checks they are in order and do not overlap.
class _Bands extends StatelessWidget {
  const _Bands({required this.bands, required this.onChanged, this.hint});

  final List<Map<String, dynamic>> bands;
  final ValueChanged<List<Map<String, dynamic>>> onChanged;
  final String? hint;

  void _set(int index, String key, String raw) {
    final next = [for (final b in bands) {...b}];
    next[index][key] = double.tryParse(raw.trim()) ?? raw.trim();
    onChanged(next);
  }

  @override
  Widget build(BuildContext context) => Column(
    crossAxisAlignment: CrossAxisAlignment.stretch,
    children: [
      if (hint != null) Padding(padding: const EdgeInsets.only(bottom: 8), child: Text(hint!, style: const TextStyle(color: Brand.ash))),
      for (final (index, band) in bands.indexed)
        Card(
          key: ObjectKey(band),
          margin: const EdgeInsets.only(bottom: 8),
          child: Padding(
            padding: const EdgeInsets.fromLTRB(10, 10, 4, 10),
            child: Row(
              children: [
                for (final (key, label) in [('from', 'dl_from'), ('to', 'dl_to'), ('fee', 'dl_fee')]) ...[
                  Expanded(
                    child: TextFormField(
                      initialValue: band[key] == null ? '' : '${band[key]}',
                      keyboardType: const TextInputType.numberWithOptions(decimal: true),
                      inputFormatters: [FilteringTextInputFormatter.allow(RegExp(r'[0-9.]'))],
                      textDirection: TextDirection.ltr,
                      decoration: InputDecoration(labelText: tr(context, label)),
                      onChanged: (v) => _set(index, key, v),
                    ),
                  ),
                  const SizedBox(width: 6),
                ],
                IconButton(
                  tooltip: tr(context, 'delete'),
                  icon: const Icon(Icons.delete_outline, color: Brand.red),
                  onPressed: () => onChanged([for (final (i, b) in bands.indexed) if (i != index) b]),
                ),
              ],
            ),
          ),
        ),
      for (final (from, to) in bandGaps(bands))
        Container(
          margin: const EdgeInsets.only(bottom: 8),
          padding: const EdgeInsets.all(12),
          decoration: BoxDecoration(
            color: Brand.red.withValues(alpha: 0.14),
            borderRadius: BorderRadius.circular(12),
            border: Border.all(color: Brand.red),
          ),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Icon(Icons.warning_amber_rounded, color: Brand.red),
              const SizedBox(width: 8),
              Expanded(
                child: Text(
                  tr(context, 'dl_gap').replaceFirst('{from}', kmText(from)).replaceFirst('{to}', kmText(to)),
                  style: const TextStyle(color: Brand.cream, fontSize: 15, fontWeight: FontWeight.w700),
                ),
              ),
            ],
          ),
        ),
      OutlinedButton.icon(
        onPressed: () {
          final last = bands.isEmpty ? null : bands.last['to'];
          onChanged([...bands, {'from': last is num ? last : 0, 'to': null, 'fee': null}]);
        },
        icon: const Icon(Icons.add),
        label: Text(tr(context, 'dl_add_band')),
      ),
    ],
  );
}

/// The week's working hours: one card per day with «مفتوح» / «مغلق» chips and big «من» / «إلى» time buttons. An end
/// before the start runs past midnight (09:00 to 02:00).
class _Hours extends StatelessWidget {
  const _Hours({required this.days, required this.onChanged, this.hint});

  final List<Map<String, dynamic>> days;
  final ValueChanged<List<Map<String, dynamic>>> onChanged;
  final String? hint;

  void _set(int index, String key, dynamic value) {
    final next = [for (final d in days) {...d}];
    next[index][key] = value;
    onChanged(next);
  }

  Future<void> _pick(BuildContext context, int index, String key) async {
    final parts = '${days[index][key] ?? '09:00'}'.split(':');
    final picked = await showTimePicker(
      context: context,
      initialTime: TimeOfDay(hour: int.tryParse(parts.first) ?? 9, minute: int.tryParse(parts.last) ?? 0),
      builder: (context, child) => MediaQuery(data: MediaQuery.of(context).copyWith(alwaysUse24HourFormat: true), child: child!),
    );
    if (picked != null) _set(index, key, '${picked.hour.toString().padLeft(2, '0')}:${picked.minute.toString().padLeft(2, '0')}');
  }

  @override
  Widget build(BuildContext context) => Column(
    crossAxisAlignment: CrossAxisAlignment.stretch,
    children: [
      if (hint != null) Padding(padding: const EdgeInsets.only(bottom: 8), child: Text(hint!, style: const TextStyle(color: Brand.ash))),
      for (final (index, day) in days.indexed)
        Card(
          margin: const EdgeInsets.only(bottom: 8),
          child: Padding(
            padding: const EdgeInsets.all(12),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Expanded(child: Text(tr(context, 'day_${day['day']}'), style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800))),
                    ChoiceChips<bool>(
                      choices: [(true, tr(context, 'day_open')), (false, tr(context, 'day_closed'))],
                      value: day['open'] == true,
                      onChanged: (open) => _set(index, 'open', open),
                    ),
                  ],
                ),
                if (day['open'] == true) ...[
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      for (final (key, label) in [('from', 'day_from'), ('until', 'day_until')]) ...[
                        Expanded(
                          child: OutlinedButton(
                            onPressed: () => _pick(context, index, key),
                            child: Text('${tr(context, label)}  ${day[key] ?? '--:--'}'),
                          ),
                        ),
                        if (key == 'from') const SizedBox(width: 10),
                      ],
                    ],
                  ),
                ],
              ],
            ),
          ),
        ),
    ],
  );
}
