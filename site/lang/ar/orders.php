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
    // Order times and the tracking page (protocol Step 10, item 12)
    'times' => [
        'am' => 'ص',
        'pm' => 'م',
        'minutes_n' => ':n د',
        'change_line' => 'الوقت :n د · الموعد الجديد :at',
        'within' => 'خلال :a–:b دقايق',
        'within_5' => 'خلال 5 دقايق',
        'ready_at' => 'جاهز تقريباً الساعة :t',
        'arrives_at' => 'بيوصلك تقريباً الساعة :t',
        'late' => 'بنخلّصه بأقرب وقت',
        'estimate' => 'الوقت المتوقع',
        'estimate_ready' => 'جاهز خلال :n د تقريباً',
        'estimate_arrive' => 'بيوصل خلال :n د تقريباً',
        'line' => [
            'pending' => 'استلمنا طلبك، وبنأكده خلال لحظات.',
            'confirmed' => 'تأكد طلبك، وبلّشنا نجهزه.',
            'processing' => 'طلبك عم يتحضّر هلأ.',
            'ready_table' => 'طلبك جاهز، بنجيبلك طلبك عالطاولة.',
            'ready_pickup' => 'طلبك جاهز للاستلام من المحل.',
            'ready_delivery' => 'طلبك جاهز، وبيطلع مع السائق بأقرب وقت.',
            'ready_street' => 'طلبك جاهز، بنجيبلك إياه عالسيارة.',
            'on_the_way' => 'طلبك بالطريق إليك.',
            'completed_table' => 'بالعافية! نتمنى يكون عجبك.',
            'completed_pickup' => 'استلمت طلبك، بالعافية!',
            'completed_delivery' => 'وصلك طلبك، بالعافية!',
            'completed_street' => 'بالعافية! نتمنى يكون عجبك.',
            'cancelled' => 'انلغى هاد الطلب.',
        ],
        'step' => [
            'pending' => 'استلمنا طلبك',
            'confirmed' => 'تأكد الطلب',
            'processing' => 'عم نحضّره',
            'ready_table' => 'بنجيبلك طلبك عالطاولة',
            'ready_pickup' => 'جاهز للاستلام',
            'ready_delivery' => 'جاهز',
            'ready_street' => 'بنجيبلك إياه عالسيارة',
            'on_the_way' => 'بالطريق',
            'completed_table' => 'وصل عالطاولة',
            'completed_pickup' => 'استلمته',
            'completed_delivery' => 'وصلك',
            'completed_street' => 'وصلك',
        ],
        'summary' => 'ملخص الطلب',
        'call' => 'اتصل بالمحل',
        'whatsapp' => 'واتساب',
        'stage_alt' => [
            'received' => 'تذكرة طلب',
            'preparing' => 'ماكينة قهوة',
            'ready' => 'فنجان على صينية',
            'on-the-way' => 'سكوتر توصيل',
            'delivered' => 'فنجان مع قلب',
            'cancelled' => 'فنجان مقلوب',
        ],
    ],
];
