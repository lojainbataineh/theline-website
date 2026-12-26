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

  test('the login page is recognised, only on our own site', () {
    final site = Uri.parse('http://192.168.1.214:8001');
    expect(isAdminLoginUrl(Uri.parse('http://192.168.1.214:8001/admin/login'), site), isTrue);
    expect(isAdminLoginUrl(Uri.parse('http://192.168.1.214:8001/admin'), site), isFalse);
    expect(isAdminLoginUrl(Uri.parse('http://evil.test:8001/admin/login'), site), isFalse);
  });

  test('15 minutes without use asks for the login again', () {
    final start = DateTime(2026, 12, 26, 10);
    expect(adminPanelIdle(start, start.add(const Duration(minutes: 14, seconds: 59))), isFalse);
    expect(adminPanelIdle(start, start.add(const Duration(minutes: 15))), isTrue);
  });

  test('the WebView marks itself for the site', () {
    expect(AdminPanelScreen.userAgentMark, 'TheLineDashboard');
  });
}
