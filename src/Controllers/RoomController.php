<?php
namespace App\Controllers;

use App\Core\BaseController;
use App\Core\Paginator;
use App\Core\Session;
use App\Core\Validator;
use App\Exceptions\AppException;
use App\Models\Room;
use App\Models\RoomType;

/**
 * Class RoomController
 *
 * CRUD master Data Kamar + Upload Foto Kamar, Search, Filter, Sorting, dan Pagination.
 * Menerapkan: Inheritance (extends BaseController), RBAC, try-catch, File Upload Validation.
 */
class RoomController extends BaseController
{
    private Room $roomModel;
    private RoomType $roomTypeModel;

    /** @var array Tipe MIME gambar yang diizinkan */
    private array $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    /** @var int Batas ukuran file foto kamar (2 MB) */
    private int $maxUploadSize = 2097152;

    /** @var string Direktori fisik penyimpanan foto kamar */
    private string $uploadDir;

    public function __construct()
    {
        parent::__construct();
        $this->requireRole(['admin', 'resepsionis']);
        $this->roomModel     = new Room();
        $this->roomTypeModel = new RoomType();
        $this->uploadDir     = __DIR__ . '/../../public/uploads/rooms';
    }

    /**
     * Daftar kamar dengan search, filter tipe/status, sorting, dan pagination.
     */
    public function index(): void
    {
        $keyword = (string) $this->queryParam('q', '');
        $typeId  = (string) $this->queryParam('type', '');
        $status  = (string) $this->queryParam('status', '');
        $sortBy  = (string) $this->queryParam('sort', 'room_number');
        $sortDir = strtoupper((string) $this->queryParam('dir', 'ASC')) === 'DESC' ? 'DESC' : 'ASC';
        $page    = max(1, (int) $this->queryParam('page', 1));

        $totalItems = $this->roomModel->countFiltered($keyword, $typeId, $status);
        $paginator  = (new Paginator($totalItems, 10, $page))->appends([
            'q'      => $keyword,
            'type'   => $typeId,
            'status' => $status,
            'sort'   => $sortBy,
            'dir'    => $sortDir,
        ]);

        $rooms = $this->roomModel->searchPaginate(
            $keyword,
            $typeId,
            $status,
            $sortBy,
            $sortDir,
            $paginator->getPerPage(),
            $paginator->getOffset()
        );

        $this->view('rooms/index', [
            'pageTitle'  => 'Data Kamar',
            'activeMenu' => 'rooms',
            'rooms'      => $rooms,
            'roomTypes'  => $this->roomTypeModel->getAllForDropdown(),
            'paginator'  => $paginator,
            'keyword'    => $keyword,
            'typeFilter' => $typeId,
            'status'     => $status,
            'sortBy'     => $sortBy,
            'sortDir'    => $sortDir,
        ]);
    }

    /**
     * Form tambah kamar baru.
     */
    public function create(): void
    {
        $this->requireRole('admin');
        $this->view('rooms/create', [
            'pageTitle'  => 'Tambah Kamar Baru',
            'activeMenu' => 'rooms',
            'roomTypes'  => $this->roomTypeModel->getAllForDropdown(),
            'old'        => $this->pullOld(),
        ]);
    }

    /**
     * Proses simpan kamar baru (+ opsional upload foto kamar).
     */
    public function store(): void
    {
        $this->requireRole('admin');
        $data          = $this->collectInput();
        $uploadedImage = null;

        try {
            if (!empty($_FILES['image']) && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $uploadedImage = $this->handleImageUpload($_FILES['image'], $data['room_number']);
                $data['image'] = $uploadedImage;
            }

            $id = $this->roomModel->createRoom($data);
            Session::setFlash('success', 'Kamar "' . $data['room_number'] . '" berhasil ditambahkan.');
            $this->redirect('/rooms/detail/' . $id);
        } catch (AppException $e) {
            if ($uploadedImage !== null) {
                $this->deleteImageFile($uploadedImage);
            }
            $this->failBack($e->getMessage(), $data, '/rooms/create');
        } catch (\Throwable $e) {
            if ($uploadedImage !== null) {
                $this->deleteImageFile($uploadedImage);
            }
            $this->failBack('Terjadi kesalahan saat menyimpan data kamar.', $data, '/rooms/create');
        }
    }

    /**
     * Form edit data kamar.
     */
    public function edit(int|string $id): void
    {
        $this->requireRole('admin');
        $room = $this->findOrRedirect((int) $id);

        $this->view('rooms/edit', [
            'pageTitle'  => 'Edit Kamar ' . $room['room_number'],
            'activeMenu' => 'rooms',
            'room'       => array_merge($room, $this->pullOld()),
            'roomTypes'  => $this->roomTypeModel->getAllForDropdown(),
        ]);
    }

