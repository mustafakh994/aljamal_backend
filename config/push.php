<?php

return [
    'vapid' => [
        'subject' => env('PUSH_VAPID_SUBJECT'),
        'public_key' => env('PUSH_VAPID_PUBLIC_KEY'),
        'private_key' => env('PUSH_VAPID_PRIVATE_KEY'),
    ],

    'pusher_beams' => [
        'instance_id' => env('PUSHER_BEAMS_INSTANCE_ID'),
        'secret_key' => env('PUSHER_BEAMS_SECRET_KEY'),
        'default_interest' => env('PUSHER_BEAMS_DEFAULT_INTEREST', 'hello'),
    ],
];
