<?php
namespace App\Controllers;

use App\Core\BaseController;
use App\Core\Paginator;
use App\Core\Session;
use App\Exceptions\AppException;
use App\Models\Guest;

/**
 * Class GuestController
 *
 * CRUD data Tamu + halaman riwayat reservasi tamu.
 * Menerapkan: Inheritance (extends BaseController), RBAC, Pagination, Search, Sorting, try-catch.
 */
class GuestController extends BaseController
{
    private Guest $guestModel;

    public function __construct()
    {
        parent::__construct();
        $this->requireRole(['admin', 'resepsionis']);
        $this->guestModel = new Guest();
    }

    public function index(): void
    {
        $keyword = (string) $this->queryParam('q', '');
        $sortBy  = (string) $this->queryParam('sort', 'id');
        $sortDir = strtoupper((string) $this->queryParam('dir', 'DESC')) === 'ASC' ? 'ASC' : 'DESC';
        $page    = max(1, (int) $this->queryParam('page', 1));

        $paginator = new Paginator($this->guestModel->countFiltered($keyword), 10, $page);
        $guests    = $this->guestModel->searchPaginate(
            $keyword, $sortBy, $sortDir, $paginator->getPerPage(), $paginator->getOffset()
        );

        $this->view('guests/index', [
            'pageTitle'  => 'Data Tamu',
            'activeMenu' => 'guests',
            'guests'     => $guests,
            'paginator'  => $paginator,
            'keyword'    => $keyword,
            'sortBy'     => $sortBy,
            'sortDir'    => $sortDir,
        ]);
    }

    public function create(): void
    {
        $this->view('guests/create', [
            'pageTitle'  => 'Tambah Tamu Baru',
            'activeMenu' => 'guests',
            'old'        => $this->pullOld(),
        ]);
    }

    public function store(): void
    {
        $data = $this->collectInput();

        try {
            $id = $this->guestModel->createGuest($data);
            Session::setFlash('success', 'Data tamu "' . $data['full_name'] . '" berhasil ditambahkan.');
            $this->redirect('/guests/detail/' . $id);
        } catch (AppException $e) {
            $this->failBack($e->getMessage(), $data, '/guests/create');
        } catch (\Throwable $e) {
            $this->failBack('Terjadi kesalahan saat menyimpan data tamu.', $data, '/guests/create');
        }
    }

    public function edit(int|string $id): void
    {
        $guest = $this->findOrRedirect((int) $id);

        $this->view('guests/edit', [
            'pageTitle'  => 'Edit Data Tamu',
            'activeMenu' => 'guests',
            'guest'      => array_merge($guest, $this->pullOld()),
        ]);
    }

    public function update(int|string $id): void
    {
        $guestId = (int) $id;
        $data    = $this->collectInput();

        try {
            $this->guestModel->updateGuest($guestId, $data);
            Session::setFlash('success', 'Data tamu berhasil diperbarui.');
            $this->redirect('/guests/detail/' . $guestId);
        } catch (AppException $e) {
            $this->failBack($e->getMessage(), $data, '/guests/edit/' . $guestId);
        } catch (\Throwable $e) {
            $this->failBack('Gagal memperbarui data tamu.', $data, '/guests/edit/' . $guestId);
        }
    }

    /**
     * Detail tamu + riwayat seluruh reservasinya.
     */
    public function detail(int|string $id): void
    {
        $guest = $this->findOrRedirect((int) $id);

        $this->view('guests/detail', [
            'pageTitle'  => 'Detail Tamu',
            'activeMenu' => 'guests',
            'guest'      => $guest,
            'summary'    => $this->guestModel->getSummary($guest),
            'stats'      => $this->guestModel->getStats((int) $guest['id']),
            'history'    => $this->guestModel->getReservationHistory((int) $guest['id']),
        ]);
    }

    public function destroy(int|string $id): void
    {
        $this->requireRole('admin');

        try {
            $this->guestModel->deleteGuest((int) $id);
            Session::setFlash('success', 'Data tamu berhasil dihapus.');
        } catch (AppException $e) {
            Session::setFlash('danger', $e->getMessage());
        } catch (\Throwable $e) {
            Session::setFlash('danger', 'Gagal menghapus data tamu.');
        }

        $this->redirect('/guests');
    }

    // ------------------------------------------------------

    private function collectInput(): array
    {
        return [
            'identity_number' => $this->input('identity_number'),
            'full_name'       => $this->input('full_name'),
            'email'           => $this->input('email'),
            'phone'           => $this->input('phone'),
            'address'         => $this->input('address'),
        ];
    }

    private function findOrRedirect(int $id): array
    {
        $guest = $this->guestModel->findById($id);
        if ($guest === null) {
            Session::setFlash('danger', 'Data tamu tidak ditemukan.');
            $this->redirect('/guests');
        }
        return $guest;
    }

    /** Simpan input lama + pesan error, lalu kembali ke form. */
    private function failBack(string $message, array $data, string $path): void
    {
        Session::setFlash('danger', $message);
        Session::set('old_input', $data);
        $this->redirect($path);
    }

    private function pullOld(): array
    {
        $old = Session::get('old_input', []);
        Session::remove('old_input');
        return is_array($old) ? $old : [];
    }
}
