import 'package:flutter_test/flutter_test.dart';
import 'package:theline_dashboard/widgets/common.dart';

/// The order screen shows the full date and time an order was placed.
void main() {
  test('the date line has the day, month, year, hour and minute', () {
    expect(dateTime(DateTime(2026, 12, 9, 7, 5)), '09/12/2026 · 07:05');
    expect(dateTime(DateTime(2026, 1, 29, 23, 41)), '29/01/2026 · 23:41');
    expect(dateTime(null), '--');
  });

  test('the age shows hours and minutes once past an hour', () {
    final now = DateTime.now();
    expect(waited(now.subtract(const Duration(minutes: 36, seconds: 5)), 'ar'), 'منذ 36 د');
    expect(waited(now.subtract(const Duration(hours: 22, minutes: 35, seconds: 5)), 'ar'), 'منذ 22 س 35 د');
    expect(waited(now.subtract(const Duration(hours: 2, seconds: 5)), 'ar'), 'منذ 2 س');
    expect(waited(now.subtract(const Duration(hours: 1, minutes: 5, seconds: 5)), 'en'), '1 h 5 min ago');
    expect(waited(now, 'ar'), 'الآن');
  });

  test('the last update uses the 12-hour clock', () {
    expect(clock12(DateTime(2026, 12, 29, 15, 39), 'ar'), '3:39 م');
    expect(clock12(DateTime(2026, 12, 29, 0, 5), 'en'), '12:05 am');
    expect(clock12(DateTime(2026, 12, 29, 12, 0), 'ar'), '12:00 م');
  });
}
