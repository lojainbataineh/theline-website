import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';

import '../config.dart';
import '../l10n.dart';

/// Called by Firebase when a push arrives with the app in the background or closed. The system already shows
/// the notification (with the channel's loud sound); nothing else to do here.
@pragma('vm:entry-point')
Future<void> firebaseBackgroundHandler(RemoteMessage message) async {}

/// Firebase Cloud Messaging. The build only has Firebase when android/app/google-services.json was present;
/// without it [available] stays false and the app works by polling alone.
class Push {
  bool available = false;
  bool permitted = true;
  String? _token;
  final _local = FlutterLocalNotificationsPlugin();

  /// [onMessage] runs for a push while the app is open; [onOpen] when the team taps a notification.
  Future<void> init({
    required String locale,
    required void Function(RemoteMessage) onMessage,
    required void Function(RemoteMessage) onOpen,
  }) async {
    await _createChannel(locale);

    try {
      await Firebase.initializeApp();
    } catch (_) {
      return;
    }
    available = true;

    FirebaseMessaging.onBackgroundMessage(firebaseBackgroundHandler);
    FirebaseMessaging.onMessage.listen(onMessage);
    FirebaseMessaging.onMessageOpenedApp.listen(onOpen);
    final initial = await FirebaseMessaging.instance.getInitialMessage();
    if (initial != null) onOpen(initial);
  }

  /// The loud channel: alarm audio usage and maximum importance, so it rings with the phone locked. Android keeps
  /// a channel's sound once created, so the id must change if the sound ever changes.
  Future<void> _createChannel(String locale) async {
    final android = _local.resolvePlatformSpecificImplementation<AndroidFlutterLocalNotificationsPlugin>();
    await _local.initialize(settings: const InitializationSettings(android: AndroidInitializationSettings('ic_stat_theline')));
    await android?.createNotificationChannel(
      AndroidNotificationChannel(
        AppConfig.channelId,
        trFor(locale, 'channel_name'),
        description: trFor(locale, 'channel_desc'),
        importance: Importance.max,
        sound: const RawResourceAndroidNotificationSound(AppConfig.channelSound),
        audioAttributesUsage: AudioAttributesUsage.alarm,
        enableVibration: true,
      ),
    );
  }

  /// Asks for the notification permission (Android 13+) and returns the device token, or null.
  Future<String?> deviceToken({required Future<void> Function(String) onRefresh}) async {
    if (!available) return null;
    final settings = await FirebaseMessaging.instance.requestPermission(alert: true, sound: true, badge: true);
    permitted =
        settings.authorizationStatus == AuthorizationStatus.authorized || settings.authorizationStatus == AuthorizationStatus.provisional;
    // The classic registration token: it works with the site's HTTP v1 "token" sends by default. The newer
    // register()/onRegistered flow (installation ids) is off by default on Android and needs another send format.
    // ignore: deprecated_member_use
    FirebaseMessaging.instance.onTokenRefresh.listen((token) {
      _token = token;
      onRefresh(token);
    });
    // ignore: deprecated_member_use
    _token = await FirebaseMessaging.instance.getToken();

    return _token;
  }

  String? get token => _token;
}
