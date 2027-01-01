<?php

/*
|--------------------------------------------------------------------------
| The Line Coffee House shop settings (Baianati)
|--------------------------------------------------------------------------
| Values from source/admin-audit.md (how the shop is set up today on Baianati
| Platform) and the parity decisions in docs/BRIEF.md section 8. The owner
| changes the keys listed in App\Shop\ShopSettings::EDITABLE from the web
| admin; a saved value is laid over the one here when the app boots.
*/

return [

    'name' => ['ar' => 'ذا لاين كوفي هاوس', 'en' => 'The Line Coffee House'],
    // Baianati's credit line on every page and app screen (protocol Step 10b). The same for every shop.
    'credit' => ['url' => 'https://baianati.com', 'label' => 'Baianati'],

    'short_name' => ['ar' => 'ذا لاين', 'en' => 'THE LINE'],
    'currency' => 'JOD',

    'contact' => [
        'phone' => '0798109090',
        // The platform's link had an extra 0 after 962 (wa.me/9620798109090); fixed (FEATURE-REVIEW item 2)
        'whatsapp' => 'https://wa.me/962798109090',
        // The legal pages' info@thelinecoffeehouse.com has no DNS records; the admin's Gmail is used (BRIEF 8.2)
        'email' => 'thelinecoffeehouse@gmail.com',
        'instagram' => 'https://www.instagram.com/thelinecoffeehouse/',
        'facebook' => 'https://www.facebook.com/profile.php?id=100085071737576',
        // Readable address in both languages instead of the plus code (BRIEF 8.2)
        'address' => ['ar' => 'شارع المدينة المنورة، إربد', 'en' => 'Al-Madina Al-Munawara St, Irbid'],
        // The city a delivery address is searched in on the driver's map link
        'city' => ['ar' => 'إربد، الأردن', 'en' => 'Irbid, Jordan'],
        // Instagram bio; not on the old site
        'hours' => ['ar' => '9 صباحاً – 2 بعد منتصف الليل', 'en' => '9 am – 2 am'],
        // Store pin from the admin (delivery start point and the map link)
        'map' => ['lat' => 32.538234, 'lng' => 35.865936],
    ],

    /*
    | Home delivery: switched ON on the platform but with no distance bands, so
    | every delivery is blocked and none was ever placed. OFF at launch; the
    | feature is built and comes back when the shop adds bands (BRIEF 8.2).
    | A band's fee is flat for the whole band; a distance on a boundary belongs
    | to the lower band; past the last band delivery is blocked.
    */
    'delivery' => [
        'enabled' => false,
        // The branch location on the platform (delivery start point); the admin keeps contact.map on the same pin
        'origin' => ['lat' => 32.538234, 'lng' => 35.865936, 'address' => 'GVJC+723 مجمع عمان, Irbid, Jordan'],
        // Each band: ['from' => km, 'to' => km, 'fee' => JOD]. None are set today (admin-audit.md).
        'bands' => [],
        // Minimum items' total for a delivery order, in JOD (after offers, before the fee and rewards). null or 0 = none.
        'min_order' => null,
        'eta_minutes' => [30, 45],
        // A local build without a Google server key may show a demo distance slider instead of a pin (protocol Step 8)
        'demo_distance' => env('SHOP_DEMO_DISTANCE', env('APP_ENV') === 'local'),
    ],

    // Pickup from the branch: ON, no fee. Table orders are saved through it.
    'pickup' => ['enabled' => true],

    /*
    | Order times (protocol Step 10, item 12). An order takes as long as its slowest item; an item without a time
    | takes item_minutes (every item has 5 today). Delivery adds the driving time (Google Routes, or the distance ×
    | minutes_per_km when Google does not answer) and handover_minutes. A busy shop's extra minutes are added on top.
    | The team accepts with that number or changes it with −5 / +5.
    */
    /*
    | Working hours (protocol Step 10, item 10), Asia/Amman. 09:00 to 02:00 every day, from the Instagram bio; the
    | shop has not confirmed them. An end at or before the start runs past midnight. Orders stop
    | stop_before_minutes before closing. Outside the hours the menu stays open and the server refuses orders and
    | waiter calls; the team's pause still wins, and busy keeps working inside the hours.
    */
    'hours' => [
        'days' => [
            ['day' => 'sat', 'open' => true, 'from' => '09:00', 'until' => '02:00'],
            ['day' => 'sun', 'open' => true, 'from' => '09:00', 'until' => '02:00'],
            ['day' => 'mon', 'open' => true, 'from' => '09:00', 'until' => '02:00'],
            ['day' => 'tue', 'open' => true, 'from' => '09:00', 'until' => '02:00'],
            ['day' => 'wed', 'open' => true, 'from' => '09:00', 'until' => '02:00'],
            ['day' => 'thu', 'open' => true, 'from' => '09:00', 'until' => '02:00'],
            ['day' => 'fri', 'open' => true, 'from' => '09:00', 'until' => '02:00'],
        ],
        'stop_before_minutes' => 0,
    ],

    'times' => [
        'item_minutes' => 5,
        'minutes_per_km' => 3,
        'handover_minutes' => 5,
    ],

    /*
    | Table QR sales units: links carry ?table=…&source=qr. Each table is its own
    | sales unit (tables 1–22, code "TABLE <n>", unit name "طاولة <n> (#<n>)").
    | A session lasts 30 minutes. No street (car) units are set up; the channel
    | is built and starts when Baianati adds one.
    */
    'sales_units' => [
        'session_minutes' => 30,
        'tables' => 22,
        'street_units' => 0,
        'call_waiter' => true,
        // Per-person fee for QR table orders: ON, 0.50 JOD a person (seen in real order totals)
        'per_person_fee' => 0.50,
        'max_people' => 99,
        // The shop left the QR pop-up texts and the checkout explanation empty; the site's own wording is used (BRIEF 8.5)
        'per_person_note' => ['ar' => '', 'en' => ''],
        // People-count pop-up after a QR scan; empty = the site's own wording (lang/*/shop.php people_title / people_text)
        'order_popup' => [
            'title' => ['ar' => '', 'en' => ''],
            'text' => ['ar' => '', 'en' => ''],
        ],
        'welcome_popup' => false,
    ],

    'payments' => [
        // OFF, no gateway: shown as "not available", as on the shop's checkout today
        'card' => ['enabled' => false, 'gateway' => null],
        'cash' => ['enabled' => true],
        'visa_on_delivery' => ['enabled' => false],
        // OFF with an empty alias and name (admin-audit.md)
        'cliq' => ['enabled' => false, 'alias' => null, 'account_name' => null],
    ],

    /*
    | Loyalty points by amount paid (FEATURE-REVIEW item 13). OFF at launch. "Every [amount] JOD = [points]
    | points", full steps only, per order, on the items paid after any offer or reward discount; the delivery fee
    | only when include_delivery is on, the per-person fee of table orders never. Changed only by an owner with the
    | "manage loyalty" permission (users.manage_loyalty).
    */
    'loyalty' => [
        'enabled' => false,
        'earn' => ['amount' => 5, 'points' => 1],
        'include_delivery' => false,
        // The present rewards (discount, free item, free delivery) as their own on / off option
        'rewards_enabled' => true,
        // «تبديل النقاط»: points become a discount on the items of an order; never cash. Off at first.
        'redeem' => [
            'enabled' => false,
            // value: every [points] points = [jod] off · steps: a list of "[points] points = [amount JOD | percent %]"
            'mode' => 'value',
            'value' => ['points' => 1, 'jod' => 0.25],
            'steps' => [],
            // Optional limits: the fewest points a customer may use, and the largest share (%) of the items points pay
            'min_points' => null,
            'max_share' => null,
        ],
    ],

    'note_max_length' => 250,
    'order_note_max_length' => 500,
    'waiter_note_max_length' => 1000,

    /*
    | Orders. Numbers start here on the new site; the platform's own numbers
    | (PS…) stay in its export. The live orders screen checks for new orders
    | every few seconds (no websocket server to run on the hosting).
    */
    'orders' => [
        'first_number' => 1001,
        'board_poll_seconds' => 5,
        // The customer's order status on every page (resources/js/orders-live.js): under 5 seconds (protocol Step 8).
        'live_poll_seconds' => 4,
    ],

    // Ordering needs no code: limits on new profiles and on orders, as [most, minutes]. The address limits are wide
    // because every customer on the shop's own Wi-Fi shares one address.
    'limits' => [
        'profile' => ['device' => [10, 60], 'ip' => [120, 60], 'phone' => [10, 60]],
        'order' => ['device' => [6, 10], 'ip' => [120, 60], 'phone' => [12, 60]],
    ],

    // Local builds only: the team account the seeder creates for the live orders screen (values in .env)
    'dev_staff' => [
        'email' => env('DEV_STAFF_EMAIL'),
        'password' => env('DEV_STAFF_PASSWORD'),
    ],

    // Home-page scroll story: synced from ../data/scenes.json by `php artisan shop:sync-data`
    'story' => [
        'path' => resource_path('data/scenes.json'),
        'media_url' => '/story/',
    ],

    // Catalogue source: synced from ../data/menu.json by `php artisan shop:sync-data`
    'menu_json' => database_path('data/menu.json'),

    // Project folders outside the app (the sources of truth while the site is built)
    'project_data_path' => base_path('../data'),
    'project_assets_path' => base_path('../assets'),
    'prototype_path' => base_path('../prototype'),

    /*
    | Legal pages (approved 2026-12-29; a lawyer still has to approve them before launch). The checkout box saves
    | terms_version on every order: change it whenever the terms text (or the refund policy, part of it) changes. Keeping periods are the ones the
    | privacy policy states; `php artisan shop:prune` (daily) deletes what is older.
    */
    'legal' => [
        'terms_version' => '2026-12-30',
        'keep_orders_years' => 5,
        'keep_messages_months' => 12,
    ],

    /*
    | Site content («محتوى الموقع»): the shop's own wording for the site's texts (App\Shop\SiteContent). Empty means
    | the site's wording from lang/. The branches link is ON, as on Baianati Platform (admin-audit.md "branches link ON");
    | approved ratings show on «نبذة عنا».
    */
    'content' => [
        'header' => [
            'branches_link' => true,
            'nav_home' => ['ar' => '', 'en' => ''],
            'nav_menu' => ['ar' => '', 'en' => ''],
            'nav_order_ways' => ['ar' => '', 'en' => ''],
            'nav_about' => ['ar' => '', 'en' => ''],
            'nav_branches' => ['ar' => '', 'en' => ''],
            'nav_contact' => ['ar' => '', 'en' => ''],
        ],
        'home' => [
            'menu_h' => ['ar' => '', 'en' => ''],
            'menu_teaser' => ['ar' => '', 'en' => ''],
            'full_menu' => ['ar' => '', 'en' => ''],
        ],
        'about' => [
            'show_ratings' => true,
            'title' => ['ar' => '', 'en' => ''],
            'headline' => ['ar' => '', 'en' => ''],
            'kicker' => ['ar' => '', 'en' => ''],
            'intro' => ['ar' => '', 'en' => ''],
            'menu_h' => ['ar' => '', 'en' => ''],
            'menu_l' => ['ar' => '', 'en' => ''],
            'cta' => ['ar' => '', 'en' => ''],
            'ratings_h' => ['ar' => '', 'en' => ''],
        ],
        'branches' => [
            'title' => ['ar' => '', 'en' => ''],
            'intro' => ['ar' => '', 'en' => ''],
        ],
        'footer' => [
            'line' => ['ar' => '', 'en' => ''],
            'rights' => ['ar' => '', 'en' => ''],
        ],
        'legal' => [
            'terms' => ['ar' => '', 'en' => ''],
            'privacy' => ['ar' => '', 'en' => ''],
        ],
    ],
];
