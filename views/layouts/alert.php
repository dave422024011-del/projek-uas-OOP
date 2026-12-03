<?php if (!empty($flash)): ?>
    <?php
        $type = htmlspecialchars($flash['type'] ?? 'info');
        $iconMap = [
            'success' => 'bi-check-circle-fill',
            'danger'  => 'bi-exclamation-triangle-fill',
            'warning' => 'bi-exclamation-circle-fill',
            'info'    => 'bi-info-circle-fill',
        ];
        $icon = $iconMap[$type] ?? 'bi-info-circle-fill';
    ?>
    <div class="alert alert-<?= $type ?> alert-dismissible fade show d-flex align-items-center shadow-sm" role="alert">
        <i class="bi <?= $icon ?> me-2 fs-5"></i>
        <div><?= htmlspecialchars($flash['message'] ?? '') ?></div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>
