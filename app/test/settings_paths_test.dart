import 'package:flutter_test/flutter_test.dart';
import 'package:theline_dashboard/screens/sections/settings_screen.dart';

void main() {
  test('dotted keys read and write nested settings without touching the rest', () {
    // Shaped like decoded JSON: every map is Map<String, dynamic>.
    final data = <String, dynamic>{
      'payments': <String, dynamic>{
        'cash': <String, dynamic>{'enabled': true},
        'cliq': <String, dynamic>{'enabled': false, 'alias': null},
      },
    };

    expect(readPath(data, 'payments.cash.enabled'), isTrue);
    expect(readPath(data, 'payments.cliq.alias'), isNull);
    expect(readPath(data, 'payments.nope.enabled'), isNull);

    writePath(data, 'payments.cliq.alias', 'THELINE');
    writePath(data, 'contact.address.ar', 'إربد');

    expect(readPath(data, 'payments.cliq.alias'), 'THELINE');
    expect(readPath(data, 'payments.cash.enabled'), isTrue);
    expect(readPath(data, 'contact.address.ar'), 'إربد');
  });

  test('every settings field has a dotted key or is a heading', () {
    for (final field in [...paymentFields, ...storefrontFields]) {
      expect(field.kind == 'heading' || field.key.contains('.'), isTrue, reason: field.label);
    }
  });
}
