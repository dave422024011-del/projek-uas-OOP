<?php require __DIR__ . '/../layouts/header.php'; ?>

<?php $formData = $old ?? []; $isEdit = false; ?>

<div class="row justify-content-center">
    <div class="col-12 col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-semibold"><i class="bi bi-door-open me-2 text-primary"></i>Tambah Kamar Baru</h6>
                <a href="<?= htmlspecialchars($baseUrl) ?>/rooms" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i> Kembali
                </a>
            </div>
            <div class="card-body p-4">
                <form action="<?= htmlspecialchars($baseUrl) ?>/rooms/store" method="POST"
                      enctype="multipart/form-data" class="needs-validation" novalidate>
                    <?php require __DIR__ . '/_form.php'; ?>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="<?= htmlspecialchars($baseUrl) ?>/rooms" class="btn btn-light">Batal</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-1"></i> Simpan Kamar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
$extraScripts = <<<'HTML'
<script>
document.querySelectorAll('.needs-validation').forEach(function (form) {
    form.addEventListener('submit', function (event) {
        if (!form.checkValidity()) {
            event.preventDefault();
            event.stopPropagation();
        }
        form.classList.add('was-validated');
    });
});
</script>
HTML;
?>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
