import 'dart:async';

import 'package:material_ui/material_ui.dart';

import '../api/models.dart';
import '../l10n.dart';
import '../state/app_state.dart';
import '../theme.dart';
import 'common.dart';

/// The shop status on top of the live screen: green open, amber busy with the extra wait and time left, red paused.
/// «تغيير» opens the picker. It follows the live refresh, so a change on another device shows here within seconds.
class ShopStatusBar extends StatefulWidget {
  const ShopStatusBar({super.key});

  static const amber = Color(0xFFF2B43A);

  static Color colorOf(ShopStatus status) => status.isPaused || status.closedByHours ? Brand.red : (status.isBusy ? amber : Brand.green);

  @override
  State<ShopStatusBar> createState() => _ShopStatusBarState();
}

class _ShopStatusBarState extends State<ShopStatusBar> {
  Timer? _tick;

  @override
  void initState() {
    super.initState();
    // Keeps "minutes left" current between live refreshes.
    _tick = Timer.periodic(const Duration(seconds: 20), (_) {
      if (mounted) setState(() {});
    });
  }

  @override
  void dispose() {
    _tick?.cancel();
    super.dispose();
  }

  Future<void> _change() async {
    final state = AppScope.read(context);
    final current = state.live?.shopStatus;
    if (current == null) return;
    final error = await showModalBottomSheet<String?>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Brand.char,
      builder: (_) => _StatusSheet(current: current),
    );
    if (error != null && mounted) toast(context, error);
  }

  @override
  Widget build(BuildContext context) {
    final state = AppScope.of(context);
    final status = state.live?.shopStatus ?? const ShopStatus(status: 'open');
    final color = ShopStatusBar.colorOf(status);
    final left = status.minutesLeft();
    // The team's pause wins; otherwise the working hours may close the shop (protocol Step 10, item 10)
    final byHours = !status.isPaused && status.closedByHours;
    final label = byHours
        ? tr(context, 'closed_by_hours')
        : status.isBusy
        ? tr(context, 'status_busy_label').replaceAll('{n}', '${status.extraMinutes}')
        : tr(context, status.isPaused ? 'status_paused' : 'status_open');
    final detail = byHours
        ? tr(context, 'opens_label').replaceAll('{t}', status.opensLabel ?? '')
        : status.isBusy
        ? (left != null ? tr(context, 'status_left').replaceAll('{n}', '$left') : tr(context, 'status_until_off'))
        : tr(context, 'status_hint_${status.status}');
    final showDetail = status.isBusy || byHours;

    final updated = state.updatedAt;
    final linkColor = state.offline ? Brand.red : Brand.green;
    final link = [
      tr(context, state.offline ? 'link_offline' : 'link_online'),
      if (updated != null) tr(context, 'last_update').replaceAll('{t}', clock12(updated, state.locale)),
    ].join(' · ');

    return Column(
      mainAxisSize: MainAxisSize.min,
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        // "● حالة المحل: مفتوح" with «تغيير» as a text link on the other side
        Material(
          color: color.withValues(alpha: status.isPaused ? .30 : .18),
          child: Semantics(
            liveRegion: true,
            label: '${tr(context, 'shop_status')}: $label${showDetail ? ', $detail' : ''}',
            child: Padding(
              padding: const EdgeInsetsDirectional.fromSTEB(18, 10, 8, 10),
              child: Row(
                children: [
                  Container(width: 16, height: 16, decoration: BoxDecoration(color: color, shape: BoxShape.circle)),
                  const SizedBox(width: 12),
                  Expanded(
                    child: ExcludeSemantics(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Text('${tr(context, 'shop_status')}: $label', style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 19)),
                          // Busy keeps its time left; open and paused need no second line
                          if (showDetail) Text(detail, style: const TextStyle(color: Brand.ash, fontSize: 13)),
                        ],
                      ),
                    ),
                  ),
                  TextButton(
                    onPressed: state.live == null ? null : _change,
                    style: TextButton.styleFrom(minimumSize: const Size(64, 48), foregroundColor: Brand.cream),
                    child: Text(
                      tr(context, 'status_change'),
                      style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800, decoration: TextDecoration.underline, decorationColor: Brand.cream),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),
        // "● متصل · آخر تحديث 3:39 م": whether the live screen reaches the server, and when it last did
        Padding(
          padding: const EdgeInsetsDirectional.fromSTEB(18, 8, 18, 6),
          child: Row(
            children: [
              Container(width: 10, height: 10, decoration: BoxDecoration(color: linkColor, shape: BoxShape.circle)),
              const SizedBox(width: 8),
              Flexible(child: Text(link, style: TextStyle(color: linkColor, fontSize: 14, fontWeight: FontWeight.w600))),
            ],
          ),
        ),
      ],
    );
  }
}

/// The three statuses; busy reveals the extra wait (10, 20, 30, 45 min) and how long it lasts.
/// Pops with null on success or the error message.
class _StatusSheet extends StatefulWidget {
  const _StatusSheet({required this.current});

