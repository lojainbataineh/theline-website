import 'package:flutter_test/flutter_test.dart';
import 'package:theline_dashboard/api/models.dart';

/// The live screen reads the shop status from /live as documented in docs/API.md, and still works with an older
/// server that only sends the receiving switch.
void main() {
  Map<String, dynamic> live(Map<String, dynamic> extra) => {'pending': [], 'working': [], 'waiter_calls': [], ...extra};

  test('busy is read with its extra wait, end time and who set it', () {
    final ends = DateTime.now().toUtc().add(const Duration(minutes: 42));
    final data = LiveData.fromJson(live({
      'receiving': true,
      'shop_status': {
        'status': 'busy',
        'accepts_orders': true,
        'extra_minutes': 20,
        'ends_at': ends.toIso8601String(),
        'changed_by': 'The Line staff',
      },
    }));

    expect(data.shopStatus.isBusy, isTrue);
    expect(data.shopStatus.extraMinutes, 20);
    expect(data.shopStatus.changedBy, 'The Line staff');
    expect(data.shopStatus.minutesLeft(), inInclusiveRange(41, 42));
  });

  test('busy until turned off has no time left', () {
    final status = ShopStatus.fromJson({'status': 'busy', 'extra_minutes': 45, 'ends_at': null});

    expect(status.minutesLeft(), isNull);
  });

  test('an older server without shop_status maps the switch to open or paused', () {
    expect(LiveData.fromJson(live({'receiving': true})).shopStatus.isOpen, isTrue);
    expect(LiveData.fromJson(live({'receiving': false})).shopStatus.isPaused, isTrue);
  });

  test('an unknown status is read as open', () {
    expect(ShopStatus.fromJson({'status': 'closed'}).isOpen, isTrue);
  });

  test('the working hours say when they close the shop (protocol Step 10, item 10)', () {
    final s = ShopStatus.fromJson({'status': 'open', 'closed_by': 'hours', 'opens_label': 'بنفتح بكرا الساعة 9:00 ص'});
    expect(s.closedByHours, isTrue);
    expect(s.opensLabel, 'بنفتح بكرا الساعة 9:00 ص');
    expect(ShopStatus.fromJson({'status': 'paused', 'closed_by': 'pause'}).closedByHours, isFalse);
    expect(ShopStatus.fromJson({'status': 'open'}).closedBy, isNull, reason: 'An older server sends no closed_by.');
  });
}
