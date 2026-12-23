import 'package:flutter_test/flutter_test.dart';
import 'package:theline_dashboard/api/models.dart';

/// Every order list in the app shows the newest order first.
void main() {
  Map<String, dynamic> order(int id, Object? createdAt, {String status = 'pending'}) => {
    'id': id,
    'number': 1000 + id,
    'reference': 'ref$id',
    'created_at': createdAt,
    'status': status,
    'channel': 'pickup',
  };

  List<int> numbers(List<Order> orders) => orders.map((o) => o.number).toList();

  test('the live lists come oldest first from the API and are shown newest first', () {
    final live = LiveData.fromJson({
      'pending': [order(1, '2026-12-23T10:00:00+03:00'), order(3, '2026-12-23T10:20:00+03:00')],
      'working': [
        order(2, '2026-12-23T10:10:00+03:00', status: 'processing'),
        order(4, '2026-12-23T10:30:00+03:00', status: 'confirmed'),
      ],
    });

    expect(numbers(live.pending), [1003, 1001]);
    expect(numbers(live.working), [1004, 1002]);
  });

  test('a new order from the next poll goes to the top', () {
    final first = LiveData.fromJson({
      'pending': [order(1, '2026-12-23T10:00:00+03:00')],
    });
    final next = LiveData.fromJson({
      'pending': [order(1, '2026-12-23T10:00:00+03:00'), order(5, '2026-12-23T10:05:00+03:00')],
    });

    expect(numbers(first.pending), [1001]);
    expect(numbers(next.pending), [1005, 1001]);
  });

  test("today's list is newest first whatever order the API sends", () {
    final today = TodayData.fromJson({
      'data': [order(1, '2026-12-23T08:00:00+03:00'), order(3, '2026-12-23T09:00:00+03:00'), order(2, '2026-12-23T08:30:00+03:00')],
      'summary': {'orders': 3},
    });

    expect(numbers(today.orders), [1003, 1002, 1001]);
  });

  test('a missing or broken date does not crash and goes last; equal times use the higher id', () {
    final live = LiveData.fromJson({
      'pending': [
        order(1, null),
        order(2, '2026-12-23T10:00:00+03:00'),
        order(3, 'not a date'),
        order(4, '2026-12-23T10:00:00+03:00'),
      ],
    });

    expect(numbers(live.pending), [1004, 1002, 1003, 1001]);
    expect(live.pending.last.createdAt, isNull);
  });
}
