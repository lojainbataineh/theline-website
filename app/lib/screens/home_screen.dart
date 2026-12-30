import 'package:material_ui/material_ui.dart';
import 'package:wakelock_plus/wakelock_plus.dart';

import '../api/models.dart';
import '../l10n.dart';
import '../services/user_guide.dart';
import '../state/app_state.dart';
import '../theme.dart';
import '../widgets/app_drawer.dart';
import '../widgets/common.dart';
import '../widgets/motion.dart';
import '../widgets/order_card.dart';
import '../widgets/order_list.dart';
import '../widgets/shop_status_bar.dart';
import 'order_screen.dart';
import 'admin_panel_screen.dart';
import 'admin_tab.dart';
import 'categories_screen.dart';
import 'sections/branches_screen.dart';
import 'sections/content_screen.dart';
import 'sections/customers_screen.dart';
import 'sections/messages_screen.dart';
import 'sections/loyalty_screen.dart';
import 'sections/ratings_screen.dart';
import 'sections/orders_screen.dart';
import 'sections/reports_screen.dart';
import 'sections/settings_screen.dart';
import 'sections/tables_screen.dart';
import 'today_tab.dart';
import 'website_qr_screen.dart';
import '../widgets/powered_by.dart';

/// The live screen: new and in-progress orders, waiter calls and today's orders, with the shop status (open, busy, paused) on top.
class HomeScreen extends StatefulWidget {
  const HomeScreen({super.key});

