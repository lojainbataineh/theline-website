import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:theline_dashboard/api/models.dart';
import 'package:theline_dashboard/widgets/order_actions.dart';

/// Order times (protocol Step 10, item 12), as docs/API.md describes them: the time block on an order, time changes
/// in the history, and the −5 / +5 stepper.
void main() {
  Map<String, dynamic> order({Map<String, dynamic>? time, List<Map<String, dynamic>> history = const []}) => {
    'id': 1,
    'number': 1001,
    'reference': 'abc',
    'status': 'confirmed',
    'channel': 'table',
    'prep_minutes': 15,
    'lines': const [],
    'totals': {'subtotal': 3, 'delivery_fee': 0, 'person_fee': 0, 'discount': 0, 'total': 3},
    'time': ?time,
    'history': history,
  };

  test('an order carries its time', () {
    final o = Order.fromJson(order(time: {
      'estimate_minutes': 21,
      'drive_minutes': 11,
      'accept_minutes': 21,
      'promised_at': '2026-12-29T18:45:00+03:00',
      'promised_clock': '6:45 م',
      'minutes_left': 12,
      'late': false,
      'can_change': true,
      'step': 5,
    }));

    expect(o.time!.estimateMinutes, 21);
    expect(o.time!.driveMinutes, 11);
    expect(o.time!.promisedClock, '6:45 م');
    expect(o.time!.minutesLeft, 12);
    expect(o.time!.canChange, isTrue);
    expect(o.time!.promisedAt, isNotNull);
  });

  test('an order from an older site has no time block but keeps prep_minutes', () {
    final o = Order.fromJson(order());

    expect(o.time, isNull);
    expect(o.prepMinutes, 15);
  });

  test('a time change in the history keeps the status and carries its minutes', () {
    final o = Order.fromJson(order(history: [
      {'status': 'confirmed', 'status_label': 'مؤكد · 15 د', 'kind': 'status', 'minutes': 15},
      {'status': 'confirmed', 'status_label': 'الوقت +5 د · الموعد الجديد 6:50 م', 'kind': 'time', 'minutes': 5},
      {'status': 'processing', 'status_label': 'قيد التحضير'},
    ]));

    expect(o.history.map((h) => h.isTimeChange), [false, true, false]);
    expect(o.history[1].minutes, 5);
    expect(o.history[2].minutes, isNull);
  });

  testWidgets('the stepper buttons are as tall as the order buttons and call back', (tester) async {
    var minus = 0, plus = 0;
    await tester.pumpWidget(MaterialApp(
      home: Scaffold(
        body: TimeStepper(caption: 'Accept with', value: '15 min', onMinus: () => minus++, onPlus: () => plus++),
      ),
    ));

    expect(tester.getSize(find.widgetWithText(OutlinedButton, '+5')).height, greaterThanOrEqualTo(52));
    await tester.tap(find.text('−5'));
    await tester.tap(find.text('+5'));
    expect([minus, plus], [1, 1]);
  });
}
