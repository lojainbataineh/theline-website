import 'package:flutter_test/flutter_test.dart';
import 'package:theline_dashboard/api/models.dart';
import 'package:theline_dashboard/screens/admin_panel_screen.dart';

/// The web admin inside the app (docs/API.md, "Admin panel (owner)").
void main() {
  TeamUser user(String role) => TeamUser.fromJson({'name': 'x', 'email': 'x@x', 'role': role});

  test('only the owner gets the admin panel entry', () {
    expect(user('owner').isOwner, isTrue);
    expect(user('staff').isOwner, isFalse);
    expect(TeamUser.fromJson({}).isOwner, isFalse);
  });

  test('the panel opens only our own site', () {
    final site = Uri.parse('http://192.168.1.214:8001');
    expect(isAdminPanelUrl(Uri.parse('http://192.168.1.214:8001/admin/orders'), site), isTrue);
    expect(isAdminPanelUrl(Uri.parse('http://192.168.1.214:8000/admin'), site), isFalse);
    expect(isAdminPanelUrl(Uri.parse('https://192.168.1.214:8001/admin'), site), isFalse);
    expect(isAdminPanelUrl(Uri.parse('https://www.instagram.com/thelinecoffeehouse/'), site), isFalse);
    expect(isAdminPanelUrl(null, site), isFalse);
  });

  test('the login link never prints its token', () {
    final link = AdminLink.fromJson({'url': 'http://x/admin/app-login', 'token': 'a' * 64});
    expect(link.toString(), isNot(contains('a' * 64)));
  });
}
