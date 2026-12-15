<?php
namespace App\Controllers;

use App\Core\BaseController;
use App\Core\Paginator;
use App\Core\Session;
use App\Exceptions\AppException;
use App\Models\EmailLog;
use App\Models\Guest;
use App\Models\Reservation;
use App\Services\CsvExporter;
use App\Services\EmailSimulationService;
use App\Services\PdfExporter;
use App\Services\Text;

/**
 * Class ReservationController
 *
 * CRUD transaksi reservasi, alur status (confirm/check-in/check-out/cancel),
 * invoice PDF, export CSV, dan log email simulasi.
 * Menerapkan: Inheritance, RBAC, Pagination/Search/Filter/Sorting, try-catch,
 *             Polymorphism (ExportableInterface: PdfExporter & CsvExporter).
 */
class ReservationController extends BaseController
{
    private Reservation $reservationModel;
    private Guest $guestModel;
    private EmailLog $emailLogModel;
    private EmailSimulationService $mailer;

    public function __construct()
    {
        parent::__construct();
        $this->requireRole(['admin', 'resepsionis']);

        $this->reservationModel = new Reservation();
        $this->guestModel       = new Guest();
        $this->emailLogModel    = new EmailLog();
        $this->mailer           = new EmailSimulationService(
            $this->emailLogModel,
            (string) ($this->config['app_name'] ?? 'HotelKu')
        );
    }

    // ======================================================
    // LIST
    // ======================================================

    public function index(): void
    {
        $f       = $this->readFilters();
        $sortBy  = (string) $this->queryParam('sort', 'id');
        $sortDir = strtoupper((string) $this->queryParam('dir', 'DESC')) === 'ASC' ? 'ASC' : 'DESC';
        $page    = max(1, (int) $this->queryParam('page', 1));

        $paginator = new Paginator(
            $this->reservationModel->countFiltered($f['q'], $f['status'], $f['from'], $f['to']), 10, $page
        );

        $reservations = $this->reservationModel->searchPaginate(
            $f['q'], $f['status'], $f['from'], $f['to'],
            $sortBy, $sortDir, $paginator->getPerPage(), $paginator->getOffset()
        );

        $this->view('reservations/index', [
            'pageTitle'    => 'Data Reservasi',
            'activeMenu'   => 'reservations',
            'reservations' => $reservations,
            'paginator'    => $paginator,
            'filters'      => $f,
            'sortBy'       => $sortBy,
            'sortDir'      => $sortDir,
        ]);
    }

    // ======================================================
    // CREATE / STORE
    // ======================================================

    public function create(): void
    {
        $old = $this->pullOld();
        if (empty($old['guest_id'])) {
            $old['guest_id'] = (int) $this->queryParam('guest_id', 0); // dari tombol di detail tamu
        }

        $this->view('reservations/create', [
            'pageTitle'  => 'Buat Reservasi Baru',
            'activeMenu' => 'reservations',
            'old'        => $old,
            'guests'     => $this->guestModel->findAll('full_name', 'ASC'),
            'rooms'      => $this->reservationModel->getRoomOptions(),
        ]);
    }

    public function store(): void
    {
        $data = $this->collectInput();

        try {
            $id  = $this->reservationModel->book($data, (int) Session::get('user_id'));
            $msg = 'Reservasi berhasil dibuat.';
            if (($data['status'] ?? 'confirmed') !== 'pending') {
                $msg .= $this->sendMail($id, 'confirmation');
            }
            Session::setFlash('success', $msg);
            $this->redirect('/reservations/detail/' . $id);
        } catch (AppException $e) {
            $this->failBack($e->getMessage(), $data, '/reservations/create');
        } catch (\Throwable $e) {
            $this->failBack('Terjadi kesalahan saat menyimpan reservasi.', $data, '/reservations/create');
        }
    }

    // ======================================================
    // EDIT / UPDATE
    // ======================================================

