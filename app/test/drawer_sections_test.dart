import 'package:flutter_test/flutter_test.dart';
import 'package:theline_dashboard/api/models.dart';
import 'package:theline_dashboard/widgets/app_drawer.dart';

/// The drawer shows the site's admin sections by role: everything for the owner, orders and the live screen for staff.
void main() {
  TeamUser user(String role) => TeamUser(name: 'Test', email: 't@example.test', role: role, roleLabel: role, locale: 'ar');

  test('the owner sees every admin section', () {
    expect(AdminSection.visibleTo(user('owner')), AdminSection.values);
  });

  test('staff see the orders and the live screen only', () {
    expect(AdminSection.visibleTo(user('staff')), [
      AdminSection.live,
      AdminSection.calls,
      AdminSection.today,
      AdminSection.allOrders,
    ]);
  });

  test('nobody signed in sees no owner section', () {
    expect(AdminSection.visibleTo(null).any((s) => s.ownerOnly), isFalse);
  });
}
