import 'package:material_ui/material_ui.dart';

import 'screens/home_screen.dart';
import 'screens/login_screen.dart';
import 'state/app_state.dart';
import 'theme.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  final navigatorKey = GlobalKey<NavigatorState>();
  final state = AppState(navigatorKey: navigatorKey);
  runApp(
    AppScope(
      state: state,
      child: TheLineDashboard(navigatorKey: navigatorKey),
    ),
  );
  await state.boot();
}

class TheLineDashboard extends StatelessWidget {
  const TheLineDashboard({super.key, required this.navigatorKey});

  final GlobalKey<NavigatorState> navigatorKey;

  @override
  Widget build(BuildContext context) {
    final state = AppScope.of(context);

    return MaterialApp(
      title: 'ذا لاين',
      navigatorKey: navigatorKey,
      debugShowCheckedModeBanner: false,
      theme: Brand.theme(),
      locale: Locale(state.locale),
      supportedLocales: const [Locale('ar'), Locale('en')],
      localizationsDelegates: GlobalMaterialLocalizations.delegates,
      home: state.booting
          ? const Scaffold(body: Center(child: CircularProgressIndicator()))
          : state.signedIn
          ? const HomeScreen()
          : const LoginScreen(),
    );
  }
}
