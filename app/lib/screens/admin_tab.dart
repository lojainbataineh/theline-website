import 'dart:async';

import 'package:material_ui/material_ui.dart';

import '../api/api_client.dart';
import '../api/models.dart';
import '../l10n.dart';
import '../state/app_state.dart';
import '../theme.dart';
import '../widgets/common.dart';
import '../widgets/list_states.dart';
import '../widgets/products_header.dart';
import 'categories_screen.dart';
import 'category_form_screen.dart';
import 'category_products_screen.dart';
import 'product_form_screen.dart';
import '../widgets/powered_by.dart';

/// The shop admin inside the orders app: the owner's sales summary, and for the whole team the menu lists
/// (categories in menu order with their counts). A list opens its products with their availability switches; the
/// search finds a product in every list and opens it in its own. Loads when the tab is opened and on pull.
class AdminTab extends StatefulWidget {
  const AdminTab({super.key, required this.active});

  /// True while the tab is on screen; it loads each time it is opened.
  final bool active;

  @override
  State<AdminTab> createState() => _AdminTabState();
}

class _AdminTabState extends State<AdminTab> {
  /// The list opened last, marked on its card. Kept while the app runs only (the session), never saved.
  static String? _lastOpened;

  ProductCategoryList? _lists;
  SalesSummary? _summary;
  String? _error;

  final _search = TextEditingController();
  Timer? _debounce;
  int _searchRequest = 0;
  List<ProductItem>? _found;
  bool _searching = false;
  String? _searchError;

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

  @override
  void dispose() {
    _debounce?.cancel();
    _search.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    final state = AppScope.read(context);
    if (_error != null) setState(() => _error = null);
    try {
      final owner = state.user?.isOwner ?? false;
      final results = await Future.wait([state.api.productCategories(), if (owner) state.api.salesSummary()]);
      if (!mounted) return;
      setState(() {
        _lists = results[0] as ProductCategoryList;
        _summary = owner ? results[1] as SalesSummary : null;
        _error = null;
      });
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    }
  }

  /// Fresh counts from a switch in a list: the cards update without reloading.
  void _applyCounts(Map<int?, CategoryCounts> counts) {
    if (mounted && (_lists?.apply(counts) ?? false)) setState(() {});
  }

  void _onSearch(String _) {
    _debounce?.cancel();
    if (_search.text.trim().isEmpty) {
      _searchRequest++;
      setState(() {
        _found = null;
        _searching = false;
        _searchError = null;
      });
      return;
    }
    setState(() => _searching = true);
    _debounce = Timer(const Duration(milliseconds: 350), _runSearch);
  }

  Future<void> _runSearch() async {
    final request = ++_searchRequest;
    setState(() {
      _searching = true;
      _searchError = null;
    });
    try {
      final page = await AppScope.read(context).api.productPage(search: _search.text, perPage: 30);
      if (mounted && request == _searchRequest) setState(() => _found = page.items);
    } on ApiException catch (e) {
      if (mounted && request == _searchRequest) setState(() => _searchError = e.message);
    } finally {
      if (mounted && request == _searchRequest) setState(() => _searching = false);
    }
  }

  /// Opens a list; [query] filters it (a product found by the search).
  Future<void> _openList(ProductCategory list, {String query = ''}) async {
    FocusManager.instance.primaryFocus?.unfocus();
    setState(() => _lastOpened = list.filter);
    await Navigator.push<void>(
      context,
      MaterialPageRoute(
        builder: (_) => CategoryProductsScreen(
          category: list,
          categories: _lists?.categories ?? const [],
          initialQuery: query,
          onCounts: _applyCounts,
          onChanged: _load,
        ),
      ),
    );
  }

