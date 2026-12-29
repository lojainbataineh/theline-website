import 'package:material_ui/material_ui.dart';

import '../api/models.dart';
import '../l10n.dart';
import '../state/app_state.dart';
import '../theme.dart';
import 'cancel_dialog.dart';
import 'common.dart';
import 'motion.dart';

/// The same buttons as the web live screen: one main step (Accept, then each next status) and Cancel.
class OrderActions extends StatelessWidget {
  const OrderActions(this.order, {super.key, this.onDone});

  final Order order;
  final VoidCallback? onDone;

  @override
  Widget build(BuildContext context) {
    final state = AppScope.of(context);
    final busy = state.busy.contains(order.reference);

    Future<void> run(Future<String?> Function() action) async {
      final error = await action();
      if (!context.mounted) return;
      if (error != null) toast(context, error);
      onDone?.call();
    }

    return Row(
      children: [
        if (order.nextStatus != null)
          Expanded(
            flex: 3,
            child: FilledButton(
              onPressed: busy ? null : () => run(() => order.isPending ? state.accept(order) : state.advance(order)),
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
  }
}
