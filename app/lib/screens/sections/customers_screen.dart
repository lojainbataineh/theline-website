import 'dart:async';

import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../api/api_client.dart';
import '../../api/models.dart';
import '../../l10n.dart';
import '../../state/app_state.dart';
import '../../theme.dart';
import '../../widgets/common.dart';
import '../../widgets/list_states.dart';
import '../order_screen.dart';
import 'loyalty_screen.dart';
import 'orders_screen.dart';
import 'paged_list.dart';
import '../../widgets/powered_by.dart';

/// Customers (read only, as in the web admin): search by name or phone, order count, total and last order.
class CustomersScreen extends StatefulWidget {
  const CustomersScreen({super.key});

  @override
  State<CustomersScreen> createState() => _CustomersScreenState();
}

class _CustomersScreenState extends State<CustomersScreen> {
  String _search = '';
  Timer? _debounce;

  @override
  void dispose() {
    _debounce?.cancel();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: Text(tr(context, 'sec_customers'))),
    body: PagedJsonList(
      path: '/customers',
      query: {if (_search.isNotEmpty) 'search': _search},
      emptyIcon: Icons.people_outline,
      emptyText: tr(context, 'no_customers'),
      header: Padding(
        padding: const EdgeInsets.only(bottom: 10),
        child: TextField(
          decoration: InputDecoration(prefixIcon: const Icon(Icons.search), hintText: tr(context, 'customers_search')),
          onChanged: (value) {
            _debounce?.cancel();
            _debounce = Timer(const Duration(milliseconds: 400), () => setState(() => _search = value.trim()));
          },
        ),
      ),
      itemBuilder: (context, row, _) => Card(
        margin: const EdgeInsets.only(bottom: 8),
        child: ListTile(
          onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => CustomerScreen(id: row['id']))),
          title: Text(row['name'] ?? '', style: const TextStyle(fontWeight: FontWeight.w800)),
          subtitle: Text(
            '${row['phone']} · ${tr(context, 'orders_count')}: ${row['orders_count']}',
            textDirection: TextDirection.rtl,
            style: const TextStyle(color: Brand.ash),
          ),
          trailing: Text(
            money(context, (row['orders_total'] as num? ?? 0).toDouble()),
            style: const TextStyle(color: Brand.orange, fontWeight: FontWeight.w800),
          ),
        ),
      ),
    ),
  );
}

/// One customer: phone (tap to call), figures and the last 20 orders.
class CustomerScreen extends StatefulWidget {
  const CustomerScreen({super.key, required this.id});

  final int id;

  @override
  State<CustomerScreen> createState() => _CustomerScreenState();
}

class _CustomerScreenState extends State<CustomerScreen> {
  Map<String, dynamic>? _customer;
  String? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    try {
      final body = await AppScope.read(context).api.getJson('/customers/${widget.id}');
      if (mounted) setState(() => _customer = (body['data'] as Map).cast<String, dynamic>());
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    }
  }

  @override
  Widget build(BuildContext context) {
    final customer = _customer;
    if (customer == null) {
      return Scaffold(
        appBar: AppBar(),
        body: _error != null ? ErrorState(message: _error!, onRetry: _load) : const Center(child: CircularProgressIndicator()),
      );
    }
    final orders = ((customer['orders'] as List?) ?? []).map((o) => Order.fromJson((o as Map).cast<String, dynamic>())).toList();
    final last = DateTime.tryParse(customer['last_order_at'] ?? '');

    return Scaffold(
      appBar: AppBar(title: Text(customer['name'] ?? '')),
      body: ListView(
        padding: const EdgeInsets.all(14),
        children: [
          Card(
            child: ListTile(
              leading: const Icon(Icons.phone, color: Brand.orange),
              title: Text(customer['phone'] ?? '', textDirection: TextDirection.ltr, textAlign: TextAlign.start),
              subtitle: Text('${tr(context, 'customer_since')} ${customer['since'] ?? ''}', style: const TextStyle(color: Brand.ash)),
              onTap: () => launchUrl(Uri.parse('tel:${customer['phone']}')),
            ),
          ),
          const SizedBox(height: 8),
          Row(
            children: [
              StatCard(tr(context, 'orders_count'), '${customer['orders_count']}'),
              const SizedBox(width: 10),
              StatCard(tr(context, 'customer_total'), money(context, (customer['orders_total'] as num? ?? 0).toDouble()), highlight: true),
            ],
          ),
          if (last != null)
            Padding(
              padding: const EdgeInsets.fromLTRB(4, 8, 4, 0),
              child: Text('${tr(context, 'last_order')}: ${day(last.toLocal())}', style: const TextStyle(color: Brand.ash)),
            ),
          const SizedBox(height: 14),
          // Loyalty points (FEATURE-REVIEW item 13): balance and history; changes for the permission holder
          CustomerPoints(customerId: widget.id),
          const SizedBox(height: 10),
          for (final order in orders)
            Card(
              margin: const EdgeInsets.only(bottom: 8),
              child: ListTile(
                onTap: () => Navigator.push(
                  context,
                  MaterialPageRoute(
                    builder: (_) => OrderScreen(reference: order.reference, number: order.number),
                  ),
                ),
                title: Row(
                  children: [
                    Text('#${order.number}', style: const TextStyle(fontWeight: FontWeight.w900)),
                    const SizedBox(width: 8),
                    StatusChip(order),
                  ],
                ),
                subtitle: Text('${day(order.createdAt)} · ${order.channelLabel}', style: const TextStyle(color: Brand.ash)),
                trailing: Text(
                  money(context, order.total),
                  style: const TextStyle(color: Brand.orange, fontWeight: FontWeight.w800),
                ),
              ),
            ),
          const PoweredBy(),
        ],
      ),
    );
  }
}
