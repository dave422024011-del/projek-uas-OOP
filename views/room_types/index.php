<?php require __DIR__ . '/../layouts/header.php'; ?>

<?php
$e = fn($v) => \App\Services\Text::e($v);

$buildQuery = function (array $overrides = []) use ($keyword, $sortBy, $sortDir) {
    $params = array_merge(['q' => $keyword, 'sort' => $sortBy, 'dir' => $sortDir, 'page' => 1], $overrides);
    $params = array_filter($params, fn($v) => $v !== '' && $v !== null);
    return '?' . http_build_query($params);
};

$sortLink = function (string $col, string $label) use ($sortBy, $sortDir, $buildQuery, $baseUrl) {
    $nextDir = ($sortBy === $col && $sortDir === 'ASC') ? 'DESC' : 'ASC';
    $icon    = 'bi-arrow-down-up text-muted';
    if ($sortBy === $col) {
        $icon = $sortDir === 'ASC' ? 'bi-sort-up text-primary' : 'bi-sort-down text-primary';
    }
    $url = htmlspecialchars($baseUrl . '/room-types' . $buildQuery(['sort' => $col, 'dir' => $nextDir, 'page' => 1]));
    return "<a href=\"{$url}\" class=\"text-decoration-none text-dark d-inline-flex align-items-center gap-1\">{$label} <i class=\"bi {$icon} small\"></i></a>";
};
?>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h6 class="mb-0 fw-semibold"><i class="bi bi-tags me-2 text-primary"></i>Daftar Tipe Kamar</h6>
            <small class="text-muted">Total: <?= $paginator->getTotalItems() ?> tipe kamar</small>
        </div>
        <?php if (($authUser['role'] ?? '') === 'admin'): ?>
        <a href="<?= htmlspecialchars($baseUrl) ?>/room-types/create" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i> Tambah Tipe Kamar
        </a>
        <?php endif; ?>
    </div>

    <div class="card-body border-bottom bg-light bg-opacity-50">
        <form action="<?= htmlspecialchars($baseUrl) ?>/room-types" method="GET" class="row g-2 align-items-center">
            <div class="col-12 col-md-6">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                    <input type="text" name="q" class="form-control" placeholder="Cari nama atau deskripsi tipe kamar..." value="<?= $e($keyword) ?>">
                </div>
            </div>
            <div class="col-12 col-md-6 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-secondary"><i class="bi bi-funnel me-1"></i> Cari</button>
                <?php if ($keyword !== ''): ?>
                    <a href="<?= htmlspecialchars($baseUrl) ?>/room-types" class="btn btn-sm btn-outline-secondary">Reset</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 60px;"><?= $sortLink('id', '#') ?></th>
                        <th><?= $sortLink('name', 'Nama Tipe') ?></th>
                        <th><?= $sortLink('base_price', 'Harga Dasar / Malam') ?></th>
                        <th class="text-center"><?= $sortLink('capacity', 'Kapasitas') ?></th>
                        <th class="text-center"><?= $sortLink('room_count', 'Jumlah Kamar') ?></th>
                        <th>Deskripsi</th>
                        <th class="text-end" style="width: 170px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($roomTypes)): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">Belum ada tipe kamar.</td></tr>
                    <?php else: ?>
                        <?php foreach ($roomTypes as $rt): ?>
                            <tr>
                                <td class="text-muted"><?= (int) $rt['id'] ?></td>
                                <td class="fw-semibold"><?= $e($rt['name']) ?></td>
                                <td>Rp <?= number_format((float) $rt['base_price'], 0, ',', '.') ?></td>
                                <td class="text-center"><?= (int) $rt['capacity'] ?> orang</td>
                                <td class="text-center"><span class="badge bg-info-subtle text-info"><?= (int) $rt['room_count'] ?></span></td>
                                <td class="small text-muted">
                                    <?php $desc = (string) ($rt['description'] ?? ''); ?>
                                    <?= $desc !== '' ? $e(mb_strimwidth($desc, 0, 70, '...')) : '<span class="text-muted">-</span>' ?>
                                </td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <a href="<?= htmlspecialchars($baseUrl) ?>/room-types/detail/<?= (int) $rt['id'] ?>" class="btn btn-outline-info" title="Detail">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <?php if (($authUser['role'] ?? '') === 'admin'): ?>
                                            <a href="<?= htmlspecialchars($baseUrl) ?>/room-types/edit/<?= (int) $rt['id'] ?>" class="btn btn-outline-warning" title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <form action="<?= htmlspecialchars($baseUrl) ?>/room-types/delete/<?= (int) $rt['id'] ?>"
                                                  method="POST" class="d-inline"
                                                  data-confirm="Yakin ingin menghapus tipe kamar '<?= $e($rt['name']) ?>'?">
                                                <button type="submit" class="btn btn-outline-danger btn-sm" title="Hapus" style="border-top-left-radius: 0; border-bottom-left-radius: 0;">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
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
        <nav aria-label="Pagination Tipe Kamar">
            <ul class="pagination pagination-sm mb-0">
                <li class="page-item <?= !$paginator->hasPreviousPage() ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= htmlspecialchars($baseUrl . '/room-types' . $buildQuery(['page' => $paginator->previousPage()])) ?>">&laquo;</a>
                </li>
                <?php foreach ($paginator->getPageRange() as $p): ?>
                    <li class="page-item <?= $p === $paginator->getCurrentPage() ? 'active' : '' ?>">
                        <a class="page-link" href="<?= htmlspecialchars($baseUrl . '/room-types' . $buildQuery(['page' => $p])) ?>"><?= $p ?></a>
                    </li>
                <?php endforeach; ?>
                <li class="page-item <?= !$paginator->hasNextPage() ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= htmlspecialchars($baseUrl . '/room-types' . $buildQuery(['page' => $paginator->nextPage()])) ?>">&raquo;</a>
                </li>
            </ul>
        </nav>
    </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
