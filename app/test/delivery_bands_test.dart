import 'package:flutter_test/flutter_test.dart';
import 'package:theline_dashboard/screens/sections/settings_screen.dart';

void main() {
  test('bands that follow on from 0 have no gap', () {
    expect(bandGaps([
      {'from': 0, 'to': 3, 'fee': 1},
      {'from': 3, 'to': 7, 'fee': 2},
    ]), isEmpty);
    expect(bandGaps([]), isEmpty);
  });

  test('a gap between two bands is named', () {
    expect(bandGaps([
      {'from': 0, 'to': 3, 'fee': 1},
      {'from': 5.0, 'to': 7.0, 'fee': 2},
    ]), [(3.0, 5.0)]);
  });

  test('a first band that does not start at 0 is a gap from 0', () {
    expect(bandGaps([
      {'from': 1.5, 'to': 4, 'fee': 1},
    ]), [(0.0, 1.5)]);
  });

  test('rows still being typed are skipped', () {
    expect(bandGaps([
      {'from': 0, 'to': 3, 'fee': 1},
      {'from': 3, 'to': null, 'fee': null},
      {'from': '', 'to': '', 'fee': ''},
    ]), isEmpty);
  });

  test('km are written without a trailing .0', () {
    expect(kmText(3), '3');
    expect(kmText(1.5), '1.5');
  });

  test('the delivery form has the minimum order field', () {
    expect(deliveryFields.any((f) => f.key == 'delivery.min_order' && f.kind == 'number'), isTrue);
  });
}