    public function edit(int|string $id): void
    {
        $res = $this->findOrRedirect((int) $id);

        if (!in_array($res['status'], ['pending', 'confirmed'], true)) {
            Session::setFlash('warning', 'Hanya reservasi pending/confirmed yang dapat diubah.');
            $this->redirect('/reservations/detail/' . $res['id']);
        }

        $this->view('reservations/edit', [
            'pageTitle'   => 'Edit Reservasi ' . $res['booking_code'],
            'activeMenu'  => 'reservations',
            'reservation' => $res,
            'old'         => array_merge($res, $this->pullOld()),
            'guests'      => $this->guestModel->findAll('full_name', 'ASC'),
            'rooms'       => $this->reservationModel->getRoomOptions(),
        ]);
    }

    public function update(int|string $id): void
    {
        $resId = (int) $id;
        $data  = $this->collectInput();

        try {
            $before = $this->reservationModel->findById($resId);
            $this->reservationModel->updateReservation($resId, $data);

            $msg = 'Reservasi berhasil diperbarui.';
            // pending -> confirmed lewat form edit: kirim email konfirmasi
            if ($before && $before['status'] === 'pending' && ($data['status'] ?? '') === 'confirmed') {
                $msg .= $this->sendMail($resId, 'confirmation');
            }
            Session::setFlash('success', $msg);
            $this->redirect('/reservations/detail/' . $resId);
        } catch (AppException $e) {
            $this->failBack($e->getMessage(), $data, '/reservations/edit/' . $resId);
        } catch (\Throwable $e) {
            $this->failBack('Gagal memperbarui reservasi.', $data, '/reservations/edit/' . $resId);
        }
    }

    // ======================================================
    // DETAIL / DELETE
    // ======================================================

    public function detail(int|string $id): void
    {
        $res = $this->findOrRedirect((int) $id);

        $this->view('reservations/detail', [
            'pageTitle'   => 'Detail Reservasi ' . $res['booking_code'],
            'activeMenu'  => 'reservations',
            'reservation' => $res,
            'summary'     => $this->reservationModel->getSummary($res),
            'breakdown'   => $this->reservationModel->explain($res),
            'emails'      => $this->emailLogModel->getByReservation((int) $res['id']),
        ]);
    }

    public function destroy(int|string $id): void
    {
        $this->requireRole('admin');

        try {
            $this->reservationModel->deleteReservation((int) $id);
            Session::setFlash('success', 'Reservasi berhasil dihapus.');
        } catch (AppException $e) {
            Session::setFlash('danger', $e->getMessage());
        } catch (\Throwable $e) {
            Session::setFlash('danger', 'Gagal menghapus reservasi.');
        }

        $this->redirect('/reservations');
    }

    // ======================================================
    // ALUR STATUS
    // ======================================================

    public function confirm(int|string $id): void
    {
        $this->runAction((int) $id, 'confirm', 'Reservasi dikonfirmasi.', 'confirmation');
    }

    public function checkIn(int|string $id): void
    {
        $this->runAction((int) $id, 'checkIn', 'Check-in berhasil. Status kamar menjadi occupied.');
    }

    public function checkOut(int|string $id): void
    {
        $this->runAction((int) $id, 'checkOut', 'Check-out berhasil. Kamar kembali available.');
    }

    public function cancel(int|string $id): void
    {
        $this->runAction((int) $id, 'cancel', 'Reservasi dibatalkan.', 'cancellation', 'danger');
    }

    private function runAction(
        int $id,
        string $method,
        string $successMessage,
        ?string $mailType = null,
        string $flashType = 'success'
    ): void {
        try {
            $this->reservationModel->$method($id);
            $msg = $successMessage . ($mailType ? $this->sendMail($id, $mailType) : '');
            Session::setFlash($flashType, $msg);
        } catch (AppException $e) {
            Session::setFlash('danger', $e->getMessage());
        } catch (\Throwable $e) {
            Session::setFlash('danger', 'Aksi gagal diproses.');
        }

        $this->redirect('/reservations/detail/' . $id);
    }

    // ======================================================
    // INVOICE (PDF) & EXPORT CSV
    // ======================================================

