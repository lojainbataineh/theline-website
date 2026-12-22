import 'package:material_ui/material_ui.dart';

/// The Line colours from docs/DESIGN.md, on a dark stage for the bar at night: ink background, red for the
/// one main action, green for "on / done", paper for text. Field names stay as in the shared app code
/// (orange = the action colour, mane = text on it, cheddar = highlights), so the screens need no changes.
class Brand {
  static const orange = Color(0xFFCE1126); // red
  static const orangeDeep = Color(0xFFA50E1F); // red-deep
  static const mane = Color(0xFFFFFFFF); // white text on red (5.6:1)
  static const night = Color(0xFF141212); // ink
  static const char = Color(0xFF1F1C1B);
  static const char2 = Color(0xFF2B2726);
  static const cream = Color(0xFFF4F2EE); // paper
  static const ash = Color(0xFFB5B0AA); // concrete, darkened a step for text on ink
  static const cheddar = Color(0xFF6FCF97); // green lifted for text on ink (notes, channel, waiter)
  static const green = Color(0xFF007A3D);
  static const red = Color(0xFFE5323F); // errors and cancelled, a step lighter than the action red

  static ThemeData theme() {
    const scheme = ColorScheme.dark(
      primary: orange,
      onPrimary: mane,
      secondary: cheddar,
      onSecondary: night,
      surface: char,
      onSurface: cream,
      error: red,
      onError: cream,
    );
    final pill = RoundedRectangleBorder(borderRadius: BorderRadius.circular(999));

    return ThemeData(
      colorScheme: scheme,
      scaffoldBackgroundColor: night,
      appBarTheme: const AppBarTheme(backgroundColor: night, foregroundColor: cream, elevation: 0, centerTitle: false),
      cardTheme: CardThemeData(
        color: char,
        elevation: 0,
        margin: EdgeInsets.zero,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(20),
          side: BorderSide(color: cream.withValues(alpha: .10)),
        ),
      ),
      filledButtonTheme: FilledButtonThemeData(
        style: FilledButton.styleFrom(
          backgroundColor: orange,
          foregroundColor: mane,
          minimumSize: const Size(64, 52),
          shape: pill,
          textStyle: const TextStyle(fontSize: 17, fontWeight: FontWeight.w700),
        ),
      ),
      outlinedButtonTheme: OutlinedButtonThemeData(
        style: OutlinedButton.styleFrom(
          foregroundColor: cream,
          minimumSize: const Size(64, 52),
          shape: pill,
          side: const BorderSide(color: cream, width: 1.5),
          textStyle: const TextStyle(fontSize: 16, fontWeight: FontWeight.w600),
        ),
      ),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: char2,
        border: OutlineInputBorder(borderRadius: BorderRadius.circular(14), borderSide: BorderSide.none),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(14),
          borderSide: const BorderSide(color: orange, width: 2),
        ),
        labelStyle: const TextStyle(color: ash),
      ),
      navigationBarTheme: NavigationBarThemeData(
        backgroundColor: char,
        indicatorColor: orange,
        iconTheme: WidgetStateProperty.resolveWith((states) => IconThemeData(color: states.contains(WidgetState.selected) ? mane : ash)),
        labelTextStyle: WidgetStateProperty.all(const TextStyle(color: cream, fontSize: 13, fontWeight: FontWeight.w600)),
      ),
      snackBarTheme: const SnackBarThemeData(
        backgroundColor: cream,
        contentTextStyle: TextStyle(color: night, fontSize: 15),
        behavior: SnackBarBehavior.floating,
      ),
      dividerColor: cream.withValues(alpha: .10),
    );
  }
}
