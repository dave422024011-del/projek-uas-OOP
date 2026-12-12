<?php
$currentMenu = $activeMenu ?? '';
?>
<aside class="sidebar d-flex flex-column text-white" id="sidebar">
    <div class="sidebar-brand d-flex align-items-center gap-2">
        <i class="bi bi-building text-primary fs-4"></i>
        <span>HotelKu</span>
    </div>

    <ul class="nav flex-column py-3 flex-grow-1">
        <li class="nav-item">
            <a class="nav-link <?= $currentMenu === 'dashboard' ? 'active' : '' ?>" href="<?= htmlspecialchars($baseUrl) ?>/dashboard">
                <i class="bi bi-speedometer2 me-2"></i> Dashboard
            </a>
        </li>

        <li class="px-3 mt-3 mb-1 text-uppercase text-secondary" style="font-size: 0.72rem; letter-spacing: 0.08em;">
            Master Data
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $currentMenu === 'room_types' ? 'active' : '' ?>" href="<?= htmlspecialchars($baseUrl) ?>/room-types">
                <i class="bi bi-tags me-2"></i> Tipe Kamar
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $currentMenu === 'rooms' ? 'active' : '' ?>" href="<?= htmlspecialchars($baseUrl) ?>/rooms">
                <i class="bi bi-door-open me-2"></i> Data Kamar
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $currentMenu === 'guests' ? 'active' : '' ?>" href="<?= htmlspecialchars($baseUrl) ?>/guests">
                <i class="bi bi-people me-2"></i> Data Tamu
            </a>
        </li>

        <li class="px-3 mt-3 mb-1 text-uppercase text-secondary" style="font-size: 0.72rem; letter-spacing: 0.08em;">
            Transaksi & Laporan
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $currentMenu === 'reservations' ? 'active' : '' ?>" href="<?= htmlspecialchars($baseUrl) ?>/reservations">
                <i class="bi bi-calendar-check me-2"></i> Reservasi
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $currentMenu === 'email_logs' ? 'active' : '' ?>" href="<?= htmlspecialchars($baseUrl) ?>/email-logs">
                <i class="bi bi-envelope-paper me-2"></i> Log Email Simulasi
            </a>
        </li>

        <?php if (($authUser['role'] ?? '') === 'admin'): ?>
        <li class="px-3 mt-3 mb-1 text-uppercase text-secondary" style="font-size: 0.72rem; letter-spacing: 0.08em;">
            Administrasi
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $currentMenu === 'users' ? 'active' : '' ?>" href="<?= htmlspecialchars($baseUrl) ?>/users">
                <i class="bi bi-person-badge me-2"></i> Kelola Staff
            </a>
        </li>
        <?php endif; ?>
    </ul>

    <div class="p-3 border-top border-secondary border-opacity-25 small text-secondary">
        <div><i class="bi bi-code-slash me-1"></i> PHP OOP MVC</div>
        <div class="text-truncate">UAS PBO — UKRIDA</div>
    </div>
</aside>
