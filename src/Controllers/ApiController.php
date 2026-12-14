<?php
namespace App\Controllers;

use App\Core\BaseController;
use App\Core\Session;
use App\Exceptions\AppException;
use App\Models\Reservation;
use App\Services\Text;

/**
 * Class ApiController
 *
 * REST API sederhana (respons JSON).
 *   GET /api/rooms                             -> daftar kamar (publik); ?check_in=&check_out= untuk filter ketersediaan
 *   GET /api/reservations/{kode_booking}       -> detail reservasi (wajib login)
 *   GET /api/quote?room_id=&check_in=&check_out= -> estimasi harga (wajib login)
 * Menerapkan: Inheritance, Exception Handling, HTTP status code.
 */
class ApiController extends BaseController
{
    private Reservation $reservationModel;

    public function __construct()
    {
        parent::__construct();
        $this->reservationModel = new Reservation();
    }

    public function rooms(): void
    {
        $in    = (string) $this->queryParam('check_in', '');
        $out   = (string) $this->queryParam('check_out', '');
        $rooms = [];

        try {
            if ($in !== '' || $out !== '') {
                if ($in === '' || $out === '' || $out <= $in) {
                    $this->error('Parameter check_in & check_out wajib diisi (YYYY-MM-DD) dan check_out harus setelah check_in.', 422);
                    return;
                }
                $rooms = $this->reservationModel->getAvailableRooms($in, $out);
            } else {
                $rooms = $this->reservationModel->getAllRooms();
            }
        } catch (\Throwable $e) {
            $this->error('Terjadi kesalahan pada server.', 500);
            return;
        }

        $data = array_map(fn(array $r) => [
            'id'          => (int) $r['id'],
            'room_number' => $r['room_number'],
            'floor'       => (int) $r['floor'],
            'type'        => Text::plain($r['type_name']),
            'base_price'  => (float) $r['base_price'],
            'capacity'    => (int) $r['capacity'],
            'status'      => $r['status'],
            'image_url'   => $r['image'] ? $this->baseUrl . '/' . ltrim($r['image'], '/') : null,
        ], $rooms);

        $this->json(['status' => 'success', 'count' => count($data), 'data' => $data]);
    }

    public function reservationByCode(string $code): void
    {
        $this->requireApiLogin();

        $res = $this->reservationModel->findDetailByCode(strtoupper(trim($code)));
        if ($res === null) {
            $this->error('Reservasi dengan kode tersebut tidak ditemukan.', 404);
            return;
        }

        $this->json([
            'status' => 'success',
            'data'   => [
                'booking_code'   => $res['booking_code'],
                'status'         => $res['status'],
                'guest'          => ['name' => Text::plain($res['guest_name']), 'phone' => $res['guest_phone']],
                'room'           => ['number' => $res['room_number'], 'type' => Text::plain($res['room_type'])],
                'check_in_date'  => $res['check_in_date'],
                'check_out_date' => $res['check_out_date'],
                'total_nights'   => (int) $res['total_nights'],
                'num_guests'     => (int) $res['num_guests'],
                'subtotal'       => (float) $res['subtotal'],
                'tax'            => (float) $res['tax'],
                'total_price'    => (float) $res['total_price'],
            ],
        ]);
    }

    public function quote(): void
    {
        $this->requireApiLogin();
        $quote = [];

        try {
            $quote = $this->reservationModel->quote(
                (int) $this->queryParam('room_id', 0),
                (string) $this->queryParam('check_in', ''),
                (string) $this->queryParam('check_out', '')
            );
        } catch (AppException $e) {
            $this->error($e->getMessage(), 422);
            return;
        } catch (\Throwable $e) {
            $this->error('Terjadi kesalahan pada server.', 500);
            return;
        }

        $this->json(['status' => 'success', 'data' => $quote]);
    }

    private function requireApiLogin(): void
    {
        if (!Session::isLoggedIn()) {
            $this->error('Unauthorized. Silakan login terlebih dahulu.', 401);
        }
    }

    private function error(string $message, int $code): void
    {
        $this->json(['status' => 'error', 'message' => $message], $code);
    }
}