import 'package:flutter_test/flutter_test.dart';
import 'package:theline_dashboard/api/models.dart';
import 'package:theline_dashboard/widgets/form_fields.dart';

/// Loyalty points on orders and the team account (FEATURE-REVIEW item 13), as docs/API.md describes them.
void main() {
  Map<String, dynamic> order({Map<String, dynamic>? loyalty, List<Map<String, dynamic>> lines = const []}) => {
    'id': 1,
    'number': 1001,
    'reference': 'abc',
    'status': 'pending',
    'channel': 'table',
    'lines': lines,
    'totals': {'subtotal': 12.5, 'delivery_fee': 0, 'person_fee': 1, 'discount': 1, 'total': 12.5},
    'loyalty': ?loyalty,
  };

  test('an order carries its points, state and the reward', () {
    final o = Order.fromJson(order(
      loyalty: {
        'points': 2,
        'state': 'pending',
        'reward': {'name': 'خصم دينار', 'type': 'discount', 'points': 10, 'value': 1.0},
      },
      lines: [
        {'qty': 1, 'name': 'قهوة', 'total': 0, 'reward': true, 'list_price': 2.5},
      ],
    ));

    expect(o.loyalty!.points, 2);
    expect(o.loyalty!.state, 'pending');
    expect(o.loyalty!.hasReward, isTrue);
    expect(o.loyalty!.rewardPoints, 10);
    expect(o.lines.first.reward, isTrue);
    expect(o.lines.first.listPrice, 2.5);
    expect(o.discount, 1);
  });

  test('an order from an older site or placed while points were off has no loyalty', () {
    final o = Order.fromJson(order(lines: [{'qty': 1, 'name': 'قهوة', 'total': 2.5}]));

    expect(o.loyalty, isNull);
    expect(o.lines.first.reward, isFalse);
    expect(o.lines.first.listPrice, isNull);
  });

  test('the team account says whether it manages loyalty; older sites say no', () {
    expect(TeamUser.fromJson({'role': 'owner', 'manage_loyalty': true}).manageLoyalty, isTrue);
    expect(TeamUser.fromJson({'role': 'owner'}).manageLoyalty, isFalse);
  });

  test('a request key is a fresh UUID each time', () {
    final a = newRequestKey();
    expect(RegExp(r'^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$').hasMatch(a), isTrue);
    expect(newRequestKey(), isNot(a));
  });
}
