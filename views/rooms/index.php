<?php require __DIR__ . '/../layouts/header.php'; ?>

<?php
$e       = fn($v) => \App\Services\Text::e($v);
$rp      = fn($v) => \App\Services\Text::rupiah($v);
$isAdmin = ($authUser['role'] ?? '') === 'admin';

$buildQuery = function (array $overrides = []) use ($keyword, $typeFilter, $status, $sortBy, $sortDir) {
    $params = array_merge([
        'q'      => $keyword,
        'type'   => $typeFilter,
        'status' => $status,
        'sort'   => $sortBy,
        'dir'    => $sortDir,
        'page'   => 1,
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
    $url = htmlspecialchars($baseUrl . '/rooms' . $buildQuery(['sort' => $col, 'dir' => $nextDir, 'page' => 1]));
    return "<a href=\"{$url}\" class=\"text-decoration-none text-dark d-inline-flex align-items-center gap-1\">{$label} <i class=\"bi {$icon} small\"></i></a>";
};

$hasFilter = $keyword !== '' || $typeFilter !== '' || $status !== '';
?>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h6 class="mb-0 fw-semibold"><i class="bi bi-door-open me-2 text-primary"></i>Daftar Kamar Hotel</h6>
            <small class="text-muted">Total: <?= $paginator->getTotalItems() ?> kamar</small>
        </div>
        <?php if ($isAdmin): ?>
        <a href="<?= htmlspecialchars($baseUrl) ?>/rooms/create" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i> Tambah Kamar
        </a>
        <?php endif; ?>
    </div>

    <div class="card-body border-bottom bg-light bg-opacity-50">
        <form action="<?= htmlspecialchars($baseUrl) ?>/rooms" method="GET" class="row g-2 align-items-center">
            <div class="col-12 col-md-4">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                    <input type="text" name="q" class="form-control"
                           placeholder="Cari nomor kamar atau tipe..."
                           value="<?= $e($keyword) ?>">
                </div>
            </div>
            <div class="col-6 col-md-3">
                <select name="type" class="form-select form-select-sm">
                    <option value="">Semua Tipe Kamar</option>
                    <?php foreach ($roomTypes as $rt): ?>
                        <option value="<?= (int) $rt['id'] ?>" <?= (string) $typeFilter === (string) $rt['id'] ? 'selected' : '' ?>>
                            <?= $e($rt['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <select name="status" class="form-select form-select-sm">
                    <option value="">Semua Status</option>
                    <option value="available" <?= $status === 'available' ? 'selected' : '' ?>>Available</option>
                    <option value="occupied" <?= $status === 'occupied' ? 'selected' : '' ?>>Occupied</option>
                    <option value="maintenance" <?= $status === 'maintenance' ? 'selected' : '' ?>>Maintenance</option>
                </select>
            </div>
            <div class="col-12 col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-secondary">
                    <i class="bi bi-funnel me-1"></i> Terapkan
                </button>
                <?php if ($hasFilter): ?>
                    <a href="<?= htmlspecialchars($baseUrl) ?>/rooms" class="btn btn-sm btn-outline-secondary">Reset</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 72px;">Foto</th>
                        <th><?= $sortLink('room_number', 'No. Kamar') ?></th>
                        <th><?= $sortLink('type_name', 'Tipe Kamar') ?></th>
                        <th><?= $sortLink('floor', 'Lantai') ?></th>
                        <th><?= $sortLink('base_price', 'Harga / Malam') ?></th>
                        <th><?= $sortLink('status', 'Status') ?></th>
                        <th class="text-end" style="width: 170px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rooms)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                Tidak ada data kamar yang sesuai.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($rooms as $rm): ?>
                            <tr>
                                <td>
                                    <?php if (!empty($rm['image'])): ?>
                                        <img src="<?= htmlspecialchars($baseUrl . '/' . ltrim((string) $rm['image'], '/')) ?>"
                                             alt="Kamar <?= $e($rm['room_number']) ?>"
                                             class="rounded border"
                                             style="width: 52px; height: 38px; object-fit: cover;">
                                    <?php else: ?>
                                        <div class="rounded bg-light border d-flex align-items-center justify-content-center text-muted"
                                             style="width: 52px; height: 38px;">
                                            <i class="bi bi-image"></i>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="fw-semibold">Kamar <?= $e($rm['room_number']) ?></td>
                                <td>
                                    <a href="<?= htmlspecialchars($baseUrl) ?>/room-types/detail/<?= (int) $rm['room_type_id'] ?>"
                                       class="text-decoration-none">
                                        <?= $e($rm['type_name']) ?>
                                    </a>
                                    <div class="small text-muted">Maks. <?= (int) $rm['capacity'] ?> orang</div>
                                </td>
                                <td>Lantai <?= (int) $rm['floor'] ?></td>
                                <td><?= $rp($rm['base_price']) ?></td>
                                <td>
                                    <span class="badge badge-<?= $e($rm['status']) ?>">
                                        <?= $e(strtoupper($rm['status'])) ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <a href="<?= htmlspecialchars($baseUrl) ?>/rooms/detail/<?= (int) $rm['id'] ?>"
                                           class="btn btn-outline-info" title="Detail">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <?php if ($isAdmin): ?>
                                            <a href="<?= htmlspecialchars($baseUrl) ?>/rooms/edit/<?= (int) $rm['id'] ?>"
                                               class="btn btn-outline-warning" title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <form action="<?= htmlspecialchars($baseUrl) ?>/rooms/delete/<?= (int) $rm['id'] ?>"
                                                  method="POST" class="d-inline"
                                                  data-confirm="Yakin ingin menghapus Kamar <?= $e($rm['room_number']) ?>?">
                                                <button type="submit" class="btn btn-outline-danger btn-sm" title="Hapus"
                                                        style="border-top-left-radius: 0; border-bottom-left-radius: 0;">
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
        <small class="text-muted"><?= htmlspecialchars($paginator->infoText()) ?></small>
        <?= $paginator->render($baseUrl . '/rooms', 'Pagination Kamar') ?>
    </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
