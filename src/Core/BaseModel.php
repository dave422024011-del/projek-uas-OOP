<?php
namespace App\Core;

use App\Exceptions\AppException;

/**
 * Abstract Class BaseModel
 * 
 * Class dasar untuk semua Model (entitas database).
 * Menerapkan: Abstraction (abstract class + abstract method),
 *             Inheritance (akan di-extend oleh User, Room, dll.),
 *             Encapsulation (protected property + getter),
 *             Constructor.
 */
abstract class BaseModel
{
    /** @var Database Koneksi database */
    protected Database $db;

    /** @var string Nama tabel di database */
    protected string $table;

    /** @var string Primary key tabel */
    protected string $primaryKey = 'id';

    /** @var array Kolom yang boleh diisi (mass assignment protection) */
    protected array $fillable = [];

    /**
     * Constructor — menerima koneksi Database.
     */
    public function __construct()
    {
        $config = require __DIR__ . '/../../config/config.php';
        $this->db = Database::getInstance($config['db']);
    }

    // ======================================================
    // ABSTRACT METHODS — wajib di-override oleh child class
    // (Menerapkan: Abstraction + Polymorphism)
    // ======================================================

    /**
     * Validasi data sebelum disimpan.
     * Setiap model WAJIB mengimplementasikan aturan validasi sendiri.
     * 
     * @param array $data Data yang akan divalidasi
     * @return bool
     * @throws AppException Jika validasi gagal
     */
    abstract public function validate(array $data): bool;

    /**
     * Mendapatkan ringkasan objek model (untuk tampilan list / log).
     * Setiap model WAJIB mengimplementasikan format ringkasannya sendiri.
     * 
     * @param array $data Data record
     * @return string
     */
    abstract public function getSummary(array $data): string;

    // ======================================================
    // CRUD METHODS — reusable oleh semua child class
    // ======================================================

    /**
     * Mengambil semua data dari tabel.
     * 
     * @param string $orderBy Kolom untuk pengurutan
     * @param string $direction Arah urutan (ASC / DESC)
     * @return array
     */
    public function findAll(string $orderBy = 'id', string $direction = 'DESC'): array
    {
        $direction = strtoupper($direction) === 'ASC' ? 'ASC' : 'DESC';
        $sql = "SELECT * FROM `{$this->table}` ORDER BY `{$orderBy}` {$direction}";
        return $this->db->query($sql)->fetchAll();
    }

    /**
     * Mengambil data berdasarkan ID (Primary Key).
     * 
     * @param int $id
     * @return array|null
     */
    public function findById(int $id): ?array
    {
        $sql = "SELECT * FROM `{$this->table}` WHERE `{$this->primaryKey}` = ?";
        $result = $this->db->query($sql, [$id])->fetch();
        return $result ?: null;
    }

    /**
     * Mengambil data berdasarkan kondisi WHERE.
     * 
     * @param string $column Nama kolom
     * @param mixed $value Nilai yang dicari
     * @return array
     */
    public function findBy(string $column, mixed $value): array
    {
        $sql = "SELECT * FROM `{$this->table}` WHERE `{$column}` = ?";
        return $this->db->query($sql, [$value])->fetchAll();
    }

    /**
     * Mengambil satu data berdasarkan kondisi WHERE.
     * 
     * @param string $column Nama kolom
     * @param mixed $value Nilai yang dicari
     * @return array|null
     */
    public function findOneBy(string $column, mixed $value): ?array
    {
        $sql = "SELECT * FROM `{$this->table}` WHERE `{$column}` = ? LIMIT 1";
        $result = $this->db->query($sql, [$value])->fetch();
        return $result ?: null;
    }

    /**
     * Menyimpan data baru ke database (INSERT).
     * 
     * @param array $data Associative array [kolom => nilai]
     * @return int ID yang baru di-insert
     * @throws AppException Jika validasi gagal
     */
    public function create(array $data): int
    {
        $this->validate($data);

        // Filter hanya kolom yang ada di $fillable
        $filtered = array_intersect_key($data, array_flip($this->fillable));

        $columns = implode('`, `', array_keys($filtered));
        $placeholders = implode(', ', array_fill(0, count($filtered), '?'));

        $sql = "INSERT INTO `{$this->table}` (`{$columns}`) VALUES ({$placeholders})";
        $this->db->query($sql, array_values($filtered));

        return (int) $this->db->lastInsertId();
    }

    /**
     * Memperbarui data berdasarkan ID (UPDATE).
     * 
     * @param int $id ID record yang diupdate
     * @param array $data Data baru
     * @return bool
     * @throws AppException Jika validasi gagal
     */
    public function update(int $id, array $data): bool
    {
        $this->validate($data);

        $filtered = array_intersect_key($data, array_flip($this->fillable));

        $setParts = [];
        foreach (array_keys($filtered) as $column) {
            $setParts[] = "`{$column}` = ?";
        }

        $sql = "UPDATE `{$this->table}` SET " . implode(', ', $setParts) . " WHERE `{$this->primaryKey}` = ?";
        $params = array_values($filtered);
        $params[] = $id;

        $this->db->query($sql, $params);
        return true;
    }

    /**
     * Menghapus data berdasarkan ID (DELETE).
     * 
     * @param int $id
     * @return bool
     */
    public function delete(int $id): bool
    {
        $sql = "DELETE FROM `{$this->table}` WHERE `{$this->primaryKey}` = ?";
        $this->db->query($sql, [$id]);
        return true;
    }

    /**
     * Menghitung total record (untuk pagination).
     * 
     * @param string $condition Kondisi WHERE opsional
     * @param array $params Parameter binding
     * @return int
     */
    public function count(string $condition = '', array $params = []): int
    {
        $sql = "SELECT COUNT(*) as total FROM `{$this->table}`";
        if (!empty($condition)) {
            $sql .= " WHERE {$condition}";
        }
        $result = $this->db->query($sql, $params)->fetch();
        return (int) ($result['total'] ?? 0);
    }

    /**
     * Mengambil data dengan pagination.
     * 
     * @param int $limit Jumlah per halaman
     * @param int $offset Offset
     * @param string $orderBy Kolom pengurutan
     * @param string $direction Arah urutan
     * @param string $condition Kondisi WHERE opsional
     * @param array $params Parameter binding
     * @return array
     */
    public function paginate(
        int $limit = 10,
        int $offset = 0,
        string $orderBy = 'id',
        string $direction = 'DESC',
        string $condition = '',
        array $params = []
    ): array {
        $direction = strtoupper($direction) === 'ASC' ? 'ASC' : 'DESC';
        $sql = "SELECT * FROM `{$this->table}`";
        if (!empty($condition)) {
            $sql .= " WHERE {$condition}";
        }
        $sql .= " ORDER BY `{$orderBy}` {$direction} LIMIT {$limit} OFFSET {$offset}";
        return $this->db->query($sql, $params)->fetchAll();
    }

    // === Getter untuk properti protected (Encapsulation) ===

    public function getTable(): string
    {
        return $this->table;
    }

    public function getPrimaryKey(): string
    {
        return $this->primaryKey;
    }

    public function getFillable(): array
    {
        return $this->fillable;
    }
}
