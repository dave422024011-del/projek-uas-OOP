<?php
namespace App\Core;

use PDO;
use PDOException;

/**
 * Class Database
 * 
 * Singleton pattern untuk koneksi database PDO.
 * Menerapkan: Static Method, Constructor, Encapsulation, try-catch.
 */
class Database
{
    /** @var Database|null Instance tunggal (Singleton) */
    private static ?Database $instance = null;

    /** @var PDO Koneksi PDO */
    private PDO $pdo;

    /** @var array Konfigurasi database */
    private array $config;

    /**
     * Constructor (private untuk Singleton pattern).
     * 
     * @param array $config Konfigurasi database dari config.php
     * @throws PDOException Jika koneksi gagal
     */
    private function __construct(array $config)
    {
        $this->config = $config;

        try {
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                $config['host'],
                $config['port'],
                $config['name'],
                $config['charset']
            );

            $this->pdo = new PDO($dsn, $config['user'], $config['pass'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            throw new PDOException(
                "Koneksi database gagal: " . $e->getMessage(),
                (int) $e->getCode()
            );
        }
    }

    /**
     * Mendapatkan instance tunggal Database (Singleton + Static Method).
     * 
     * @param array $config Konfigurasi database (hanya dibutuhkan saat pertama kali)
     * @return self
     */
    public static function getInstance(array $config = []): self
    {
        if (self::$instance === null) {
            self::$instance = new self($config);
        }
        return self::$instance;
    }

    /**
     * Mendapatkan objek PDO untuk query.
     * 
     * @return PDO
     */
    public function getConnection(): PDO
    {
        return $this->pdo;
    }

    /**
     * Menjalankan prepared statement dengan parameter binding.
     * 
     * @param string $sql Query SQL dengan placeholder (?)
     * @param array $params Parameter untuk binding
     * @return \PDOStatement
     */
    public function query(string $sql, array $params = []): \PDOStatement
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /**
     * Mendapatkan ID terakhir yang di-insert.
     * 
     * @return string
     */
    public function lastInsertId(): string
    {
        return $this->pdo->lastInsertId();
    }

    /**
     * Memulai transaksi database.
     */
    public function beginTransaction(): void
    {
        $this->pdo->beginTransaction();
    }

    /**
     * Commit transaksi database.
     */
    public function commit(): void
    {
        $this->pdo->commit();
    }

    /**
     * Rollback transaksi database.
     */
    public function rollback(): void
    {
        $this->pdo->rollBack();
    }

    // Mencegah clone & unserialize (mempertahankan Singleton)
    private function __clone() {}
    public function __wakeup()
    {
        throw new \Exception("Tidak dapat melakukan unserialize pada Singleton Database.");
    }
}
