<?php
namespace App\Models;

use App\Core\BaseModel;
use App\Core\Validator;
use App\Exceptions\AppException;

/**
 * Class RoomType
 *
 * Model entitas Tipe Kamar.
 * Menerapkan: Inheritance (extends BaseModel), Polymorphism (override validate & getSummary),
 *             Encapsulation, Exception Handling.
 */
class RoomType extends BaseModel
{
    protected string $table = 'room_types';

    protected array $fillable = ['name', 'base_price', 'capacity', 'description'];

    /**
     * Override validate() dari BaseModel (Polymorphism).
     *
     * @throws AppException
     */
    public function validate(array $data): bool
    {
        $name        = trim((string) ($data['name'] ?? ''));
        $basePrice   = $data['base_price'] ?? '';
        $capacity    = $data['capacity'] ?? '';
        $description = (string) ($data['description'] ?? '');

        $validator = new Validator();
        $validator
            ->required('name', $name, 'Nama tipe kamar')
            ->maxLength('name', $name, 100, 'Nama tipe kamar')
            ->required('base_price', (string) $basePrice, 'Harga dasar')
            ->numeric('base_price', $basePrice, 'Harga dasar')
            ->required('capacity', (string) $capacity, 'Kapasitas')
            ->numeric('capacity', $capacity, 'Kapasitas')
            ->maxLength('description', $description, 1000, 'Deskripsi');

        if ($basePrice !== '' && is_numeric($basePrice) && (float) $basePrice < 0) {
            $validator->addError('base_price', 'Harga dasar tidak boleh bernilai negatif.');
        }

        if ($capacity !== '' && is_numeric($capacity)) {
            $cap = (float) $capacity;
            if ((int) $cap != $cap || (int) $cap < 1) {
                $validator->addError('capacity', 'Kapasitas harus berupa bilangan bulat minimal 1.');
            } elseif ((int) $cap > 20) {
                $validator->addError('capacity', 'Kapasitas maksimal 20 orang.');
            }
        }

        if ($validator->fails()) {
            throw new AppException($validator->firstError() ?? 'Data tipe kamar tidak valid.', 'room_types');
        }

        return true;
    }

    /**
     * Override getSummary() dari BaseModel (Polymorphism).
     */
    public function getSummary(array $data): string
    {
        $name     = $data['name'] ?? '-';
        $price    = number_format((float) ($data['base_price'] ?? 0), 0, ',', '.');
        $capacity = (int) ($data['capacity'] ?? 0);
        return "{$name} - Rp {$price}/malam - kapasitas {$capacity} orang";
    }

    /**
     * Menambah tipe kamar baru dengan pengecekan nama unik.
     *
     * @throws AppException
     */
    public function createRoomType(array $data): int
    {
        $this->validate($data);

        $existing = $this->findByName($data['name']);
        if ($existing !== null) {
            throw new AppException('Nama tipe kamar sudah digunakan.', 'room_types');
        }

        return $this->create($this->normalize($data));
    }

    /**
     * Memperbarui tipe kamar.
     *
     * @throws AppException
     */
    public function updateRoomType(int $id, array $data): bool
    {
        if ($this->findById($id) === null) {
            throw new AppException('Tipe kamar tidak ditemukan.', 'room_types');
        }

        $this->validate($data);

        $dup = $this->db->query(
            "SELECT id FROM `{$this->table}` WHERE LOWER(name) = LOWER(?) AND id != ? LIMIT 1",
            [trim((string) $data['name']), $id]
        )->fetch();
        if ($dup) {
            throw new AppException('Nama tipe kamar sudah digunakan oleh data lain.', 'room_types');
        }

        return $this->update($id, $this->normalize($data));
    }

    /**
     * Menghapus tipe kamar (ditolak jika masih dipakai oleh kamar).
     *
     * @throws AppException
     */
    public function deleteRoomType(int $id): bool
    {
        if ($this->findById($id) === null) {
            throw new AppException('Tipe kamar tidak ditemukan.', 'room_types');
        }

        $usage = $this->getRoomCount($id);
        if ($usage > 0) {
            throw new AppException(
                "Tipe kamar tidak dapat dihapus karena masih digunakan oleh {$usage} kamar.",
                'room_types'
            );
        }

        return $this->delete($id);
    }

    /**
     * Ambil semua tipe kamar untuk dropdown (urut nama).
     */
    public function getAllForDropdown(): array
    {
        return $this->db->query(
            "SELECT id, name, base_price, capacity FROM `{$this->table}` ORDER BY name ASC"
        )->fetchAll();
    }

    /**
     * Hitung jumlah kamar yang memakai tipe ini.
     */
    public function getRoomCount(int $roomTypeId): int
    {
        $row = $this->db->query(
            "SELECT COUNT(*) AS total FROM rooms WHERE room_type_id = ?",
            [$roomTypeId]
        )->fetch();
        return (int) ($row['total'] ?? 0);
    }

    /**
     * Cari berdasarkan nama (case-insensitive).
     */
    public function findByName(string $name): ?array
    {
        $row = $this->db->query(
            "SELECT * FROM `{$this->table}` WHERE LOWER(name) = LOWER(?) LIMIT 1",
            [trim($name)]
        )->fetch();
        return $row ?: null;
    }

    /**
     * Daftar tipe kamar dengan jumlah kamar + search/sort/pagination.
     */
    public function searchPaginate(
        string $keyword = '',
        string $sortBy = 'id',
        string $sortDir = 'DESC',
        int $limit = 10,
        int $offset = 0
    ): array {
        $allowedSort = ['id', 'name', 'base_price', 'capacity', 'created_at', 'room_count'];
        if (!in_array($sortBy, $allowedSort, true)) {
            $sortBy = 'id';
        }
        $sortDir = strtoupper($sortDir) === 'ASC' ? 'ASC' : 'DESC';
        $limit   = max(1, $limit);
        $offset  = max(0, $offset);

        [$where, $params] = $this->buildFilterQuery($keyword);

        $sql = "SELECT rt.*,
                       (SELECT COUNT(*) FROM rooms r WHERE r.room_type_id = rt.id) AS room_count
                FROM `{$this->table}` rt
                {$where}
                ORDER BY `{$sortBy}` {$sortDir}
                LIMIT {$limit} OFFSET {$offset}";

        return $this->db->query($sql, $params)->fetchAll();
    }

    public function countFiltered(string $keyword = ''): int
    {
        [$where, $params] = $this->buildFilterQuery($keyword);
        $row = $this->db->query(
            "SELECT COUNT(*) AS total FROM `{$this->table}` rt {$where}",
            $params
        )->fetch();
        return (int) ($row['total'] ?? 0);
    }

    /**
     * @return array{0: string, 1: array}
     */
    private function buildFilterQuery(string $keyword): array
    {
        $keyword = trim($keyword);
        if ($keyword === '') {
            return ['', []];
        }

        $like = '%' . $keyword . '%';
        return ['WHERE (rt.name LIKE ? OR rt.description LIKE ?)', [$like, $like]];
    }

    /**
     * Normalisasi data sebelum disimpan.
     */
    private function normalize(array $data): array
    {
        return [
            'name'        => trim((string) $data['name']),
            'base_price'  => (float) $data['base_price'],
            'capacity'    => (int) $data['capacity'],
            'description' => trim((string) ($data['description'] ?? '')) ?: null,
        ];
    }
}
