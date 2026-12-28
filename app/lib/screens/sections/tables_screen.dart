import 'package:flutter/services.dart';
import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../api/api_client.dart';
import '../../l10n.dart';
import '../../state/app_state.dart';
import '../../theme.dart';
import '../../widgets/common.dart';
import '../../widgets/list_states.dart';
import '../../widgets/powered_by.dart';

/// Tables and street units with their QR cards (the web admin's "Sales units"): add, switch on or off, change the
/// number, delete one without orders, and show its QR code to scan or its link to copy.
class TablesScreen extends StatefulWidget {
  const TablesScreen({super.key});

  @override
  State<TablesScreen> createState() => _TablesScreenState();
}

class _TablesScreenState extends State<TablesScreen> {
  List<Map<String, dynamic>>? _units;
  String? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    try {
      final body = await AppScope.read(context).api.getJson('/sales-units');
      if (mounted) {
        setState(() {
          _units = ((body['data'] as List?) ?? []).map((u) => (u as Map).cast<String, dynamic>()).toList();
          _error = null;
        });
      }
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    }
  }

  Future<void> _run(Future<void> Function() action, {String? done}) async {
    try {
      await action();
      if (mounted && done != null) toast(context, done);
      await _load();
    } on ApiException catch (e) {
      if (mounted) toast(context, e.message);
    }
  }

  Future<void> _edit([Map<String, dynamic>? unit]) async {
    final result = await showDialog<({String kind, int number})>(
      context: context,
      builder: (_) => _UnitDialog(unit: unit),
    );
    if (result == null || !mounted) return;
    final api = AppScope.read(context).api;
    await _run(
      () => unit == null
          ? api.sendJson('POST', '/sales-units', {'kind': result.kind, 'number': result.number, 'active': true})
          : api.sendJson('PATCH', '/sales-units/${unit['id']}', {'kind': result.kind, 'number': result.number}),
      done: tr(context, 'saved'),
    );
  }

  Future<void> _delete(Map<String, dynamic> unit) async {
    final yes = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: Text(tr(context, 'unit_delete_q')),
        content: Text(unit['label'] ?? ''),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context, false), child: Text(tr(context, 'back'))),
          FilledButton(onPressed: () => Navigator.pop(context, true), child: Text(tr(context, 'delete'))),
        ],
      ),
    );
    if (yes == true && mounted) {
      await _run(() => AppScope.read(context).api.sendJson('DELETE', '/sales-units/${unit['id']}'), done: tr(context, 'deleted'));
    }
  }

  @override
  Widget build(BuildContext context) {
    final units = _units;

    return Scaffold(
      appBar: AppBar(title: Text(tr(context, 'sec_tables'))),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: _edit,
        icon: const Icon(Icons.add),
        label: Text(tr(context, 'unit_add')),
      ),
      body: units == null
          ? (_error != null ? ErrorState(message: _error!, onRetry: _load) : const Center(child: CircularProgressIndicator()))
          : RefreshIndicator(
              onRefresh: _load,
              child: ListView(
                physics: const AlwaysScrollableScrollPhysics(),
                padding: const EdgeInsets.fromLTRB(14, 10, 14, 90),
                children: [
                  if (units.isEmpty) EmptyState(icon: Icons.table_restaurant_outlined, text: tr(context, 'no_units')),
                  for (final unit in units)
                    Card(
                      margin: const EdgeInsets.only(bottom: 8),
                      child: ListTile(
                        leading: Icon(unit['kind'] == 'table' ? Icons.table_restaurant : Icons.storefront, color: Brand.orange),
                        title: Text(unit['label'] ?? '', style: const TextStyle(fontWeight: FontWeight.w800)),
                        subtitle: Text(
                          '${unit['code']} · ${tr(context, 'orders_count')}: ${unit['orders_count']}',
                          style: const TextStyle(color: Brand.ash),
                        ),
                        onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => QrCardScreen(unit: unit))),
                        trailing: Row(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            Switch(
                              value: unit['active'] == true,
                              onChanged: (on) =>
                                  _run(() => AppScope.read(context).api.sendJson('PATCH', '/sales-units/${unit['id']}', {'active': on})),
                            ),
                            PopupMenuButton<String>(
                              onSelected: (choice) => choice == 'edit' ? _edit(unit) : _delete(unit),
                              itemBuilder: (context) => [
                                PopupMenuItem(value: 'edit', child: Text(tr(context, 'edit'))),
                                if (unit['can_delete'] == true) PopupMenuItem(value: 'delete', child: Text(tr(context, 'delete'))),
                              ],
                            ),
                          ],
                        ),
                      ),
                    ),
                  if (units.any((u) => u['can_delete'] != true))
                    Padding(
                      padding: const EdgeInsets.all(8),
                      child: Text(tr(context, 'unit_keep_hint'), style: const TextStyle(color: Brand.ash)),
                    ),
                  const PoweredBy(),
                ],
              ),
            ),
    );
  }
}

class _UnitDialog extends StatefulWidget {
  const _UnitDialog({this.unit});

  final Map<String, dynamic>? unit;

  @override
  State<_UnitDialog> createState() => _UnitDialogState();
}

