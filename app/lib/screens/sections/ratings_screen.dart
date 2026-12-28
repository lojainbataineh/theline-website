import 'package:material_ui/material_ui.dart';

import '../../l10n.dart';
import '../../theme.dart';
import '../../widgets/common.dart';
import 'orders_screen.dart';
import 'paged_list.dart';

/// Customers' ratings of their completed orders (FEATURE-REVIEW item 4), newest first. The last 30 days' average on
/// top; 1 and 2 stars marked red, with a filter for them. Read only; ratings are never shown on the site.
class RatingsScreen extends StatefulWidget {
  const RatingsScreen({super.key});

  @override
  State<RatingsScreen> createState() => _RatingsScreenState();
}

class _RatingsScreenState extends State<RatingsScreen> {
  bool _lowOnly = false;
  Map<String, dynamic>? _summary;

  @override
  Widget build(BuildContext context) {
    final avg = _summary?['average'];

    return Scaffold(
      appBar: AppBar(title: Text(tr(context, 'sec_ratings'))),
      body: PagedJsonList(
        path: '/ratings',
        query: {if (_lowOnly) 'low': 1},
        emptyIcon: Icons.star_outline,
        emptyText: tr(context, 'no_ratings'),
        onLoaded: (body) => setState(() => _summary = body['last_30_days'] as Map<String, dynamic>?),
        header: Padding(
          padding: const EdgeInsets.only(bottom: 8),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              if (_summary != null)
                Card(
                  child: Padding(
                    padding: const EdgeInsets.all(14),
                    child: Text(
                      avg == null
                          ? tr(context, 'ratings_none_30')
                          : '${tr(context, 'ratings_avg_30')}: $avg ★  ·  ${_summary!['count']}  ·  ${tr(context, 'ratings_low')}: ${_summary!['low']}',
                      style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w700),
                    ),
                  ),
                ),
              const SizedBox(height: 6),
              Row(
                children: [
                  ChoiceChip(label: Text(tr(context, 'all')), selected: !_lowOnly, onSelected: (_) => setState(() => _lowOnly = false)),
                  const SizedBox(width: 6),
                  ChoiceChip(label: Text(tr(context, 'ratings_low')), selected: _lowOnly, onSelected: (_) => setState(() => _lowOnly = true)),
                ],
              ),
            ],
          ),
        ),
        itemBuilder: (context, row, _) {
          final stars = (row['stars'] as num?)?.toInt() ?? 0;
          final low = row['low'] == true;
          final order = row['order'] as Map<String, dynamic>?;
          final reasons = ((row['reasons'] as List?) ?? []).join('، ');
          final comment = (row['comment'] as String?) ?? '';
          final at = DateTime.tryParse(row['created_at'] ?? '')?.toLocal();

          return Card(
            margin: const EdgeInsets.only(bottom: 8),
            child: Padding(
              padding: const EdgeInsets.all(14),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Text(
                        '★' * stars + '☆' * (5 - stars),
                        style: TextStyle(fontSize: 22, color: low ? Brand.red : const Color(0xFFF2B43A)),
                      ),
                      const Spacer(),
                      Text('${day(at)} ${clock(at)}', style: const TextStyle(color: Brand.ash, fontSize: 12)),
                    ],
                  ),
                  if (order != null)
                    Padding(
                      padding: const EdgeInsets.only(top: 4),
                      child: Text('#${order['number']} · ${order['customer_name'] ?? ''}', style: const TextStyle(fontWeight: FontWeight.w700)),
                    ),
                  if (reasons.isNotEmpty) Padding(padding: const EdgeInsets.only(top: 4), child: Text(reasons, style: const TextStyle(color: Brand.ash))),
                  if (comment.isNotEmpty) Padding(padding: const EdgeInsets.only(top: 6), child: Text(comment, style: const TextStyle(fontSize: 15))),
                ],
              ),
            ),
          );
        },
      ),
    );
  }
}
