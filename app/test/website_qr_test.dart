import 'dart:io';

import 'package:flutter/services.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:qr/qr.dart';
import 'package:theline_dashboard/config.dart';
import 'package:theline_dashboard/screens/website_qr_screen.dart';
import 'package:theline_dashboard/services/website_qr.dart';
import 'package:theline_dashboard/state/app_state.dart';
import 'package:theline_dashboard/widgets/powered_by.dart';

/// «رمز QR للموقع»: the code holds exactly the public website address, is made on the phone at level H with a white
/// border, and the page fits every phone width in both languages. The share picture and the four PDFs are written to
/// build/website_qr/, where tool/check_website_qr.sh reads the code back from each of them.
void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  test('the code holds exactly the public website address', () {
    expect(AppConfig.websiteUrl, 'https://theline.baianati.com');
    final local = RegExp(r'localhost|127\.0\.0\.1|10\.0\.2\.2|192\.168\.|\.test\b|:800\d');
    expect(local.hasMatch(AppConfig.websiteUrl), isFalse);
    expect(QrTexts.address, 'theline.baianati.com');
  });

  test('the code is level H with a four-module white border and the same modules as the qr package makes', () {
    final code = WebsiteQr.site;
    final reference = QrImage(QrCode.fromData(data: 'https://theline.baianati.com', errorCorrectLevel: QrErrorCorrectLevel.H));
    expect(reference.errorCorrectLevel, QrErrorCorrectLevel.H);
    expect(code.moduleCount, reference.moduleCount);
    expect(WebsiteQr.quietZone, 4);
    expect(code.sizeWithBorder, code.moduleCount + 8);
    for (var r = 0; r < code.moduleCount; r++) {
      for (var c = 0; c < code.moduleCount; c++) {
        expect(code.isDark(r, c), reference.isDark(r, c));
      }
    }
    // The runs cover exactly the dark modules.
    final dark = code.runs().fold<int>(0, (sum, run) => sum + run.$3);
    var expected = 0;
    for (var i = 0; i < code.moduleCount * code.moduleCount; i++) {
      if (code.isDark(i ~/ code.moduleCount, i % code.moduleCount)) expected++;
    }
    expect(dark, expected);
  });

  testWidgets('the share picture and every print size are made, sharp and with the Arabic font embedded', (tester) async {
    await tester.runAsync(() async {
      final fonts = FontLoader(QrArtAssets.fontFamily)
        ..addFont(rootBundle.load('assets/fonts/IBMPlexSansArabic-Regular.ttf'))
        ..addFont(rootBundle.load('assets/fonts/IBMPlexSansArabic-Bold.ttf'));
      await fonts.load();
      final assets = await QrArtAssets.load();
      final out = Directory('build/website_qr')..createSync(recursive: true);

      final png = await websiteQrPng(assets);
      final header = ByteData.sublistView(png, 16, 24);
      expect(header.getUint32(0), greaterThanOrEqualTo(2000), reason: 'share picture width');
      File('${out.path}/share.png').writeAsBytesSync(png);

      for (final size in QrPrintSize.values) {
        final pdf = await websiteQrPdf(size, assets);
        expect(String.fromCharCodes(pdf.sublist(0, 5)), '%PDF-');
        File('${out.path}/${size.name}.pdf').writeAsBytesSync(pdf);
      }
    });
  });

  group('the page fits every phone width in both languages', () {
    Future<void> pump(WidgetTester tester, double width, String locale) async {
      tester.view.physicalSize = Size(width * 3, 860 * 3);
      tester.view.devicePixelRatio = 3;
      addTearDown(tester.view.reset);
      final state = AppState(navigatorKey: GlobalKey<NavigatorState>())..locale = locale;
      await tester.pumpWidget(
        AppScope(
          state: state,
          child: MaterialApp(
            home: Directionality(
              textDirection: locale == 'ar' ? TextDirection.rtl : TextDirection.ltr,
              child: const WebsiteQrScreen(),
            ),
          ),
        ),
      );
      await tester.pump();
    }

    for (final width in [320.0, 360.0, 390.0, 430.0]) {
      for (final locale in ['ar', 'en']) {
        testWidgets('$width px, $locale', (tester) async {
          await pump(tester, width, locale);
          expect(tester.takeException(), isNull);

          final card = tester.getRect(find.byKey(const Key('qr_card')));
          expect(card.left, greaterThanOrEqualTo(0));
          expect(card.right, lessThanOrEqualTo(width));
          final code = tester.getRect(find.byKey(const Key('qr_code')));
          expect(code.width, moreOrLessEquals(code.height));
          expect(code.width, greaterThanOrEqualTo(240), reason: 'a large code');
          expect(tester.getRect(find.byType(Image).first).bottom, lessThanOrEqualTo(code.top), reason: 'logo above the code');
          expect(tester.getRect(find.byKey(const Key('qr_address'))).top, greaterThanOrEqualTo(code.bottom), reason: 'address below');
          expect(find.text(AppConfig.websiteUrl), findsOneWidget);
          expect(find.text(locale == 'ar' ? 'مشاركة' : 'Share'), findsOneWidget);
          expect(find.text(locale == 'ar' ? 'طباعة' : 'Print'), findsOneWidget);

          final share = tester.getRect(find.byKey(const Key('qr_share')));
          final print = tester.getRect(find.byKey(const Key('qr_print')));
          expect(share.height, greaterThanOrEqualTo(56));
          expect(share.top, print.top);
          // «مشاركة» comes first in reading order: on the right in Arabic, on the left in English.
          expect(locale == 'ar' ? share.left > print.left : share.left < print.left, isTrue);

          await tester.scrollUntilVisible(find.byType(PoweredBy), 200, scrollable: find.byType(Scrollable).first);
          expect(find.byType(PoweredBy), findsOneWidget);
        });
      }
    }

    testWidgets('«طباعة» opens the size choice with the four sizes', (tester) async {
      await pump(tester, 360, 'ar');
      await tester.tap(find.byKey(const Key('qr_print')));
      await tester.pump();
      await tester.pump(const Duration(milliseconds: 400));
      expect(find.text('اختر المقاس'), findsOneWidget);
      for (final label in ['ملصق A4', 'A5 للكاونتر', 'ملصقات طاولات 8×8 سم (6 في الصفحة)', 'بطاقات صغيرة (8 في الصفحة)']) {
        expect(find.text(label), findsOneWidget);
      }
      final list = find.descendant(of: find.byType(WebsiteQrPrintScreen), matching: find.byType(Scrollable)).first;
      await tester.scrollUntilVisible(find.byKey(const Key('qr_print_now')), 200, scrollable: list);
      await tester.scrollUntilVisible(find.byKey(const Key('qr_save_pdf')), 200, scrollable: list);
      await tester.scrollUntilVisible(find.descendant(of: find.byType(WebsiteQrPrintScreen), matching: find.byType(PoweredBy)), 200, scrollable: list);
      expect(tester.takeException(), isNull);
    });
  });
}
