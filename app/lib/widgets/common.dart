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

/// "29/12/2026 · 14:31": the day, month and year, then the hour and minute (the order screen's date line).
String dateTime(DateTime? time) {
  if (time == null) return '--';
  String two(int n) => n.toString().padLeft(2, '0');

  return '${two(time.day)}/${two(time.month)}/${time.year} · ${clock(time)}';
}

/// "3:39 م" / "3:39 pm": the 12-hour clock with its morning or evening mark (the status bar's last update).
String clock12(DateTime time, String locale) {
  final hour = time.hour % 12 == 0 ? 12 : time.hour % 12;
  final mark = time.hour < 12 ? (locale == 'en' ? 'am' : 'ص') : (locale == 'en' ? 'pm' : 'م');

  return '$hour:${time.minute.toString().padLeft(2, '0')} $mark';
}

/// How long ago: "منذ 36 د", and from an hour on "منذ 22 س 35 د" (hours and minutes).
String waited(DateTime? since, String locale) {
  if (since == null) return '';
  final total = DateTime.now().difference(since).inMinutes;
  if (total < 1) return locale == 'en' ? 'now' : 'الآن';
  final hours = total ~/ 60;
  final minutes = total % 60;
  if (locale == 'en') {
    if (hours == 0) return '$minutes min ago';
    return minutes == 0 ? '$hours h ago' : '$hours h $minutes min ago';
  }
  if (hours == 0) return 'منذ $minutes د';

  return minutes == 0 ? 'منذ $hours س' : 'منذ $hours س $minutes د';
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