  @override
  State<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends State<HomeScreen> {
  int _tab = 0;

  @override
  void initState() {
    super.initState();
    // The kitchen keeps the screen on while the app is open.
    WakelockPlus.enable();
  }

  @override
  void dispose() {
    WakelockPlus.disable();
    super.dispose();
  }

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    final state = AppScope.of(context);
    final reference = state.openOrderRequest;
    if (reference != null) {
      state.openOrderRequest = null;
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (mounted) Navigator.push(context, OrderRoute(builder: (_) => OrderScreen(reference: reference)));
      });
    }
    // A tapped message or rating notification opens its section (owners only: the site sends these to no one else)
    final section = state.openSectionRequest;
    if (section != null) {
      state.openSectionRequest = null;
      final target = AdminSection.values.where((s) => s.name == section).firstOrNull;
      if (target != null && AdminSection.visibleTo(state.user).contains(target)) {
        WidgetsBinding.instance.addPostFrameCallback((_) {
          if (mounted) _open(target);
        });
      }
    }
  }

  /// The drawer section that matches the open tab.
  AdminSection get _currentSection => switch (_tab) {
    1 => AdminSection.calls,
    2 => AdminSection.today,
    3 => AdminSection.menu,
    _ => AdminSection.live,
  };

  /// A drawer choice: the four existing tabs switch in place; every other section opens its own screen.
  void _open(AdminSection section) {
    final tab = switch (section) {
      AdminSection.live => 0,
      AdminSection.calls => 1,
      AdminSection.today => 2,
      AdminSection.menu => 3,
      _ => null,
    };
    if (tab != null) {
      setState(() => _tab = tab);
    } else {
      final Widget screen = switch (section) {
        AdminSection.allOrders => const AllOrdersScreen(),
        AdminSection.tables => const TablesScreen(),
        AdminSection.websiteQr => const WebsiteQrScreen(),
        AdminSection.customers => const CustomersScreen(),
        AdminSection.messages => const MessagesScreen(),
        AdminSection.ratings => const RatingsScreen(),
        AdminSection.products => const ProductsScreen(),
        AdminSection.categories => const CategoriesScreen(),
        AdminSection.branches => const BranchesScreen(),
        AdminSection.contentHeader => SettingsScreen(group: 'content_header', title: tr(context, 'cg_header'), fields: contentFields['header']!),
        AdminSection.contentHome => SettingsScreen(group: 'content_home', title: tr(context, 'cg_home'), fields: contentFields['home']!),
        AdminSection.about => SettingsScreen(group: 'content_about', title: tr(context, 'cg_about'), fields: contentFields['about']!),
        AdminSection.contentBranches => SettingsScreen(group: 'content_branches', title: tr(context, 'cg_branches'), fields: contentFields['branches']!),
        AdminSection.contentFooter => SettingsScreen(group: 'content_footer', title: tr(context, 'cg_footer'), fields: contentFields['footer']!),
        AdminSection.legal => const LegalScreen(),
        AdminSection.delivery => SettingsScreen(group: 'delivery', title: tr(context, 'sec_delivery'), fields: deliveryFields),
        AdminSection.hours => SettingsScreen(group: 'hours', title: tr(context, 'hours_settings'), fields: hoursFields),
        AdminSection.times => SettingsScreen(group: 'times', title: tr(context, 'times_settings'), fields: timesFields),
        AdminSection.loyalty => const LoyaltyScreen(),
        AdminSection.reports => const ReportsScreen(),
        AdminSection.payment => SettingsScreen(group: 'payments', title: tr(context, 'sec_payment'), fields: paymentFields),
        _ => SettingsScreen(group: 'storefront', title: tr(context, 'sec_store'), fields: storefrontFields),
      };
      Navigator.push(context, MaterialPageRoute<void>(builder: (_) => screen));
    }
  }

  void _openAdminPanel() => Navigator.push(context, MaterialPageRoute<void>(builder: (_) => const AdminPanelScreen()));

  void _openGuide() => openUserGuide(context);

  @override
  Widget build(BuildContext context) {
    final state = AppScope.of(context);

    final isOwner = state.user?.isOwner ?? false;
    // Staff never get the owner's admin tab (the site shows them orders and the live screen only).
    if (!isOwner && _tab == 3) _tab = 0;

    return Scaffold(
      drawer: AppDrawer(current: _currentSection, onOpen: _open, onAdminPanel: _openAdminPanel, onGuide: _openGuide),
      appBar: AppBar(
        leading: Builder(
          builder: (context) => IconButton(
            icon: const Icon(Icons.menu),
            tooltip: tr(context, 'menu_open'),
            onPressed: () => Scaffold.of(context).openDrawer(),
          ),
        ),
        titleSpacing: 0,
        title: Row(
          children: [
            Image.asset('assets/images/logo.png', height: 34),
            const SizedBox(width: 10),
            Expanded(
              child: Text(
                state.user?.name ?? '',
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(fontSize: 16, color: Brand.ash),
              ),
            ),
          ],
        ),
      ),
      body: Column(
        children: [
          const ShopStatusBar(),
          if (state.offline) _Banner(tr(context, 'offline'), Brand.red),
          if (!state.push.available)
            _Banner(tr(context, 'push_off'), Brand.char2)
          else if (!state.push.permitted)
            _Banner(tr(context, 'notif_denied'), Brand.orangeDeep),
          Expanded(
            child: IndexedStack(
              index: _tab,
              children: [
                const _LiveTab(),
                const _CallsTab(),
                const TodayTab(),
                AdminTab(active: _tab == 3),
              ],
            ),
          ),
        ],
      ),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _tab,
        onDestinationSelected: (i) => setState(() => _tab = i),
        destinations: [
          NavigationDestination(
            icon: Badge(
              isLabelVisible: state.pendingCount > 0,
              label: Text('${state.pendingCount}'),
              child: const Icon(Icons.receipt_long),
            ),
            label: tr(context, 'tab_live'),
          ),
          NavigationDestination(
            icon: Badge(isLabelVisible: state.callCount > 0, label: Text('${state.callCount}'), child: const Icon(Icons.room_service)),
            label: tr(context, 'tab_calls'),
          ),
          NavigationDestination(icon: const Icon(Icons.today), label: tr(context, 'tab_today')),
          if (isOwner) NavigationDestination(icon: const Icon(Icons.storefront), label: tr(context, 'tab_admin')),
        ],
      ),
    );
  }
}

class _Banner extends StatelessWidget {
  const _Banner(this.text, this.color);

  final String text;
  final Color color;

  @override
  Widget build(BuildContext context) => Container(
    width: double.infinity,
    color: color,
    padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
    child: Text(text, style: const TextStyle(color: Brand.cream, fontSize: 13)),
  );
}

class _LiveTab extends StatelessWidget {
  const _LiveTab();

