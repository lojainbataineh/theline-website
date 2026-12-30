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
    'new_message' => [
        'title' => 'New message from :name',
    ],
    'new_rating' => [
        'title' => 'New rating :stars',
    ],
    'waiter_call' => [
        'title' => 'Waiter call',
    ],
];
