<?php
namespace App\Controllers;

use App\Core\BaseController;
use App\Core\Database;
use App\Services\DashboardService;

/**
 * Class DashboardController
 *
 * Menampilkan ringkasan statistik dan grafik Dashboard hotel.
 * Menerapkan: Inheritance (extends BaseController), Composition (DashboardService).
 */
class DashboardController extends BaseController
{
    /** @var DashboardService Service pengolah data dashboard */
    private DashboardService $dashboardService;

    /**
     * Constructor.
     */
    public function __construct()
    {
        parent::__construct();
        $this->requireLogin();

        $db = Database::getInstance($this->config['db']);
        $this->dashboardService = new DashboardService($db);
    }

    /**
     * Halaman utama dashboard.
     */
    public function index(): void
    {
        $stats              = $this->dashboardService->getSummaryStats();
        $roomStatusChart    = $this->dashboardService->getRoomStatusChartData($stats);
        $monthlyTrendChart  = $this->dashboardService->getMonthlyTrend(6);
        $recentReservations = $this->dashboardService->getRecentReservations(5);
        $todayCheckIns      = $this->dashboardService->getTodayCheckIns();

        $this->view('dashboard/index', [
            'pageTitle'          => 'Dashboard',
            'activeMenu'         => 'dashboard',
            'stats'              => $stats,
            'roomStatusChart'    => $roomStatusChart,
            'monthlyTrendChart'  => $monthlyTrendChart,
            'recentReservations' => $recentReservations,
            'todayCheckIns'      => $todayCheckIns,
        ]);
    }

    /**
     * Endpoint JSON untuk real-time notification polling di navbar.
     */
    public function notifications(): void
    {
        $this->json([
            'status' => 'success',
            'data'   => $this->dashboardService->getNotifications(),
        ]);
    }
}
