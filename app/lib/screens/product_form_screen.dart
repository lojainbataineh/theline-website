import 'dart:typed_data';

import 'package:image_picker/image_picker.dart';
import 'package:material_ui/material_ui.dart';

import '../api/api_client.dart';
import '../api/models.dart';
import '../l10n.dart';
import '../state/app_state.dart';
import '../theme.dart';
import 'category_form_screen.dart';
import 'option_group_screen.dart';
import '../widgets/form_fields.dart';
import '../widgets/powered_by.dart';

/// Add a product ([product] null) or edit one, with the web admin's product form fields and limits, including its
/// options (sugar level, size, add-ons). Pops `true` after a save.
class ProductFormScreen extends StatefulWidget {
  const ProductFormScreen({super.key, this.product, required this.categories});

  final ProductItem? product;
  final List<CategoryOption> categories;

  @override
  State<ProductFormScreen> createState() => _ProductFormScreenState();
}

class _ProductFormScreenState extends State<ProductFormScreen> {
  final _form = GlobalKey<FormState>();
  late final _nameAr = TextEditingController(text: widget.product?.nameAr ?? '');
  late final _nameEn = TextEditingController(text: widget.product?.nameEn ?? '');
  late final _descriptionAr = TextEditingController(text: widget.product?.descriptionAr ?? '');
  late final _descriptionEn = TextEditingController(text: widget.product?.descriptionEn ?? '');
  late final _price = TextEditingController(text: _number(widget.product?.price));
  late final _salePrice = TextEditingController(text: _number(widget.product?.salePrice));
  late final _saleStarts = TextEditingController(text: widget.product?.saleStartsAt ?? '');
  late final _saleEnds = TextEditingController(text: widget.product?.saleEndsAt ?? '');
  late final _costPrice = TextEditingController(text: _number(widget.product?.costPrice));
  late final _prep = TextEditingController(text: widget.product?.prepMinutes?.toString() ?? '');
  late final _stock = TextEditingController(text: widget.product?.stockQty?.toString() ?? '');
  late final _calories = TextEditingController(text: widget.product?.calories?.toString() ?? '');
  late final Set<String> _allergens = {...?widget.product?.allergens};
  late final _allergyNoteAr = TextEditingController(text: widget.product?.allergyNoteAr ?? '');
  late final _allergyNoteEn = TextEditingController(text: widget.product?.allergyNoteEn ?? '');
  late int? _categoryId = widget.product?.categoryId;
  /// The categories to choose from; one added here with "+ New category" joins them and is chosen.
  late final List<CategoryOption> _categories = [...widget.categories];
  late bool _available = widget.product?.available ?? true;
  late bool _listed = widget.product?.listedOnMenu ?? true;

  /// Set once the product exists on the site (an edit, or a new product saved before its photo failed),
  /// so saving again never adds it twice.
  late int? _savedId = widget.product?.id;
  /// The options as edited here; sent with the product only when they changed.
  late List<OptionGroupDraft> _options = [for (final group in widget.product?.optionGroups ?? <OptionGroupDraft>[]) group.copy()];
  bool _optionsChanged = false;
  Uint8List? _photo;
  String _photoName = 'photo.jpg';
  bool _saving = false;

  static String _number(num? value) =>
      value == null ? '' : (value == value.roundToDouble() ? value.toStringAsFixed(0) : value.toString());

  @override
  void dispose() {
    for (final field in [_nameAr, _nameEn, _descriptionAr, _descriptionEn, _price, _salePrice, _saleStarts, _saleEnds, _costPrice, _prep, _stock, _calories, _allergyNoteAr, _allergyNoteEn]) {
      field.dispose();
    }
    super.dispose();
  }

  Future<void> _pickPhoto() async {
    // Resized on the phone to the web admin's 640 px, so uploads stay small.
    final file = await ImagePicker().pickImage(source: ImageSource.gallery, maxWidth: 640, imageQuality: 85);
    if (file == null) return;
    final bytes = await file.readAsBytes();
    if (mounted) {
      setState(() {
        _photo = bytes;
        _photoName = file.name;
      });
    }
  }

  double? _money(TextEditingController field) => double.tryParse(field.text.trim().replaceAll(',', '.'));

  Map<String, dynamic> _fields() {
    String? text(TextEditingController field) => field.text.trim().isEmpty ? null : field.text.trim();
    int? whole(TextEditingController field) => int.tryParse(field.text.trim());

    return {
      'name_ar': _nameAr.text.trim(),
      'name_en': _nameEn.text.trim(),
      'description_ar': text(_descriptionAr),
      'description_en': text(_descriptionEn),
      'category_id': _categoryId,
      'price': _money(_price),
      'sale_price': _money(_salePrice),
      'sale_starts_at': text(_saleStarts),
      'sale_ends_at': text(_saleEnds),
      'cost_price': _money(_costPrice),
      'prep_time_min': whole(_prep),
      'stock_qty': whole(_stock),
      'calories': whole(_calories),
      'allergens': [for (final key in ProductItem.allergenKeys) if (_allergens.contains(key)) key],
      'allergy_note_ar': text(_allergyNoteAr),
      'allergy_note_en': text(_allergyNoteEn),
      'available': _available,
      'listed_on_menu': _listed,
    };
  }

