import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';

import '../config.dart';
import '../l10n.dart';

/// The site sends data-only pushes (type, title, body, channel and the ids) and the app shows them itself, each on
/// the channel of its type and in a group of its own (protocol Step 8). Never go back to notifications sent by
/// Firebase: Android 16 mutes an app's ungrouped notifications from the second on.
const _icon = 'ic_stat_theline';

/// Which channel a push belongs on.
String channelFor(Map<String, dynamic> data) => switch (data['type']) {
  'waiter_call' => AppConfig.waiterChannelId,
  'order_withdrawn' => AppConfig.quietChannelId,
  'new_message' || 'new_rating' => AppConfig.inboxChannelId,
  _ => AppConfig.channelId,
};

/// The owner's inbox pushes (a customer's message, a rating): the short soft sound, never the alarm.
bool isInboxPush(Map<String, dynamic> data) => channelFor(data) == AppConfig.inboxChannelId;

/// What a tap on the notification opens: an order by its reference, or a side-menu section ("section:messages",
/// "section:ratings"); null for a waiter call.
String? payloadFor(Map<String, dynamic> data) => switch (data['type']) {
  'new_message' => 'section:messages',
  'new_rating' => 'section:ratings',
  _ => data['order'] as String?,
};

/// A notification id and group of its own for every order, call, message and rating, so a second alert is never bundled and muted.
/// A withdrawn order uses its new-order group, so the quiet notice takes the place of the loud one.
String groupFor(Map<String, dynamic> data) {
  final type = data['type'] == 'order_withdrawn' ? 'new_order' : data['type'];
  return 'theline.$type.${data['order'] ?? data['call'] ?? data['message'] ?? data['rating'] ?? ''}';
}

final _local = FlutterLocalNotificationsPlugin();

Future<void> _createChannels(String locale) async {
  final android = _local.resolvePlatformSpecificImplementation<AndroidFlutterLocalNotificationsPlugin>();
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
  await android?.createNotificationChannel(
    AndroidNotificationChannel(
      AppConfig.waiterChannelId,
      trFor(locale, 'waiter_channel_name'),
      description: trFor(locale, 'waiter_channel_desc'),
      importance: Importance.max,
      sound: const RawResourceAndroidNotificationSound(AppConfig.waiterChannelSound),
      audioAttributesUsage: AudioAttributesUsage.alarm,
      enableVibration: true,
    ),
  );
  await android?.createNotificationChannel(
    AndroidNotificationChannel(
      AppConfig.inboxChannelId,
      trFor(locale, 'inbox_channel_name'),
      description: trFor(locale, 'inbox_channel_desc'),
      importance: Importance.high,
      sound: const RawResourceAndroidNotificationSound(AppConfig.inboxChannelSound),
      audioAttributesUsage: AudioAttributesUsage.notification,
      enableVibration: true,
    ),
  );
  await android?.createNotificationChannel(
    AndroidNotificationChannel(
      AppConfig.quietChannelId,
      trFor(locale, 'quiet_channel_name'),
      description: trFor(locale, 'quiet_channel_desc'),
      importance: Importance.defaultImportance,
      playSound: false,
      enableVibration: false,
    ),
  );
}

/// Shows one push as a notification on its own channel. The order reference is the tap's payload.
Future<void> showPush(RemoteMessage message) async {
  final data = message.data;
  final title = data['title'] as String?;
  if (title == null || title.isEmpty) return;
  final channel = channelFor(data);
  final group = groupFor(data);
  final quiet = channel == AppConfig.quietChannelId;
  final inbox = channel == AppConfig.inboxChannelId;
  await _local.show(
    id: group.hashCode & 0x7fffffff,
    title: title,
    body: data['body'] as String?,
    payload: payloadFor(data),
    notificationDetails: NotificationDetails(
      android: AndroidNotificationDetails(
        channel,
        quiet
            ? trFor('ar', 'quiet_channel_name')
            : inbox
            ? trFor('ar', 'inbox_channel_name')
            : channel == AppConfig.waiterChannelId
            ? trFor('ar', 'waiter_channel_name')
            : trFor('ar', 'channel_name'),
        icon: _icon,
        importance: quiet
            ? Importance.defaultImportance
            : inbox
            ? Importance.high
            : Importance.max,
        priority: quiet
            ? Priority.defaultPriority
            : inbox
            ? Priority.high
            : Priority.max,
        playSound: !quiet,
        sound: inbox ? const RawResourceAndroidNotificationSound(AppConfig.inboxChannelSound) : null,
        category: quiet
            ? AndroidNotificationCategory.status
            : inbox
            ? AndroidNotificationCategory.message
            : AndroidNotificationCategory.alarm,
        visibility: inbox ? NotificationVisibility.private : NotificationVisibility.public,
        groupKey: group,
        audioAttributesUsage: quiet || inbox ? AudioAttributesUsage.notification : AudioAttributesUsage.alarm,
      ),
    ),
  );
}

/// Called by Firebase for a push while the app is in the background or closed: shows it on its channel.
@pragma('vm:entry-point')
Future<void> firebaseBackgroundHandler(RemoteMessage message) async {
  await _local.initialize(settings: const InitializationSettings(android: AndroidInitializationSettings(_icon)));
  await _createChannels('ar');
  await showPush(message);
}

/// Firebase Cloud Messaging. The build only has Firebase when android/app/google-services.json was present;
/// without it [available] stays false and the app works by polling alone.
class Push {
  bool available = false;
  bool permitted = true;
  String? _token;

  /// [onMessage] runs for a push while the app is open (the in-app alarm rings, no notification); [onOpen] when the
  /// team taps a notification, with the order's reference (null for a waiter call).
  Future<void> init({
    required String locale,
    required void Function(RemoteMessage) onMessage,
    required void Function(String? order) onOpen,
  }) async {
    await _local.initialize(
      settings: const InitializationSettings(android: AndroidInitializationSettings(_icon)),
      onDidReceiveNotificationResponse: (response) => onOpen(response.payload),
    );
    await _createChannels(locale);
    final launch = await _local.getNotificationAppLaunchDetails();
    if (launch?.didNotificationLaunchApp ?? false) onOpen(launch!.notificationResponse?.payload);

    try {
      await Firebase.initializeApp();
    } catch (_) {
      return;
    }
    available = true;

    FirebaseMessaging.onBackgroundMessage(firebaseBackgroundHandler);
    FirebaseMessaging.onMessage.listen(onMessage);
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
