<?php

/*
 * Datele magazinului afișate în footer, în „Despre noi” și în politica de confidențialitate.
 * Sunt date de exemplu (proiect de facultate); se pot schimba aici sau din .env.
 */
return [
    'name' => env('APP_NAME', 'PhoneBox'),
    'address' => env('SHOP_ADDRESS', 'bd. Ștefan cel Mare și Sfânt, Chișinău'),
    'phone' => env('SHOP_PHONE', '+373 60 000 000'),
    'email' => env('SHOP_EMAIL', 'contact@phonebox.test'),
    'hours' => [
        ['days' => 'Luni – Vineri', 'time' => '09:00 – 20:00'],
        ['days' => 'Sâmbătă', 'time' => '10:00 – 18:00'],
        ['days' => 'Duminică', 'time' => 'închis'],
    ],
    // coordonatele pentru hartă (centrul Chișinăului)
    'lat' => (float) env('SHOP_LAT', 47.0245),
    'lng' => (float) env('SHOP_LNG', 28.8323),
];
