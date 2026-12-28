import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../config.dart';
import '../theme.dart';

/// Baianati's credit line (protocol Step 10b): "Powered by" and Baianati's logo on one row, the last thing on every
/// screen. The same for every shop; the approved look is in docs/DESIGN.md "Baianati's credit line".
/// It goes at the end of a screen's scrolling list, never in dialogs, bottom sheets, menus or loading states.
class PoweredBy extends StatelessWidget {
  const PoweredBy({super.key});

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(top: 20, bottom: 2),
      child: Center(
        child: Semantics(
          link: true,
          label: 'Powered by ${AppConfig.creditLabel}',
          child: InkWell(
            key: const Key('powered-by'),
            borderRadius: BorderRadius.circular(12),
            onTap: () => launchUrl(Uri.parse(AppConfig.creditUrl), mode: LaunchMode.externalApplication),
            child: SizedBox(
              height: 48,
              child: Padding(
                padding: const EdgeInsets.symmetric(horizontal: 8),
                child: Row(
                  mainAxisSize: MainAxisSize.min,
                  textDirection: TextDirection.ltr,
                  children: [
                    const Text('Powered by', style: TextStyle(color: Brand.cream, fontSize: 12)),
                    const SizedBox(width: 8),
                    Image.asset('assets/images/baianati-white.png', width: 100, height: 38, fit: BoxFit.contain),
                  ],
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}
