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
        'intro' => 'At The Line Coffee House, we respect your privacy and are committed to protecting your personal information.',
        'sections' => [
            ['title' => '1. Information We Collect', 'text' => 'We may collect personal information such as your name, email address, phone number, and any details submitted through contact forms or orders.'],
            ['title' => '2. How We Use Your Information', 'text' => 'Your information may be used to:', 'items' => ['Respond to inquiries and orders', 'Improve our services and website experience', 'Send updates, promotions, or announcements (if consent is provided)']],
            ['title' => '3. Data Protection', 'text' => 'We take appropriate security measures to protect your personal information from unauthorized access, disclosure, or misuse.'],
            ['title' => '4. Cookies', 'text' => 'Our website may use cookies to improve user experience and analyze website traffic.'],
            ['title' => '5. Third-Party Services', 'text' => 'We may use trusted third-party services for website analytics, online ordering, or social media integrations.'],
            ['title' => '6. Your Rights', 'text' => 'You may request access, correction, or deletion of your personal information by contacting us directly.'],
            ['title' => '7. Updates to This Policy', 'text' => 'We reserve the right to update this Privacy Policy at any time. Changes will be posted on this page.'],
        ],
    ],

    'legal_contact' => [
        'title' => 'Contact Us',
        'city' => 'Irbid, Jordan',
        'email' => 'Email:',
        'phone' => 'Phone:',
    ],
];
