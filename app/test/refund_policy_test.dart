import 'package:flutter_test/flutter_test.dart';
import 'package:theline_dashboard/l10n.dart';

/// «سياسة الإلغاء والاسترجاع»: the legal screen's third box, named in both languages, and the help says the shop
/// fills the policy's placeholders.
void main() {
  test('the refund policy box is named in Arabic and English', () {
    expect(trFor('ar', 'legal_refunds'), 'سياسة الإلغاء والاسترجاع');
    expect(trFor('en', 'legal_refunds'), 'Cancellation and refund policy');
  });

  test('the help names the placeholders the shop fills', () {
    for (final lang in ['ar', 'en']) {
      expect(trFor(lang, 'legal_help'), contains('{COMPLAINT_TIME}'));
      expect(trFor(lang, 'legal_help'), contains('{REFUND_DAYS}'));
    }
  });
}
