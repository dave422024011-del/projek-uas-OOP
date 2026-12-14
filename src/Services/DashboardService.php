<?php
namespace App\Services;

use App\Core\Database;

/**
 * Class DashboardService
 *
 * Service OOP untuk mengolah data statistik dan grafik Dashboard.
 * Menerapkan: Encapsulation, Constructor, Exception Handling (try-catch).
 */
class DashboardService
{
    /** @var Database Instance koneksi database */
    private Database $db;

    /**
     * Constructor.
     *
     * @param Database $db Instance koneksi Database
     */
    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    /**
     * Mengambil ringkasan statistik utama untuk kartu dashboard.
     *
     * @return array
     */
    public function getSummaryStats(): array
    {
        $stats = [
            'total_rooms'         => 0,
            'available_rooms'     => 0,
            'occupied_rooms'      => 0,
            'maintenance_rooms'   => 0,
            'occupancy_rate'      => 0.0,
            'total_guests'        => 0,
            'active_reservations' => 0,
            'today_checkins'      => 0,
            'monthly_revenue'     => 0.0,
        ];

        try {
            $roomRow = $this->db->query(
                "SELECT
                    COUNT(*) AS total,
                    SUM(CASE WHEN status = 'available' THEN 1 ELSE 0 END) AS available,
                    SUM(CASE WHEN status = 'occupied' THEN 1 ELSE 0 END) AS occupied,
                    SUM(CASE WHEN status = 'maintenance' THEN 1 ELSE 0 END) AS maintenance
                 FROM rooms"
            )->fetch();

            $stats['total_rooms']       = (int) ($roomRow['total'] ?? 0);
            $stats['available_rooms']   = (int) ($roomRow['available'] ?? 0);
            $stats['occupied_rooms']    = (int) ($roomRow['occupied'] ?? 0);
            $stats['maintenance_rooms'] = (int) ($roomRow['maintenance'] ?? 0);

            if ($stats['total_rooms'] > 0) {
                $stats['occupancy_rate'] = round(
                    ($stats['occupied_rooms'] / $stats['total_rooms']) * 100,
                    1
                );
            }

            $stats['total_guests'] = (int) ($this->db->query(
                "SELECT COUNT(*) AS total FROM guests"
            )->fetch()['total'] ?? 0);

            $stats['active_reservations'] = (int) ($this->db->query(
                "SELECT COUNT(*) AS total FROM reservations
                 WHERE status IN ('pending', 'confirmed', 'checked_in')"
            )->fetch()['total'] ?? 0);

            $stats['today_checkins'] = (int) ($this->db->query(
                "SELECT COUNT(*) AS total FROM reservations
                 WHERE check_in_date = CURDATE()
                   AND status IN ('confirmed', 'checked_in')"
            )->fetch()['total'] ?? 0);

            $stats['monthly_revenue'] = (float) ($this->db->query(
                "SELECT COALESCE(SUM(total_price), 0) AS total
                 FROM reservations
                 WHERE status IN ('confirmed', 'checked_in', 'checked_out')
                   AND MONTH(created_at) = MONTH(CURDATE())
                   AND YEAR(created_at) = YEAR(CURDATE())"
            )->fetch()['total'] ?? 0);
        } catch (\PDOException $e) {
            // Kembalikan nilai default 0 jika query gagal
        }

        return $stats;
    }

    /**
     * Data breakdown status kamar untuk Doughnut Chart.
     *
     * @param array $stats Hasil dari getSummaryStats()
     * @return array
     */
    public function getRoomStatusChartData(array $stats): array
    {
        return [
            'labels' => ['Tersedia', 'Terisi', 'Maintenance'],
            'values' => [
                (int) ($stats['available_rooms'] ?? 0),
                (int) ($stats['occupied_rooms'] ?? 0),
                (int) ($stats['maintenance_rooms'] ?? 0),
            ],
        ];
    }

    /**
     * Data tren jumlah reservasi dan pendapatan selama N bulan terakhir.
     * Bulan tanpa transaksi tetap diisi 0 agar grafik berurutan rapi.
     *
     * @param int $months Jumlah bulan ke belakang (default 6)
     * @return array
     */
    public function getMonthlyTrend(int $months = 6): array
    {
        $months = max(1, min(12, $months));
        $buckets = [];

        for ($i = $months - 1; $i >= 0; $i--) {
            $timestamp = strtotime("-{$i} months");
            $ym = date('Y-m', $timestamp);
            $buckets[$ym] = [
                'label'   => date('M Y', $timestamp),
                'count'   => 0,
                'revenue' => 0.0,
            ];
        }

        try {
            $startDate = date('Y-m-01', strtotime('-' . ($months - 1) . ' months'));
            $rows = $this->db->query(
                "SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym,
                        COUNT(*) AS total_reservations,
                        COALESCE(SUM(CASE WHEN status IN ('confirmed', 'checked_in', 'checked_out') THEN total_price ELSE 0 END), 0) AS total_revenue
                 FROM reservations
                 WHERE created_at >= ?
                 GROUP BY DATE_FORMAT(created_at, '%Y-%m')
                 ORDER BY ym ASC",
                [$startDate]
            )->fetchAll();

            foreach ($rows as $row) {
                $ym = $row['ym'];
                if (isset($buckets[$ym])) {
                    $buckets[$ym]['count']   = (int) $row['total_reservations'];
                    $buckets[$ym]['revenue'] = (float) $row['total_revenue'];
                }
            }
        } catch (\PDOException $e) {
            // Fallback ke bucket bernilai 0
        }

        return [
            'labels'   => array_column($buckets, 'label'),
            'counts'   => array_column($buckets, 'count'),
            'revenues' => array_column($buckets, 'revenue'),
        ];
    }

