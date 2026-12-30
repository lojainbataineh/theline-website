import 'dart:async';
import 'dart:typed_data';

import 'package:dio/dio.dart' show FormData, MultipartFile;
import 'package:material_ui/material_ui.dart';

import '../../api/api_client.dart';
import '../../l10n.dart';
import '../../state/app_state.dart';
import '../../theme.dart';
import '../../widgets/common.dart';
import '../../widgets/form_fields.dart';
import '../../widgets/list_states.dart';
import '../../widgets/photo_picker.dart';
import '../../widgets/powered_by.dart';
import 'content_screen.dart' show AdminCard;
import 'customers_screen.dart' show CustomerScreen;
import 'orders_screen.dart' show day;
import 'paged_list.dart';
import 'settings_screen.dart' show readPath;

/// "نقاط الولاء" (FEATURE-REVIEW item 13), for an owner with the "manage loyalty" permission: the rule card on top
/// (opens its form), then the rewards with their quick "active" switch, order arrows and a button to add one. The
/// server checks the permission on every request; the drawer only shows the section to holders.
class LoyaltyScreen extends StatefulWidget {
  const LoyaltyScreen({super.key});

  @override
  State<LoyaltyScreen> createState() => _LoyaltyScreenState();
}

class _LoyaltyScreenState extends State<LoyaltyScreen> {
  Map<String, dynamic>? _settings;
  List<Map<String, dynamic>>? _rewards;
  List<Map<String, dynamic>> _types = [];
  String? _error;
  bool _busy = false;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    final api = AppScope.read(context).api;
    try {
      final results = await Future.wait([api.getJson('/loyalty/settings'), api.getJson('/loyalty/rewards')]);
      if (!mounted) return;
      setState(() {
        _settings = results[0];
        _rewards = ((results[1]['data'] as List?) ?? []).map((r) => (r as Map).cast<String, dynamic>()).toList();
        _types = ((results[1]['types'] as List?) ?? []).map((t) => (t as Map).cast<String, dynamic>()).toList();
        _error = null;
      });
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    }
  }

  Future<void> _setActive(Map<String, dynamic> reward, bool active) async {
    setState(() => reward['active'] = active);
    try {
      await AppScope.read(context).api.sendJson('PUT', '/loyalty/rewards/${reward['id']}/active', {'active': active});
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() => reward['active'] = !active);
      toast(context, e.message);
    }
  }

  Future<void> _move(int from, int to) async {
    final rewards = _rewards!;
    setState(() {
      _busy = true;
      rewards.insert(to, rewards.removeAt(from));
    });
    try {
      await AppScope.read(context).api.sendJson('PUT', '/loyalty/rewards/order', {'ids': rewards.map((r) => r['id']).toList()});
    } on ApiException catch (e) {
      if (mounted) toast(context, e.message);
      await _load();
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _openRule() async {
    final saved = await Navigator.push<bool>(context, MaterialPageRoute(builder: (_) => LoyaltySettingsScreen(initial: _settings!)));
    if (saved == true) await _load();
  }

  Future<void> _openReward([Map<String, dynamic>? reward]) async {
    final saved = await Navigator.push<bool>(
      context,
      MaterialPageRoute(builder: (_) => RewardFormScreen(reward: reward, types: _types)),
    );
    if (saved == true) await _load();
  }

  @override
  Widget build(BuildContext context) {
    final settings = _settings;
    final rewards = _rewards;

    return Scaffold(
      appBar: AppBar(title: Text(tr(context, 'sec_loyalty'))),
      floatingActionButton: rewards == null
          ? null
          : FloatingActionButton.extended(onPressed: () => _openReward(), icon: const Icon(Icons.add), label: Text(tr(context, 'reward_add'))),
      body: RefreshIndicator(
        onRefresh: _load,
        child: ListView(
          padding: const EdgeInsets.fromLTRB(14, 10, 14, 96),
          children: [
            if (settings == null && _error != null)
              ErrorState(message: _error!, onRetry: _load)
            else if (settings == null)
              const SkeletonCards(count: 4)
            else ...[
              Card(
                child: InkWell(
                  borderRadius: BorderRadius.circular(16),
                  onTap: _openRule,
                  child: Padding(
                    padding: const EdgeInsets.all(16),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          children: [
                            Expanded(child: Text(tr(context, 'loyalty_rule'), style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w900))),
                            Chip2(
                              tr(context, readPath(settings['data'], 'loyalty.enabled') == true ? 'loyalty_on' : 'loyalty_off'),
                              color: readPath(settings['data'], 'loyalty.enabled') == true ? Brand.green : Brand.ash,
                            ),
                          ],
                        ),
                        const SizedBox(height: 8),
                        Text(
                          tr(context, 'loyalty_rule_line')
                              .replaceAll(':amount', '${readPath(settings['data'], 'loyalty.earn.amount')}')
                              .replaceAll(':points', '${readPath(settings['data'], 'loyalty.earn.points')}'),
                          style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w700),
                        ),
                        const SizedBox(height: 4),
                        Text('${settings['example'] ?? ''}', style: const TextStyle(color: Brand.ash)),
                        const SizedBox(height: 8),
                        Row(
                          children: [
                            Expanded(child: Text(tr(context, 'redeem_title'), style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800))),
                            Chip2(
                              tr(context, readPath(settings['data'], 'loyalty.redeem.enabled') == true ? 'loyalty_on' : 'loyalty_off'),
                              color: readPath(settings['data'], 'loyalty.redeem.enabled') == true ? Brand.green : Brand.ash,
                            ),
                          ],
                        ),
                        if (readPath(settings['data'], 'loyalty.redeem.enabled') == true)
                          Text(
                            tr(context, readPath(settings['data'], 'loyalty.redeem.mode') == 'steps' ? 'redeem_mode_steps' : 'redeem_mode_value'),
                            style: const TextStyle(color: Brand.ash),
                          ),
                        const SizedBox(height: 6),
                        Text(tr(context, 'tap_to_edit'), style: const TextStyle(color: Brand.orange, fontWeight: FontWeight.w700)),
                      ],
                    ),
                  ),
                ),
              ),
              const SizedBox(height: 10),
              AdminCard(
                icon: Icons.history,
                title: tr(context, 'loyalty_log'),
                onTap: () => Navigator.push(context, MaterialPageRoute<void>(builder: (_) => const LoyaltyLogScreen())),
              ),
              AdminCard(
                icon: Icons.tune,
                title: tr(context, 'redeem_log'),
                onTap: () => Navigator.push(context, MaterialPageRoute<void>(builder: (_) => const LoyaltySettingsLogScreen())),
              ),
              AdminCard(
                icon: Icons.people_alt_outlined,
                title: tr(context, 'loyalty_balances'),
                subtitle: tr(context, 'loyalty_balances_hint'),
                onTap: () => Navigator.push(context, MaterialPageRoute<void>(builder: (_) => const LoyaltyBalancesScreen())),
              ),
              Padding(
                padding: const EdgeInsets.fromLTRB(4, 18, 4, 8),
                child: Text(tr(context, 'rewards'), style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w900)),
              ),
              if (rewards!.isEmpty)
                EmptyState(icon: Icons.card_giftcard, text: tr(context, 'rewards_none'), hint: tr(context, 'rewards_none_hint'))
              else
                for (final (index, reward) in rewards.indexed)
                  Card(
                    margin: const EdgeInsets.only(bottom: 8),
                    child: ListTile(
                      contentPadding: const EdgeInsetsDirectional.only(start: 14, end: 4),
                      onTap: () => _openReward(reward),
                      leading: reward['image_url'] != null
                          ? ClipRRect(
                              borderRadius: BorderRadius.circular(10),
                              child: Image.network(reward['image_url'], width: 44, height: 44, fit: BoxFit.cover, errorBuilder: (_, _, _) => const Icon(Icons.card_giftcard)),
                            )
                          : const Icon(Icons.card_giftcard, color: Brand.orange),
                      title: Text('${reward['name_ar']}', style: const TextStyle(fontWeight: FontWeight.w800)),
                      subtitle: Text(
                        [
                          '${reward['points']} ${tr(context, 'points_word')}',
                          '${reward['type_label']}',
                          if (reward['ended'] == true) tr(context, 'reward_ended'),
                          if ((reward['times_used'] ?? 0) > 0) '${tr(context, 'reward_used')}: ${reward['times_used']}',
                        ].join(' · '),
                        style: const TextStyle(color: Brand.ash),
                      ),
                      trailing: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          if (rewards.length > 1)
                            IconButton(
                              tooltip: tr(context, 'move_up'),
                              onPressed: _busy || index == 0 ? null : () => _move(index, index - 1),
                              icon: const Icon(Icons.arrow_upward),
                            ),
                          Switch(value: reward['active'] == true, activeThumbColor: Brand.green, onChanged: (on) => _setActive(reward, on)),
                        ],
                      ),
                    ),
                  ),
              const PoweredBy(),
            ],
          ],
        ),
      ),
    );
  }
}

