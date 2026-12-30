import 'package:flutter_test/flutter_test.dart';
import 'package:theline_dashboard/api/models.dart';
import 'package:theline_dashboard/widgets/app_drawer.dart';

/// The drawer shows the site's admin sections by role: everything for the owner, orders and the live screen for staff.
void main() {
  TeamUser user(String role, {bool loyalty = false}) =>
      TeamUser(name: 'Test', email: 't@example.test', role: role, roleLabel: role, locale: 'ar', manageLoyalty: loyalty);

  test('the owner with the loyalty permission sees every admin section', () {
    expect(AdminSection.visibleTo(user('owner', loyalty: true)), AdminSection.values);
  });

  test('an owner without the loyalty permission does not see loyalty points', () {
    expect(AdminSection.visibleTo(user('owner')), AdminSection.values.where((s) => s != AdminSection.loyalty).toList());
  });

  test('staff never see loyalty points, even with the flag', () {
    expect(AdminSection.visibleTo(user('staff', loyalty: true)).contains(AdminSection.loyalty), isFalse);
  });

  test('staff see the orders, the live screen and the website QR code only', () {
    expect(AdminSection.visibleTo(user('staff')), [
      AdminSection.live,
      AdminSection.calls,
      AdminSection.today,
      AdminSection.allOrders,
      AdminSection.websiteQr,
    ]);
  });

  test('the website QR code sits in «المحل» right after the tables', () {
    const all = AdminSection.values;
    expect(all[all.indexOf(AdminSection.tables) + 1], AdminSection.websiteQr);
    expect(AdminSection.websiteQr.group, 'shop');
    expect(AdminSection.websiteQr.ownerOnly, isFalse);
  });

  test('nobody signed in sees no owner section', () {
    expect(AdminSection.visibleTo(null).any((s) => s.ownerOnly), isFalse);
  });
}
