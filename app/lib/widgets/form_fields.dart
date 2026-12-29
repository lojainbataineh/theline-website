import 'dart:math';

import 'package:flutter/services.dart';
import 'package:material_ui/material_ui.dart';

import '../theme.dart';

/// A form field the café team reads easily (protocol Step 7): a big label above, the box, and an example under it.
class BigField extends StatelessWidget {
  const BigField({
    super.key,
    required this.label,
    required this.controller,
    this.example,
    this.validator,
    this.number = false,
    this.decimal = false,
    this.signed = false,
    this.ltr = false,
    this.lines = 1,
    this.maxLength,
    this.enabled = true,
    this.suffix,
    this.onChanged,
  });

  final String label;
  final TextEditingController controller;
  final String? example;
  final FormFieldValidator<String>? validator;
  final bool number;
  final bool decimal;
  final bool signed;
  final bool ltr;
  final int lines;
  final int? maxLength;
  final bool enabled;
  final String? suffix;
  final ValueChanged<String>? onChanged;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.only(bottom: 16),
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        FieldLabel(label),
        TextFormField(
          controller: controller,
          enabled: enabled,
          validator: validator,
          onChanged: onChanged,
          minLines: lines,
          maxLines: lines,
          maxLength: maxLength,
          textDirection: number || ltr ? TextDirection.ltr : null,
          keyboardType: number ? TextInputType.numberWithOptions(decimal: decimal, signed: signed) : TextInputType.text,
          inputFormatters: number ? [FilteringTextInputFormatter.allow(RegExp(signed ? r'[-0-9.]' : r'[0-9.]'))] : null,
          style: const TextStyle(fontSize: 17),
          decoration: InputDecoration(suffixText: suffix, counterText: ''),
        ),
        if (example != null)
          Padding(
            padding: const EdgeInsetsDirectional.only(start: 4, top: 4),
            child: Text(example!, style: const TextStyle(color: Brand.ash, fontSize: 13.5)),
          ),
      ],
    ),
  );
}

class FieldLabel extends StatelessWidget {
  const FieldLabel(this.text, {super.key});

  final String text;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsetsDirectional.only(start: 2, bottom: 6),
    child: Text(text, style: const TextStyle(fontSize: 16.5, fontWeight: FontWeight.w800, color: Brand.cream)),
  );
}

/// One choice out of a few, as big chips (never a dropdown).
class ChoiceChips<T> extends StatelessWidget {
  const ChoiceChips({super.key, required this.choices, required this.value, required this.onChanged, this.enabled = true});

  final List<(T, String)> choices;
  final T? value;
  final ValueChanged<T> onChanged;
  final bool enabled;

  @override
  Widget build(BuildContext context) => Wrap(
    spacing: 8,
    runSpacing: 8,
    children: [
      for (final (choice, label) in choices)
        ChoiceChip(
          label: Padding(padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 6), child: Text(label, style: const TextStyle(fontSize: 15.5))),
          selected: value == choice,
          onSelected: enabled ? (_) => onChanged(choice) : null,
        ),
    ],
  );
}

/// A random UUID (v4) for one form: the server records a repeated request with the same key once.
String newRequestKey() {
  final random = Random.secure();
  final bytes = List<int>.generate(16, (_) => random.nextInt(256));
  bytes[6] = (bytes[6] & 0x0f) | 0x40;
  bytes[8] = (bytes[8] & 0x3f) | 0x80;
  final hex = bytes.map((b) => b.toRadixString(16).padLeft(2, '0')).join();

  return '${hex.substring(0, 8)}-${hex.substring(8, 12)}-${hex.substring(12, 16)}-${hex.substring(16, 20)}-${hex.substring(20)}';
}
