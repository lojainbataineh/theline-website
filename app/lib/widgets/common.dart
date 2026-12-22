import 'package:material_ui/material_ui.dart';

import '../api/models.dart';
import '../theme.dart';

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

  @override
  Widget build(BuildContext context) => Chip2(order.statusLabel, color: statusColor(order.status));
}

String clock(DateTime time) => '${time.hour.toString().padLeft(2, '0')}:${time.minute.toString().padLeft(2, '0')}';

String waited(DateTime since, String locale) {
  final minutes = DateTime.now().difference(since).inMinutes;
  if (locale == 'en') return minutes < 1 ? 'now' : '$minutes min ago';

  return minutes < 1 ? 'الآن' : 'منذ $minutes د';
}

void toast(BuildContext context, String message) {
  ScaffoldMessenger.of(context)
    ..hideCurrentSnackBar()
    ..showSnackBar(SnackBar(content: Text(message)));
}
