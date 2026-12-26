import 'package:flutter_test/flutter_test.dart';
import 'package:theline_dashboard/api/models.dart';

/// The admin tab reads /products and /reports/summary as documented in docs/API.md.
void main() {
  test('products are read per category with availability, stock and the price a customer pays', () {
    final group = ProductGroup.fromJson({
      'id': 2,
      'name': 'قهوة كلاسيكية',
      'products': [
        {
          'id': 7,
          'name': 'إسبريسو',
          'price': '2.50',
          'sale_price': 2.0,
          'image_url': 'http://x/images/espresso.webp',
          'available': true,
          'listed_on_menu': true,
          'stock_qty': 3,
        },
        {'id': 8, 'name': 'لاتيه', 'price': 3, 'sale_price': null, 'available': false, 'listed_on_menu': false, 'stock_qty': null},
      ],
    });

    expect(group.name, 'قهوة كلاسيكية');
    expect(group.products.first.unitPrice, 2.0);
    expect(group.products.first.stockQty, 3);
    expect(group.products.last.available, isFalse);
    expect(group.products.last.listedOnMenu, isFalse);
    expect(group.products.last.stockQty, isNull);
    expect(group.products.last.unitPrice, 3.0);
  });

  test('the catalog carries every category and the product form fields', () {
    final catalog = ProductCatalog.fromJson({
      'data': [
        {
          'id': 2,
          'name': 'قهوة',
          'products': [
            {
              'id': 7,
              'name': 'إسبريسو',
              'name_ar': 'إسبريسو',
              'name_en': 'Espresso',
              'description_ar': 'شوت',
              'description_en': null,
              'category_id': 2,
              'price': 2,
              'sale_price': null,
              'cost_price': '0.60',
              'prep_time_min': 5,
              'image_url': 'http://x/i.webp',
              'has_image': true,
              'available': true,
              'listed_on_menu': true,
              'stock_qty': null,
            },
          ],
        },
      ],
      'categories': [
        {'id': 2, 'name': 'قهوة'},
        {'id': 9, 'name': 'فاضي'},
      ],
    });

    final product = catalog.groups.single.products.single;
    expect(catalog.categories.map((c) => c.id), [2, 9]);
    expect(product.nameEn, 'Espresso');
    expect(product.descriptionEn, isNull);
    expect(product.categoryId, 2);
    expect(product.costPrice, 0.6);
    expect(product.prepMinutes, 5);
    expect(product.hasImage, isTrue);
  });

  test('the sales summary is read, and missing parts are zero, not errors', () {
    final summary = SalesSummary.fromJson({
      'today': {'orders': 2, 'sales': 8, 'average': 4, 'cancelled': 1},
      'last_30_days': {'orders': 17, 'sales': '50.00', 'average': 2.94, 'cancelled': 0},
      'top_products': [
        {'name': 'إسبريسو', 'qty': 6, 'sales': 15},
      ],
    });

    expect(summary.today.sales, 8.0);
    expect(summary.last30.sales, 50.0);
    expect(summary.last30.average, 2.94);
    expect(summary.topProducts.single.qty, 6);

    final empty = SalesSummary.fromJson({});
    expect(empty.today.orders, 0);
    expect(empty.topProducts, isEmpty);
  });

  test('only the owner role counts as owner', () {
    expect(TeamUser.fromJson({'role': 'owner'}).isOwner, isTrue);
    expect(TeamUser.fromJson({'role': 'staff'}).isOwner, isFalse);
    expect(TeamUser.fromJson({}).isOwner, isFalse);
  });
}
