<?php
namespace App\Core;

/**
 * Class Config
 *
 * Memuat konfigurasi aplikasi dari config/config.php (atau config.example.php)
 * dan mendukung override otomatis via environment variable untuk Docker.
 * Menerapkan: Static Method, Encapsulation.
 */
class Config
{
    /** @var array|null Cache konfigurasi yang sudah dimuat */
    private static ?array $cache = null;

    /**
     * Memuat konfigurasi aplikasi.
     *
     * @return array
     */
    public static function load(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $root        = __DIR__ . '/../..';
        $localFile   = $root . '/config/config.php';
        $exampleFile = $root . '/config/config.example.php';

        if (file_exists($localFile)) {
            $config = require $localFile;
        } elseif (file_exists($exampleFile)) {
            $config = require $exampleFile;
        } else {
            throw new \RuntimeException('File konfigurasi tidak ditemukan.');
        }

        // Override otomatis saat berjalan di container Docker (atau via env vars)
        $isDocker = getenv('DOCKER_ENV') === 'true' || getenv('DB_HOST') !== false;
        if ($isDocker) {
            if (($baseUrl = getenv('APP_BASE_URL')) !== false && $baseUrl !== '') {
                $config['base_url'] = $baseUrl;
            }
            $config['db']['host'] = getenv('DB_HOST') ?: ($config['db']['host'] ?? 'db');
            $config['db']['port'] = getenv('DB_PORT') ?: ($config['db']['port'] ?? '3306');
            $config['db']['name'] = getenv('DB_NAME') ?: ($config['db']['name'] ?? 'hotel_reservation');
            $config['db']['user'] = getenv('DB_USER') ?: ($config['db']['user'] ?? 'root');

            $envPass = getenv('DB_PASS');
            if ($envPass !== false) {
                $config['db']['pass'] = $envPass;
            }
        }

        self::$cache = $config;
        return self::$cache;
    }
}