class _UnitDialogState extends State<_UnitDialog> {
  late String _kind = widget.unit?['kind'] ?? 'table';
  late final _number = TextEditingController(text: widget.unit?['number']?.toString() ?? '');

  @override
  void dispose() {
    _number.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final number = int.tryParse(_number.text);
    final valid = number != null && number >= 1 && number <= 999;

    return AlertDialog(
      title: Text(tr(context, widget.unit == null ? 'unit_add' : 'edit')),
      content: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          SegmentedButton<String>(
            segments: [
              ButtonSegment(value: 'table', label: Text(tr(context, 'unit_table'))),
              ButtonSegment(value: 'street', label: Text(tr(context, 'unit_street'))),
            ],
            selected: {_kind},
            onSelectionChanged: (set) => setState(() => _kind = set.first),
          ),
          const SizedBox(height: 12),
          TextField(
            controller: _number,
            keyboardType: TextInputType.number,
            inputFormatters: [FilteringTextInputFormatter.digitsOnly, LengthLimitingTextInputFormatter(3)],
            decoration: InputDecoration(labelText: tr(context, 'unit_number'), helperText: '1–999'),
            onChanged: (_) => setState(() {}),
          ),
        ],
      ),
      actions: [
        TextButton(onPressed: () => Navigator.pop(context), child: Text(tr(context, 'back'))),
        FilledButton(
          onPressed: valid ? () => Navigator.pop(context, (kind: _kind, number: number)) : null,
          child: Text(tr(context, 'save')),
        ),
      ],
    );
  }
}

/// One unit's QR card: the code drawn from the site's own modules (the same code the web admin prints) and its link.
class QrCardScreen extends StatefulWidget {
  const QrCardScreen({super.key, required this.unit});

  final Map<String, dynamic> unit;

  @override
  State<QrCardScreen> createState() => _QrCardScreenState();
}

class _QrCardScreenState extends State<QrCardScreen> {
  List<String>? _rows;
  String? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    try {
      final body = await AppScope.read(context).api.getJson('/sales-units/${widget.unit['id']}/qr', query: {'format': 'rows'});
      if (mounted) setState(() => _rows = ((body['rows'] as List?) ?? []).cast<String>());
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    }
  }

  @override
  Widget build(BuildContext context) {
    final url = widget.unit['qr_url'] as String? ?? '';
    final rows = _rows;

    return Scaffold(
      appBar: AppBar(title: Text(widget.unit['label'] ?? '')),
      body: ListView(
        padding: const EdgeInsets.all(20),
        children: [
          Center(
            child: Container(
              width: 280,
              height: 280,
              padding: const EdgeInsets.all(8),
              decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(16)),
              child: rows == null
                  ? Center(
                      child: _error != null
                          ? Text(_error!, style: const TextStyle(color: Colors.black))
                          : const CircularProgressIndicator(),
                    )
                  : CustomPaint(painter: QrPainter(rows)),
            ),
          ),
          const SizedBox(height: 16),
          Text(
            widget.unit['label'] ?? '',
            textAlign: TextAlign.center,
            style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w900),
          ),
          if (widget.unit['active'] != true)
            Padding(
              padding: const EdgeInsets.only(top: 6),
              child: Text(
                tr(context, 'unit_off'),
                textAlign: TextAlign.center,
                style: const TextStyle(color: Brand.red),
              ),
            ),
          const SizedBox(height: 12),
          SelectableText(
            url,
            textAlign: TextAlign.center,
            textDirection: TextDirection.ltr,
            style: const TextStyle(color: Brand.ash),
          ),
          const SizedBox(height: 16),
          Row(
            children: [
              Expanded(
                child: OutlinedButton.icon(
                  onPressed: () {
                    Clipboard.setData(ClipboardData(text: url));
                    toast(context, tr(context, 'link_copied'));
                  },
                  icon: const Icon(Icons.copy),
                  label: Text(tr(context, 'copy_link')),
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: FilledButton.icon(
                  onPressed: () => launchUrl(Uri.parse(url), mode: LaunchMode.externalApplication),
                  icon: const Icon(Icons.open_in_new),
                  label: Text(tr(context, 'open_link')),
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          Text(
            tr(context, 'qr_print_hint'),
            textAlign: TextAlign.center,
            style: const TextStyle(color: Brand.ash),
          ),
          const PoweredBy(),
        ],
      ),
    );
  }
}

/// Draws a QR code from rows of 0/1 (1 = dark), as the site sends them.
class QrPainter extends CustomPainter {
  QrPainter(this.rows);

  final List<String> rows;

  @override
  void paint(Canvas canvas, Size size) {
    if (rows.isEmpty) return;
    final cell = size.shortestSide / rows.length;
    final paint = Paint()..color = Colors.black;
    for (var y = 0; y < rows.length; y++) {
      for (var x = 0; x < rows[y].length; x++) {
        if (rows[y][x] == '1') {
          canvas.drawRect(Rect.fromLTWH(x * cell, y * cell, cell + 0.5, cell + 0.5), paint);
        }
      }
    }
  }

  @override
  bool shouldRepaint(QrPainter old) => old.rows != rows;
}
