import 'package:flutter_inappwebview/flutter_inappwebview.dart';
import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../api/api_client.dart';
import '../config.dart';
import '../l10n.dart';
import '../state/app_state.dart';
import '../theme.dart';
import '../widgets/common.dart';
import '../widgets/list_states.dart';

/// «دليل الاستخدام»: the team's user guide, the site's own page (/guide) in a WebView.
///
/// The app asks the API for a signed link (two hours) to the reader's guide: the owner's guide for the owner (who can
/// switch to the staff's), the staff's for staff, in the app's language. The page needs no web session, so nothing
/// is typed and the app's own sign-in is never touched. The guide comes from the site, so it is always the site's
/// latest. Links to other sites (Baianati's credit line) open in the phone's browser. The page itself ends with
/// Baianati's credit line.
class GuideScreen extends StatefulWidget {
  const GuideScreen({super.key});

  @override
  State<GuideScreen> createState() => _GuideScreenState();
}

/// The guide opens only our own site; every other link goes to the phone's browser.
bool isGuideUrl(Uri? uri, Uri site) => uri != null && uri.scheme == site.scheme && uri.host == site.host && uri.port == site.port;

class _GuideScreenState extends State<GuideScreen> {
  String? _url;
  String? _error;
  bool _loading = true;
  final Uri _site = Uri.parse(AppConfig.apiBase);

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => _fetch());
  }

  Future<void> _fetch() async {
    setState(() {
      _error = null;
      _loading = true;
      _url = null;
    });
    final state = AppScope.read(context);
    try {
      final url = await state.api.guideLink(state.locale);
      if (mounted) setState(() => _url = url);
    } on ApiException catch (e) {
      if (mounted) {
        setState(() {
          _error = e.message;
          _loading = false;
        });
      }
    }
  }

  Future<void> _openOutside(Uri uri) async {
    if (!await launchUrl(uri, mode: LaunchMode.externalApplication) && mounted) {
      toast(context, tr(context, 'admin_panel_link_failed'));
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: Text(tr(context, 'user_guide'))),
    body: Stack(
      children: [
        if (_url != null && _error == null)
          InAppWebView(
            initialUrlRequest: URLRequest(url: WebUri(_url!)),
            initialSettings: InAppWebViewSettings(
              javaScriptEnabled: false,
              useShouldOverrideUrlLoading: true,
              allowFileAccess: false,
              transparentBackground: true,
              builtInZoomControls: true,
              displayZoomControls: false,
              thirdPartyCookiesEnabled: false,
            ),
            shouldOverrideUrlLoading: (controller, action) async {
              final uri = action.request.url;
              if (uri == null || isGuideUrl(uri, _site)) return NavigationActionPolicy.ALLOW;
              await _openOutside(uri);
              return NavigationActionPolicy.CANCEL;
            },
            onLoadStop: (controller, url) {
              if (mounted) setState(() => _loading = false);
            },
            onReceivedError: (controller, request, error) {
              if (request.isForMainFrame ?? true) {
                if (mounted) {
                  setState(() {
                    _error = tr(context, 'admin_panel_offline_hint');
                    _loading = false;
                  });
                }
              }
            },
            onReceivedHttpError: (controller, request, response) {
              // An expired link (403) or a server error: ask for a fresh link with the retry button.
              if ((request.isForMainFrame ?? true) && mounted) {
                setState(() {
                  _error = tr(context, 'guide_failed');
                  _loading = false;
                });
              }
            },
          ),
        if (_error != null)
          ErrorState(message: _error!, onRetry: _fetch)
        else if (_loading)
          const ColoredBox(color: Brand.char, child: SkeletonCards()),
      ],
    ),
  );
}