/// The points rule: on / off, "every [amount] JOD = [points] points" with the live example, and whether the delivery
/// fee counts. Every field of the web admin's page, one save button at the bottom.
class LoyaltySettingsScreen extends StatefulWidget {
  const LoyaltySettingsScreen({super.key, required this.initial});

  final Map<String, dynamic> initial;

  @override
  State<LoyaltySettingsScreen> createState() => _LoyaltySettingsScreenState();
}

class _LoyaltySettingsScreenState extends State<LoyaltySettingsScreen> {
  final _form = GlobalKey<FormState>();
  late bool _enabled = readPath(widget.initial['data'], 'loyalty.enabled') == true;
  late bool _includeDelivery = readPath(widget.initial['data'], 'loyalty.include_delivery') == true;
  late final _amount = TextEditingController(text: '${readPath(widget.initial['data'], 'loyalty.earn.amount') ?? 5}');
  late final _points = TextEditingController(text: '${readPath(widget.initial['data'], 'loyalty.earn.points') ?? 1}');
  late String _example = '${widget.initial['example'] ?? ''}';
  Timer? _debounce;
  bool _saving = false;

  // «تبديل النقاط»: points to a discount on the items (never cash), and the rewards switch
  dynamic _r(String path) => readPath(widget.initial['data'], 'loyalty.$path');
  late bool _rewardsOn = _r('rewards_enabled') != false;
  late bool _redeemOn = _r('redeem.enabled') == true;
  late String _mode = _r('redeem.mode') == 'steps' ? 'steps' : 'value';
  late final _valuePoints = TextEditingController(text: '${_r('redeem.value.points') ?? 1}');
  late final _valueJod = TextEditingController(text: '${_r('redeem.value.jod') ?? 0.25}');
  late final _minPoints = TextEditingController(text: _r('redeem.min_points') == null ? '' : '${_r('redeem.min_points')}');
  late final _maxShare = TextEditingController(text: _r('redeem.max_share') == null ? '' : '${_r('redeem.max_share')}');
  late final List<_Step> _steps = [
    for (final s in (_r('redeem.steps') as List? ?? const []))
      _Step.from((s as Map).cast<String, dynamic>()),
  ];
  late String _redeemExample = '${widget.initial['redeem_example'] ?? ''}';
  late List<Map<String, dynamic>> _costs = _costList(widget.initial['redeem_costs']);
  late String? _costWarn = widget.initial['redeem_warn'];
  Timer? _previewDebounce;

  static List<Map<String, dynamic>> _costList(dynamic raw) => [for (final c in (raw as List? ?? const [])) (c as Map).cast<String, dynamic>()];

  @override
  void dispose() {
    _debounce?.cancel();
    _previewDebounce?.cancel();
    _amount.dispose();
    _points.dispose();
    _valuePoints.dispose();
    _valueJod.dispose();
    _minPoints.dispose();
    _maxShare.dispose();
    for (final s in _steps) {
      s.dispose();
    }
    super.dispose();
  }

  List<Map<String, dynamic>> _stepsJson() => [for (final s in _steps) s.toJson()];

  /// The value way's example and what each way costs come from the site, so they count exactly as orders will.
  void _refreshPreview() {
    _previewDebounce?.cancel();
    _previewDebounce = Timer(const Duration(milliseconds: 450), () async {
      try {
        final body = await AppScope.read(context).api.sendJson('POST', '/loyalty/redeem-preview', {
          'earn_amount': _amount.text.trim(),
          'earn_points': _points.text.trim(),
          'mode': _mode,
          'value_points': _valuePoints.text.trim(),
          'value_jod': _valueJod.text.trim(),
          'steps': _stepsJson(),
        });
        final data = (body?['data'] as Map?)?.cast<String, dynamic>() ?? const {};
        if (mounted) {
          setState(() {
            _redeemExample = '${data['example'] ?? ''}';
            _costs = _costList(data['costs']);
            _costWarn = data['warn'];
          });
        }
      } on ApiException {
        // A help only; the save shows any real problem.
      }
    });
  }

  Future<void> _removeStep(int index) async {
    final sure = await showDialog<bool>(
      context: context,
      builder: (dialog) => AlertDialog(
        title: Text(tr(dialog, 'redeem_step_delete')),
        content: Text(tr(dialog, 'redeem_step_delete_ask')),
        actions: [
          TextButton(onPressed: () => Navigator.pop(dialog, false), child: Text(tr(dialog, 'cancel'))),
          FilledButton(
            style: FilledButton.styleFrom(backgroundColor: Brand.red),
            onPressed: () => Navigator.pop(dialog, true),
            child: Text(tr(dialog, 'delete')),
          ),
        ],
      ),
    );
    if (sure != true || !mounted) return;
    setState(() => _steps.removeAt(index).dispose());
    _refreshPreview();
  }

