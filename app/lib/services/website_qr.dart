import 'dart:ui' as ui;

import 'package:flutter/services.dart';
import 'package:pdf/pdf.dart';
import 'package:pdf/widgets.dart' as pw;
import 'package:qr/qr.dart';

import '../config.dart';

/// The website QR code that customers scan to order from the site (not from the app). Everything is made on the
/// phone: no network and no outside QR service. Black on white, a white border of [quietZone] modules, the highest
/// error-correction level (H), and nothing laid inside the code.
class WebsiteQr {
  WebsiteQr._(this.moduleCount, this._dark);

  /// The code for the shop's website (AppConfig.websiteUrl), made once.
  static final WebsiteQr site = WebsiteQr.of(AppConfig.websiteUrl);

  factory WebsiteQr.of(String data) {
    final image = QrImage(QrCode.fromData(data: data, errorCorrectLevel: QrErrorCorrectLevel.H));
    final count = image.moduleCount;
    final dark = List<bool>.generate(count * count, (i) => image.isDark(i ~/ count, i % count));

    return WebsiteQr._(count, dark);
  }

  /// The white border every scanner expects around the code, in modules.
  static const quietZone = 4;

  final int moduleCount;
  final List<bool> _dark;

  /// Modules across, the white border included.
  int get sizeWithBorder => moduleCount + 2 * quietZone;

  bool isDark(int row, int col) => _dark[row * moduleCount + col];

  /// The dark modules of each row joined into runs: (row, first column, length). Fewer, wider rectangles leave no
  /// hairline seams between neighbours when a viewer smooths the edges.
  Iterable<(int, int, int)> runs() sync* {
    for (var row = 0; row < moduleCount; row++) {
      var col = 0;
      while (col < moduleCount) {
        if (!isDark(row, col)) {
          col++;
          continue;
        }
        final start = col;
        while (col < moduleCount && isDark(row, col)) {
          col++;
        }
        yield (row, start, col - start);
      }
    }
  }

  /// Paints the code with its white border into a square of [side] at [origin].
  void paint(ui.Canvas canvas, ui.Offset origin, double side) {
    final module = side / sizeWithBorder;
    canvas.drawRect(origin & ui.Size.square(side), ui.Paint()..color = const ui.Color(0xFFFFFFFF));
    final black = ui.Paint()
      ..color = const ui.Color(0xFF000000)
      ..isAntiAlias = false;
    for (final (row, col, length) in runs()) {
      canvas.drawRect(
        ui.Rect.fromLTWH(origin.dx + (col + quietZone) * module, origin.dy + (row + quietZone) * module, length * module, module),
        black,
      );
    }
  }
}

/// The texts of the printed and shared design (always both languages, whatever the app's language).
class QrTexts {
  static const callAr = 'امسح الرمز واطلب من موقعنا';
  static const callEn = 'Scan to order from our website';

  /// The address under the code, without "https://" (the code itself holds the full address).
  static String get address => Uri.parse(AppConfig.websiteUrl).host;
}

/// The print sizes offered before the print window.
enum QrPrintSize {
  /// One A4 poster.
  poster('print_poster', 1),

  /// One A5 card for the counter.
  counter('print_counter', 1),

  /// Table stickers, 8 × 8 cm, 6 on an A4 page (2 × 3).
  stickers('print_stickers', 6),

  /// Small cards, 9 × 6.5 cm, 8 on an A4 page (2 × 4).
  cards('print_cards', 8);

  const QrPrintSize(this.label, this.perPage);

  final String label;
  final int perPage;

  PdfPageFormat get pageFormat => this == counter ? PdfPageFormat.a5 : PdfPageFormat.a4;

  String get fileName => 'theline-website-qr-$name.pdf';
}

/// What the share picture and the PDFs need from the app's assets: the logo in black (the app's own logo is white
/// for its dark screens) and the Arabic font, embedded in every PDF so letters join correctly on any printer.
class QrArtAssets {
  QrArtAssets({required this.logo, required this.logoPng, required this.regular, required this.bold});

  /// The logo, black, trimmed to its drawing.
  final ui.Image logo;
  final Uint8List logoPng;
  final ByteData regular;
  final ByteData bold;

  static const fontFamily = 'IBMPlexSansArabic';

  static Future<QrArtAssets> load([AssetBundle? bundle]) async {
    final assets = bundle ?? rootBundle;
    final logo = await blackLogo(await assets.load('assets/images/logo.png'));
    final png = await logo.toByteData(format: ui.ImageByteFormat.png);

    return QrArtAssets(
      logo: logo,
      logoPng: png!.buffer.asUint8List(),
      regular: await assets.load('assets/fonts/IBMPlexSansArabic-Regular.ttf'),
      bold: await assets.load('assets/fonts/IBMPlexSansArabic-Bold.ttf'),
    );
  }

