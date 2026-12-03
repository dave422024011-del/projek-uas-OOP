<?php
namespace App\Core;

/**
 * Abstract Class BaseController
 * 
 * Class dasar untuk semua Controller.
 * Menerapkan: Abstraction (abstract class), Inheritance,
 *             Encapsulation (protected property), Constructor.
 */
abstract class BaseController
{
    /** @var string Base URL untuk redirect dan asset */
    protected string $baseUrl;

    /** @var array Konfigurasi aplikasi */
    protected array $config;

    /**
     * Constructor — memuat konfigurasi dan cek session.
     */
    public function __construct()
    {
        $this->config  = require __DIR__ . '/../../config/config.php';
        $this->baseUrl = rtrim($this->config['base_url'], '/');
        Session::start();
    }

    /**
     * Merender file view dengan data.
     * 
     * @param string $view Path view relatif dari folder views/ (misal: 'rooms/index')
     * @param array $data Data yang dikirim ke view (di-extract menjadi variabel)
     */
    protected function view(string $view, array $data = []): void
    {
        // Variabel global yang selalu tersedia di semua view
        $data['baseUrl']  = $this->baseUrl;
        $data['appName']  = $this->config['app_name'] ?? 'HotelKu';
        $data['flash']    = Session::getFlash();
        $data['authUser'] = Session::isLoggedIn() ? [
            'id'        => Session::get('user_id'),
            'username'  => Session::get('username'),
            'full_name' => Session::get('full_name'),
            'role'      => Session::get('role'),
        ] : null;

        extract($data);

        $viewFile = __DIR__ . '/../../views/' . str_replace('.', '/', $view) . '.php';
        if (!file_exists($viewFile)) {
            throw new \RuntimeException("View file '{$view}' tidak ditemukan.");
        }

        require $viewFile;
    }

    /**
     * Redirect ke URL tertentu.
     * 
     * @param string $path Path relatif (misal: '/rooms' atau '/auth/login')
     */
    protected function redirect(string $path): void
    {
        header('Location: ' . $this->baseUrl . $path);
        exit;
    }

    /**
     * Guard: mengharuskan user sudah login.
     * Jika belum login, redirect ke halaman login.
     */
    protected function requireLogin(): void
    {
        if (!Session::isLoggedIn()) {
            Session::setFlash('warning', 'Silakan login terlebih dahulu.');
            $this->redirect('/auth/login');
        }
    }

    /**
     * Guard: mengharuskan user memiliki role tertentu.
     * 
     * @param string|array $roles Role yang diizinkan (misal: 'admin' atau ['admin', 'resepsionis'])
     */
    protected function requireRole(string|array $roles): void
    {
        $this->requireLogin();

        $roles = (array) $roles;
        $userRole = Session::get('role');

        if (!in_array($userRole, $roles)) {
            Session::setFlash('danger', 'Anda tidak memiliki akses ke halaman ini.');
            $this->redirect('/dashboard');
        }
    }

    /**
     * Mengirim response JSON (untuk API atau AJAX).
     * 
     * @param mixed $data Data yang dikirim
     * @param int $statusCode HTTP status code
     */
    protected function json(mixed $data, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }

    /**
     * Mendapatkan data dari POST request (dengan sanitasi).
     * 
     * @param string $key Nama field
     * @param mixed $default Nilai default
     * @return mixed
     */
    protected function input(string $key, mixed $default = ''): mixed
    {
        $value = $_POST[$key] ?? $default;
        if (is_string($value)) {
            return Validator::sanitize($value);
        }
        return $value;
    }

    /**
     * Mendapatkan data dari GET request (query string).
     * 
     * @param string $key Nama parameter
     * @param mixed $default Nilai default
     * @return mixed
     */
    protected function queryParam(string $key, mixed $default = ''): mixed
    {
        $value = $_GET[$key] ?? $default;
        if (is_string($value)) {
            return Validator::sanitize($value);
        }
        return $value;
    }
}
