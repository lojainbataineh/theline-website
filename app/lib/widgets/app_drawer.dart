import 'package:material_ui/material_ui.dart';

import '../api/models.dart';
import '../l10n.dart';
import '../state/app_state.dart';
import '../theme.dart';
import 'common.dart';

/// The sections of the site's web admin (/admin), in the drawer's order. Who sees each one follows the site: the
/// owner sees everything; staff see the orders, the live screen and the website QR code only (OrderPolicy and the ops board). The server
/// refuses staff on every owner section as well; hiding it here is only the first step.
enum AdminSection {
  live(Icons.receipt_long, 'sec_live', ownerOnly: false, group: 'orders'),
  calls(Icons.room_service, 'sec_calls', ownerOnly: false, group: 'orders'),
  today(Icons.today, 'sec_today', ownerOnly: false, group: 'orders'),
  allOrders(Icons.list_alt, 'sec_all_orders', ownerOnly: false, group: 'orders'),
  // The «الإدارة» tab (the owner's cards; the staff's products)
  menu(Icons.dashboard_outlined, 'tab_admin', ownerOnly: true, group: 'shop'),
  products(Icons.local_cafe_outlined, 'card_products', ownerOnly: true, group: 'shop'),
  categories(Icons.category_outlined, 'categories', ownerOnly: true, group: 'shop'),
  tables(Icons.qr_code_2, 'sec_tables', ownerOnly: true, group: 'shop'),
  // The website's QR code to share or print: every signed-in team account, staff too
  websiteQr(Icons.qr_code_scanner, 'sec_website_qr', ownerOnly: false, group: 'shop'),
  customers(Icons.people_alt_outlined, 'sec_customers', ownerOnly: true, group: 'shop'),
  messages(Icons.mail_outline, 'sec_messages', ownerOnly: true, group: 'shop'),
  ratings(Icons.star_outline, 'sec_ratings', ownerOnly: true, group: 'shop'),
  branches(Icons.place_outlined, 'sec_branches', ownerOnly: true, group: 'shop'),
  // Loyalty points (FEATURE-REVIEW item 13): an owner with the "manage loyalty" permission only
  loyalty(Icons.stars_outlined, 'sec_loyalty', ownerOnly: true, group: 'shop'),
  reports(Icons.bar_chart, 'sec_reports', ownerOnly: true, group: 'shop'),
  // «محتوى الموقع»: every page of the site whose texts the shop edits
  contentHeader(Icons.menu, 'cg_header', ownerOnly: true, group: 'content'),
  contentHome(Icons.home_outlined, 'cg_home', ownerOnly: true, group: 'content'),
  about(Icons.info_outline, 'sec_about', ownerOnly: true, group: 'content'),
  contentBranches(Icons.signpost_outlined, 'cg_branches', ownerOnly: true, group: 'content'),
  contentFooter(Icons.vertical_align_bottom, 'cg_footer', ownerOnly: true, group: 'content'),
  legal(Icons.gavel_outlined, 'cg_legal', ownerOnly: true, group: 'content'),
  payment(Icons.payments_outlined, 'sec_payment', ownerOnly: true, group: 'settings'),
  store(Icons.storefront_outlined, 'sec_store', ownerOnly: true, group: 'settings'),
  delivery(Icons.delivery_dining_outlined, 'sec_delivery', ownerOnly: true, group: 'settings'),
  // Order times (protocol Step 10, item 12): default item time, minutes per km, handover
  times(Icons.timer_outlined, 'times_settings', ownerOnly: true, group: 'settings'),
  // Working hours (protocol Step 10, item 10)
  hours(Icons.calendar_month_outlined, 'hours_settings', ownerOnly: true, group: 'settings');

  const AdminSection(this.icon, this.label, {required this.ownerOnly, required this.group});

  final IconData icon;
  final String label;
  final bool ownerOnly;
  final String group;

  /// The sections a team member may open, in drawer order.
  static List<AdminSection> visibleTo(TeamUser? user) =>
      values
          .where((s) => !s.ownerOnly || (user?.isOwner ?? false))
          .where((s) => s != AdminSection.loyalty || (user?.manageLoyalty ?? false))
          .toList();
}

/// The side menu, opened by ☰ in the app bar. In Arabic it opens from the right (the app's start side).
class AppDrawer extends StatelessWidget {
  const AppDrawer({super.key, required this.current, required this.onOpen, required this.onAdminPanel, required this.onGuide});

  final AdminSection current;
  final ValueChanged<AdminSection> onOpen;
  final VoidCallback onAdminPanel;

  /// «دليل الاستخدام»: every team member (the owner's guide or the staff's).
  final VoidCallback onGuide;

