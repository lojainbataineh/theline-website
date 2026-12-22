<?php

/*
| Orders: statuses, channels, success page and "my orders" (English). Status names as on Baianati Platform.
*/

return [
    'status' => [
        'pending' => 'Pending',
        'confirmed' => 'Confirmed',
        'processing' => 'Processing',
        'ready' => 'Ready',
        'on_the_way' => 'On the way',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ],
    'channel' => [
        'delivery' => 'Fast delivery',
        'pickup' => 'Pickup from the branch',
        'table' => 'Table order',
        'street' => 'Street sales unit',
    ],
    'payment_status' => [
        'unpaid' => 'Pay on delivery or pickup',
        'awaiting_review' => 'CliQ receipt waiting for review',
        'paid' => 'Paid',
        'rejected' => 'Payment rejected',
    ],

    'closed' => 'The shop is not taking orders right now. Please try again shortly or call us.',
    'closed_bar' => 'Not taking orders right now',

    'placed_title' => 'We got your order!',
    'placed_l' => 'Your order reached the shop. We start as soon as it is confirmed.',
    'number' => 'Order number',
    'reference' => 'Order code',
    'prep' => 'Expected preparation time',
    'track_all' => 'Track orders',

    'mine' => 'My orders',
    'mine_l' => 'Follow your orders here.',
    'none' => 'You have no orders yet.',
    'signin_first' => 'Sign in from the cart to see your orders.',
    'order' => 'Order',
    'placed_at' => 'Placed',
    'where' => 'Delivery method',
    'payment' => 'Payment',
    'items' => 'Items',
    'notes' => 'Order notes',
    'subtotal' => 'Subtotal',
    'fee' => 'Delivery fee',
    'people' => 'Persons',
    'person_fee' => 'Person count charge',
    'total' => 'Total',
    'cancelled_l' => 'This order was cancelled.',
    'reason' => 'Reason',
    'auto' => 'This page updates by itself.',
    'view' => 'View order',
    'car' => 'Car',
    'address' => 'Address',
];
