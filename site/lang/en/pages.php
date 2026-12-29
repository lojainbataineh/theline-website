<?php

/*
| Content pages (English). Terms, privacy and contact use the shop's own text from the platform pages
| (source/platform-pages/*.en.html) with the fixes in docs/BRIEF.md 8.2: the real email, "orders and enquiries"
| instead of reservations, "Our location" instead of "Restaurant location".
| About: the ready-made about texts are not used (project manager's decision, Step 4); the page shows facts only.
*/

return [
    'about' => [
        'title' => 'About The Line',
        'kicker' => 'The Line Coffee House',
        'intro' => 'Coffee & hookah in Irbid.',
        'where_h' => 'Find us',
        'hours_h' => 'Opening hours',
        'map' => 'Open the location on the map',
        'menu_h' => 'What we serve',
        'menu_l' => 'The whole menu on one page, with prices straight from the shop.',
        'items' => ':n items',
        'ways_h' => 'How to order',
        'way_table' => 'At your table: scan the QR code on the table, then order and call the waiter from the same page. :fee per person on a table order.',
        'way_pickup' => 'Pickup: order on the site and collect at the branch, no fee.',
        'pay' => 'Pay with cash when you receive your order.',
        'cta' => 'See the menu',
        'ratings_h' => 'What our customers say',
        'rating_guest' => 'Customer',
        'stars' => ':n of 5',
    ],

    'branches' => [
        'title' => 'Our branches',
        'intro' => 'Come and visit. Hours, address and phone for each branch.',
        'hours' => 'Hours',
        'phone' => 'Phone',
        'map' => 'Open on the map',
        'none' => 'No branches are shown right now.',
    ],

    'contact' => [
        'title' => 'Contact Us',
        'headline' => 'Contact Us',
        'intro' => 'We are here to help. Reach out anytime.',
        'social' => 'Social Networks',
        'email' => 'Email',
        'phone' => 'Phone number',
        'whatsapp' => 'WhatsApp',
        'location' => 'Our location',
        'hours' => 'Opening hours',
        'map' => 'Open on the map',
        'form_title' => 'Contact Us',
        'first_name' => 'First name',
        'last_name' => 'Last name',
        'form_phone' => 'Phone number',
        'form_email' => 'Email address',
        'message' => 'Message',
        'send' => 'Send',
        'sent' => 'Thanks, we got your message and will reply soon.',
    ],

    // Terms and privacy moved to lang/en/legal.php (legal-pages step, 2026-12-29)
];
