import 'dart:io';

import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:theline_dashboard/widgets/powered_by.dart';

/// Baianati's credit line (protocol Step 10b): last on every screen, "Powered by" and the logo on one row.
void main() {
  testWidgets('the line shows the words and the logo, with a tap area at least 44 px high', (tester) async {
    await tester.pumpWidget(const MaterialApp(home: Scaffold(body: PoweredBy())));

    expect(find.text('Powered by'), findsOneWidget);
    expect(find.byType(Image), findsOneWidget);
    expect(tester.getSize(find.byKey(const Key('powered-by'))).height, greaterThanOrEqualTo(44));
  });

  test('every screen that scrolls ends with the line', () {
    final missing = <String>[];
    for (final file in Directory('lib/screens').listSync(recursive: true).whereType<File>()) {
      final source = file.readAsStringSync();
      final scrolls = RegExp(r'\b(ListView|CustomScrollView)\(').hasMatch(source);
      final onlyHorizontal = scrolls && !RegExp(r'\b(ListView|CustomScrollView)\((?![^)]*Axis\.horizontal)').hasMatch(source);
      if (scrolls && !onlyHorizontal && !source.contains('PoweredBy(')) missing.add(file.path);
    }
    expect(missing, isEmpty, reason: 'Screens that scroll without the credit line');
  });
}
