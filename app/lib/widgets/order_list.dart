import 'package:material_ui/material_ui.dart';

import '../api/models.dart';
import 'motion.dart';

/// A live list of orders that moves only what changed. Every poll gives a fresh list; it is compared with the one
/// on screen by `reference`:
/// - a new order fades and slides in;
/// - an order that left (accepted into the other list, completed or cancelled) shrinks and fades out;
/// - an order still there keeps its place and only gets the new data, with no motion.
/// The first list on screen shows at once, with no motion.
class SliverOrderList extends StatefulWidget {
  const SliverOrderList({super.key, required this.orders, required this.itemBuilder});

  final List<Order> orders;

  /// Builds one row. The row includes its own spacing, so a leaving row takes its gap with it.
  final Widget Function(BuildContext context, Order order) itemBuilder;

  @override
  State<SliverOrderList> createState() => _SliverOrderListState();
}

class _SliverOrderListState extends State<SliverOrderList> {
  final _listKey = GlobalKey<SliverAnimatedListState>();

  /// What the animated list holds right now, in its order. Kept in step with every insert and remove call.
  late final List<Order> _items = List.of(widget.orders);

  @override
  void didUpdateWidget(SliverOrderList oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (!identical(oldWidget.orders, widget.orders)) _sync(widget.orders);
  }

  void _sync(List<Order> next) {
    final list = _listKey.currentState;
    final motion = !Motion.reduced(context);
    final duration = motion ? Motion.card : Duration.zero;
    final nextReferences = {for (final order in next) order.reference};

    // 1. Orders that left, from the end so the indexes stay right.
    for (var i = _items.length - 1; i >= 0; i--) {
      if (nextReferences.contains(_items[i].reference)) continue;
      final gone = _items.removeAt(i);
      list?.removeItem(i, (context, animation) => _leaving(context, gone, animation), duration: duration);
    }

    // 2. Walk the new list: same order in the same place = new data only; a new order = insert with motion.
    for (var i = 0; i < next.length; i++) {
      final order = next[i];
      if (i < _items.length && _items[i].reference == order.reference) {
        _items[i] = order;
        continue;
      }
      final was = _items.indexWhere((item) => item.reference == order.reference);
      if (was != -1) {
        // The same order in another place (the server's order changed): move it without motion.
        _items.removeAt(was);
        list?.removeItem(was, (_, _) => const SizedBox.shrink(), duration: Duration.zero);
        _items.insert(i, order);
        list?.insertItem(i, duration: Duration.zero);
      } else {
        _items.insert(i, order);
        list?.insertItem(i, duration: duration);
      }
    }
  }

  @override
  Widget build(BuildContext context) => SliverAnimatedList(
    key: _listKey,
    initialItemCount: _items.length,
    itemBuilder: (context, index, animation) {
      final order = _items[index];

      return _Entering(
        animation: animation,
        child: KeyedSubtree(key: ValueKey(order.reference), child: widget.itemBuilder(context, order)),
      );
    },
  );

  /// A row on its way out: it cannot be tapped twice, and its hero is off so the same order arriving in the
  /// other list is the only one with that tag.
  Widget _leaving(BuildContext context, Order order, Animation<double> animation) => HeroMode(
    enabled: false,
    child: IgnorePointer(
      child: SizeTransition(
        sizeFactor: animation.drive(CurveTween(curve: Motion.exit)),
        alignment: AlignmentDirectional.topStart,
        child: FadeTransition(
          opacity: animation.drive(CurveTween(curve: Motion.exit)),
          child: widget.itemBuilder(context, order),
        ),
      ),
    ),
  );
}

/// A row coming in: it opens its space, fades in and slides down a little into place.
class _Entering extends StatelessWidget {
  const _Entering({required this.animation, required this.child});

  final Animation<double> animation;
  final Widget child;

  @override
  Widget build(BuildContext context) {
    // Rows already on screen get a finished animation and stay wrapped the same way, so a row never changes its
    // widget tree (and is never rebuilt from scratch) when its motion ends.
    final curved = animation.drive(CurveTween(curve: Motion.enter));

    return SizeTransition(
      sizeFactor: curved,
      alignment: AlignmentDirectional.topStart,
      child: FadeTransition(
        opacity: curved,
        child: SlideTransition(
          position: animation.drive(
            Tween(begin: const Offset(0, -Motion.slideFrom), end: Offset.zero).chain(CurveTween(curve: Motion.enter)),
          ),
          child: child,
        ),
      ),
    );
  }
}
