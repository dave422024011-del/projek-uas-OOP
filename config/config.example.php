<?php
/**
 * Template konfigurasi aplikasi.
 * Salin file ini menjadi config.php dan sesuaikan dengan environment lokal.
 */

return [
    'app_name' => 'HotelKu - Sistem Reservasi Hotel',
    'base_url' => 'http://localhost/projek-uas-OOP/public',

    'db' => [
        'host' => '127.0.0.1',
        'port' => '3306',
        'name' => 'hotel_reservation',
        'user' => 'root',
        'pass' => '',
        'charset' => 'utf8mb4',
    ],
];
