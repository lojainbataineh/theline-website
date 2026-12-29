<?php

/*
| Orders: statuses, channels, success page and "my orders" (Arabic). Status names as on Baianati Platform.
*/

return [
    'status' => [
        'pending' => 'قيد الانتظار',
        'confirmed' => 'مؤكد',
        'processing' => 'قيد التحضير',
        'ready' => 'جاهز',
        'on_the_way' => 'في الطريق',
        'completed' => 'مكتمل',
        'cancelled' => 'ملغي',
    ],
    'channel' => [
        'delivery' => 'توصيل سريع',
        'pickup' => 'استلام من الفرع',
        'table' => 'طلب على الطاولة',
        'street' => 'وحدة بيع شارع',
    ],
    'payment_status' => [
        'unpaid' => 'الدفع عند الاستلام',
        'awaiting_review' => 'بانتظار مراجعة إيصال CliQ',
        'paid' => 'مدفوع',
        'rejected' => 'الدفعة مرفوضة',
    ],

    'closed' => 'المحل مش مستقبل طلبات هلأ. جرّب بعد شوي أو اتصل فينا.',
    'closed_bar' => 'المحل مش مستقبل طلبات هلأ',

    // success screen (platform: reference code, expected prep time, "Track orders")
    'placed_title' => 'تم استلام طلبك!',
    'placed_l' => 'وصل طلبك للمحل وبنبلّش فيه أول ما يتأكد.',
    'number' => 'رقم الطلب',
    'reference' => 'رمز الطلب',
    'prep' => 'وقت التحضير المتوقع',
    'track_all' => 'تتبع الطلبات',

    // my orders and tracking
    'mine' => 'طلباتي',
    'mine_l' => 'تابع حالة طلباتك من هون.',
    'none' => 'ما عندك طلبات لسا.',
    'signin_first' => 'سجّل دخولك من السلة عشان تشوف طلباتك.',
    'order' => 'طلب',
    'placed_at' => 'وقت الطلب',
    'where' => 'طريقة الاستلام',
    'payment' => 'الدفع',
    'items' => 'الأصناف',
    'notes' => 'ملاحظات الطلب',
    'subtotal' => 'المجموع الفرعي',
    'fee' => 'تكلفة التوصيل',
    'people' => 'عدد الأشخاص',
    'person_fee' => 'رسوم عدد الأشخاص',
    'total' => 'المجموع',
    'cancelled_l' => 'انلغى الطلب.',
    'reason' => 'السبب',
    'auto' => 'الصفحة بتتحدث لحالها.',
    'view' => 'عرض الطلب',
    'car' => 'السيارة',
    'address' => 'العنوان',

    // "Rate your order" (FEATURE-REVIEW item 4)
    'rating' => [
        'title' => 'كيف كان طلبك؟',
        'send' => 'أرسل التقييم',
        'thanks' => 'شكراً على تقييمك، بيوصل للمحل.',
        'comment' => 'ملاحظة (اختياري)',
        'pick_stars' => 'اختار عدد النجوم.',
        'stars_n' => ':n من 5',
        'private' => 'التقييم بيوصل للمحل، وإذا وافق عليه ممكن ينعرض بصفحة «نبذة عنا» مع اسمك الأول بس.',
        'rate_it' => 'قيّم',
        'reasons' => [
            'taste' => 'الطعم',
            'speed' => 'السرعة',
            'service' => 'الخدمة',
            'place' => 'المكان',
            'price' => 'السعر',
        ],
    ],

    // The customer cancels before acceptance (FEATURE-REVIEW item 7)
    'cancel_self' => [
        'button' => 'إلغاء الطلب',
        'hint' => 'بتقدر تلغي الطلب لحد ما المحل يقبله.',
        'confirm' => 'أكيد بدك تلغي الطلب؟',
        'reason' => 'السبب (اختياري)',
        'yes' => 'آه، ألغيه',
        'keep' => 'لأ، خليه',
        'too_late' => 'المحل قبل الطلب قبل شوي، فما عاد ينفع يلغى من هون. احكي مع الفريق إذا لازم.',
        'default_reason' => 'ألغاه الزبون',
    ],

    // "Order again" (FEATURE-REVIEW item 10)
    'again' => [
        'button' => 'اطلب نفس الطلب مرة ثانية',
        'added' => 'رجّعنا :n صنف للسلة بأسعار اليوم. راجعها وأكّد الطلب.',
        'none' => 'ما في ولا صنف من هاد الطلب متوفر اليوم.',
        'missing' => 'مش متوفر هلأ',
        'changed' => 'سعره تغيّر',
    ],
];
