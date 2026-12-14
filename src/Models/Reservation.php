<?php
namespace App\Models;

use App\Core\BaseModel;
use App\Core\Validator;
use App\Exceptions\AppException;
use App\Services\PricingService;
use DateTimeImmutable;

/**
 * Class Reservation
 *
 * Model transaksi reservasi kamar hotel.
 * Menerapkan: Inheritance (extends BaseModel), Polymorphism (override validate & getSummary),
 *             Encapsulation (private property + method internal), Exception Handling,
 *             Transaksi DB + row locking untuk mencegah double booking.
 */
class Reservation extends BaseModel
{
    protected string $table = 'reservations';

    protected array $fillable = [
        'booking_code', 'guest_id', 'room_id', 'user_id',
        'check_in_date', 'check_out_date', 'num_guests', 'total_nights',
        'subtotal', 'tax', 'total_price', 'status', 'notes',
    ];

    /** Status yang MENAHAN kamar (dipakai cek bentrok jadwal) */
    public const ACTIVE_STATUSES = ['pending', 'confirmed', 'checked_in'];

    private array $allowedStatuses = ['pending', 'confirmed', 'checked_in', 'checked_out', 'cancelled'];

    /** Kolom sorting yang diizinkan (key dari URL => kolom SQL) */
    private array $sortMap = [
        'id'         => 'r.id',
        'booking'    => 'r.booking_code',
        'guest'      => 'g.full_name',
        'room'       => 'rm.room_number',
        'check_in'   => 'r.check_in_date',
        'check_out'  => 'r.check_out_date',
        'total'      => 'r.total_price',
        'status'     => 'r.status',
        'created'    => 'r.created_at',
    ];

    private PricingService $pricing;

    public function __construct()
    {
        parent::__construct();
        $this->pricing = new PricingService();
    }

    // ======================================================
    // OVERRIDE METHOD ABSTRACT (Polymorphism)
    // ======================================================

    /**
     * @throws AppException
     */
    public function validate(array $data): bool
    {
        $in  = (string) ($data['check_in_date'] ?? '');
        $out = (string) ($data['check_out_date'] ?? '');

        $validator = new Validator();
        $validator
            ->required('guest_id', $data['guest_id'] ?? '', 'Tamu')
            ->required('room_id', $data['room_id'] ?? '', 'Kamar')
            ->required('check_in_date', $in, 'Tanggal check-in')
            ->required('check_out_date', $out, 'Tanggal check-out')
            ->required('num_guests', $data['num_guests'] ?? '', 'Jumlah tamu')
            ->numeric('num_guests', $data['num_guests'] ?? '', 'Jumlah tamu')
            ->maxLength('notes', $data['notes'] ?? '', 500, 'Catatan');

        if ($in !== '' && !$this->isValidDate($in)) {
            $validator->addError('check_in_date', 'Format tanggal check-in tidak valid.');
        }
        if ($out !== '' && !$this->isValidDate($out)) {
            $validator->addError('check_out_date', 'Format tanggal check-out tidak valid.');
        }
        if ($this->isValidDate($in) && $this->isValidDate($out)) {
            $validator->dateAfter('check_out_date', $in, $out, 'Tanggal check-out');
        }
        if ((int) ($data['num_guests'] ?? 0) < 1) {
            $validator->addError('num_guests', 'Jumlah tamu minimal 1 orang.');
        }
        if (isset($data['status']) && !in_array($data['status'], $this->allowedStatuses, true)) {
            $validator->addError('status', 'Status reservasi tidak valid.');
        }

        if ($validator->fails()) {
            throw new AppException($validator->firstError() ?? 'Data reservasi tidak valid.', 'reservation');
        }

        return true;
    }

    public function getSummary(array $data): string
    {
        $code   = $data['booking_code'] ?? '-';
        $guest  = $data['guest_name'] ?? ('Tamu #' . ($data['guest_id'] ?? '?'));
        $room   = $data['room_number'] ?? ('#' . ($data['room_id'] ?? '?'));
        $in     = $data['check_in_date'] ?? '-';
        $out    = $data['check_out_date'] ?? '-';
        $status = strtoupper(str_replace('_', ' ', $data['status'] ?? '-'));
        return "{$code} — {$guest} — Kamar {$room} ({$in} s/d {$out}) [{$status}]";
    }

    // ======================================================
    // CREATE / UPDATE (dengan anti double booking)
    // ======================================================

