import 'dart:async';

import 'package:material_ui/material_ui.dart';

import '../api/api_client.dart';
import '../api/models.dart';
import '../l10n.dart';
import '../state/app_state.dart';
import '../widgets/list_states.dart';
import '../widgets/product_row.dart';
import 'product_form_screen.dart';
import '../widgets/powered_by.dart';

/// One menu list's products, loaded a page at a time, with a search inside the list and the availability switch.
/// A switch moves at once; its answer brings fresh counts, handed to [onCounts] so the lists screen updates
/// without reloading. A refused change goes back with a message.
class CategoryProductsScreen extends StatefulWidget {
  const CategoryProductsScreen({
    super.key,
    required this.category,
    required this.categories,
    required this.onCounts,
    required this.onChanged,
    this.initialQuery = '',
  });

  final ProductCategory category;

  /// Every category, for the product form.
  final List<CategoryOption> categories;
  final ValueChanged<Map<int?, CategoryCounts>> onCounts;

  /// A product was edited in its form: the lists screen reloads.
  final VoidCallback onChanged;

  /// Set when opened from the search on the lists screen.
  final String initialQuery;

  @override
  State<CategoryProductsScreen> createState() => _CategoryProductsScreenState();
}

class _CategoryProductsScreenState extends State<CategoryProductsScreen> {
  static const _perPage = 30;

  late final _search = TextEditingController(text: widget.initialQuery);
  final _scroll = ScrollController();
  final List<ProductItem> _items = [];
  final Set<int> _saving = {};
  Timer? _debounce;

  /// Bumped on each new list (search or refresh), so an older answer that arrives late is dropped.
  int _request = 0;
  int _page = 0;
  bool _hasMore = true;
  bool _loading = false;
  bool _firstLoad = true;
  String? _error;

  @override
  void initState() {
    super.initState();
    _scroll.addListener(_maybeLoadMore);
    WidgetsBinding.instance.addPostFrameCallback((_) => _reload());
  }

  @override
  void dispose() {
    _debounce?.cancel();
    _search.dispose();
    _scroll.dispose();
    super.dispose();
  }

  /// From page 1: on open, after a search change, and on pull.
  Future<void> _reload() async {
    final request = ++_request;
    setState(() {
      _page = 0;
      _hasMore = true;
      _error = null;
      _loading = false;
    });
    await _loadPage(request, reset: true);
  }

  void _maybeLoadMore() {
    if (_scroll.position.extentAfter < 400) _loadPage(_request);
  }

  Future<void> _loadPage(int request, {bool reset = false}) async {
    if (_loading || !_hasMore) return;
    _loading = true;
    try {
      final page = await AppScope.read(context).api.productPage(
        category: widget.category.filter,
        search: _search.text,
        page: _page + 1,
        perPage: _perPage,
      );
      if (!mounted || request != _request) return;
      setState(() {
        if (reset) _items.clear();
        _items.addAll(page.items.where((p) => !_items.any((shown) => shown.id == p.id)));
        _page = page.page;
        _hasMore = page.hasMore;
        _error = null;
        _firstLoad = false;
      });
    } on ApiException catch (e) {
      if (mounted && request == _request) setState(() => _error = e.message);
    } finally {
      if (request == _request) _loading = false;
    }
    // A short first page on a tall screen: keep filling until it scrolls.
    if (mounted && request == _request && _hasMore && _error == null) {
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (mounted && _scroll.hasClients && _scroll.position.maxScrollExtent == 0) _loadPage(request);
      });
    }
  }

  void _onSearch(String _) {
    _debounce?.cancel();
    _debounce = Timer(const Duration(milliseconds: 350), _reload);
  }

  Future<void> _toggle(ProductItem product, bool available) async {
    final messenger = ScaffoldMessenger.of(context);
    final failed = tr(context, 'switch_failed').replaceAll('{name}', product.name);
    setState(() {
      _saving.add(product.id);
      product.available = available;
    });
    try {
      final saved = await AppScope.read(context).api.updateProduct(product.id, available: available);
      product.available = saved.product.available;
      widget.onCounts(saved.counts);
    } on ApiException catch (e) {
      product.available = !available;
      messenger
        ..hideCurrentSnackBar()
        ..showSnackBar(SnackBar(content: Text('$failed\n${e.message}')));
    } finally {
      if (mounted) setState(() => _saving.remove(product.id));
    }
  }

  Future<void> _edit(ProductItem product) async {
    FocusManager.instance.primaryFocus?.unfocus();
    final saved = await Navigator.push<bool>(
      context,
      MaterialPageRoute(builder: (_) => ProductFormScreen(product: product, categories: widget.categories)),
    );
    if (saved != true || !mounted) return;
    widget.onChanged();
    await _reload();
  }

  @override
  Widget build(BuildContext context) {
    final searching = _search.text.trim().isNotEmpty;

    return Scaffold(
      appBar: AppBar(title: Text(widget.category.name)),
      body: RefreshIndicator(
        onRefresh: _reload,
        child: ListView(
          controller: _scroll,
          physics: const AlwaysScrollableScrollPhysics(),
          padding: const EdgeInsets.fromLTRB(14, 12, 14, 32),
          children: [
            TextField(
              controller: _search,
              onChanged: _onSearch,
              textInputAction: TextInputAction.search,
              decoration: InputDecoration(
                prefixIcon: const Icon(Icons.search),
                hintText: tr(context, 'search_in_list'),
                suffixIcon: searching
                    ? IconButton(
                        icon: const Icon(Icons.close),
                        tooltip: tr(context, 'close'),
                        onPressed: () {
                          _search.clear();
                          _reload();
                        },
                      )
                    : null,
              ),
            ),
            const SizedBox(height: 12),
            if (_firstLoad && _error == null)
              const SkeletonCards()
            else if (_items.isEmpty && _error != null)
              ErrorState(message: _error!, onRetry: _reload)
            else if (_items.isEmpty && !_loading)
              EmptyState(
                icon: searching ? Icons.search_off_rounded : Icons.inventory_2_outlined,
                text: tr(context, searching ? 'no_matches' : 'no_products_here'),
              ),
            for (final product in _items)
              ProductRow(
                key: ValueKey(product.id),
                product: product,
                saving: _saving.contains(product.id),
                onToggle: (value) => _toggle(product, value),
                onEdit: () => _edit(product),
              ),
            if (_items.isNotEmpty && _error != null)
              Center(
                child: TextButton.icon(
                  onPressed: () => _loadPage(_request),
                  icon: const Icon(Icons.refresh),
                  label: Text(tr(context, 'retry')),
                ),
              )
            else if (_items.isNotEmpty && _hasMore)
              const Padding(
                padding: EdgeInsets.all(16),
                child: Center(child: SizedBox(width: 24, height: 24, child: CircularProgressIndicator(strokeWidth: 2.5))),
              ),
            const PoweredBy(),
          ],
        ),
      ),
    );
  }
}
