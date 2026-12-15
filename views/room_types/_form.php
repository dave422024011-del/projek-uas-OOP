<?php
/**
 * Partial form tipe kamar (dipakai create & edit).
 * Variabel: $action (URL), $roomType (array nilai awal), $submitLabel
 */
$e = fn($v) => \App\Services\Text::e($v);
$val = fn(string $k, $default = '') => $e($roomType[$k] ?? $default);
?>
<form action="<?= htmlspecialchars($action) ?>" method="POST" class="needs-validation" novalidate>
    <div class="row g-3 mb-3">
        <div class="col-12 col-md-6">
            <label for="name" class="form-label fw-medium">Nama Tipe Kamar</label>
            <input type="text" class="form-control" id="name" name="name"
                   value="<?= $val('name') ?>" required maxlength="100" placeholder="Contoh: Deluxe">
            <div class="invalid-feedback">Nama tipe kamar wajib diisi.</div>
        </div>
        <div class="col-12 col-md-3">
            <label for="base_price" class="form-label fw-medium">Harga Dasar / Malam (Rp)</label>
            <input type="number" class="form-control" id="base_price" name="base_price"
                   value="<?= $val('base_price') ?>" required min="0" step="1000" placeholder="350000">
            <div class="invalid-feedback">Harga dasar wajib diisi (angka, minimal 0).</div>
        </div>
        <div class="col-12 col-md-3">
            <label for="capacity" class="form-label fw-medium">Kapasitas (orang)</label>
            <input type="number" class="form-control" id="capacity" name="capacity"
                   value="<?= $val('capacity', 2) ?>" required min="1" max="20" step="1" placeholder="2">
            <div class="invalid-feedback">Kapasitas wajib diisi (1-20).</div>
        </div>
    </div>

    <div class="mb-4">
        <label for="description" class="form-label fw-medium">Deskripsi / Fasilitas <span class="text-muted fw-normal">(opsional)</span></label>
        <textarea class="form-control" id="description" name="description" rows="4" maxlength="1000"
                  placeholder="Contoh: AC, TV, Wi-Fi, kamar mandi dalam..."><?= $val('description') ?></textarea>
        <div class="form-text">Jelaskan fasilitas utama tipe kamar ini.</div>
    </div>

    <div class="d-flex justify-content-end gap-2">
        <a href="<?= htmlspecialchars($baseUrl) ?>/room-types" class="btn btn-light">Batal</a>
        <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> <?= htmlspecialchars($submitLabel) ?></button>
    </div>
</form>
