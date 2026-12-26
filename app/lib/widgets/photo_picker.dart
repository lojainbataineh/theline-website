import 'dart:typed_data';

import 'package:image_picker/image_picker.dart';
import 'package:material_ui/material_ui.dart';

import '../l10n.dart';
import '../theme.dart';

/// Asks camera or gallery, then returns the photo resized on the phone to [maxWidth] (the web admin's width),
/// so uploads stay small. Null when nothing was chosen.
Future<({Uint8List bytes, String name})?> pickPhoto(BuildContext context, {required double maxWidth}) async {
  final source = await showModalBottomSheet<ImageSource>(
    context: context,
    backgroundColor: Brand.char2,
    builder: (sheet) => SafeArea(
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          ListTile(
            leading: const Icon(Icons.photo_camera_outlined),
            title: Text(tr(sheet, 'camera')),
            onTap: () => Navigator.pop(sheet, ImageSource.camera),
          ),
          ListTile(
            leading: const Icon(Icons.photo_library_outlined),
            title: Text(tr(sheet, 'gallery')),
            onTap: () => Navigator.pop(sheet, ImageSource.gallery),
          ),
        ],
      ),
    ),
  );
  if (source == null) return null;

  final file = await ImagePicker().pickImage(source: source, maxWidth: maxWidth, imageQuality: 85);
  if (file == null) return null;

  return (bytes: await file.readAsBytes(), name: file.name);
}