  @override
  Widget build(BuildContext context) {
    final state = AppScope.of(context);
    final live = state.live;

    if (live == null) return const Center(child: CircularProgressIndicator());

    // Both lists stay in the tree even when empty, so a leaving card can finish its motion and a list never
    // starts over (which would replay every card).
    return RefreshIndicator(
      onRefresh: state.refreshLive,
      child: CustomScrollView(
        slivers: [
          SliverPadding(
            padding: const EdgeInsets.fromLTRB(14, 14, 14, 28),
            sliver: SliverMainAxisGroup(
              slivers: [
                SliverToBoxAdapter(child: _EmptyLive(visible: live.pending.isEmpty && live.working.isEmpty)),
                SliverToBoxAdapter(
                  child: _SectionHeading(
                    visible: live.pending.isNotEmpty,
                    text: '${tr(context, 'new_orders')} (${live.pending.length})',
                    color: Brand.orange,
                  ),
                ),
                SliverOrderList(orders: live.pending, itemBuilder: _card),
                SliverToBoxAdapter(
                  child: _SectionHeading(
                    visible: live.working.isNotEmpty,
                    text: '${tr(context, 'working')} (${live.working.length})',
                    color: Brand.cream,
                  ),
                ),
                SliverOrderList(orders: live.working, itemBuilder: _card),
              ],
            ),
          ),
          const SliverToBoxAdapter(child: Padding(padding: EdgeInsets.only(bottom: 12), child: PoweredBy())),
        ],
      ),
    );
  }

  static Widget _card(BuildContext context, Order order) => Padding(padding: const EdgeInsets.only(bottom: 12), child: OrderCard(order));
}

/// "No orders" fades in once the last card has gone, not on top of it.
class _EmptyLive extends StatelessWidget {
  const _EmptyLive({required this.visible});

  final bool visible;

  @override
  Widget build(BuildContext context) => AnimatedSwitcher(
    duration: Motion.reduced(context) ? Duration.zero : Motion.card,
    // Gone at once when an order arrives, so the new card never sits under the empty message's space.
    reverseDuration: Duration.zero,
    switchInCurve: const Interval(.5, 1, curve: Motion.enter),
    switchOutCurve: Motion.exit,
    child: visible
        ? Padding(
            key: const ValueKey('empty'),
            padding: const EdgeInsets.only(top: 120),
            child: Center(
              child: Text(tr(context, 'no_orders'), style: const TextStyle(color: Brand.ash, fontSize: 17)),
            ),
          )
        : const SizedBox(key: ValueKey('orders'), width: double.infinity),
  );
}

/// A section heading that opens and closes with its list instead of jumping.
class _SectionHeading extends StatelessWidget {
  const _SectionHeading({required this.visible, required this.text, required this.color});

  final bool visible;
  final String text;
  final Color color;

  @override
  Widget build(BuildContext context) {
    final duration = Motion.reduced(context) ? Duration.zero : Motion.section;

    return AnimatedSize(
      duration: duration,
      curve: Motion.change,
      alignment: AlignmentDirectional.topStart,
      child: AnimatedOpacity(
        duration: duration,
        curve: Motion.change,
        opacity: visible ? 1 : 0,
        child: visible ? _Heading(text, color) : const SizedBox(width: double.infinity),
      ),
    );
  }
}

class _Heading extends StatelessWidget {
  const _Heading(this.text, this.color);

  final String text;
  final Color color;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.fromLTRB(4, 6, 4, 10),
    child: Text(
      text,
      style: TextStyle(color: color, fontSize: 20, fontWeight: FontWeight.w900),
    ),
  );
}

class _CallsTab extends StatelessWidget {
  const _CallsTab();

  @override
  Widget build(BuildContext context) {
    final state = AppScope.of(context);
    final calls = state.live?.calls ?? [];

    return RefreshIndicator(
      onRefresh: state.refreshLive,
      child: ListView(
        padding: const EdgeInsets.all(14),
        children: [
          if (calls.isEmpty)
            Padding(
              padding: const EdgeInsets.only(top: 120),
              child: Center(
                child: Text(tr(context, 'no_calls'), style: const TextStyle(color: Brand.ash, fontSize: 17)),
              ),
            ),
          for (final call in calls)
            Padding(
              padding: const EdgeInsets.only(bottom: 12),
              child: Card(
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(20),
                  side: const BorderSide(color: Brand.cheddar, width: 2),
                ),
                child: Padding(
                  padding: const EdgeInsets.all(16),
                  child: Row(
                    children: [
                      const Icon(Icons.room_service, color: Brand.cheddar, size: 34),
                      const SizedBox(width: 14),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(call.label, style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w800)),
                            if (call.note != null) Text(call.note!, style: const TextStyle(color: Brand.cream)),
                            Text(waited(call.createdAt, state.locale), style: const TextStyle(color: Brand.ash)),
                          ],
                        ),
                      ),
                      FilledButton(
                        onPressed: () async {
                          final error = await state.handleCall(call);
                          if (error != null && context.mounted) toast(context, error);
                        },
                        child: Text(tr(context, 'done')),
                      ),
                    ],
                  ),
                ),
              ),
            ),
          const PoweredBy(),
        ],
      ),
    );
  }
}
