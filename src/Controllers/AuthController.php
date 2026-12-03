<?php
namespace App\Controllers;

use App\Core\BaseController;
use App\Core\Session;
use App\Core\Validator;
use App\Exceptions\AppException;
use App\Models\User;

/**
 * Class AuthController
 *
 * Mengelola proses autentikasi (Login, Logout, Session user).
 * Menerapkan: Inheritance (extends BaseController), Constructor, try-catch.
 */
class AuthController extends BaseController
{
    /** @var User Model User */
    private User $userModel;

    /**
     * Constructor.
     */
    public function __construct()
    {
        parent::__construct();
        $this->userModel = new User();
    }

    /**
     * Menampilkan halaman login.
     */
    public function loginForm(): void
    {
        if (Session::isLoggedIn()) {
            $this->redirect('/dashboard');
        }

        $this->view('auth/login', [
            'pageTitle' => 'Login — ' . ($this->config['app_name'] ?? 'HotelKu'),
        ]);
    }

    /**
     * Memproses request login (POST).
     */
    public function login(): void
    {
        $username = $this->input('username');
        $password = $_POST['password'] ?? '';

        try {
            $validator = new Validator();
            $validator
                ->required('username', $username, 'Username')
                ->required('password', $password, 'Password');

            if ($validator->fails()) {
                throw new AppException($validator->firstError() ?? 'Username dan password wajib diisi.', 'auth');
            }

            $user = $this->userModel->authenticate($username, $password);
            if ($user === null) {
                throw new AppException('Username atau password salah.', 'auth');
            }

            // Regenerasi ID session untuk mencegah session fixation
            session_regenerate_id(true);

            Session::set('user_id', $user['id']);
            Session::set('username', $user['username']);
            Session::set('full_name', $user['full_name']);
            Session::set('role', $user['role']);

            Session::setFlash('success', 'Selamat datang, ' . $user['full_name'] . '!');
            $this->redirect('/dashboard');
        } catch (AppException $e) {
            Session::setFlash('danger', $e->getMessage());
            $this->redirect('/auth/login');
        } catch (\Throwable $e) {
            Session::setFlash('danger', 'Terjadi kesalahan saat proses login.');
            $this->redirect('/auth/login');
        }
    }

    /**
     * Memproses logout dan menghancurkan session.
     */
    public function logout(): void
    {
        Session::destroy();
        Session::start();
        Session::setFlash('info', 'Anda telah logout dari sistem.');
        $this->redirect('/auth/login');
    }
}
