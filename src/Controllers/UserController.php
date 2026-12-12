<?php
namespace App\Controllers;

use App\Core\BaseController;
use App\Core\Paginator;
use App\Core\Session;
use App\Exceptions\AppException;
use App\Models\User;

/**
 * Class UserController
 *
 * Mengelola CRUD data Staff / Pengguna (khusus role Admin).
 * Menerapkan: Inheritance (extends BaseController), RBAC (requireRole),
 *             Pagination, Search, Filter, Sorting, try-catch.
 */
class UserController extends BaseController
{
    /** @var User Model User */
    private User $userModel;

    /**
     * Constructor — wajib login & role admin.
     */
    public function __construct()
    {
        parent::__construct();
        $this->requireRole('admin');
        $this->userModel = new User();
    }

    /**
     * Daftar staff dengan search, filter role, sorting, dan pagination.
     */
    public function index(): void
    {
        $keyword = (string) $this->queryParam('q', '');
        $role    = (string) $this->queryParam('role', '');
        $sortBy  = (string) $this->queryParam('sort', 'id');
        $sortDir = strtoupper((string) $this->queryParam('dir', 'DESC')) === 'ASC' ? 'ASC' : 'DESC';
        $page    = max(1, (int) $this->queryParam('page', 1));
        $perPage = 10;

        $totalItems = $this->userModel->countFiltered($keyword, $role);
        $paginator  = new Paginator($totalItems, $perPage, $page);

        $users = $this->userModel->searchPaginate(
            $keyword,
            $role,
            $sortBy,
            $sortDir,
            $paginator->getPerPage(),
            $paginator->getOffset()
        );

        $this->view('users/index', [
            'pageTitle'  => 'Kelola Staff & Pengguna',
            'activeMenu' => 'users',
            'users'      => $users,
            'paginator'  => $paginator,
            'keyword'    => $keyword,
            'roleFilter' => $role,
            'sortBy'     => $sortBy,
            'sortDir'    => $sortDir,
        ]);
    }

    /**
     * Form tambah staff baru.
     */
    public function create(): void
    {
        $this->view('users/create', [
            'pageTitle'  => 'Tambah Staff Baru',
            'activeMenu' => 'users',
        ]);
    }

    /**
     * Proses simpan staff baru (POST).
     */
    public function store(): void
    {
        $data = [
            'username'  => $this->input('username'),
            'full_name' => $this->input('full_name'),
            'role'      => $this->input('role', 'resepsionis'),
            'password'  => $_POST['password'] ?? '',
        ];
        $confirmPassword = $_POST['confirm_password'] ?? '';

        try {
            if ($data['password'] !== $confirmPassword) {
                throw new AppException('Konfirmasi password tidak cocok.', 'users');
            }

            $this->userModel->register($data);
            Session::setFlash('success', 'Akun staff "' . $data['username'] . '" berhasil ditambahkan.');
            $this->redirect('/users');
        } catch (AppException $e) {
            Session::setFlash('danger', $e->getMessage());
            $this->redirect('/users/create');
        } catch (\Throwable $e) {
            Session::setFlash('danger', 'Terjadi kesalahan saat menyimpan data staff.');
            $this->redirect('/users/create');
        }
    }

    /**
     * Form edit data staff.
     *
     * @param int|string $id
     */
    public function edit(int|string $id): void
    {
        $user = $this->userModel->findSafeById((int) $id);
        if ($user === null) {
            Session::setFlash('danger', 'Data staff tidak ditemukan.');
            $this->redirect('/users');
        }

        $this->view('users/edit', [
            'pageTitle'  => 'Edit Data Staff',
            'activeMenu' => 'users',
            'user'       => $user,
        ]);
    }

    /**
     * Proses update data staff (POST).
     *
     * @param int|string $id
     */
    public function update(int|string $id): void
    {
        $userId        = (int) $id;
        $currentUserId = (int) Session::get('user_id');

        $data = [
            'username'  => $this->input('username'),
            'full_name' => $this->input('full_name'),
            'role'      => $this->input('role'),
            'password'  => $_POST['password'] ?? '',
        ];

        try {
            $this->userModel->updateStaff($userId, $data, $currentUserId);

            // Sinkronkan session jika admin mengedit akunnya sendiri
            if ($userId === $currentUserId) {
                Session::set('username', $data['username']);
                Session::set('full_name', $data['full_name']);
                Session::set('role', $data['role']);
            }

            Session::setFlash('success', 'Data staff berhasil diperbarui.');
            $this->redirect('/users');
        } catch (AppException $e) {
            Session::setFlash('danger', $e->getMessage());
            $this->redirect('/users/edit/' . $userId);
        } catch (\Throwable $e) {
            Session::setFlash('danger', 'Gagal memperbarui data staff.');
            $this->redirect('/users/edit/' . $userId);
        }
    }

    /**
     * Halaman detail staff beserta riwayat reservasi yang ditangani.
     *
     * @param int|string $id
     */
    public function detail(int|string $id): void
    {
        $userId = (int) $id;
        $user   = $this->userModel->findSafeById($userId);

        if ($user === null) {
            Session::setFlash('danger', 'Data staff tidak ditemukan.');
            $this->redirect('/users');
        }

        $handledCount        = $this->userModel->getReservationCount($userId);
        $handledReservations = $this->userModel->getHandledReservations($userId, 5);

        $this->view('users/detail', [
            'pageTitle'           => 'Detail Staff',
            'activeMenu'          => 'users',
            'user'                => $user,
            'summary'             => $this->userModel->getSummary($user),
            'handledCount'        => $handledCount,
            'handledReservations' => $handledReservations,
        ]);
    }

    /**
     * Proses hapus staff (POST).
     *
     * @param int|string $id
     */
    public function destroy(int|string $id): void
    {
        $userId        = (int) $id;
        $currentUserId = (int) Session::get('user_id');

        try {
            $this->userModel->deleteStaff($userId, $currentUserId);
            Session::setFlash('success', 'Akun staff berhasil dihapus.');
        } catch (AppException $e) {
            Session::setFlash('danger', $e->getMessage());
        } catch (\Throwable $e) {
            Session::setFlash('danger', 'Gagal menghapus akun staff.');
        }

        $this->redirect('/users');
    }
}
