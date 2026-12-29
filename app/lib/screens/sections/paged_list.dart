import 'package:material_ui/material_ui.dart';

import '../../api/api_client.dart';
import '../../l10n.dart';
import '../../state/app_state.dart';
import '../../widgets/list_states.dart';
import '../../widgets/powered_by.dart';

/// A list from a paginated admin endpoint (30 a page): pull to refresh, the next page near the end,
/// and the shared loading, empty and error states. [header] sits above the rows (search, filters, counts).
class PagedJsonList extends StatefulWidget {
  const PagedJsonList({
    super.key,
    required this.path,
    required this.itemBuilder,
    required this.emptyIcon,
    required this.emptyText,
    this.emptyHint,
    this.query = const {},
    this.header,
    this.onLoaded,
  });

  final String path;
  final Map<String, dynamic> query;
  final Widget Function(BuildContext context, Map<String, dynamic> row, VoidCallback reload) itemBuilder;
  final IconData emptyIcon;
  final String emptyText;
  final String? emptyHint;
  final Widget? header;

  /// The whole first page's answer, for screens that show a figure from it (the unread count).
  final void Function(Map<String, dynamic> body)? onLoaded;

  @override
  State<PagedJsonList> createState() => PagedJsonListState();
}

class PagedJsonListState extends State<PagedJsonList> {
  final List<Map<String, dynamic>> _rows = [];
  int _page = 0;
  int _lastPage = 1;
  bool _loading = false;
  String? _error;
  int _generation = 0;

  @override
  void initState() {
    super.initState();
    reload();
  }

  @override
  void didUpdateWidget(PagedJsonList oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.path != widget.path || !_sameQuery(oldWidget.query, widget.query)) {
      reload();
    }
  }

  bool _sameQuery(Map<String, dynamic> a, Map<String, dynamic> b) => a.toString() == b.toString();

  Future<void> reload() async {
    _generation++;
    setState(() {
      _rows.clear();
      _page = 0;
      _lastPage = 1;
      _error = null;
      _loading = false;
    });
    await _next();
  }

  Future<void> _next() async {
    if (_loading || _page >= _lastPage) {
      return;
    }
    final generation = _generation;
    setState(() => _loading = true);
    try {
      final body = await AppScope.read(context).api.getJson(widget.path, query: {...widget.query, 'page': _page + 1});
      if (!mounted || generation != _generation) {
        return;
      }
      final meta = (body['meta'] as Map?)?.cast<String, dynamic>() ?? {};
      setState(() {
        _rows.addAll(((body['data'] as List?) ?? []).map((row) => (row as Map).cast<String, dynamic>()));
        _page = meta['current_page'] ?? _page + 1;
        _lastPage = meta['last_page'] ?? _page;
        _loading = false;
      });
      if (_page == 1) {
        widget.onLoaded?.call(body);
      }
    } on ApiException catch (e) {
      if (mounted && generation == _generation) {
        setState(() {
          _error = e.message;
          _loading = false;
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final children = <Widget>[
      ?widget.header,
      if (_error != null && _rows.isEmpty) ErrorState(message: _error!, onRetry: reload),
      if (_error == null && !_loading && _rows.isEmpty) EmptyState(icon: widget.emptyIcon, text: widget.emptyText, hint: widget.emptyHint),
      for (final row in _rows) widget.itemBuilder(context, row, reload),
      if (_loading)
        const Padding(
          padding: EdgeInsets.all(24),
          child: Center(child: CircularProgressIndicator()),
        ),
      if (!_loading && _page < _lastPage)
        Padding(
          padding: const EdgeInsets.all(12),
          child: OutlinedButton(onPressed: _next, child: Text(tr(context, 'load_more'))),
        ),
    ];

    return RefreshIndicator(
      onRefresh: reload,
      child: NotificationListener<ScrollNotification>(
        onNotification: (note) {
          if (note.metrics.extentAfter < 300) {
            _next();
          }
          return false;
        },
        child: ListView(
          physics: const AlwaysScrollableScrollPhysics(),
          padding: const EdgeInsets.fromLTRB(14, 10, 14, 24),
          children: [...children, const PoweredBy()],
        ),
      ),
    );
  }
}