  Future<void> _save() async {
    if (_saving || !(_form.currentState?.validate() ?? false)) return;
    final api = AppScope.read(context).api;
    final messenger = ScaffoldMessenger.of(context);
    setState(() => _saving = true);
    try {
      final saved = await api.saveProduct(_savedId, _fields());
      _savedId = saved.id;
      if (_optionsChanged) {
        // Keep the ids the site gave, so saving again after a failed photo never adds the options twice.
        _options = (await api.saveProductOptions(saved.id, _options)).optionGroups;
        _optionsChanged = false;
      }
      if (_photo != null) {
        await api.uploadProductImage(saved.id, _photo!, _photoName);
      }
      if (!mounted) return;
      messenger.showSnackBar(SnackBar(content: Text(tr(context, 'saved'))));
      Navigator.pop(context, true);
    } on ApiException catch (e) {
      messenger.showSnackBar(SnackBar(content: Text(e.message)));
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  /// Adds a category without leaving this form: everything typed here stays, and the new category is chosen.
  Future<void> _newCategory() async {
    // Coming back must not reopen the keyboard on the field that had it.
    FocusManager.instance.primaryFocus?.unfocus();
    final created = await Navigator.push<CategoryItem>(context, MaterialPageRoute(builder: (_) => const CategoryFormScreen()));
    if (created == null || !mounted) return;
    setState(() {
      _categories.add(created.option);
      _categoryId = created.id;
    });
  }

  Future<void> _editOption([int? index]) async {
    final result = await Navigator.push<OptionGroupResult>(
      context,
      MaterialPageRoute(builder: (_) => OptionGroupScreen(group: index == null ? null : _options[index])),
    );
    if (result == null || !mounted) return;
    setState(() {
      if (result.removed) {
        _options.removeAt(index!);
      } else if (index == null) {
        _options.add(result.group!);
      } else {
        _options[index] = result.group!;
      }
      _optionsChanged = true;
    });
  }

  void _moveOption(int from, int to) => setState(() {
    _options.insert(to, _options.removeAt(from));
    _optionsChanged = true;
  });

  String _optionSummary(OptionGroupDraft group) => group.values
      .map((v) => v.price > 0 ? '${v.nameAr} (+${v.price.toStringAsFixed(2)})' : v.nameAr)
      .join(' · ');

  String? _required(String? value) => (value ?? '').trim().isEmpty ? tr(context, 'required_field') : null;

  String? _moneyCheck(String? value, {bool required = false}) {
    final text = (value ?? '').trim();
    if (text.isEmpty) return required ? tr(context, 'required_field') : null;
    final number = double.tryParse(text.replaceAll(',', '.'));

    return number == null || number < 0 || number > 999 ? tr(context, 'bad_price') : null;
  }

  String? _wholeCheck(String? value, int max) {
    final text = (value ?? '').trim();
    if (text.isEmpty) return null;
    final number = int.tryParse(text);

    return number == null || number < 0 || number > max ? tr(context, 'bad_number') : null;
  }

  @override
  Widget build(BuildContext context) {
    final editing = widget.product != null;
    final existingImage = widget.product?.hasImage == true ? widget.product?.imageUrl : null;
    final categoryIds = _categories.map((c) => c.id).toSet();
    final owner = AppScope.of(context).user?.isOwner ?? false;

    return Scaffold(
      appBar: AppBar(title: Text(tr(context, editing ? 'edit_product' : 'add_product'))),
      body: Form(
        key: _form,
        child: ListView(
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 120),
          children: [
            Center(
              child: InkWell(
                onTap: _saving ? null : _pickPhoto,
                borderRadius: BorderRadius.circular(16),
                child: ClipRRect(
                  borderRadius: BorderRadius.circular(16),
                  child: SizedBox(
                    width: 150,
                    height: 150,
                    child: _photo != null
                        ? Image.memory(_photo!, fit: BoxFit.cover)
                        : existingImage != null
                        ? Image.network(existingImage, fit: BoxFit.cover, errorBuilder: (_, _, _) => const _PhotoPlaceholder())
                        : const _PhotoPlaceholder(),
                  ),
                ),
              ),
            ),
            const SizedBox(height: 6),
            Center(
              child: TextButton.icon(
                onPressed: _saving ? null : _pickPhoto,
                icon: const Icon(Icons.photo_library_outlined),
                label: Text(tr(context, _photo != null || existingImage != null ? 'change_photo' : 'choose_photo')),
              ),
            ),
            const SizedBox(height: 10),
            _field(_nameAr, 'name_ar', validator: _required),
            _field(_nameEn, 'name_en', validator: _required, rtl: false),
            _field(_descriptionAr, 'description_ar', lines: 3, max: 2000),
            _field(_descriptionEn, 'description_en', lines: 3, max: 2000, rtl: false),
            Padding(
              padding: const EdgeInsets.only(bottom: 14),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Expanded(
                    child: DropdownButtonFormField<int?>(
                      // A new key when a category is added here, so the field shows the new choice.
                      key: ValueKey(_categories.length),
                      initialValue: categoryIds.contains(_categoryId) ? _categoryId : null,
                      isExpanded: true,
                      decoration: InputDecoration(
                        labelText: tr(context, 'category'),
                        helperText: tr(context, 'category_help'),
                        helperMaxLines: 2,
                      ),
                      items: [
                        DropdownMenuItem<int?>(value: null, child: Text(tr(context, 'no_category'))),
                        for (final category in _categories) DropdownMenuItem<int?>(value: category.id, child: Text(category.name)),
                      ],
                      onChanged: _saving ? null : (value) => setState(() => _categoryId = value),
                    ),
                  ),
                  // Owner only, as on the site (CategoryPolicy).
                  if (owner)
                    Padding(
                      padding: const EdgeInsetsDirectional.only(start: 6, top: 6),
                      child: TextButton(onPressed: _saving ? null : _newCategory, child: Text(tr(context, 'new_category'))),
                    ),
                ],
              ),
            ),
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Expanded(child: _field(_price, 'price', number: true, validator: (v) => _moneyCheck(v, required: true))),
                const SizedBox(width: 12),
                Expanded(
                  child: _field(
                    _salePrice,
                    'sale_price',
                    number: true,
                    helper: tr(context, 'sale_price_help'),
                    validator: (v) {
                      final problem = _moneyCheck(v);
                      if (problem != null) return problem;
                      final sale = _money(_salePrice);
                      final price = _money(_price);

                      return sale != null && price != null && sale >= price ? tr(context, 'sale_lower') : null;
                    },
                  ),
                ),
              ],
            ),
            // The optional offer window (FEATURE-REVIEW item 11): empty = the sale price always applies
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Expanded(child: _field(_saleStarts, 'sale_starts', rtl: false, helper: tr(context, 'sale_date_example'), validator: _dateCheck, max: 16)),
                const SizedBox(width: 12),
                Expanded(child: _field(_saleEnds, 'sale_ends', rtl: false, helper: tr(context, 'sale_dates_help'), validator: _dateCheck, max: 16)),
              ],
            ),
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Expanded(
                  child: _field(_costPrice, 'cost_price', number: true, helper: tr(context, 'cost_price_help'), validator: _moneyCheck),
                ),
                const SizedBox(width: 12),
                Expanded(child: _field(_prep, 'prep_minutes', number: true, validator: (v) => _wholeCheck(v, 240))),
              ],
            ),
            _field(_stock, 'stock', number: true, helper: tr(context, 'stock_hint'), validator: (v) => _wholeCheck(v, 100000)),
            // Calories and allergens (protocol Step 10, item 33): optional, shown to customers only when filled in
            _field(_calories, 'calories', number: true, helper: tr(context, 'calories_hint'), validator: (v) => _wholeCheck(v, 5000)),
            // «معلومات الحساسية»: the allergens and a free-text note, all optional; the shop answers for them
            const Divider(height: 28, color: Brand.char2),
            Text(tr(context, 'allergy_section'), key: const Key('allergy_section'), style: const TextStyle(fontSize: 19, fontWeight: FontWeight.w800, color: Brand.cream)),
            Padding(
              padding: const EdgeInsets.only(top: 4, bottom: 14),
              child: Text(tr(context, 'allergy_section_help'), style: const TextStyle(color: Brand.ash, fontSize: 14, height: 1.45)),
            ),
            FieldLabel(tr(context, 'allergens')),
            Wrap(
              spacing: 8,
              runSpacing: 8,
              children: [
                for (final key in ProductItem.allergenKeys)
                  FilterChip(
                    label: Padding(padding: const EdgeInsets.symmetric(horizontal: 4, vertical: 6), child: Text(tr(context, 'allergen_$key'), style: const TextStyle(fontSize: 15.5))),
                    selected: _allergens.contains(key),
                    onSelected: _saving ? null : (on) => setState(() => on ? _allergens.add(key) : _allergens.remove(key)),
                  ),
              ],
            ),
            Padding(
              padding: const EdgeInsetsDirectional.only(start: 4, top: 6, bottom: 8),
              child: Text(tr(context, 'allergens_hint'), style: const TextStyle(color: Brand.ash, fontSize: 13.5)),
            ),
            const SizedBox(height: 8),
            _field(_allergyNoteAr, 'allergy_note_ar', lines: 2, max: 300, helper: tr(context, 'allergy_note_hint')),
            _field(_allergyNoteEn, 'allergy_note_en', lines: 2, max: 300, rtl: false, helper: tr(context, 'allergy_note_hint_en')),
            const Divider(height: 20, color: Brand.char2),
            SwitchListTile(
              contentPadding: EdgeInsets.zero,
              value: _available,
              activeThumbColor: Brand.green,
              onChanged: _saving ? null : (value) => setState(() => _available = value),
              title: Text(tr(context, 'available')),
            ),
            SwitchListTile(
              contentPadding: EdgeInsets.zero,
              value: _listed,
              activeThumbColor: Brand.green,
              onChanged: _saving ? null : (value) => setState(() => _listed = value),
              title: Text(tr(context, 'listed_on_menu')),
              subtitle: Text(tr(context, 'listed_help'), style: const TextStyle(color: Brand.ash)),
            ),
            const SizedBox(height: 16),
            Text(tr(context, 'item_options'), style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
            const SizedBox(height: 4),
            Text(tr(context, 'item_options_hint'), style: const TextStyle(color: Brand.ash, fontSize: 13)),
            const SizedBox(height: 10),
            for (final (index, group) in _options.indexed)
              Card(
                margin: const EdgeInsets.only(bottom: 10),
                child: ListTile(
                  enabled: !_saving,
                  onTap: () => _editOption(index),
                  title: Text(
                    [group.nameAr, tr(context, group.multiple ? 'many_choices' : 'one_choice'), if (group.required) tr(context, 'option_required_short')].join(' · '),
                    style: const TextStyle(fontWeight: FontWeight.w700),
                  ),
                  subtitle: Padding(
                    padding: const EdgeInsets.only(top: 4),
                    child: Text(_optionSummary(group), style: const TextStyle(color: Brand.ash)),
                  ),
                  trailing: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      if (_options.length > 1)
                        IconButton(
                          tooltip: tr(context, 'move_up'),
                          onPressed: _saving || index == 0 ? null : () => _moveOption(index, index - 1),
                          icon: const Icon(Icons.arrow_upward),
                        ),
                      const Icon(Icons.edit_outlined, color: Brand.ash),
                    ],
                  ),
                ),
              ),
            OutlinedButton.icon(
              onPressed: _saving ? null : () => _editOption(),
              icon: const Icon(Icons.add),
              label: Text(tr(context, 'add_option_group')),
            ),
            const PoweredBy(),
          ],
        ),
      ),
      bottomNavigationBar: SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(16, 8, 16, 12),
          child: FilledButton(
            onPressed: _saving ? null : _save,
            style: FilledButton.styleFrom(minimumSize: const Size.fromHeight(56)),
            child: _saving
                ? const SizedBox(width: 22, height: 22, child: CircularProgressIndicator(strokeWidth: 2.5))
                : Text(tr(context, editing ? 'save' : 'add_product'), style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800)),
          ),
        ),
      ),
    );
  }

  /// "2026-12-31 18:00" or empty.
  String? _dateCheck(String? v) {
    final value = (v ?? '').trim();
    if (value.isEmpty) return null;
    return RegExp(r'^\d{4}-\d{2}-\d{2}( \d{2}:\d{2})?$').hasMatch(value) ? null : tr(context, 'sale_date_bad');
  }

  Widget _field(
    TextEditingController controller,
    String label, {
    FormFieldValidator<String>? validator,
    String? helper,
    bool number = false,
    bool rtl = true,
    int lines = 1,
    int max = 255,
  }) => Padding(
    padding: const EdgeInsets.only(bottom: 14),
    child: TextFormField(
      controller: controller,
      enabled: !_saving,
      validator: validator,
      minLines: lines,
      maxLines: lines,
      maxLength: number ? null : max,
      textDirection: number ? TextDirection.ltr : (rtl ? null : TextDirection.ltr),
      keyboardType: number ? const TextInputType.numberWithOptions(decimal: true) : TextInputType.text,
      decoration: InputDecoration(labelText: tr(context, label), helperText: helper, helperMaxLines: 2, counterText: ''),
    ),
  );
}

class _PhotoPlaceholder extends StatelessWidget {
  const _PhotoPlaceholder();

  @override
  Widget build(BuildContext context) => const ColoredBox(
    color: Brand.char2,
    child: Center(child: Icon(Icons.add_a_photo_outlined, size: 40, color: Brand.ash)),
  );
}