  /// The white logo turned black on a clear background and trimmed to the pixels it draws.
  static Future<ui.Image> blackLogo(ByteData data) async {
    final codec = await ui.instantiateImageCodec(data.buffer.asUint8List());
    final source = (await codec.getNextFrame()).image;
    final rgba = (await source.toByteData(format: ui.ImageByteFormat.rawRgba))!;
    var (left, top, right, bottom) = (source.width, source.height, -1, -1);
    for (var y = 0; y < source.height; y++) {
      for (var x = 0; x < source.width; x++) {
        if (rgba.getUint8((y * source.width + x) * 4 + 3) > 8) {
          if (x < left) left = x;
          if (x > right) right = x;
          if (y < top) top = y;
          if (y > bottom) bottom = y;
        }
      }
    }
    final crop = right < 0
        ? ui.Rect.fromLTWH(0, 0, source.width.toDouble(), source.height.toDouble())
        : ui.Rect.fromLTRB(left.toDouble(), top.toDouble(), right + 1.0, bottom + 1.0);
    final recorder = ui.PictureRecorder();
    ui.Canvas(recorder).drawImageRect(
      source,
      crop,
      ui.Offset.zero & crop.size,
      ui.Paint()..colorFilter = const ui.ColorFilter.mode(ui.Color(0xFF000000), ui.BlendMode.srcIn),
    );

    return recorder.endRecording().toImage(crop.width.round(), crop.height.round());
  }
}

/// The picture for "Share": 2400 px wide, white, the logo, both calls to scan, the code and the address.
Future<Uint8List> websiteQrPng(QrArtAssets assets, {WebsiteQr? qr}) async {
  const width = 2400.0;
  const height = 3200.0;
  const qrSide = 2000.0;
  final code = qr ?? WebsiteQr.site;
  final recorder = ui.PictureRecorder();
  final canvas = ui.Canvas(recorder);
  canvas.drawRect(const ui.Rect.fromLTWH(0, 0, width, height), ui.Paint()..color = const ui.Color(0xFFFFFFFF));

  // Logo, at most 380 px tall and 1400 px wide, never stretched.
  final logo = assets.logo;
  final scale = [380 / logo.height, 1400 / logo.width].reduce((a, b) => a < b ? a : b);
  final logoSize = ui.Size(logo.width * scale, logo.height * scale);
  canvas.drawImageRect(
    logo,
    ui.Offset.zero & ui.Size(logo.width.toDouble(), logo.height.toDouble()),
    ui.Offset((width - logoSize.width) / 2, 140) & logoSize,
    ui.Paint()..filterQuality = ui.FilterQuality.high,
  );

  var y = 140 + logoSize.height + 70;
  y += _line(canvas, QrTexts.callAr, y, width, 112, bold: true, rtl: true) + 10;
  y += _line(canvas, QrTexts.callEn, y, width, 76, bold: false, rtl: false) + 40;
  code.paint(canvas, ui.Offset((width - qrSide) / 2, y), qrSide);
  y += qrSide + 30;
  _line(canvas, QrTexts.address, y, width, 110, bold: true, rtl: false);

  final image = await recorder.endRecording().toImage(width.toInt(), height.toInt());
  final png = await image.toByteData(format: ui.ImageByteFormat.png);

  return png!.buffer.asUint8List();
}

double _line(ui.Canvas canvas, String text, double y, double width, double size, {required bool bold, required bool rtl}) {
  final builder =
      ui.ParagraphBuilder(
          ui.ParagraphStyle(
            textAlign: ui.TextAlign.center,
            textDirection: rtl ? ui.TextDirection.rtl : ui.TextDirection.ltr,
            fontFamily: QrArtAssets.fontFamily,
            fontSize: size,
            fontWeight: bold ? ui.FontWeight.w700 : ui.FontWeight.w400,
            maxLines: 1,
          ),
        )
        ..pushStyle(ui.TextStyle(color: const ui.Color(0xFF000000)))
        ..addText(text);
  final paragraph = builder.build()..layout(ui.ParagraphConstraints(width: width - 160));
  canvas.drawParagraph(paragraph, ui.Offset(80, y));

  return paragraph.height;
}