  /// The example comes from the site, so it counts exactly as orders will.
  void _refreshExample() {
    _refreshPreview();
    _debounce?.cancel();
    _debounce = Timer(const Duration(milliseconds: 400), () async {
      try {
        final body = await AppScope.read(context).api.getJson('/loyalty/example', query: {'amount': _amount.text.trim(), 'points': _points.text.trim()});
        if (mounted) setState(() => _example = '${body['data']?['text'] ?? ''}');
      } on ApiException {
        // The example is a help only; the save shows any real problem.
      }
    });
  }

  Future<void> _save() async {
    if (_saving || !(_form.currentState?.validate() ?? false)) return;
    if (_redeemOn && _mode == 'steps' && _steps.isEmpty) {
      toast(context, tr(context, 'redeem_steps_needed'));
      return;
    }
    setState(() => _saving = true);
    try {
      await AppScope.read(context).api.sendJson('PUT', '/loyalty/settings', {
        'loyalty': {
          'enabled': _enabled,
          'earn': {'amount': double.parse(_amount.text.trim()), 'points': int.parse(_points.text.trim())},
          'include_delivery': _includeDelivery,
          'rewards_enabled': _rewardsOn,
          'redeem': {
            'enabled': _redeemOn,
            'mode': _mode,
            // Both ways are sent, so switching keeps the other one's settings
            'value': {'points': int.parse(_valuePoints.text.trim()), 'jod': double.parse(_valueJod.text.trim())},
            'steps': _stepsJson(),
            'min_points': int.tryParse(_minPoints.text.trim()),
            'max_share': int.tryParse(_maxShare.text.trim()),
          },
        },
      });
      if (!mounted) return;
      toast(context, tr(context, 'saved'));
      Navigator.pop(context, true);
    } on ApiException catch (e) {
      if (mounted) toast(context, e.message);
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  String? _intIn(String? v, int min, int max, {bool optional = false}) {
    final t = (v ?? '').trim();
    if (optional && t.isEmpty) return null;
    final n = int.tryParse(t);
    return n == null || n < min || n > max ? tr(context, 'bad_number') : null;
  }

  String? _decIn(String? v, double min, double max) {
    final n = double.tryParse((v ?? '').trim());
    return n == null || n < min || n > max ? tr(context, 'bad_price') : null;
  }

  /// «تبديل النقاط», under the earning rule: the switch, the way as chips, only the chosen way's fields, the two
  /// optional limits and what it costs the shop (from the site).
  List<Widget> _redeemSection(BuildContext context) => [
    const SizedBox(height: 22),
    Text(tr(context, 'redeem_title'), style: const TextStyle(fontSize: 19, fontWeight: FontWeight.w900)),
    const SizedBox(height: 4),
    Text(tr(context, 'redeem_intro'), style: const TextStyle(color: Brand.ash)),
    const SizedBox(height: 8),
    Card(
      child: SwitchListTile(
        value: _redeemOn,
        activeThumbColor: Brand.green,
        onChanged: _saving ? null : (on) => setState(() => _redeemOn = on),
        title: Text(tr(context, 'redeem_enabled'), style: const TextStyle(fontSize: 16.5, fontWeight: FontWeight.w800)),
        subtitle: Text(tr(context, 'redeem_enabled_help'), style: const TextStyle(color: Brand.ash)),
      ),
    ),
    const SizedBox(height: 10),
    FieldLabel(tr(context, 'redeem_mode')),
    ChoiceChips<String>(
      choices: [('value', tr(context, 'redeem_mode_value')), ('steps', tr(context, 'redeem_mode_steps'))],
      value: _mode,
      enabled: !_saving,
      onChanged: (m) {
        setState(() => _mode = m);
        _refreshPreview();
      },
    ),
    Padding(
      padding: const EdgeInsetsDirectional.only(start: 4, top: 4, bottom: 14),
      child: Text(tr(context, 'redeem_mode_example'), style: const TextStyle(color: Brand.ash, fontSize: 13.5)),
    ),
    if (_mode == 'value') ...[
      BigField(
        label: tr(context, 'redeem_value_points'),
        controller: _valuePoints,
        number: true,
        example: tr(context, 'redeem_value_points_example'),
        enabled: !_saving,
        onChanged: (_) => _refreshPreview(),
        validator: (v) => _intIn(v, 1, 1000),
      ),
      BigField(
        label: tr(context, 'redeem_value_jod'),
        controller: _valueJod,
        number: true,
        decimal: true,
        suffix: tr(context, 'jod'),
        example: tr(context, 'redeem_value_jod_example'),
        enabled: !_saving,
        onChanged: (_) => _refreshPreview(),
        validator: (v) => _decIn(v, 0.001, 100),
      ),
      Card(
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(tr(context, 'redeem_example'), style: const TextStyle(fontWeight: FontWeight.w800)),
              const SizedBox(height: 6),
              Text(_redeemExample, style: const TextStyle(fontSize: 15.5)),
            ],
          ),
        ),
      ),
    ] else ...[
      if (_steps.isEmpty)
        Padding(
          padding: const EdgeInsets.symmetric(vertical: 8),
          child: Text(tr(context, 'redeem_steps_none'), style: const TextStyle(color: Brand.ash)),
        ),
      for (final (index, step) in _steps.indexed)
        Card(
          key: ObjectKey(step),
          margin: const EdgeInsets.only(bottom: 10),
          child: Padding(
            padding: const EdgeInsets.fromLTRB(14, 6, 6, 8),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Expanded(
                      child: Text('${tr(context, 'redeem_step')} ${index + 1}', style: const TextStyle(fontSize: 16.5, fontWeight: FontWeight.w900)),
                    ),
                    IconButton(
                      tooltip: tr(context, 'delete'),
                      onPressed: _saving ? null : () => _removeStep(index),
                      icon: const Icon(Icons.delete_outline, color: Brand.red),
                    ),
                  ],
                ),
                Padding(
                  padding: const EdgeInsetsDirectional.only(end: 8),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      BigField(
                        label: tr(context, 'redeem_step_points'),
                        controller: step.points,
                        number: true,
                        example: tr(context, 'redeem_step_points_example'),
                        enabled: !_saving,
                        onChanged: (_) => _refreshPreview(),
                        validator: (v) {
                          final bad = _intIn(v, 1, 100000);
                          if (bad != null) return bad;
                          final n = int.parse(v!.trim());
                          return _steps.where((o) => int.tryParse(o.points.text.trim()) == n).length > 1 ? tr(context, 'redeem_step_repeat') : null;
                        },
                      ),
                      FieldLabel(tr(context, 'redeem_step_kind')),
                      ChoiceChips<String>(
                        choices: [('amount', tr(context, 'redeem_kind_amount')), ('percent', tr(context, 'redeem_kind_percent'))],
                        value: step.kind,
                        enabled: !_saving,
                        onChanged: (k) {
                          setState(() => step.kind = k);
                          _refreshPreview();
                        },
                      ),
                      const SizedBox(height: 14),
                      if (step.kind == 'amount')
                        BigField(
                          label: tr(context, 'redeem_step_amount'),
                          controller: step.amount,
                          number: true,
                          decimal: true,
                          suffix: tr(context, 'jod'),
                          example: tr(context, 'redeem_step_amount_example'),
                          enabled: !_saving,
                          onChanged: (_) => _refreshPreview(),
                          validator: (v) => _decIn(v, 0.05, 1000),
                        )
                      else ...[
                        BigField(
                          label: tr(context, 'redeem_step_percent'),
                          controller: step.percent,
                          number: true,
                          suffix: '%',
                          example: tr(context, 'redeem_step_percent_example'),
                          enabled: !_saving,
                          onChanged: (_) => _refreshPreview(),
                          validator: (v) => _intIn(v, 1, 100),
                        ),
                        BigField(
                          label: tr(context, 'redeem_step_max'),
                          controller: step.max,
                          number: true,
                          decimal: true,
                          suffix: tr(context, 'jod'),
                          example: tr(context, 'redeem_step_max_example'),
                          enabled: !_saving,
                          onChanged: (_) => _refreshPreview(),
                          validator: (v) => _decIn(v, 0.05, 1000),
                        ),
                      ],
                    ],
                  ),
                ),
              ],
            ),
          ),
        ),
      OutlinedButton.icon(
        style: OutlinedButton.styleFrom(minimumSize: const Size.fromHeight(52)),
        onPressed: _saving ? null : () => setState(() => _steps.add(_Step.from(const {}))),
        icon: const Icon(Icons.add),
        label: Text(tr(context, 'redeem_step_add'), style: const TextStyle(fontSize: 16)),
      ),
      const SizedBox(height: 14),
    ],
    BigField(
      label: tr(context, 'redeem_min_points'),
      controller: _minPoints,
      number: true,
      example: tr(context, 'redeem_min_points_example'),
      enabled: !_saving,
      validator: (v) => _intIn(v, 1, 100000, optional: true),
    ),
    BigField(
      label: tr(context, 'redeem_max_share'),
      controller: _maxShare,
      number: true,
      suffix: '%',
      example: tr(context, 'redeem_max_share_example'),
      enabled: !_saving,
      validator: (v) => _intIn(v, 1, 100, optional: true),
    ),
    Card(
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(tr(context, 'redeem_cost'), style: const TextStyle(fontWeight: FontWeight.w800)),
            const SizedBox(height: 6),
            if (_costWarn != null)
              Padding(
                padding: const EdgeInsets.only(bottom: 6),
                child: Text('⚠️ $_costWarn', style: const TextStyle(color: Brand.red, fontWeight: FontWeight.w800)),
              ),
            if (_costs.isEmpty) const Text('—'),
            for (final c in _costs)
              Padding(
                padding: const EdgeInsets.symmetric(vertical: 2),
                child: Text(
                  _costs.length > 1 ? '${c['label']}: ${c['text']}' : '${c['text']}',
                  style: TextStyle(fontSize: 15, color: c['warn'] == true ? Brand.red : null),
                ),
              ),
          ],
        ),
      ),
    ),
  ];

  @override
  Widget build(BuildContext context) {
    final deliveryOn = widget.initial['delivery_enabled'] == true;

    return Scaffold(
      appBar: AppBar(title: Text(tr(context, 'loyalty_rule'))),
      bottomNavigationBar: _SaveBar(saving: _saving, onSave: _save),
      body: Form(
        key: _form,
        child: ListView(
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 24),
          children: [
            Text(tr(context, 'loyalty_intro'), style: const TextStyle(color: Brand.ash)),
            const SizedBox(height: 12),
            Card(
              child: SwitchListTile(
                value: _enabled,
                activeThumbColor: Brand.green,
                onChanged: _saving ? null : (on) => setState(() => _enabled = on),
                title: Text(tr(context, 'loyalty_enabled'), style: const TextStyle(fontSize: 16.5, fontWeight: FontWeight.w800)),
                subtitle: Text(tr(context, 'loyalty_enabled_help'), style: const TextStyle(color: Brand.ash)),
              ),
            ),
            const SizedBox(height: 14),
            BigField(
              label: tr(context, 'loyalty_amount'),
              controller: _amount,
              number: true,
              decimal: true,
              suffix: tr(context, 'jod'),
              example: tr(context, 'loyalty_amount_example'),
              enabled: !_saving,
              onChanged: (_) => _refreshExample(),
              validator: (v) {
                final n = double.tryParse((v ?? '').trim());
                return n == null || n < 0.1 || n > 1000 ? tr(context, 'loyalty_amount_bad') : null;
              },
            ),
            BigField(
              label: tr(context, 'loyalty_points'),
              controller: _points,
              number: true,
              example: tr(context, 'loyalty_points_example'),
              enabled: !_saving,
              onChanged: (_) => _refreshExample(),
              validator: (v) {
                final n = int.tryParse((v ?? '').trim());
                return n == null || n < 1 || n > 1000 ? tr(context, 'loyalty_points_bad') : null;
              },
            ),
            Card(
              child: Padding(
                padding: const EdgeInsets.all(14),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(tr(context, 'loyalty_example'), style: const TextStyle(fontWeight: FontWeight.w800)),
                    const SizedBox(height: 6),
                    Text(_example, style: const TextStyle(fontSize: 15.5)),
                  ],
                ),
              ),
            ),
            const SizedBox(height: 10),
            Card(
              child: SwitchListTile(
                value: _includeDelivery,
                onChanged: _saving ? null : (on) => setState(() => _includeDelivery = on),
                title: Text(tr(context, 'loyalty_delivery'), style: const TextStyle(fontSize: 16.5, fontWeight: FontWeight.w800)),
                subtitle: Text(tr(context, deliveryOn ? 'loyalty_delivery_help' : 'loyalty_delivery_off'), style: const TextStyle(color: Brand.ash)),
              ),
            ),
            ..._redeemSection(context),
            const SizedBox(height: 22),
            Text(tr(context, 'rewards'), style: const TextStyle(fontSize: 19, fontWeight: FontWeight.w900)),
            const SizedBox(height: 8),
            Card(
              child: SwitchListTile(
                value: _rewardsOn,
                activeThumbColor: Brand.green,
                onChanged: _saving ? null : (on) => setState(() => _rewardsOn = on),
                title: Text(tr(context, 'rewards_enabled'), style: const TextStyle(fontSize: 16.5, fontWeight: FontWeight.w800)),
                subtitle: Text(tr(context, 'rewards_enabled_help'), style: const TextStyle(color: Brand.ash)),
              ),
            ),
            const PoweredBy(),
          ],
        ),
      ),
    );
  }
}

