import 'dart:async';
import 'dart:collection';
import 'dart:convert';

import 'package:flutter/foundation.dart';
import 'package:flutter/services.dart';
import 'package:flutter_inappwebview/flutter_inappwebview.dart';
import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../config.dart';
import '../l10n.dart';
import '../theme.dart';
import '../widgets/common.dart';

/// "لوحة الإدارة" (owner only): the site's own web admin (/admin) in a full-screen WebView.
///
/// Every opening starts clean (cookies, storage and cache cleared) on Filament's normal login page, where the owner
/// types the email and password. Closing it (X, back, or the app closing) logs out on the server and clears
/// everything again. 15 minutes without use asks for the login again; the site checks the same (AdminAppSession).
/// The app's own sign-in (its API token) and order notifications are never touched.
///
/// Only the site's own host opens here; other links open in the phone's browser. Uploads use the WebView's chooser
/// (camera or gallery), downloads are saved in Downloads, and print opens Android's print dialog. None of these,
/// nor a short switch to another app, ends the session.

/// The panel opens only our own site (same scheme, host and port as the API); every other link goes to the phone's
/// browser.
bool isAdminPanelUrl(Uri? uri, Uri site) =>
    uri != null && uri.scheme == site.scheme && uri.host == site.host && uri.port == site.port;

/// Filament's login page.
bool isAdminLoginUrl(Uri? uri, Uri site) => isAdminPanelUrl(uri, site) && uri!.path == '/admin/login';

/// True once [idle] has passed since the last use.
bool adminPanelIdle(DateTime lastUse, DateTime now, {Duration idle = AdminPanelScreen.idle}) => now.difference(lastUse) >= idle;

class AdminPanelScreen extends StatefulWidget {
  const AdminPanelScreen({super.key, this.startPath});

  /// A web admin page to open after signing in (for example /admin/reports); the sign-in page leads there.
  final String? startPath;

  /// Added to the WebView's user agent: the site applies its in-app rules (no "remember me", no autofill, 15
  /// minutes without use) to these requests only.
  static const userAgentMark = 'TheLineDashboard';

  static const idle = Duration(minutes: 15);

  /// Everything the web admin left on the phone: cookies (the web session), web storage and the cache. Before each
  /// opening (the app may have been killed with the panel open), after closing, and when the team signs out.
  static Future<void> clearWebSession() async {
    await CookieManager.instance().deleteAllCookies();
    await WebStorageManager.instance().deleteAllData();
    await InAppWebViewController.clearAllCache();
  }

  @override
  State<AdminPanelScreen> createState() => _AdminPanelScreenState();
}

enum _Phase { preparing, ready, offline }

class _AdminPanelScreenState extends State<AdminPanelScreen> with WidgetsBindingObserver {
  static const _downloads = MethodChannel('theline/downloads');
  static const _autofill = MethodChannel('theline/autofill');

