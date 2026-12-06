<?php require __DIR__ . '/../layouts/header.php'; ?>

<!-- Statistik Ringkas -->
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small">Total Kamar</div>
                    <h3 class="fw-bold mb-0"><?= (int) ($stats['total_rooms'] ?? 0) ?></h3>
                    <small class="text-success">
                        <?= (int) ($stats['available_rooms'] ?? 0) ?> tersedia &middot;
                        <?= (int) ($stats['occupied_rooms'] ?? 0) ?> terisi
                    </small>
                    <div class="progress mt-2" style="height: 5px; width: 140px;">
                        <div class="progress-bar bg-primary" role="progressbar"
                             style="width: <?= (float) ($stats['occupancy_rate'] ?? 0) ?>%"
                             aria-valuenow="<?= (float) ($stats['occupancy_rate'] ?? 0) ?>"
                             aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                    <small class="text-muted" style="font-size: 0.72rem;">
                        Okupansi: <?= number_format((float) ($stats['occupancy_rate'] ?? 0), 1) ?>%
                    </small>
                </div>
                <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                    <i class="bi bi-door-open"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small">Reservasi Aktif</div>
                    <h3 class="fw-bold mb-0"><?= (int) ($stats['active_reservations'] ?? 0) ?></h3>
                    <small class="text-muted">Check-in hari ini: <?= (int) ($stats['today_checkins'] ?? 0) ?></small>
                </div>
                <div class="stat-icon bg-info bg-opacity-10 text-info">
                    <i class="bi bi-calendar-check"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small">Total Tamu</div>
                    <h3 class="fw-bold mb-0"><?= (int) ($stats['total_guests'] ?? 0) ?></h3>
                    <small class="text-muted">Tamu terdaftar</small>
                </div>
                <div class="stat-icon bg-warning bg-opacity-10 text-warning">
                    <i class="bi bi-people"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small">Pendapatan Bulan Ini</div>
                    <h4 class="fw-bold mb-0">Rp <?= number_format((float) ($stats['monthly_revenue'] ?? 0), 0, ',', '.') ?></h4>
                    <small class="text-muted">Transaksi terkonfirmasi</small>
                </div>
                <div class="stat-icon bg-success bg-opacity-10 text-success">
                    <i class="bi bi-cash-stack"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Grafik Analitik (Chart.js) -->
