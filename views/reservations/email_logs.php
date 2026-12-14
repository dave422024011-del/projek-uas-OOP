<?php require __DIR__ . '/../layouts/header.php'; ?>

<?php
$e = fn($v) => \App\Services\Text::e($v);

$buildQuery = function (array $overrides = []) use ($keyword, $type) {
    $params = array_merge(['q' => $keyword, 'type' => $type, 'page' => 1], $overrides);
    $params = array_filter($params, fn($v) => $v !== '' && $v !== null);
    return '?' . http_build_query($params);
};
$typeBadge = ['confirmation' => 'bg-success', 'cancellation' => 'bg-danger', 'reminder' => 'bg-info'];
?>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-semibold"><i class="bi bi-envelope-paper me-2 text-primary"></i>Log Email Simulasi</h6>
        <small class="text-muted">Email tidak benar-benar dikirim; isinya disimpan di sini sebagai bukti simulasi. Total: <?= $paginator->getTotalItems() ?> email.</small>
    </div>

    <div class="card-body border-bottom bg-light bg-opacity-50">
        <form action="<?= htmlspecialchars($baseUrl) ?>/email-logs" method="GET" class="row g-2 align-items-center">
            <div class="col-12 col-md-5">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                    <input type="text" name="q" class="form-control" placeholder="Cari email, subjek, atau kode booking..." value="<?= $e($keyword) ?>">
                </div>
            </div>
            <div class="col-6 col-md-3">
                <select name="type" class="form-select form-select-sm">
                    <option value="">Semua Tipe</option>
                    <option value="confirmation" <?= $type === 'confirmation' ? 'selected' : '' ?>>Konfirmasi</option>
                    <option value="cancellation" <?= $type === 'cancellation' ? 'selected' : '' ?>>Pembatalan</option>
                    <option value="reminder" <?= $type === 'reminder' ? 'selected' : '' ?>>Pengingat</option>
                </select>
            </div>
            <div class="col-6 col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-secondary"><i class="bi bi-funnel me-1"></i> Terapkan</button>
                <?php if ($keyword !== '' || $type !== ''): ?>
                    <a href="<?= htmlspecialchars($baseUrl) ?>/email-logs" class="btn btn-sm btn-outline-secondary">Reset</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Waktu</th><th>Tipe</th><th>Kode Booking</th><th>Penerima</th><th>Subjek</th><th class="text-end">Preview</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">Belum ada log email.</td></tr>
                    <?php else: ?>
                        <?php foreach ($logs as $l): ?>
                            <tr>
                                <td class="small text-muted"><?= $e($l['created_at']) ?></td>
                                <td><span class="badge <?= $typeBadge[$l['type']] ?? 'bg-secondary' ?>"><?= $e(strtoupper($l['type'])) ?></span></td>
                                <td>
                                    <a class="text-decoration-none fw-semibold" href="<?= htmlspecialchars($baseUrl) ?>/reservations/detail/<?= (int) $l['reservation_id'] ?>"><?= $e($l['booking_code']) ?></a>
                                </td>
                                <td class="small"><?= $e($l['recipient_email']) ?></td>
                                <td class="small"><?= $e($l['subject']) ?></td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-sm btn-outline-primary btn-preview"
                                            data-bs-toggle="modal" data-bs-target="#previewModal"
                                            data-subject="<?= $e($l['subject']) ?>"
                                            data-body="<?= htmlspecialchars($l['body'], ENT_QUOTES, 'UTF-8') ?>">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if ($paginator->getTotalPages() > 1): ?>
    <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
        <small class="text-muted">Halaman <?= $paginator->getCurrentPage() ?> dari <?= $paginator->getTotalPages() ?></small>
        <nav aria-label="Pagination Log Email">
            <ul class="pagination pagination-sm mb-0">
                <li class="page-item <?= !$paginator->hasPreviousPage() ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= htmlspecialchars($baseUrl . '/email-logs' . $buildQuery(['page' => $paginator->previousPage()])) ?>">&laquo;</a>
                </li>
                <?php foreach ($paginator->getPageRange() as $p): ?>
                    <li class="page-item <?= $p === $paginator->getCurrentPage() ? 'active' : '' ?>">
                        <a class="page-link" href="<?= htmlspecialchars($baseUrl . '/email-logs' . $buildQuery(['page' => $p])) ?>"><?= $p ?></a>
                    </li>
                <?php endforeach; ?>
                <li class="page-item <?= !$paginator->hasNextPage() ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= htmlspecialchars($baseUrl . '/email-logs' . $buildQuery(['page' => $paginator->nextPage()])) ?>">&raquo;</a>
                </li>
            </ul>
        </nav>
    </div>
    <?php endif; ?>
</div>

<div class="modal fade" id="previewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title" id="previewTitle">Preview Email</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0">
                <iframe id="previewFrame" sandbox="" style="width:100%;height:480px;border:0;"></iframe>
            </div>
        </div>
    </div>
</div>

<?php
$extraScripts = <<<'HTML'
<script>
document.querySelectorAll('.btn-preview').forEach(function (btn) {
    btn.addEventListener('click', function () {
        document.getElementById('previewTitle').textContent = btn.dataset.subject;
        document.getElementById('previewFrame').srcdoc = btn.dataset.body;
    });
});
</script>
HTML;
?>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
