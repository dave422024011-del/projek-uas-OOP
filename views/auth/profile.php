<?php require __DIR__ . '/../layouts/header.php'; ?>

<div class="row g-4">
    <!-- Informasi Akun -->
    <div class="col-12 col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-semibold">
                    <i class="bi bi-person-badge me-2 text-primary"></i>Informasi Akun
                </h6>
            </div>
            <div class="card-body">
                <div class="alert alert-light border small mb-4">
                    <i class="bi bi-info-circle me-1 text-primary"></i>
                    Ringkasan OOP: <strong><?= htmlspecialchars($summary ?? '') ?></strong>
                </div>

                <form action="<?= htmlspecialchars($baseUrl) ?>/auth/profile/update" method="POST" class="needs-validation" novalidate>
                    <div class="mb-3">
                        <label class="form-label fw-medium">Username</label>
                        <input type="text" class="form-control bg-light" value="<?= htmlspecialchars($user['username'] ?? '') ?>" readonly>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-medium">Role</label>
                        <input type="text" class="form-control bg-light text-uppercase" value="<?= htmlspecialchars($user['role'] ?? '') ?>" readonly>
                    </div>

                    <div class="mb-4">
                        <label for="full_name" class="form-label fw-medium">Nama Lengkap</label>
                        <input type="text" class="form-control" id="full_name" name="full_name"
                               value="<?= htmlspecialchars($user['full_name'] ?? '') ?>" required minlength="3" maxlength="100">
                        <div class="invalid-feedback">Nama lengkap minimal 3 karakter.</div>
                    </div>

                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i> Simpan Profil
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Ganti Password -->
    <div class="col-12 col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-semibold">
                    <i class="bi bi-shield-lock me-2 text-warning"></i>Ganti Password
                </h6>
            </div>
            <div class="card-body">
                <form action="<?= htmlspecialchars($baseUrl) ?>/auth/change-password" method="POST" class="needs-validation" novalidate>
                    <div class="mb-3">
                        <label for="current_password" class="form-label fw-medium">Password Lama</label>
                        <input type="password" class="form-control" id="current_password" name="current_password" required>
                        <div class="invalid-feedback">Password lama wajib diisi.</div>
                    </div>

                    <div class="mb-3">
                        <label for="new_password" class="form-label fw-medium">Password Baru</label>
                        <input type="password" class="form-control" id="new_password" name="new_password" required minlength="6">
                        <div class="invalid-feedback">Password baru minimal 6 karakter.</div>
                    </div>

                    <div class="mb-4">
                        <label for="confirm_password" class="form-label fw-medium">Konfirmasi Password Baru</label>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required minlength="6">
                        <div class="invalid-feedback">Konfirmasi password baru minimal 6 karakter.</div>
                    </div>

                    <button type="submit" class="btn btn-warning text-dark fw-semibold">
                        <i class="bi bi-key me-1"></i> Ubah Password
                    </button>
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
