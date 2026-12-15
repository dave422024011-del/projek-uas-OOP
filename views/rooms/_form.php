<?php
$e   = fn($v) => \App\Services\Text::e($v);
$rp  = fn($v) => \App\Services\Text::rupiah($v);
$val = fn(string $key, mixed $default = '') => $formData[$key] ?? $default;
$currentImage = (string) ($formData['image'] ?? '');
?>

<div class="row g-3 mb-3">
    <div class="col-12 col-md-6">
        <label for="room_number" class="form-label fw-medium">Nomor Kamar</label>
        <input type="text" class="form-control" id="room_number" name="room_number"
               placeholder="Contoh: 105, 204A" value="<?= $e($val('room_number')) ?>"
               required maxlength="10">
        <div class="invalid-feedback">Nomor kamar wajib diisi (maks. 10 karakter).</div>
    </div>

    <div class="col-12 col-md-6">
        <label for="floor" class="form-label fw-medium">Lantai</label>
        <input type="number" class="form-control" id="floor" name="floor"
               value="<?= $e($val('floor', 1)) ?>" min="1" max="99" required>
        <div class="invalid-feedback">Lantai harus antara 1 sampai 99.</div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-12 col-md-7">
        <label for="room_type_id" class="form-label fw-medium">Tipe Kamar</label>
        <select class="form-select" id="room_type_id" name="room_type_id" required>
            <option value="">-- Pilih Tipe Kamar --</option>
            <?php foreach ($roomTypes as $rt): ?>
                <option value="<?= (int) $rt['id'] ?>" <?= (string) $val('room_type_id') === (string) $rt['id'] ? 'selected' : '' ?>>
                    <?= $e($rt['name']) ?> &mdash; <?= $rp($rt['base_price']) ?>/malam (Maks. <?= (int) $rt['capacity'] ?> org)
                </option>
            <?php endforeach; ?>
        </select>
        <div class="invalid-feedback">Silakan pilih tipe kamar.</div>
    </div>

    <div class="col-12 col-md-5">
        <label for="status" class="form-label fw-medium">Status Kamar</label>
        <select class="form-select" id="status" name="status" required>
            <?php $curStatus = (string) $val('status', 'available'); ?>
            <option value="available" <?= $curStatus === 'available' ? 'selected' : '' ?>>Available (Tersedia)</option>
            <option value="occupied" <?= $curStatus === 'occupied' ? 'selected' : '' ?>>Occupied (Terisi)</option>
            <option value="maintenance" <?= $curStatus === 'maintenance' ? 'selected' : '' ?>>Maintenance (Perbaikan)</option>
        </select>
    </div>
</div>

<div class="mb-4">
    <label for="imageUpload" class="form-label fw-medium">Foto Kamar <span class="text-muted fw-normal small">(Opsional &middot; JPG/PNG/WEBP, maks. 2 MB)</span></label>
    <input type="file" class="form-control" id="imageUpload" name="image" accept="image/jpeg,image/png,image/webp">

    <div class="mt-3 d-flex flex-wrap align-items-start gap-3">
        <img id="imagePreview"
             src="<?= $currentImage !== '' ? htmlspecialchars($baseUrl . '/' . ltrim($currentImage, '/')) : '' ?>"
             alt="Preview Foto Kamar"
             class="rounded border shadow-sm"
             style="max-height: 160px; max-width: 240px; object-fit: cover; <?= $currentImage !== '' ? 'display: block;' : 'display: none;' ?>">

        <?php if (!empty($isEdit) && $currentImage !== ''): ?>
            <div class="form-check mt-2">
                <input class="form-check-input" type="checkbox" value="1" id="remove_image" name="remove_image">
                <label class="form-check-label small text-danger" for="remove_image">
                    Hapus foto kamar saat ini
                </label>
            </div>
        <?php endif; ?>
    </div>
</div>
