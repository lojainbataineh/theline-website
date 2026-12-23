import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:theline_dashboard/api/models.dart';
import 'package:theline_dashboard/widgets/order_list.dart';

/// The live list compares each poll with what is on screen by reference: it adds and removes only what changed,
/// never shows an order twice, and keeps the rows that stayed (their state is not rebuilt from scratch).
void main() {
  Order order(String reference, {String status = 'pending'}) => Order.fromJson({
    'id': reference.hashCode,
    'number': 1000 + reference.codeUnitAt(0),
    'reference': reference,
    'created_at': '2026-12-23T12:00:00+03:00',
    'age_minutes': 0,
    'status': status,
    'status_label': status,
    'next_status': 'confirmed',
    'next_label': 'قبول',
    'can_cancel': true,
    'channel': 'table',
    'channel_label': 'طلب على الطاولة',
    'place': 'طاولة 5',
    'customer': {'name': 'Test', 'phone': '0790000000'},
    'payment': {'method': 'cash', 'method_label': 'Cash', 'status': 'unpaid', 'status_label': 'Unpaid'},
    'lines': [],
    'totals': {'subtotal': 2, 'delivery_fee': 0, 'person_fee': 0, 'discount': 0, 'total': 2},
  });

  final mounts = <String, int>{};

  Future<void> show(WidgetTester tester, List<Order> orders) => tester.pumpWidget(
    Directionality(
      textDirection: TextDirection.ltr,
      child: CustomScrollView(
        slivers: [
          SliverOrderList(
            orders: orders,
            itemBuilder: (context, order) => _Row(order, mounts),
          ),
        ],
      ),
    ),
  );

  setUp(mounts.clear);

  testWidgets('the first list shows at once, with no motion', (tester) async {
    await show(tester, [order('a'), order('b')]);

    expect(find.text('a:pending'), findsOneWidget);
    expect(find.text('b:pending'), findsOneWidget);
    expect(tester.hasRunningAnimations, isFalse);
  });

  testWidgets('a new order slides in; a gone order fades out, cannot be tapped, then leaves', (tester) async {
    await show(tester, [order('a'), order('b')]);
    await show(tester, [order('a'), order('c')]);

    expect(tester.hasRunningAnimations, isTrue);
    expect(find.text('c:pending'), findsOneWidget);
    // B is still drawn while it leaves, inside an IgnorePointer, so a second tap cannot act on it.
    expect(find.text('b:pending'), findsOneWidget);
    expect(
      find.ancestor(of: find.text('b:pending'), matching: find.byWidgetPredicate((w) => w is IgnorePointer && w.ignoring)),
      findsOneWidget,
    );

    await tester.pumpAndSettle();
    expect(find.text('b:pending'), findsNothing);
    expect(find.text('a:pending'), findsOneWidget);
    expect(find.text('c:pending'), findsOneWidget);
  });

  testWidgets('a poll with the same orders only updates their data: no motion, no rebuild from scratch', (tester) async {
    await show(tester, [order('a'), order('b')]);
    await show(tester, [order('a', status: 'confirmed'), order('b')]);

    expect(tester.hasRunningAnimations, isFalse);
    expect(find.text('a:confirmed'), findsOneWidget);
    expect(find.text('a:pending'), findsNothing);
    expect(mounts, {'a': 1, 'b': 1});
  });

  testWidgets('a changed order of the same orders shows each one once', (tester) async {
    await show(tester, [order('a'), order('b'), order('c')]);
    await show(tester, [order('c'), order('a'), order('b')]);
    await tester.pumpAndSettle();

    for (final reference in ['a', 'b', 'c']) {
      expect(find.text('$reference:pending'), findsOneWidget);
    }
    final rows = tester.widgetList<Text>(find.byType(Text)).map((t) => t.data).toList();
    expect(rows, ['c:pending', 'a:pending', 'b:pending']);
  });

  testWidgets('the list can empty out and fill again', (tester) async {
    await show(tester, [order('a')]);
    await show(tester, []);
    await tester.pumpAndSettle();
    expect(find.byType(Text), findsNothing);

    await show(tester, [order('d')]);
    await tester.pumpAndSettle();
    expect(find.text('d:pending'), findsOneWidget);
  });
}

/// One row; counts how many times each order's row is created.
class _Row extends StatefulWidget {
  const _Row(this.order, this.mounts);

  final Order order;
  final Map<String, int> mounts;

  @override
  State<_Row> createState() => _RowState();
}

class _RowState extends State<_Row> {
  @override
  void initState() {
    super.initState();
    widget.mounts.update(widget.order.reference, (n) => n + 1, ifAbsent: () => 1);
  }

  @override
  Widget build(BuildContext context) =>
      SizedBox(height: 40, child: Text('${widget.order.reference}:${widget.order.status}'));
}
