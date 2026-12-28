import 'dart:typed_data';

import 'package:material_ui/material_ui.dart';

import '../api/api_client.dart';
import '../api/models.dart';
import '../l10n.dart';
import '../state/app_state.dart';
import '../theme.dart';
import '../widgets/photo_picker.dart';
import '../widgets/powered_by.dart';

/// Add a category ([category] null) or edit one, with the web admin's category form fields and rules (the site
/// checks them again: App\Shop\CategoryRules). Pops the saved category; after a delete it pops nothing.
class CategoryFormScreen extends StatefulWidget {
  const CategoryFormScreen({super.key, this.category, this.nextSort});

  final CategoryItem? category;

  /// The order a new category gets: last on the menu. Null leaves it empty, and the site puts it last.
  final int? nextSort;

  @override
  State<CategoryFormScreen> createState() => _CategoryFormScreenState();
}

class _CategoryFormScreenState extends State<CategoryFormScreen> {
  static const _maxSort = 65535;
  static final _slugPattern = RegExp(r'^[\p{L}\p{M}\p{N}_-]+$', unicode: true);

  final _form = GlobalKey<FormState>();
  late final _nameAr = TextEditingController(text: widget.category?.nameAr ?? '');
  late final _nameEn = TextEditingController(text: widget.category?.nameEn ?? '');
  late final _slug = TextEditingController(text: widget.category?.slug ?? '');
  late final _sort = TextEditingController(text: (widget.category == null ? widget.nextSort : widget.category!.sort)?.toString() ?? '');
  late final _homeSort = TextEditingController(text: widget.category?.homeSort?.toString() ?? '');
  late bool _visible = widget.category?.visible ?? true;

  /// The link follows the English name until it is typed by hand (an existing category keeps its link).
  late bool _slugTyped = widget.category != null;

  /// Set once the category exists on the site, so saving again after a failed picture never adds it twice.
  late int? _savedId = widget.category?.id;
  CategoryItem? _saved;
  final Map<String, ({Uint8List bytes, String name})> _pictures = {};
  bool _busy = false;

  @override
  void initState() {
    super.initState();
    _nameEn.addListener(() {
      if (!_slugTyped) _slug.text = slugify(_nameEn.text);
    });
    if (widget.category == null && widget.nextSort == null) {
      WidgetsBinding.instance.addPostFrameCallback((_) => _fillNextSort());
    }
  }

  /// Opened without the next order (from the tab's button or the product form): ask the site, so the field
  /// shows "last" as on the categories screen. Left empty if that fails; the site then puts it last anyway.
  Future<void> _fillNextSort() async {
    try {
      final next = (await AppScope.read(context).api.categories()).nextSort;
      if (mounted && _sort.text.isEmpty) _sort.text = '$next';
    } on ApiException {
      // Not needed to save.
    }
  }

  @override
  void dispose() {
    for (final field in [_nameAr, _nameEn, _slug, _sort, _homeSort]) {
      field.dispose();
    }
    super.dispose();
  }

  Future<void> _pick(String slot) async {
    final photo = await pickPhoto(context, maxWidth: slot == 'image' ? 640 : 160);
    if (photo != null && mounted) setState(() => _pictures[slot] = photo);
  }

