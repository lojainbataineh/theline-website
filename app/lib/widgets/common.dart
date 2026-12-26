import 'package:material_ui/material_ui.dart';

import '../api/models.dart';
import '../theme.dart';
import 'motion.dart';

/// Status colours: new = the action red, confirmed and on the way = blue, preparing = paper, ready = green
/// (lifted for text on ink), cancelled = light red, completed = grey.
Color statusColor(String status) => switch (status) {
  'pending' => Brand.orange,
  'confirmed' || 'on_the_way' => const Color(0xFF5DA9E9),
  'processing' => Brand.cream,
  'ready' => Brand.cheddar,
  'cancelled' => Brand.red,
  _ => Brand.ash,
};

class Chip2 extends StatelessWidget {
  const Chip2(this.text, {super.key, this.color = Brand.ash, this.filled = false});

  final String text;
  final Color color;
  final bool filled;

  @override
  Widget build(BuildContext context) => Container(
    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
    decoration: BoxDecoration(color: filled ? color : color.withValues(alpha: .14), borderRadius: BorderRadius.circular(999)),
    child: Text(
      text,
      style: TextStyle(color: filled ? Brand.mane : color, fontSize: 13, fontWeight: FontWeight.w700),
    ),
  );
}

class StatusChip extends StatelessWidget {
  const StatusChip(this.order, {super.key});

  final Order order;

  /// The chip fades and swaps only when the status itself changes, not on every poll.
  @override
  Widget build(BuildContext context) => MotionSwap(
    value: order.status,
    child: Chip2(order.statusLabel, color: statusColor(order.status)),
  );
}

String clock(DateTime? time) => time == null ? '--:--' : '${time.hour.toString().padLeft(2, '0')}:${time.minute.toString().padLeft(2, '0')}';

String waited(DateTime? since, String locale) {
  if (since == null) return '';
  final minutes = DateTime.now().difference(since).inMinutes;
  if (locale == 'en') return minutes < 1 ? 'now' : '$minutes min ago';

  return minutes < 1 ? 'الآن' : 'منذ $minutes د';
}

void toast(BuildContext context, String message) {
  ScaffoldMessenger.of(context)
    ..hideCurrentSnackBar()
    ..showSnackBar(SnackBar(content: Text(message)));
}

/// A figure with its label in a card (Today and Admin tabs).
class StatCard extends StatelessWidget {
  const StatCard(this.label, this.value, {super.key, this.highlight = false});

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