/// The PDF for one print size: white pages (saves ink), the Arabic font embedded, light cut lines around stickers
/// and cards. Every block is scaled down to fit its box if it must, never stretched or cut.
Future<Uint8List> websiteQrPdf(QrPrintSize size, QrArtAssets assets, {WebsiteQr? qr}) async {
  final code = qr ?? WebsiteQr.site;
  final regular = pw.Font.ttf(assets.regular);
  final bold = pw.Font.ttf(assets.bold);
  final logo = pw.MemoryImage(assets.logoPng);
  final doc = pw.Document(title: 'The Line — website QR code', author: 'The Line Coffee House', creator: 'Baianati');
  final theme = pw.ThemeData.withFont(base: regular, bold: bold);
  const cm = PdfPageFormat.cm;

  pw.Widget block({required double logoHeight, required double ar, required double en, required double qrSide, required double address, required double gap}) =>
      pw.Column(
        mainAxisSize: pw.MainAxisSize.min,
        children: [
          pw.Image(logo, height: logoHeight, fit: pw.BoxFit.contain),
          pw.SizedBox(height: gap),
          pw.Text(QrTexts.callAr, textDirection: pw.TextDirection.rtl, textAlign: pw.TextAlign.center, style: pw.TextStyle(font: bold, fontSize: ar)),
          pw.Text(QrTexts.callEn, textDirection: pw.TextDirection.ltr, textAlign: pw.TextAlign.center, style: pw.TextStyle(font: regular, fontSize: en)),
          pw.SizedBox(height: gap * .6),
          _pdfCode(code, qrSide),
          pw.SizedBox(height: gap * .4),
          pw.Text(QrTexts.address, textDirection: pw.TextDirection.ltr, style: pw.TextStyle(font: bold, fontSize: address)),
        ],
      );

  pw.Widget fit(double width, double height, pw.Widget child, {bool cutLine = false}) => pw.Container(
    width: width,
    height: height,
    padding: const pw.EdgeInsets.all(.35 * cm),
    decoration: cutLine ? pw.BoxDecoration(border: pw.Border.all(color: PdfColors.grey400, width: .4)) : null,
    alignment: pw.Alignment.center,
    child: pw.FittedBox(fit: pw.BoxFit.scaleDown, child: child),
  );

  pw.Widget grid(int columns, int rows, double width, double height, pw.Widget Function() cell) => pw.Center(
    child: pw.Column(
      mainAxisSize: pw.MainAxisSize.min,
      children: [
        for (var r = 0; r < rows; r++)
          pw.Row(mainAxisSize: pw.MainAxisSize.min, children: [for (var c = 0; c < columns; c++) fit(width, height, cell(), cutLine: true)]),
      ],
    ),
  );

  final format = size.pageFormat;
  final pw.Widget body = switch (size) {
    QrPrintSize.poster => fit(
      format.width - 2 * cm,
      format.height - 2 * cm,
      block(logoHeight: 3.4 * cm, ar: 34, en: 21, qrSide: 14.5 * cm, address: 26, gap: .9 * cm),
    ),
    QrPrintSize.counter => fit(
      format.width - 1.4 * cm,
      format.height - 1.4 * cm,
      block(logoHeight: 2.4 * cm, ar: 24, en: 15, qrSide: 10.2 * cm, address: 18, gap: .6 * cm),
    ),
    QrPrintSize.stickers => grid(
      2,
      3,
      8 * cm,
      8 * cm,
      () => block(logoHeight: .9 * cm, ar: 11, en: 7.5, qrSide: 4.6 * cm, address: 8.5, gap: .22 * cm),
    ),
    QrPrintSize.cards => grid(2, 4, 9 * cm, 6.5 * cm, () => _card(code, logo, regular, bold)),
  };

  doc.addPage(pw.Page(pageFormat: format, margin: pw.EdgeInsets.zero, theme: theme, build: (_) => pw.Center(child: body)));

  return doc.save();
}

/// A small card: the code on one side, the logo and texts on the other (Arabic first, on the right).
pw.Widget _card(WebsiteQr code, pw.ImageProvider logo, pw.Font regular, pw.Font bold) => pw.Directionality(
  textDirection: pw.TextDirection.rtl,
  child: pw.Row(
  mainAxisSize: pw.MainAxisSize.min,
  children: [
    pw.Column(
      mainAxisSize: pw.MainAxisSize.min,
      children: [
        pw.Image(logo, height: 1.1 * PdfPageFormat.cm, fit: pw.BoxFit.contain),
        pw.SizedBox(height: .3 * PdfPageFormat.cm),
        pw.Text(QrTexts.callAr, textDirection: pw.TextDirection.rtl, textAlign: pw.TextAlign.center, style: pw.TextStyle(font: bold, fontSize: 9.5)),
        pw.Text(QrTexts.callEn, textDirection: pw.TextDirection.ltr, textAlign: pw.TextAlign.center, style: pw.TextStyle(font: regular, fontSize: 6.5)),
        pw.SizedBox(height: .3 * PdfPageFormat.cm),
        pw.Text(QrTexts.address, textDirection: pw.TextDirection.ltr, style: pw.TextStyle(font: bold, fontSize: 8)),
      ],
    ),
    pw.SizedBox(width: .3 * PdfPageFormat.cm),
    _pdfCode(code, 5.2 * PdfPageFormat.cm),
  ],
  ),
);

/// The code as vector squares in the PDF, its white border included in [side]: sharp at any print size.
pw.Widget _pdfCode(WebsiteQr code, double side) => pw.Container(
  width: side,
  height: side,
  color: PdfColors.white,
  child: pw.CustomPaint(
    size: PdfPoint(side, side),
    painter: (canvas, box) {
      final module = box.x / code.sizeWithBorder;
      canvas.setFillColor(PdfColors.black);
      for (final (row, col, length) in code.runs()) {
        // PDF space grows upwards: row 0 is at the top of the box.
        canvas.drawRect((col + WebsiteQr.quietZone) * module, box.y - (row + WebsiteQr.quietZone + 1) * module, length * module, module);
      }
      canvas.fillPath();
    },
  ),
);
