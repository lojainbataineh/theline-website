import 'package:material_ui/material_ui.dart';

import '../api/models.dart';
import '../l10n.dart';
import '../screens/order_screen.dart';
import '../state/app_state.dart';
import '../theme.dart';
import 'common.dart';
import 'motion.dart';
import 'order_actions.dart';

/// One order on the live screen: what to make, where it goes, and the buttons.
class OrderCard extends StatelessWidget {
  const OrderCard(this.order, {super.key, this.screen = 'live'});

  final Order order;

  /// Which list the card is on, for its hero tag (see [orderHeroTag]).
  final String screen;

  @override
  Widget build(BuildContext context) {
    final locale = AppScope.of(context).locale;
    final heroTag = orderHeroTag(screen, order.reference);

    return Card(
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(20),
        side: BorderSide(color: order.isPending ? Brand.orange : Brand.cream.withValues(alpha: .10), width: order.isPending ? 2 : 1),
      ),
      child: InkWell(
        borderRadius: BorderRadius.circular(20),
        onTap: () => Navigator.push(
          context,
          OrderRoute(
            builder: (_) => OrderScreen(reference: order.reference, number: order.number, heroTag: heroTag),
          ),
        ),
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  OrderNumberHero(
                    tag: heroTag,
                    number: order.number,
                    style: const TextStyle(fontSize: 26, fontWeight: FontWeight.w900),
                  ),
                  const SizedBox(width: 10),
                  StatusChip(order),
                  const Spacer(),
                  Text(waited(order.createdAt, locale), style: const TextStyle(color: Brand.ash)),
                ],
              ),
              const SizedBox(height: 8),
              Wrap(
                spacing: 8,
                runSpacing: 6,
                children: [
                  Chip2(order.channelLabel, color: Brand.cheddar),
                  if (order.place != null && order.place!.isNotEmpty) Chip2(order.place!, color: Brand.cream),
                  Chip2(order.paymentMethodLabel, color: order.paymentStatus == 'awaiting_review' ? Brand.orange : Brand.ash),
                ],
              ),
              const SizedBox(height: 10),
              Text('${order.customerName} · ${order.customerPhone}', style: const TextStyle(color: Brand.ash)),
              const Divider(height: 22),
              for (final line in order.lines)
                Padding(
                  padding: const EdgeInsets.only(bottom: 6),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text('${line.qty}× ${line.name}', style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700)),
                      if (line.reward) Text('🎁 ${tr(context, 'reward_item')}', style: const TextStyle(color: Brand.green, fontWeight: FontWeight.w700)),
                      if (line.optionsText.isNotEmpty) Text(line.optionsText, style: const TextStyle(color: Brand.ash)),
                      if (line.note != null) Text('✎ ${line.note}', style: const TextStyle(color: Brand.cheddar)),
                    ],
                  ),
                ),
              if (order.loyalty?.hasReward ?? false)
                Padding(
                  padding: const EdgeInsets.only(top: 2, bottom: 4),
                  child: Text(
                    '🎁 ${order.loyalty!.rewardName} · ${order.loyalty!.rewardPoints} ${tr(context, 'points_word')}',
                    style: const TextStyle(color: Brand.green, fontWeight: FontWeight.w700),
                  ),
                ),
              if (order.notes != null && order.notes!.isNotEmpty)
                Padding(
                  padding: const EdgeInsets.only(top: 4),
                  child: Text(
                    '${tr(context, 'notes')}: ${order.notes}',
                    style: const TextStyle(color: Brand.cheddar, fontWeight: FontWeight.w600),
                  ),
                ),
              const SizedBox(height: 8),
              Row(
                children: [
                  Text(tr(context, 'total'), style: const TextStyle(color: Brand.ash)),
                  const Spacer(),
                  Text(
                    money(context, order.total),
                    style: const TextStyle(color: Brand.orange, fontSize: 20, fontWeight: FontWeight.w900),
                  ),
                ],
              ),
              const SizedBox(height: 12),
              OrderActions(order),
            ],
          ),
        ),
      ),
    );
  }
}
