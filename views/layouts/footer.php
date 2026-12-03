    </main>

    <footer class="bg-white border-top px-4 py-3 text-muted small d-flex justify-content-between align-items-center">
        <span>&copy; <?= date('Y') ?> HotelKu — Sistem Reservasi Hotel (PHP OOP)</span>
        <span>UAS Pemrograman Berorientasi Objek</span>
    </footer>
</div> <!-- end .main-content -->
</div> <!-- end .d-flex -->

<!-- Bootstrap 5.3 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- Custom JS -->
<script src="<?= htmlspecialchars($baseUrl) ?>/assets/js/app.js"></script>
<?php if (!empty($extraScripts)) echo $extraScripts; ?>
</body>
</html>
