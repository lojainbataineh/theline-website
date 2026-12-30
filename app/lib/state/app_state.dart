import 'dart:async';

import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:material_ui/material_ui.dart';

import '../screens/admin_panel_screen.dart';
import '../api/api_client.dart';
import '../api/models.dart';
import '../services/alarm.dart';
import '../services/push.dart';

/// Everything the screens share: the signed-in account, the language, the live orders (polled every few seconds,
/// refreshed at once on a push) and the alarm.
class AppState extends ChangeNotifier with WidgetsBindingObserver {
  AppState({required this.navigatorKey});

  final GlobalKey<NavigatorState> navigatorKey;
  final api = ApiClient();
  final alarm = Alarm();
  final push = Push();
  final _storage = const FlutterSecureStorage();

  bool booting = true;
  TeamUser? user;
  String locale = 'ar';
  LiveData? live;
  bool offline = false;
  DateTime? updatedAt;

  /// Orders a button was pressed on and whose answer has not come back, so a double tap sends nothing twice.
  final Set<String> busy = {};

  /// Set when a notification was tapped: the home screen opens this order.
  String? openOrderRequest;

  /// Set when a message or rating notification was tapped: the home screen opens this section ("messages", "ratings").
  String? openSectionRequest;

  /// What is new in each side-menu section, by section name (GET /counts): only this account's own sections.
  Map<String, int> counts = const {};

  Timer? _timer;
  bool _refreshing = false;

  bool get signedIn => user != null;
  int get pendingCount => live?.pending.length ?? 0;
  int get callCount => live?.calls.length ?? 0;

  /// The number on a side-menu section's badge; 0 shows no badge. The live orders and the waiter calls come from the
  /// live screen's own data (the freshest); the other sections from [counts].
  int badgeFor(String section) => switch (section) {
    'live' => pendingCount,
    'calls' => callCount,
    _ => counts[section] ?? 0,
  };

  Future<void> boot() async {
    WidgetsBinding.instance.addObserver(this);
    locale = await _storage.read(key: 'locale') ?? 'ar';
    api.locale = locale;
    api.token = await _storage.read(key: 'token');

    await push.init(
      locale: locale,
      onMessage: (message) {
        // The app is open: no notification, the short inbox sound once (the alarm rings from the live data).
        if (isInboxPush(message.data)) unawaited(alarm.playInbox());
        refreshLive();
      },
      onOpen: (String? payload) {
        if (payload != null && payload.startsWith('section:')) {
          openSectionRequest = payload.substring(8);
        } else if (payload != null) {
          openOrderRequest = payload;
        }
        refreshLive();
      },
    );

    if (api.token != null) {
      try {
        user = await api.me();
      } on ApiException catch (e) {
        if (e.unauthorized) {
          await _clearSession();
        } else {
          // Offline at start: keep the saved session and keep trying.
          user = TeamUser(name: '', email: '', role: 'staff', roleLabel: '', locale: locale);
        }
      }
      // The live screen shows at once; the first refresh and the push registration follow.
      if (user != null) unawaited(_afterSignIn());
    }
    booting = false;
    notifyListeners();
  }

  Future<void> signIn(String email, String password) async {
    final result = await api.login(email.trim(), password, 'The Line app (Android)');
    api.token = result.token;
    user = result.user;
    await _storage.write(key: 'token', value: result.token);
    await _afterSignIn();
    notifyListeners();
  }

  Future<void> signOut() async {
    final token = push.token;
    try {
      if (token != null) await api.removeDevice(token);
      await api.logout();
    } catch (_) {
      // Sign out on the phone even when the server cannot be reached.
    }
    await _clearSession();
  }

  Future<void> setLocale(String value) async {
    locale = value;
    api.locale = value;
    await _storage.write(key: 'locale', value: value);
    notifyListeners();
    await refreshLive();
  }

  Future<void> _afterSignIn() async {
    _startPolling(5);
    await refreshLive();
    final token = await push.deviceToken(onRefresh: (token) => api.saveDevice(token, 'The Line app (Android)'));
    if (token != null) {
      try {
        await api.saveDevice(token, 'The Line app (Android)');
      } catch (_) {
        // Retried on the next start or token refresh.
      }
    }
  }

