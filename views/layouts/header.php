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
