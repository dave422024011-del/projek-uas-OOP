<?php
namespace App\Controllers;

use App\Core\BaseController;
use App\Core\Paginator;
use App\Core\Session;
use App\Exceptions\AppException;
use App\Models\RoomType;

/**
 * Class RoomTypeController
 *
 * CRUD master Tipe Kamar.
 * Menerapkan: Inheritance (extends BaseController), RBAC, Pagination, Search, Sorting, try-catch.
 */
class RoomTypeController extends BaseController
{
    private RoomType $roomTypeModel;

    public function __construct()
    {
        parent::__construct();
        $this->requireRole(['admin', 'resepsionis']);
        $this->roomTypeModel = new RoomType();
    }

    public function index(): void
    {
        $keyword = (string) $this->queryParam('q', '');
        $sortBy  = (string) $this->queryParam('sort', 'id');
        $sortDir = strtoupper((string) $this->queryParam('dir', 'DESC')) === 'ASC' ? 'ASC' : 'DESC';
        $page    = max(1, (int) $this->queryParam('page', 1));

        $paginator = new Paginator($this->roomTypeModel->countFiltered($keyword), 10, $page);
        $roomTypes = $this->roomTypeModel->searchPaginate(
            $keyword,
            $sortBy,
            $sortDir,
            $paginator->getPerPage(),
            $paginator->getOffset()
        );

        $this->view('room_types/index', [
            'pageTitle'  => 'Master Tipe Kamar',
            'activeMenu' => 'room_types',
            'roomTypes'  => $roomTypes,
            'paginator'  => $paginator,
            'keyword'    => $keyword,
            'sortBy'     => $sortBy,
            'sortDir'    => $sortDir,
        ]);
    }

    public function create(): void
    {
        $this->requireRole('admin');
        $this->view('room_types/create', [
            'pageTitle'  => 'Tambah Tipe Kamar',
            'activeMenu' => 'room_types',
            'old'        => $this->pullOld(),
        ]);
    }

    public function store(): void
    {
        $this->requireRole('admin');
        $data = $this->collectInput();

        try {
            $id = $this->roomTypeModel->createRoomType($data);
            Session::setFlash('success', 'Tipe kamar "' . $data['name'] . '" berhasil ditambahkan.');
            $this->redirect('/room-types/detail/' . $id);
        } catch (AppException $e) {
            $this->failBack($e->getMessage(), $data, '/room-types/create');
        } catch (\Throwable $e) {
            $this->failBack('Terjadi kesalahan saat menyimpan tipe kamar.', $data, '/room-types/create');
        }
    }

    public function edit(int|string $id): void
    {
        $this->requireRole('admin');
        $roomType = $this->findOrRedirect((int) $id);

        $this->view('room_types/edit', [
            'pageTitle'  => 'Edit Tipe Kamar',
            'activeMenu' => 'room_types',
            'roomType'   => array_merge($roomType, $this->pullOld()),
        ]);
    }

    public function update(int|string $id): void
    {
        $this->requireRole('admin');
        $roomTypeId = (int) $id;
        $data       = $this->collectInput();

        try {
            $this->roomTypeModel->updateRoomType($roomTypeId, $data);
            Session::setFlash('success', 'Tipe kamar berhasil diperbarui.');
            $this->redirect('/room-types/detail/' . $roomTypeId);
        } catch (AppException $e) {
            $this->failBack($e->getMessage(), $data, '/room-types/edit/' . $roomTypeId);
        } catch (\Throwable $e) {
            $this->failBack('Gagal memperbarui tipe kamar.', $data, '/room-types/edit/' . $roomTypeId);
        }
    }

    public function detail(int|string $id): void
    {
        $roomType = $this->findOrRedirect((int) $id);

        $this->view('room_types/detail', [
            'pageTitle'  => 'Detail Tipe Kamar',
            'activeMenu' => 'room_types',
            'roomType'   => $roomType,
            'summary'    => $this->roomTypeModel->getSummary($roomType),
            'roomCount'  => $this->roomTypeModel->getRoomCount((int) $roomType['id']),
        ]);
    }

    public function destroy(int|string $id): void
    {
        $this->requireRole('admin');

        try {
            $this->roomTypeModel->deleteRoomType((int) $id);
            Session::setFlash('success', 'Tipe kamar berhasil dihapus.');
        } catch (AppException $e) {
            Session::setFlash('danger', $e->getMessage());
        } catch (\Throwable $e) {
            Session::setFlash('danger', 'Gagal menghapus tipe kamar.');
        }

        $this->redirect('/room-types');
    }

    // ------------------------------------------------------

    private function collectInput(): array
    {
        return [
            'name'        => $this->input('name'),
            'base_price'  => $this->input('base_price'),
            'capacity'    => $this->input('capacity'),
            'description' => $this->input('description'),
        ];
    }

    private function findOrRedirect(int $id): array
    {
        $roomType = $this->roomTypeModel->findById($id);
        if ($roomType === null) {
            Session::setFlash('danger', 'Tipe kamar tidak ditemukan.');
            $this->redirect('/room-types');
        }
        return $roomType;
    }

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