    /**
     * Proses update data kamar (+ ganti / hapus foto kamar).
     */
    public function update(int|string $id): void
    {
        $this->requireRole('admin');
        $roomId        = (int) $id;
        $existing      = $this->findOrRedirect($roomId);
        $data          = $this->collectInput();
        $removeImage   = $this->input('remove_image', '') === '1';
        $uploadedImage = null;

        // Pertahankan gambar lama jika tidak diganti & tidak dihapus
        $data['image'] = $removeImage ? null : ($existing['image'] ?? null);

        try {
            if (!empty($_FILES['image']) && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $uploadedImage = $this->handleImageUpload($_FILES['image'], $data['room_number']);
                $data['image'] = $uploadedImage;
            }

            $this->roomModel->updateRoom($roomId, $data);

            // Hapus file foto lama jika diganti foto baru atau dicentang hapus
            if (!empty($existing['image']) && ($uploadedImage !== null || $removeImage)) {
                $this->deleteImageFile((string) $existing['image']);
            }

            Session::setFlash('success', 'Data kamar berhasil diperbarui.');
            $this->redirect('/rooms/detail/' . $roomId);
        } catch (AppException $e) {
            if ($uploadedImage !== null) {
                $this->deleteImageFile($uploadedImage);
            }
            $this->failBack($e->getMessage(), $data, '/rooms/edit/' . $roomId);
        } catch (\Throwable $e) {
            if ($uploadedImage !== null) {
                $this->deleteImageFile($uploadedImage);
            }
            $this->failBack('Gagal memperbarui data kamar.', $data, '/rooms/edit/' . $roomId);
        }
    }

    /**
     * Halaman detail kamar beserta foto dan riwayat reservasi kamar.
     */
    public function detail(int|string $id): void
    {
        $room = $this->findOrRedirect((int) $id);

        $this->view('rooms/detail', [
            'pageTitle'        => 'Detail Kamar ' . $room['room_number'],
            'activeMenu'       => 'rooms',
            'room'             => $room,
            'summary'          => $this->roomModel->getSummary($room),
            'reservationCount' => $this->roomModel->getReservationCount((int) $room['id']),
            'history'          => $this->roomModel->getReservationHistory((int) $room['id'], 5),
        ]);
    }

    /**
     * Proses hapus kamar (khusus Admin).
     */
    public function destroy(int|string $id): void
    {
        $this->requireRole('admin');

        try {
            $oldImage = $this->roomModel->deleteRoom((int) $id);
            if ($oldImage !== null) {
                $this->deleteImageFile($oldImage);
            }
            Session::setFlash('success', 'Data kamar berhasil dihapus.');
        } catch (AppException $e) {
            Session::setFlash('danger', $e->getMessage());
        } catch (\Throwable $e) {
            Session::setFlash('danger', 'Gagal menghapus data kamar.');
        }

        $this->redirect('/rooms');
    }

    // ======================================================
    // HELPER UPLOAD FOTO & FORM
    // ======================================================

    /**
     * Memvalidasi dan memindahkan file foto kamar ke public/uploads/rooms/.
     * Mengembalikan path relatif terhadap public/ (misal: uploads/rooms/room_101_xxx.jpg).
     *
     * @throws AppException
     */
    private function handleImageUpload(array $file, string $roomNumber): string
    {
        $validator = new Validator();
        $validator->file('image', $file, array_keys($this->allowedMimes), $this->maxUploadSize);
        if ($validator->fails()) {
            throw new AppException($validator->firstError() ?? 'File foto kamar tidak valid.', 'rooms');
        }

        // Verifikasi MIME asli dari konten file (bukan hanya header browser)
        $mime = $file['type'] ?? '';
        if (function_exists('finfo_open') && !empty($file['tmp_name'])) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $detected = finfo_file($finfo, $file['tmp_name']);
                finfo_close($finfo);
                if (is_string($detected) && $detected !== '') {
                    $mime = $detected;
                }
            }
        }

        if (!isset($this->allowedMimes[$mime])) {
            throw new AppException('Format foto harus JPG, PNG, atau WEBP.', 'rooms');
        }

        if (!is_dir($this->uploadDir) && !mkdir($this->uploadDir, 0775, true)) {
            throw new AppException('Folder penyimpanan foto kamar tidak dapat dibuat.', 'rooms');
        }

        $safeRoom = preg_replace('/[^A-Za-z0-9\-]/', '', $roomNumber) ?: 'kamar';
        $ext      = $this->allowedMimes[$mime];
        $filename = sprintf('room_%s_%d_%s.%s', $safeRoom, time(), bin2hex(random_bytes(4)), $ext);
        $destPath = $this->uploadDir . DIRECTORY_SEPARATOR . $filename;

        if (!move_uploaded_file($file['tmp_name'], $destPath)) {
            throw new AppException('Gagal menyimpan file foto kamar ke server.', 'rooms');
        }

        return 'uploads/rooms/' . $filename;
    }

    /**
     * Menghapus file foto lama dari disk secara aman (hanya di dalam folder uploads/rooms/).
     */
    private function deleteImageFile(string $relativePath): void
    {
        $filename = basename($relativePath);
        if ($filename === '' || $filename === '.gitkeep') {
            return;
        }
        $fullPath = $this->uploadDir . DIRECTORY_SEPARATOR . $filename;
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }

    private function collectInput(): array
    {
        return [
            'room_type_id' => $this->input('room_type_id', ''),
            'room_number'  => $this->input('room_number', ''),
            'floor'        => $this->input('floor', '1'),
            'status'       => $this->input('status', 'available'),
        ];
    }

    private function findOrRedirect(int $id): array
    {
        $room = $this->roomModel->findDetail($id);
        if ($room === null) {
            Session::setFlash('danger', 'Data kamar tidak ditemukan.');
            $this->redirect('/rooms');
        }
        return $room;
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