/// Add a reward ([reward] null) or edit one: every field of the web admin's form, one section after another.
/// Delete only a reward never used (with a confirmation); a used one is stopped with its switch.
class RewardFormScreen extends StatefulWidget {
  const RewardFormScreen({super.key, this.reward, required this.types});

  final Map<String, dynamic>? reward;
  final List<Map<String, dynamic>> types;

  @override
  State<RewardFormScreen> createState() => _RewardFormScreenState();
}

class _RewardFormScreenState extends State<RewardFormScreen> {
  final _form = GlobalKey<FormState>();
  late Map<String, dynamic> _r = {...?widget.reward};
  late String _type = _r['type'] ?? 'discount';
  late final _points = TextEditingController(text: _r['points']?.toString() ?? '');
  late final _discount = TextEditingController(text: _r['discount_jod']?.toString() ?? '');
  late final _nameAr = TextEditingController(text: _r['name_ar'] ?? '');
  late final _nameEn = TextEditingController(text: _r['name_en'] ?? '');
  late final _textAr = TextEditingController(text: _r['text_ar'] ?? '');
  late final _textEn = TextEditingController(text: _r['text_en'] ?? '');
  late final _limit = TextEditingController(text: _r['per_customer_limit']?.toString() ?? '');
  late int? _productId = _r['product_id'];
  late String? _productName = _r['product_name'];
  late String? _endsOn = _r['ends_on'];
  late bool _active = _r['active'] ?? true;
  Uint8List? _photo;
  String _photoName = 'reward.jpg';
  bool _saving = false;

