import 'dart:collection';
import 'dart:convert';

import 'package:flutter/foundation.dart';
import 'package:flutter/services.dart';
import 'package:flutter_inappwebview/flutter_inappwebview.dart';
import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../api/api_client.dart';
import '../config.dart';
import '../l10n.dart';
import '../state/app_state.dart';
import '../theme.dart';
import '../widgets/common.dart';

/// "لوحة الإدارة" (owner only): the site's own web admin (/admin) in a full-screen WebView.
///
/// It signs in with a single-use link (POST /api/v1/admin/login-link), posted in the request body so the secret is
/// never in a URL. Only the site's own host opens here; other links open in the phone's browser. Uploads use the
/// WebView's chooser (camera or gallery), downloads are saved in Downloads, and print opens Android's print dialog.
/// The panel opens only our own site (same scheme, host and port as the API); every other link goes to the phone's browser.
bool isAdminPanelUrl(Uri? uri, Uri site) =>
    uri != null && uri.scheme == site.scheme && uri.host == site.host && uri.port == site.port;

class AdminPanelScreen extends StatefulWidget {
  const AdminPanelScreen({super.key});

  /// Cleared when the team signs out of the app.
  static Future<void> clearWebSession() async {
    await CookieManager.instance().deleteAllCookies();
    await WebStorageManager.instance().deleteAllData();
  }

  @override
  State<AdminPanelScreen> createState() => _AdminPanelScreenState();
}

enum _Phase { signingIn, ready, offline, expired }

class _AdminPanelScreenState extends State<AdminPanelScreen> {
  static const _downloads = MethodChannel('theline/downloads');

  /// Runs in every admin page before its own scripts: print goes to Android's print dialog, and files the page
  /// builds itself (Livewire's CSV export) are handed to the app, because Android's WebView cannot save them.
  static const _pageScript = r'''
(function () {
  if (window.__thelineApp) return;
  window.__thelineApp = true;
  var call = function () {
    var args = arguments;
    if (window.flutter_inappwebview && window.flutter_inappwebview.callHandler) {
      window.flutter_inappwebview.callHandler.apply(window.flutter_inappwebview, args);
    } else {
      window.addEventListener('flutterInAppWebViewPlatformReady', function () {
        window.flutter_inappwebview.callHandler.apply(window.flutter_inappwebview, args);
      }, { once: true });
    }
  };
  window.print = function () { call('print'); };
  var blobs = {};
  var createObjectURL = URL.createObjectURL;
  URL.createObjectURL = function (object) {
    var url = createObjectURL.call(URL, object);
    if (object instanceof Blob) blobs[url] = object;
    return url;
  };
  var send = function (blob, name) {
    var reader = new FileReader();
    reader.onload = function () { call('download', name || 'download', blob.type || 'application/octet-stream', reader.result); };
    reader.readAsDataURL(blob);
  };
  var click = HTMLAnchorElement.prototype.click;
  HTMLAnchorElement.prototype.click = function () {
    if (this.href && this.href.indexOf('blob:') === 0 && blobs[this.href]) {
      send(blobs[this.href], this.getAttribute('download'));
      return;
    }
    return click.call(this);
  };
  window.__thelineFetch = function (url, name) {
    fetch(url, { credentials: 'same-origin' }).then(function (r) { return r.blob(); }).then(function (b) { send(b, name); });
  };
})();
''';

  InAppWebViewController? _web;
  _Phase _phase = _Phase.signingIn;
  double _progress = 0;
  bool _loadedOnce = false;

  Uri get _site => Uri.parse(AppConfig.apiBase);

  /// Our own site: same scheme, host and port as the API the app talks to.
  bool _isOurs(Uri? uri) => isAdminPanelUrl(uri, _site);

