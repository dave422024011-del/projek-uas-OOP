<?php require __DIR__ . '/../layouts/header.php'; ?>

<?php
$buildQuery = function (array $overrides = []) use ($keyword, $roleFilter, $sortBy, $sortDir) {
    $params = array_merge([
        'q'    => $keyword,
        'role' => $roleFilter,
        'sort' => $sortBy,
        'dir'  => $sortDir,
        'page' => 1,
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
    $url = htmlspecialchars($baseUrl . '/users' . $buildQuery(['sort' => $col, 'dir' => $nextDir, 'page' => 1]));
    return "<a href=\"{$url}\" class=\"text-decoration-none text-dark d-inline-flex align-items-center gap-1\">{$label} <i class=\"bi {$icon} small\"></i></a>";
};
?>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h6 class="mb-0 fw-semibold"><i class="bi bi-person-badge me-2 text-primary"></i>Daftar Staff &amp; Pengguna</h6>
            <small class="text-muted">Total: <?= $paginator->getTotalItems() ?> akun terdaftar</small>
        </div>
        <a href="<?= htmlspecialchars($baseUrl) ?>/users/create" class="btn btn-primary btn-sm">
            <i class="bi bi-person-plus me-1"></i> Tambah Staff
        </a>
    </div>

    <div class="card-body border-bottom bg-light bg-opacity-50">
        <form action="<?= htmlspecialchars($baseUrl) ?>/users" method="GET" class="row g-2 align-items-center">
            <div class="col-12 col-md-5">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                    <input type="text" name="q" class="form-control"
                           placeholder="Cari username atau nama lengkap..."
                           value="<?= htmlspecialchars($keyword) ?>">
                </div>
            </div>
            <div class="col-6 col-md-3">
                <select name="role" class="form-select form-select-sm">
                    <option value="">Semua Role</option>
                    <option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>Admin</option>
                    <option value="resepsionis" <?= $roleFilter === 'resepsionis' ? 'selected' : '' ?>>Resepsionis</option>
                </select>
            </div>
            <div class="col-6 col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-secondary">
                    <i class="bi bi-funnel me-1"></i> Terapkan
                </button>
                <?php if ($keyword !== '' || $roleFilter !== ''): ?>
                    <a href="<?= htmlspecialchars($baseUrl) ?>/users" class="btn btn-sm btn-outline-secondary">Reset</a>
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
                        <th><?= $sortLink('username', 'Username') ?></th>
                        <th><?= $sortLink('full_name', 'Nama Lengkap') ?></th>
                        <th><?= $sortLink('role', 'Role') ?></th>
                        <th><?= $sortLink('created_at', 'Terdaftar') ?></th>
                        <th class="text-end" style="width: 170px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                Tidak ada data staff yang sesuai.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($users as $u): ?>
                            <?php $isSelf = ((int) $u['id'] === (int) ($authUser['id'] ?? 0)); ?>
                            <tr>
                                <td class="text-muted"><?= (int) $u['id'] ?></td>
                                <td class="fw-semibold">
                                    <?= htmlspecialchars($u['username']) ?>
                                    <?php if ($isSelf): ?>
                                        <span class="badge bg-success-subtle text-success ms-1">Anda</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($u['full_name']) ?></td>
                                <td>
                                    <?php if ($u['role'] === 'admin'): ?>
                                        <span class="badge bg-primary">ADMIN</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">RESEPSIONIS</span>
                                    <?php endif; ?>
                                </td>
                                <td class="small text-muted"><?= htmlspecialchars(date('d M Y', strtotime($u['created_at']))) ?></td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <a href="<?= htmlspecialchars($baseUrl) ?>/users/detail/<?= (int) $u['id'] ?>"
                                           class="btn btn-outline-info" title="Detail">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <a href="<?= htmlspecialchars($baseUrl) ?>/users/edit/<?= (int) $u['id'] ?>"
                                           class="btn btn-outline-warning" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <?php if (!$isSelf): ?>
                                            <form action="<?= htmlspecialchars($baseUrl) ?>/users/delete/<?= (int) $u['id'] ?>"
                                                  method="POST" class="d-inline"
                                                  data-confirm="Yakin ingin menghapus akun staff '<?= htmlspecialchars($u['username']) ?>'?">
                                                <button type="submit" class="btn btn-outline-danger btn-sm" title="Hapus" style="border-top-left-radius: 0; border-bottom-left-radius: 0;">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <button type="button" class="btn btn-outline-secondary btn-sm" disabled title="Tidak dapat menghapus akun sendiri">
                                                <i class="bi bi-trash"></i>
                                            </button>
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
        <small class="text-muted">
            Halaman <?= $paginator->getCurrentPage() ?> dari <?= $paginator->getTotalPages() ?>
        </small>
        <nav aria-label="Pagination Staff">
            <ul class="pagination pagination-sm mb-0">
                <li class="page-item <?= !$paginator->hasPreviousPage() ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= htmlspecialchars($baseUrl . '/users' . $buildQuery(['page' => $paginator->previousPage()])) ?>">&laquo;</a>
                </li>
                <?php foreach ($paginator->getPageRange() as $p): ?>
                    <li class="page-item <?= $p === $paginator->getCurrentPage() ? 'active' : '' ?>">
                        <a class="page-link" href="<?= htmlspecialchars($baseUrl . '/users' . $buildQuery(['page' => $p])) ?>"><?= $p ?></a>
                    </li>
                <?php endforeach; ?>
                <li class="page-item <?= !$paginator->hasNextPage() ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= htmlspecialchars($baseUrl . '/users' . $buildQuery(['page' => $paginator->nextPage()])) ?>">&raquo;</a>
                </li>
            </ul>
        </nav>
    </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
