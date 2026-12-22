import 'package:material_ui/material_ui.dart';

import '../api/models.dart';
import '../l10n.dart';
import '../theme.dart';

/// Asks the cancel reason (3–300 letters, the customer sees it). Returns the reason, or null.
Future<String?> askCancelReason(BuildContext context, Order order) {
  final controller = TextEditingController();
  String? error;

  return showDialog<String>(
    context: context,
    builder: (context) => StatefulBuilder(
      builder: (context, setState) => AlertDialog(
        backgroundColor: Brand.char,
        title: Text('${tr(context, 'cancel_order')} \u2066#${order.number}\u2069'),
        content: TextField(
          controller: controller,
          autofocus: true,
          maxLength: 300,
          minLines: 2,
          maxLines: 4,
          decoration: InputDecoration(labelText: tr(context, 'cancel_reason'), errorText: error),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context),
            child: Text(tr(context, 'keep'), style: const TextStyle(color: Brand.cream)),
          ),
          FilledButton(
            style: FilledButton.styleFrom(backgroundColor: Brand.red, foregroundColor: Brand.cream, minimumSize: const Size(64, 44)),
            onPressed: () {
              final reason = controller.text.trim();
              if (reason.length < 3) {
                setState(() => error = tr(context, 'reason_short'));
                return;
              }
              Navigator.pop(context, reason);
            },
            child: Text(tr(context, 'confirm_cancel')),
          ),
        ],
      ),
    ),
  );
}
