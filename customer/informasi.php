<?php
require_once __DIR__ . '/../config/config.php';

track_store_visit();
?>
<!doctype html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Informasi Agen AYA</title>
        <link rel="stylesheet" href="../assets/css/app.css?v=aya-mobile-fix-20261126">
    <?php if (site_setting('favicon_path') !== ''): ?>
<link rel="icon" href="../<?= e(site_setting('favicon_path')) ?>">
<?php endif; ?>
</head>
    <body>
        <?php include __DIR__ . '/../components/customer_nav.php'; ?>
        <main class="container section">
            <div class="catalog-header">
                <span class="eyebrow">PUSAT INFORMASI</span>
                <h1>Informasi Agen AYA</h1>
                <p class="muted">Baca informasi toko, artikel, ulasan pelanggan, dan ketentuan layanan.</p>
            </div>
            <div class="product-grid" style="grid-template-columns:repeat(auto-fit,minmax(min(100%,230px),1fr))">
                <article class="card">
                    <h2>FAQ</h2>
                    <p class="muted">Temukan jawaban atas pertanyaan seputar produk, pemesanan, pembayaran, dan pengiriman.</p>
                    <a class="btn btn-primary" href="faq.php">Buka FAQ</a>
                </article>
                <article class="card">
                    <h2>Kontak Kami</h2>
                    <p class="muted">Kirim pertanyaan atau pesan langsung kepada Agen AYA.</p>
                    <a class="btn btn-primary" href="kontak.php">Hubungi Kami</a>
                </article>
                <article class="card">
                    <h2>Blog & Berita</h2>
                    <p class="muted">Artikel dan informasi seputar produk serta kebutuhan rumah tangga.</p>
                    <a class="btn btn-primary" href="blog.php">Buka Blog</a>
                </article>
                <article class="card">
                    <h2>Testimoni</h2>
                    <p class="muted">Lihat pengalaman dan penilaian pelanggan Agen AYA.</p>
                    <a class="btn btn-primary" href="testimoni.php">Lihat Testimoni</a>
                </article>
                <article class="card">
                    <h2>Syarat & Ketentuan</h2>
                    <p class="muted">Ketentuan penggunaan website dan layanan Agen AYA.</p>
                    <a class="btn btn-outline" href="syarat-ketentuan.php">Baca Ketentuan</a>
                </article>
                <article class="card">
                    <h2>Kebijakan Privasi</h2>
                    <p class="muted">Informasi penggunaan dan perlindungan data pelanggan.</p>
                    <a class="btn btn-outline" href="kebijakan-privasi.php">Baca Privasi</a>
                </article>
            </div>
        </main>
    </body>
</html>
