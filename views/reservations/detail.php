<?php require __DIR__ . '/../layouts/header.php'; ?>

<?php
$e  = fn($v) => \App\Services\Text::e($v);
$rp = fn($v) => \App\Services\Text::rupiah($v);
$r  = $reservation;
$isAdmin = ($authUser['role'] ?? '') === 'admin';

$actionForm = function (string $path, string $label, string $icon, string $btnClass, string $confirm = '') use ($baseUrl, $r) {
    $c = $confirm !== '' ? ' data-confirm="' . htmlspecialchars($confirm) . '"' : '';
    return '<form action="' . htmlspecialchars($baseUrl) . '/reservations/' . $path . '/' . (int) $r['id'] . '" method="POST" class="d-inline"' . $c . '>'
         . '<button type="submit" class="btn btn-sm ' . $btnClass . '"><i class="bi ' . $icon . ' me-1"></i>' . $label . '</button></form>';
};
?>

<div class="row g-4">
    <div class="col-12 col-lg-7">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h6 class="mb-0 fw-semibold">
                    <i class="bi bi-receipt me-2 text-primary"></i><?= $e($r['booking_code']) ?>
                    <span class="badge badge-<?= $e($r['status']) ?> ms-2"><?= $e(strtoupper(str_replace('_', ' ', $r['status']))) ?></span>
                </h6>
                <a href="<?= htmlspecialchars($baseUrl) ?>/reservations" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i> Kembali
                </a>
            </div>
            <div class="card-body">
                <div class="alert alert-light border small mb-3">
                    <i class="bi bi-code-square me-1 text-primary"></i> <?= $e($summary ?? '') ?>
                </div>

                <table class="table table-borderless table-sm mb-3">
                    <tr>
                        <th class="text-muted" style="width: 150px;">Tamu</th>
                        <td>
                            <a class="text-decoration-none fw-semibold" href="<?= htmlspecialchars($baseUrl) ?>/guests/detail/<?= (int) $r['guest_id'] ?>"><?= $e($r['guest_name']) ?></a>
                            <div class="small text-muted"><?= $e($r['identity_number']) ?> &middot; <?= $e($r['guest_phone']) ?></div>
                            <div class="small text-muted"><?= $r['guest_email'] ? $e($r['guest_email']) : 'Email tidak diisi' ?></div>
                        </td>
                    </tr>
                    <tr><th class="text-muted">Kamar</th><td><?= $e($r['room_number']) ?> &mdash; <?= $e($r['room_type']) ?> (Lantai <?= (int) $r['floor'] ?>)</td></tr>
                    <tr><th class="text-muted">Check-in</th><td><?= $e(date('d M Y', strtotime($r['check_in_date']))) ?></td></tr>
                    <tr><th class="text-muted">Check-out</th><td><?= $e(date('d M Y', strtotime($r['check_out_date']))) ?></td></tr>
                    <tr><th class="text-muted">Lama / Tamu</th><td><?= (int) $r['total_nights'] ?> malam &middot; <?= (int) $r['num_guests'] ?> orang</td></tr>
                    <tr><th class="text-muted">Catatan</th><td><?= $r['notes'] ? nl2br($e($r['notes'])) : '<span class="text-muted">-</span>' ?></td></tr>
                    <tr><th class="text-muted">Diproses oleh</th><td><?= $e($r['staff_name']) ?></td></tr>
                    <tr><th class="text-muted">Dibuat</th><td class="small"><?= $e($r['created_at']) ?></td></tr>
                </table>

                <div class="d-flex flex-wrap gap-2 pt-2 border-top">
                    <?php if ($r['status'] === 'pending'): ?>
                        <?= $actionForm('confirm', 'Konfirmasi', 'bi-check2-circle', 'btn-primary') ?>
                    <?php endif; ?>
                    <?php if ($r['status'] === 'confirmed'): ?>
                        <?= $actionForm('check-in', 'Check-in', 'bi-box-arrow-in-right', 'btn-success', 'Proses check-in tamu ini?') ?>
                    <?php endif; ?>
                    <?php if ($r['status'] === 'checked_in'): ?>
                        <?= $actionForm('check-out', 'Check-out', 'bi-box-arrow-right', 'btn-success', 'Proses check-out tamu ini?') ?>
                    <?php endif; ?>
                    <?php if (in_array($r['status'], ['pending', 'confirmed'], true)): ?>
                        <a href="<?= htmlspecialchars($baseUrl) ?>/reservations/edit/<?= (int) $r['id'] ?>" class="btn btn-sm btn-warning text-dark fw-semibold">
                            <i class="bi bi-pencil me-1"></i>Edit
                        </a>
                        <?= $actionForm('cancel', 'Batalkan', 'bi-x-circle', 'btn-outline-danger', 'Yakin membatalkan reservasi ' . $r['booking_code'] . '?') ?>
                    <?php endif; ?>
                    <a href="<?= htmlspecialchars($baseUrl) ?>/reservations/invoice/<?= (int) $r['id'] ?>" target="_blank" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-file-earmark-pdf me-1"></i>Invoice PDF
                    </a>
                    <?php if ($isAdmin && in_array($r['status'], ['pending', 'cancelled'], true)): ?>
                        <?= $actionForm('delete', 'Hapus', 'bi-trash', 'btn-outline-danger', 'Hapus permanen reservasi ' . $r['booking_code'] . '?') ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-5">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-semibold"><i class="bi bi-cash-coin me-2 text-success"></i>Rincian Biaya</h6>
            </div>
            <div class="card-body">
                <table class="table table-sm mb-0">
                    <tr>
                        <td>Weekday (Min-Kam)<br><small class="text-muted"><?= (int) $breakdown['weekday_nights'] ?> malam x <?= $rp($breakdown['weekday_rate']) ?></small></td>
                        <td class="text-end align-middle"><?= $rp($breakdown['weekday_total']) ?></td>
                    </tr>
                    <tr>
                        <td>Weekend (Jum-Sab)<br><small class="text-muted"><?= (int) $breakdown['weekend_nights'] ?> malam x <?= $rp($breakdown['weekend_rate']) ?> (+25%)</small></td>
                        <td class="text-end align-middle"><?= $rp($breakdown['weekend_total']) ?></td>
                    </tr>
                    <tr><td>Subtotal</td><td class="text-end"><?= $rp($r['subtotal']) ?></td></tr>
                    <tr><td>Pajak (11%)</td><td class="text-end"><?= $rp($r['tax']) ?></td></tr>
                    <tr class="table-light fw-bold"><td>Total</td><td class="text-end"><?= $rp($r['total_price']) ?></td></tr>
                </table>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-semibold"><i class="bi bi-envelope-paper me-2 text-info"></i>Email Simulasi</h6>
            </div>
            <div class="card-body p-0">
                <?php if (empty($emails)): ?>
                    <div class="text-muted small p-3">Belum ada email untuk reservasi ini.</div>
                <?php else: ?>
                    <ul class="list-group list-group-flush small">
                        <?php foreach ($emails as $m): ?>
                            <li class="list-group-item">
                                <span class="badge bg-secondary-subtle text-secondary"><?= $e(strtoupper($m['type'])) ?></span>
                                <?= $e($m['subject']) ?>
                                <div class="text-muted"><?= $e($m['created_at']) ?> &rarr; <?= $e($m['recipient_email']) ?></div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <div class="p-2 text-end">
                        <a href="<?= htmlspecialchars($baseUrl) ?>/email-logs?q=<?= urlencode(\App\Services\Text::plain($r['booking_code'])) ?>" class="small">Lihat preview &raquo;</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
