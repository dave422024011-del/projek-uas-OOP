<?php
namespace App\Models;

use App\Core\BaseModel;
use App\Core\Validator;
use App\Exceptions\AppException;

/**
 * Class Room
 *
 * Model entitas Kamar Hotel beserta relasi ke RoomType & Reservation.
 * Menerapkan: Inheritance (extends BaseModel), Polymorphism (override validate & getSummary),
 *             Encapsulation, Exception Handling.
 */
class Room extends BaseModel
{
    /** @var string Nama tabel */
    protected string $table = 'rooms';

    /** @var array Kolom yang diizinkan untuk insert/update */
    protected array $fillable = ['room_type_id', 'room_number', 'floor', 'status', 'image'];

    /** @var array Status kamar yang valid */
    private array $allowedStatuses = ['available', 'occupied', 'maintenance'];

    /** @var array Whitelist kolom sorting */
    private array $sortMap = [
        'id'          => 'r.id',
        'room_number' => 'r.room_number',
        'type_name'   => 'rt.name',
        'base_price'  => 'rt.base_price',
        'floor'       => 'r.floor',
        'status'      => 'r.status',
        'created_at'  => 'r.created_at',
    ];

    /**
     * Override validate() dari BaseModel (Polymorphism).
     *
     * @param array $data
     * @return bool
     * @throws AppException
     */
    public function validate(array $data): bool
    {
        $roomNumber = trim((string) ($data['room_number'] ?? ''));
        $roomTypeId = $data['room_type_id'] ?? '';
        $floor      = $data['floor'] ?? '';
        $status     = (string) ($data['status'] ?? '');

        $validator = new Validator();
        $validator
            ->required('room_type_id', (string) $roomTypeId, 'Tipe kamar')
            ->numeric('room_type_id', $roomTypeId, 'Tipe kamar')
            ->required('room_number', $roomNumber, 'Nomor kamar')
            ->maxLength('room_number', $roomNumber, 10, 'Nomor kamar')
            ->required('floor', (string) $floor, 'Lantai')
            ->numeric('floor', $floor, 'Lantai')
            ->required('status', $status, 'Status kamar');

        if ($roomNumber !== '' && !preg_match('/^[A-Za-z0-9\-]{1,10}$/', $roomNumber)) {
            $validator->addError('room_number', 'Nomor kamar hanya boleh berisi huruf, angka, atau tanda hubung (maks. 10 karakter).');
        }

        if ($floor !== '' && is_numeric($floor)) {
            $fl = (int) $floor;
            if ($fl < 1 || $fl > 99) {
                $validator->addError('floor', 'Lantai harus di antara 1 sampai 99.');
            }
        }

        if ($status !== '' && !in_array($status, $this->allowedStatuses, true)) {
            $validator->addError('status', 'Status kamar harus available, occupied, atau maintenance.');
        }

        if ($validator->fails()) {
            throw new AppException($validator->firstError() ?? 'Data kamar tidak valid.', 'rooms');
        }

        return true;
    }

    /**
     * Override getSummary() dari BaseModel (Polymorphism).
     *
     * @param array $data
     * @return string
     */
    public function getSummary(array $data): string
    {
        $number = $data['room_number'] ?? '-';
        $type   = $data['type_name'] ?? ('Tipe #' . ($data['room_type_id'] ?? '?'));
        $floor  = (int) ($data['floor'] ?? 0);
        $status = strtoupper((string) ($data['status'] ?? '-'));
        return "Kamar {$number} ({$type}, Lantai {$floor}) — [{$status}]";
    }

    /**
     * Menambah kamar baru dengan pengecekan tipe kamar & nomor kamar unik.
     *
     * @param array $data
     * @return int ID kamar baru
     * @throws AppException
     */
    public function createRoom(array $data): int
    {
        $this->validate($data);
        $this->assertRoomTypeExists((int) $data['room_type_id']);

        $roomNumber = trim((string) $data['room_number']);
        if ($this->findOneBy('room_number', $roomNumber) !== null) {
            throw new AppException("Nomor kamar '{$roomNumber}' sudah digunakan.", 'rooms');
        }

        return $this->create($this->normalize($data));
    }

    /**
     * Memperbarui data kamar dengan pengecekan duplikasi nomor kamar.
     *
     * @param int $id
     * @param array $data
     * @return bool
     * @throws AppException
     */
    public function updateRoom(int $id, array $data): bool
    {
        if ($this->findById($id) === null) {
            throw new AppException('Data kamar tidak ditemukan.', 'rooms');
        }

        $this->validate($data);
        $this->assertRoomTypeExists((int) $data['room_type_id']);

        $roomNumber = trim((string) $data['room_number']);
        $dup = $this->db->query(
            "SELECT id FROM `{$this->table}` WHERE room_number = ? AND id != ? LIMIT 1",
            [$roomNumber, $id]
        )->fetch();
        if ($dup) {
            throw new AppException("Nomor kamar '{$roomNumber}' sudah digunakan kamar lain.", 'rooms');
        }

        return $this->update($id, $this->normalize($data));
    }

    /**
     * Menghapus kamar (ditolak jika masih memiliki riwayat reservasi).
     * Mengembalikan path gambar lama (jika ada) agar controller bisa menghapus filenya.
     *
     * @param int $id
     * @return string|null Path gambar lama
     * @throws AppException
     */
    public function deleteRoom(int $id): ?string
    {
        $existing = $this->findById($id);
        if ($existing === null) {
            throw new AppException('Data kamar tidak ditemukan.', 'rooms');
        }

        $resCount = $this->getReservationCount($id);
        if ($resCount > 0) {
            throw new AppException(
                "Kamar {$existing['room_number']} tidak dapat dihapus karena tercatat pada {$resCount} data reservasi.",
                'rooms'
            );
        }

        $this->delete($id);
        return !empty($existing['image']) ? (string) $existing['image'] : null;
    }

