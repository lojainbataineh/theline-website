import 'package:material_ui/material_ui.dart';

import '../api/api_client.dart';
import '../api/models.dart';
import '../l10n.dart';
import '../state/app_state.dart';
import '../theme.dart';
import 'category_form_screen.dart';
import '../widgets/powered_by.dart';

/// The owner's categories, in menu order: names, product count and the "shown on the menu" switch, with search.
/// Tapping one edits it; "Add category" opens an empty form. Changes reach the web admin and the menu at once.
class CategoriesScreen extends StatefulWidget {
  const CategoriesScreen({super.key});

  @override
  State<CategoriesScreen> createState() => _CategoriesScreenState();
}

class _CategoriesScreenState extends State<CategoriesScreen> {
  CategoryList? _list;
  String? _error;
  String _query = '';
  final Set<int> _saving = {};

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => _load());
  }

  Future<void> _load() async {
    try {
      final list = await AppScope.read(context).api.categories();
      if (mounted) {
        setState(() {
          _list = list;
          _error = null;
        });
      }
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    }
  }

  /// The switch moves at once and goes back if the site refuses.
  Future<void> _setVisible(CategoryItem category, bool visible) async {
    final messenger = ScaffoldMessenger.of(context);
    setState(() {
      _saving.add(category.id);
      category.visible = visible;
    });
    try {
      category.visible = (await AppScope.read(context).api.setCategoryVisible(category.id, visible)).visible;
    } on ApiException catch (e) {
      category.visible = !visible;
      messenger.showSnackBar(SnackBar(content: Text(e.message)));
    } finally {
      if (mounted) setState(() => _saving.remove(category.id));
    }
  }

  Future<void> _open([CategoryItem? category]) async {
    // Coming back must not reopen the keyboard on the field that had it.
    FocusManager.instance.primaryFocus?.unfocus();
    await Navigator.push<CategoryItem>(
      context,
      MaterialPageRoute(
        builder: (_) => CategoryFormScreen(category: category, nextSort: _list?.nextSort ?? 1),
      ),
    );
    await _load();
  }

  @override
  Widget build(BuildContext context) {
    final list = _list;
    final query = _query.trim().toLowerCase();
    final shown = list?.items.where((c) => query.isEmpty || '${c.nameAr} ${c.nameEn} ${c.slug}'.toLowerCase().contains(query)).toList();

    return Scaffold(
      appBar: AppBar(title: Text(tr(context, 'categories'))),
      floatingActionButton: list == null
          ? null
          : FloatingActionButton.extended(onPressed: () => _open(), icon: const Icon(Icons.add), label: Text(tr(context, 'add_category'))),
      body: list == null
          ? Center(
              child: _error == null
                  ? const CircularProgressIndicator()
                  : Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Text(_error!, textAlign: TextAlign.center),
                        const SizedBox(height: 12),
                        FilledButton(onPressed: _load, child: Text(tr(context, 'retry'))),
                      ],
                    ),
            )
          : RefreshIndicator(
              onRefresh: _load,
              child: ListView(
                padding: const EdgeInsets.fromLTRB(14, 14, 14, 100),
                children: [
                  TextField(
                    onChanged: (value) => setState(() => _query = value),
                    decoration: InputDecoration(prefixIcon: const Icon(Icons.search), hintText: tr(context, 'search_categories')),
                  ),
                  const SizedBox(height: 12),
                  if (shown!.isEmpty)
                    Padding(
                      padding: const EdgeInsets.only(top: 40),
                      child: Center(
                        child: Text(tr(context, 'no_categories'), style: const TextStyle(color: Brand.ash)),
                      ),
                    ),
                  for (final category in shown)
                    _CategoryRow(
                      key: ValueKey(category.id),
                      category: category,
                      saving: _saving.contains(category.id),
                      onToggle: (value) => _setVisible(category, value),
                      onTap: () => _open(category),
                    ),
                  const PoweredBy(),
                ],
              ),
            ),
    );
  }
}

class _CategoryRow extends StatelessWidget {
  const _CategoryRow({super.key, required this.category, required this.saving, required this.onToggle, required this.onTap});

  final CategoryItem category;
  final bool saving;
  final ValueChanged<bool> onToggle;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final picture = category.tabIconUrl ?? category.imageUrl;
    final english = AppScope.of(context).locale == 'en';
    final notes = [
      english ? category.nameAr : category.nameEn,
      productsCount(context, category.productsCount),
      if (!category.visible) tr(context, 'hidden'),
    ].join(' · ');

    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: Card(
        child: ListTile(
          onTap: saving ? null : onTap,
          leading: ClipRRect(
            borderRadius: BorderRadius.circular(22),
            child: SizedBox(
              width: 44,
              height: 44,
              child: picture == null
                  ? const ColoredBox(
                      color: Brand.char2,
                      child: Icon(Icons.category_outlined, color: Brand.ash),
                    )
                  : Image.network(
                      picture,
                      fit: BoxFit.cover,
                      cacheWidth: 132,
                      errorBuilder: (_, _, _) => const ColoredBox(color: Brand.char2),
                    ),
            ),
          ),
          title: Text(
            english ? category.nameEn : category.nameAr,
            style: TextStyle(fontWeight: FontWeight.w800, color: category.visible ? Brand.cream : Brand.ash),
          ),
          subtitle: Text(notes, style: TextStyle(color: category.visible ? Brand.ash : Brand.orange)),
          trailing: Tooltip(
            message: tr(context, 'visible_on_menu'),
            child: Switch(value: category.visible, activeThumbColor: Brand.green, onChanged: saving ? null : onToggle),
          ),
        ),
      ),
    );
  }
}
