import 'dart:typed_data';

import 'package:material_ui/material_ui.dart';
import 'package:printing/printing.dart';
import 'package:share_plus/share_plus.dart';

import '../config.dart';
import '../l10n.dart';
import '../services/website_qr.dart';
import '../theme.dart';
import '../widgets/form_fields.dart';
import '../widgets/powered_by.dart';

/// «رمز QR للموقع»: the website's QR code (AppConfig.websiteUrl) to share or print. Customers scan it and order from
/// the website, not from the app. Made on the phone, so it works without internet; open to every team account.
class WebsiteQrScreen extends StatefulWidget {
  const WebsiteQrScreen({super.key});

  @override
  State<WebsiteQrScreen> createState() => _WebsiteQrScreenState();
}

class _WebsiteQrScreenState extends State<WebsiteQrScreen> {
  bool _sharing = false;

  Future<void> _share() async {
    setState(() => _sharing = true);
    try {
      final png = await websiteQrPng(await QrArtAssets.load());
      await SharePlus.instance.share(
        ShareParams(
          files: [XFile.fromData(png, mimeType: 'image/png', name: 'theline-website-qr.png')],
          fileNameOverrides: const ['theline-website-qr.png'],
          text: AppConfig.websiteUrl,
          subject: 'The Line',
        ),
      );
    } catch (_) {
      if (mounted) await showQrMessage(context, 'qr_share_failed');
    } finally {
      if (mounted) setState(() => _sharing = false);
    }
  }

  void _print() => Navigator.push(context, MaterialPageRoute<void>(builder: (_) => const WebsiteQrPrintScreen()));

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: Text(tr(context, 'sec_website_qr'))),
    body: SafeArea(
      child: ListView(
        padding: const EdgeInsets.fromLTRB(16, 12, 16, 16),
        children: [
          Text(tr(context, 'qr_intro'), textAlign: TextAlign.center, style: const TextStyle(color: Brand.ash, fontSize: 15)),
          const SizedBox(height: 14),
          const Center(child: WebsiteQrCard()),
          const SizedBox(height: 20),
          Row(
            children: [
              Expanded(
                child: FilledButton.icon(
                  key: const Key('qr_share'),
                  onPressed: _sharing ? null : _share,
                  style: FilledButton.styleFrom(minimumSize: const Size.fromHeight(58)),
                  icon: _sharing
                      ? const SizedBox.square(dimension: 20, child: CircularProgressIndicator(strokeWidth: 2.4))
                      : const Icon(Icons.share),
                  label: Text(tr(context, 'qr_share'), style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800)),
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: OutlinedButton.icon(
                  key: const Key('qr_print'),
                  onPressed: _print,
                  style: OutlinedButton.styleFrom(minimumSize: const Size.fromHeight(58)),
                  icon: const Icon(Icons.print),
                  label: Text(tr(context, 'qr_print'), style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800)),
                ),
              ),
            ],
          ),
          const PoweredBy(),
        ],
      ),
    ),
  );
}

/// The code on screen: a white card with the logo above, the code, and the address below.
class WebsiteQrCard extends StatelessWidget {
  const WebsiteQrCard({super.key});

  @override
  Widget build(BuildContext context) => ConstrainedBox(
    constraints: const BoxConstraints(maxWidth: 440),
    child: Container(
      key: const Key('qr_card'),
      padding: const EdgeInsets.fromLTRB(18, 20, 18, 16),
      decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(20)),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          // The app's logo is white for its dark screens: black here, on the white card.
          Image.asset('assets/images/logo.png', height: 72, color: Colors.black, colorBlendMode: BlendMode.srcIn),
          const SizedBox(height: 10),
          AspectRatio(
            aspectRatio: 1,
            child: Semantics(
              image: true,
              label: 'QR ${AppConfig.websiteUrl}',
              child: CustomPaint(key: const Key('qr_code'), painter: _QrPainter(WebsiteQr.site)),
            ),
          ),
          const SizedBox(height: 8),
          Directionality(
            textDirection: TextDirection.ltr,
            child: FittedBox(
              fit: BoxFit.scaleDown,
              child: SelectableText(
                AppConfig.websiteUrl,
                key: const Key('qr_address'),
                style: const TextStyle(color: Colors.black, fontSize: 18, fontWeight: FontWeight.w800),
              ),
            ),
          ),
        ],
      ),
    ),
  );
}

class _QrPainter extends CustomPainter {
  _QrPainter(this.qr);

  final WebsiteQr qr;

  @override
  void paint(Canvas canvas, Size size) => qr.paint(canvas, Offset.zero, size.shortestSide);

  @override
  bool shouldRepaint(_QrPainter old) => old.qr != qr;
}

/// A short message (sharing or printing failed); with [savePdf] it offers «حفظ كملف PDF» as well.
Future<void> showQrMessage(BuildContext context, String key, {VoidCallback? savePdf}) => showDialog<void>(
  context: context,
  builder: (context) => AlertDialog(
    backgroundColor: Brand.char,
    content: Text(tr(context, key), style: const TextStyle(fontSize: 16)),
    actions: [
      TextButton(onPressed: () => Navigator.pop(context), child: Text(tr(context, 'close'))),
      if (savePdf != null)
        FilledButton(
          onPressed: () {
            Navigator.pop(context);
            savePdf();
          },
          child: Text(tr(context, 'qr_save_pdf')),
        ),
    ],
  ),
);