  @override
  void dispose() {
    for (final c in [_points, _discount, _nameAr, _nameEn, _textAr, _textEn, _limit]) {
      c.dispose();
    }
    super.dispose();
  }

  String? _text(TextEditingController c) => c.text.trim().isEmpty ? null : c.text.trim();

  Future<void> _pickProduct() async {
    final api = AppScope.read(context).api;
    final picked = await showModalBottomSheet<Map<String, dynamic>>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Brand.char2,
      builder: (sheet) => _ProductPicker(load: () => api.getJson('/loyalty/products')),
    );
    if (picked != null && mounted) {
      setState(() {
        _productId = picked['id'];
        _productName = picked['name'];
      });
    }
  }

  Future<void> _pickDate() async {
    final now = DateTime.now();
    final picked = await showDatePicker(
      context: context,
      firstDate: DateTime(now.year, now.month, now.day),
      lastDate: DateTime(now.year + 3),
      initialDate: DateTime.tryParse(_endsOn ?? '') ?? now,
    );
    if (picked != null && mounted) {
      setState(() => _endsOn = '${picked.year}-${picked.month.toString().padLeft(2, '0')}-${picked.day.toString().padLeft(2, '0')}');
    }
  }

  Future<void> _save() async {
    if (_saving || !(_form.currentState?.validate() ?? false)) return;
    if (_type == 'free_item' && _productId == null) {
      toast(context, tr(context, 'reward_product_needed'));
      return;
    }
    final api = AppScope.read(context).api;
    final fields = {
      'type': _type,
      'points': int.parse(_points.text.trim()),
      'name_ar': _nameAr.text.trim(),
      'name_en': _text(_nameEn),
      'text_ar': _text(_textAr),
      'text_en': _text(_textEn),
      'discount_jod': _type == 'discount' ? double.tryParse(_discount.text.trim()) : null,
      'product_id': _type == 'free_item' ? _productId : null,
      'ends_on': _endsOn,
      'per_customer_limit': int.tryParse(_limit.text.trim()),
      'active': _active,
    };
    setState(() => _saving = true);
    try {
      final id = _r['id'];
      final saved = await api.sendJson(id == null ? 'POST' : 'PATCH', id == null ? '/loyalty/rewards' : '/loyalty/rewards/$id', fields);
      // Kept, so saving again after a failed photo never adds the reward twice
      _r = (saved?['data'] as Map).cast<String, dynamic>();
      if (_photo != null) {
        await api.sendForm('/loyalty/rewards/${_r['id']}/image', FormData.fromMap({'image': MultipartFile.fromBytes(_photo!, filename: _photoName)}));
      }
      if (!mounted) return;
      toast(context, tr(context, 'saved'));
      Navigator.pop(context, true);
    } on ApiException catch (e) {
      if (mounted) toast(context, e.message);
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  Future<void> _delete() async {
    final sure = await showDialog<bool>(
      context: context,
      builder: (dialog) => AlertDialog(
        title: Text(tr(dialog, 'reward_delete_q')),
        content: Text('${_r['name_ar']}'),
        actions: [
          TextButton(onPressed: () => Navigator.pop(dialog, false), child: Text(tr(dialog, 'back'))),
          FilledButton(style: FilledButton.styleFrom(backgroundColor: Brand.red), onPressed: () => Navigator.pop(dialog, true), child: Text(tr(dialog, 'delete'))),
        ],
      ),
    );
    if (sure != true || !mounted) return;
    try {
      await AppScope.read(context).api.sendJson('DELETE', '/loyalty/rewards/${_r['id']}');
      if (mounted) Navigator.pop(context, true);
    } on ApiException catch (e) {
      if (mounted) toast(context, e.message);
    }
  }

  @override
  Widget build(BuildContext context) {
    final editing = _r['id'] != null;
    final image = _r['image_url'] as String?;

    return Scaffold(
      appBar: AppBar(
        title: Text(tr(context, editing ? 'reward_edit' : 'reward_add')),
        actions: [
          if (editing && _r['can_delete'] == true)
            IconButton(tooltip: tr(context, 'delete'), onPressed: _saving ? null : _delete, icon: const Icon(Icons.delete_outline)),
        ],
      ),
      bottomNavigationBar: _SaveBar(saving: _saving, onSave: _save),
      body: Form(
        key: _form,
        child: ListView(
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 24),
          children: [
            FieldLabel(tr(context, 'reward_type')),
            ChoiceChips<String>(
              choices: [for (final t in widget.types) (t['value'] as String, t['label'] as String)],
              value: _type,
              enabled: !_saving,
              onChanged: (t) => setState(() => _type = t),
            ),
            Padding(
              padding: const EdgeInsetsDirectional.only(start: 4, top: 4, bottom: 16),
              child: Text(tr(context, 'reward_type_example'), style: const TextStyle(color: Brand.ash, fontSize: 13.5)),
            ),
            BigField(
              label: tr(context, 'reward_points'),
              controller: _points,
              number: true,
              example: tr(context, 'reward_points_example'),
              enabled: !_saving,
              validator: (v) {
                final n = int.tryParse((v ?? '').trim());
                return n == null || n < 1 || n > 100000 ? tr(context, 'bad_number') : null;
              },
            ),
            if (_type == 'discount')
              BigField(
                label: tr(context, 'reward_discount'),
                controller: _discount,
                number: true,
                decimal: true,
                suffix: tr(context, 'jod'),
                example: tr(context, 'reward_discount_example'),
                enabled: !_saving,
                validator: (v) {
                  final n = double.tryParse((v ?? '').trim());
                  return n == null || n < 0.05 || n > 1000 ? tr(context, 'bad_price') : null;
                },
              ),
            if (_type == 'free_item') ...[
              FieldLabel(tr(context, 'reward_product')),
              OutlinedButton.icon(
                style: OutlinedButton.styleFrom(minimumSize: const Size.fromHeight(54), alignment: AlignmentDirectional.centerStart),
                onPressed: _saving ? null : _pickProduct,
                icon: const Icon(Icons.local_cafe_outlined),
                label: Text(_productName ?? tr(context, 'reward_product_pick'), style: const TextStyle(fontSize: 16)),
              ),
              Padding(
                padding: const EdgeInsetsDirectional.only(start: 4, top: 4, bottom: 16),
                child: Text(tr(context, 'reward_product_example'), style: const TextStyle(color: Brand.ash, fontSize: 13.5)),
              ),
            ],
            BigField(
              label: tr(context, 'name_ar'),
              controller: _nameAr,
              maxLength: 80,
              example: tr(context, 'reward_name_ar_example'),
              enabled: !_saving,
              validator: (v) => (v ?? '').trim().isEmpty ? tr(context, 'required_field') : null,
            ),
            BigField(label: tr(context, 'name_en'), controller: _nameEn, maxLength: 80, ltr: true, example: 'Free coffee', enabled: !_saving),
            BigField(label: tr(context, 'reward_text_ar'), controller: _textAr, maxLength: 300, lines: 2, example: tr(context, 'reward_text_ar_example'), enabled: !_saving),
            BigField(label: tr(context, 'reward_text_en'), controller: _textEn, maxLength: 300, lines: 2, ltr: true, example: 'Any coffee from the menu, on us', enabled: !_saving),
            FieldLabel(tr(context, 'reward_ends')),
            Row(
              children: [
                Expanded(
                  child: OutlinedButton.icon(
                    style: OutlinedButton.styleFrom(minimumSize: const Size.fromHeight(54)),
                    onPressed: _saving ? null : _pickDate,
                    icon: const Icon(Icons.event),
                    label: Text(_endsOn ?? tr(context, 'reward_no_end'), style: const TextStyle(fontSize: 16)),
                  ),
                ),
                if (_endsOn != null)
                  IconButton(tooltip: tr(context, 'clear'), onPressed: _saving ? null : () => setState(() => _endsOn = null), icon: const Icon(Icons.close)),
              ],
            ),
            Padding(
              padding: const EdgeInsetsDirectional.only(start: 4, top: 4, bottom: 16),
              child: Text(tr(context, 'reward_ends_example'), style: const TextStyle(color: Brand.ash, fontSize: 13.5)),
            ),
            BigField(
              label: tr(context, 'reward_limit'),
              controller: _limit,
              number: true,
              example: tr(context, 'reward_limit_example'),
              enabled: !_saving,
              validator: (v) {
                if ((v ?? '').trim().isEmpty) return null;
                final n = int.tryParse(v!.trim());
                return n == null || n < 1 || n > 1000 ? tr(context, 'bad_number') : null;
              },
            ),
            FieldLabel(tr(context, 'reward_photo')),
            Row(
              children: [
                ClipRRect(
                  borderRadius: BorderRadius.circular(12),
                  child: SizedBox(
                    width: 72,
                    height: 72,
                    child: _photo != null
                        ? Image.memory(_photo!, fit: BoxFit.cover)
                        : image != null
                        ? Image.network(image, fit: BoxFit.cover, errorBuilder: (_, _, _) => const ColoredBox(color: Brand.char2))
                        : const ColoredBox(color: Brand.char2, child: Icon(Icons.card_giftcard, color: Brand.ash)),
                  ),
                ),
                const SizedBox(width: 12),
                TextButton.icon(
                  onPressed: _saving
                      ? null
                      : () async {
                          final picked = await pickPhoto(context, maxWidth: 640);
                          if (picked != null && mounted) {
                            setState(() {
                              _photo = picked.bytes;
                              _photoName = picked.name;
                            });
                          }
                        },
                  icon: const Icon(Icons.photo_library_outlined),
                  label: Text(tr(context, _photo != null || image != null ? 'change_photo' : 'choose_photo')),
                ),
              ],
            ),
            Padding(
              padding: const EdgeInsetsDirectional.only(start: 4, top: 4, bottom: 12),
              child: Text(tr(context, 'reward_photo_example'), style: const TextStyle(color: Brand.ash, fontSize: 13.5)),
            ),
            Card(
              child: SwitchListTile(
                value: _active,
                activeThumbColor: Brand.green,
                onChanged: _saving ? null : (on) => setState(() => _active = on),
                title: Text(tr(context, 'reward_active'), style: const TextStyle(fontSize: 16.5, fontWeight: FontWeight.w800)),
                subtitle: Text(tr(context, 'reward_active_help'), style: const TextStyle(color: Brand.ash)),
              ),
            ),
            const PoweredBy(),
          ],
        ),
      ),
    );
  }
}

