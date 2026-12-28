/// Build-time settings. The site address is set per build:
///   flutter build apk --dart-define=API_BASE=https://shop-domain
/// The default reaches the developer's machine from the Android emulator.
class AppConfig {
  static const apiBase = String.fromEnvironment('API_BASE', defaultValue: 'http://10.0.2.2:8000');

  /// Android notification channel and sound; the site sends the same names (config/services.php).
  static const channelId = 'theline_orders';
  static const channelSound = 'theline_alarm';

  static const appVersion = '1.0.1';

  /// Baianati's credit line at the end of every screen (protocol Step 10b). The same for every shop.
  static const creditUrl = 'https://baianati.com';
  static const creditLabel = 'Baianati';
}
