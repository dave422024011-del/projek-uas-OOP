<?php require __DIR__ . '/../layouts/header.php'; ?>

<?php $e = fn($v) => \App\Services\Text::e($v); ?>

<div class="row g-4">
    <div class="col-12 col-lg-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-semibold"><i class="bi bi-person-vcard me-2 text-primary"></i>Informasi Tamu</h6>
                <a href="<?= htmlspecialchars($baseUrl) ?>/guests" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i> Kembali
                </a>
            </div>
            <div class="card-body">
                <div class="alert alert-light border small mb-3">
                    <i class="bi bi-code-square me-1 text-primary"></i> <?= $e($summary ?? '') ?>
                </div>

                <table class="table table-borderless table-sm mb-3">
                    <tr><th class="text-muted" style="width: 140px;">No. Identitas</th><td class="fw-semibold"><?= $e($guest['identity_number']) ?></td></tr>
                    <tr><th class="text-muted">Nama Lengkap</th><td><?= $e($guest['full_name']) ?></td></tr>
                    <tr><th class="text-muted">Telepon</th><td><?= $e($guest['phone']) ?></td></tr>
                    <tr><th class="text-muted">Email</th><td><?= $guest['email'] ? $e($guest['email']) : '<span class="text-muted">-</span>' ?></td></tr>
                    <tr><th class="text-muted">Alamat</th><td><?= $guest['address'] ? nl2br($e($guest['address'])) : '<span class="text-muted">-</span>' ?></td></tr>
                    <tr><th class="text-muted">Total Reservasi</th><td><strong><?= (int) $stats['total_reservations'] ?></strong> kali</td></tr>
                    <tr><th class="text-muted">Malam Menginap</th><td><?= (int) $stats['nights_stayed'] ?> malam (selesai)</td></tr>
                    <tr><th class="text-muted">Total Belanja</th><td><?= \App\Services\Text::rupiah($stats['total_spent']) ?></td></tr>
                    <tr><th class="text-muted">Terdaftar</th><td class="small"><?= $e($guest['created_at']) ?></td></tr>
                </table>

                <div class="d-flex flex-wrap gap-2">
                    <a href="<?= htmlspecialchars($baseUrl) ?>/reservations/create?guest_id=<?= (int) $guest['id'] ?>" class="btn btn-primary btn-sm">
                        <i class="bi bi-calendar-plus me-1"></i> Buat Reservasi
                    </a>
                    <a href="<?= htmlspecialchars($baseUrl) ?>/guests/edit/<?= (int) $guest['id'] ?>" class="btn btn-warning btn-sm text-dark fw-semibold">
                        <i class="bi bi-pencil me-1"></i> Edit
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-semibold"><i class="bi bi-clock-history me-2 text-info"></i>Riwayat Reservasi</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Kode</th><th>Kamar</th><th>Menginap</th><th>Total</th><th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($history)): ?>
                                <tr><td colspan="5" class="text-center text-muted py-4">Tamu ini belum pernah melakukan reservasi.</td></tr>
                            <?php else: ?>
                                <?php foreach ($history as $h): ?>
                                    <tr>
                                        <td class="fw-semibold">
                                            <a class="text-decoration-none" href="<?= htmlspecialchars($baseUrl) ?>/reservations/detail/<?= (int) $h['id'] ?>">
                                                <?= $e($h['booking_code']) ?>
                                            </a>
                                        </td>
                                        <td><?= $e($h['room_number']) ?> <small class="text-muted">(<?= $e($h['room_type']) ?>)</small></td>
                                        <td class="small">
                                            <?= $e(date('d M Y', strtotime($h['check_in_date']))) ?> &ndash;
                                            <?= $e(date('d M Y', strtotime($h['check_out_date']))) ?>
                                            <span class="text-muted">(<?= (int) $h['total_nights'] ?> malam)</span>
                                        </td>
                                        <td><?= \App\Services\Text::rupiah($h['total_price']) ?></td>
                                        <td>
                                            <span class="badge badge-<?= $e($h['status']) ?>">
                                                <?= $e(strtoupper(str_replace('_', ' ', $h['status']))) ?>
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
