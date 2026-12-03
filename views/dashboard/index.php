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

<!-- Reservasi Terbaru & Akses Cepat -->
<div class="row g-3">
    <div class="col-12 col-lg-8">
        <div class="card border-0 shadow-sm">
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
                <hr class="my-2">
                <div class="small text-muted">
                    <i class="bi bi-bar-chart-line me-1"></i>
                    Grafik okupansi &amp; pendapatan bulanan (Chart.js) akan ditambahkan di tahap integrasi Dashboard.
                </div>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