/// Items a free item may be: available and listed on the menu, with a search box (no dropdown).
class _ProductPicker extends StatefulWidget {
  const _ProductPicker({required this.load});

  final Future<Map<String, dynamic>> Function() load;

  @override
  State<_ProductPicker> createState() => _ProductPickerState();
}

class _ProductPickerState extends State<_ProductPicker> {
  List<Map<String, dynamic>>? _items;
  String? _error;
  String _search = '';

  @override
  void initState() {
    super.initState();
    _fetch();
  }

  Future<void> _fetch() async {
    try {
      final body = await widget.load();
      if (mounted) setState(() => _items = ((body['data'] as List?) ?? []).map((p) => (p as Map).cast<String, dynamic>()).toList());
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    }
  }

  @override
  Widget build(BuildContext context) {
    final items = _items?.where((p) => '${p['name']}'.contains(_search.trim())).toList();

    return SafeArea(
      child: SizedBox(
        height: MediaQuery.of(context).size.height * .8,
        child: Column(
          children: [
            Padding(
              padding: const EdgeInsets.all(14),
              child: TextField(
                autofocus: false,
                decoration: InputDecoration(prefixIcon: const Icon(Icons.search), hintText: tr(context, 'search_products')),
                onChanged: (v) => setState(() => _search = v),
              ),
            ),
            Expanded(
              child: _error != null
                  ? ErrorState(message: _error!, onRetry: _fetch)
                  : items == null
                  ? const Padding(padding: EdgeInsets.all(14), child: SkeletonCards(count: 5, height: 56))
                  : items.isEmpty
                  ? EmptyState(icon: Icons.search_off, text: tr(context, 'no_products'))
                  : ListView(
                      children: [
                        for (final p in items)
                          ListTile(
                            title: Text('${p['name']}', style: const TextStyle(fontSize: 16)),
                            trailing: Text(money(context, (p['price'] as num? ?? 0).toDouble()), style: const TextStyle(color: Brand.ash)),
                            onTap: () => Navigator.pop(context, p),
                          ),
                      ],
                    ),
            ),
          ],
        ),
      ),
    );
  }
}