    /**
     * Membuat reservasi baru. Seluruh proses berjalan dalam satu transaksi dan
     * baris kamar dikunci (SELECT ... FOR UPDATE) agar dua petugas tidak bisa
     * memesan kamar & tanggal yang sama secara bersamaan.
     *
     * @return int ID reservasi baru
     * @throws AppException
     */
    public function book(array $data, int $userId): int
    {
        $data['user_id'] = $userId;
        $data['status']  = in_array($data['status'] ?? '', ['pending', 'confirmed'], true)
            ? $data['status'] : 'confirmed';

        $this->validate($data);

        if ($data['check_in_date'] < date('Y-m-d')) {
            throw new AppException('Tanggal check-in tidak boleh di masa lalu.', 'reservation');
        }

        $this->db->beginTransaction();
        try {
            $room = $this->lockRoom((int) $data['room_id']);
            $this->assertBookable($room, $data, null);
            $data = $this->withPricing($data, $room);

            $id = 0;
            for ($attempt = 1; $attempt <= 5; $attempt++) {
                $data['booking_code'] = $this->generateBookingCode();
                try {
                    $id = $this->create($data);
                    break;
                } catch (\PDOException $e) {
                    // 1062 = duplicate entry (kode booking bentrok dengan transaksi lain) -> coba lagi
                    if (($e->errorInfo[1] ?? 0) !== 1062 || $attempt === 5) {
                        throw $e;
                    }
                }
            }

            $this->db->commit();
            return $id;
        } catch (\Throwable $e) {
            $this->rollbackIfNeeded();
            throw $e;
        }
    }

    /**
     * Mengubah reservasi (hanya status pending / confirmed).
     *
     * @throws AppException
     */
    public function updateReservation(int $id, array $data): bool
    {
        $existing = $this->findById($id);
        if ($existing === null) {
            throw new AppException('Data reservasi tidak ditemukan.', 'reservation');
        }
        if (!in_array($existing['status'], ['pending', 'confirmed'], true)) {
            throw new AppException('Hanya reservasi berstatus pending/confirmed yang dapat diubah.', 'reservation');
        }

        $data['status'] = in_array($data['status'] ?? '', ['pending', 'confirmed'], true)
            ? $data['status'] : $existing['status'];

        $this->validate($data);

        $this->db->beginTransaction();
        try {
            $room = $this->lockRoom((int) $data['room_id']);
            $this->assertBookable($room, $data, $id);
            $data = $this->withPricing($data, $room);

            // booking_code & user_id (petugas pembuat) tidak ikut diubah
            unset($data['booking_code'], $data['user_id']);
            $this->update($id, $data);

            $this->db->commit();
            return true;
        } catch (\Throwable $e) {
            $this->rollbackIfNeeded();
            throw $e;
        }
    }

    /**
     * Menghapus reservasi (hanya pending / cancelled agar riwayat transaksi aman).
     *
     * @throws AppException
     */
    public function deleteReservation(int $id): bool
    {
        $existing = $this->findById($id);
        if ($existing === null) {
            throw new AppException('Data reservasi tidak ditemukan.', 'reservation');
        }
        if (!in_array($existing['status'], ['pending', 'cancelled'], true)) {
            throw new AppException('Hanya reservasi pending atau cancelled yang dapat dihapus.', 'reservation');
        }
        return $this->delete($id);
    }

    // ======================================================
    // ALUR STATUS: confirm -> check-in -> check-out | cancel
    // ======================================================

    public function confirm(int $id): bool
    {
        return $this->transition($id, ['pending'], 'confirmed');
    }

    public function cancel(int $id): bool
    {
        return $this->transition($id, ['pending', 'confirmed'], 'cancelled');
    }

    public function checkIn(int $id): bool
    {
        return $this->transition($id, ['confirmed'], 'checked_in', function (array $res) {
            $room = $this->lockRoom((int) $res['room_id']);
            if ($room['status'] === 'maintenance') {
                throw new AppException('Kamar sedang maintenance, check-in tidak dapat diproses.', 'reservation');
            }
            $busy = $this->db->query(
                "SELECT COUNT(*) AS total FROM reservations WHERE room_id = ? AND status = 'checked_in' AND id != ?",
                [$res['room_id'], $res['id']]
            )->fetch();
            if ((int) ($busy['total'] ?? 0) > 0) {
                throw new AppException('Kamar masih ditempati tamu lain (belum check-out).', 'reservation');
            }
            $this->setRoomStatus((int) $res['room_id'], 'occupied');
        });
    }

