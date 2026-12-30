import 'package:flutter_test/flutter_test.dart';
import 'package:theline_dashboard/config.dart';
import 'package:theline_dashboard/services/alarm.dart';
import 'package:theline_dashboard/services/push.dart';

/// Protocol Step 8: every alert type has its own sound and channel, and every push is a notification of its own.
void main() {
  test('orders ring the alarm, calls the chime, and both take turns', () {
    expect(alarmPattern(orders: true, calls: false), [AlarmSound.order]);
    expect(alarmPattern(orders: false, calls: true), [AlarmSound.waiter]);
    expect(alarmPattern(orders: true, calls: true), [AlarmSound.order, AlarmSound.order, AlarmSound.waiter]);
    expect(alarmPattern(orders: false, calls: false), isEmpty);
  });

  test('a push goes on the channel of its type', () {
    expect(channelFor({'type': 'new_order', 'order': 'abc'}), AppConfig.channelId);
    expect(channelFor({'type': 'waiter_call', 'call': '9'}), AppConfig.waiterChannelId);
    expect(channelFor({'type': 'order_withdrawn', 'order': 'abc'}), AppConfig.quietChannelId);
    expect(AppConfig.channelId, isNot(AppConfig.waiterChannelId));
    expect(channelFor({'type': 'new_message', 'message': '4'}), AppConfig.inboxChannelId);
    expect(channelFor({'type': 'new_rating', 'rating': '9'}), AppConfig.inboxChannelId);
  });

  test('a withdrawn order replaces its own loud notification', () {
    expect(groupFor({'type': 'order_withdrawn', 'order': 'abc'}), groupFor({'type': 'new_order', 'order': 'abc'}));
  });

  test('every order and call gets a group of its own', () {
    final first = groupFor({'type': 'new_order', 'order': 'abc'});
    final second = groupFor({'type': 'new_order', 'order': 'xyz'});
    final call = groupFor({'type': 'waiter_call', 'call': '9'});
    expect({first, second, call}.length, 3);
  });
}
