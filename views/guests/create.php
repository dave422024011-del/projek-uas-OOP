<?php require __DIR__ . '/../layouts/header.php'; ?>

<div class="row justify-content-center">
    <div class="col-12 col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-semibold"><i class="bi bi-person-plus me-2 text-primary"></i>Tambah Tamu Baru</h6>
                <a href="<?= htmlspecialchars($baseUrl) ?>/guests" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i> Kembali
                </a>
            </div>
            <div class="card-body p-4">
                <?php
                $action      = $baseUrl . '/guests/store';
                $guest       = $old ?? [];
                $submitLabel = 'Simpan Tamu';
                require __DIR__ . '/_form.php';
                ?>
            </div>
        </div>
    </div>
</div>

<?php
$extraScripts = <<<'HTML'
<script>
document.querySelectorAll('.needs-validation').forEach(function (form) {
    form.addEventListener('submit', function (event) {
        if (!form.checkValidity()) { event.preventDefault(); event.stopPropagation(); }
        form.classList.add('was-validated');
    });
});
</script>
HTML;
?>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
