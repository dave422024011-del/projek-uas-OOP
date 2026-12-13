<?php
namespace App\Models;

use App\Core\BaseModel;
use App\Core\Validator;
use App\Exceptions\AppException;

/**
 * Class Guest
 *
 * Model entitas Tamu hotel (+ riwayat reservasi).
 * Menerapkan: Inheritance (extends BaseModel), Polymorphism (override validate & getSummary),
 *             Encapsulation, Exception Handling.
 */
class Guest extends BaseModel
{
    protected string $table = 'guests';

    protected array $fillable = ['identity_number', 'full_name', 'email', 'phone', 'address'];

    /**
     * Override validate() dari BaseModel (Polymorphism).
     *
     * @throws AppException
     */
    public function validate(array $data): bool
    {
        $identity = (string) ($data['identity_number'] ?? '');
        $phone    = (string) ($data['phone'] ?? '');

        $validator = new Validator();
        $validator
            ->required('identity_number', $identity, 'No. Identitas')
            ->maxLength('identity_number', $identity, 20, 'No. Identitas')
            ->required('full_name', $data['full_name'] ?? '', 'Nama Lengkap')
            ->maxLength('full_name', $data['full_name'] ?? '', 150, 'Nama Lengkap')
            ->required('phone', $phone, 'No. Telepon')
            ->email('email', $data['email'] ?? '', 'Email')
            ->maxLength('email', $data['email'] ?? '', 100, 'Email');

        if ($identity !== '' && !preg_match('/^[A-Za-z0-9]{5,20}$/', $identity)) {
            $validator->addError('identity_number', 'No. Identitas hanya boleh huruf/angka (5-20 karakter).');
        }

        if ($phone !== '' && !preg_match('/^[0-9+\s\-]{8,20}$/', $phone)) {
            $validator->addError('phone', 'No. Telepon tidak valid (8-20 digit).');
        }

        if ($validator->fails()) {
            throw new AppException($validator->firstError() ?? 'Data tamu tidak valid.', 'guests');
        }

        return true;
    }

    /**
     * Override getSummary() dari BaseModel (Polymorphism).
     */
    public function getSummary(array $data): string
    {
        $name     = $data['full_name'] ?? '-';
        $identity = $data['identity_number'] ?? '-';
        $phone    = $data['phone'] ?? '-';
        return "{$name} — ID: {$identity} — Telp: {$phone}";
    }

    /**
     * Menambah tamu baru dengan pengecekan duplikasi No. Identitas.
     *
     * @throws AppException
     */
    public function createGuest(array $data): int
    {
        $this->validate($data);

        if ($this->findOneBy('identity_number', $data['identity_number']) !== null) {
            throw new AppException('No. Identitas sudah terdaftar atas nama tamu lain.', 'guests');
        }

        return $this->create($data);
    }

    /**
     * Memperbarui data tamu.
     *
     * @throws AppException
     */
    public function updateGuest(int $id, array $data): bool
    {
        if ($this->findById($id) === null) {
            throw new AppException('Data tamu tidak ditemukan.', 'guests');
        }

        $this->validate($data);

        $dup = $this->db->query(
            "SELECT id FROM `{$this->table}` WHERE identity_number = ? AND id != ? LIMIT 1",
            [$data['identity_number'], $id]
        )->fetch();
        if ($dup) {
            throw new AppException('No. Identitas sudah digunakan oleh tamu lain.', 'guests');
        }

        return $this->update($id, $data);
    }

    /**
     * Menghapus tamu (ditolak jika masih punya riwayat reservasi).
     *
     * @throws AppException
     */
    public function deleteGuest(int $id): bool
    {
        if ($this->findById($id) === null) {
            throw new AppException('Data tamu tidak ditemukan.', 'guests');
        }

        $count = $this->getReservationCount($id);
        if ($count > 0) {
            throw new AppException(
                "Tamu tidak dapat dihapus karena memiliki {$count} riwayat reservasi.",
                'guests'
            );
        }

        return $this->delete($id);
    }

