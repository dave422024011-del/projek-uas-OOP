<?php require __DIR__ . '/../layouts/header.php'; ?>

<?php
$e       = fn($v) => \App\Services\Text::e($v);
$rp      = fn($v) => \App\Services\Text::rupiah($v);
$isAdmin = ($authUser['role'] ?? '') === 'admin';
?>

<div class="row g-4">
    <div class="col-12 col-lg-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-semibold">
                    <i class="bi bi-door-open me-2 text-primary"></i>Kamar <?= $e($room['room_number']) ?>
                </h6>
                <a href="<?= htmlspecialchars($baseUrl) ?>/rooms" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i> Kembali
                </a>
            </div>
            <div class="card-body">
                <?php if (!empty($room['image'])): ?>
                    <div class="mb-3 text-center">
                        <img src="<?= htmlspecialchars($baseUrl . '/' . ltrim((string) $room['image'], '/')) ?>"
                             alt="Foto Kamar <?= $e($room['room_number']) ?>"
                             class="img-fluid rounded border shadow-sm"
                             style="max-height: 240px; width: 100%; object-fit: cover;">
                    </div>
                <?php else: ?>
                    <div class="mb-3 rounded bg-light border d-flex flex-column align-items-center justify-content-center text-muted py-5">
                        <i class="bi bi-image fs-1 mb-1"></i>
                        <small>Belum ada foto kamar</small>
                    </div>
                <?php endif; ?>

                <div class="alert alert-light border small mb-3">
                    <i class="bi bi-code-square me-1 text-primary"></i>
                    <?= $e($summary ?? '') ?>
                </div>

                <table class="table table-borderless table-sm mb-3">
                    <tr>
                        <th class="text-muted" style="width: 140px;">Nomor Kamar</th>
                        <td class="fw-semibold"><?= $e($room['room_number']) ?></td>
                    </tr>
                    <tr>
                        <th class="text-muted">Tipe Kamar</th>
                        <td>
                            <a href="<?= htmlspecialchars($baseUrl) ?>/room-types/detail/<?= (int) $room['room_type_id'] ?>"
                               class="text-decoration-none fw-semibold">
                                <?= $e($room['type_name']) ?>
                            </a>
                        </td>
                    </tr>
                    <tr>
                        <th class="text-muted">Lantai</th>
                        <td>Lantai <?= (int) $room['floor'] ?></td>
                    </tr>
                    <tr>
                        <th class="text-muted">Harga Dasar</th>
                        <td class="fw-semibold text-success"><?= $rp($room['base_price']) ?> / malam</td>
                    </tr>
                    <tr>
                        <th class="text-muted">Kapasitas</th>
                        <td>Maks. <?= (int) $room['capacity'] ?> orang</td>
                    </tr>
                    <tr>
                        <th class="text-muted">Status</th>
                        <td>
                            <span class="badge badge-<?= $e($room['status']) ?>">
                                <?= $e(strtoupper($room['status'])) ?>
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <th class="text-muted">Total Reservasi</th>
                        <td><strong><?= (int) ($reservationCount ?? 0) ?></strong> transaksi</td>
                    </tr>
                    <?php if (!empty($room['type_description'])): ?>
                    <tr>
                        <th class="text-muted">Fasilitas</th>
                        <td class="small"><?= nl2br($e($room['type_description'])) ?></td>
                    </tr>
                    <?php endif; ?>
                </table>

                <div class="d-flex flex-wrap gap-2 pt-2 border-top">
                    <?php if ($isAdmin): ?>
                        <a href="<?= htmlspecialchars($baseUrl) ?>/rooms/edit/<?= (int) $room['id'] ?>" class="btn btn-warning btn-sm text-dark fw-semibold">
                            <i class="bi bi-pencil me-1"></i> Edit Kamar
                        </a>
                    <?php endif; ?>
                    <?php if ($room['status'] !== 'maintenance'): ?>
                        <a href="<?= htmlspecialchars($baseUrl) ?>/reservations/create" class="btn btn-primary btn-sm">
                            <i class="bi bi-calendar-plus me-1"></i> Pesan Kamar
                        </a>
                    <?php endif; ?>
                    <?php if ($isAdmin): ?>
                        <form action="<?= htmlspecialchars($baseUrl) ?>/rooms/delete/<?= (int) $room['id'] ?>"
                              method="POST" class="d-inline ms-auto"
                              data-confirm="Yakin ingin menghapus Kamar <?= $e($room['room_number']) ?>?">
                            <button type="submit" class="btn btn-outline-danger btn-sm">
                                <i class="bi bi-trash me-1"></i> Hapus
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-semibold">
                    <i class="bi bi-clock-history me-2 text-info"></i>Riwayat Reservasi Kamar Ini
                </h6>
                <span class="badge bg-info-subtle text-info"><?= (int) ($reservationCount ?? 0) ?> total</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Kode</th>
                                <th>Tamu</th>
                                <th>Check-in / Out</th>
                                <th>Total</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($history)): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">
                                        Belum ada riwayat reservasi untuk kamar ini.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($history as $res): ?>
                                    <tr>
                                        <td class="fw-semibold">
                                            <a href="<?= htmlspecialchars($baseUrl) ?>/reservations/detail/<?= (int) $res['id'] ?>"
                                               class="text-decoration-none">
                                                <?= $e($res['booking_code']) ?>
                                            </a>
                                        </td>
                                        <td><?= $e($res['guest_name']) ?></td>
                                        <td class="small">
                                            <?= $e($res['check_in_date']) ?> &rarr; <?= $e($res['check_out_date']) ?>
                                        </td>
                                        <td><?= $rp($res['total_price']) ?></td>
                                        <td>
                                            <span class="badge badge-<?= $e($res['status']) ?>">
                                                <?= $e(strtoupper(str_replace('_', ' ', $res['status']))) ?>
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
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
