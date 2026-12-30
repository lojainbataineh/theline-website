import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:theline_dashboard/api/models.dart';
import 'package:theline_dashboard/config.dart';
import 'package:theline_dashboard/screens/sections/messages_screen.dart';
import 'package:theline_dashboard/services/push.dart';
import 'package:theline_dashboard/state/app_state.dart';
import 'package:theline_dashboard/widgets/app_drawer.dart';

/// Ratings and customers' messages: the inbox channel of the owner's pushes, the side menu's order and badges, and
/// the reply buttons of a message.
void main() {
  Map<String, dynamic> message({String? phone = '0791234567', String? email = 'sara@example.com', bool replied = false}) => {
    'id': 1,
    'name': 'سارة أحمد',
    'first_name': 'سارة',
    'phone': phone,
    'email': email,
    'message': 'هل تفتحون يوم الجمعة؟',
    'read': true,
    'replied': replied,
    'replied_via': replied ? 'whatsapp' : null,
    'whatsapp_url': phone == null ? null : 'https://wa.me/962791234567?text=%D9%85%D8%B1%D8%AD%D8%A8%D8%A7',
    'mailto_url': email == null ? null : 'mailto:sara@example.com?subject=Reply',
  };

  AppState stateFor(String role) => AppState(navigatorKey: GlobalKey<NavigatorState>())
    ..locale = 'ar'
    ..user = TeamUser(name: 'Test', email: 't@example.test', role: role, roleLabel: role, locale: 'ar');

  Future<void> pumpSheet(WidgetTester tester, Map<String, dynamic> row) => tester.pumpWidget(
    AppScope(
      state: stateFor('owner'),
      child: MaterialApp(
        home: Scaffold(body: MessageSheet(message: row)),
      ),
    ),
  );

  test('a new message and a new rating go on the inbox channel, not the alarm or the chime', () {
    for (final data in [
      {'type': 'new_message', 'message': '4'},
      {'type': 'new_rating', 'rating': '9'},
    ]) {
      expect(channelFor(data), AppConfig.inboxChannelId);
      expect(isInboxPush(data), isTrue);
    }
    expect({AppConfig.channelId, AppConfig.waiterChannelId, AppConfig.quietChannelId, AppConfig.inboxChannelId}.length, 4);
    expect({AppConfig.channelSound, AppConfig.waiterChannelSound, AppConfig.inboxChannelSound}.length, 3);
    expect(isInboxPush({'type': 'new_order', 'order': 'abc'}), isFalse);
  });

  test('every message and rating gets a notification of its own, and a tap opens its section', () {
    final groups = {
      groupFor({'type': 'new_message', 'message': '4'}),
      groupFor({'type': 'new_message', 'message': '5'}),
      groupFor({'type': 'new_rating', 'rating': '4'}),
    };
    expect(groups.length, 3);
    expect(payloadFor({'type': 'new_message', 'message': '4'}), 'section:messages');
    expect(payloadFor({'type': 'new_rating', 'rating': '9'}), 'section:ratings');
    expect(payloadFor({'type': 'new_order', 'order': 'abc'}), 'abc');
    expect(payloadFor({'type': 'waiter_call', 'call': '9'}), isNull);
  });

  test('«رسائل العملاء» sits directly under «التقييمات» in the side menu', () {
    const all = AdminSection.values;
    expect(all[all.indexOf(AdminSection.ratings) + 1], AdminSection.messages);
    expect(AdminSection.messages.group, AdminSection.ratings.group);
    expect(AdminSection.messages.ownerOnly && AdminSection.ratings.ownerOnly, isTrue);
  });

  testWidgets('a section with nothing new has no badge, and the counts come by section name', (tester) async {
    final state = stateFor('owner')..counts = {'live': 9, 'calls': 9, 'messages': 3, 'ratings': 0};
    expect(state.badgeFor(AdminSection.messages.name), 3);
    expect(state.badgeFor(AdminSection.ratings.name), 0);
    expect(state.badgeFor(AdminSection.customers.name), 0);
    // The live orders and the waiter calls follow the live screen's own data
    expect(state.badgeFor(AdminSection.live.name), 0);
    expect(state.badgeFor(AdminSection.calls.name), 0);
  });

  testWidgets('a message with a phone and an email shows both reply buttons', (tester) async {
    await pumpSheet(tester, message());

    expect(find.text('رد واتساب'), findsOneWidget);
    expect(find.text('رد إيميل'), findsOneWidget);
  });

  testWidgets('without a phone there is no WhatsApp button, and without an email no email button', (tester) async {
    await pumpSheet(tester, message(phone: null));
    expect(find.byKey(const Key('reply-whatsapp')), findsNothing);
    expect(find.byKey(const Key('reply-email')), findsOneWidget);

    await pumpSheet(tester, message(email: null));
    expect(find.byKey(const Key('reply-whatsapp')), findsOneWidget);
    expect(find.byKey(const Key('reply-email')), findsNothing);
  });

  testWidgets('a replied message says how it was answered', (tester) async {
    await pumpSheet(tester, message(replied: true));

    expect(find.text('تم الرد عبر واتساب'), findsOneWidget);
  });

  test('the reply links are the server\'s: wa.me with the 962 number and mailto with the subject', () {
    final row = message();
    expect(replyLink(row, MessageAction.replyWhatsapp), startsWith('https://wa.me/962791234567?text='));
    expect(replyLink(row, MessageAction.replyEmail), startsWith('mailto:sara@example.com?subject='));
    expect(replyLink(row, MessageAction.delete), isNull);
    expect(replyLink(message(phone: null), MessageAction.replyWhatsapp), isNull);
  });
}