    // ======================================================
    // SEARCH / SORT / PAGINATION
    // ======================================================

    /**
     * @return array{0: string, 1: array}
     */
    private function buildFilterQuery(string $keyword): array
    {
        if ($keyword === '') {
            return ['', []];
        }

        $like = '%' . $keyword . '%';
        return [
            'WHERE (g.full_name LIKE ? OR g.identity_number LIKE ? OR g.phone LIKE ? OR g.email LIKE ?)',
            [$like, $like, $like, $like],
        ];
    }

    public function countFiltered(string $keyword = ''): int
    {
        [$where, $params] = $this->buildFilterQuery($keyword);
        $row = $this->db->query("SELECT COUNT(*) AS total FROM `{$this->table}` g {$where}", $params)->fetch();
        return (int) ($row['total'] ?? 0);
    }

    public function searchPaginate(
        string $keyword = '',
        string $sortBy = 'id',
        string $sortDir = 'DESC',
        int $limit = 10,
        int $offset = 0
    ): array {
        $allowedSort = ['id', 'full_name', 'identity_number', 'phone', 'created_at', 'reservation_count'];
        if (!in_array($sortBy, $allowedSort, true)) {
            $sortBy = 'id';
        }
        $sortDir = strtoupper($sortDir) === 'ASC' ? 'ASC' : 'DESC';
        $limit   = max(1, $limit);
        $offset  = max(0, $offset);

        [$where, $params] = $this->buildFilterQuery($keyword);

        $sql = "SELECT g.*,
                       (SELECT COUNT(*) FROM reservations r WHERE r.guest_id = g.id) AS reservation_count
                FROM `{$this->table}` g
                {$where}
                ORDER BY `{$sortBy}` {$sortDir}
                LIMIT {$limit} OFFSET {$offset}";

        return $this->db->query($sql, $params)->fetchAll();
    }

    // ======================================================
    // RIWAYAT RESERVASI
    // ======================================================

    public function getReservationCount(int $guestId): int
    {
        $row = $this->db->query(
            "SELECT COUNT(*) AS total FROM reservations WHERE guest_id = ?",
            [$guestId]
        )->fetch();
        return (int) ($row['total'] ?? 0);
    }

    /**
     * Seluruh riwayat reservasi tamu (terbaru dulu).
     */
    public function getReservationHistory(int $guestId): array
    {
        return $this->db->query(
            "SELECT r.id, r.booking_code, r.check_in_date, r.check_out_date, r.total_nights,
                    r.total_price, r.status, rm.room_number, rt.name AS room_type
             FROM reservations r
             JOIN rooms rm ON rm.id = r.room_id
             JOIN room_types rt ON rt.id = rm.room_type_id
             WHERE r.guest_id = ?
             ORDER BY r.check_in_date DESC, r.id DESC",
            [$guestId]
        )->fetchAll();
    }

    /**
     * Statistik singkat tamu: jumlah menginap & total belanja (tanpa yang dibatalkan).
     */
    public function getStats(int $guestId): array
    {
        $row = $this->db->query(
            "SELECT COUNT(*) AS total_reservations,
                    COALESCE(SUM(CASE WHEN status <> 'cancelled' THEN total_price ELSE 0 END), 0) AS total_spent,
                    COALESCE(SUM(CASE WHEN status = 'checked_out' THEN total_nights ELSE 0 END), 0) AS nights_stayed
             FROM reservations WHERE guest_id = ?",
            [$guestId]
        )->fetch();

        return [
            'total_reservations' => (int) ($row['total_reservations'] ?? 0),
            'total_spent'        => (float) ($row['total_spent'] ?? 0),
            'nights_stayed'      => (int) ($row['nights_stayed'] ?? 0),
        ];
    }
}
