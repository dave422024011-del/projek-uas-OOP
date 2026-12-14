<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? $appName ?? 'HotelKu') ?></title>
    <!-- Bootstrap 5.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="<?= htmlspecialchars($baseUrl) ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="d-flex">
<?php require __DIR__ . '/sidebar.php'; ?>
<div class="main-content flex-grow-1 d-flex flex-column">
    <!-- Top Navbar -->
    <nav class="navbar navbar-expand-lg navbar-light px-4 py-3 sticky-top">
        <div class="container-fluid px-0">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-outline-secondary btn-sm d-md-none" id="sidebarToggle" type="button" aria-label="Toggle Sidebar">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <h5 class="mb-0 fw-semibold text-dark"><?= htmlspecialchars($pageTitle ?? 'Dashboard') ?></h5>
            </div>

            <?php if (!empty($authUser)): ?>
            <div class="d-flex align-items-center gap-3">
                <!-- Real-time Notification Bell -->
                <div class="dropdown" id="notificationWrapper"
                     data-notifications-url="<?= htmlspecialchars($baseUrl) ?>/dashboard/notifications"
                     data-base-url="<?= htmlspecialchars($baseUrl) ?>">
                    <button class="btn btn-outline-secondary btn-sm position-relative" type="button"
                            id="notifBellBtn" data-bs-toggle="dropdown" data-bs-auto-close="outside"
                            aria-expanded="false" aria-label="Notifikasi">
                        <i class="bi bi-bell"></i>
                        <span id="notifBadge"
                              class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger d-none"
                              style="font-size: 0.65rem;">0</span>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end shadow border-0 p-0" style="width: 320px;">
                        <div class="px-3 py-2 border-bottom d-flex justify-content-between align-items-center bg-light">
                            <span class="fw-semibold small"><i class="bi bi-bell-fill text-primary me-1"></i> Notifikasi</span>
                            <div class="d-flex align-items-center gap-2">
                                <small class="text-muted" id="notifUpdatedAt" style="font-size: 0.72rem;">--:--:--</small>
                                <button type="button" class="btn btn-link btn-sm p-0 text-secondary" id="notifRefreshBtn" title="Muat ulang">
                                    <i class="bi bi-arrow-clockwise"></i>
                                </button>
                            </div>
                        </div>
                        <div id="notifList" class="list-group list-group-flush" style="max-height: 280px; overflow-y: auto;">
                            <div class="text-center text-muted small py-3">Memuat notifikasi...</div>
                        </div>
                    </div>
                </div>

                <a href="<?= htmlspecialchars($baseUrl) ?>/auth/profile" class="text-decoration-none text-end d-none d-sm-block" title="Profil Saya">
                    <div class="fw-semibold small text-dark"><?= htmlspecialchars($authUser['full_name']) ?></div>
                    <span class="badge bg-primary-subtle text-primary text-uppercase" style="font-size: 0.7rem;">
                        <?= htmlspecialchars($authUser['role']) ?>
                    </span>
                </a>
                <a href="<?= htmlspecialchars($baseUrl) ?>/auth/profile" class="btn btn-outline-secondary btn-sm d-sm-none" title="Profil Saya">
                    <i class="bi bi-person-circle"></i>
                </a>
                <a href="<?= htmlspecialchars($baseUrl) ?>/auth/logout" class="btn btn-outline-danger btn-sm">
                    <i class="bi bi-box-arrow-right"></i> <span class="d-none d-sm-inline">Logout</span>
                </a>
            </div>
            <?php endif; ?>
        </div>
    </nav>

    <!-- Main Container -->
    <main class="p-4 flex-grow-1">
        <?php require __DIR__ . '/alert.php'; ?>