/// One «خصم عند عدد نقاط» step being edited: its points, a fixed amount or a percentage with its largest discount.
class _Step {
  _Step.from(Map<String, dynamic> json)
    : points = TextEditingController(text: json['points'] == null ? '' : '${json['points']}'),
      kind = json['kind'] == 'percent' ? 'percent' : 'amount',
      amount = TextEditingController(text: json['amount'] == null ? '' : '${json['amount']}'),
      percent = TextEditingController(text: json['percent'] == null ? '' : '${json['percent']}'),
      max = TextEditingController(text: json['max'] == null ? '' : '${json['max']}');

  final TextEditingController points;
  String kind;
  final TextEditingController amount;
  final TextEditingController percent;
  final TextEditingController max;

  Map<String, dynamic> toJson() => {
    'points': int.tryParse(points.text.trim()),
    'kind': kind,
    'amount': kind == 'amount' ? double.tryParse(amount.text.trim()) : null,
    'percent': kind == 'percent' ? int.tryParse(percent.text.trim()) : null,
    'max': kind == 'percent' ? double.tryParse(max.text.trim()) : null,
  };

  void dispose() {
    points.dispose();
    amount.dispose();
    percent.dispose();
    max.dispose();
  }
}

class _SaveBar extends StatelessWidget {
  const _SaveBar({required this.saving, required this.onSave});

  final bool saving;
  final VoidCallback onSave;

  @override
  Widget build(BuildContext context) => SafeArea(
    child: Padding(
      padding: const EdgeInsets.fromLTRB(16, 8, 16, 12),
      child: FilledButton(
        onPressed: saving ? null : onSave,
        style: FilledButton.styleFrom(minimumSize: const Size.fromHeight(56)),
        child: saving
            ? const SizedBox(width: 22, height: 22, child: CircularProgressIndicator(strokeWidth: 2.5))
            : Text(tr(context, 'save'), style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800)),
      ),
    ),
  );
}

/// A customer's points on their page: balance, pending, history, and "change points" for the permission holder.
class CustomerPoints extends StatefulWidget {
  const CustomerPoints({super.key, required this.customerId});

  final int customerId;

  @override
  State<CustomerPoints> createState() => _CustomerPointsState();
}

class _CustomerPointsState extends State<CustomerPoints> {
  Map<String, dynamic>? _data;
  String? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    try {
      final body = await AppScope.read(context).api.getJson('/customers/${widget.customerId}/loyalty');
      if (mounted) setState(() => _data = (body['data'] as Map).cast<String, dynamic>());
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    }
  }

  Future<void> _adjust() async {
    final changed = await Navigator.push<bool>(context, MaterialPageRoute(builder: (_) => AdjustPointsScreen(customerId: widget.customerId, balance: _data?['balance'] ?? 0)));
    if (changed == true) await _load();
  }

  @override
  Widget build(BuildContext context) {
    final data = _data;
    if (data == null) {
      return _error != null ? ErrorState(message: _error!, onRetry: _load) : const SkeletonCards(count: 1, height: 90);
    }
    final history = ((data['history'] as List?) ?? []).map((h) => (h as Map).cast<String, dynamic>()).toList();

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(tr(context, 'sec_loyalty'), style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w900)),
            const SizedBox(height: 6),
            Text('${tr(context, 'points_balance')}: ${data['balance']} ${tr(context, 'points_word')}', style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: Brand.orange)),
            Text('${tr(context, 'points_pending')}: ${data['pending']} ${tr(context, 'points_word')}', style: const TextStyle(color: Brand.ash)),
            if (data['can_adjust'] == true) ...[
              const SizedBox(height: 8),
              OutlinedButton.icon(onPressed: _adjust, icon: const Icon(Icons.exposure), label: Text(tr(context, 'points_adjust'))),
            ],
            if (history.isNotEmpty) const Divider(),
            for (final h in history.take(20))
              Padding(
                padding: const EdgeInsets.symmetric(vertical: 4),
                child: Row(
                  children: [
                    Expanded(
                      child: Text(
                        [
                          '${h['type_label']}',
                          if (h['order_number'] != null) '#${h['order_number']}',
                          if (h['reason'] != null) '${h['reason']}',
                          if (h['by'] != null) '${h['by']}',
                        ].join(' · '),
                      ),
                    ),
                    Text(
                      '${(h['points'] ?? 0) > 0 ? '+' : ''}${h['points']}',
                      style: TextStyle(fontWeight: FontWeight.w900, color: (h['points'] ?? 0) < 0 ? Brand.red : Brand.green),
                    ),
                  ],
                ),
              ),
          ],
        ),
      ),
    );
  }
}

/// A manual change: points (+ or −) and a required reason. The key is made once per form, so a retry or a double tap
/// counts once on the server.
class AdjustPointsScreen extends StatefulWidget {
  const AdjustPointsScreen({super.key, required this.customerId, required this.balance});

  final int customerId;
  final int balance;

  @override
  State<AdjustPointsScreen> createState() => _AdjustPointsScreenState();
}

class _AdjustPointsScreenState extends State<AdjustPointsScreen> {
  final _form = GlobalKey<FormState>();
  final _points = TextEditingController();
  final _reason = TextEditingController();
  final _key = newRequestKey();
  bool _saving = false;

  @override
  void dispose() {
    _points.dispose();
    _reason.dispose();
    super.dispose();
  }

  Future<void> _save() async {
    if (_saving || !(_form.currentState?.validate() ?? false)) return;
    setState(() => _saving = true);
    try {
      await AppScope.read(context).api.sendJson('POST', '/customers/${widget.customerId}/loyalty/adjust', {
        'points': int.parse(_points.text.trim()),
        'reason': _reason.text.trim(),
        'key': _key,
      });
      if (!mounted) return;
      toast(context, tr(context, 'saved'));
      Navigator.pop(context, true);
    } on ApiException catch (e) {
      if (mounted) toast(context, e.message);
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: Text(tr(context, 'points_adjust'))),
    bottomNavigationBar: _SaveBar(saving: _saving, onSave: _save),
    body: Form(
      key: _form,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(16, 12, 16, 24),
        children: [
          Text('${tr(context, 'points_balance')}: ${widget.balance} ${tr(context, 'points_word')}', style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
          const SizedBox(height: 14),
          BigField(
            label: tr(context, 'points_change'),
            controller: _points,
            number: true,
            signed: true,
            example: tr(context, 'points_change_example'),
            enabled: !_saving,
            validator: (v) {
              final n = int.tryParse((v ?? '').trim());
              if (n == null || n == 0) return tr(context, 'bad_number');
              return n < 0 && widget.balance + n < 0 ? tr(context, 'points_below_zero') : null;
            },
          ),
          BigField(
            label: tr(context, 'points_reason'),
            controller: _reason,
            lines: 3,
            maxLength: 300,
            example: tr(context, 'points_reason_example'),
            enabled: !_saving,
            validator: (v) => (v ?? '').trim().isEmpty ? tr(context, 'required_field') : null,
          ),
          const PoweredBy(),
        ],
      ),
    ),
  );
}