  @override
  void initState() {
    super.initState();
    // Test builds only: lets Chrome's remote debugger inspect the pages; release builds keep it off.
    if (kDebugMode) InAppWebViewController.setWebContentsDebuggingEnabled(true);
    // The texts and the API come from AppScope, which is ready after the first frame.
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) _signIn();
    });
  }

  Future<void> _signIn() async {
    setState(() {
      _phase = _Phase.signingIn;
      _loadedOnce = false;
    });
    final api = AppScope.read(context).api;
    final failed = tr(context, 'admin_panel_failed');
    try {
      final link = await api.adminLoginLink();
      final target = Uri.tryParse(link.url);
      if (!_isOurs(target) || link.token.length != 64) throw ApiException(500, failed);
      final body = Uint8List.fromList(utf8.encode('token=${Uri.encodeQueryComponent(link.token)}'));
      _pending = (WebUri(link.url), body);
      if (_web != null) await _postPending();
      if (mounted) setState(() => _phase = _Phase.ready);
    } on ApiException catch (e) {
      if (!mounted) return;
      if (e.offline) {
        setState(() => _phase = _Phase.offline);
      } else {
        toast(context, e.message);
        Navigator.pop(context);
      }
    }
  }

  (WebUri, Uint8List)? _pending;

  Future<void> _postPending() async {
    final pending = _pending;
    if (pending == null || _web == null) return;
    _pending = null;
    await _web!.postUrl(url: pending.$1, postData: pending.$2);
  }

  Future<void> _retry() async {
    if (_phase == _Phase.offline && _loadedOnce) {
      setState(() => _phase = _Phase.ready);
      await _web?.reload();
      return;
    }
    await _signIn();
  }

  Future<void> _openOutside(Uri uri) async {
    if (!await launchUrl(uri, mode: LaunchMode.externalApplication) && mounted) {
      toast(context, tr(context, 'admin_panel_link_failed'));
    }
  }

  Future<void> _saveDownload(List<dynamic> args) async {
    if (args.length < 3) return;
    final name = '${args[0]}';
    final mime = '${args[1]}';
    final dataUrl = '${args[2]}';
    final comma = dataUrl.indexOf(',');
    if (comma < 0) return;
    try {
      final bytes = base64Decode(dataUrl.substring(comma + 1));
      await _downloads.invokeMethod<String>('save', {'name': name, 'mime': mime, 'bytes': bytes});
      if (mounted) toast(context, tr(context, 'admin_panel_saved').replaceAll('{name}', name));
    } catch (_) {
      if (mounted) toast(context, tr(context, 'admin_panel_save_failed'));
    }
  }

  Future<void> _back() async {
    final web = _web;
    if (_phase == _Phase.ready && web != null && await web.canGoBack()) {
      await web.goBack();
      return;
    }
    if (mounted) Navigator.pop(context);
  }

  @override
  Widget build(BuildContext context) {
    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (didPop, _) {
        if (!didPop) _back();
      },
      child: Scaffold(
        appBar: AppBar(
          title: Text(tr(context, 'admin_panel')),
          leading: IconButton(icon: const Icon(Icons.close), tooltip: tr(context, 'close'), onPressed: () => Navigator.pop(context)),
          actions: [
            if (_phase == _Phase.ready)
              IconButton(icon: const Icon(Icons.refresh), tooltip: tr(context, 'retry'), onPressed: () => _web?.reload()),
          ],
          bottom: _phase == _Phase.ready && _progress < 1
              ? PreferredSize(
                  preferredSize: const Size.fromHeight(3),
                  child: LinearProgressIndicator(value: _progress == 0 ? null : _progress, minHeight: 3),
                )
              : null,
        ),
        body: Stack(
          children: [
            Offstage(
              offstage: _phase == _Phase.offline || _phase == _Phase.expired,
              child: _webView(),
            ),
            if (_phase == _Phase.signingIn || (_phase == _Phase.ready && !_loadedOnce))
              Container(
                color: Brand.night,
                alignment: Alignment.center,
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    const CircularProgressIndicator(),
                    const SizedBox(height: 16),
                    Text(tr(context, 'admin_panel_loading'), style: const TextStyle(color: Brand.ash)),
                  ],
                ),
              ),
            if (_phase == _Phase.offline)
              _Message(icon: Icons.wifi_off, title: tr(context, 'admin_panel_offline'), body: tr(context, 'admin_panel_offline_hint'), onRetry: _retry),
            if (_phase == _Phase.expired)
              _Message(icon: Icons.lock_clock, title: tr(context, 'admin_panel_expired'), body: tr(context, 'admin_panel_expired_hint'), onRetry: _signIn),
          ],
        ),
      ),
    );
  }

  Widget _webView() {
    return InAppWebView(
      initialSettings: InAppWebViewSettings(
        javaScriptEnabled: true,
        useShouldOverrideUrlLoading: true,
        useOnDownloadStart: true,
        supportMultipleWindows: true,
        javaScriptCanOpenWindowsAutomatically: true,
        allowFileAccess: false,
        allowContentAccess: true,
        builtInZoomControls: true,
        displayZoomControls: false,
        transparentBackground: true,
        mediaPlaybackRequiresUserGesture: true,
        thirdPartyCookiesEnabled: false,
      ),
      initialUserScripts: UnmodifiableListView([
        UserScript(source: _pageScript, injectionTime: UserScriptInjectionTime.AT_DOCUMENT_START),
      ]),
      onWebViewCreated: (controller) {
        _web = controller;
        controller.addJavaScriptHandler(handlerName: 'print', callback: (_) => controller.printCurrentPage());
        controller.addJavaScriptHandler(handlerName: 'download', callback: _saveDownload);
        _postPending();
      },
      shouldOverrideUrlLoading: (controller, action) async {
        final uri = action.request.url;
        if (uri == null || _isOurs(uri) || uri.scheme == 'about' || uri.scheme == 'blob' || uri.scheme == 'data') {
          return NavigationActionPolicy.ALLOW;
        }
        await _openOutside(uri);
        return NavigationActionPolicy.CANCEL;
      },
      // target=_blank (order print, CliQ receipts): our pages open here, anything else in the phone's browser.
      onCreateWindow: (controller, action) async {
        final uri = action.request.url;
        if (_isOurs(uri)) {
          await controller.loadUrl(urlRequest: URLRequest(url: uri));
        } else if (uri != null) {
          await _openOutside(uri);
        }
        return false;
      },
      onDownloadStarting: (controller, request) async {
        final uri = request.url;
        if (_isOurs(uri)) {
          final name = request.suggestedFilename ?? uri.pathSegments.lastWhere((s) => s.isNotEmpty, orElse: () => 'download');
          await controller.evaluateJavascript(source: 'window.__thelineFetch(${jsonEncode(uri.toString())}, ${jsonEncode(name)})');
        } else {
          await _openOutside(uri);
        }

        return DownloadStartResponse(handled: true, action: DownloadStartResponseAction.CANCEL);
      },
      onProgressChanged: (_, progress) {
        if (mounted) setState(() => _progress = progress / 100);
      },
      onLoadStop: (controller, url) {
        if (!mounted || _phase == _Phase.signingIn || url == null || url.scheme == 'about') return;
        // A used or old link, or a web session that ended, lands on the admin sign-in page.
        if (_isOurs(url) && url.path == '/admin/login') {
          setState(() => _phase = _Phase.expired);
          return;
        }
        setState(() => _loadedOnce = true);
      },
      onReceivedError: (controller, request, error) {
        if (!mounted || request.isForMainFrame == false) return;
        if (error.type == WebResourceErrorType.CANCELLED) return;
        setState(() => _phase = _Phase.offline);
      },
    );
  }
}

class _Message extends StatelessWidget {
  const _Message({required this.icon, required this.title, required this.body, required this.onRetry});

  final IconData icon;
  final String title;
  final String body;
  final VoidCallback onRetry;

  @override
  Widget build(BuildContext context) {
    return Container(
      color: Brand.night,
      alignment: Alignment.center,
      padding: const EdgeInsets.all(32),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, size: 56, color: Brand.ash),
          const SizedBox(height: 16),
          Text(title, textAlign: TextAlign.center, style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w800)),
          const SizedBox(height: 8),
          Text(body, textAlign: TextAlign.center, style: const TextStyle(color: Brand.ash)),
          const SizedBox(height: 24),
          FilledButton.icon(
            onPressed: onRetry,
            icon: const Icon(Icons.refresh),
            label: Text(tr(context, 'retry')),
            style: FilledButton.styleFrom(minimumSize: const Size(160, 52)),
          ),
        ],
      ),
    );
  }
}