    public function checkOut(int $id): bool
    {
        return $this->transition($id, ['checked_in'], 'checked_out', function (array $res) {
            $this->setRoomStatus((int) $res['room_id'], 'available');
        });
    }

    /**
     * Pindah status dengan validasi status asal; $after dipanggil dalam transaksi yang sama.
     *
     * @throws AppException
     */
    private function transition(int $id, array $allowedFrom, string $to, ?callable $after = null): bool
    {
        $this->db->beginTransaction();
        try {
            $res = $this->db->query("SELECT * FROM `{$this->table}` WHERE id = ? FOR UPDATE", [$id])->fetch();
            if (!$res) {
                throw new AppException('Data reservasi tidak ditemukan.', 'reservation');
            }
            if (!in_array($res['status'], $allowedFrom, true)) {
                $label = strtoupper(str_replace('_', ' ', $res['status']));
                throw new AppException("Aksi tidak dapat dilakukan pada reservasi berstatus {$label}.", 'reservation');
            }

            if ($after !== null) {
                $after($res);
            }

            $this->db->query("UPDATE `{$this->table}` SET status = ? WHERE id = ?", [$to, $id]);
            $this->db->commit();
            return true;
        } catch (\Throwable $e) {
            $this->rollbackIfNeeded();
            throw $e;
        }
    }

    // ======================================================
    // CEK KETERSEDIAAN & HARGA
    // ======================================================

    /**
     * Apakah kamar bebas pada rentang tanggal? Bentrok jika:
     * check_in lama < check_out baru DAN check_out lama > check_in baru.
     * (check-out dan check-in di hari yang sama TIDAK dianggap bentrok.)
     */
    public function isRoomAvailable(int $roomId, string $checkIn, string $checkOut, ?int $excludeId = null): bool
    {
        $placeholders = implode(',', array_fill(0, count(self::ACTIVE_STATUSES), '?'));
        $sql = "SELECT COUNT(*) AS total FROM `{$this->table}`
                WHERE room_id = ? AND status IN ({$placeholders})
                  AND check_in_date < ? AND check_out_date > ?";
        $params = array_merge([$roomId], self::ACTIVE_STATUSES, [$checkOut, $checkIn]);

        if ($excludeId !== null) {
            $sql .= ' AND id != ?';
            $params[] = $excludeId;
        }

        $row = $this->db->query($sql, $params)->fetch();
        return (int) ($row['total'] ?? 0) === 0;
    }

    /**
     * Estimasi harga (dipakai preview di form & endpoint /api/quote).
     *
     * @throws AppException
     */
    public function quote(int $roomId, string $checkIn, string $checkOut): array
    {
        $room = $this->findRoom($roomId);
        if ($room === null) {
            throw new AppException('Kamar tidak ditemukan.', 'reservation');
        }
        $quote = $this->pricing->calculateStay((float) $room['base_price'], $checkIn, $checkOut);
        $quote['room_number'] = $room['room_number'];
        $quote['room_type']   = $room['type_name'];
        return $quote;
    }

    /**
     * Rincian weekday/weekend dari reservasi yang sudah tersimpan.
     */
    public function explain(array $reservation): array
    {
        return $this->pricing->explainStay(
            $reservation['check_in_date'],
            $reservation['check_out_date'],
            (float) $reservation['subtotal']
        );
    }

    public function findRoom(int $roomId): ?array
    {
        $row = $this->db->query(
            "SELECT r.*, rt.name AS type_name, rt.base_price, rt.capacity
             FROM rooms r JOIN room_types rt ON rt.id = r.room_type_id
             WHERE r.id = ?",
            [$roomId]
        )->fetch();
        return $row ?: null;
    }

    /**
     * Semua kamar (untuk dropdown form reservasi).
     */
    public function getRoomOptions(): array
    {
        return $this->db->query(
            "SELECT r.id, r.room_number, r.floor, r.status, rt.name AS type_name, rt.base_price, rt.capacity
             FROM rooms r JOIN room_types rt ON rt.id = r.room_type_id
             ORDER BY r.room_number ASC"
        )->fetchAll();
    }

