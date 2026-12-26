import 'package:flutter_test/flutter_test.dart';
import 'package:theline_dashboard/api/models.dart';

/// The categories screen reads GET /categories as documented in docs/API.md ("Categories (owner)").
void main() {
  test('categories are read in menu order with counts, pictures and the order a new one gets', () {
    final list = CategoryList.fromJson({
      'data': [
        {
          'id': 3,
          'name': 'فرابيه',
          'name_ar': 'فرابيه',
          'name_en': 'Frappe',
          'slug': 'frappe',
          'visible': true,
          'sort': 3,
          'home_sort': null,
          'image_url': 'http://x/images/frappe.jpg',
          'image_tab_url': null,
          'products_count': 6,
          'can_delete': false,
        },
        {'id': 10, 'name': 'كرواسون', 'name_ar': 'كرواسون', 'name_en': 'Croissant', 'slug': 'croissant', 'visible': false, 'products_count': 0, 'can_delete': true},
      ],
      'next_sort': 11,
    });

    expect(list.nextSort, 11);
    expect(list.items.map((c) => c.id), [3, 10]);
    expect(list.items.first.productsCount, 6);
    expect(list.items.first.canDelete, isFalse);
    expect(list.items.first.imageUrl, 'http://x/images/frappe.jpg');
    expect(list.items.last.visible, isFalse);
    expect(list.items.last.option.name, 'كرواسون');
  });

  test('the link is made from the English name like the site makes it', () {
    expect(slugify('Hot Drinks'), 'hot-drinks');
    expect(slugify("  Chef's  Specials! "), 'chefs-specials');
    expect(slugify('Latte Bar 2'), 'latte-bar-2');
    expect(slugify('قهوة'), '');
  });
}
