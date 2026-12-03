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
}