  final ShopStatus current;

  @override
  State<_StatusSheet> createState() => _StatusSheetState();
}

class _StatusSheetState extends State<_StatusSheet> {
  late String _status = widget.current.status;
  late int _extra = widget.current.isBusy && widget.current.extraMinutes > 0 ? widget.current.extraMinutes : 20;
  int? _duration = 60;
  bool _saving = false;

  Future<void> _save() async {
    final state = AppScope.read(context);
    if (_status == 'paused' && !widget.current.isPaused) {
      final sure = await showDialog<bool>(
        context: context,
        builder: (context) => AlertDialog(
          backgroundColor: Brand.char,
          content: Text(tr(context, 'status_pause_confirm')),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(context, false),
              child: Text(tr(context, 'back'), style: const TextStyle(color: Brand.cream)),
            ),
            FilledButton(onPressed: () => Navigator.pop(context, true), child: Text(tr(context, 'turn_off'))),
          ],
        ),
      );
      if (sure != true) return;
    }
    setState(() => _saving = true);
    final error = await state.setShopStatus(
      _status,
      extraMinutes: _status == 'busy' ? _extra : null,
      durationMinutes: _status == 'busy' ? _duration : null,
    );
    if (mounted) Navigator.pop(context, error);
  }

  Widget _choice(String status) {
    final selected = _status == status;
    final color = ShopStatusBar.colorOf(ShopStatus(status: status));

    return Expanded(
      child: Semantics(
        selected: selected,
        button: true,
        child: InkWell(
          borderRadius: BorderRadius.circular(14),
          onTap: () => setState(() => _status = status),
          child: AnimatedContainer(
            duration: const Duration(milliseconds: 180),
            padding: const EdgeInsets.symmetric(vertical: 14),
            decoration: BoxDecoration(
              color: selected ? color.withValues(alpha: .28) : Brand.char2,
              border: Border.all(color: selected ? color : Brand.char2, width: 2),
              borderRadius: BorderRadius.circular(14),
            ),
            child: Column(
              children: [
                Container(width: 12, height: 12, decoration: BoxDecoration(color: color, shape: BoxShape.circle)),
                const SizedBox(height: 6),
                Text(tr(context, 'status_$status'), style: const TextStyle(fontWeight: FontWeight.w800)),
              ],
            ),
          ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final chipStyle = ChipTheme.of(context).copyWith(selectedColor: ShopStatusBar.amber);

    return SafeArea(
      child: Padding(
        padding: EdgeInsets.fromLTRB(16, 16, 16, 16 + MediaQuery.viewInsetsOf(context).bottom),
        child: SingleChildScrollView(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(tr(context, 'shop_status'), style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w800)),
              const SizedBox(height: 14),
              Row(children: [_choice('open'), const SizedBox(width: 8), _choice('busy'), const SizedBox(width: 8), _choice('paused')]),
              const SizedBox(height: 8),
              Text(tr(context, 'status_hint_$_status'), style: const TextStyle(color: Brand.ash)),
              if (_status == 'busy') ...[
                const SizedBox(height: 16),
                Text(tr(context, 'status_extra'), style: const TextStyle(fontWeight: FontWeight.w700)),
                const SizedBox(height: 8),
                ChipTheme(
                  data: chipStyle,
                  child: Wrap(
                    spacing: 8,
                    runSpacing: 8,
                    children: [
                      for (final m in ShopStatus.extraChoices)
                        ChoiceChip(
                          label: Text(tr(context, 'status_extra_n').replaceAll('{n}', '$m')),
                          selected: _extra == m,
                          onSelected: (_) => setState(() => _extra = m),
                        ),
                    ],
                  ),
                ),
                const SizedBox(height: 16),
                Text(tr(context, 'status_duration'), style: const TextStyle(fontWeight: FontWeight.w700)),
                const SizedBox(height: 8),
                ChipTheme(
                  data: chipStyle,
                  child: Wrap(
                    spacing: 8,
                    runSpacing: 8,
                    children: [
                      for (final d in ShopStatus.durationChoices)
                        ChoiceChip(
                          label: Text(tr(context, 'status_dur_${d ?? 'off'}')),
                          selected: _duration == d,
                          onSelected: (_) => setState(() => _duration = d),
                        ),
                    ],
                  ),
                ),
              ],
              if (widget.current.changedBy != null) ...[
                const SizedBox(height: 14),
                Text(
                  tr(context, 'status_changed_by').replaceAll('{name}', widget.current.changedBy!),
                  style: const TextStyle(color: Brand.ash, fontSize: 12),
                ),
              ],
              const SizedBox(height: 18),
              FilledButton(
                onPressed: _saving ? null : _save,
                style: FilledButton.styleFrom(minimumSize: const Size.fromHeight(52)),
                child: Text(tr(context, _status == 'busy' ? 'status_set_busy' : 'save')),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
