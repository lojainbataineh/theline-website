import 'package:material_ui/material_ui.dart';

import '../api/api_client.dart';
import '../api/models.dart';
import '../l10n.dart';
import '../state/app_state.dart';
import '../theme.dart';
import '../widgets/common.dart';
import '../widgets/motion.dart';
import 'order_screen.dart';

/// Every order since midnight with the day's count and sales. Reloads when opened and on pull.
class TodayTab extends StatefulWidget {
  const TodayTab({super.key});

  @override
  State<TodayTab> createState() => _TodayTabState();
}

class _TodayTabState extends State<TodayTab> {
  TodayData? _data;
  String? _error;
  DateTime? _liveStamp;

  Future<void> _load() async {
    try {
      final data = await AppScope.read(context).api.today();
      if (mounted) {
        setState(() {
          _data = data;
          _error = null;
        });
      }
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    }
  }

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    // Follow the live data: when it refreshes, the day's list refreshes too.
    final stamp = AppScope.of(context).updatedAt;
    if (stamp != _liveStamp) {
      _liveStamp = stamp;
      _load();
    }
  }

  @override
  Widget build(BuildContext context) {
    final data = _data;
    if (data == null) {
      return Center(child: _error != null ? Text(_error!) : const CircularProgressIndicator());
    }

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        padding: const EdgeInsets.all(14),
        children: [
          Row(
            children: [
              _Stat(tr(context, 'orders_count'), '${data.count}'),
              const SizedBox(width: 10),
              _Stat(tr(context, 'sales'), money(context, data.sales), highlight: true),
            ],
          ),
          const SizedBox(height: 10),
          Row(
            children: [
              _Stat(tr(context, 'open_now'), '${data.open}'),
              const SizedBox(width: 10),
              _Stat(tr(context, 'cancelled'), '${data.cancelled}'),
            ],
          ),
          const SizedBox(height: 16),
          if (data.orders.isEmpty)
            Padding(
              padding: const EdgeInsets.only(top: 60),
              child: Center(
                child: Text(tr(context, 'no_today'), style: const TextStyle(color: Brand.ash, fontSize: 17)),
              ),
            ),
          for (final order in data.orders)
            Padding(
              padding: const EdgeInsets.only(bottom: 8),
              child: Card(
                child: ListTile(
                  onTap: () => Navigator.push(
                    context,
                    OrderRoute(
                      builder: (_) => OrderScreen(
                        reference: order.reference,
                        number: order.number,
                        heroTag: orderHeroTag('today', order.reference),
                      ),
                    ),
                  ),
                  title: Row(
                    children: [
                      OrderNumberHero(
                        tag: orderHeroTag('today', order.reference),
                        number: order.number,
                        style: const TextStyle(fontWeight: FontWeight.w900, fontSize: 18),
                      ),
                      const SizedBox(width: 8),
                      StatusChip(order),
                    ],
                  ),
                  subtitle: Text(
                    '${clock(order.createdAt)} · ${order.channelLabel} · ${order.customerName}',
                    style: const TextStyle(color: Brand.ash),
                  ),
                  trailing: Text(
                    money(context, order.total),
                    style: const TextStyle(color: Brand.orange, fontWeight: FontWeight.w800),
                  ),
                ),
              ),
            ),
        ],
      ),
    );
  }
}

class _Stat extends StatelessWidget {
  const _Stat(this.label, this.value, {this.highlight = false});

  final String label;
  final String value;
  final bool highlight;

  @override
  Widget build(BuildContext context) => Expanded(
    child: Card(
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(label, style: const TextStyle(color: Brand.ash)),
            const SizedBox(height: 4),
            Text(
              value,
              style: TextStyle(fontSize: 22, fontWeight: FontWeight.w900, color: highlight ? Brand.orange : Brand.cream),
            ),
          ],
        ),
      ),
    ),
  );
}
