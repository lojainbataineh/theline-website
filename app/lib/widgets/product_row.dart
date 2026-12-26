import 'package:material_ui/material_ui.dart';

import '../api/models.dart';
import '../l10n.dart';
import '../theme.dart';

/// A product card of the admin tab: photo, name, price, stock and status labels, and the availability switch.
/// Tapping it opens the product form.
class ProductRow extends StatelessWidget {
  const ProductRow({super.key, required this.product, required this.saving, required this.onToggle, required this.onEdit});

  final ProductItem product;
  final bool saving;
  final ValueChanged<bool> onToggle;
  final VoidCallback onEdit;

  @override
  Widget build(BuildContext context) {
    final stock = product.stockQty == null ? tr(context, 'stock_unlimited') : '${product.stockQty}';
    final notes = [
      money(context, product.unitPrice),
      '${tr(context, 'stock')}: $stock',
      if (!product.listedOnMenu) tr(context, 'hidden_on_menu'),
    ].join(' · ');

    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: Card(
        child: ListTile(
          onTap: saving ? null : onEdit,
          leading: ClipRRect(
            borderRadius: BorderRadius.circular(8),
            child: SizedBox(
              width: 44,
              height: 44,
              child: product.imageUrl == null
                  ? const ColoredBox(color: Brand.char2)
                  : Image.network(
                      product.imageUrl!,
                      fit: BoxFit.cover,
                      cacheWidth: 132,
                      errorBuilder: (_, _, _) => const ColoredBox(color: Brand.char2),
                    ),
            ),
          ),
          title: Text(
            product.name,
            style: TextStyle(fontWeight: FontWeight.w800, color: product.available ? Brand.cream : Brand.ash),
          ),
          subtitle: Text(
            product.available ? notes : '${tr(context, 'unavailable')} · $notes',
            style: TextStyle(color: product.available ? Brand.ash : Brand.orange),
          ),
          trailing: Switch(
            value: product.available,
            activeThumbColor: Brand.green,
            onChanged: saving ? null : onToggle,
          ),
        ),
      ),
    );
  }
}
