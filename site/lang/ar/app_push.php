<?php

/*
| Push notifications to the team's dashboard app.
*/
return [
    'new_order' => [
        'title' => 'طلب جديد :n',
        'body' => ':place · :name · :total د.أ',
    ],
    'order_withdrawn' => [
        'title' => 'ألغى العميل الطلب :n',
    ],
    'new_message' => [
        'title' => 'رسالة جديدة من :name',
    ],
    'new_rating' => [
        'title' => 'تقييم جديد :stars',
    ],
    'waiter_call' => [
        'title' => 'نداء النادل',
    ],
];
