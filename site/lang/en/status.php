<?php

/*
| Shop status (open, busy, paused) for the storefront, /ops, the web admin and the app API (Baianati).
*/

return [
    'title' => 'Shop status',
    'state' => [
        'open' => 'Open',
        'busy' => 'Busy',
        'paused' => 'Paused',
    ],
    'state_hint' => [
        'open' => 'Orders come in as usual.',
        'busy' => 'Orders come in, and customers are told they will take a little longer.',
        'paused' => 'The site takes no orders until you open it again.',
    ],
    'extra' => 'Extra wait',
    'extra_n' => '+:n min',
    'duration' => 'For how long?',
    'duration_n' => [
        '30' => '30 minutes',
        '60' => '1 hour',
        '120' => '2 hours',
        'off' => 'Until I turn it off',
    ],
    'busy_label' => 'Busy · +:n min',
    'left' => ':n min left',
    'until_off' => 'Until turned off',
    'set_busy' => 'Set busy',
    'cancel' => 'Cancel',
    'pause_confirm' => 'Pausing closes ordering on the site until you open it again. Sure?',
    'changed_by' => 'Last change: :name · :time',
    'changed_auto' => 'Back to open by itself at :time',
    'history' => 'Recent changes',
    'source' => [
        'app' => 'App',
        'ops' => 'Live orders screen',
        'admin' => 'Web admin',
        'api' => 'Older app version',
        'migration' => 'Carried over from the receiving switch',
    ],
    'someone' => 'System',
    'busy_bar' => 'We are busy right now: your order may take about :n minutes longer',
    'busy_note' => 'We are busy right now. We added :n minutes to the expected preparation time.',
    'busy_changed' => 'The shop just got busy, so the expected preparation time is now :m minutes. Check your order and confirm again.',
    'busy_ended' => 'The shop is back to normal, so the expected preparation time is now :m minutes. Check your order and confirm again.',
];
