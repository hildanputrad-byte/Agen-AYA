<?php
require_once __DIR__ . '/../config/config.php';

track_store_visit('tentang.php');

$siteName = site_setting('site_name', 'Agen AYA');
$description = site_setting(
    'site_description',
    'Agen penyedia gas LPG dan air mineral untuk kebutuhan rumah tangga.'
);
$vision = site_setting(
    'about_vision',
    'Menjadi agen penyedia gas LPG dan air mineral yang mudah dijangkau, terpercaya, dan mengutamakan pelayanan pelanggan.'
);
$mission = site_setting(
    'about_mission',
    'Menyediakan produk berkualitas, memberikan informasi yang jelas, mempermudah pemesanan, serta melayani pengantaran secara bertanggung jawab.'
);
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tentang Kami - <?= e($siteName) ?></title>
    <link rel="stylesheet" href="../assets/css/app.css?v=aya-mobile-fix-20261126">
    <?php if (site_setting('favicon_path') !== ''): ?>
        <link rel="icon" href="../<?= e(site_setting('favicon_path')) ?>">
    <?php endif; ?>
</head>
<body>
    <?php include __DIR__ . '/../components/customer_nav.php'; ?>

    <main class="container section">
        <header class="catalog-header">
            <span class="eyebrow">TENTANG KAMI</span>
            <h1><?= e($siteName) ?></h1>
            <p class="muted"><?= e($description) ?></p>
        </header>

        <section class="about-grid">
            <article class="card">
                <span class="eyebrow">VISI</span>
                <h2>Visi Agen AYA</h2>
                <p><?= nl2br(e($vision)) ?></p>
            </article>

            <article class="card">
                <span class="eyebrow">MISI</span>
                <h2>Misi Agen AYA</h2>
                <p><?= nl2br(e($mission)) ?></p>
            </article>
        </section>

        <section class="card" style="margin-top:20px">
            <h2>Komitmen Pelayanan</h2>
            <p class="muted">
                Agen AYA berupaya memberikan pengalaman belanja yang praktis,
                informasi produk yang jelas, serta proses pemesanan dan pengiriman
                yang mudah dipahami pelanggan.
            </p>
            <a class="btn btn-primary" href="produk.php">Lihat Katalog Produk</a>
        </section>
    </main>
</body>
</html>
