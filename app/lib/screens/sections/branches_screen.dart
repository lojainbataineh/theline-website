import 'dart:typed_data';

import 'package:dio/dio.dart' show FormData, MultipartFile;
import 'package:material_ui/material_ui.dart';

import '../../api/api_client.dart';
import '../../l10n.dart';
import '../../state/app_state.dart';
import '../../theme.dart';
import '../../widgets/common.dart';
import '../../widgets/form_fields.dart';
import '../../widgets/list_states.dart';
import '../../widgets/photo_picker.dart';
import '../../widgets/powered_by.dart';

/// «فروعنا» (owner only): the shop's branches on the site's branches page, in the shop's order, each with its quick
/// "shown on the site" switch; a tap opens the form, the button adds one. Same fields and limits as the web admin.
class BranchesScreen extends StatefulWidget {
  const BranchesScreen({super.key});

  @override
  State<BranchesScreen> createState() => _BranchesScreenState();
}

class _BranchesScreenState extends State<BranchesScreen> {
  List<Map<String, dynamic>>? _branches;
  String? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    try {
      final body = await AppScope.read(context).api.getJson('/branches');
      if (mounted) {
        setState(() {
          _branches = [
            for (final b in body['data'] as List)
              (b as Map).cast<String, dynamic>(),
          ];
          _error = null;
        });
      }
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    }
  }

  Future<void> _open([Map<String, dynamic>? branch]) async {
    final saved = await Navigator.push<bool>(
      context,
      MaterialPageRoute(builder: (_) => BranchFormScreen(branch: branch)),
    );
    if (saved == true) await _load();
  }

  Future<void> _setActive(Map<String, dynamic> branch, bool on) async {
    setState(() => branch['active'] = on);
    try {
      await AppScope.read(context).api
          .sendJson('PUT', '/branches/${branch['id']}/active', {'active': on});
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() => branch['active'] = !on);
      toast(context, e.message);
    }
  }

  @override
  Widget build(BuildContext context) {
    final branches = _branches;

    return Scaffold(
      appBar: AppBar(title: Text(tr(context, 'sec_branches'))),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: () => _open(),
        icon: const Icon(Icons.add),
        label: Text(tr(context, 'branch_add')),
      ),
      body: RefreshIndicator(
        onRefresh: _load,
        child: ListView(
          physics: const AlwaysScrollableScrollPhysics(),
          padding: const EdgeInsets.fromLTRB(14, 10, 14, 90),
          children: [
            if (branches == null && _error != null)
              ErrorState(message: _error!, onRetry: _load)
            else if (branches == null)
              const SkeletonCards(count: 3, height: 80)
            else if (branches.isEmpty)
              EmptyState(
                icon: Icons.place_outlined,
                text: tr(context, 'branches_none'),
                hint: tr(context, 'branches_none_hint'),
              )
            else
              for (final branch in branches)
                Card(
                  margin: const EdgeInsets.only(bottom: 10),
                  child: ListTile(
                    contentPadding: const EdgeInsetsDirectional.only(
                      start: 14,
                      end: 6,
                      top: 6,
                      bottom: 6,
                    ),
                    onTap: () => _open(branch),
                    leading: const Icon(
                      Icons.place_outlined,
                      color: Brand.orange,
                      size: 30,
                    ),
                    title: Text(
                      '${branch['name']}',
                      style: const TextStyle(
                        fontSize: 17,
                        fontWeight: FontWeight.w800,
                      ),
                    ),
                    subtitle: Text(
                      [
                        if (branch['phone'] != null) branch['phone'],
                        if (branch['hours_ar'] != null) branch['hours_ar'],
                      ].join(' · '),
                      style: const TextStyle(color: Brand.ash),
                    ),
                    trailing: Switch(
                      value: branch['active'] == true,
                      activeThumbColor: Brand.green,
                      onChanged: (on) => _setActive(branch, on),
                    ),
                  ),
                ),
            const PoweredBy(),
          ],
        ),
      ),
    );
  }
}

/// A branch's form: every field of the web admin's form, one section after another, a big label and an example
/// under each, the picture, the "shown on the site" switch, one save button, and a confirmation before deleting.
class BranchFormScreen extends StatefulWidget {
  const BranchFormScreen({super.key, this.branch});

  final Map<String, dynamic>? branch;

  @override
  State<BranchFormScreen> createState() => _BranchFormScreenState();
}

