import 'dart:io';

import 'package:flutter_test/flutter_test.dart';
import 'package:theline_dashboard/l10n.dart';
import 'package:theline_dashboard/services/user_guide.dart';

/// «دليل الاستخدام»: the guide is a PDF inside the APK, in step with docs/user-guide/pdf, opened in the phone's PDF
/// reader; its messages exist in both languages.
void main() {
  test('each team guide has its PDF in the app, the same file as the docs copy', () {
    expect(File('pubspec.yaml').readAsStringSync(), contains('- assets/guide/'));
    for (final guide in TeamGuide.values) {
      for (final lang in ['ar', 'en']) {
        final asset = File(guideAsset(guide, lang));
        expect(asset.existsSync(), isTrue, reason: asset.path);
        expect(asset.readAsBytesSync().take(5), '%PDF-'.codeUnits);
        final docs = File('../docs/user-guide/pdf/${asset.uri.pathSegments.last}');
        expect(asset.readAsBytesSync(), docs.readAsBytesSync(), reason: 'run docs/tools/make-user-guides.py');
      }
    }
  });

  test('another language falls back to Arabic', () {
    expect(guideAsset(TeamGuide.staff, 'en'), 'assets/guide/theline-staff-guide-en.pdf');
    expect(guideAsset(TeamGuide.owner, 'fr'), 'assets/guide/theline-owner-guide-ar.pdf');
  });

  test('the drawer item and the messages are in Arabic and English', () {
    expect(trFor('ar', 'user_guide'), 'دليل الاستخدام');
    expect(trFor('en', 'user_guide'), 'User guide');
    for (final key in ['guide_failed', 'guide_no_reader']) {
      expect(trFor('en', key), isNot(trFor('ar', key)), reason: key);
    }
  });
}
