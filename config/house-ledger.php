<?php

return [
    // The single login. Used by the seeder and by `php artisan ledger:user`.
    'user' => [
        'name' => env('LEDGER_USER_NAME', 'Izwan'),
        'email' => env('LEDGER_USER_EMAIL', 'owner@example.com'),
        'password' => env('LEDGER_USER_PASSWORD'),
    ],
];
