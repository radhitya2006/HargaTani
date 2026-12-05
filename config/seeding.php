<?php

return [
    'admin_name' => env('ADMIN_NAME', 'Admin HargaTani'),
    'admin_email' => env('ADMIN_EMAIL'),
    'admin_password' => env('ADMIN_PASSWORD'),
    'local_accounts' => [
        'petani' => [
            'name' => env('PETANI_NAME', 'Petani Lokal'),
            'email' => env('PETANI_EMAIL'),
            'password' => env('PETANI_PASSWORD'),
        ],
        'pembeli' => [
            'name' => env('PEMBELI_NAME', 'Pembeli Lokal'),
            'email' => env('PEMBELI_EMAIL'),
            'password' => env('PEMBELI_PASSWORD'),
        ],
    ],
];
