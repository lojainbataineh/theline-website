<?php

/*
| Privacy policy, terms and the cancellation and refund policy (English), approved by Baianati on 2026-12-29; the
| refund policy replaced the no-returns rule on 2026-12-30 (docs/LEGAL-DRAFT.md). Same structure as
| lang/ar/legal.php: an item or section with 'when' shows only while that feature is on (App\Shop\LegalText).
*/

return [
    'updated' => 'Last updated: 30 December 2026',
    'version' => 'Version :version',

    'privacy' => [
        'title' => 'Privacy policy',
        'intro' => 'This page explains, in plain words, what information The Line Coffee House\'s website keeps about you, why, who sees it, and how you can ask to see, correct or delete it, under Jordan\'s Personal Data Protection Law No. 24 of 2023.',
        'sections' => [
            ['id' => 'who', 'title' => 'Who we are', 'text' => 'The Line Coffee House (ذا لاين كوفي هاوس), a coffee house on :address. We are responsible for your information on this website.', 'contact' => true],
            ['id' => 'collect', 'title' => 'What we collect and why', 'text' => 'We keep only what we need to prepare your order and reach you:', 'items' => [
                ['lead' => 'Your name and phone number', 'text' => 'when you sign in to order: to know your order and call you about it.'],
                ['lead' => 'Your order:', 'text' => 'items, options, notes, amount, time and how you receive it (at your table or pickup at the branch), and the table number and number of people for table orders: to prepare and hand over the order, to let you follow it, and for the shop\'s records.'],
                ['lead' => 'Waiter calls:', 'text' => 'the table number and your note, if you write one.'],
                ['lead' => 'Your rating:', 'text' => 'stars, reasons and comment, only if you choose to rate. Once the shop approves a rating, it may appear on the About page with your first name only and never your phone number.'],
                ['lead' => '"Contact us" messages:', 'text' => 'name, email, phone and message: to answer you.'],
                ['lead' => 'Technical information:', 'text' => 'IP address and browser type during your visit: to run and protect the website.'],
                ['when' => 'delivery', 'lead' => 'Your delivery address', 'text' => 'and its pin on the map: to work out the delivery fee and deliver.'],
                ['when' => 'cliq', 'lead' => 'A photo of your transfer receipt', 'text' => 'when you pay by CliQ: to confirm the payment.'],
                ['when' => 'loyalty', 'lead' => 'Your points record:', 'text' => 'the loyalty points you earned and used, linked to your phone number.'],
            ], 'note' => 'We never ask for an identity document or bank card details.'],
            ['id' => 'share', 'title' => 'Who sees your information', 'items' => [
                ['lead' => 'The shop\'s team:', 'text' => 'sees your order, name and number to prepare it and call you if needed.'],
                ['when' => 'delivery', 'lead' => 'The person delivering:', 'text' => 'sees your name, number and address.'],
                ['lead' => 'The hosting company:', 'text' => 'the website and its database run on it, and it works for us only.'],
                ['lead' => 'Google Firebase:', 'text' => 'sends the new-order alert to the team\'s phones. The alert carries the order number, place, your name and the total.'],
                ['lead' => 'Google Fonts:', 'text' => 'the website\'s fonts load from Google, which receives your IP address and browser type.'],
                ['when' => 'delivery', 'lead' => 'Google Maps:', 'text' => 'to pick the delivery point and work out the distance.'],
                ['lead' => 'WhatsApp:', 'text' => 'the WhatsApp button opens a chat with us in WhatsApp; what you write there is covered by WhatsApp\'s policy.'],
            ], 'note' => 'We do not sell your information or give it to anyone for advertising.'],
            ['id' => 'cookies', 'title' => 'Cookies and browser storage', 'text' => 'We use only the cookies the website needs to work:', 'items' => [
                ['lead' => 'Session cookie:', 'text' => 'keeps your sign-in, bag, language and table session; it ends after 2 hours without use.'],
                ['lead' => 'Device cookie:', 'text' => 'recognises your browser once you order, so only you see your orders there. It lasts a year; if you delete it, earlier orders no longer show on this device.'],
                ['lead' => 'Security cookie (XSRF-TOKEN):', 'text' => 'protects forms from forged use.'],
            ], 'note' => 'We use no advertising or cross-site tracking cookies, no visitor analytics, and store nothing else in your browser.'],
            ['id' => 'keep', 'title' => 'How long we keep information', 'items' => [
                ['text' => 'Orders and their details, with ratings and waiter calls: :order_years years from the order date, for the shop\'s records, then deleted.'],
                ['when' => 'loyalty', 'text' => 'The loyalty points record: kept while your account exists, because your balance is counted from it, and deleted if you ask us to delete your account.'],
                ['text' => '"Contact us" messages: 1 year, then deleted.'],
                ['text' => 'Sessions: end after 2 hours without use and are deleted from the server.'],
                ['text' => 'If you ask us to delete your information sooner, we do, except what the law requires us to keep.'],
            ]],
            ['id' => 'protect', 'title' => 'How we protect it', 'text' => 'The website runs over an encrypted connection (HTTPS), and only the shop team\'s password-protected accounts can see orders. No system is fully secure; if a breach affects your information, we will tell you and the competent authority as the law requires.'],
            ['id' => 'rights', 'title' => 'Your rights', 'text' => 'Under Law No. 24 of 2023 you may:', 'items' => [
                ['text' => 'See your information and get a copy of it.'],
                ['text' => 'Correct it if it is wrong.'],
                ['text' => 'Ask us to delete it when we are not required to keep it.'],
                ['text' => 'Withdraw your consent to anything optional, such as a rating.'],
                ['text' => 'Object to how your information is used.'],
                ['text' => 'Complain to the competent personal data protection authority.'],
            ], 'note' => 'How to ask: write to us by email, or on WhatsApp from the number you ordered with, so we can check the information is yours. We answer as soon as we can and within the period the law sets.'],
            ['id' => 'marketing', 'title' => 'Marketing messages', 'text' => 'We do not send marketing messages; we contact you only about your order. If we ever send marketing messages, it will be only with your prior consent and with an easy way to stop them at any time.'],
            ['id' => 'changes', 'title' => 'Changes to this policy', 'text' => 'When this policy changes, we publish the new text on this page with the date of the last update, and explain important changes on the website.'],
        ],
    ],

    'terms' => [
        'title' => 'Terms and conditions',
        'intro' => 'By using The Line Coffee House\'s website and ordering from it, you agree to these terms. Please read them before you order.',
        'sections' => [
            ['id' => 'use', 'title' => 'Using the website and your account', 'items' => [
                ['text' => 'The website is for ordering from the coffee house, for personal use.'],
                ['text' => 'To order, you sign in with your name and phone number. Use a correct number of your own: the team calls it about your order, and your orders are linked to it.'],
                ['when' => 'loyalty', 'text' => 'Your loyalty points are linked to your phone number too.'],
                ['text' => 'You are responsible for what you enter: name, number and table number.'],
                ['when' => 'delivery', 'text' => 'For delivery, you are responsible for a correct address and map pin.'],
                ['text' => 'Fake or nuisance orders are not allowed, and we may cancel them.'],
            ]],
            ['id' => 'items', 'title' => 'Items', 'items' => [
                ['text' => 'Pictures are for illustration; an item may look slightly different from its picture, or from one screen to another.'],
                ['text' => 'Check the item, its size, options (such as sugar, milk and extras) and description before you confirm.'],
                ['text' => 'If you are allergic to any ingredient, write it in the order notes or ask the team before ordering.'],
            ]],
            ['id' => 'prices', 'title' => 'Prices', 'items' => [
                ['text' => 'Prices are in Jordanian dinars, as shown on the website when you order.'],
                ['when' => 'person_fee', 'text' => 'Table orders by QR code carry a fee of :fee JOD per person, shown in the order summary.'],
                ['when' => 'delivery', 'text' => 'The delivery fee depends on the distance and is shown before you confirm.'],
                ['text' => 'The full amount due is shown before you confirm.'],
                ['text' => 'Offers run for a set time, as shown on the website.'],
            ]],
            ['id' => 'orders', 'title' => 'Orders, confirmation and payment', 'items' => [
                ['text' => 'Your order reaches the shop and stays "pending" until the team accepts it. Acceptance depends on the items being available and on the shop taking orders at that time.'],
                ['text' => 'The shop may refuse or cancel an order when an item is unavailable or the details are wrong; you will see this on the order page.'],
                ['text' => ':payments'],
            ]],
            ['id' => 'receiving', 'title' => 'Receiving your order', 'items' => [
                ['lead' => 'At your table:', 'text' => 'after you scan the QR code on your table, the team brings your order to the table. A table session lasts :minutes minutes.'],
                ['when' => 'pickup', 'lead' => 'Pickup:', 'text' => 'you collect your order from the coffee house on :address.'],
                ['when' => 'delivery', 'lead' => 'Delivery:', 'text' => 'we deliver within the areas the website shows; the fee is shown before you confirm.'],
                ['text' => 'The preparation or delivery time shown is an estimate, not a promised time.'],
                ['when' => 'no_delivery', 'text' => 'Home delivery is not available at the moment.'],
            ]],
            ['id' => 'cancel', 'title' => 'Cancelling an order', 'items' => [
                ['text' => 'You can cancel your order yourself on the order page while it is "pending", that is, before the shop accepts it.'],
                ['text' => 'After that, contact the shop by phone or WhatsApp. The team can cancel the order if it has not started preparing it.'],
            ]],
            ['id' => 'refunds', 'title' => 'Cancellations and refunds', 'text' => 'When you can cancel your order, what to do if an item is wrong, missing or faulty, and how we refund you: it is all in the cancellation and refund policy, which is part of these terms.', 'highlight' => true, 'link' => ['route' => 'refunds', 'label' => 'Cancellation and refund policy']],
            ['id' => 'points', 'when' => 'loyalty', 'title' => 'Loyalty points', 'text' => 'You earn points on your completed orders and use them for rewards when ordering, under the points terms. Points have no cash value and cannot be exchanged for money.', 'link' => ['route' => 'points.terms', 'label' => 'Points terms']],
            ['id' => 'general', 'title' => 'General', 'items' => [
                ['lead' => 'Ratings:', 'text' => 'your rating reaches the shop first and may be published on the About page once the shop approves it, with your first name only. The shop may hide any rating and never edits your words. Please be polite and do not include other people\'s personal details.'],
                ['lead' => 'Pictures and logo:', 'text' => 'the website\'s pictures, The Line\'s logo and its design belong to The Line Coffee House and may not be copied or used commercially without our permission.'],
                ['lead' => 'Availability:', 'text' => 'we try to keep the website running, but it may stop at times for maintenance or for reasons outside our control.'],
                ['lead' => 'Changes:', 'text' => 'we publish any change on this page with the date of the last update. Each order follows the terms in force when it is confirmed.'],
                ['lead' => 'Law:', 'text' => 'these terms are governed by Jordanian law, and the competent Jordanian courts decide any dispute.'],
            ]],
        ],
    ],

    /*
    | Cancellation and refund policy (/refund-policy). {COMPLAINT_TIME} and {REFUND_DAYS} are the shop's to decide.
    */
    'refunds' => [
        'title' => 'Cancellation and refund policy',
        'intro' => 'When you can cancel an order from The Line Coffee House, what happens if an item is wrong, missing or faulty, and how we refund you.',
        'sections' => [
            ['id' => 'cancel', 'title' => 'Cancelling an order', 'items' => [
                ['text' => 'You can cancel your order free of charge on the order page before the shop accepts it, that is, while it is "pending".'],
                ['text' => 'After the shop accepts it, contact us by phone or WhatsApp.'],
            ]],
            ['id' => 'wrong', 'title' => 'Wrong, missing or faulty items', 'text' => 'Tell us within {COMPLAINT_TIME} of receiving your order, on WhatsApp, by phone or at the counter, and we will replace the item or refund its price.', 'contact' => true],
            ['id' => 'shop-cancel', 'title' => 'Orders the shop cancels', 'text' => 'If the shop cancels your order, we refund it in full.'],
            ['id' => 'how', 'title' => 'How we refund', 'items' => [
                ['lead' => 'Cash orders:', 'text' => 'refunded in cash at the shop.'],
                ['lead' => 'Card orders', 'text' => '(when card payment is active): refunded to the same card within {REFUND_DAYS} working days.'],
            ]],
            ['id' => 'mind', 'title' => 'Change of mind', 'text' => 'We do not refund an order because of a change of mind after it is prepared, because food and drinks are made fresh for each order.'],
            ['id' => 'law', 'title' => 'Your rights under the law', 'text' => 'This policy does not reduce any right given to consumers by Jordanian law.'],
        ],
    ],

    'payments' => [
        'cash_only' => 'Payment is cash on receipt only.',
        'list' => 'The payment methods available are the ones shown when you confirm: :methods.',
    ],

    'contact' => [
        'title' => 'Contact us',
        'phone' => 'Phone:',
        'whatsapp' => 'WhatsApp:',
        'email' => 'Email:',
    ],

    'refunds_link' => 'Cancellation and refund policy',
    'accept' => 'I have read and agree to the :terms and the :refunds',
    'accept_terms' => 'terms and conditions',
    'accept_refunds' => 'cancellation and refund policy',
    'accept_required' => 'Please agree to the terms and conditions and the cancellation and refund policy before confirming the order.',
];
