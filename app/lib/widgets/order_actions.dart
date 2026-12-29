import 'package:material_ui/material_ui.dart';

import '../api/models.dart';
import '../l10n.dart';
import '../state/app_state.dart';
import '../theme.dart';
import 'cancel_dialog.dart';
import 'common.dart';
import 'motion.dart';

/// The same buttons as the web live screen: one main step (Accept, then each next status) and Cancel. Above them,
/// the order time (protocol Step 10, item 12): on a new order the minutes it is accepted with, on an accepted order the
/// promised time, each with −5 / +5 buttons as big as the other order buttons.
class OrderActions extends StatefulWidget {
  const OrderActions(this.order, {super.key, this.onDone});

  final Order order;
  final VoidCallback? onDone;

  @override
  State<OrderActions> createState() => _OrderActionsState();
}

class _OrderActionsState extends State<OrderActions> {
  /// The minutes a new order will be accepted with; null = the minutes worked out at ordering.
  int? _acceptMinutes;

  @override
  Widget build(BuildContext context) {
    final order = widget.order;
    final state = AppScope.of(context);
    final busy = state.busy.contains(order.reference);
    final time = order.time;

    Future<void> run(Future<String?> Function() action) async {
      final error = await action();
      if (!context.mounted) return;
      if (error != null) toast(context, error);
      widget.onDone?.call();
    }

    final acceptMinutes = _acceptMinutes ?? time?.acceptMinutes;
    final step = time?.step ?? 5;
    Widget? stepper;
    if (order.isPending && acceptMinutes != null) {
      stepper = TimeStepper(
        caption: tr(context, 'accept_with'),
        value: '$acceptMinutes ${tr(context, 'minutes_word')}',
        onMinus: busy || acceptMinutes <= 0 ? null : () => setState(() => _acceptMinutes = (acceptMinutes - step).clamp(0, 240)),
        onPlus: busy || acceptMinutes >= 240 ? null : () => setState(() => _acceptMinutes = (acceptMinutes + step).clamp(0, 240)),
        soonerLabel: tr(context, 'time_sooner'),
        laterLabel: tr(context, 'time_later'),
      );
    } else if (time != null && time.canChange) {
      stepper = TimeStepper(
        caption: time.late ? tr(context, 'time_late') : tr(context, 'time_left').replaceAll(':n', '${time.minutesLeft ?? 0}'),
        value: time.promisedClock ?? clock(time.promisedAt),
        late: time.late,
        onMinus: busy ? null : () => run(() => state.shiftTime(order, -step)),
        onPlus: busy ? null : () => run(() => state.shiftTime(order, step)),
        soonerLabel: tr(context, 'time_sooner'),
        laterLabel: tr(context, 'time_later'),
      );
    }

    final buttons = Row(
      children: [
        if (order.nextStatus != null)
          Expanded(
            flex: 3,
            child: FilledButton(
              onPressed: busy ? null : () => run(() => order.isPending ? state.accept(order, minutes: acceptMinutes) : state.advance(order)),
              child: MotionSwap(
                value: busy ? 'busy' : 'step:${order.nextStatus}',
                alignment: Alignment.center,
                child: busy
                    ? const SizedBox(width: 22, height: 22, child: CircularProgressIndicator(strokeWidth: 2.5, color: Brand.mane))
                    : Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Icon(statusIcon(order.nextStatus!), size: 22),
                          const SizedBox(width: 8),
                          Flexible(child: Text(order.nextLabel ?? '', overflow: TextOverflow.ellipsis)),
                        ],
                      ),
              ),
            ),
          ),
        if (order.nextStatus != null && order.canCancel) const SizedBox(width: 10),
        if (order.canCancel)
          Expanded(
            flex: 2,
            child: OutlinedButton(
              style: OutlinedButton.styleFrom(
                foregroundColor: const Color(0xFFFF8A80),
                side: const BorderSide(color: Color(0xFFFF8A80), width: 1.5),
              ),
              onPressed: busy
                  ? null
                  : () async {
                      final reason = await askCancelReason(context, order);
                      if (reason != null) await run(() => state.cancel(order, reason));
                    },
              child: Text(tr(context, 'cancel_order')),
            ),
          ),
      ],
    );

    if (stepper == null) return buttons;

    return Column(mainAxisSize: MainAxisSize.min, children: [stepper, const SizedBox(height: 10), buttons]);
  }
}

/// −5 | the minutes or the promised time | +5. The buttons are as tall as the order buttons (52).
class TimeStepper extends StatelessWidget {
  const TimeStepper({super.key, required this.caption, required this.value, this.onMinus, this.onPlus, this.late = false, this.soonerLabel = '−5', this.laterLabel = '+5'});

  final String caption;
  final String value;
  final VoidCallback? onMinus;
  final VoidCallback? onPlus;
  final bool late;

  /// What a screen reader says for each button.
  final String soonerLabel;
  final String laterLabel;

  @override
  Widget build(BuildContext context) {
    Widget button(String label, String semantics, VoidCallback? onPressed) => Semantics(
      label: semantics,
      button: true,
      child: SizedBox(
        width: 84,
        child: OutlinedButton(
          style: OutlinedButton.styleFrom(minimumSize: const Size(84, 52), padding: EdgeInsets.zero, textStyle: const TextStyle(fontSize: 22, fontWeight: FontWeight.w800)),
          onPressed: onPressed,
          child: Text(label, textDirection: TextDirection.ltr),
        ),
      ),
    );

    return Row(
      children: [
        button('−5', soonerLabel, onMinus),
        const SizedBox(width: 10),
        Expanded(
          child: Container(
            constraints: const BoxConstraints(minHeight: 52),
            alignment: Alignment.center,
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
            decoration: BoxDecoration(
              color: Brand.night,
              borderRadius: BorderRadius.circular(26),
              border: Border.all(color: late ? Brand.orange : Brand.ash.withValues(alpha: .4), width: 1.5),
            ),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Text(caption, style: TextStyle(color: late ? Brand.orange : Brand.ash, fontSize: 13), textAlign: TextAlign.center),
                Text(value, style: const TextStyle(color: Brand.cream, fontSize: 19, fontWeight: FontWeight.w800)),
              ],
            ),
          ),
        ),
        const SizedBox(width: 10),
        button('+5', laterLabel, onPlus),
      ],
    );
  }
}
