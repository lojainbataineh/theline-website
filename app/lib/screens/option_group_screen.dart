import 'package:material_ui/material_ui.dart';

import '../api/models.dart';
import '../l10n.dart';
import '../theme.dart';
import '../widgets/powered_by.dart';

/// What the option group screen hands back: the edited group, or a request to remove it.
class OptionGroupResult {
  const OptionGroupResult.saved(this.group) : removed = false;
  const OptionGroupResult.removed() : group = null, removed = true;

  final OptionGroupDraft? group;
  final bool removed;
}

/// Edits one option group of a product (e.g. «السكر» with سادة / وسط / حلوة), with the web admin's options rules:
/// both names, a choice type, required or not, and at least one value with its own price.
/// Nothing is sent from here: the product form saves the options with the product.
class OptionGroupScreen extends StatefulWidget {
  const OptionGroupScreen({super.key, this.group});

  /// Null for a new group.
  final OptionGroupDraft? group;

  @override
  State<OptionGroupScreen> createState() => _OptionGroupScreenState();
}

class _ValueFields {
  _ValueFields(this.value)
    : nameAr = TextEditingController(text: value.nameAr),
      nameEn = TextEditingController(text: value.nameEn),
      price = TextEditingController(text: value.price == 0 ? '' : _number(value.price));

  final OptionValueDraft value;
  final TextEditingController nameAr;
  final TextEditingController nameEn;
  final TextEditingController price;

  static String _number(double value) => value == value.roundToDouble() ? value.toStringAsFixed(0) : value.toString();

  void dispose() {
    nameAr.dispose();
    nameEn.dispose();
    price.dispose();
  }
}

class _OptionGroupScreenState extends State<OptionGroupScreen> {
  final _form = GlobalKey<FormState>();
  late final OptionGroupDraft _group = widget.group?.copy() ?? OptionGroupDraft();
  late final _nameAr = TextEditingController(text: _group.nameAr);
  late final _nameEn = TextEditingController(text: _group.nameEn);
  late final List<_ValueFields> _values = _group.values.map(_ValueFields.new).toList();

  @override
  void dispose() {
    _nameAr.dispose();
    _nameEn.dispose();
    for (final value in _values) {
      value.dispose();
    }
    super.dispose();
  }

  void _addValue() => setState(() => _values.add(_ValueFields(OptionValueDraft())));

  void _removeValue(_ValueFields value) {
    setState(() => _values.remove(value));
    value.dispose();
  }

  void _moveValue(int from, int to) {
    setState(() => _values.insert(to, _values.removeAt(from)));
  }