  Future<void> _clearSession() async {
    _timer?.cancel();
    await alarm.update(orders: false, calls: false);
    await _storage.delete(key: 'token');
    api.token = null;
    user = null;
    live = null;
    counts = const {};
    // The web admin's session (cookies) goes with the app's.
    try {
      await AdminPanelScreen.clearWebSession();
    } catch (_) {
      // No WebView data yet.
    }
    notifyListeners();
  }

  void _startPolling(int seconds) {
    _timer?.cancel();
    _timer = Timer.periodic(Duration(seconds: seconds), (_) => refreshLive());
  }

  Future<void> refreshLive() async {
    if (!signedIn || _refreshing) return;
    _refreshing = true;
    try {
      final data = await api.live();
      if (live == null || live!.pollSeconds != data.pollSeconds) _startPolling(data.pollSeconds);
      live = data;
      offline = false;
      updatedAt = DateTime.now();
    } on ApiException catch (e) {
      if (e.unauthorized) {
        _refreshing = false;
        await _clearSession();
        return;
      }
      offline = true;
    } finally {
      _refreshing = false;
    }
    await alarm.update(orders: pendingCount > 0, calls: callCount > 0);
    notifyListeners();
    // The side menu's badges ride on this same refresh (and so on each push): never a loop of their own.
    await refreshCounts();
  }

  /// Reads the side menu's badges. Also called right after the owner reads a message or decides a rating, so a
  /// badge clears at once. Staff have nothing beyond the live screen's own numbers, so they do not ask.
  Future<void> refreshCounts() async {
    if (!signedIn || !(user?.isOwner ?? false)) return;
    try {
      final next = await api.counts();
      if (next.toString() == counts.toString()) return;
      counts = next;
      notifyListeners();
    } on ApiException catch (_) {
      // Keep the last numbers; the next refresh tries again.
    }
  }

  /// Runs one order button. Returns null on success, or the message to show (a 409 shows the fresh state).
  Future<String?> act(Order order, Future<Order> Function() request) async {
    if (busy.contains(order.reference)) return null;
    busy.add(order.reference);
    notifyListeners();
    try {
      await request();
      return null;
    } on ApiException catch (e) {
      if (e.unauthorized) await _clearSession();
      return e.message;
    } finally {
      busy.remove(order.reference);
      await refreshLive();
    }
  }

  Future<String?> accept(Order order, {int? minutes}) => act(order, () => api.accept(order.reference, minutes: minutes));

  Future<String?> shiftTime(Order order, int change) => act(order, () => api.shiftTime(order.reference, change));

  Future<String?> advance(Order order) => act(order, () => api.moveTo(order.reference, order.nextStatus!));

  Future<String?> cancel(Order order, String reason) => act(order, () => api.cancel(order.reference, reason));

  Future<String?> handleCall(WaiterCall call) async {
    try {
      await api.handleCall(call.id);
      return null;
    } on ApiException catch (e) {
      return e.message;
    } finally {
      await refreshLive();
    }
  }

  Future<String?> setShopStatus(String status, {int? extraMinutes, int? durationMinutes}) async {
    try {
      await api.setShopStatus(status, extraMinutes: extraMinutes, durationMinutes: durationMinutes);
      return null;
    } on ApiException catch (e) {
      return e.message;
    } finally {
      await refreshLive();
    }
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) refreshLive();
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    _timer?.cancel();
    alarm.dispose();
    super.dispose();
  }
}

/// Gives every screen the [AppState] and rebuilds them when it changes.
class AppScope extends InheritedNotifier<AppState> {
  const AppScope({super.key, required AppState state, required super.child}) : super(notifier: state);

  static AppState of(BuildContext context) => context.dependOnInheritedWidgetOfExactType<AppScope>()!.notifier!;

  static AppState read(BuildContext context) => context.getInheritedWidgetOfExactType<AppScope>()!.notifier!;
}
