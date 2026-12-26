import 'package:material_ui/material_ui.dart';

import '../theme.dart';

/// The admin tab's "Product availability" header: the title on its own line, then "Add product" (filled, the
/// main action) and, for the owner, "Add category" (outlined) side by side with equal width. Labels shrink
/// rather than wrap or cut off on a small phone or with a large system font.
class ProductsHeader extends StatelessWidget {
  const ProductsHeader({
    super.key,
    required this.title,
    required this.addProductLabel,
    required this.onAddProduct,
    this.addCategoryLabel,
    this.onAddCategory,
  });

  final String title;
  final String addProductLabel;
  final VoidCallback onAddProduct;

  /// Null hides the button (staff).
  final String? addCategoryLabel;
  final VoidCallback? onAddCategory;

  static const _height = 52.0;
  static final _shape = RoundedRectangleBorder(borderRadius: BorderRadius.circular(_height / 2));

  @override
  Widget build(BuildContext context) {
    final addCategory = addCategoryLabel != null && onAddCategory != null;

    return Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(4, 4, 4, 10),
            child: Text(title, style: const TextStyle(fontSize: 19, fontWeight: FontWeight.w900, color: Brand.cream)),
          ),
          Row(
            children: [
              Expanded(
                child: FilledButton(
                  key: const ValueKey('add_product'),
                  onPressed: onAddProduct,
                  style: FilledButton.styleFrom(minimumSize: const Size.fromHeight(_height), shape: _shape),
                  child: _Label(Icons.add, addProductLabel),
                ),
              ),
              if (addCategory) ...[
                const SizedBox(width: 10),
                Expanded(
                  child: OutlinedButton(
                    key: const ValueKey('add_category'),
                    onPressed: onAddCategory,
                    style: OutlinedButton.styleFrom(
                      minimumSize: const Size.fromHeight(_height),
                      shape: _shape,
                      foregroundColor: Brand.red,
                      side: const BorderSide(color: Brand.red, width: 1.5),
                    ),
                    child: _Label(Icons.add, addCategoryLabel!),
                  ),
                ),
              ],
            ],
          ),
        ],
      ),
    );
  }
}

/// Icon and text on one line, scaled down to fit instead of wrapping.
class _Label extends StatelessWidget {
  const _Label(this.icon, this.text);

  final IconData icon;
  final String text;

  @override
  Widget build(BuildContext context) => FittedBox(
    fit: BoxFit.scaleDown,
    child: Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Icon(icon, size: 20),
        const SizedBox(width: 6),
        Text(text, maxLines: 1, softWrap: false, style: const TextStyle(fontWeight: FontWeight.w800)),
      ],
    ),
  );
}