  void _done() {
    if (!(_form.currentState?.validate() ?? false)) return;
    if (_values.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(tr(context, 'option_needs_value'))));
      return;
    }
    _group
      ..nameAr = _nameAr.text.trim()
      ..nameEn = _nameEn.text.trim()
      ..values = [
        for (final fields in _values)
          OptionValueDraft(
            id: fields.value.id,
            nameAr: fields.nameAr.text.trim(),
            nameEn: fields.nameEn.text.trim(),
            price: double.tryParse(fields.price.text.trim().replaceAll(',', '.')) ?? 0,
          ),
      ];
    Navigator.pop(context, OptionGroupResult.saved(_group));
  }

  Future<void> _remove() async {
    final sure = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: Text(tr(context, 'remove_option_group')),
        content: Text(tr(context, 'remove_option_group_hint')),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context, false), child: Text(tr(context, 'cancel'))),
          FilledButton(onPressed: () => Navigator.pop(context, true), child: Text(tr(context, 'remove'))),
        ],
      ),
    );
    if (sure == true && mounted) Navigator.pop(context, const OptionGroupResult.removed());
  }

  String? _required(String? value) => (value ?? '').trim().isEmpty ? tr(context, 'required_field') : null;

  String? _price(String? value) {
    final text = (value ?? '').trim();
    if (text.isEmpty) return null;
    final number = double.tryParse(text.replaceAll(',', '.'));

    return number == null || number < 0 || number > 999 ? tr(context, 'bad_price') : null;
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text(tr(context, widget.group == null ? 'add_option_group' : 'edit_option_group')),
        actions: [
          if (widget.group != null)
            IconButton(tooltip: tr(context, 'remove_option_group'), onPressed: _remove, icon: const Icon(Icons.delete_outline)),
        ],
      ),
      body: Form(
        key: _form,
        child: ListView(
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 120),
          children: [
            _field(_nameAr, tr(context, 'option_group_name_ar'), validator: _required, hint: tr(context, 'option_group_hint')),
            _field(_nameEn, tr(context, 'option_group_name_en'), validator: _required, ltr: true),
            Text(tr(context, 'option_type'), style: const TextStyle(color: Brand.ash)),
            const SizedBox(height: 8),
            SegmentedButton<bool>(
              segments: [
                ButtonSegment(value: false, label: Text(tr(context, 'one_choice'))),
                ButtonSegment(value: true, label: Text(tr(context, 'many_choices'))),
              ],
              selected: {_group.multiple},
              showSelectedIcon: false,
              onSelectionChanged: (choice) => setState(() {
                // A one-choice group keeps its look (circles or list) when it was a list in the web admin.
                _group.type = choice.first ? 'checkbox' : (_group.type == 'select' ? 'select' : 'radio');
              }),
            ),
            SwitchListTile(
              contentPadding: EdgeInsets.zero,
              value: _group.required,
              activeThumbColor: Brand.green,
              onChanged: (value) => setState(() => _group.required = value),
              title: Text(tr(context, 'option_required')),
              subtitle: Text(tr(context, 'option_required_hint'), style: const TextStyle(color: Brand.ash)),
            ),
            const SizedBox(height: 8),
            Text(tr(context, 'option_values'), style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
            const SizedBox(height: 10),
            for (final (index, fields) in _values.indexed)
              _ValueCard(
                key: ObjectKey(fields),
                fields: fields,
                field: _field,
                required: _required,
                price: _price,
                onRemove: _values.length > 1 ? () => _removeValue(fields) : null,
                onUp: index > 0 ? () => _moveValue(index, index - 1) : null,
                onDown: index < _values.length - 1 ? () => _moveValue(index, index + 1) : null,
              ),
            OutlinedButton.icon(onPressed: _addValue, icon: const Icon(Icons.add), label: Text(tr(context, 'add_option_value'))),
            const PoweredBy(),
          ],
        ),
      ),
      bottomNavigationBar: SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(16, 8, 16, 12),
          child: FilledButton(
            onPressed: _done,
            style: FilledButton.styleFrom(minimumSize: const Size.fromHeight(56)),
            child: Text(tr(context, 'done'), style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800)),
          ),
        ),
      ),
    );
  }

  Widget _field(
    TextEditingController controller,
    String label, {
    FormFieldValidator<String>? validator,
    String? hint,
    bool ltr = false,
    bool number = false,
  }) => Padding(
    padding: const EdgeInsets.only(bottom: 12),
    child: TextFormField(
      controller: controller,
      validator: validator,
      maxLength: number ? null : 255,
      textDirection: ltr || number ? TextDirection.ltr : null,
      keyboardType: number ? const TextInputType.numberWithOptions(decimal: true) : TextInputType.text,
      decoration: InputDecoration(labelText: label, helperText: hint, counterText: ''),
    ),
  );
}

class _ValueCard extends StatelessWidget {
  const _ValueCard({
    super.key,
    required this.fields,
    required this.field,
    required this.required,
    required this.price,
    this.onRemove,
    this.onUp,
    this.onDown,
  });

  final _ValueFields fields;
  final Widget Function(TextEditingController, String, {FormFieldValidator<String>? validator, String? hint, bool ltr, bool number}) field;
  final FormFieldValidator<String> required;
  final FormFieldValidator<String> price;
  final VoidCallback? onRemove;
  final VoidCallback? onUp;
  final VoidCallback? onDown;

  @override
  Widget build(BuildContext context) {
    return Card(
      margin: const EdgeInsets.only(bottom: 12),
      child: Padding(
        padding: const EdgeInsets.fromLTRB(12, 14, 12, 4),
        child: Column(
          children: [
            field(fields.nameAr, tr(context, 'name_ar'), validator: required),
            field(fields.nameEn, tr(context, 'name_en'), validator: required, ltr: true),
            Row(
              children: [
                Expanded(child: field(fields.price, tr(context, 'option_price'), validator: price, number: true, hint: tr(context, 'option_price_hint'))),
                IconButton(tooltip: tr(context, 'move_up'), onPressed: onUp, icon: const Icon(Icons.arrow_upward)),
                IconButton(tooltip: tr(context, 'move_down'), onPressed: onDown, icon: const Icon(Icons.arrow_downward)),
                IconButton(tooltip: tr(context, 'remove'), onPressed: onRemove, icon: const Icon(Icons.close)),
              ],
            ),
          ],
        ),
      ),
    );
  }
}