  /// A found product opens in its own list (its menu section first; "other products" when in none).
  void _openFound(ProductItem product) {
    final lists = _lists?.items ?? const <ProductCategory>[];
    final wanted = product.categoryIds.isEmpty ? <int?>[null] : product.categoryIds;
    for (final id in wanted) {
      final list = lists.where((l) => l.id == id).firstOrNull;
      if (list != null) {
        _openList(list, query: product.name);
        return;
      }
    }
    ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(tr(context, 'in_no_list'))));
  }

  String _listNames(ProductItem product) {
    final lists = _lists?.items ?? const <ProductCategory>[];
    final names = [
      for (final id in product.categoryIds) ?lists.where((l) => l.id == id).firstOrNull?.name,
    ];
    if (product.categoryIds.isEmpty) names.add(lists.where((l) => l.id == null).firstOrNull?.name ?? tr(context, 'in_no_list'));

    return names.join('، ');
  }

  /// Opens the product form for a new product. Reloads the lists after a save.
  Future<void> _openForm() async {
    FocusManager.instance.primaryFocus?.unfocus();
    final saved = await Navigator.push<bool>(
      context,
      MaterialPageRoute(builder: (_) => ProductFormScreen(categories: _lists?.categories ?? const [])),
    );
    if (saved == true) await _load();
  }

  /// The add-category form straight from the tab. After a save: back here, a message, and the lists reloaded so
  /// "Add product" can choose the new one at once.
  Future<void> _addCategory() async {
    FocusManager.instance.primaryFocus?.unfocus();
    final created = await Navigator.push<CategoryItem>(context, MaterialPageRoute(builder: (_) => const CategoryFormScreen()));
    if (created == null || !mounted) return;
    final messenger = ScaffoldMessenger.of(context)..hideCurrentSnackBar();
    messenger.showSnackBar(SnackBar(content: Text(tr(context, 'category_added').replaceAll('{name}', created.name))));
    await _load();
  }

  /// The owner's categories screen; the lists reload after it.
  Future<void> _openCategories() async {
    FocusManager.instance.primaryFocus?.unfocus();
    await Navigator.push<void>(context, MaterialPageRoute(builder: (_) => const CategoriesScreen()));
    await _load();
  }

  @override
  Widget build(BuildContext context) {
    final lists = _lists;
    final owner = AppScope.of(context).user?.isOwner ?? false;
    final searching = _search.text.trim().isNotEmpty;

    return RefreshIndicator(
      onRefresh: () async {
        await _load();
        if (searching) await _runSearch();
      },
      child: ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.all(14),
        children: [
          if (_summary != null) ...[
            _Heading(tr(context, 'sales_summary')),
            SummaryView(_summary!),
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
            onAddProduct: _openForm,
            // Owner only, like the categories entry (CategoryPolicy on the site).
            addCategoryLabel: owner ? tr(context, 'add_category') : null,
            onAddCategory: owner ? _addCategory : null,
          ),
          TextField(
            controller: _search,
            onChanged: _onSearch,
            textInputAction: TextInputAction.search,
            decoration: InputDecoration(
              prefixIcon: const Icon(Icons.search),
              hintText: tr(context, 'search_all_products'),
              suffixIcon: searching
                  ? IconButton(
                      icon: const Icon(Icons.close),
                      tooltip: tr(context, 'close'),
                      onPressed: () {
                        _search.clear();
                        _onSearch('');
                      },
                    )
                  : null,
            ),
          ),
          const SizedBox(height: 12),
          if (searching)
            ..._searchResults()
          else if (lists == null && _error != null)
            ErrorState(message: _error!, onRetry: _load)
          else if (lists == null)
            const SkeletonCards(count: 5, height: 80)
          else if (lists.items.isEmpty)
            EmptyState(icon: Icons.menu_book_outlined, text: tr(context, 'no_lists'), hint: owner ? tr(context, 'no_lists_hint') : null)
          else ...[
            if (_error != null)
              Padding(
                padding: const EdgeInsets.only(bottom: 8),
                child: Text(_error!, style: const TextStyle(color: Brand.red)),
              ),
            for (final list in lists.items)
              _ListCard(
                key: ValueKey('list-${list.filter}'),
                list: list,
                lastOpened: _lastOpened == list.filter,
                onTap: () => _openList(list),
              ),
          ],
          const PoweredBy(),
        ],
      ),
    );
  }

  List<Widget> _searchResults() {
    final found = _found;
    if (_searchError != null) return [ErrorState(message: _searchError!, onRetry: _runSearch)];
    if (found == null || (_searching && found.isEmpty)) return [const SkeletonCards(count: 3)];
    if (found.isEmpty) return [EmptyState(icon: Icons.search_off_rounded, text: tr(context, 'no_matches'))];

    return [
      for (final product in found)
        Padding(
          key: ValueKey('found-${product.id}'),
          padding: const EdgeInsets.only(bottom: 8),
          child: Card(
            child: ListTile(
              onTap: () => _openFound(product),
              leading: _Thumb(url: product.imageUrl, icon: Icons.local_cafe_outlined),
              title: Text(product.name, style: const TextStyle(fontWeight: FontWeight.w800)),
              subtitle: Text(
                [money(context, product.unitPrice), _listNames(product), if (!product.available) tr(context, 'unavailable')].join(' · '),
                style: TextStyle(color: product.available ? Brand.ash : Brand.orange),
              ),
              trailing: Icon(Directionality.of(context) == TextDirection.rtl ? Icons.chevron_left : Icons.chevron_right, color: Brand.ash),
            ),
          ),
        ),
    ];
  }
}