/// «سجل التعديلات»: every manual change of points, newest first: the customer, + or − points, the reason, who and when.
class LoyaltyLogScreen extends StatelessWidget {
  const LoyaltyLogScreen({super.key});

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: Text(tr(context, 'loyalty_log'))),
    body: PagedJsonList(
      path: '/loyalty/adjustments',
      emptyIcon: Icons.history,
      emptyText: tr(context, 'loyalty_log_none'),
      itemBuilder: (context, row, _) {
        final points = (row['points'] as num?)?.toInt() ?? 0;
        final customer = row['customer'] as Map<String, dynamic>?;
        final at = DateTime.tryParse(row['at'] ?? '')?.toLocal();

        return Card(
          margin: const EdgeInsets.only(bottom: 8),
          child: ListTile(
            onTap: customer == null
                ? null
                : () => Navigator.push(context, MaterialPageRoute<void>(builder: (_) => CustomerScreen(id: (customer['id'] as num).toInt()))),
            title: Text('${customer?['name'] ?? ''}', style: const TextStyle(fontWeight: FontWeight.w800)),
            subtitle: Text(
              [if (row['reason'] != null) row['reason'], [if (row['by'] != null) row['by'], '${day(at)} ${clock(at)}'].join(' · ')].join('\n'),
              style: const TextStyle(color: Brand.ash),
            ),
            trailing: Text(
              points > 0 ? '+$points' : '$points',
              textDirection: TextDirection.ltr,
              style: TextStyle(fontSize: 18, fontWeight: FontWeight.w900, color: points > 0 ? Brand.green : Brand.red),
            ),
          ),
        );
      },
    ),
  );
}

/// Changes of the loyalty settings (who, when, from the web admin or the app, and each value from → to).
class LoyaltySettingsLogScreen extends StatefulWidget {
  const LoyaltySettingsLogScreen({super.key});

  @override
  State<LoyaltySettingsLogScreen> createState() => _LoyaltySettingsLogScreenState();
}

class _LoyaltySettingsLogScreenState extends State<LoyaltySettingsLogScreen> {
  List<Map<String, dynamic>>? _rows;
  String? _error;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => _load());
  }

  Future<void> _load() async {
    setState(() => _error = null);
    try {
      final body = await AppScope.read(context).api.getJson('/loyalty/adjustments');
      if (mounted) setState(() => _rows = [for (final r in (body['setting_changes'] as List? ?? const [])) (r as Map).cast<String, dynamic>()]);
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    }
  }

  @override
  Widget build(BuildContext context) {
    final rows = _rows;

    return Scaffold(
      appBar: AppBar(title: Text(tr(context, 'redeem_log'))),
      body: RefreshIndicator(
        onRefresh: _load,
        child: ListView(
          padding: const EdgeInsets.fromLTRB(14, 10, 14, 24),
          children: [
            if (rows == null && _error != null)
              ErrorState(message: _error!, onRetry: _load)
            else if (rows == null)
              const SkeletonCards(count: 4)
            else if (rows.isEmpty)
              EmptyState(icon: Icons.tune, text: tr(context, 'redeem_log_none'))
            else
              for (final row in rows)
                Card(
                  margin: const EdgeInsets.only(bottom: 8),
                  child: ListTile(
                    title: Text(
                      [row['by'] ?? '—', tr(context, row['source'] == 'app' ? 'redeem_log_app' : 'redeem_log_admin')].join(' · '),
                      style: const TextStyle(fontWeight: FontWeight.w800),
                    ),
                    subtitle: Text(
                      [
                        dateTime(DateTime.tryParse(row['at'] ?? '')?.toLocal()),
                        for (final c in (row['changes'] as List? ?? const [])) '${c['key']}: ${c['from']} → ${c['to']}',
                      ].join('\n'),
                      style: const TextStyle(color: Brand.ash),
                    ),
                  ),
                ),
            const PoweredBy(),
          ],
        ),
      ),
    );
  }
}

/// «نقاط ولاء العملاء»: every customer with points and their balance, highest first, with a name or phone search.
/// A tap opens the customer's page: the balance, the record and «تعديل النقاط».
class LoyaltyBalancesScreen extends StatefulWidget {
  const LoyaltyBalancesScreen({super.key});

  @override
  State<LoyaltyBalancesScreen> createState() => _LoyaltyBalancesScreenState();
}

class _LoyaltyBalancesScreenState extends State<LoyaltyBalancesScreen> {
  final _search = TextEditingController();
  Timer? _debounce;
  String _query = '';

  @override
  void dispose() {
    _debounce?.cancel();
    _search.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: Text(tr(context, 'loyalty_balances'))),
    body: PagedJsonList(
      path: '/loyalty/balances',
      query: {if (_query.isNotEmpty) 'q': _query},
      emptyIcon: Icons.stars_outlined,
      emptyText: tr(context, 'loyalty_balances_none'),
      header: Padding(
        padding: const EdgeInsets.only(bottom: 10),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(tr(context, 'loyalty_balances_hint'), style: const TextStyle(color: Brand.ash)),
            const SizedBox(height: 8),
            TextField(
              controller: _search,
              textInputAction: TextInputAction.search,
              decoration: InputDecoration(prefixIcon: const Icon(Icons.search), hintText: tr(context, 'search_customer')),
              onChanged: (v) {
                _debounce?.cancel();
                _debounce = Timer(const Duration(milliseconds: 350), () {
                  if (mounted) setState(() => _query = v.trim());
                });
              },
            ),
          ],
        ),
      ),
      itemBuilder: (context, row, reload) => Card(
        margin: const EdgeInsets.only(bottom: 8),
        child: ListTile(
          onTap: () async {
            await Navigator.push(context, MaterialPageRoute<void>(builder: (_) => CustomerScreen(id: (row['id'] as num).toInt())));
            reload();
          },
          leading: const Icon(Icons.person_outline, color: Brand.orange),
          title: Text('${row['name']}', style: const TextStyle(fontWeight: FontWeight.w800)),
          subtitle: Text('${row['phone'] ?? ''}', textDirection: TextDirection.ltr, textAlign: TextAlign.start, style: const TextStyle(color: Brand.ash)),
          trailing: Text('${row['balance']} ${tr(context, 'points_word')}', style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w900, color: Brand.orange)),
        ),
      ),
    ),
  );
}