    /**
     * Kamar yang kosong pada rentang tanggal tertentu (untuk REST API).
     */
    public function getAvailableRooms(string $checkIn, string $checkOut): array
    {
        $placeholders = implode(',', array_fill(0, count(self::ACTIVE_STATUSES), '?'));
        $params = array_merge(self::ACTIVE_STATUSES, [$checkOut, $checkIn]);

        return $this->db->query(
            "SELECT r.id, r.room_number, r.floor, r.status, r.image,
                    rt.name AS type_name, rt.base_price, rt.capacity
             FROM rooms r JOIN room_types rt ON rt.id = r.room_type_id
             WHERE r.status <> 'maintenance'
               AND r.id NOT IN (
                   SELECT room_id FROM `{$this->table}`
                   WHERE status IN ({$placeholders}) AND check_in_date < ? AND check_out_date > ?
               )
             ORDER BY r.room_number ASC",
            $params
        )->fetchAll();
    }

    public function getAllRooms(): array
    {
        return $this->db->query(
            "SELECT r.id, r.room_number, r.floor, r.status, r.image,
                    rt.name AS type_name, rt.base_price, rt.capacity
             FROM rooms r JOIN room_types rt ON rt.id = r.room_type_id
             ORDER BY r.room_number ASC"
        )->fetchAll();
    }

    // ======================================================
    // QUERY LIST / DETAIL
    // ======================================================

    private const BASE_SELECT = "SELECT r.*, g.full_name AS guest_name, g.identity_number,
                    rm.room_number, rt.name AS room_type, u.full_name AS staff_name
             FROM reservations r
             JOIN guests g ON g.id = r.guest_id
             JOIN rooms rm ON rm.id = r.room_id
             JOIN room_types rt ON rt.id = rm.room_type_id
             JOIN users u ON u.id = r.user_id";

    /**
     * @return array{0: string, 1: array}
     */
    private function buildFilterQuery(string $keyword, string $status, string $from, string $to): array
    {
        $conditions = [];
        $params     = [];

        if ($keyword !== '') {
            $conditions[] = '(r.booking_code LIKE ? OR g.full_name LIKE ? OR rm.room_number LIKE ?)';
            $like = '%' . $keyword . '%';
            array_push($params, $like, $like, $like);
        }
        if ($status !== '' && in_array($status, $this->allowedStatuses, true)) {
            $conditions[] = 'r.status = ?';
            $params[]     = $status;
        }
        if ($from !== '' && $this->isValidDate($from)) {
            $conditions[] = 'r.check_in_date >= ?';
            $params[]     = $from;
        }
        if ($to !== '' && $this->isValidDate($to)) {
            $conditions[] = 'r.check_in_date <= ?';
            $params[]     = $to;
        }

        return [$conditions ? 'WHERE ' . implode(' AND ', $conditions) : '', $params];
    }

    public function countFiltered(string $keyword = '', string $status = '', string $from = '', string $to = ''): int
    {
        [$where, $params] = $this->buildFilterQuery($keyword, $status, $from, $to);
        $row = $this->db->query(
            "SELECT COUNT(*) AS total
             FROM reservations r
             JOIN guests g ON g.id = r.guest_id
             JOIN rooms rm ON rm.id = r.room_id
             {$where}",
            $params
        )->fetch();
        return (int) ($row['total'] ?? 0);
    }

    public function searchPaginate(
        string $keyword = '',
        string $status = '',
        string $from = '',
        string $to = '',
        string $sortBy = 'id',
        string $sortDir = 'DESC',
        int $limit = 10,
        int $offset = 0
    ): array {
        $orderColumn = $this->sortMap[$sortBy] ?? $this->sortMap['id'];
        $sortDir     = strtoupper($sortDir) === 'ASC' ? 'ASC' : 'DESC';
        $limit       = max(1, $limit);
        $offset      = max(0, $offset);

        [$where, $params] = $this->buildFilterQuery($keyword, $status, $from, $to);

        return $this->db->query(
            self::BASE_SELECT . " {$where} ORDER BY {$orderColumn} {$sortDir} LIMIT {$limit} OFFSET {$offset}",
            $params
        )->fetchAll();
    }

    /**
     * Seluruh data sesuai filter tanpa pagination (untuk export CSV).
     */
    public function getForExport(string $keyword = '', string $status = '', string $from = '', string $to = ''): array
    {
        [$where, $params] = $this->buildFilterQuery($keyword, $status, $from, $to);
        return $this->db->query(
            self::BASE_SELECT . " {$where} ORDER BY r.check_in_date DESC, r.id DESC",
            $params
        )->fetchAll();
    }

