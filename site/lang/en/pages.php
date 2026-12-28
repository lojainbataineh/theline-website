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

    'terms' => [
        'title' => 'Terms & Conditions',
        'intro' => 'Welcome to The Line Coffee House website. By accessing or using our website, you agree to comply with and be bound by the following terms and conditions.',
        'sections' => [
            ['title' => '1. Website Use', 'text' => 'The content provided on this website is for general information and personal use only. Unauthorized use of this website may result in legal action.'],
            ['title' => '2. Intellectual Property', 'text' => 'All content on this website, including text, logos, images, branding, and design, is the property of The Line Coffee House unless otherwise stated. Reproduction or distribution without permission is prohibited.'],
            ['title' => '3. Products & Services', 'text' => 'We strive to ensure all product descriptions, prices, and availability are accurate. However, we reserve the right to modify or discontinue products or services without prior notice.'],
            ['title' => '4. Orders & Enquiries', 'text' => 'Any online orders or inquiries made through the website are subject to confirmation by our team.'],
            ['title' => '5. Limitation of Liability', 'text' => 'The Line Coffee House is not responsible for any direct or indirect damages resulting from the use of this website or inability to access it.'],
            ['title' => '6. External Links', 'text' => 'Our website may contain links to external websites. We are not responsible for the content or privacy practices of those websites.'],
            ['title' => '7. Changes to Terms', 'text' => 'We reserve the right to update or modify these Terms & Conditions at any time without prior notice.'],
        ],
    ],

    'privacy' => [
        'title' => 'Privacy Policy',
        // Rewritten for what the site really keeps, under Jordan's Personal Data Protection Law No. 24 of 2023 (FEATURE-REVIEW item 5)
        'updated' => 'Last updated: 28 December 2026',
        'intro' => 'This page explains what The Line Coffee House in Irbid keeps through this website, why, who sees it, and how you can ask to see, correct or delete it, under Jordan\'s Personal Data Protection Law No. 24 of 2023.',
        'sections' => [
            ['title' => '1. What we keep', 'text' => 'Only what we need to prepare your order and reach you:', 'items' => [
                'Your name and phone number when you sign in to order.',
                'Your orders: items, options, notes, amount and time, and the table number or your car type and colour if you ordered from there.',
                'Your delivery address and its map pin, only if you choose home delivery.',
                'The transfer receipt image if you pay by CliQ.',
                'Your rating and note for an order, if you choose to rate it.',
                'What you write in the contact form: name, email, phone and message.',
            ]],
            ['title' => '2. Why we use it', 'text' => 'We use your information to:', 'items' => [
                'Prepare your order, deliver or hand it over, and let you follow its status on the site.',
                'Answer your messages and questions.',
                'Improve our service through ratings.',
                'Keep the records the law requires the shop to keep.',
            ]],
            ['title' => '3. Who sees it', 'text' => 'Only the shop\'s team, to prepare your order. We do not sell your information or share it for advertising.'],
            ['title' => '4. Third-Party Services', 'text' => 'We use trusted services that work on our behalf: the hosting company that runs the site, Google Maps when you set a delivery address, Google Fonts to display the site, and a notification service that alerts the shop\'s team to new orders.'],
            ['title' => '5. Cookies', 'text' => 'The site uses only the cookies it needs to work: your sign-in session, language, cart and table session. We use no advertising cookies and do not track you on other sites.'],
            ['title' => '6. How long we keep it', 'text' => 'We keep your information as long as we need it for the reasons above and as long as the law requires the shop\'s records, then we delete it.'],
            ['title' => '7. Your rights', 'text' => 'You can ask to see your information, correct it, delete it, or withdraw your consent to anything optional. Contact us by email or phone below and we will answer as soon as we can. You may also complain to the authority responsible for personal data protection under the law.'],
            ['title' => '8. Keeping it safe', 'text' => 'The site runs over an encrypted connection, and order information can only be opened by the shop team\'s accounts.'],
            ['title' => '9. Changes to this policy', 'text' => 'If this policy changes, we update this page with the date of the last update.'],
        ],
    ],

    'legal_contact' => [
        'title' => 'Contact Us',
        'city' => 'Irbid, Jordan',
        'email' => 'Email:',
        'phone' => 'Phone:',
    ],
];