/// A menu list: its banner thumbnail (or an icon), name, "12 منتج · 10 متوفر", and marks for a list hidden from
/// the menu and for the list opened last.
class _ListCard extends StatelessWidget {
  const _ListCard({super.key, required this.list, required this.lastOpened, required this.onTap});

  final ProductCategory list;
  final bool lastOpened;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final counts = list.counts;

    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: Card(
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(16),
          side: lastOpened ? const BorderSide(color: Brand.orange, width: 1.5) : BorderSide.none,
        ),
        clipBehavior: Clip.antiAlias,
        child: InkWell(
          onTap: onTap,
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
            child: Row(
              children: [
                _Thumb(url: list.imageUrl, icon: list.id == null ? Icons.more_horiz_rounded : Icons.restaurant_menu_rounded, size: 52),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        list.name,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: list.visible ? Brand.cream : Brand.ash),
                      ),
                      const SizedBox(height: 3),
                      Text(
                        countsLine(context, counts.products, counts.available, counts.hidden),
                        style: TextStyle(color: counts.available < counts.products ? Brand.orange : Brand.ash),
                      ),
                      if (!list.visible || lastOpened) ...[
                        const SizedBox(height: 6),
                        Wrap(
                          spacing: 6,
                          runSpacing: 4,
                          children: [
                            if (!list.visible) _Tag(tr(context, 'hidden_list'), Icons.visibility_off_outlined),
                            if (lastOpened) _Tag(tr(context, 'last_opened'), Icons.history_rounded),
                          ],
                        ),
                      ],
                    ],
                  ),
                ),
                Icon(Directionality.of(context) == TextDirection.rtl ? Icons.chevron_left : Icons.chevron_right, color: Brand.ash),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

class _Tag extends StatelessWidget {
  const _Tag(this.text, this.icon);

  final String text;
  final IconData icon;

  @override
  Widget build(BuildContext context) => Container(
    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
    decoration: BoxDecoration(color: Brand.char2, borderRadius: BorderRadius.circular(20)),
    child: Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Icon(icon, size: 14, color: Brand.ash),
        const SizedBox(width: 4),
        Text(text, style: const TextStyle(fontSize: 12, color: Brand.ash, fontWeight: FontWeight.w700)),
      ],
    ),
  );
}

class _Thumb extends StatelessWidget {
  const _Thumb({required this.url, required this.icon, this.size = 44});

  final String? url;
  final IconData icon;
  final double size;

  @override
  Widget build(BuildContext context) {
    final placeholder = ColoredBox(color: Brand.char2, child: Icon(icon, color: Brand.ash));

    return ClipRRect(
      borderRadius: BorderRadius.circular(10),
      child: SizedBox(
        width: size,
        height: size,
        child: url == null
            ? placeholder
            : Image.network(url!, fit: BoxFit.cover, cacheWidth: (size * 3).round(), errorBuilder: (_, _, _) => placeholder),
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

/// The owner's sales figures: the admin tab and the Reports section.
class SummaryView extends StatelessWidget {
  const SummaryView(this.summary, {super.key});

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