/// «طباعة»: choose a size, see a preview, then the phone's own print window (where it can be saved as PDF too).
class WebsiteQrPrintScreen extends StatefulWidget {
  const WebsiteQrPrintScreen({super.key});

  @override
  State<WebsiteQrPrintScreen> createState() => _WebsiteQrPrintScreenState();
}

class _WebsiteQrPrintScreenState extends State<WebsiteQrPrintScreen> {
  QrPrintSize _size = QrPrintSize.poster;
  late final Future<QrArtAssets> _assets = QrArtAssets.load();
  final _pdfs = <QrPrintSize, Future<Uint8List>>{};
  final _previews = <QrPrintSize, Future<List<Uint8List>>>{};
  bool _busy = false;

  Future<Uint8List> _pdf(QrPrintSize size) => _pdfs[size] ??= _assets.then((assets) => websiteQrPdf(size, assets));

  Future<List<Uint8List>> _preview(QrPrintSize size) => _previews[size] ??= _pdf(size).then(
    (bytes) => Printing.raster(bytes, dpi: 110).asyncMap((page) => page.toPng()).toList(),
  );

  Future<void> _print() async {
    final size = _size;
    setState(() => _busy = true);
    try {
      final bytes = await _pdf(size);
      final info = await Printing.info();
      if (!info.canPrint) throw StateError('no print service');
      await Printing.layoutPdf(onLayout: (_) async => bytes, name: size.fileName, format: size.pageFormat, dynamicLayout: false);
    } catch (_) {
      if (mounted) await showQrMessage(context, 'qr_print_failed', savePdf: _savePdf);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  /// The PDF through the phone's share window: "Save to Files", Drive, WhatsApp or email.
  Future<void> _savePdf() async {
    final size = _size;
    try {
      final bytes = await _pdf(size);
      await SharePlus.instance.share(
        ShareParams(
          files: [XFile.fromData(bytes, mimeType: 'application/pdf', name: size.fileName)],
          fileNameOverrides: [size.fileName],
          subject: 'The Line — ${AppConfig.websiteUrl}',
        ),
      );
    } catch (_) {
      if (mounted) await showQrMessage(context, 'qr_print_failed');
    }
  }

  @override
  Widget build(BuildContext context) {
    final format = _size.pageFormat;

    return Scaffold(
      appBar: AppBar(title: Text(tr(context, 'qr_print_title'))),
      body: SafeArea(
        child: ListView(
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 16),
          children: [
            FieldLabel(tr(context, 'qr_choose_size')),
            ChoiceChips<QrPrintSize>(
              choices: [for (final size in QrPrintSize.values) (size, tr(context, size.label))],
              value: _size,
              onChanged: (size) => setState(() => _size = size),
            ),
            const SizedBox(height: 16),
            FieldLabel(tr(context, 'qr_preview')),
            Center(
              child: ConstrainedBox(
                constraints: const BoxConstraints(maxWidth: 420),
                child: AspectRatio(
                  aspectRatio: format.width / format.height,
                  child: DecoratedBox(
                    decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(6)),
                    child: FutureBuilder<List<Uint8List>>(
                      key: ValueKey(_size),
                      future: _preview(_size),
                      builder: (context, snapshot) {
                        if (snapshot.hasError) {
                          return Center(
                            child: Padding(
                              padding: const EdgeInsets.all(16),
                              child: Text(tr(context, 'qr_preview_failed'), textAlign: TextAlign.center, style: const TextStyle(color: Colors.black87)),
                            ),
                          );
                        }
                        if (!snapshot.hasData || snapshot.data!.isEmpty) {
                          return const Center(child: CircularProgressIndicator(color: Brand.orange));
                        }

                        return Image.memory(snapshot.data!.first, key: const Key('qr_preview'), fit: BoxFit.contain, gaplessPlayback: true);
                      },
                    ),
                  ),
                ),
              ),
            ),
            const SizedBox(height: 18),
            FilledButton.icon(
              key: const Key('qr_print_now'),
              onPressed: _busy ? null : _print,
              style: FilledButton.styleFrom(minimumSize: const Size.fromHeight(58)),
              icon: _busy ? const SizedBox.square(dimension: 20, child: CircularProgressIndicator(strokeWidth: 2.4)) : const Icon(Icons.print),
              label: Text(tr(context, 'qr_print_now'), style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800)),
            ),
            const SizedBox(height: 10),
            OutlinedButton.icon(
              key: const Key('qr_save_pdf'),
              onPressed: _savePdf,
              style: OutlinedButton.styleFrom(minimumSize: const Size.fromHeight(54)),
              icon: const Icon(Icons.picture_as_pdf_outlined),
              label: Text(tr(context, 'qr_save_pdf'), style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w700)),
            ),
            const SizedBox(height: 12),
            Text(tr(context, 'wqr_print_hint'), style: const TextStyle(color: Brand.ash, fontSize: 14, height: 1.5)),
            const PoweredBy(),
          ],
        ),
      ),
    );
  }
}
