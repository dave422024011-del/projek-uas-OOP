<?php
/**
 * Invoice reservasi (dirender oleh PdfExporter).
 * Memakai layout tabel sederhana + inline CSS agar kompatibel dengan Dompdf.
 * Variabel: $reservation, $breakdown, $appName, $printMode
 */
$e  = fn($v) => \App\Services\Text::e($v);
$rp = fn($v) => \App\Services\Text::rupiah($v);
$r  = $reservation;
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Invoice <?= $e($r['booking_code']) ?></title>
<style>
    body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 12px; color: #1e293b; margin: 24px; }
    h1 { font-size: 22px; margin: 0; }
    table { width: 100%; border-collapse: collapse; }
    .muted { color: #64748b; }
    .box td, .box th { border: 1px solid #cbd5e1; padding: 7px 9px; }
    .box th { background: #f1f5f9; text-align: left; }
    .right { text-align: right; }
    .total td { font-weight: bold; background: #f1f5f9; }
    .status { display: inline-block; padding: 2px 8px; border: 1px solid #1e293b; font-size: 11px; font-weight: bold; }
    .no-print { margin-bottom: 16px; }
    @media print { .no-print { display: none; } }
</style>
</head>
<body>
<?php if (!empty($printMode)): ?>
    <div class="no-print">
        <button onclick="window.print()">Cetak / Simpan sebagai PDF</button>
    </div>
<?php endif; ?>

<table>
    <tr>
        <td>
            <h1><?= $e($appName) ?></h1>
            <div class="muted">Invoice Reservasi Kamar</div>
        </td>
        <td class="right">
            <div><strong><?= $e($r['booking_code']) ?></strong></div>
            <div class="muted">Dicetak: <?= date('d M Y H:i') ?></div>
            <div class="status"><?= $e(strtoupper(str_replace('_', ' ', $r['status']))) ?></div>
        </td>
    </tr>
</table>

<hr>

<table style="margin-bottom: 14px;">
    <tr>
        <td style="width: 50%; vertical-align: top;">
            <strong>Tamu</strong><br>
            <?= $e($r['guest_name']) ?><br>
            <span class="muted">ID: <?= $e($r['identity_number']) ?></span><br>
            <span class="muted"><?= $e($r['guest_phone']) ?></span><br>
            <span class="muted"><?= $e($r['guest_email']) ?></span>
        </td>
        <td style="vertical-align: top;">
            <strong>Menginap</strong><br>
            Kamar <?= $e($r['room_number']) ?> (<?= $e($r['room_type']) ?>)<br>
            Check-in: <?= $e(date('d M Y', strtotime($r['check_in_date']))) ?><br>
            Check-out: <?= $e(date('d M Y', strtotime($r['check_out_date']))) ?><br>
            <?= (int) $r['total_nights'] ?> malam &middot; <?= (int) $r['num_guests'] ?> tamu
        </td>
    </tr>
</table>

<table class="box">
    <tr><th>Deskripsi</th><th class="right">Jumlah</th><th class="right">Tarif / malam</th><th class="right">Subtotal</th></tr>
    <?php if ((int) $breakdown['weekday_nights'] > 0): ?>
    <tr>
        <td>Kamar <?= $e($r['room_type']) ?> &mdash; Weekday (Min-Kam)</td>
        <td class="right"><?= (int) $breakdown['weekday_nights'] ?> malam</td>
        <td class="right"><?= $rp($breakdown['weekday_rate']) ?></td>
        <td class="right"><?= $rp($breakdown['weekday_total']) ?></td>
    </tr>
    <?php endif; ?>
    <?php if ((int) $breakdown['weekend_nights'] > 0): ?>
    <tr>
        <td>Kamar <?= $e($r['room_type']) ?> &mdash; Weekend (Jum-Sab, +25%)</td>
        <td class="right"><?= (int) $breakdown['weekend_nights'] ?> malam</td>
        <td class="right"><?= $rp($breakdown['weekend_rate']) ?></td>
        <td class="right"><?= $rp($breakdown['weekend_total']) ?></td>
    </tr>
    <?php endif; ?>
    <tr><td colspan="3" class="right">Subtotal</td><td class="right"><?= $rp($r['subtotal']) ?></td></tr>
    <tr><td colspan="3" class="right">Pajak (11%)</td><td class="right"><?= $rp($r['tax']) ?></td></tr>
    <tr class="total"><td colspan="3" class="right">TOTAL</td><td class="right"><?= $rp($r['total_price']) ?></td></tr>
</table>

<?php if (!empty($r['notes'])): ?>
    <p><strong>Catatan:</strong> <?= $e($r['notes']) ?></p>
<?php endif; ?>

<p class="muted" style="margin-top: 28px;">
    Diproses oleh: <?= $e($r['staff_name']) ?>. Terima kasih telah menginap di <?= $e($appName) ?>.
</p>

<?php if (!empty($printMode)): ?>
<script>window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 400); });</script>
<?php endif; ?>
</body>
</html>