  /// Runs in every admin page before its own scripts: print goes to Android's print dialog, files the page builds
  /// itself (Livewire's CSV export) are handed to the app, because Android's WebView cannot save them, and typing
  /// counts as use.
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
  // Typing does not reach the app as touches: tell it the panel is in use (at most every 20 seconds).
  var lastUse = 0;
  var used = function () {
    var now = Date.now();
    if (now - lastUse > 20000) { lastUse = now; call('activity'); }
  };
  ['keydown', 'input', 'change'].forEach(function (type) { document.addEventListener(type, used, true); });
  // The keyboard shrinks the page: keep the field being typed in (and the button under it) in sight.
  var keepFieldInSight = function () {
    var field = document.activeElement;
    if (field && /^(INPUT|TEXTAREA|SELECT)$/.test(field.tagName)) {
      setTimeout(function () { field.scrollIntoView({ block: 'center' }); }, 60);
    }
  };
  window.addEventListener('resize', keepFieldInSight);
  document.addEventListener('focusin', keepFieldInSight);
  window.__thelineFetch = function (url, name) {
    fetch(url, { credentials: 'same-origin' }).then(function (r) { return r.blob(); }).then(function (b) { send(b, name); });
  };
})();
''';

  InAppWebViewController? _web;
  _Phase _phase = _Phase.preparing;
  double _progress = 0;
  bool _loadedOnce = false;
  bool _ended = false;
  bool _closing = false;

  /// Waiting for the WebView: the login page to load once it exists.
  bool _loadWhenReady = false;

  DateTime _lastUse = DateTime.now();
  Timer? _idleTimer;

  Uri get _site => Uri.parse(AppConfig.apiBase);

  Uri get _loginUrl => _site.replace(path: '/admin/login', query: null);

  /// Our own site: same scheme, host and port as the API the app talks to.
  bool _isOurs(Uri? uri) => isAdminPanelUrl(uri, _site);

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    // Test builds only: lets Chrome's remote debugger inspect the pages; release builds keep it off.
    if (kDebugMode) InAppWebViewController.setWebContentsDebuggingEnabled(true);
    _open();
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    _idleTimer?.cancel();
    // Left some other way (the team signed out of the app): still end the web session.
    if (!_ended) unawaited(_endSession());
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    switch (state) {
      // The app is closing: end the web session while we still can. (If Android kills it outright, the next
      // opening clears everything first, and the site ends the session after 15 minutes anyway.)
      case AppLifecycleState.detached:
        unawaited(_endSession());
      // Back from the camera, the photo picker, print or another app: the session stays unless 15 minutes passed.
      case AppLifecycleState.resumed:
        _checkIdle();
      default:
        break;
    }
  }

  /// A clean start on the login page.
  Future<void> _open() async {
    setState(() {
      _phase = _Phase.preparing;
      _loadedOnce = false;
    });
    await _setAutofill(false);
    await AdminPanelScreen.clearWebSession();
    if (!mounted) return;
    setState(() => _phase = _Phase.ready);
    _loadWhenReady = true;
    await _loadLogin();
  }

  Future<void> _loadLogin() async {
    final web = _web;
    if (web == null || !_loadWhenReady) return;
    _loadWhenReady = false;
    await web.loadUrl(urlRequest: URLRequest(url: WebUri.uri(widget.startPath == null ? _loginUrl : _site.replace(path: widget.startPath, query: null))));
  }

  Future<void> _setAutofill(bool enabled) async {
    try {
      await _autofill.invokeMethod<void>('set', {'enabled': enabled});
    } on PlatformException {
      // Older Android without autofill: nothing to switch.
    } on MissingPluginException {
      // Widget tests.
    }
  }

  /// Logs out on the server (Filament's logout, with the page's CSRF token), then clears the phone's side.
  /// Never touches the app's own token.
  Future<void> _logoutOnServer() async {
    final web = _web;
    if (web == null) return;
    try {
      if (!_isOurs(await web.getUrl())) return;
      await web
          .callAsyncJavaScript(
            functionBody: """
              var meta = document.querySelector('meta[name="csrf-token"]');
              if (!meta) return false;
              await fetch('/admin/logout', {
                method: 'POST',
                credentials: 'same-origin',
                redirect: 'manual',
                headers: { 'X-CSRF-TOKEN': meta.content, 'Accept': 'text/html' }
              });
              return true;
            """,
          )
          .timeout(const Duration(seconds: 4));
    } catch (_) {
      // Offline or the page is gone: the cleared cookies and the site's 15-minute rule still end it.
    }
  }

  Future<void> _endSession() async {
    if (_ended) return;
    _ended = true;
    _idleTimer?.cancel();
    await _logoutOnServer();
    try {
      await _web?.clearFormData();
    } catch (_) {}
    await AdminPanelScreen.clearWebSession();
    await _setAutofill(true);
  }

  Future<void> _close() async {
    if (_closing) return;
    setState(() => _closing = true);
    await _endSession();
    if (mounted) Navigator.pop(context);
  }

  /// A touch, a key or a page change: the panel is in use.
  void _used() {
    _lastUse = DateTime.now();
    _idleTimer?.cancel();
    _idleTimer = Timer(AdminPanelScreen.idle, _checkIdle);
  }

  Future<void> _checkIdle() async {
    if (_ended || _closing || !adminPanelIdle(_lastUse, DateTime.now())) return;
    final web = _web;
    if (web == null || isAdminLoginUrl(await web.getUrl(), _site)) return;
    if (!mounted) return;
    final message = tr(context, 'admin_panel_idle');
    await _logoutOnServer();
    await AdminPanelScreen.clearWebSession();
    if (!mounted) return;
    toast(context, message);
    _loadWhenReady = true;
    await _loadLogin();
    _used();
  }

  Future<void> _retry() async {
    setState(() => _phase = _Phase.ready);
    if (_loadedOnce) {
      await _web?.reload();
    } else {
      _loadWhenReady = true;
      await _loadLogin();
    }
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
    await _close();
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
          leading: IconButton(icon: const Icon(Icons.close), tooltip: tr(context, 'close'), onPressed: _close),
          actions: [
            if (_phase == _Phase.ready && !_closing)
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
              offstage: _phase == _Phase.offline,
              child: Listener(onPointerDown: (_) => _used(), child: _webView()),
            ),
            if (_closing || _phase == _Phase.preparing || (_phase == _Phase.ready && !_loadedOnce))
              Container(
                color: Brand.night,
                alignment: Alignment.center,
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    const CircularProgressIndicator(),
                    const SizedBox(height: 16),
                    Text(
                      tr(context, _closing ? 'admin_panel_closing' : 'admin_panel_loading'),
                      style: const TextStyle(color: Brand.ash),
                    ),
                  ],
                ),
              ),
            if (_phase == _Phase.offline && !_closing)
              _Message(icon: Icons.wifi_off, title: tr(context, 'admin_panel_offline'), body: tr(context, 'admin_panel_offline_hint'), onRetry: _retry),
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
        applicationNameForUserAgent: AdminPanelScreen.userAgentMark,
        // The WebView keeps no typed form data or passwords (the login fields also ask browsers not to).
        // ignore: deprecated_member_use
        saveFormData: false,
      ),
      initialUserScripts: UnmodifiableListView([
        UserScript(source: _pageScript, injectionTime: UserScriptInjectionTime.AT_DOCUMENT_START),
      ]),
      onWebViewCreated: (controller) {
        _web = controller;
        controller.addJavaScriptHandler(handlerName: 'print', callback: (_) => controller.printCurrentPage());
        controller.addJavaScriptHandler(handlerName: 'download', callback: _saveDownload);
        controller.addJavaScriptHandler(handlerName: 'activity', callback: (_) => _used());
        _loadLogin();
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
      onLoadStop: (controller, url) async {
        if (!mounted || url == null || url.scheme == 'about') return;
        _used();
        // Signed in: forget the login page, so back from the dashboard closes the panel instead of showing it.
        if (_isOurs(url) && !isAdminLoginUrl(url, _site) && !_loadedOnce) {
          await controller.clearHistory();
        }
        if (mounted) setState(() => _loadedOnce = true);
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
