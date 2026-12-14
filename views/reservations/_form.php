<?php
/**
 * Partial form reservasi (dipakai create & edit).
 * Variabel: $action, $old (nilai awal), $guests, $rooms, $submitLabel, $isEdit (bool)
 */
$e   = fn($v) => \App\Services\Text::e($v);
$val = fn(string $k, $default = '') => $e($old[$k] ?? $default);
$isEdit = $isEdit ?? false;
?>
<form action="<?= htmlspecialchars($action) ?>" method="POST" class="needs-validation" novalidate
      id="reservationForm" data-quote-url="<?= htmlspecialchars($baseUrl) ?>/api/quote">
    <div class="row g-3 mb-3">
        <div class="col-12 col-md-6">
            <label for="guest_id" class="form-label fw-medium">Tamu</label>
            <select class="form-select" id="guest_id" name="guest_id" required>
                <option value="">-- Pilih tamu --</option>
                <?php foreach ($guests as $g): ?>
                    <option value="<?= (int) $g['id'] ?>" <?= (int) ($old['guest_id'] ?? 0) === (int) $g['id'] ? 'selected' : '' ?>>
                        <?= $e($g['full_name']) ?> (<?= $e($g['identity_number']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            <div class="form-text">
                Tamu belum terdaftar? <a href="<?= htmlspecialchars($baseUrl) ?>/guests/create">Tambah tamu baru</a>
            </div>
            <div class="invalid-feedback">Pilih tamu terlebih dahulu.</div>
        </div>
        <div class="col-12 col-md-6">
            <label for="room_id" class="form-label fw-medium">Kamar</label>
            <select class="form-select" id="room_id" name="room_id" required>
                <option value="">-- Pilih kamar --</option>
                <?php foreach ($rooms as $r): ?>
                    <?php $maint = $r['status'] === 'maintenance'; ?>
                    <option value="<?= (int) $r['id'] ?>" data-capacity="<?= (int) $r['capacity'] ?>"
                            <?= $maint ? 'disabled' : '' ?>
                            <?= (int) ($old['room_id'] ?? 0) === (int) $r['id'] ? 'selected' : '' ?>>
                        <?= $e($r['room_number']) ?> - <?= $e($r['type_name']) ?>
                        (<?= \App\Services\Text::rupiah($r['base_price']) ?>/malam, maks. <?= (int) $r['capacity'] ?> orang)
                        <?= $maint ? '[MAINTENANCE]' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <div class="invalid-feedback">Pilih kamar.</div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-6 col-md-3">
            <label for="check_in_date" class="form-label fw-medium">Check-in</label>
            <input type="date" class="form-control" id="check_in_date" name="check_in_date"
                   value="<?= $val('check_in_date') ?>" <?= $isEdit ? '' : 'min="' . date('Y-m-d') . '"' ?> required>
            <div class="invalid-feedback">Tanggal check-in wajib diisi.</div>
        </div>
        <div class="col-6 col-md-3">
            <label for="check_out_date" class="form-label fw-medium">Check-out</label>
            <input type="date" class="form-control" id="check_out_date" name="check_out_date"
                   value="<?= $val('check_out_date') ?>" required>
            <div class="invalid-feedback">Tanggal check-out wajib diisi (setelah check-in).</div>
        </div>
        <div class="col-6 col-md-3">
            <label for="num_guests" class="form-label fw-medium">Jumlah Tamu</label>
            <input type="number" class="form-control" id="num_guests" name="num_guests"
                   value="<?= $val('num_guests', 1) ?>" min="1" max="20" required>
            <div class="invalid-feedback">Minimal 1 orang.</div>
        </div>
        <div class="col-6 col-md-3">
            <label for="status" class="form-label fw-medium">Status</label>
            <?php $st = $old['status'] ?? 'confirmed'; ?>
            <select class="form-select" id="status" name="status">
                <option value="confirmed" <?= $st === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                <option value="pending" <?= $st === 'pending' ? 'selected' : '' ?>>Pending</option>
            </select>
        </div>
    </div>

    <div class="mb-3">
        <label for="notes" class="form-label fw-medium">Catatan <span class="text-muted fw-normal">(opsional)</span></label>
        <textarea class="form-control" id="notes" name="notes" rows="2" maxlength="500"
                  placeholder="Permintaan khusus tamu (late check-in, extra bed, dll.)"><?= $val('notes') ?></textarea>
    </div>

    <div class="alert alert-light border mb-4" id="quoteBox">
        <div class="fw-semibold mb-1"><i class="bi bi-calculator me-1 text-primary"></i>Estimasi Biaya</div>
        <div id="quoteBody" class="small text-muted">Pilih kamar dan tanggal untuk melihat estimasi harga.</div>
    </div>

    <div class="d-flex justify-content-end gap-2">
        <a href="<?= htmlspecialchars($baseUrl) ?>/reservations" class="btn btn-light">Batal</a>
        <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> <?= htmlspecialchars($submitLabel) ?></button>
    </div>
</form>

<?php
$extraScripts = <<<'HTML'
<script>
(function () {
    var form = document.getElementById('reservationForm');
    var box  = document.getElementById('quoteBody');
    var room = document.getElementById('room_id');
    var cin  = document.getElementById('check_in_date');
    var cout = document.getElementById('check_out_date');
    var pax  = document.getElementById('num_guests');
    var rp   = function (n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); };

    form.addEventListener('submit', function (event) {
        if (!form.checkValidity()) { event.preventDefault(); event.stopPropagation(); }
        form.classList.add('was-validated');
    });

    // check-out minimal sehari setelah check-in
    cin.addEventListener('change', function () {
        if (!cin.value) return;
        var d = new Date(cin.value); d.setDate(d.getDate() + 1);
        cout.min = d.toISOString().slice(0, 10);
        if (cout.value && cout.value <= cin.value) cout.value = '';
    });

    function warnCapacity() {
        var opt = room.options[room.selectedIndex];
        var cap = opt ? parseInt(opt.getAttribute('data-capacity') || '0', 10) : 0;
        pax.setCustomValidity(cap && parseInt(pax.value || '0', 10) > cap ? 'Melebihi kapasitas kamar (maks. ' + cap + ' orang).' : '');
    }

    function refreshQuote() {
        warnCapacity();
        if (!room.value || !cin.value || !cout.value || cout.value <= cin.value) {
            box.className = 'small text-muted';
            box.textContent = 'Pilih kamar dan tanggal untuk melihat estimasi harga.';
            return;
        }
        var url = form.dataset.quoteUrl + '?room_id=' + encodeURIComponent(room.value)
                + '&check_in=' + encodeURIComponent(cin.value) + '&check_out=' + encodeURIComponent(cout.value);
        fetch(url, { credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                box.textContent = '';
                if (res.status !== 'success') {
                    box.className = 'small text-danger';
                    box.textContent = res.message || 'Gagal menghitung estimasi.';
                    return;
                }
                var q = res.data;
                box.className = 'small';
                var lines = [
                    q.weekday_nights + ' malam weekday x ' + rp(q.base_price) + ' = ' + rp(q.weekday_total),
                    q.weekend_nights + ' malam weekend (+25%) = ' + rp(q.weekend_total),
                    'Subtotal: ' + rp(q.subtotal) + '  |  Pajak 11%: ' + rp(q.tax)
                ];
                lines.forEach(function (t) {
                    var div = document.createElement('div'); div.textContent = t; box.appendChild(div);
                });
                var total = document.createElement('div');
                total.className = 'fw-bold fs-6 mt-1';
                total.textContent = 'Total: ' + rp(q.total) + ' (' + q.nights + ' malam)';
                box.appendChild(total);
            })
            .catch(function () {
                box.className = 'small text-muted';
                box.textContent = 'Estimasi tidak tersedia saat ini.';
            });
    }

    [room, cin, cout].forEach(function (el) { el.addEventListener('change', refreshQuote); });
    pax.addEventListener('input', warnCapacity);
    refreshQuote();
})();
</script>
HTML;
?>
