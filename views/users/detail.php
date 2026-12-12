<?php require __DIR__ . '/../layouts/header.php'; ?>

<div class="row g-4">
    <div class="col-12 col-lg-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-semibold"><i class="bi bi-person-vcard me-2 text-primary"></i>Informasi Staff</h6>
                <a href="<?= htmlspecialchars($baseUrl) ?>/users" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i> Kembali
                </a>
            </div>
            <div class="card-body">
                <div class="alert alert-light border small mb-3">
                    <i class="bi bi-code-square me-1 text-primary"></i>
                    <?= htmlspecialchars($summary ?? '') ?>
                </div>

                <table class="table table-borderless table-sm mb-3">
                    <tr>
                        <th class="text-muted" style="width: 140px;">ID Akun</th>
                        <td>#<?= (int) $user['id'] ?></td>
                    </tr>
                    <tr>
                        <th class="text-muted">Username</th>
                        <td class="fw-semibold"><?= htmlspecialchars($user['username']) ?></td>
                    </tr>
                    <tr>
                        <th class="text-muted">Nama Lengkap</th>
                        <td><?= htmlspecialchars($user['full_name']) ?></td>
                    </tr>
                    <tr>
                        <th class="text-muted">Role</th>
                        <td>
                            <span class="badge <?= $user['role'] === 'admin' ? 'bg-primary' : 'bg-secondary' ?>">
                                <?= htmlspecialchars(strtoupper($user['role'])) ?>
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <th class="text-muted">Total Transaksi</th>
                        <td><strong><?= (int) ($handledCount ?? 0) ?></strong> reservasi diproses</td>
                    </tr>
                    <tr>
                        <th class="text-muted">Dibuat Pada</th>
                        <td class="small"><?= htmlspecialchars($user['created_at']) ?></td>
                    </tr>
                </table>

                <a href="<?= htmlspecialchars($baseUrl) ?>/users/edit/<?= (int) $user['id'] ?>" class="btn btn-warning btn-sm text-dark fw-semibold">
                    <i class="bi bi-pencil me-1"></i> Edit Akun Ini
                </a>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-semibold"><i class="bi bi-journal-check me-2 text-info"></i>Riwayat Reservasi yang Diproses</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Kode</th>
                                <th>Tamu</th>
                                <th>Kamar</th>
                                <th>Total</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($handledReservations)): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">
                                        Staff ini belum pernah memproses transaksi reservasi.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($handledReservations as $res): ?>
                                    <tr>
                                        <td class="fw-semibold"><?= htmlspecialchars($res['booking_code']) ?></td>
                                        <td><?= htmlspecialchars($res['guest_name']) ?></td>
                                        <td>Kamar <?= htmlspecialchars($res['room_number']) ?></td>
                                        <td>Rp <?= number_format((float) $res['total_price'], 0, ',', '.') ?></td>
                                        <td>
                                            <span class="badge badge-<?= htmlspecialchars($res['status']) ?>">
                                                <?= htmlspecialchars(strtoupper(str_replace('_', ' ', $res['status']))) ?>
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