    /**
     * Detail lengkap satu reservasi (tamu, kamar, petugas).
     */
    public function findDetail(int $id): ?array
    {
        $row = $this->db->query(
            "SELECT r.*, g.full_name AS guest_name, g.identity_number, g.email AS guest_email,
                    g.phone AS guest_phone, g.address AS guest_address,
                    rm.room_number, rm.floor, rt.name AS room_type, rt.base_price, rt.capacity,
                    u.full_name AS staff_name
             FROM reservations r
             JOIN guests g ON g.id = r.guest_id
             JOIN rooms rm ON rm.id = r.room_id
             JOIN room_types rt ON rt.id = rm.room_type_id
             JOIN users u ON u.id = r.user_id
             WHERE r.id = ?",
            [$id]
        )->fetch();
        return $row ?: null;
    }

    public function findDetailByCode(string $code): ?array
    {
        $row = $this->db->query("SELECT id FROM `{$this->table}` WHERE booking_code = ? LIMIT 1", [$code])->fetch();
        return $row ? $this->findDetail((int) $row['id']) : null;
    }

    // ======================================================
    // HELPER INTERNAL (private)
    // ======================================================

    /**
     * Mengunci baris kamar selama transaksi berjalan.
     *
     * @throws AppException
     */
    private function lockRoom(int $roomId): array
    {
        $room = $this->db->query(
            "SELECT r.*, rt.name AS type_name, rt.base_price, rt.capacity
             FROM rooms r JOIN room_types rt ON rt.id = r.room_type_id
             WHERE r.id = ? FOR UPDATE",
            [$roomId]
        )->fetch();

        if (!$room) {
            throw new AppException('Kamar tidak ditemukan.', 'reservation');
        }
        return $room;
    }

    /**
     * Validasi aturan bisnis: tamu ada, kamar tidak maintenance, kapasitas cukup, jadwal tidak bentrok.
     *
     * @throws AppException
     */
    private function assertBookable(array $room, array $data, ?int $excludeId): void
    {
        $guest = $this->db->query("SELECT id FROM guests WHERE id = ?", [(int) $data['guest_id']])->fetch();
        if (!$guest) {
            throw new AppException('Data tamu tidak ditemukan.', 'reservation');
        }

        if ($room['status'] === 'maintenance') {
            throw new AppException("Kamar {$room['room_number']} sedang maintenance dan tidak dapat dipesan.", 'reservation');
        }

        if ((int) $data['num_guests'] > (int) $room['capacity']) {
            throw new AppException(
                "Jumlah tamu melebihi kapasitas kamar {$room['room_number']} (maks. {$room['capacity']} orang).",
                'reservation'
            );
        }

        if (!$this->isRoomAvailable((int) $room['id'], $data['check_in_date'], $data['check_out_date'], $excludeId)) {
            throw new AppException(
                "Kamar {$room['room_number']} sudah dipesan pada tanggal tersebut (double booking ditolak).",
                'reservation'
            );
        }
    }

    private function withPricing(array $data, array $room): array
    {
        $quote = $this->pricing->calculateStay((float) $room['base_price'], $data['check_in_date'], $data['check_out_date']);
        $data['total_nights'] = $quote['nights'];
        $data['subtotal']     = $quote['subtotal'];
        $data['tax']          = $quote['tax'];
        $data['total_price']  = $quote['total'];
        return $data;
    }

    /**
     * Format: RSV-YYYYMMDD-NNN (NNN = urutan transaksi pada hari tersebut).
     */
    private function generateBookingCode(): string
    {
        $prefix = 'RSV-' . date('Ymd') . '-';
        $row = $this->db->query(
            "SELECT booking_code FROM `{$this->table}` WHERE booking_code LIKE ? ORDER BY booking_code DESC LIMIT 1",
            [$prefix . '%']
        )->fetch();

        $next = $row ? ((int) substr($row['booking_code'], -3)) + 1 : 1;
        return $prefix . str_pad((string) $next, 3, '0', STR_PAD_LEFT);
    }

    private function setRoomStatus(int $roomId, string $status): void
    {
        $this->db->query("UPDATE rooms SET status = ? WHERE id = ?", [$status, $roomId]);
    }

    private function isValidDate(string $date): bool
    {
        $d = DateTimeImmutable::createFromFormat('Y-m-d', $date);
        return $d !== false && $d->format('Y-m-d') === $date;
    }

    private function rollbackIfNeeded(): void
    {
        if ($this->db->getConnection()->inTransaction()) {
            $this->db->rollback();
        }
    }
}