    public function invoice(int|string $id): void
    {
        $res = $this->findOrRedirect((int) $id);

        (new PdfExporter())->export([
            'reservation' => $res,
            'breakdown'   => $this->reservationModel->explain($res),
            'appName'     => $this->config['app_name'] ?? 'HotelKu',
        ], 'invoice-' . $res['booking_code']);
        exit;
    }

    public function exportCsv(): void
    {
        $f    = $this->readFilters();
        $rows = $this->reservationModel->getForExport($f['q'], $f['status'], $f['from'], $f['to']);

        $data = array_map(fn(array $r) => [
            'Kode Booking'   => $r['booking_code'],
            'Tamu'           => $r['guest_name'],
            'No. Identitas'  => $r['identity_number'],
            'Kamar'          => $r['room_number'],
            'Tipe Kamar'     => $r['room_type'],
            'Check-in'       => $r['check_in_date'],
            'Check-out'      => $r['check_out_date'],
            'Malam'          => $r['total_nights'],
            'Jumlah Tamu'    => $r['num_guests'],
            'Subtotal'       => $r['subtotal'],
            'Pajak'          => $r['tax'],
            'Total'          => $r['total_price'],
            'Status'         => $r['status'],
            'Petugas'        => $r['staff_name'],
            'Dibuat'         => $r['created_at'],
        ], $rows);

        (new CsvExporter())->export($data, 'laporan-reservasi-' . date('Ymd-His'));
        exit;
    }

    // ======================================================
    // LOG EMAIL SIMULASI
    // ======================================================

    public function emailLogs(): void
    {
        $keyword = (string) $this->queryParam('q', '');
        $type    = (string) $this->queryParam('type', '');
        $page    = max(1, (int) $this->queryParam('page', 1));

        $paginator = new Paginator($this->emailLogModel->countFiltered($keyword, $type), 10, $page);

        $this->view('reservations/email_logs', [
            'pageTitle'  => 'Log Email Simulasi',
            'activeMenu' => 'email_logs',
            'logs'       => $this->emailLogModel->searchPaginate($keyword, $type, $paginator->getPerPage(), $paginator->getOffset()),
            'paginator'  => $paginator,
            'keyword'    => $keyword,
            'type'       => $type,
        ]);
    }

    // ======================================================
    // HELPER
    // ======================================================

    private function readFilters(): array
    {
        return [
            'q'      => (string) $this->queryParam('q', ''),
            'status' => (string) $this->queryParam('status', ''),
            'from'   => (string) $this->queryParam('from', ''),
            'to'     => (string) $this->queryParam('to', ''),
        ];
    }

    private function collectInput(): array
    {
        return [
            'guest_id'       => (int) $this->input('guest_id', 0),
            'room_id'        => (int) $this->input('room_id', 0),
            'check_in_date'  => $this->input('check_in_date'),
            'check_out_date' => $this->input('check_out_date'),
            'num_guests'     => (int) $this->input('num_guests', 1),
            'status'         => $this->input('status', 'confirmed'),
            'notes'          => $this->input('notes'),
        ];
    }

    private function findOrRedirect(int $id): array
    {
        $res = $this->reservationModel->findDetail($id);
        if ($res === null) {
            Session::setFlash('danger', 'Data reservasi tidak ditemukan.');
            $this->redirect('/reservations');
        }
        return $res;
    }

    /**
     * Mencatat email simulasi. Kegagalan email tidak boleh membatalkan transaksi.
     *
     * @return string Kalimat tambahan untuk flash message
     */
    private function sendMail(int $reservationId, string $type): string
    {
        try {
            $res = $this->reservationModel->findDetail($reservationId);
            if ($res === null) {
                return '';
            }

            $logId = $type === 'cancellation'
                ? $this->mailer->sendCancellation($res)
                : $this->mailer->sendConfirmation($res);

            return $logId !== null
                ? ' Email ' . ($type === 'cancellation' ? 'pembatalan' : 'konfirmasi') . ' simulasi tercatat di log.'
                : ' (Tamu tidak memiliki email, email simulasi tidak dibuat.)';
        } catch (\Throwable $e) {
            return '';
        }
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
