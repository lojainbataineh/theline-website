import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../api/api_client.dart';
import '../api/models.dart';
import '../l10n.dart';
import '../state/app_state.dart';
import '../theme.dart';
import '../widgets/common.dart';
import '../widgets/motion.dart';
import '../widgets/order_actions.dart';
import 'receipt_screen.dart';
import '../widgets/powered_by.dart';

/// Everything about one order, as the web order page shows it, with the same buttons.
class OrderScreen extends StatefulWidget {
  const OrderScreen({super.key, required this.reference, this.number, this.heroTag});

  final String reference;

  /// Known when opened from a card, so the title shows the number at once and its hero has a place to land.
  final int? number;

  /// The card's hero tag; null when opened from a notification.
  final Object? heroTag;

  @override
  State<OrderScreen> createState() => _OrderScreenState();
}

class _OrderScreenState extends State<OrderScreen> {
  Order? _order;
  String? _error;
  DateTime? _liveStamp;

  Future<void> _load() async {
    try {
      final order = await AppScope.read(context).api.order(widget.reference);
      if (mounted) {
        setState(() {
          _order = order;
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
    final stamp = AppScope.of(context).updatedAt;
    if (stamp != _liveStamp) {
      _liveStamp = stamp;
      _load();
    }
  }

  @override
  Widget build(BuildContext context) {
    final order = _order;
    final number = order?.number ?? widget.number;

    return Scaffold(
      appBar: AppBar(
        title: number == null ? Text(tr(context, 'details')) : OrderNumberHero(tag: widget.heroTag, number: number),
      ),
      body: order == null
          ? Center(child: _error != null ? Text(_error!) : const CircularProgressIndicator())
          : RefreshIndicator(
              onRefresh: _load,
              child: ListView(padding: const EdgeInsets.fromLTRB(14, 6, 14, 120), children: [..._sections(context, order), const PoweredBy()]),
            ),
      bottomNavigationBar: order == null || !order.isOpen
          ? null
          : SafeArea(
              child: Container(
                color: Brand.night,
                padding: const EdgeInsets.fromLTRB(14, 10, 14, 12),
                child: OrderActions(order, onDone: _load),
              ),
            ),
    );
  }

  List<Widget> _sections(BuildContext context, Order order) {
    final state = AppScope.of(context);

    return [
      Row(
        children: [
          StatusChip(order),
          const SizedBox(width: 8),
          Chip2(order.channelLabel, color: Brand.cheddar),
          const Spacer(),
          Text('${clock(order.createdAt)} · ${waited(order.createdAt, state.locale)}', style: const TextStyle(color: Brand.ash)),
        ],
      ),
      const SizedBox(height: 10),
      // The full date and time the order was placed: day, month, year, hour and minute
      Row(
        children: [
          const Icon(Icons.event_outlined, size: 20, color: Brand.ash),
          const SizedBox(width: 6),
          Text('${tr(context, 'order_date')}: ', style: const TextStyle(color: Brand.ash, fontSize: 15)),
          Text(dateTime(order.createdAt), textDirection: TextDirection.ltr, style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
        ],
      ),
      const SizedBox(height: 12),
      _Section(tr(context, 'customer'), [
        Row(
          children: [
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(order.customerName, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700)),
                  Text(
                    order.customerPhone,
                    textDirection: TextDirection.ltr,
                    style: const TextStyle(color: Brand.ash),
                  ),
                ],
              ),
            ),
            OutlinedButton.icon(
              onPressed: () => launchUrl(Uri(scheme: 'tel', path: order.customerPhone)),
              icon: const Icon(Icons.call),
              label: Text(tr(context, 'call')),
            ),
          ],
        ),
      ]),
      if (order.place != null && order.place!.isNotEmpty && order.channel != 'delivery')
        _Section(tr(context, order.channel == 'street' ? 'car' : 'table'), [
          Text(order.place!, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700)),
          if (order.tableCode != null)
            Text(
              order.tableCode!,
              textDirection: TextDirection.ltr,
              style: const TextStyle(color: Brand.ash),
            ),
          if (order.car != null)
            Text('${order.car!['type'] ?? ''} · ${order.car!['color'] ?? ''}', style: const TextStyle(color: Brand.cream)),
        ]),
      if (order.address != null)
        _Section(tr(context, 'address'), [
          for (final key in ['building', 'street', 'apartment', 'floor', 'directions'])
            if ((order.address![key] ?? '').toString().isNotEmpty) _Row(tr(context, key), '${order.address![key]}'),
          if (order.address!['distance_km'] != null) _Row(tr(context, 'distance'), '${order.address!['distance_km']} ${tr(context, 'km')}'),
          const SizedBox(height: 8),
          if (order.address!['map_url'] != null)
            OutlinedButton.icon(
              onPressed: () => launchUrl(Uri.parse(order.address!['map_url']), mode: LaunchMode.externalApplication),
              icon: const Icon(Icons.map),
              label: Text(tr(context, 'open_map')),
            ),
        ]),
      _Section(tr(context, 'items'), [
        for (final line in order.lines)
          Padding(
            padding: const EdgeInsets.only(bottom: 10),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  '${line.qty}×',
                  style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w900, color: Brand.orange),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(line.name, style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w700)),
                      if (line.reward) Text('🎁 ${tr(context, 'reward_item')}', style: const TextStyle(color: Brand.cheddar, fontWeight: FontWeight.w700)),
                      for (final option in line.options) Text('${option.group}: ${option.name}', style: const TextStyle(color: Brand.ash)),
                      if (line.note != null) Text('✎ ${line.note}', style: const TextStyle(color: Brand.cheddar)),
                    ],
                  ),
                ),
                Text(line.total.toStringAsFixed(2)),
              ],
            ),
          ),
        if (order.notes != null && order.notes!.isNotEmpty) ...[
          const Divider(),
          Text(
            '${tr(context, 'notes')}: ${order.notes}',
            style: const TextStyle(color: Brand.cheddar, fontWeight: FontWeight.w600),
          ),
        ],
        const Divider(),
        _Row(tr(context, 'subtotal'), money(context, order.subtotal)),
        if (order.deliveryFee > 0) _Row(tr(context, 'delivery_fee'), money(context, order.deliveryFee)),
        if (order.discount - order.pointsDiscount > 0.0001) _Row(tr(context, 'discount'), money(context, order.discount - order.pointsDiscount)),
        if (order.pointsDiscount > 0)
          _Row(order.loyalty?.redeemLabel ?? tr(context, 'redeem_discount'), '−${money(context, order.pointsDiscount)}'),
        _Row(tr(context, 'total'), money(context, order.total), strong: true),
        if (order.prepMinutes != null) _Row(tr(context, 'prep'), '${order.prepMinutes} ${tr(context, 'min')}'),
        if (order.time?.estimateMinutes != null)
          _Row(
            tr(context, 'estimate_time'),
            [
              '${order.time!.estimateMinutes} ${tr(context, 'min')}',
              if (order.time!.driveMinutes != null) tr(context, 'drive_time').replaceAll(':n', '${order.time!.driveMinutes}'),
            ].join(' · '),
          ),
        if (order.time?.promisedAt != null && order.isOpen) _Row(tr(context, 'promised_time'), order.time!.promisedClock ?? clock(order.time!.promisedAt)),
      ]),
      // Loyalty points and the reward (FEATURE-REVIEW item 13); hidden for orders placed while points were off
      if (order.loyalty != null)
        _Section(tr(context, 'loyalty_order'), [
          _Row(tr(context, 'loyalty_points_order'), '${order.loyalty!.points} ${tr(context, 'points_word')} · ${tr(context, 'loyalty_state_${order.loyalty!.state}')}'),
          if (order.loyalty!.hasRedeem) _Row(tr(context, 'redeem_used'), '${order.loyalty!.redeemPoints} ${tr(context, 'points_word')}'),
          if (order.loyalty!.balance != null) _Row(tr(context, 'redeem_balance'), '${order.loyalty!.balance} ${tr(context, 'points_word')}'),
          if (order.loyalty!.hasReward) ...[
            _Row('🎁 ${order.loyalty!.rewardName}', '${order.loyalty!.rewardPoints} ${tr(context, 'points_word')}'),
            _Row(tr(context, 'reward_value'), money(context, order.loyalty!.rewardValue)),
          ],
        ]),
      _Section(tr(context, 'payment'), [
        _Row(order.paymentMethodLabel, order.paymentStatusLabel),
        if (order.paymentReference != null) _Row(tr(context, 'transfer_ref'), order.paymentReference!),
        if (order.paymentNote != null) Text(order.paymentNote!, style: const TextStyle(color: Brand.cheddar)),
        if (order.receiptUrl != null) ...[
          const SizedBox(height: 8),
          OutlinedButton.icon(
            onPressed: () => Navigator.push(context, MaterialPageRoute(builder: (_) => ReceiptScreen(order: order))),
            icon: const Icon(Icons.receipt),
            label: Text(tr(context, 'receipt')),
          ),
          if (order.paymentStatus == 'awaiting_review')
            Padding(
              padding: const EdgeInsets.only(top: 6),
              child: Text(tr(context, 'cliq_review_hint'), style: const TextStyle(color: Brand.ash, fontSize: 13)),
            ),
        ],
      ]),
      if (order.history.isNotEmpty)
        _Section(tr(context, 'history'), [
          for (final change in order.history)
            Padding(
              padding: const EdgeInsets.only(bottom: 8),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  change.isTimeChange
                      ? Chip2(change.label, color: Brand.ash, icon: Icons.timer_outlined)
                      : Chip2(change.label, color: statusColor(change.status), icon: statusIcon(change.status)),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          [if (change.at != null) clock(change.at!), if (change.by != null) change.by!].join(' · '),
                          style: const TextStyle(color: Brand.ash),
                        ),
                        if (change.reason != null) Text(change.reason!, style: const TextStyle(color: Color(0xFFFF8A80))),
                      ],
                    ),
                  ),
                ],
              ),
            ),
        ]),
    ];
  }
}

class _Section extends StatelessWidget {
  const _Section(this.title, this.children);

  final String title;
  final List<Widget> children;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.only(bottom: 12),
    child: Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(
              title,
              style: const TextStyle(color: Brand.ash, fontWeight: FontWeight.w700),
            ),
            const SizedBox(height: 10),
            ...children,
          ],
        ),
      ),
    ),
  );
}

class _Row extends StatelessWidget {
  const _Row(this.label, this.value, {this.strong = false});

  final String label;
  final String value;
  final bool strong;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.symmetric(vertical: 3),
    child: Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Expanded(
          child: Text(label, style: const TextStyle(color: Brand.ash)),
        ),
        const SizedBox(width: 12),
        Flexible(
          flex: 2,
          child: Text(
            value,
            textAlign: TextAlign.end,
            style: TextStyle(
              fontWeight: strong ? FontWeight.w900 : FontWeight.w500,
              fontSize: strong ? 18 : 15,
              color: strong ? Brand.orange : Brand.cream,
            ),
          ),
        ),
      ],
    ),
  );
}
