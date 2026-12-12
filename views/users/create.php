<?php require __DIR__ . '/../layouts/header.php'; ?>

<div class="row justify-content-center">
    <div class="col-12 col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-semibold"><i class="bi bi-person-plus me-2 text-primary"></i>Tambah Staff Baru</h6>
                <a href="<?= htmlspecialchars($baseUrl) ?>/users" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i> Kembali
                </a>
            </div>
            <div class="card-body p-4">
                <form action="<?= htmlspecialchars($baseUrl) ?>/users/store" method="POST" class="needs-validation" novalidate>
                    <div class="mb-3">
                        <label for="username" class="form-label fw-medium">Username</label>
                        <input type="text" class="form-control" id="username" name="username"
                               placeholder="Contoh: budi_resepsionis" required minlength="3" maxlength="50">
                        <div class="invalid-feedback">Username minimal 3 karakter (maks. 50).</div>
                    </div>

                    <div class="mb-3">
                        <label for="full_name" class="form-label fw-medium">Nama Lengkap</label>
                        <input type="text" class="form-control" id="full_name" name="full_name"
                               placeholder="Nama lengkap staff" required minlength="3" maxlength="100">
                        <div class="invalid-feedback">Nama lengkap wajib diisi (minimal 3 karakter).</div>
                    </div>

                    <div class="mb-3">
                        <label for="role" class="form-label fw-medium">Role Akses</label>
                        <select class="form-select" id="role" name="role" required>
                            <option value="resepsionis" selected>Resepsionis</option>
                            <option value="admin">Admin</option>
                        </select>
                        <div class="form-text">Admin dapat mengelola seluruh master data &amp; staff. Resepsionis fokus pada tamu dan reservasi.</div>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-12 col-md-6">
                            <label for="password" class="form-label fw-medium">Password</label>
                            <input type="password" class="form-control" id="password" name="password"
                                   placeholder="Minimal 6 karakter" required minlength="6">
                            <div class="invalid-feedback">Password minimal 6 karakter.</div>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="confirm_password" class="form-label fw-medium">Konfirmasi Password</label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password"
                                   placeholder="Ulangi password" required minlength="6">
                            <div class="invalid-feedback">Konfirmasi password wajib diisi.</div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="<?= htmlspecialchars($baseUrl) ?>/users" class="btn btn-light">Batal</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-1"></i> Simpan Staff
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
