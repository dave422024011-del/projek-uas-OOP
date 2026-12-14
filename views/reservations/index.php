<?php require __DIR__ . '/../layouts/header.php'; ?>

<?php
$e = fn($v) => \App\Services\Text::e($v);

$buildQuery = function (array $overrides = []) use ($filters, $sortBy, $sortDir) {
    $params = array_merge([
        'q' => $filters['q'], 'status' => $filters['status'], 'from' => $filters['from'], 'to' => $filters['to'],
        'sort' => $sortBy, 'dir' => $sortDir, 'page' => 1,
    ], $overrides);
    $params = array_filter($params, fn($v) => $v !== '' && $v !== null);
    return '?' . http_build_query($params);
};

$sortLink = function (string $col, string $label) use ($sortBy, $sortDir, $buildQuery, $baseUrl) {
    $nextDir = ($sortBy === $col && $sortDir === 'ASC') ? 'DESC' : 'ASC';
    $icon    = 'bi-arrow-down-up text-muted';
    if ($sortBy === $col) {
        $icon = $sortDir === 'ASC' ? 'bi-sort-up text-primary' : 'bi-sort-down text-primary';
    }
    $url = htmlspecialchars($baseUrl . '/reservations' . $buildQuery(['sort' => $col, 'dir' => $nextDir, 'page' => 1]));
    return "<a href=\"{$url}\" class=\"text-decoration-none text-dark d-inline-flex align-items-center gap-1\">{$label} <i class=\"bi {$icon} small\"></i></a>";
};

$statuses = ['pending' => 'Pending', 'confirmed' => 'Confirmed', 'checked_in' => 'Checked In', 'checked_out' => 'Checked Out', 'cancelled' => 'Cancelled'];
$hasFilter = $filters['q'] !== '' || $filters['status'] !== '' || $filters['from'] !== '' || $filters['to'] !== '';
?>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h6 class="mb-0 fw-semibold"><i class="bi bi-calendar-check me-2 text-primary"></i>Daftar Reservasi</h6>
            <small class="text-muted">Total: <?= $paginator->getTotalItems() ?> reservasi</small>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= htmlspecialchars($baseUrl . '/reservations/export' . $buildQuery(['page' => '', 'sort' => '', 'dir' => ''])) ?>"
               class="btn btn-outline-success btn-sm">
                <i class="bi bi-file-earmark-spreadsheet me-1"></i> Export CSV
            </a>
            <a href="<?= htmlspecialchars($baseUrl) ?>/reservations/create" class="btn btn-primary btn-sm">
                <i class="bi bi-calendar-plus me-1"></i> Reservasi Baru
            </a>
        </div>
    </div>

    <div class="card-body border-bottom bg-light bg-opacity-50">
        <form action="<?= htmlspecialchars($baseUrl) ?>/reservations" method="GET" class="row g-2 align-items-end">
            <div class="col-12 col-md-4">
                <label class="form-label small mb-1">Cari</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                    <input type="text" name="q" class="form-control" placeholder="Kode booking, tamu, no. kamar..." value="<?= $e($filters['q']) ?>">
                </div>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small mb-1">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    <?php foreach ($statuses as $val => $label): ?>
                        <option value="<?= $val ?>" <?= $filters['status'] === $val ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small mb-1">Check-in dari</label>
                <input type="date" name="from" class="form-control form-control-sm" value="<?= $e($filters['from']) ?>">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small mb-1">Check-in sampai</label>
                <input type="date" name="to" class="form-control form-control-sm" value="<?= $e($filters['to']) ?>">
            </div>
            <div class="col-6 col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-secondary"><i class="bi bi-funnel me-1"></i> Terapkan</button>
                <?php if ($hasFilter): ?>
                    <a href="<?= htmlspecialchars($baseUrl) ?>/reservations" class="btn btn-sm btn-outline-secondary">Reset</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th><?= $sortLink('booking', 'Kode') ?></th>
                        <th><?= $sortLink('guest', 'Tamu') ?></th>
                        <th><?= $sortLink('room', 'Kamar') ?></th>
                        <th><?= $sortLink('check_in', 'Check-in') ?></th>
                        <th><?= $sortLink('check_out', 'Check-out') ?></th>
                        <th><?= $sortLink('total', 'Total') ?></th>
                        <th><?= $sortLink('status', 'Status') ?></th>
                        <th class="text-end" style="width: 150px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($reservations)): ?>
                        <tr><td colspan="8" class="text-center text-muted py-4">Tidak ada data reservasi yang sesuai.</td></tr>
                    <?php else: ?>
                        <?php foreach ($reservations as $r): ?>
                            <tr>
                                <td class="fw-semibold"><?= $e($r['booking_code']) ?></td>
                                <td><?= $e($r['guest_name']) ?></td>
                                <td><?= $e($r['room_number']) ?> <small class="text-muted">(<?= $e($r['room_type']) ?>)</small></td>
                                <td class="small"><?= $e(date('d M Y', strtotime($r['check_in_date']))) ?></td>
                                <td class="small"><?= $e(date('d M Y', strtotime($r['check_out_date']))) ?></td>
                                <td><?= \App\Services\Text::rupiah($r['total_price']) ?></td>
                                <td>
                                    <span class="badge badge-<?= $e($r['status']) ?>"><?= $e(strtoupper(str_replace('_', ' ', $r['status']))) ?></span>
                                </td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <a href="<?= htmlspecialchars($baseUrl) ?>/reservations/detail/<?= (int) $r['id'] ?>" class="btn btn-outline-info" title="Detail"><i class="bi bi-eye"></i></a>
                                        <?php if (in_array($r['status'], ['pending', 'confirmed'], true)): ?>
                                            <a href="<?= htmlspecialchars($baseUrl) ?>/reservations/edit/<?= (int) $r['id'] ?>" class="btn btn-outline-warning" title="Edit"><i class="bi bi-pencil"></i></a>
                                        <?php endif; ?>
                                        <a href="<?= htmlspecialchars($baseUrl) ?>/reservations/invoice/<?= (int) $r['id'] ?>" target="_blank" class="btn btn-outline-secondary" title="Invoice PDF"><i class="bi bi-file-earmark-pdf"></i></a>
                                    </div>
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
        <nav aria-label="Pagination Reservasi">
            <ul class="pagination pagination-sm mb-0">
                <li class="page-item <?= !$paginator->hasPreviousPage() ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= htmlspecialchars($baseUrl . '/reservations' . $buildQuery(['page' => $paginator->previousPage()])) ?>">&laquo;</a>
                </li>
                <?php foreach ($paginator->getPageRange() as $p): ?>
                    <li class="page-item <?= $p === $paginator->getCurrentPage() ? 'active' : '' ?>">
                        <a class="page-link" href="<?= htmlspecialchars($baseUrl . '/reservations' . $buildQuery(['page' => $p])) ?>"><?= $p ?></a>
                    </li>
                <?php endforeach; ?>
                <li class="page-item <?= !$paginator->hasNextPage() ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= htmlspecialchars($baseUrl . '/reservations' . $buildQuery(['page' => $paginator->nextPage()])) ?>">&raquo;</a>
                </li>
            </ul>
        </nav>
    </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
