<?php require __DIR__ . '/../layouts/header.php'; ?>

<div class="row justify-content-center">
    <div class="col-12 col-lg-9">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-semibold">
                    <i class="bi bi-pencil-square me-2 text-warning"></i>Edit Reservasi
                    <?= \App\Services\Text::e($reservation['booking_code']) ?>
                </h6>
                <a href="<?= htmlspecialchars($baseUrl) ?>/reservations/detail/<?= (int) $reservation['id'] ?>" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i> Kembali
                </a>
            </div>
            <div class="card-body p-4">
                <?php
                $action      = $baseUrl . '/reservations/update/' . (int) $reservation['id'];
                $submitLabel = 'Simpan Perubahan';
                $isEdit      = true;
                require __DIR__ . '/_form.php';
                ?>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
