<?php

/*
| Content pages (Arabic). Contact uses the shop's own text from the platform pages
| (source/platform-pages/*.ar.html) with the fixes in docs/BRIEF.md 8.2: the real email instead of the
| non-existent info@ domain, "orders and enquiries" instead of reservations, no duplicate heading.
| About: the ready-made about texts are not used (project manager's decision, Step 4); the page shows facts only.
*/

return [
    'about' => [
        'title' => 'عن ذا لاين',
        'kicker' => 'ذا لاين كوفي هاوس',
        'intro' => 'قهوة وأراجيل في إربد.',
        'where_h' => 'وين تلاقينا',
        'hours_h' => 'ساعات العمل',
        'map' => 'افتح الموقع على الخريطة',
        'menu_h' => 'شو عنا',
        'menu_l' => 'المنيو كامل بصفحة وحدة، وأسعاره من المحل مباشرة.',
        'items' => ':n صنف',
        'ways_h' => 'كيف تطلب',
        'way_table' => 'على طاولتك: امسح كود الـQR الموجود على الطاولة، واطلب واستدعِ النادل من نفس الصفحة. :fee عن كل شخص على طلب الطاولة.',
        'way_pickup' => 'استلام من المحل: اطلب من الموقع واستلم من الفرع، بدون رسوم.',
        'pay' => 'الدفع نقداً عند الاستلام.',
        'cta' => 'شوف المنيو',
        'ratings_h' => 'آراء زبائننا',
        'rating_guest' => 'زبون',
        'stars' => ':n من 5',
    ],

    'branches' => [
        'title' => 'فروعنا',
        'intro' => 'تعال زورنا. الدوام والعنوان والهاتف لكل فرع.',
        'hours' => 'الدوام',
        'phone' => 'الهاتف',
        'map' => 'افتح على الخريطة',
        'none' => 'ما في فروع ظاهرة حالياً.',
    ],

    'contact' => [
        'title' => 'التواصل معنا',
        'headline' => 'التواصل معنا',
        'intro' => 'نحن هنا لمساعدتك. تواصل معنا في أي وقت.',
        'social' => 'شبكات التواصل الاجتماعي',
        'email' => 'البريد الإلكتروني',
        'phone' => 'رقم الهاتف',
        'whatsapp' => 'واتساب',
        'location' => 'عنوان المتجر',
        'hours' => 'ساعات العمل',
        'map' => 'افتح على الخريطة',
        'form_title' => 'تواصل معنا',
        'first_name' => 'الاسم الأول',
        'last_name' => 'اسم العائلة',
        'form_phone' => 'رقم الهاتف',
        'form_email' => 'البريد الإلكتروني',
        'message' => 'رسالة',
        'send' => 'إرسال',
        'sent' => 'وصلتنا رسالتك، شكراً إلك. بنرد عليك بأقرب وقت.',
    ],

    // Terms and privacy moved to lang/ar/legal.php (legal-pages step, 2026-12-29)
];
