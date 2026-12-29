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
    'waiter_call' => [
        'title' => 'نداء النادل',
    ],
];
