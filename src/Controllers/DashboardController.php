<?php
namespace App\Controllers;

use App\Core\BaseController;
use App\Core\Database;

/**
 * Class DashboardController
 *
 * Menampilkan ringkasan statistik sistem hotel.
 * Menerapkan: Inheritance (extends BaseController), try-catch.
 */
class DashboardController extends BaseController
{
    /** @var Database Instance database */
    private Database $db;

    /**
     * Constructor.
     */
    public function __construct()
    {
        parent::__construct();
        $this->requireLogin();
        $this->db = Database::getInstance($this->config['db']);
    }

    /**
     * Halaman utama dashboard.
     */
    public function index(): void
    {
        $stats = [
            'total_rooms'         => 0,
            'available_rooms'     => 0,
            'occupied_rooms'      => 0,
            'total_guests'        => 0,
            'active_reservations' => 0,
            'today_checkins'      => 0,
            'monthly_revenue'     => 0,
        ];
        $recentReservations = [];

        try {
            $stats['total_rooms'] = (int) $this->db->query(
                "SELECT COUNT(*) AS total FROM rooms"
            )->fetch()['total'];

            $stats['available_rooms'] = (int) $this->db->query(
                "SELECT COUNT(*) AS total FROM rooms WHERE status = 'available'"
            )->fetch()['total'];

            $stats['occupied_rooms'] = (int) $this->db->query(
                "SELECT COUNT(*) AS total FROM rooms WHERE status = 'occupied'"
            )->fetch()['total'];

            $stats['total_guests'] = (int) $this->db->query(
                "SELECT COUNT(*) AS total FROM guests"
            )->fetch()['total'];

            $stats['active_reservations'] = (int) $this->db->query(
                "SELECT COUNT(*) AS total FROM reservations WHERE status IN ('pending', 'confirmed', 'checked_in')"
            )->fetch()['total'];

            $stats['today_checkins'] = (int) $this->db->query(
                "SELECT COUNT(*) AS total FROM reservations WHERE check_in_date = CURDATE() AND status IN ('confirmed', 'checked_in')"
            )->fetch()['total'];

            $stats['monthly_revenue'] = (float) ($this->db->query(
                "SELECT COALESCE(SUM(total_price), 0) AS total
                 FROM reservations
                 WHERE status IN ('confirmed', 'checked_in', 'checked_out')
                   AND MONTH(created_at) = MONTH(CURDATE())
                   AND YEAR(created_at) = YEAR(CURDATE())"
            )->fetch()['total'] ?? 0);

            $recentReservations = $this->db->query(
                "SELECT r.id, r.booking_code, r.check_in_date, r.check_out_date, r.total_price, r.status,
                        g.full_name AS guest_name, rm.room_number
                 FROM reservations r
                 JOIN guests g ON g.id = r.guest_id
                 JOIN rooms rm ON rm.id = r.room_id
                 ORDER BY r.created_at DESC
                 LIMIT 5"
            )->fetchAll();
        } catch (\PDOException $e) {
            // Biarkan statistik fallback ke 0 jika ada kendala query
        }

        $this->view('dashboard/index', [
            'pageTitle'          => 'Dashboard',
            'activeMenu'         => 'dashboard',
            'stats'              => $stats,
            'recentReservations' => $recentReservations,
        ]);
    }
}