class _BranchFormScreenState extends State<BranchFormScreen> {
  final _form = GlobalKey<FormState>();
  late Map<String, dynamic> _b = {...?widget.branch};
  late final _nameAr = TextEditingController(text: _b['name_ar'] ?? '');
  late final _nameEn = TextEditingController(text: _b['name_en'] ?? '');
  late final _addressAr = TextEditingController(text: _b['address_ar'] ?? '');
  late final _addressEn = TextEditingController(text: _b['address_en'] ?? '');
  late final _hoursAr = TextEditingController(text: _b['hours_ar'] ?? '');
  late final _hoursEn = TextEditingController(text: _b['hours_en'] ?? '');
  late final _phone = TextEditingController(text: _b['phone'] ?? '');
  late final _lat = TextEditingController(text: _b['lat']?.toString() ?? '');
  late final _lng = TextEditingController(text: _b['lng']?.toString() ?? '');
  late bool _active = _b['active'] ?? true;
  Uint8List? _photo;
  String _photoName = 'branch.jpg';
  bool _saving = false;

  @override
  void dispose() {
    for (final c in [
      _nameAr,
      _nameEn,
      _addressAr,
      _addressEn,
      _hoursAr,
      _hoursEn,
      _phone,
      _lat,
      _lng,
    ]) {
      c.dispose();
    }
    super.dispose();
  }

  String? _text(TextEditingController c) =>
      c.text.trim().isEmpty ? null : c.text.trim();

  String? _coordinate(String? v, double max) {
    final raw = (v ?? '').trim();
    final other = max == 90.0 ? _lng.text.trim() : _lat.text.trim();
    if (raw.isEmpty) {
      return other.isEmpty ? null : tr(context, 'required_field');
    }
    final n = double.tryParse(raw);
    return n == null || n.abs() > max ? tr(context, 'bad_number') : null;
  }

  Future<void> _save() async {
    if (_saving || !(_form.currentState?.validate() ?? false)) return;
    final api = AppScope.read(context).api;
    final fields = {
      'name_ar': _nameAr.text.trim(),
      'name_en': _text(_nameEn),
      'address_ar': _addressAr.text.trim(),
      'address_en': _text(_addressEn),
      'hours_ar': _text(_hoursAr),
      'hours_en': _text(_hoursEn),
      'phone': _text(_phone),
      'lat': double.tryParse(_lat.text.trim()),
      'lng': double.tryParse(_lng.text.trim()),
      'active': _active,
    };
    setState(() => _saving = true);
    try {
      final id = _b['id'];
      final saved = await api.sendJson(
        id == null ? 'POST' : 'PATCH',
        id == null ? '/branches' : '/branches/$id',
        fields,
      );
      // Kept, so saving again after a failed photo never adds the branch twice
      _b = (saved?['data'] as Map).cast<String, dynamic>();
      if (_photo != null) {
        await api.sendForm(
          '/branches/${_b['id']}/image',
          FormData.fromMap({
            'image': MultipartFile.fromBytes(_photo!, filename: _photoName),
          }),
        );
      }
      if (!mounted) return;
      toast(context, tr(context, 'saved'));
      Navigator.pop(context, true);
    } on ApiException catch (e) {
      if (mounted) toast(context, e.message);
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  Future<void> _delete() async {
    final sure = await showDialog<bool>(
      context: context,
      builder: (dialog) => AlertDialog(
        title: Text(tr(dialog, 'branch_delete_q')),
        content: Text('${_b['name_ar']}'),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(dialog, false),
            child: Text(tr(dialog, 'back')),
          ),
          FilledButton(
            style: FilledButton.styleFrom(backgroundColor: Brand.red),
            onPressed: () => Navigator.pop(dialog, true),
            child: Text(tr(dialog, 'delete')),
          ),
        ],
      ),
    );
    if (sure != true || !mounted) return;
    try {
      await AppScope.read(context).api
          .sendJson('DELETE', '/branches/${_b['id']}');
      if (mounted) Navigator.pop(context, true);
    } on ApiException catch (e) {
      if (mounted) toast(context, e.message);
    }
  }