  @override
  Widget build(BuildContext context) {
    final state = AppScope.of(context);
    final user = state.user;
    final sections = AdminSection.visibleTo(user);
    final groups = ['orders', 'shop', 'content', 'settings'].where((g) => sections.any((s) => s.group == g));

    return Drawer(
      backgroundColor: Brand.char,
      child: SafeArea(
        child: Column(
          children: [
            _Header(user: user),
            const _ReceivingSwitch(),
            const Divider(height: 1, color: Brand.char2),
            Expanded(
              child: ListView(
                padding: const EdgeInsets.symmetric(vertical: 6),
                children: [
                  for (final group in groups) ...[
                    _GroupTitle(tr(context, 'grp_$group')),
                    for (final section in sections.where((s) => s.group == group))
                      _Item(
                        icon: section.icon,
                        label: tr(context, section.label),
                        selected: section == current,
                        badge: switch (section) {
                          AdminSection.live => state.pendingCount,
                          AdminSection.calls => state.callCount,
                          _ => 0,
                        },
                        onTap: () {
                          Navigator.pop(context);
                          onOpen(section);
                        },
                      ),
                  ],
                  if (user?.isOwner ?? false) ...[
                    _GroupTitle(tr(context, 'grp_web')),
                    _Item(
                      icon: Icons.open_in_browser,
                      label: tr(context, 'admin_panel'),
                      onTap: () {
                        Navigator.pop(context);
                        onAdminPanel();
                      },
                    ),
                  ],
                ],
              ),
            ),
            const Divider(height: 1, color: Brand.char2),
            _Item(
              icon: Icons.menu_book_outlined,
              label: tr(context, 'user_guide'),
              onTap: () {
                Navigator.pop(context);
                onGuide();
              },
            ),
            _Item(
              icon: Icons.translate,
              label: tr(context, 'language'),
              onTap: () => state.setLocale(state.locale == 'ar' ? 'en' : 'ar'),
            ),
            _Item(
              icon: Icons.logout,
              label: tr(context, 'sign_out'),
              color: Brand.red,
              onTap: () {
                Navigator.pop(context);
                state.signOut();
              },
            ),
            const SizedBox(height: 6),
          ],
        ),
      ),
    );
  }
}

class _Header extends StatelessWidget {
  const _Header({required this.user});

  final TeamUser? user;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsetsDirectional.fromSTEB(18, 18, 18, 14),
    child: Row(
      children: [
        Image.asset('assets/images/logo.png', height: 40),
        const SizedBox(width: 12),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(user?.name ?? '', overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800)),
              Text(
                tr(context, (user?.isOwner ?? false) ? 'role_owner' : 'role_staff'),
                style: const TextStyle(color: Brand.ash, fontSize: 13),
              ),
            ],
          ),
        ),
      ],
    ),
  );
}

/// Receiving orders on / off: the same switch as the live screen's status (on = open, off = paused).
class _ReceivingSwitch extends StatelessWidget {
  const _ReceivingSwitch();

  Future<void> _toggle(BuildContext context, bool on) async {
    final state = AppScope.read(context);
    if (!on) {
      final sure = await showDialog<bool>(
        context: context,
        builder: (context) => AlertDialog(
          backgroundColor: Brand.char,
          title: Text(tr(context, 'receiving_off_q')),
          actions: [
            TextButton(onPressed: () => Navigator.pop(context, false), child: Text(tr(context, 'cancel'))),
            FilledButton(onPressed: () => Navigator.pop(context, true), child: Text(tr(context, 'receiving_off_yes'))),
          ],
        ),
      );
      if (sure != true) return;
    }
    final error = await state.setShopStatus(on ? 'open' : 'paused');
    if (error != null && context.mounted) toast(context, error);
  }

  @override
  Widget build(BuildContext context) {
    final status = AppScope.of(context).live?.shopStatus ?? const ShopStatus(status: 'open');
    final on = !status.isPaused;

    return SwitchListTile(
      value: on,
      onChanged: (value) => _toggle(context, value),
      activeThumbColor: Brand.cream,
      activeTrackColor: Brand.green,
      secondary: Icon(on ? Icons.notifications_active : Icons.notifications_off, color: on ? Brand.cheddar : Brand.red),
      title: Text(tr(context, 'receiving_switch'), style: const TextStyle(fontWeight: FontWeight.w700)),
      subtitle: Text(
        tr(context, on ? (status.isBusy ? 'receiving_busy' : 'receiving_on') : 'receiving_off'),
        style: TextStyle(color: on ? Brand.cheddar : Brand.red, fontSize: 13),
      ),
    );
  }
}

class _GroupTitle extends StatelessWidget {
  const _GroupTitle(this.text);

  final String text;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsetsDirectional.fromSTEB(20, 14, 20, 4),
    child: Text(text, style: const TextStyle(color: Brand.ash, fontSize: 12.5, fontWeight: FontWeight.w700, letterSpacing: .3)),
  );
}

class _Item extends StatelessWidget {
  const _Item({required this.icon, required this.label, required this.onTap, this.selected = false, this.badge = 0, this.color});

  final IconData icon;
  final String label;
  final VoidCallback onTap;
  final bool selected;
  final int badge;
  final Color? color;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 1),
    child: ListTile(
      dense: true,
      selected: selected,
      selectedTileColor: Brand.char2,
      selectedColor: Brand.cream,
      iconColor: color ?? Brand.ash,
      textColor: color ?? Brand.cream,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
      leading: Icon(icon, color: selected ? Brand.orange : null),
      title: Text(label, style: TextStyle(fontSize: 15.5, fontWeight: selected ? FontWeight.w800 : FontWeight.w600)),
      trailing: badge > 0 ? Badge(label: Text('$badge')) : null,
      onTap: onTap,
    ),
  );
}
