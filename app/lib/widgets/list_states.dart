import 'package:material_ui/material_ui.dart';

import '../l10n.dart';
import '../theme.dart';

/// Grey placeholder cards while a list loads, in the shape of the cards that will come.
class SkeletonCards extends StatefulWidget {
  const SkeletonCards({super.key, this.count = 6, this.height = 72});

  final int count;
  final double height;

  @override
  State<SkeletonCards> createState() => _SkeletonCardsState();
}

class _SkeletonCardsState extends State<SkeletonCards> with SingleTickerProviderStateMixin {
  late final _pulse = AnimationController(vsync: this, duration: const Duration(milliseconds: 900))..repeat(reverse: true);

  @override
  void dispose() {
    _pulse.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => FadeTransition(
    opacity: Tween(begin: 0.45, end: 1.0).animate(_pulse),
    child: Column(
      children: [
        for (var i = 0; i < widget.count; i++)
          Container(
            height: widget.height,
            margin: const EdgeInsets.only(bottom: 8),
            padding: const EdgeInsets.symmetric(horizontal: 14),
            decoration: BoxDecoration(color: Brand.char, borderRadius: BorderRadius.circular(16)),
            child: Row(
              children: [
                Container(
                  width: 44,
                  height: 44,
                  decoration: BoxDecoration(color: Brand.char2, borderRadius: BorderRadius.circular(10)),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    mainAxisAlignment: MainAxisAlignment.center,
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      FractionallySizedBox(widthFactor: 0.55, child: _bar(14)),
                      const SizedBox(height: 8),
                      FractionallySizedBox(widthFactor: 0.35, child: _bar(11)),
                    ],
                  ),
                ),
              ],
            ),
          ),
      ],
    ),
  );

  Widget _bar(double height) => Container(
    height: height,
    decoration: BoxDecoration(color: Brand.char2, borderRadius: BorderRadius.circular(6)),
  );
}

/// A centred icon, line and optional hint: an empty list or no search matches.
class EmptyState extends StatelessWidget {
  const EmptyState({super.key, required this.icon, required this.text, this.hint});

  final IconData icon;
  final String text;
  final String? hint;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.symmetric(vertical: 48, horizontal: 24),
    child: Column(
      children: [
        Icon(icon, size: 44, color: Brand.ash),
        const SizedBox(height: 12),
        Text(text, textAlign: TextAlign.center, style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 16)),
        if (hint != null) ...[
          const SizedBox(height: 4),
          Text(hint!, textAlign: TextAlign.center, style: const TextStyle(color: Brand.ash)),
        ],
      ],
    ),
  );
}

/// The load failed: the reason and a retry button.
class ErrorState extends StatelessWidget {
  const ErrorState({super.key, required this.message, required this.onRetry});

  final String message;
  final VoidCallback onRetry;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.symmetric(vertical: 40, horizontal: 24),
    child: Column(
      children: [
        const Icon(Icons.wifi_off_rounded, size: 44, color: Brand.ash),
        const SizedBox(height: 12),
        Text(message, textAlign: TextAlign.center),
        const SizedBox(height: 14),
        FilledButton.icon(onPressed: onRetry, icon: const Icon(Icons.refresh), label: Text(tr(context, 'retry'))),
      ],
    ),
  );
}
