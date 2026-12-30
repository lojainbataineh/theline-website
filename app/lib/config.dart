/// Build-time settings. The site address is set per build:
///   flutter build apk --dart-define=API_BASE=https://shop-domain
/// The default reaches the developer's machine from the Android emulator.
class AppConfig {
  static const apiBase = String.fromEnvironment('API_BASE', defaultValue: 'http://10.0.2.2:8000');

  /// Android notification channel and sound; the site sends the same names (config/services.php).
  static const channelId = 'theline_orders';
  static const channelSound = 'theline_alarm';

  /// Waiter calls: their own channel and chime (protocol Step 8). Android never changes a channel's sound after
  /// it is created, so a new sound needs a new channel id.
  static const waiterChannelId = 'theline_waiter';
  static const waiterChannelSound = 'theline_waiter';

  /// The owner's inbox: a customer's new message or a new rating, one short soft sound of its own
  /// (docs/tools/make-inbox-sound.py). Owners only; the site never sends these to staff.
  static const inboxChannelId = 'theline_inbox';
  static const inboxChannelSound = 'theline_inbox';

  /// Notices that must not ring (a customer withdrew an order): no sound (FEATURE-REVIEW item 7).
  static const quietChannelId = 'theline_quiet';

  /// The shop's website, in the side menu's «رمز QR للموقع»: customers scan it and order from the site. Always the
  /// public address, never a build setting, so no build can print a local or test address.
  static const websiteUrl = 'https://theline.baianati.com';

  static const appVersion = '1.0.2';

  /// Baianati's credit line at the end of every screen (protocol Step 10b). The same for every shop.
  static const creditUrl = 'https://baianati.com';
  static const creditLabel = 'Baianati';
}
