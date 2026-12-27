import 'dart:async';

import 'package:material_ui/material_ui.dart';

import '../../api/models.dart';
import '../../l10n.dart';
import '../../theme.dart';
import '../../widgets/common.dart';
import '../../widgets/motion.dart';
import '../order_screen.dart';
import 'paged_list.dart';

/// Every order (the web admin's orders list): search by number, name, phone or reference, and a status filter.
class AllOrdersScreen extends StatefulWidget {
  const AllOrdersScreen({super.key});

  @override
  State<AllOrdersScreen> createState() => _AllOrdersScreenState();
}

class _AllOrdersScreenState extends State<AllOrdersScreen> {
  static const _statuses = ['pending', 'confirmed', 'processing', 'ready', 'on_the_way', 'completed', 'cancelled'];

  String _search = '';
  String? _status;
  Timer? _debounce;

  @override
  void dispose() {
    _debounce?.cancel();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final query = <String, dynamic>{if (_search.isNotEmpty) 'search': _search, if (_status != null) 'status[]': _status};

    return Scaffold(
      appBar: AppBar(title: Text(tr(context, 'sec_all_orders'))),
      body: PagedJsonList(
        path: '/orders',
        query: query,
        emptyIcon: Icons.receipt_long_outlined,
        emptyText: tr(context, 'no_orders_found'),
        header: Column(
          children: [
            TextField(
              decoration: InputDecoration(prefixIcon: const Icon(Icons.search), hintText: tr(context, 'orders_search')),
              onChanged: (value) {
                _debounce?.cancel();
                _debounce = Timer(const Duration(milliseconds: 400), () => setState(() => _search = value.trim()));
              },
            ),
            const SizedBox(height: 8),
            SizedBox(
              height: 44,
              child: ListView(
                scrollDirection: Axis.horizontal,
                children: [
                  _filter(context, null, tr(context, 'all')),
                  for (final status in _statuses) _filter(context, status, tr(context, 'st_$status')),
                ],
              ),
            ),
            const SizedBox(height: 6),
          ],
        ),
        itemBuilder: (context, row, _) {
          final order = Order.fromJson(row);
          final tag = orderHeroTag('all', order.reference);

          return Padding(
            padding: const EdgeInsets.only(bottom: 8),
            child: Card(
              child: ListTile(
                onTap: () => Navigator.push(
                  context,
                  OrderRoute(
                    builder: (_) => OrderScreen(reference: order.reference, number: order.number, heroTag: tag),
                  ),
                ),
                title: Row(
                  children: [
                    OrderNumberHero(
                      tag: tag,
                      number: order.number,
                      style: const TextStyle(fontWeight: FontWeight.w900, fontSize: 18),
                    ),
                    const SizedBox(width: 8),
                    StatusChip(order),
                  ],
                ),
                subtitle: Text(
                  '${day(order.createdAt)} ${clock(order.createdAt)} · ${order.channelLabel} · ${order.customerName}',
                  style: const TextStyle(color: Brand.ash),
                ),
                trailing: Text(
                  money(context, order.total),
                  style: const TextStyle(color: Brand.orange, fontWeight: FontWeight.w800),
                ),
              ),
            ),
          );
        },
      ),
    );
  }

  Widget _filter(BuildContext context, String? status, String label) => Padding(
    padding: const EdgeInsetsDirectional.only(end: 6),
    child: ChoiceChip(label: Text(label), selected: _status == status, onSelected: (_) => setState(() => _status = status)),
  );
}

/// A date as day/month/year, for lists that span more than one day.
String day(DateTime? time) => time == null ? '' : '${time.day}/${time.month}/${time.year}';
