import 'package:flutter_test/flutter_test.dart';
import 'package:theline_dashboard/l10n.dart';
import 'package:theline_dashboard/screens/guide_screen.dart';

/// «دليل الاستخدام»: the guide opens only our own site, and its labels exist in both languages.
void main() {
  test('only our own site opens inside the guide', () {
    final site = Uri.parse('http://192.168.1.214:8001');
    expect(isGuideUrl(Uri.parse('http://192.168.1.214:8001/guide/staff?lang=ar&signature=x'), site), isTrue);
    expect(isGuideUrl(Uri.parse('http://192.168.1.214:8000/guide/staff'), site), isFalse);
    expect(isGuideUrl(Uri.parse('https://192.168.1.214:8001/guide/staff'), site), isFalse);
    expect(isGuideUrl(Uri.parse('https://baianati.com'), site), isFalse);
    expect(isGuideUrl(null, site), isFalse);
  });

  test('the drawer item and the error text are in Arabic and English', () {
    expect(trFor('ar', 'user_guide'), 'دليل الاستخدام');
    expect(trFor('en', 'user_guide'), 'User guide');
    expect(trFor('en', 'guide_failed'), isNot(trFor('ar', 'guide_failed')));
  });
}
