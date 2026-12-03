<?php
namespace App\Core;

/**
 * Class Session
 * 
 * Helper statis untuk manajemen session PHP.
 * Menerapkan: Static Method, Encapsulation.
 */
class Session
{
    /** @var bool Apakah session sudah dimulai */
    private static bool $started = false;

    /**
     * Memulai session jika belum aktif.
     */
    public static function start(): void
    {
        if (!self::$started && session_status() === PHP_SESSION_NONE) {
            session_start();
            self::$started = true;
        }
    }

    /**
     * Mengambil nilai dari session.
     * 
     * @param string $key Kunci session
     * @param mixed $default Nilai default jika kunci tidak ditemukan
     * @return mixed
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        self::start();
        return $_SESSION[$key] ?? $default;
    }

    /**
     * Menyimpan nilai ke session.
     * 
     * @param string $key Kunci session
     * @param mixed $value Nilai yang disimpan
     */
    public static function set(string $key, mixed $value): void
    {
        self::start();
        $_SESSION[$key] = $value;
    }

    /**
     * Menghapus nilai dari session.
     * 
     * @param string $key Kunci session
     */
    public static function remove(string $key): void
    {
        self::start();
        unset($_SESSION[$key]);
    }

    /**
     * Mengecek apakah kunci ada di session.
     * 
     * @param string $key Kunci session
     * @return bool
     */
    public static function has(string $key): bool
    {
        self::start();
        return isset($_SESSION[$key]);
    }

    /**
     * Menghancurkan seluruh session (untuk logout).
     */
    public static function destroy(): void
    {
        self::start();
        $_SESSION = [];
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        session_destroy();
        self::$started = false;
    }

    /**
     * Menyimpan flash message (pesan sekali tampil).
     * 
     * @param string $type Tipe pesan (success, danger, warning, info)
     * @param string $message Isi pesan
     */
    public static function setFlash(string $type, string $message): void
    {
        self::set('flash', ['type' => $type, 'message' => $message]);
    }

    /**
     * Mengambil dan menghapus flash message.
     * 
     * @return array|null
     */
    public static function getFlash(): ?array
    {
        $flash = self::get('flash');
        if ($flash !== null) {
            self::remove('flash');
        }
        return $flash;
    }

    /**
     * Mengecek apakah user sudah login.
     * 
     * @return bool
     */
    public static function isLoggedIn(): bool
    {
        return self::has('user_id');
    }

    /**
     * Mendapatkan data user yang sedang login.
     * 
     * @param string $key Kunci data user (user_id, username, role, full_name)
     * @return mixed
     */
    public static function user(string $key = 'user_id'): mixed
    {
        return self::get($key);
    }
}
