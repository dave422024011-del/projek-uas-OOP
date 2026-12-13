<?php
/**
 * Partial form tamu (dipakai create & edit).
 * Variabel: $action (URL), $guest (array nilai awal), $submitLabel
 */
$e = fn($v) => \App\Services\Text::e($v);
$val = fn(string $k) => $e($guest[$k] ?? '');
?>
<form action="<?= htmlspecialchars($action) ?>" method="POST" class="needs-validation" novalidate>
    <div class="row g-3 mb-3">
        <div class="col-12 col-md-6">
            <label for="identity_number" class="form-label fw-medium">No. Identitas (KTP/Paspor)</label>
            <input type="text" class="form-control" id="identity_number" name="identity_number"
                   value="<?= $val('identity_number') ?>" required pattern="[A-Za-z0-9]{5,20}" maxlength="20"
                   placeholder="Contoh: 3201234567890004">
            <div class="invalid-feedback">Wajib diisi: huruf/angka, 5-20 karakter.</div>
        </div>
        <div class="col-12 col-md-6">
            <label for="full_name" class="form-label fw-medium">Nama Lengkap</label>
            <input type="text" class="form-control" id="full_name" name="full_name"
                   value="<?= $val('full_name') ?>" required maxlength="150" placeholder="Nama sesuai identitas">
            <div class="invalid-feedback">Nama lengkap wajib diisi.</div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-12 col-md-6">
            <label for="phone" class="form-label fw-medium">No. Telepon</label>
            <input type="text" class="form-control" id="phone" name="phone"
                   value="<?= $val('phone') ?>" required pattern="[0-9+\s\-]{8,20}" maxlength="20"
                   placeholder="Contoh: 081234567890">
            <div class="invalid-feedback">No. telepon tidak valid (8-20 digit).</div>
        </div>
        <div class="col-12 col-md-6">
            <label for="email" class="form-label fw-medium">Email <span class="text-muted fw-normal">(opsional)</span></label>
            <input type="email" class="form-control" id="email" name="email"
                   value="<?= $val('email') ?>" maxlength="100" placeholder="nama@email.com">
            <div class="form-text">Diperlukan agar email konfirmasi simulasi dapat dibuat.</div>
            <div class="invalid-feedback">Format email tidak valid.</div>
        </div>
    </div>

    <div class="mb-4">
        <label for="address" class="form-label fw-medium">Alamat <span class="text-muted fw-normal">(opsional)</span></label>
        <textarea class="form-control" id="address" name="address" rows="3" placeholder="Alamat lengkap tamu"><?= $val('address') ?></textarea>
    </div>

    <div class="d-flex justify-content-end gap-2">
        <a href="<?= htmlspecialchars($baseUrl) ?>/guests" class="btn btn-light">Batal</a>
        <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> <?= htmlspecialchars($submitLabel) ?></button>
    </div>
</form>
