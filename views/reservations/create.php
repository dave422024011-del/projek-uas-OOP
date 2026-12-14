<?php require __DIR__ . '/../layouts/header.php'; ?>

<div class="row justify-content-center">
    <div class="col-12 col-lg-9">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-semibold"><i class="bi bi-calendar-plus me-2 text-primary"></i>Buat Reservasi Baru</h6>
                <a href="<?= htmlspecialchars($baseUrl) ?>/reservations" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i> Kembali
                </a>
            </div>
            <div class="card-body p-4">
                <?php
                $action      = $baseUrl . '/reservations/store';
                $submitLabel = 'Simpan Reservasi';
                $isEdit      = false;
                require __DIR__ . '/_form.php';
                ?>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
