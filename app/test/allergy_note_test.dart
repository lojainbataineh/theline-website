import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:theline_dashboard/api/models.dart';
import 'package:theline_dashboard/screens/product_form_screen.dart';
import 'package:theline_dashboard/state/app_state.dart';

/// «معلومات الحساسية» in the product form: one section with its title and helper line, the allergen chips and the
/// two optional note fields, in Arabic and English; the note is read from the product.
void main() {
  test('the note is read from the product, and is empty when the server sends none', () {
    final filled = ProductItem.fromJson({
      'id': 4,
      'name': 'لاتيه اللوتس',
      'price': 3,
      'allergy_note_ar': 'قد يحتوي على آثار مكسرات',
      'allergy_note_en': 'May contain traces of nuts',
    });
    expect(filled.allergyNoteAr, 'قد يحتوي على آثار مكسرات');
    expect(filled.allergyNoteEn, 'May contain traces of nuts');

    final older = ProductItem.fromJson({'id': 5, 'name': 'موكا', 'price': 3});
    expect(older.allergyNoteAr, isNull);
    expect(older.allergyNoteEn, isNull);
  });

  for (final locale in ['ar', 'en']) {
    testWidgets('the form groups the allergens and the note under one heading ($locale)', (tester) async {
      tester.view.physicalSize = const Size(360 * 3, 800 * 3);
      tester.view.devicePixelRatio = 3;
      addTearDown(tester.view.reset);
      final state = AppState(navigatorKey: GlobalKey<NavigatorState>())..locale = locale;
      final product = ProductItem.fromJson({
        'id': 4,
        'name': 'لاتيه اللوتس',
        'name_ar': 'لاتيه اللوتس',
        'name_en': 'Lotus latte',
        'price': 3,
        'allergens': ['milk'],
        'allergy_note_ar': 'قد يحتوي على آثار مكسرات',
      });
      await tester.pumpWidget(
        AppScope(
          state: state,
          child: MaterialApp(
            home: Directionality(
              textDirection: locale == 'ar' ? TextDirection.rtl : TextDirection.ltr,
              child: ProductFormScreen(product: product, categories: [CategoryOption(1, 'قهوة')]),
            ),
          ),
        ),
      );

      final list = find.byType(Scrollable).first;
      await tester.scrollUntilVisible(find.byKey(const Key('allergy_section')), 300, scrollable: list);
      final ar = locale == 'ar';
      expect(find.text(ar ? 'معلومات الحساسية' : 'Allergy information'), findsOneWidget);
      expect(
        find.text(
          ar
              ? 'اختياري. عبّيه فقط إذا متأكد من المكونات؛ المحل مسؤول عن صحة هذه المعلومات.'
              : 'Optional. Fill it in only if you are sure of the ingredients; the shop is responsible for this information.',
        ),
        findsOneWidget,
      );

      // The chips come after the heading, then the two note fields
      final heading = tester.getRect(find.byKey(const Key('allergy_section')));
      await tester.scrollUntilVisible(find.text(ar ? 'ملاحظة الحساسية (إنجليزي)' : 'Allergy note (English)'), 200, scrollable: list);
      expect(find.text(ar ? 'ملاحظة الحساسية (عربي)' : 'Allergy note (Arabic)'), findsOneWidget);
      expect(find.text('قد يحتوي على آثار مكسرات'), findsOneWidget);
      expect(tester.getRect(find.text(ar ? 'ملاحظة الحساسية (عربي)' : 'Allergy note (Arabic)')).top, greaterThan(heading.top));
      expect(tester.takeException(), isNull);
    });
  }
}