    /**
     * Mengambil daftar reservasi terbaru.
     *
     * @param int $limit
     * @return array
     */
    public function getRecentReservations(int $limit = 5): array
    {
        $limit = max(1, min(20, $limit));

        try {
            return $this->db->query(
                "SELECT r.id, r.booking_code, r.check_in_date, r.check_out_date, r.total_price, r.status,
                        g.full_name AS guest_name, rm.room_number
                 FROM reservations r
                 JOIN guests g ON g.id = r.guest_id
                 JOIN rooms rm ON rm.id = r.room_id
                 ORDER BY r.created_at DESC
                 LIMIT {$limit}"
            )->fetchAll();
        } catch (\PDOException $e) {
            return [];
        }
    }

    /**
     * Mengambil jadwal tamu yang check-in hari ini.
     *
     * @return array
     */
    public function getTodayCheckIns(): array
    {
        try {
            return $this->db->query(
                "SELECT r.id, r.booking_code, r.status,
                        g.full_name AS guest_name, g.phone,
                        rm.room_number, rt.name AS room_type_name
                 FROM reservations r
                 JOIN guests g ON g.id = r.guest_id
                 JOIN rooms rm ON rm.id = r.room_id
                 JOIN room_types rt ON rt.id = rm.room_type_id
                 WHERE r.check_in_date = CURDATE()
                   AND r.status IN ('confirmed', 'checked_in')
                 ORDER BY r.status ASC, rm.room_number ASC"
            )->fetchAll();
        } catch (\PDOException $e) {
            return [];
        }
    }

    /**
     * Mengambil ringkasan notifikasi real-time untuk navbar bell.
     *
     * @return array{total_count:int, items:array, updated_at:string}
     */
    public function getNotifications(): array
    {
        $items      = [];
        $totalCount = 0;

        try {
            // 1. Reservasi berstatus pending yang perlu dikonfirmasi
            $pendingCount = (int) ($this->db->query(
                "SELECT COUNT(*) AS total FROM reservations WHERE status = 'pending'"
            )->fetch()['total'] ?? 0);

            if ($pendingCount > 0) {
                $totalCount += $pendingCount;
                $items[] = [
                    'type'     => 'warning',
                    'icon'     => 'bi-hourglass-split',
                    'title'    => "{$pendingCount} Reservasi Pending",
                    'subtitle' => 'Menunggu konfirmasi petugas',
                    'url'      => '/reservations?status=pending',
                    'count'    => $pendingCount,
                ];
            }

            // 2. Tamu yang dijadwalkan check-in hari ini (status confirmed)
            $checkinCount = (int) ($this->db->query(
                "SELECT COUNT(*) AS total FROM reservations
                 WHERE check_in_date = CURDATE() AND status = 'confirmed'"
            )->fetch()['total'] ?? 0);

            if ($checkinCount > 0) {
                $totalCount += $checkinCount;
                $items[] = [
                    'type'     => 'info',
                    'icon'     => 'bi-box-arrow-in-right',
                    'title'    => "{$checkinCount} Check-in Hari Ini",
                    'subtitle' => 'Tamu terkonfirmasi siap check-in',
                    'url'      => '/reservations?status=confirmed',
                    'count'    => $checkinCount,
                ];
            }

            // 3. Kamar yang jatuh tempo check-out hari ini atau lewat
            $checkoutCount = (int) ($this->db->query(
                "SELECT COUNT(*) AS total FROM reservations
                 WHERE check_out_date <= CURDATE() AND status = 'checked_in'"
            )->fetch()['total'] ?? 0);

            if ($checkoutCount > 0) {
                $totalCount += $checkoutCount;
                $items[] = [
                    'type'     => 'primary',
                    'icon'     => 'bi-box-arrow-right',
                    'title'    => "{$checkoutCount} Jatuh Tempo Check-out",
                    'subtitle' => 'Perlu proses check-out tamu',
                    'url'      => '/reservations?status=checked_in',
                    'count'    => $checkoutCount,
                ];
            }

            // 4. Kamar sedang maintenance
            $maintRooms = $this->db->query(
                "SELECT room_number FROM rooms WHERE status = 'maintenance' ORDER BY room_number ASC"
            )->fetchAll();

            if (!empty($maintRooms)) {
                $maintCount  = count($maintRooms);
                $roomNumbers = implode(', ', array_column($maintRooms, 'room_number'));
                $totalCount += $maintCount;
                $items[] = [
                    'type'     => 'danger',
                    'icon'     => 'bi-tools',
                    'title'    => "{$maintCount} Kamar Maintenance",
                    'subtitle' => "Kamar: {$roomNumbers}",
                    'url'      => '/rooms',
                    'count'    => $maintCount,
                ];
            }
        } catch (\PDOException $e) {
            // Kembalikan list kosong jika query gagal
        }

        return [
            'total_count' => $totalCount,
            'items'       => $items,
            'updated_at'  => date('H:i:s'),
        ];
    }
}
