import 'dart:typed_data';

import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../api/api_client.dart';
import '../api/models.dart';
import '../config.dart';
import '../l10n.dart';
import '../state/app_state.dart';

/// The CliQ receipt, loaded with the team token. Images zoom; a PDF points to the web admin.
class ReceiptScreen extends StatefulWidget {
  const ReceiptScreen({super.key, required this.order});

  final Order order;

  @override
  State<ReceiptScreen> createState() => _ReceiptScreenState();
}

class _ReceiptScreenState extends State<ReceiptScreen> {
  Uint8List? _bytes;
  String _type = '';
  String? _error;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) async {
      try {
        final file = await AppScope.read(context).api.receipt(widget.order.receiptUrl!);
        if (mounted) {
          setState(() {
            _bytes = file.bytes;
            _type = file.type;
          });
        }
      } on ApiException catch (e) {
        if (mounted) setState(() => _error = e.message);
      }
    });
  }

  @override
  Widget build(BuildContext context) {
    final bytes = _bytes;
    Widget body;
    if (_error != null) {
      body = Center(child: Text(_error!));
    } else if (bytes == null) {
      body = const Center(child: CircularProgressIndicator());
    } else if (_type.startsWith('image/')) {
      body = InteractiveViewer(maxScale: 5, child: Center(child: Image.memory(bytes)));
    } else {
      body = Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(tr(context, 'receipt_pdf'), textAlign: TextAlign.center),
              const SizedBox(height: 16),
              FilledButton(
                onPressed: () => launchUrl(
                  Uri.parse('${AppConfig.apiBase}/admin/orders/${widget.order.reference}'),
                  mode: LaunchMode.externalApplication,
                ),
                child: Text(tr(context, 'open_admin')),
              ),
            ],
          ),
        ),
      );
    }

    return Scaffold(
      appBar: AppBar(title: Text('${tr(context, 'receipt')} · #${widget.order.number}')),
      body: body,
    );
  }
}
