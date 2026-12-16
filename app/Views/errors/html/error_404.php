<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>404 - Halaman Tidak Ditemukan | ShopEase</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/css/app.css') ?>" rel="stylesheet">
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 p-3">
    <main class="se-card p-4 p-md-5 text-center" style="max-width: 520px; width: 100%;">
        <div class="mb-4">
            <a href="/" class="text-decoration-none d-inline-block" aria-label="Beranda ShopEase">
                <?= view('partials/brand_logo', ['variant' => 'dark']) ?>
            </a>
        </div>

        <div class="display-1 fw-bold text-primary mb-2">404</div>
        <h1 class="h4 fw-bold mb-2">Halaman Tidak Ditemukan</h1>
        <p class="text-muted mb-4">
            <?php if (ENVIRONMENT !== 'production' && !empty($message)): ?>
                <?= nl2br(esc($message)) ?>
            <?php else: ?>
                Maaf, halaman yang Anda cari tidak tersedia atau telah dipindahkan.
            <?php endif; ?>
        </p>

        <div class="d-flex flex-wrap justify-content-center gap-2">
            <a href="/" class="btn btn-primary btn-touch px-4">
                <i class="bi bi-house-door me-1" aria-hidden="true"></i>Kembali ke Beranda
            </a>
            <a href="/catalog" class="btn btn-outline-secondary btn-touch px-4">
                <i class="bi bi-grid me-1" aria-hidden="true"></i>Lihat Katalog
            </a>
        </div>
    </main>
</body>
</html>
