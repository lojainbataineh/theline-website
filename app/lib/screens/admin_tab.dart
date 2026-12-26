import 'package:material_ui/material_ui.dart';

import '../api/api_client.dart';
import '../api/models.dart';
import '../l10n.dart';
import '../state/app_state.dart';
import '../theme.dart';
import '../widgets/common.dart';
import '../widgets/products_header.dart';
import 'categories_screen.dart';
import 'category_form_screen.dart';
import 'product_form_screen.dart';

/// The shop admin inside the orders app: the owner's sales summary, and for the whole team the product list with
/// its availability switches, adding a product and editing one. Loads when the tab is opened and on pull; the web
/// admin stays as it is.
class AdminTab extends StatefulWidget {
  const AdminTab({super.key, required this.active});

  /// True while the tab is on screen; it loads each time it is opened.
  final bool active;

  @override
  State<AdminTab> createState() => _AdminTabState();
}

class _AdminTabState extends State<AdminTab> {
  List<ProductGroup>? _groups;
  List<CategoryOption> _categories = const [];
  SalesSummary? _summary;
  String? _error;
  String _query = '';
  final Set<int> _saving = {};

  @override
  void initState() {
    super.initState();
    if (widget.active) _load();
  }

  @override
  void didUpdateWidget(AdminTab old) {
    super.didUpdateWidget(old);
    if (widget.active && !old.active) _load();
  }

  Future<void> _load() async {
    final state = AppScope.read(context);
    try {
      final owner = state.user?.isOwner ?? false;
      final results = await Future.wait([state.api.products(), if (owner) state.api.salesSummary()]);
      if (!mounted) return;
      setState(() {
        final catalog = results[0] as ProductCatalog;
        _groups = catalog.groups;
        _categories = catalog.categories;
        _summary = owner ? results[1] as SalesSummary : null;
        _error = null;
      });
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    }
  }

  /// Saves one change; the switch moves at once and goes back if the site refuses.
  Future<void> _save(ProductItem product, {bool? available, int? stockQty, bool clearStock = false}) async {
    final before = (available: product.available, stock: product.stockQty);
    setState(() {
      _saving.add(product.id);
      if (available != null) product.available = available;
      if (clearStock) product.stockQty = null;
      if (stockQty != null) product.stockQty = stockQty;
    });
    try {
      final saved = await AppScope.read(context).api.updateProduct(product.id, available: available, stockQty: stockQty, clearStock: clearStock);
      product
        ..available = saved.available
        ..stockQty = saved.stockQty;
    } on ApiException catch (e) {
      product
        ..available = before.available
        ..stockQty = before.stock;
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.message)));
    } finally {
      if (mounted) setState(() => _saving.remove(product.id));
    }
  }

  /// Opens the product form: a new product, or [product] to edit. Reloads the list after a save.
  Future<void> _openForm([ProductItem? product]) async {
    final saved = await Navigator.push<bool>(
      context,
      MaterialPageRoute(builder: (_) => ProductFormScreen(product: product, categories: _categories)),
    );
    if (saved == true) await _load();
  }

  /// The add-category form straight from the tab. After a save: back here, a message, and the categories
  /// reloaded so "Add product" can choose the new one at once.
  Future<void> _addCategory() async {
    FocusManager.instance.primaryFocus?.unfocus();
    final created = await Navigator.push<CategoryItem>(context, MaterialPageRoute(builder: (_) => const CategoryFormScreen()));
    if (created == null || !mounted) return;
    final messenger = ScaffoldMessenger.of(context)..hideCurrentSnackBar();
    messenger.showSnackBar(SnackBar(content: Text(tr(context, 'category_added').replaceAll('{name}', created.name))));
    await _load();
  }

  /// The owner's categories screen; the product list and the product form's categories reload after it.
  Future<void> _openCategories() async {
    await Navigator.push<void>(context, MaterialPageRoute(builder: (_) => const CategoriesScreen()));
    await _load();
  }

  @override
  Widget build(BuildContext context) {
    final groups = _groups;
    final owner = AppScope.of(context).user?.isOwner ?? false;
    if (groups == null) {
      return Center(child: _error != null ? Text(_error!) : const CircularProgressIndicator());
    }

    final query = _query.trim().toLowerCase();
    final shown = [
      for (final group in groups)
        (name: group.name, products: group.products.where((p) => query.isEmpty || p.name.toLowerCase().contains(query)).toList()),
    ].where((g) => g.products.isNotEmpty).toList();

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        padding: const EdgeInsets.all(14),
        children: [
          if (_summary != null) ...[
            _Heading(tr(context, 'sales_summary')),
            _SummaryView(_summary!),
            const SizedBox(height: 18),
          ],
          if (owner) ...[
            Card(
              child: ListTile(
                leading: const Icon(Icons.category_outlined, color: Brand.orange),
                title: Text(tr(context, 'categories'), style: const TextStyle(fontWeight: FontWeight.w800)),
                subtitle: Text(tr(context, 'categories_hint'), style: const TextStyle(color: Brand.ash)),
                trailing: Icon(Directionality.of(context) == TextDirection.rtl ? Icons.chevron_left : Icons.chevron_right, color: Brand.ash),
                onTap: _openCategories,
              ),
            ),
            const SizedBox(height: 18),
          ],
          ProductsHeader(
            title: tr(context, 'availability'),
            addProductLabel: tr(context, 'add_product'),
            onAddProduct: () => _openForm(),
            // Owner only, like the categories entry (CategoryPolicy on the site).
            addCategoryLabel: owner ? tr(context, 'add_category') : null,
            onAddCategory: owner ? _addCategory : null,
          ),
          TextField(
            onChanged: (value) => setState(() => _query = value),
            decoration: InputDecoration(prefixIcon: const Icon(Icons.search), hintText: tr(context, 'search_products')),
          ),
          const SizedBox(height: 8),
          if (shown.isEmpty)
            Padding(
              padding: const EdgeInsets.only(top: 40),
              child: Center(child: Text(tr(context, 'no_products'), style: const TextStyle(color: Brand.ash))),
            ),
          for (final group in shown) ...[
            Padding(
              padding: const EdgeInsets.fromLTRB(4, 14, 4, 6),
              child: Text(group.name, style: const TextStyle(color: Brand.ash, fontWeight: FontWeight.w800)),
            ),
            for (final product in group.products)
              _ProductRow(
                key: ValueKey(product.id),
                product: product,
                saving: _saving.contains(product.id),
                onToggle: (value) => _save(product, available: value),
                onEdit: () => _openForm(product),
              ),
          ],
        ],
      ),
    );
  }
}

