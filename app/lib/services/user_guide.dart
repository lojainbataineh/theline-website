import 'dart:io';

import 'package:flutter/services.dart';
import 'package:material_ui/material_ui.dart';
import 'package:open_filex/open_filex.dart';
import 'package:path_provider/path_provider.dart';

import '../l10n.dart';
import '../state/app_state.dart';
import '../widgets/common.dart';

/// The team's guides, in the APK.
enum TeamGuide { owner, staff }

/// The guide's PDF inside the APK (assets/guide/, copied there by docs/tools/make-user-guides.py).
String guideAsset(TeamGuide guide, String lang) => 'assets/guide/theline-${guide.name}-guide-${lang == 'en' ? 'en' : 'ar'}.pdf';

/// «دليل الاستخدام»: opens the reader's user guide, a PDF inside the APK, in the phone's own PDF reader.
///
/// The owner gets the owner's guide, staff the staff's, in the app's language. No network and no site: the PDF is
/// copied from the APK to the app's cache and handed to the reader (open_filex shares it through its own
/// FileProvider). A phone with no PDF reader gets a short message.
Future<void> openUserGuide(BuildContext context) async {
  final state = AppScope.read(context);
  final guide = (state.user?.isOwner ?? false) ? TeamGuide.owner : TeamGuide.staff;
  final asset = guideAsset(guide, state.locale);
  try {
    final bytes = (await rootBundle.load(asset)).buffer.asUint8List();
    final folder = Directory('${(await getTemporaryDirectory()).path}/guide');
    await folder.create(recursive: true);
    final file = File('${folder.path}/${asset.split('/').last}');
    await file.writeAsBytes(bytes, flush: true);
    final result = await OpenFilex.open(file.path, type: 'application/pdf');
    if (result.type == ResultType.done || !context.mounted) return;
    toast(context, tr(context, result.type == ResultType.noAppToOpen ? 'guide_no_reader' : 'guide_failed'));
  } catch (_) {
    if (context.mounted) toast(context, tr(context, 'guide_failed'));
  }
}
