import 'package:material_ui/material_ui.dart';

import 'state/app_state.dart';

/// App texts in Arabic (default) and English. Labels that come from the site (statuses, channels, payment)
/// arrive already translated.
const _strings = <String, Map<String, String>>{
  'app_name': {'ar': 'ذا لاين — لوحة المحل', 'en': 'The Line — Shop dashboard'},
  'login_title': {'ar': 'دخول فريق المحل', 'en': 'Shop team sign-in'},
  'email': {'ar': 'البريد الإلكتروني', 'en': 'Email'},
  'password': {'ar': 'كلمة المرور', 'en': 'Password'},
  'sign_in': {'ar': 'دخول', 'en': 'Sign in'},
  'sign_out': {'ar': 'تسجيل الخروج', 'en': 'Sign out'},
  'language': {'ar': 'English', 'en': 'العربية'},
  'server': {'ar': 'السيرفر', 'en': 'Server'},
  'tab_live': {'ar': 'الطلبات', 'en': 'Orders'},
  'tab_calls': {'ar': 'النادل', 'en': 'Waiter'},
  'tab_today': {'ar': 'اليوم', 'en': 'Today'},
  'receiving_on': {'ar': 'استقبال الطلبات: شغّال', 'en': 'Receiving orders: on'},
  'receiving_off': {'ar': 'استقبال الطلبات: موقوف', 'en': 'Receiving orders: off'},
  'receiving_off_confirm': {
    'ar': 'إيقاف الاستقبال بيسكّر الطلب من الموقع لحد ما ترجّعه. متأكد؟',
    'en': 'Turning receiving off closes ordering on the site until you turn it back on. Sure?',
  },
  'turn_off': {'ar': 'أوقف', 'en': 'Turn off'},
  'back': {'ar': 'رجوع', 'en': 'Back'},
  'new_orders': {'ar': 'طلبات جديدة', 'en': 'New orders'},
  'working': {'ar': 'قيد العمل', 'en': 'In progress'},
  'no_orders': {'ar': 'ما في طلبات مفتوحة هلأ', 'en': 'No open orders right now'},
  'no_calls': {'ar': 'ما في نداءات', 'en': 'No waiter calls'},
  'no_today': {'ar': 'ما في طلبات اليوم لسا', 'en': 'No orders today yet'},
  'cancel_order': {'ar': 'إلغاء الطلب', 'en': 'Cancel order'},
  'cancel_reason': {'ar': 'سبب الإلغاء (الزبون بيشوفه)', 'en': 'Reason (the customer sees it)'},
  'reason_short': {'ar': 'اكتب سبب من 3 أحرف على الأقل', 'en': 'Write a reason of at least 3 letters'},
  'confirm_cancel': {'ar': 'إلغاء الطلب', 'en': 'Cancel the order'},
  'keep': {'ar': 'تراجع', 'en': 'Keep it'},
  'done': {'ar': 'تم', 'en': 'Done'},
  'details': {'ar': 'تفاصيل الطلب', 'en': 'Order details'},
  'customer': {'ar': 'الزبون', 'en': 'Customer'},
  'call': {'ar': 'اتصال', 'en': 'Call'},
  'items': {'ar': 'الأصناف', 'en': 'Items'},
  'notes': {'ar': 'ملاحظات', 'en': 'Notes'},
  'address': {'ar': 'العنوان', 'en': 'Address'},
  'open_map': {'ar': 'افتح بالخريطة', 'en': 'Open in maps'},
  'building': {'ar': 'البناية', 'en': 'Building'},
  'street': {'ar': 'الشارع', 'en': 'Street'},
  'apartment': {'ar': 'الشقة', 'en': 'Apartment'},
  'floor': {'ar': 'الطابق', 'en': 'Floor'},
  'directions': {'ar': 'وصف المكان', 'en': 'Directions'},
  'distance': {'ar': 'المسافة', 'en': 'Distance'},
  'km': {'ar': 'كم', 'en': 'km'},
  'car': {'ar': 'السيارة', 'en': 'Car'},
  'table': {'ar': 'الطاولة', 'en': 'Table'},
  'payment': {'ar': 'الدفع', 'en': 'Payment'},
  'transfer_ref': {'ar': 'رقم التحويل', 'en': 'Transfer reference'},
  'receipt': {'ar': 'إيصال CliQ', 'en': 'CliQ receipt'},
  'receipt_pdf': {'ar': 'الإيصال ملف PDF، افتحه من لوحة الإدارة على الويب.', 'en': 'The receipt is a PDF; open it in the web admin.'},
  'open_admin': {'ar': 'افتح بلوحة الإدارة', 'en': 'Open in the web admin'},
  'cliq_review_hint': {
    'ar': 'تأكيد أو رفض إيصال CliQ من لوحة الإدارة على الويب.',
    'en': 'Confirm or reject CliQ receipts in the web admin.',
  },
  'subtotal': {'ar': 'المجموع الفرعي', 'en': 'Subtotal'},
  'delivery_fee': {'ar': 'رسوم التوصيل', 'en': 'Delivery fee'},
  'discount': {'ar': 'الخصم', 'en': 'Discount'},
  'total': {'ar': 'المجموع', 'en': 'Total'},
  'history': {'ar': 'سجل الحالات', 'en': 'History'},
  'prep': {'ar': 'وقت التحضير', 'en': 'Prep time'},
  'min': {'ar': 'د', 'en': 'min'},
  'ago': {'ar': 'منذ', 'en': 'ago'},
  'jod': {'ar': 'د.أ', 'en': 'JOD'},
  'orders_count': {'ar': 'الطلبات', 'en': 'Orders'},
  'sales': {'ar': 'المبيعات', 'en': 'Sales'},
  'open_now': {'ar': 'مفتوحة', 'en': 'Open'},
  'cancelled': {'ar': 'ملغاة', 'en': 'Cancelled'},
  'offline': {'ar': 'ما في اتصال بالسيرفر — بنعيد المحاولة…', 'en': 'No connection to the server — retrying…'},
  'push_off': {
    'ar': 'إشعارات الجهاز مش مفعّلة بهالنسخة — الصوت بيشتغل والتطبيق مفتوح بس.',
    'en': 'Device push is not set up in this build — the alarm only rings while the app is open.',
  },
  'notif_denied': {
    'ar': 'الإشعارات مسكّرة لهالتطبيق. فعّلها من إعدادات الجهاز عشان توصلك الطلبات والجهاز مقفول.',
    'en': 'Notifications are off for this app. Turn them on in the phone settings to get orders while it is locked.',
  },
  'channel_name': {'ar': 'طلبات ذا لاين', 'en': 'The Line orders'},
  'channel_desc': {'ar': 'طلبات جديدة ونداءات النادل، بصوت عالي', 'en': 'New orders and waiter calls, loud'},
  'error': {'ar': 'صار خطأ', 'en': 'Something went wrong'},
};

String tr(BuildContext context, String key) => trFor(AppScope.of(context).locale, key);

String trFor(String locale, String key) => _strings[key]?[locale] ?? _strings[key]?['ar'] ?? key;

String money(BuildContext context, double value) => '${value.toStringAsFixed(2)} ${tr(context, 'jod')}';
