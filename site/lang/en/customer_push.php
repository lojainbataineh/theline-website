<?php

// The customer's order notifications (protocol Step 10, item 30).
return [
    'accepted' => [
        'title' => 'Order #:n accepted ✅',
        'body' => 'Ready at about :t',
        'body_plain' => 'We have started preparing it',
    ],
    'ready' => [
        'title' => 'Order #:n is ready 🛎️',
        'table' => 'We are bringing it to your table now',
        'pickup' => 'Please collect it from the shop',
        'delivery' => 'It leaves with the driver shortly',
        'street' => 'We are bringing it to your car',
    ],
    'cancelled' => [
        'title' => 'Order #:n was cancelled',
        'body' => 'Reason: :reason',
        'body_plain' => 'The shop cancelled the order. Open it for details',
    ],
    'time' => [
        'title' => 'Order #:n has a new time',
        'body' => 'Now ready at about :t',
    ],
    'card_title' => 'Get a notification?',
    'card_text' => 'We will tell you when your order is accepted and when it is ready, even with this page closed.',
    'card_on' => 'Turn on notifications',
    'card_later' => 'Not now',
    'card_done' => 'Done! We will notify you when your order changes.',
    'card_denied' => 'Notifications are blocked in your browser settings.',
    'card_iphone' => 'On iPhone: add the site to your Home Screen first (Share, then “Add to Home Screen”) and open it from there.',
    'card_failed' => 'Notifications could not be turned on right now. Try again in a moment.',
    'install_title' => 'Add The Line to your Home Screen',
    'install_text' => 'Open the menu and follow your order in one tap.',
    'install_btn' => 'Add',
    'install_ios' => 'Tap Share, then “Add to Home Screen”.',
    'install_close' => 'Close',
    'refused_host' => 'This address is not a known push service.',
    'refused_order' => 'Notifications work for an open order only.',
];
