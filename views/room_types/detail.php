<?php require __DIR__ . '/../layouts/header.php'; ?>
<?php $e = fn($v) => \App\Services\Text::e($v); ?>

<div class="row justify-content-center">
    <div class="col-12 col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-semibold"><i class="bi bi-tag me-2 text-info"></i>Detail Tipe Kamar</h6>
                <div class="d-flex gap-2">
                    <?php if (($authUser['role'] ?? '') === 'admin'): ?>
                        <a href="<?= htmlspecialchars($baseUrl) ?>/room-types/edit/<?= (int) $roomType['id'] ?>" class="btn btn-sm btn-warning">
                            <i class="bi bi-pencil me-1"></i> Edit
                        </a>
                    <?php endif; ?>
                    <a href="<?= htmlspecialchars($baseUrl) ?>/room-types" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-arrow-left me-1"></i> Kembali
                    </a>
                </div>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="text-muted small">Nama Tipe</div>
                        <div class="fw-semibold fs-5"><?= $e($roomType['name']) ?></div>
                    </div>
                    <div class="col-md-3">
                        <div class="text-muted small">Harga Dasar / Malam</div>
                        <div class="fw-semibold">Rp <?= number_format((float) $roomType['base_price'], 0, ',', '.') ?></div>
                    </div>
                    <div class="col-md-3">
                        <div class="text-muted small">Kapasitas</div>
                        <div class="fw-semibold"><?= (int) $roomType['capacity'] ?> orang</div>
                    </div>
                    <div class="col-md-6">
                        <div class="text-muted small">Jumlah Kamar dengan Tipe Ini</div>
                        <div><span class="badge bg-info-subtle text-info fs-6"><?= (int) $roomCount ?> kamar</span></div>
                    </div>
                    <div class="col-md-6">
                        <div class="text-muted small">Dibuat / Diperbarui</div>
                        <div class="small"><?= $e(date('d M Y H:i', strtotime((string) $roomType['created_at']))) ?> / <?= $e(date('d M Y H:i', strtotime((string) $roomType['updated_at']))) ?></div>
                    </div>
                    <div class="col-12">
                        <div class="text-muted small">Deskripsi / Fasilitas</div>
                        <div><?= !empty($roomType['description']) ? nl2br($e($roomType['description'])) : '<span class="text-muted">-</span>' ?></div>
                    </div>
                    <div class="col-12">
                        <div class="text-muted small">Ringkasan</div>
                        <div class="bg-light border rounded p-3 small"><?= $e($summary) ?></div>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-white d-flex justify-content-between align-items-center">
                <small class="text-muted">Tipe kamar yang masih dipakai oleh data kamar tidak dapat dihapus.</small>
                <?php if (($authUser['role'] ?? '') === 'admin'): ?>
                    <form action="<?= htmlspecialchars($baseUrl) ?>/room-types/delete/<?= (int) $roomType['id'] ?>" method="POST"
                          data-confirm="Yakin ingin menghapus tipe kamar '<?= $e($roomType['name']) ?>'?">
                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash me-1"></i> Hapus</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