<div class="row g-3 mb-4">
    <div class="col-12 col-lg-8">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-semibold">
                    <i class="bi bi-bar-chart-line me-2 text-primary"></i>Tren Reservasi &amp; Pendapatan (6 Bulan Terakhir)
                </h6>
                <span class="badge bg-light text-secondary border">Realtime DB</span>
            </div>
            <div class="card-body">
                <div style="height: 270px;">
                    <canvas id="monthlyTrendChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-semibold">
                    <i class="bi bi-pie-chart me-2 text-success"></i>Status Kamar Saat Ini
                </h6>
            </div>
            <div class="card-body d-flex flex-column align-items-center justify-content-center">
                <div style="height: 220px; width: 100%; max-width: 240px;">
                    <canvas id="roomStatusChart"></canvas>
                </div>
                <div class="small text-muted mt-2 text-center">
                    Maintenance: <strong><?= (int) ($stats['maintenance_rooms'] ?? 0) ?></strong> kamar
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Reservasi Terbaru, Check-in Hari Ini & Aksi Cepat -->
<div class="row g-3">
    <div class="col-12 col-lg-8">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-semibold"><i class="bi bi-clock-history me-2 text-primary"></i>Reservasi Terbaru</h6>
                <a href="<?= htmlspecialchars($baseUrl) ?>/reservations" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Kode</th>
                                <th>Tamu</th>
                                <th>Kamar</th>
                                <th>Check-in</th>
                                <th>Total</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recentReservations)): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">
                                        Belum ada data reservasi.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($recentReservations as $row): ?>
                                    <tr>
                                        <td class="fw-semibold"><?= htmlspecialchars($row['booking_code']) ?></td>
                                        <td><?= htmlspecialchars($row['guest_name']) ?></td>
                                        <td>Kamar <?= htmlspecialchars($row['room_number']) ?></td>
                                        <td><?= htmlspecialchars($row['check_in_date']) ?></td>
                                        <td>Rp <?= number_format((float) $row['total_price'], 0, ',', '.') ?></td>
                                        <td>
                                            <span class="badge badge-<?= htmlspecialchars($row['status']) ?>">
                                                <?= htmlspecialchars(strtoupper(str_replace('_', ' ', $row['status']))) ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-semibold"><i class="bi bi-calendar2-event me-2 text-info"></i>Jadwal Check-in Hari Ini</h6>
                <span class="badge bg-info-subtle text-info"><?= count($todayCheckIns ?? []) ?> tamu</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Kode</th>
                                <th>Tamu</th>
                                <th>No. HP</th>
                                <th>Kamar</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($todayCheckIns)): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-3">
                                        Tidak ada jadwal check-in untuk hari ini.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($todayCheckIns as $ci): ?>
                                    <tr>
                                        <td class="fw-semibold"><?= htmlspecialchars($ci['booking_code']) ?></td>
                                        <td><?= htmlspecialchars($ci['guest_name']) ?></td>
                                        <td><?= htmlspecialchars($ci['phone']) ?></td>
                                        <td><?= htmlspecialchars($ci['room_number']) ?> (<?= htmlspecialchars($ci['room_type_name']) ?>)</td>
                                        <td>
                                            <span class="badge badge-<?= htmlspecialchars($ci['status']) ?>">
                                                <?= htmlspecialchars(strtoupper(str_replace('_', ' ', $ci['status']))) ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-semibold"><i class="bi bi-lightning-charge me-2 text-warning"></i>Aksi Cepat</h6>
            </div>
            <div class="card-body d-grid gap-2 align-content-start">
                <a href="<?= htmlspecialchars($baseUrl) ?>/reservations/create" class="btn btn-primary text-start">
                    <i class="bi bi-plus-circle me-2"></i> Buat Reservasi Baru
                </a>
                <a href="<?= htmlspecialchars($baseUrl) ?>/guests/create" class="btn btn-outline-secondary text-start">
                    <i class="bi bi-person-plus me-2"></i> Tambah Data Tamu
                </a>
                <a href="<?= htmlspecialchars($baseUrl) ?>/rooms" class="btn btn-outline-secondary text-start">
                    <i class="bi bi-door-open me-2"></i> Cek Ketersediaan Kamar
                </a>
                <a href="<?= htmlspecialchars($baseUrl) ?>/auth/profile" class="btn btn-outline-secondary text-start">
                    <i class="bi bi-person-gear me-2"></i> Profil &amp; Ganti Password
                </a>
            </div>
        </div>
    </div>
</div>

<?php
$trendJson      = json_encode($monthlyTrendChart ?? ['labels' => [], 'counts' => [], 'revenues' => []]);
$roomStatusJson = json_encode($roomStatusChart ?? ['labels' => [], 'values' => []]);

$extraScripts = <<<HTML
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
(function () {
    const trendData = {$trendJson};
    const roomStatusData = {$roomStatusJson};

    const trendCtx = document.getElementById('monthlyTrendChart');
    if (trendCtx) {
        new Chart(trendCtx, {
            type: 'bar',
            data: {
                labels: trendData.labels,
                datasets: [
                    {
                        label: 'Jumlah Reservasi',
                        data: trendData.counts,
                        backgroundColor: 'rgba(37, 99, 235, 0.75)',
                        borderRadius: 6,
                        yAxisID: 'y'
                    },
                    {
                        label: 'Pendapatan (Rp)',
                        data: trendData.revenues,
                        type: 'line',
                        borderColor: '#16a34a',
                        backgroundColor: 'rgba(22, 163, 74, 0.15)',
                        tension: 0.3,
                        fill: false,
                        yAxisID: 'y1'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                scales: {
                    y: {
                        type: 'linear',
                        position: 'left',
                        beginAtZero: true,
                        ticks: { precision: 0 }
                    },
                    y1: {
                        type: 'linear',
                        position: 'right',
                        beginAtZero: true,
                        grid: { drawOnChartArea: false },
                        ticks: {
                            callback: function (value) {
                                return 'Rp ' + Number(value).toLocaleString('id-ID');
                            }
                        }
                    }
                }
            }
        });
    }

    const statusCtx = document.getElementById('roomStatusChart');
    if (statusCtx) {
        new Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels: roomStatusData.labels,
                datasets: [{
                    data: roomStatusData.values,
                    backgroundColor: ['#22c55e', '#ef4444', '#f59e0b'],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom' }
                }
            }
        });
    }
})();
</script>
HTML;
?>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