  Future<void> _save() async {
    if (_busy || !(_form.currentState?.validate() ?? false)) return;
    final api = AppScope.read(context).api;
    final messenger = ScaffoldMessenger.of(context);
    final savedText = tr(context, 'saved');
    setState(() => _busy = true);
    try {
      var saved = await api.saveCategory(_savedId, {
        'name_ar': _nameAr.text.trim(),
        'name_en': _nameEn.text.trim(),
        'slug': _slug.text.trim(),
        'visible': _visible,
        'sort': int.tryParse(_sort.text.trim()),
        'home_sort': int.tryParse(_homeSort.text.trim()),
      });
      _savedId = saved.id;
      for (final slot in [..._pictures.keys]) {
        final picture = _pictures[slot]!;
        saved = await api.uploadCategoryImage(saved.id, slot, picture.bytes, picture.name);
        _pictures.remove(slot);
      }
      _saved = saved;
      if (!mounted) return;
      messenger.showSnackBar(SnackBar(content: Text(savedText)));
      Navigator.pop(context, saved);
    } on ApiException catch (e) {
      messenger.showSnackBar(SnackBar(content: Text(e.message)));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _delete() async {
    final category = widget.category!;
    final sure = await showDialog<bool>(
      context: context,
      builder: (dialog) => AlertDialog(
        title: Text(tr(dialog, 'delete_category')),
        content: Text(tr(dialog, 'delete_category_ask').replaceAll('{name}', category.nameAr)),
        actions: [
          TextButton(onPressed: () => Navigator.pop(dialog, false), child: Text(tr(dialog, 'cancel'))),
          FilledButton(
            style: FilledButton.styleFrom(backgroundColor: Brand.red),
            onPressed: () => Navigator.pop(dialog, true),
            child: Text(tr(dialog, 'delete')),
          ),
        ],
      ),
    );
    if (sure != true || !mounted) return;

    final api = AppScope.read(context).api;
    final messenger = ScaffoldMessenger.of(context);
    final deletedText = tr(context, 'deleted');
    setState(() => _busy = true);
    try {
      await api.deleteCategory(category.id);
      if (!mounted) return;
      messenger.showSnackBar(SnackBar(content: Text(deletedText)));
      Navigator.pop(context);
    } on ApiException catch (e) {
      // A category with products: the site says why, in the app language.
      messenger.showSnackBar(SnackBar(content: Text(e.message)));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  String? _required(String? value) => (value ?? '').trim().isEmpty ? tr(context, 'required_field') : null;

  String? _slugCheck(String? value) {
    final text = (value ?? '').trim();
    if (text.isEmpty) return tr(context, 'required_field');

    return _slugPattern.hasMatch(text) ? null : tr(context, 'bad_slug');
  }

  String? _orderCheck(String? value) {
    final text = (value ?? '').trim();
    if (text.isEmpty) return null;
    final number = int.tryParse(text);

    return number == null || number < 0 || number > _maxSort ? tr(context, 'bad_number') : null;
  }

  @override
  Widget build(BuildContext context) {
    final category = widget.category;

    return PopScope(
      // Leaving after the category was saved but a picture failed still hands back the saved category.
      canPop: _saved == null,
      onPopInvokedWithResult: (didPop, _) {
        if (!didPop && _saved != null) Navigator.pop(context, _saved);
      },
      child: Scaffold(
        appBar: AppBar(title: Text(tr(context, category == null ? 'add_category' : 'edit_category'))),
        body: Form(
          key: _form,
          child: ListView(
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 120),
            children: [
              _field(_nameAr, 'name_ar', validator: _required),
              _field(_nameEn, 'name_en', validator: _required, ltr: true),
              _field(
                _slug,
                'slug',
                validator: _slugCheck,
                ltr: true,
                helper: tr(context, 'slug_help'),
                onChanged: (_) => _slugTyped = true,
              ),
              SwitchListTile(
                contentPadding: EdgeInsets.zero,
                value: _visible,
                activeThumbColor: Brand.green,
                onChanged: _busy ? null : (value) => setState(() => _visible = value),
                title: Text(tr(context, 'visible_on_menu')),
                subtitle: Text(tr(context, 'visible_help'), style: const TextStyle(color: Brand.ash)),
              ),
              const SizedBox(height: 10),
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Expanded(
                    child: _field(_sort, 'menu_order', number: true, validator: _orderCheck, helper: tr(context, 'menu_order_help')),
                  ),
                  const SizedBox(width: 12),
                  Expanded(child: _field(_homeSort, 'home_order', number: true, validator: _orderCheck)),
                ],
              ),
              const SizedBox(height: 6),
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Expanded(
                    child: _Picture(
                      label: tr(context, 'section_image'),
                      picked: _pictures['image']?.bytes,
                      url: category?.imageUrl,
                      onTap: _busy ? null : () => _pick('image'),
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: _Picture(
                      label: tr(context, 'tab_icon'),
                      picked: _pictures['image_tab']?.bytes,
                      url: category?.tabIconUrl,
                      onTap: _busy ? null : () => _pick('image_tab'),
                    ),
                  ),
                ],
              ),
              if (category != null) ...[
                const SizedBox(height: 28),
                OutlinedButton.icon(
                  onPressed: _busy ? null : _delete,
                  style: OutlinedButton.styleFrom(
                    foregroundColor: Brand.red,
                    side: const BorderSide(color: Brand.red),
                  ),
                  icon: const Icon(Icons.delete_outline),
                  label: Text(tr(context, 'delete_category')),
                ),
                if (!category.canDelete)
                  Padding(
                    padding: const EdgeInsets.only(top: 6),
                    child: Text(tr(context, 'has_products_hint'), style: const TextStyle(color: Brand.ash, fontSize: 13)),
                  ),
              ],
              const PoweredBy(),
            ],
          ),
        ),
        bottomNavigationBar: SafeArea(
          child: Padding(
            padding: const EdgeInsets.fromLTRB(16, 8, 16, 12),
            child: FilledButton(
              onPressed: _busy ? null : _save,
              style: FilledButton.styleFrom(minimumSize: const Size.fromHeight(56)),
              child: _busy
                  ? const SizedBox(width: 22, height: 22, child: CircularProgressIndicator(strokeWidth: 2.5))
                  : Text(
                      tr(context, category == null ? 'add_category' : 'save'),
                      style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800),
                    ),
            ),
          ),
        ),
      ),
    );
  }

  Widget _field(
    TextEditingController controller,
    String label, {
    FormFieldValidator<String>? validator,
    ValueChanged<String>? onChanged,
    String? helper,
    bool number = false,
    bool ltr = false,
  }) => Padding(
    padding: const EdgeInsets.only(bottom: 14),
    child: TextFormField(
      controller: controller,
      enabled: !_busy,
      validator: validator,
      onChanged: onChanged,
      maxLength: number ? null : 255,
      textDirection: number || ltr ? TextDirection.ltr : null,
      keyboardType: number ? TextInputType.number : TextInputType.text,
      decoration: InputDecoration(labelText: tr(context, label), helperText: helper, helperMaxLines: 2, counterText: ''),
    ),
  );
}

/// One of the two pictures: tap to take or choose a new one.
class _Picture extends StatelessWidget {
  const _Picture({required this.label, required this.picked, required this.url, required this.onTap});

  final String label;
  final Uint8List? picked;
  final String? url;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) => Column(
    crossAxisAlignment: CrossAxisAlignment.stretch,
    children: [
      Text(label, style: const TextStyle(color: Brand.ash)),
      const SizedBox(height: 6),
      InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(14),
        child: ClipRRect(
          borderRadius: BorderRadius.circular(14),
          child: AspectRatio(
            aspectRatio: 1,
            child: picked != null
                ? Image.memory(picked!, fit: BoxFit.cover)
                : url != null
                ? Image.network(url!, fit: BoxFit.cover, errorBuilder: (_, _, _) => const _Empty())
                : const _Empty(),
          ),
        ),
      ),
    ],
  );
}

class _Empty extends StatelessWidget {
  const _Empty();

  @override
  Widget build(BuildContext context) => const ColoredBox(
    color: Brand.char2,
    child: Center(child: Icon(Icons.add_a_photo_outlined, size: 34, color: Brand.ash)),
  );
}
