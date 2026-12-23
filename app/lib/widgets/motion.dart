import 'package:material_ui/material_ui.dart';

/// The app's motion: one place for every duration and curve, so the screens move the same way.
/// Short on purpose: the team works fast at the bar, and motion must never slow a tap down.
abstract final class Motion {
  /// Small changes inside a card: a status chip, a button label.
  static const Duration quick = Duration(milliseconds: 180);

  /// A card coming in or leaving the live list.
  static const Duration card = Duration(milliseconds: 320);

  /// A section heading appearing or going.
  static const Duration section = Duration(milliseconds: 240);

  /// Opening an order (route and hero flight).
  static const Duration route = Duration(milliseconds: 300);

  /// Things coming in: fast start, soft landing.
  static const Curve enter = Curves.easeOutCubic;

  /// Things leaving: soft start, fast finish.
  static const Curve exit = Curves.easeInCubic;

  /// Moves between two states of the same thing.
  static const Curve change = Curves.easeInOutCubic;

  /// How far a new card slides in, as a share of its own height.
  static const double slideFrom = 0.18;

  /// Off when the phone asks for less motion (Accessibility → Remove animations).
  static bool reduced(BuildContext context) => MediaQuery.maybeDisableAnimationsOf(context) ?? false;
}

/// Fades and swaps a small widget when its [value] changes (status chip, button label). Same value, no motion.
class MotionSwap extends StatelessWidget {
  const MotionSwap({
    super.key,
    required this.value,
    required this.child,
    this.alignment = AlignmentDirectional.centerStart,
  });

  final Object value;
  final Widget child;
  final AlignmentGeometry alignment;

  @override
  Widget build(BuildContext context) => AnimatedSwitcher(
    duration: Motion.reduced(context) ? Duration.zero : Motion.quick,
    switchInCurve: Motion.enter,
    switchOutCurve: Motion.exit,
    layoutBuilder: (current, previous) => Stack(alignment: alignment, children: [...previous, ?current]),
    transitionBuilder: (child, animation) => FadeTransition(
      opacity: animation,
      child: ScaleTransition(scale: Tween(begin: .92, end: 1.0).animate(animation), child: child),
    ),
    child: KeyedSubtree(key: ValueKey(value), child: child),
  );
}

/// A route that opens an order: a short fade and rise instead of the platform's full-screen slide, so the
/// order number's hero flight reads clearly.
class OrderRoute<T> extends PageRouteBuilder<T> {
  OrderRoute({required WidgetBuilder builder})
    : super(
        transitionDuration: Motion.route,
        reverseTransitionDuration: Motion.route,
        pageBuilder: (context, animation, secondaryAnimation) => builder(context),
        transitionsBuilder: (context, animation, secondaryAnimation, child) {
          if (Motion.reduced(context)) return child;
          final curved = CurvedAnimation(parent: animation, curve: Motion.enter, reverseCurve: Motion.exit);

          return FadeTransition(
            opacity: curved,
            child: SlideTransition(
              position: Tween(begin: const Offset(0, .04), end: Offset.zero).animate(curved),
              child: child,
            ),
          );
        },
      );
}

/// The order number, flying from a card to the order screen's title. The style grows or shrinks on the way,
/// so the number lands at the title's size without a jump.
class OrderNumberHero extends StatelessWidget {
  const OrderNumberHero({super.key, required this.tag, required this.number, this.style});

  /// Null when there is nothing to fly from (an order opened from a notification).
  final Object? tag;
  final int number;
  final TextStyle? style;

  @override
  Widget build(BuildContext context) {
    final text = Text('#$number', style: style, maxLines: 1, softWrap: false);
    if (tag == null) return text;

    return Hero(
      tag: tag!,
      flightShuttleBuilder: (flightContext, animation, direction, fromContext, toContext) {
        // The animation is the order screen's route: 0 = on the card, 1 = in the title, both ways.
        final push = direction == HeroFlightDirection.push;
        final card = _resolved(push ? fromContext : toContext);
        final title = _resolved(push ? toContext : fromContext);
        final curved = CurvedAnimation(parent: animation, curve: Motion.change);

        return Material(
          type: MaterialType.transparency,
          child: AnimatedBuilder(
            animation: curved,
            builder: (context, _) => Text(
              '#$number',
              maxLines: 1,
              softWrap: false,
              overflow: TextOverflow.visible,
              style: TextStyle.lerp(card, title, curved.value),
            ),
          ),
        );
      },
      // No Material here: it would replace the inherited text style (the app bar's title style).
      child: text,
    );
  }

  /// The full text style the number has on one end of the flight (its own style over the inherited one).
  static TextStyle _resolved(BuildContext context) {
    final hero = context.widget as Hero;
    final text = hero.child as Text;

    return DefaultTextStyle.of(context).style.merge(text.style);
  }
}

/// The hero tag for an order number on one screen. Each tab has its own prefix, because the three tabs stay
/// alive side by side and the same order can be on two of them.
Object orderHeroTag(String screen, String reference) => 'order-number:$screen:$reference';
