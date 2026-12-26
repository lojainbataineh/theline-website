import 'package:flutter/rendering.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:theline_dashboard/widgets/products_header.dart';

/// The admin tab's header: title on its own line, then "Add product" and, for the owner, "Add category" side by
/// side with equal width, never cut off or wrapped.
void main() {
  Future<void> pump(WidgetTester tester, {required double width, required double textScale, required bool owner, String locale = 'ar'}) async {
    tester.view.physicalSize = Size(width * 3, 900 * 3);
    tester.view.devicePixelRatio = 3;
    addTearDown(tester.view.reset);
    final arabic = locale == 'ar';
    await tester.pumpWidget(
      MediaQuery(
        data: MediaQueryData(size: Size(width, 900), textScaler: TextScaler.linear(textScale)),
        child: MaterialApp(
          home: Directionality(
            textDirection: arabic ? TextDirection.rtl : TextDirection.ltr,
            child: Scaffold(
              body: Padding(
                padding: const EdgeInsets.all(14),
                child: ProductsHeader(
                  title: arabic ? 'توفّر المنتجات' : 'Product availability',
                  addProductLabel: arabic ? 'إضافة منتج' : 'Add product',
                  onAddProduct: () {},
                  addCategoryLabel: owner ? (arabic ? 'إضافة تصنيف' : 'Add category') : null,
                  onAddCategory: owner ? () {} : null,
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }

  for (final (width, scale, locale) in [(320.0, 1.0, 'ar'), (320.0, 2.0, 'ar'), (360.0, 1.3, 'en'), (320.0, 2.0, 'en')]) {
    testWidgets('owner: two equal buttons under the title at $width px, font x$scale, $locale', (tester) async {
      await pump(tester, width: width, textScale: scale, owner: true, locale: locale);

      expect(tester.takeException(), isNull);
      final product = tester.getRect(find.byKey(const ValueKey('add_product')));
      final category = tester.getRect(find.byKey(const ValueKey('add_category')));
      expect(product.width, moreOrLessEquals(category.width, epsilon: 0.5));
      expect(product.height, category.height);
      expect(product.top, category.top);
      expect(tester.getRect(find.byType(Text).first).bottom, lessThanOrEqualTo(product.top));
      expect(find.byType(FilledButton), findsOneWidget);
      expect(find.byType(OutlinedButton), findsOneWidget);

      // Each label stays on one line, inside its button.
      for (final key in ['add_product', 'add_category']) {
        final label = find.descendant(of: find.byKey(ValueKey(key)), matching: find.byType(Text));
        final paragraph = tester.renderObject<RenderParagraph>(label);
        expect(paragraph.didExceedMaxLines, isFalse);
        final button = tester.getRect(find.byKey(ValueKey(key)));
        final text = tester.getRect(label);
        expect(text.left, greaterThanOrEqualTo(button.left));
        expect(text.right, lessThanOrEqualTo(button.right));
      }
    });
  }

  testWidgets('staff see only "Add product"', (tester) async {
    await pump(tester, width: 360, textScale: 1, owner: false);

    expect(find.byKey(const ValueKey('add_product')), findsOneWidget);
    expect(find.byKey(const ValueKey('add_category')), findsNothing);
    expect(find.text('إضافة تصنيف'), findsNothing);
  });
}