    /**
     * Mengambil detail lengkap kamar beserta info tipe kamar.
     *
     * @param int $id
     * @return array|null
     */
    public function findDetail(int $id): ?array
    {
        $row = $this->db->query(
            "SELECT r.*, rt.name AS type_name, rt.base_price, rt.capacity, rt.description AS type_description
             FROM `{$this->table}` r
             JOIN room_types rt ON rt.id = r.room_type_id
             WHERE r.id = ?
             LIMIT 1",
            [$id]
        )->fetch();

        return $row ?: null;
    }

    // ======================================================
    // SEARCH, FILTER, SORTING & PAGINATION
    // ======================================================

    /**
     * @return array{0: string, 1: array}
     */
    private function buildFilterQuery(string $keyword, string $typeId, string $status): array
    {
        $conditions = [];
        $params     = [];

        $keyword = trim($keyword);
        if ($keyword !== '') {
            $conditions[] = '(r.room_number LIKE ? OR rt.name LIKE ?)';
            $like         = '%' . $keyword . '%';
            $params[]     = $like;
            $params[]     = $like;
        }

        if ($typeId !== '' && ctype_digit($typeId)) {
            $conditions[] = 'r.room_type_id = ?';
            $params[]     = (int) $typeId;
        }

        if ($status !== '' && in_array($status, $this->allowedStatuses, true)) {
            $conditions[] = 'r.status = ?';
            $params[]     = $status;
        }

        $where = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';
        return [$where, $params];
    }

    /**
     * Menghitung total kamar sesuai filter.
     */
    public function countFiltered(string $keyword = '', string $typeId = '', string $status = ''): int
    {
        [$where, $params] = $this->buildFilterQuery($keyword, $typeId, $status);
        $row = $this->db->query(
            "SELECT COUNT(*) AS total
             FROM `{$this->table}` r
             JOIN room_types rt ON rt.id = r.room_type_id
             {$where}",
            $params
        )->fetch();

        return (int) ($row['total'] ?? 0);
    }

    /**
     * Mengambil daftar kamar dengan search, filter, sorting, dan pagination.
     */
    public function searchPaginate(
        string $keyword = '',
        string $typeId = '',
        string $status = '',
        string $sortBy = 'room_number',
        string $sortDir = 'ASC',
        int $limit = 10,
        int $offset = 0
    ): array {
        $orderColumn = $this->sortMap[$sortBy] ?? $this->sortMap['room_number'];
        $sortDir     = strtoupper($sortDir) === 'DESC' ? 'DESC' : 'ASC';
        $limit       = max(1, $limit);
        $offset      = max(0, $offset);

        [$where, $params] = $this->buildFilterQuery($keyword, $typeId, $status);

        $sql = "SELECT r.*, rt.name AS type_name, rt.base_price, rt.capacity
                FROM `{$this->table}` r
                JOIN room_types rt ON rt.id = r.room_type_id
                {$where}
                ORDER BY {$orderColumn} {$sortDir}
                LIMIT {$limit} OFFSET {$offset}";

        return $this->db->query($sql, $params)->fetchAll();
    }

    // ======================================================
    // RELASI RESERVASI
    // ======================================================

    /**
     * Menghitung jumlah reservasi pada kamar tertentu.
     */
    public function getReservationCount(int $roomId): int
    {
        $row = $this->db->query(
            "SELECT COUNT(*) AS total FROM reservations WHERE room_id = ?",
            [$roomId]
        )->fetch();

        return (int) ($row['total'] ?? 0);
    }

    /**
     * Mengambil riwayat reservasi terbaru pada kamar tertentu.
     */
    public function getReservationHistory(int $roomId, int $limit = 5): array
    {
        $limit = max(1, min(20, $limit));
        return $this->db->query(
            "SELECT r.id, r.booking_code, r.check_in_date, r.check_out_date, r.total_price, r.status,
                    g.full_name AS guest_name
             FROM reservations r
             JOIN guests g ON g.id = r.guest_id
             WHERE r.room_id = ?
             ORDER BY r.check_in_date DESC, r.id DESC
             LIMIT {$limit}",
            [$roomId]
        )->fetchAll();
    }

    // ======================================================
    // HELPER INTERNAL
    // ======================================================

    /**
     * Memastikan tipe kamar yang dipilih valid dan ada di database.
     *
     * @throws AppException
     */
    private function assertRoomTypeExists(int $roomTypeId): void
    {
        $exists = $this->db->query(
            "SELECT id FROM room_types WHERE id = ? LIMIT 1",
            [$roomTypeId]
        )->fetch();

        if (!$exists) {
            throw new AppException('Tipe kamar yang dipilih tidak ditemukan.', 'rooms');
        }
    }

    /**
     * Normalisasi data sebelum insert/update.
     */
    private function normalize(array $data): array
    {
        return [
            'room_type_id' => (int) $data['room_type_id'],
            'room_number'  => trim((string) $data['room_number']),
            'floor'        => (int) $data['floor'],
            'status'       => (string) $data['status'],
            'image'        => !empty($data['image']) ? (string) $data['image'] : null,
        ];
    }
}
