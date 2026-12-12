<?php
namespace App\Models;

use App\Core\BaseModel;
use App\Core\Validator;
use App\Exceptions\AppException;

/**
 * Class User
 *
 * Model entitas pengguna (Admin & Resepsionis).
 * Menerapkan: Inheritance (extends BaseModel), Polymorphism (override validate & getSummary),
 *             Encapsulation, Exception Handling.
 */
class User extends BaseModel
{
    /** @var string Nama tabel */
    protected string $table = 'users';

    /** @var array Kolom yang diizinkan untuk insert/update */
    protected array $fillable = ['username', 'password', 'full_name', 'role'];

    /** @var array Daftar role valid */
    private array $allowedRoles = ['admin', 'resepsionis'];

    /**
     * Override validate() dari BaseModel (Polymorphism).
     *
     * @param array $data
     * @return bool
     * @throws AppException
     */
    public function validate(array $data): bool
    {
        $validator = new Validator();
        $validator
            ->required('username', $data['username'] ?? '', 'Username')
            ->minLength('username', $data['username'] ?? '', 3, 'Username')
            ->maxLength('username', $data['username'] ?? '', 50, 'Username')
            ->required('full_name', $data['full_name'] ?? '', 'Nama Lengkap')
            ->required('role', $data['role'] ?? '', 'Role');

        if (!empty($data['role']) && !in_array($data['role'], $this->allowedRoles, true)) {
            $validator->addError('role', 'Role harus admin atau resepsionis.');
        }

        if (isset($data['password']) && $data['password'] !== '' && strlen((string) $data['password']) < 6) {
            $validator->addError('password', 'Password minimal 6 karakter.');
        }

        if ($validator->fails()) {
            throw new AppException($validator->firstError() ?? 'Data user tidak valid.', 'auth');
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
        $name = $data['full_name'] ?? '-';
        $role = strtoupper($data['role'] ?? '-');
        $username = $data['username'] ?? '-';
        return "{$name} (@{$username}) — [{$role}]";
    }

    /**
     * Memverifikasi username & password untuk login.
     *
     * @param string $username
     * @param string $password Password plain text dari form login
     * @return array|null Data user tanpa password jika valid, atau null jika gagal
     */
    public function authenticate(string $username, string $password): ?array
    {
        $user = $this->findOneBy('username', $username);
        if (!$user) {
            return null;
        }

        if (!password_verify($password, $user['password'])) {
            return null;
        }

        unset($user['password']);
        return $user;
    }

    /**
     * Membuat user baru dengan password ter-hash.
     *
     * @param array $data
     * @return int ID user baru
     * @throws AppException
     */
    public function register(array $data): int
    {
        if (empty($data['password'])) {
            throw new AppException('Password wajib diisi.', 'auth');
        }

        if ($this->findOneBy('username', $data['username'] ?? '') !== null) {
            throw new AppException('Username sudah digunakan.', 'auth');
        }

        $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        return $this->create($data);
    }

    /**
     * Memperbarui nama lengkap user.
     *
     * @param int $id
     * @param string $fullName
     * @return bool
     * @throws AppException
     */
    public function updateProfile(int $id, string $fullName): bool
    {
        $validator = new Validator();
        $validator
            ->required('full_name', $fullName, 'Nama Lengkap')
            ->minLength('full_name', $fullName, 3, 'Nama Lengkap')
            ->maxLength('full_name', $fullName, 100, 'Nama Lengkap');

        if ($validator->fails()) {
            throw new AppException($validator->firstError() ?? 'Nama lengkap tidak valid.', 'auth');
        }

        $this->db->query(
            "UPDATE `{$this->table}` SET `full_name` = ? WHERE `{$this->primaryKey}` = ?",
            [$fullName, $id]
        );
        return true;
    }

    /**
     * Mengganti password user dengan verifikasi password lama.
     *
     * @param int $id
     * @param string $currentPassword
     * @param string $newPassword
     * @return bool
     * @throws AppException
     */
    public function changePassword(int $id, string $currentPassword, string $newPassword): bool
    {
        $user = $this->findById($id);
        if ($user === null) {
            throw new AppException('Akun pengguna tidak ditemukan.', 'auth');
        }

        if (!password_verify($currentPassword, $user['password'])) {
            throw new AppException('Password lama tidak sesuai.', 'auth');
        }

        if (strlen($newPassword) < 6) {
            throw new AppException('Password baru minimal 6 karakter.', 'auth');
        }

        $hashed = password_hash($newPassword, PASSWORD_DEFAULT);
        $this->db->query(
            "UPDATE `{$this->table}` SET `password` = ? WHERE `{$this->primaryKey}` = ?",
            [$hashed, $id]
        );
        return true;
    }

    /**
     * Membangun klausa WHERE dan parameter untuk filter pencarian staff.
     *
     * @param string $keyword
     * @param string $roleFilter
     * @return array{0: string, 1: array}
     */
    private function buildFilterQuery(string $keyword = '', string $roleFilter = ''): array
    {
        $conditions = [];
        $params     = [];

        if ($keyword !== '') {
            $conditions[] = "(username LIKE ? OR full_name LIKE ?)";
            $like         = '%' . $keyword . '%';
            $params[]     = $like;
            $params[]     = $like;
        }

        if ($roleFilter !== '' && in_array($roleFilter, $this->allowedRoles, true)) {
            $conditions[] = "role = ?";
            $params[]     = $roleFilter;
        }

        $where = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';
        return [$where, $params];
    }

    /**
     * Menghitung total staff sesuai filter (untuk pagination).
     *
     * @param string $keyword
     * @param string $roleFilter
     * @return int
     */
    public function countFiltered(string $keyword = '', string $roleFilter = ''): int
    {
        [$where, $params] = $this->buildFilterQuery($keyword, $roleFilter);
        $sql = "SELECT COUNT(*) AS total FROM `{$this->table}` {$where}";
        $row = $this->db->query($sql, $params)->fetch();
        return (int) ($row['total'] ?? 0);
    }

    /**
     * Mengambil daftar staff dengan search, filter role, sorting, dan pagination.
     * Kolom password sengaja tidak diambil demi keamanan.
     *
     * @param string $keyword
     * @param string $roleFilter
     * @param string $sortBy
     * @param string $sortDir
     * @param int $limit
     * @param int $offset
     * @return array
     */
    public function searchPaginate(
        string $keyword = '',
        string $roleFilter = '',
        string $sortBy = 'id',
        string $sortDir = 'DESC',
        int $limit = 10,
        int $offset = 0
    ): array {
        $allowedSort = ['id', 'username', 'full_name', 'role', 'created_at'];
        if (!in_array($sortBy, $allowedSort, true)) {
            $sortBy = 'id';
        }
        $sortDir = strtoupper($sortDir) === 'ASC' ? 'ASC' : 'DESC';

        [$where, $params] = $this->buildFilterQuery($keyword, $roleFilter);

        $sql = "SELECT id, username, full_name, role, created_at, updated_at
                FROM `{$this->table}`
                {$where}
                ORDER BY `{$sortBy}` {$sortDir}
                LIMIT {$limit} OFFSET {$offset}";

        return $this->db->query($sql, $params)->fetchAll();
    }

    /**
     * Mengambil satu staff tanpa kolom password.
     *
     * @param int $id
     * @return array|null
     */
    public function findSafeById(int $id): ?array
    {
        $sql = "SELECT id, username, full_name, role, created_at, updated_at
                FROM `{$this->table}`
                WHERE `{$this->primaryKey}` = ?
                LIMIT 1";
        $row = $this->db->query($sql, [$id])->fetch();
        return $row ?: null;
    }

    /**
     * Memperbarui data staff oleh Admin (password opsional saat edit).
     *
     * @param int $id
     * @param array $data
     * @param int $currentUserId
     * @return bool
     * @throws AppException
     */
    public function updateStaff(int $id, array $data, int $currentUserId): bool
    {
        $existing = $this->findById($id);
        if ($existing === null) {
            throw new AppException('Data staff tidak ditemukan.', 'users');
        }

        $this->validate($data);

        // Cek duplikasi username milik user lain
        $dup = $this->db->query(
            "SELECT id FROM `{$this->table}` WHERE username = ? AND id != ? LIMIT 1",
            [$data['username'], $id]
        )->fetch();
        if ($dup) {
            throw new AppException('Username sudah digunakan oleh akun lain.', 'users');
        }

        // Cegah admin menurunkan role dirinya sendiri jika ia satu-satunya admin
        if ($id === $currentUserId && $existing['role'] === 'admin' && $data['role'] !== 'admin') {
            $adminCount = (int) ($this->db->query(
                "SELECT COUNT(*) AS total FROM `{$this->table}` WHERE role = 'admin'"
            )->fetch()['total'] ?? 0);

            if ($adminCount <= 1) {
                throw new AppException('Tidak dapat mengubah role admin terakhir.', 'users');
            }
        }

        if (!empty($data['password'])) {
            $hashed = password_hash($data['password'], PASSWORD_DEFAULT);
            $this->db->query(
                "UPDATE `{$this->table}`
                 SET `username` = ?, `full_name` = ?, `role` = ?, `password` = ?
                 WHERE `{$this->primaryKey}` = ?",
                [$data['username'], $data['full_name'], $data['role'], $hashed, $id]
            );
        } else {
            $this->db->query(
                "UPDATE `{$this->table}`
                 SET `username` = ?, `full_name` = ?, `role` = ?
                 WHERE `{$this->primaryKey}` = ?",
                [$data['username'], $data['full_name'], $data['role'], $id]
            );
        }

        return true;
    }

    /**
     * Menghapus staff dengan proteksi self-delete & relasi transaksi reservasi.
     *
     * @param int $id
     * @param int $currentUserId
     * @return bool
     * @throws AppException
     */
    public function deleteStaff(int $id, int $currentUserId): bool
    {
        if ($id === $currentUserId) {
            throw new AppException('Anda tidak dapat menghapus akun yang sedang digunakan login.', 'users');
        }

        $existing = $this->findById($id);
        if ($existing === null) {
            throw new AppException('Data staff tidak ditemukan.', 'users');
        }

        $handledCount = $this->getReservationCount($id);
        if ($handledCount > 0) {
            throw new AppException(
                "Akun tidak dapat dihapus karena tercatat memproses {$handledCount} data reservasi.",
                'users'
            );
        }

        return $this->delete($id);
    }

    /**
     * Menghitung jumlah reservasi yang ditangani oleh staff tertentu.
     *
     * @param int $userId
     * @return int
     */
    public function getReservationCount(int $userId): int
    {
        $row = $this->db->query(
            "SELECT COUNT(*) AS total FROM reservations WHERE user_id = ?",
            [$userId]
        )->fetch();
        return (int) ($row['total'] ?? 0);
    }

    /**
     * Mengambil riwayat reservasi terbaru yang diproses oleh staff tertentu.
     *
     * @param int $userId
     * @param int $limit
     * @return array
     */
    public function getHandledReservations(int $userId, int $limit = 5): array
    {
        $limit = max(1, min(20, $limit));
        return $this->db->query(
            "SELECT r.id, r.booking_code, r.check_in_date, r.check_out_date, r.total_price, r.status,
                    g.full_name AS guest_name, rm.room_number
             FROM reservations r
             JOIN guests g ON g.id = r.guest_id
             JOIN rooms rm ON rm.id = r.room_id
             WHERE r.user_id = ?
             ORDER BY r.created_at DESC
             LIMIT {$limit}",
            [$userId]
        )->fetchAll();
    }
}
