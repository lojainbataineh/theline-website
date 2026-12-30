import 'dart:async';

import 'package:material_ui/material_ui.dart';

import '../../api/api_client.dart';
import '../../l10n.dart';
import '../../state/app_state.dart';
import '../../theme.dart';
import '../../widgets/common.dart';
import 'orders_screen.dart';
import 'paged_list.dart';

/// Customers' ratings of their completed orders, newest first, in four tabs: «جميع التقييمات»، «بانتظار الموافقة»،
/// «معتمدة»، «مخفية» with their counts. A new rating waits; «موافقة ونشر» shows it on «نبذة عنا» (first name only),
/// «إخفاء» keeps it here only. 1 and 2 stars are marked red. The customer's words are never edited.
class RatingsScreen extends StatefulWidget {
  const RatingsScreen({super.key});

  @override
  State<RatingsScreen> createState() => _RatingsScreenState();
}

class _RatingsScreenState extends State<RatingsScreen> {
  static const _tabs = ['all', 'pending', 'approved', 'hidden'];

  String _tab = 'all';
  Map<String, dynamic> _counts = {};
  final Set<int> _busy = {};

  Future<void> _move(
    Map<String, dynamic> row,
    String status,
    VoidCallback reload,
  ) async {
    final id = (row['id'] as num).toInt();
    setState(() => _busy.add(id));
    try {
      final body = await AppScope.read(context).api
          .sendJson('PUT', '/ratings/$id/status', {'status': status});
      if (!mounted) return;
      setState(
        () => _counts =
            (body?['counts'] as Map?)?.cast<String, dynamic>() ?? _counts,
      );
      toast(
        context,
        tr(
          context,
          status == 'approved' ? 'rt_approved_toast' : 'rt_hidden_toast',
        ),
      );
      reload();
      // The side menu's badge follows the decision at once
      if (mounted) unawaited(AppScope.read(context).refreshCounts());
    } on ApiException catch (e) {
      if (mounted) toast(context, e.message);
    } finally {
      if (mounted) setState(() => _busy.remove(id));
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: Text(tr(context, 'sec_ratings'))),
    body: PagedJsonList(
      path: '/ratings',
      query: {if (_tab != 'all') 'status': _tab},
      emptyIcon: Icons.star_outline,
      emptyText: tr(context, 'no_ratings'),
      emptyHint: tr(context, 'no_ratings_hint'),
      onLoaded: (body) => setState(
        () => _counts = (body['counts'] as Map?)?.cast<String, dynamic>() ?? {},
      ),
      header: Padding(
        padding: const EdgeInsets.only(bottom: 10),
        child: SingleChildScrollView(
          scrollDirection: Axis.horizontal,
          child: Row(
            children: [
              for (final tab in _tabs)
                Padding(
                  padding: const EdgeInsetsDirectional.only(end: 8),
                  child: ChoiceChip(
                    label: Text(
                      '${tr(context, 'rt_$tab')}${_counts[tab] != null ? ' (${_counts[tab]})' : ''}',
                      style: const TextStyle(fontSize: 15.5),
                    ),
                    selected: _tab == tab,
                    onSelected: (_) => setState(() => _tab = tab),
                  ),
                ),
            ],
          ),
        ),
      ),
      itemBuilder: (context, row, reload) {
        final id = (row['id'] as num).toInt();
        final stars = (row['stars'] as num?)?.toInt() ?? 0;
        final low = row['low'] == true;
        final status = (row['status'] as String?) ?? 'pending';
        final order = row['order'] as Map<String, dynamic>?;
        final reasons = ((row['reasons'] as List?) ?? []).join('، ');
        final comment = (row['comment'] as String?) ?? '';
        final at = DateTime.tryParse(row['created_at'] ?? '')?.toLocal();
        final busy = _busy.contains(id);
        final statusColor = switch (status) {
          'approved' => Brand.green,
          'hidden' => Brand.ash,
          _ => const Color(0xFFF2B43A),
        };

        return Card(
          margin: const EdgeInsets.only(bottom: 10),
          child: Padding(
            padding: const EdgeInsets.fromLTRB(14, 12, 14, 8),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Text(
                      '★' * stars + '☆' * (5 - stars),
                      style: TextStyle(
                        fontSize: 22,
                        color: low ? Brand.red : const Color(0xFFF2B43A),
                      ),
                    ),
                    const Spacer(),
                    Text(
                      '${day(at)} ${clock(at)}',
                      style: const TextStyle(color: Brand.ash, fontSize: 12),
                    ),
                  ],
                ),
                const SizedBox(height: 4),
                Chip2(tr(context, 'rt_st_$status'), color: statusColor),
                if (order != null)
                  Padding(
                    padding: const EdgeInsets.only(top: 6),
                    child: Text(
                      '#${order['number']} · ${order['customer_name'] ?? ''}',
                      style: const TextStyle(fontWeight: FontWeight.w700),
                    ),
                  ),
                if (reasons.isNotEmpty)
                  Padding(
                    padding: const EdgeInsets.only(top: 4),
                    child: Text(
                      reasons,
                      style: const TextStyle(color: Brand.ash),
                    ),
                  ),
                if (comment.isNotEmpty)
                  Padding(
                    padding: const EdgeInsets.only(top: 6),
                    child: Text(
                      comment,
                      style: const TextStyle(fontSize: 15.5),
                    ),
                  ),
                if (status != 'hidden')
                  Padding(
                    padding: const EdgeInsets.only(top: 6),
                    child: Text(
                      tr(
                        context,
                        'rt_public_as',
                      ).replaceAll('{name}', '${row['public_name'] ?? ''}'),
                      style: const TextStyle(color: Brand.ash, fontSize: 12.5),
                    ),
                  ),
                const SizedBox(height: 6),
                Row(
                  children: [
                    if (status != 'approved')
                      Expanded(
                        child: FilledButton.icon(
                          onPressed: busy
                              ? null
                              : () => _move(row, 'approved', reload),
                          style: FilledButton.styleFrom(
                            backgroundColor: Brand.green,
                            minimumSize: const Size.fromHeight(46),
                          ),
                          icon: const Icon(Icons.check_circle_outline),
                          label: Text(tr(context, 'rt_approve')),
                        ),
                      ),
                    if (status != 'approved' && status != 'hidden')
                      const SizedBox(width: 8),
                    if (status != 'hidden')
                      Expanded(
                        child: OutlinedButton.icon(
                          onPressed: busy
                              ? null
                              : () => _move(row, 'hidden', reload),
                          style: OutlinedButton.styleFrom(
                            minimumSize: const Size.fromHeight(46),
                          ),
                          icon: const Icon(Icons.visibility_off_outlined),
                          label: Text(tr(context, 'rt_hide')),
                        ),
                      ),
                  ],
                ),
              ],
            ),
          ),
        );
      },
    ),
  );
}
