<?php

// The shop's wording for the admin login. The same message for a wrong password and an unknown email.
return [
    'messages' => [
        'failed' => 'The email or password is not correct.',
    ],
    'notifications' => [
        'throttled' => [
            'title' => 'Too many sign-in attempts',
            'body' => 'Wait :minutes minute(s) and try again.',
        ],
    ],
];