class _Heading extends StatelessWidget {
  const _Heading(this.text);

  final String text;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.fromLTRB(4, 4, 4, 10),
    child: Text(text, style: const TextStyle(fontSize: 19, fontWeight: FontWeight.w900, color: Brand.cream)),
  );
}

class _SummaryView extends StatelessWidget {
  const _SummaryView(this.summary);

  final SalesSummary summary;

  @override
  Widget build(BuildContext context) => Column(
    crossAxisAlignment: CrossAxisAlignment.stretch,
    children: [
      Row(
        children: [
          StatCard(tr(context, 'today_sales'), money(context, summary.today.sales), highlight: true),
          const SizedBox(width: 10),
          StatCard(tr(context, 'orders_count'), '${summary.today.orders}'),
        ],
      ),
      const SizedBox(height: 10),
      Row(
        children: [
          StatCard(tr(context, 'last_30'), money(context, summary.last30.sales)),
          const SizedBox(width: 10),
          StatCard(tr(context, 'orders_count'), '${summary.last30.orders}'),
        ],
      ),
      const SizedBox(height: 10),
      Row(
        children: [
          StatCard(tr(context, 'average_order'), money(context, summary.last30.average)),
          const SizedBox(width: 10),
          StatCard(tr(context, 'cancelled'), '${summary.last30.cancelled}'),
        ],
      ),
      const SizedBox(height: 10),
      Card(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(14, 12, 14, 6),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Text(tr(context, 'top_products'), style: const TextStyle(color: Brand.ash)),
              const SizedBox(height: 6),
              if (summary.topProducts.isEmpty)
                Padding(
                  padding: const EdgeInsets.only(bottom: 8),
                  child: Text(tr(context, 'no_sales'), style: const TextStyle(color: Brand.ash)),
                ),
              for (final top in summary.topProducts)
                Padding(
                  padding: const EdgeInsets.only(bottom: 8),
                  child: Row(
                    children: [
                      Text('×${top.qty}', style: const TextStyle(color: Brand.orange, fontWeight: FontWeight.w900)),
                      const SizedBox(width: 10),
                      Expanded(child: Text(top.name, style: const TextStyle(fontWeight: FontWeight.w700))),
                      Text(money(context, top.sales), style: const TextStyle(color: Brand.ash)),
                    ],
                  ),
                ),
            ],
          ),
        ),
      ),
    ],
  );
}

class _ProductRow extends StatelessWidget {
  const _ProductRow({super.key, required this.product, required this.saving, required this.onToggle, required this.onEdit});

  final ProductItem product;
  final bool saving;
  final ValueChanged<bool> onToggle;
  final VoidCallback onEdit;

  @override
  Widget build(BuildContext context) {
    final stock = product.stockQty == null ? tr(context, 'stock_unlimited') : '${product.stockQty}';
    final notes = [
      money(context, product.unitPrice),
      '${tr(context, 'stock')}: $stock',
      if (!product.listedOnMenu) tr(context, 'hidden_on_menu'),
    ].join(' · ');

    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: Card(
        child: ListTile(
          onTap: saving ? null : onEdit,
          leading: ClipRRect(
            borderRadius: BorderRadius.circular(8),
            child: SizedBox(
              width: 44,
              height: 44,
              child: product.imageUrl == null
                  ? const ColoredBox(color: Brand.char2)
                  : Image.network(
                      product.imageUrl!,
                      fit: BoxFit.cover,
                      cacheWidth: 132,
                      errorBuilder: (_, _, _) => const ColoredBox(color: Brand.char2),
                    ),
            ),
          ),
          title: Text(
            product.name,
            style: TextStyle(fontWeight: FontWeight.w800, color: product.available ? Brand.cream : Brand.ash),
          ),
          subtitle: Text(
            product.available ? notes : '${tr(context, 'unavailable')} · $notes',
            style: TextStyle(color: product.available ? Brand.ash : Brand.orange),
          ),
          trailing: Switch(
            value: product.available,
            activeThumbColor: Brand.green,
            onChanged: saving ? null : onToggle,
          ),
        ),
      ),
    );
  }
}
