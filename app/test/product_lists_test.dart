import 'package:flutter_test/flutter_test.dart';
import 'package:theline_dashboard/api/models.dart';

/// The admin tab by menu list (docs/API.md, "Admin tab: products and sales summary").
void main() {
  ProductCategoryList lists() => ProductCategoryList.fromJson({
    'data': [
      {'id': 3, 'name': 'فرابيه', 'visible': true, 'image_url': 'http://x/frappe.jpg', 'products_count': 6, 'available_count': 6, 'hidden_count': 0},
      {'id': 129, 'name': 'العروض', 'visible': false, 'image_url': null, 'products_count': 1, 'available_count': 1, 'hidden_count': 0},
      {'id': null, 'name': 'منتجات أخرى', 'visible': true, 'products_count': 1, 'available_count': 1, 'hidden_count': 1},
    ],
    'categories': [
      {'id': 3, 'name': 'فرابيه'},
      {'id': 129, 'name': 'العروض'},
    ],
  });

  test('the lists are read in order, with hidden ones marked and "other products" last', () {
    final read = lists();

    expect(read.items.map((l) => l.id), [3, 129, null]);
    expect(read.items[1].visible, isFalse);
    expect(read.items[0].imageUrl, 'http://x/frappe.jpg');
    expect(read.items.map((l) => l.filter), ['3', '129', 'other']);
    expect(read.categories.map((c) => c.name), ['فرابيه', 'العروض']);
  });

  test('a switch answer updates the counts of every list the product is in', () {
    final read = lists();
    final saved = ProductSaved.fromJson({
      'data': {'id': 87, 'name': 'فرابيه تشيزكيك', 'available': false, 'price': 3.5, 'category_ids': [3, 129]},
      'category_counts': [
        {'id': 3, 'products_count': 6, 'available_count': 5, 'hidden_count': 0},
        {'id': 129, 'products_count': 1, 'available_count': 0, 'hidden_count': 0},
      ],
    });

    expect(saved.product.available, isFalse);
    expect(saved.product.categoryIds, [3, 129]);
    expect(read.apply(saved.counts), isTrue);
    expect(read.items[0].counts.available, 5);
    expect(read.items[1].counts.available, 0);
    expect(read.items[2].counts.available, 1);
    expect(read.apply({999: saved.counts[3]!}), isFalse);
  });

  test('a page knows whether more follow', () {
    final page = ProductPage.fromJson({
      'data': [
        {'id': 7, 'name': 'إسبريسو', 'price': 2, 'available': true, 'category_ids': [2]},
      ],
      'meta': {'current_page': 1, 'last_page': 3, 'total': 61},
    });

    expect(page.items.single.categoryIds, [2]);
    expect(page.hasMore, isTrue);
    expect(page.total, 61);
    expect(ProductPage.fromJson({'data': [], 'meta': {'current_page': 3, 'last_page': 3}}).hasMore, isFalse);
    expect(ProductItem.fromJson({'id': 1, 'name': 'لاتيه'}).categoryIds, isEmpty);
  });
}