  @override
  Widget build(BuildContext context) {
    final editing = _b['id'] != null;
    final image = _b['image_url'] as String?;

    return Scaffold(
      appBar: AppBar(
        title: Text(tr(context, editing ? 'branch_edit' : 'branch_add')),
        actions: [
          if (editing)
            IconButton(
              tooltip: tr(context, 'delete'),
              onPressed: _saving ? null : _delete,
              icon: const Icon(Icons.delete_outline),
            ),
        ],
      ),
      bottomNavigationBar: SafeArea(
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
      body: Form(
        key: _form,
        child: ListView(
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 24),
          children: [
            BigField(
              label: tr(context, 'branch_name_ar'),
              controller: _nameAr,
              maxLength: 120,
              example: tr(context, 'branch_name_ar_example'),
              enabled: !_saving,
              validator: (v) => (v ?? '').trim().isEmpty
                  ? tr(context, 'required_field')
                  : null,
            ),
            BigField(
              label: tr(context, 'branch_name_en'),
              controller: _nameEn,
              maxLength: 120,
              ltr: true,
              example: 'The Line Coffee House — Irbid',
              enabled: !_saving,
            ),
            BigField(
              label: tr(context, 'branch_address_ar'),
              controller: _addressAr,
              maxLength: 200,
              example: tr(context, 'branch_address_ar_example'),
              enabled: !_saving,
              validator: (v) => (v ?? '').trim().isEmpty
                  ? tr(context, 'required_field')
                  : null,
            ),
            BigField(
              label: tr(context, 'branch_address_en'),
              controller: _addressEn,
              maxLength: 200,
              ltr: true,
              example: 'Al-Madina Al-Munawwara Street, Irbid',
              enabled: !_saving,
            ),
            BigField(
              label: tr(context, 'branch_hours_ar'),
              controller: _hoursAr,
              maxLength: 120,
              example: tr(context, 'branch_hours_example'),
              enabled: !_saving,
            ),
            BigField(
              label: tr(context, 'branch_hours_en'),
              controller: _hoursEn,
              maxLength: 120,
              ltr: true,
              example: tr(context, 'branch_hours_example'),
              enabled: !_saving,
            ),
            BigField(
              label: tr(context, 'branch_phone'),
              controller: _phone,
              maxLength: 20,
              number: true,
              ltr: true,
              example: tr(context, 'branch_phone_example'),
              enabled: !_saving,
              validator: (v) =>
                  (v ?? '').trim().isNotEmpty &&
                      !RegExp(r'^[0-9+ ]+$').hasMatch(v!.trim())
                  ? tr(context, 'bad_number')
                  : null,
            ),
            BigField(
              label: tr(context, 'branch_lat'),
              controller: _lat,
              number: true,
              decimal: true,
              signed: true,
              ltr: true,
              example: tr(context, 'branch_pin_example'),
              enabled: !_saving,
              validator: (v) => _coordinate(v, 90.0),
            ),
            BigField(
              label: tr(context, 'branch_lng'),
              controller: _lng,
              number: true,
              decimal: true,
              signed: true,
              ltr: true,
              example: tr(context, 'branch_pin_example'),
              enabled: !_saving,
              validator: (v) => _coordinate(v, 180.0),
            ),
            FieldLabel(tr(context, 'branch_photo')),
            Row(
              children: [
                ClipRRect(
                  borderRadius: BorderRadius.circular(12),
                  child: SizedBox(
                    width: 96,
                    height: 72,
                    child: _photo != null
                        ? Image.memory(_photo!, fit: BoxFit.cover)
                        : image != null
                        ? Image.network(
                            image,
                            fit: BoxFit.cover,
                            errorBuilder: (_, _, _) =>
                                const ColoredBox(color: Brand.char2),
                          )
                        : const ColoredBox(
                            color: Brand.char2,
                            child: Icon(
                              Icons.storefront_outlined,
                              color: Brand.ash,
                            ),
                          ),
                  ),
                ),
                const SizedBox(width: 12),
                TextButton.icon(
                  onPressed: _saving
                      ? null
                      : () async {
                          final picked = await pickPhoto(
                            context,
                            maxWidth: 1280,
                          );
                          if (picked != null && mounted) {
                            setState(() {
                              _photo = picked.bytes;
                              _photoName = picked.name;
                            });
                          }
                        },
                  icon: const Icon(Icons.photo_library_outlined),
                  label: Text(
                    tr(
                      context,
                      _photo != null || image != null
                          ? 'change_photo'
                          : 'choose_photo',
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 14),
            Card(
              child: SwitchListTile(
                value: _active,
                activeThumbColor: Brand.green,
                onChanged: _saving
                    ? null
                    : (on) => setState(() => _active = on),
                title: Text(
                  tr(context, 'branch_active'),
                  style: const TextStyle(
                    fontSize: 16.5,
                    fontWeight: FontWeight.w800,
                  ),
                ),
                subtitle: Text(
                  tr(context, 'branch_active_help'),
                  style: const TextStyle(color: Brand.ash),
                ),
              ),
            ),
            const PoweredBy(),
          ],
        ),
      ),
    );
  }
}
