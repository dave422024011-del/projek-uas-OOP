<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>500 - Server Error</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container text-center py-5">
        <h1 class="display-1 fw-bold text-danger">500</h1>
        <h3 class="mb-3">Terjadi Kesalahan pada Server</h3>
        <p class="text-muted">Mohon maaf, terjadi kesalahan internal. Silakan coba beberapa saat lagi.</p>
        <a href="<?= $baseUrl ?? '' ?>/dashboard" class="btn btn-primary mt-3">
            <i class="bi bi-house-door"></i> Kembali ke Dashboard
        </a>
    </div>
</body>
</html>
