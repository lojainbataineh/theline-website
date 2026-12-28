<?php

/*
| Push notifications to the team's dashboard app.
*/
return [
    'new_order' => [
        'title' => 'New order :n',
        'body' => ':place · :name · :total JOD',
    ],
    'order_withdrawn' => [
        'title' => 'The customer cancelled order :n',
    ],
    'waiter_call' => [
        'title' => 'Waiter call',
    ],
];
