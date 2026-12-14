<?php
/**
 * ============================================================
 * FRONT CONTROLLER (Entry Point)
 * Aplikasi Reservasi Hotel — UAS PBO
 * ============================================================
 * 
 * Semua request masuk melalui file ini.
 * Tugas: Autoloading class, memuat konfigurasi, mendaftarkan
 * route, dan menjalankan Router.
 */

// ============================================================
// 1. ERROR REPORTING (tampilkan error saat development)
// ============================================================
error_reporting(E_ALL);
ini_set('display_errors', '1');

// ============================================================
// 2. AUTOLOADER PSR-4 SEDERHANA (spl_autoload_register)
//    Memetakan namespace App\ ke folder src/
// ============================================================
spl_autoload_register(function (string $className) {
    // Namespace prefix -> direktori dasar
    $prefix  = 'App\\';
    $baseDir = __DIR__ . '/../src/';

    // Jika class bukan milik namespace App\, skip
    $len = strlen($prefix);
    if (strncmp($prefix, $className, $len) !== 0) {
        return;
    }

    // Ambil nama class relatif dari namespace
    $relativeClass = substr($className, $len);

    // Ubah namespace separator (\) menjadi directory separator (/)
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

    // Muat file jika ada
    if (file_exists($file)) {
        require $file;
    }
});

// Autoload Composer (opsional) — dipakai jika Dompdf dipasang untuk invoice PDF
$composerAutoload = __DIR__ . '/../vendor/autoload.php';
if (file_exists($composerAutoload)) {
    require $composerAutoload;
}

// ============================================================
// 3. MUAT KONFIGURASI
// ============================================================
$configFile = __DIR__ . '/../config/config.php';
if (!file_exists($configFile)) {
    die('<h2>File config/config.php tidak ditemukan.</h2>'
      . '<p>Salin <code>config/config.example.php</code> menjadi <code>config/config.php</code> '
      . 'dan sesuaikan pengaturan database Anda.</p>');
}

$config = require $configFile;

// ============================================================
// 4. INISIALISASI DATABASE (Singleton)
// ============================================================
use App\Core\Database;
use App\Core\Router;
use App\Core\Session;

try {
    Database::getInstance($config['db']);
} catch (\PDOException $e) {
    die('<h2>Koneksi Database Gagal</h2><p>' . $e->getMessage() . '</p>');
}

// ============================================================
// 5. MULAI SESSION
// ============================================================
Session::start();

// ============================================================
// 6. DAFTARKAN ROUTES
// ============================================================
$router = new Router($config['base_url']);

// --- Halaman Utama ---
$router->get('/',                        'DashboardController', 'index');
$router->get('/dashboard',               'DashboardController', 'index');
$router->get('/dashboard/notifications', 'DashboardController', 'notifications');

// --- Auth (Login / Logout / Profile) ---
$router->get('/auth/login',            'AuthController', 'loginForm');
$router->post('/auth/login',           'AuthController', 'login');
$router->get('/auth/logout',           'AuthController', 'logout');
$router->get('/auth/profile',          'AuthController', 'profile');
$router->post('/auth/profile/update',  'AuthController', 'updateProfile');
$router->post('/auth/change-password', 'AuthController', 'changePassword');

// --- Staff / Users (Khusus Admin) ---
$router->get('/users',              'UserController', 'index');
$router->get('/users/create',       'UserController', 'create');
$router->post('/users/store',       'UserController', 'store');
$router->get('/users/edit/{id}',    'UserController', 'edit');
$router->post('/users/update/{id}', 'UserController', 'update');
$router->get('/users/detail/{id}',  'UserController', 'detail');
$router->post('/users/delete/{id}', 'UserController', 'destroy');

// --- Tipe Kamar (Room Types) ---
$router->get('/room-types',              'RoomTypeController', 'index');
$router->get('/room-types/create',       'RoomTypeController', 'create');
$router->post('/room-types/store',       'RoomTypeController', 'store');
$router->get('/room-types/edit/{id}',    'RoomTypeController', 'edit');
$router->post('/room-types/update/{id}', 'RoomTypeController', 'update');
$router->get('/room-types/detail/{id}',  'RoomTypeController', 'detail');
$router->post('/room-types/delete/{id}', 'RoomTypeController', 'destroy');

// --- Kamar (Rooms) ---
$router->get('/rooms',              'RoomController', 'index');
$router->get('/rooms/create',       'RoomController', 'create');
$router->post('/rooms/store',       'RoomController', 'store');
$router->get('/rooms/edit/{id}',    'RoomController', 'edit');
$router->post('/rooms/update/{id}', 'RoomController', 'update');
$router->get('/rooms/detail/{id}',  'RoomController', 'detail');
$router->post('/rooms/delete/{id}', 'RoomController', 'destroy');

// --- Tamu (Guests) ---
$router->get('/guests',              'GuestController', 'index');
$router->get('/guests/create',       'GuestController', 'create');
$router->post('/guests/store',       'GuestController', 'store');
$router->get('/guests/edit/{id}',    'GuestController', 'edit');
$router->post('/guests/update/{id}', 'GuestController', 'update');
$router->get('/guests/detail/{id}',  'GuestController', 'detail');
$router->post('/guests/delete/{id}', 'GuestController', 'destroy');

// --- Reservasi (Reservations) ---
$router->get('/reservations',                    'ReservationController', 'index');
$router->get('/reservations/export',             'ReservationController', 'exportCsv');
$router->get('/reservations/create',             'ReservationController', 'create');
$router->post('/reservations/store',             'ReservationController', 'store');
$router->get('/reservations/edit/{id}',          'ReservationController', 'edit');
$router->post('/reservations/update/{id}',       'ReservationController', 'update');
$router->get('/reservations/detail/{id}',        'ReservationController', 'detail');
$router->post('/reservations/delete/{id}',       'ReservationController', 'destroy');
$router->post('/reservations/confirm/{id}',      'ReservationController', 'confirm');
$router->post('/reservations/check-in/{id}',     'ReservationController', 'checkIn');
$router->post('/reservations/check-out/{id}',    'ReservationController', 'checkOut');
$router->post('/reservations/cancel/{id}',       'ReservationController', 'cancel');
$router->get('/reservations/invoice/{id}',       'ReservationController', 'invoice');

// --- Email Logs ---
$router->get('/email-logs', 'ReservationController', 'emailLogs');

// --- REST API Sederhana (Bonus) ---
$router->get('/api/rooms',                'ApiController', 'rooms');
$router->get('/api/reservations/{code}',  'ApiController', 'reservationByCode');
$router->get('/api/quote',                'ApiController', 'quote');

// ============================================================
// 7. DISPATCH (Jalankan Router)
// ============================================================
try {
    $router->dispatch();
} catch (\App\Exceptions\AppException $e) {
    Session::setFlash('danger', $e->getMessage());
    header('Location: ' . $config['base_url'] . '/dashboard');
    exit;
} catch (\Exception $e) {
    // Error tak terduga
    if ($config['debug'] ?? true) {
        die('<h2>Error</h2><pre>' . $e->getMessage() . "\n" . $e->getTraceAsString() . '</pre>');
    }
    http_response_code(500);
    require __DIR__ . '/../views/errors/500.php';
}
