import 'package:material_ui/material_ui.dart';

import '../admin_panel_screen.dart';

import '../../api/api_client.dart';
import '../../api/models.dart';
import '../../l10n.dart';
import '../../state/app_state.dart';
import '../../theme.dart';
import '../../widgets/list_states.dart';
import '../admin_tab.dart';
import '../../widgets/powered_by.dart';

/// The owner's reports: today and the last 30 days, the top products and sales day by day
/// (the same numbers as the web admin's dashboard and reports page).
class ReportsScreen extends StatefulWidget {
  const ReportsScreen({super.key});

  @override
  State<ReportsScreen> createState() => _ReportsScreenState();
}

class _ReportsScreenState extends State<ReportsScreen> {
  SalesSummary? _summary;
  List<({String date, double sales})> _daily = [];
  String? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    try {
      final body = await AppScope.read(context).api.getJson('/reports/summary');
      if (mounted) {
        setState(() {
          _summary = SalesSummary.fromJson(body);
          _daily = ((body['daily'] as List?) ?? [])
              .map((d) => (date: d['date'] as String, sales: (d['sales'] as num).toDouble()))
              .toList()
              .reversed
              .toList();
          _error = null;
        });
      }
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    }
  }

  @override
  Widget build(BuildContext context) {
    final summary = _summary;
    final best = _daily.fold<double>(0, (max, d) => d.sales > max ? d.sales : max);

    return Scaffold(
      appBar: AppBar(title: Text(tr(context, 'sec_reports'))),
      body: summary == null
          ? (_error != null ? ErrorState(message: _error!, onRetry: _load) : const Center(child: CircularProgressIndicator()))
          : RefreshIndicator(
              onRefresh: _load,
              child: ListView(
                padding: const EdgeInsets.all(14),
                children: [
                  SummaryView(summary),
                  const SizedBox(height: 10),
                  Card(
                    child: Padding(
                      padding: const EdgeInsets.fromLTRB(14, 12, 14, 8),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.stretch,
                        children: [
                          Text(tr(context, 'daily_sales'), style: const TextStyle(color: Brand.ash)),
                          const SizedBox(height: 8),
                          for (final d in _daily)
                            Padding(
                              padding: const EdgeInsets.only(bottom: 6),
                              child: Row(
                                children: [
                                  SizedBox(
                                    width: 52,
                                    child: Text(d.date.substring(5), style: const TextStyle(color: Brand.ash, fontSize: 13)),
                                  ),
                                  Expanded(
                                    child: ClipRRect(
                                      borderRadius: BorderRadius.circular(4),
                                      child: LinearProgressIndicator(
                                        value: best == 0 ? 0 : d.sales / best,
                                        minHeight: 10,
                                        color: Brand.orange,
                                        backgroundColor: Brand.char2,
                                      ),
                                    ),
                                  ),
                                  SizedBox(
                                    width: 78,
                                    child: Text(money(context, d.sales), textAlign: TextAlign.end, style: const TextStyle(fontSize: 13)),
                                  ),
                                ],
                              ),
                            ),
                        ],
                      ),
                    ),
                  ),
                  const SizedBox(height: 14),
                  // The web admin's reports page (every report and period), in the in-app web admin
                  OutlinedButton.icon(
                    onPressed: () => Navigator.push(context, MaterialPageRoute<void>(builder: (_) => const AdminPanelScreen(startPath: '/admin/reports'))),
                    style: OutlinedButton.styleFrom(minimumSize: const Size.fromHeight(56), foregroundColor: Brand.cream, side: const BorderSide(color: Brand.cream, width: 1.5)),
                    icon: const Icon(Icons.open_in_new),
                    label: Text(tr(context, 'all_reports_site'), style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800)),
                  ),
                  const PoweredBy(),
                ],
              ),
            ),
    );
  }
}
