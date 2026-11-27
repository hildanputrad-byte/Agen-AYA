<?php
require_once __DIR__ . '/../config/config.php';

track_store_visit();
$customer = require_customer('login.php');
?>
<!doctype html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Layanan Pelanggan - Agen AYA</title>
        <link rel="stylesheet" href="../assets/css/app.css?v=aya-mobile-fix-20261126">
    <?php if (site_setting('favicon_path') !== ''): ?>
<link rel="icon" href="../<?= e(site_setting('favicon_path')) ?>">
<?php endif; ?>
</head>
    <body>
        <?php include __DIR__ . '/../components/customer_nav.php'; ?>
        <main class="container section">
            <div class="catalog-header">
                <span class="eyebrow">LAYANAN PELANGGAN</span>
                <h1>Layanan Saya</h1>
                <p class="muted">Akses voucher, pengiriman, pelacakan pesanan, dan layanan pelanggan.</p>
            </div>
            <div class="product-grid" style="grid-template-columns:repeat(auto-fit,minmax(min(100%,230px),1fr))">
                <article class="card">
                    <h2>Promo & Voucher</h2>
                    <p class="muted">Klaim voucher dan lihat riwayat penggunaannya.</p>
                    <a class="btn btn-primary" href="promo.php">Buka Promo</a>
                </article>
                <article class="card">
                    <h2>Lacak Pesanan</h2>
                    <p class="muted">Pantau status pesanan, riwayat pengiriman, dan informasi kurir.</p>
                    <a class="btn btn-primary" href="lacak-pesanan.php">Lacak Pesanan</a>
                </article>
                <article class="card">
                    <h2>Pengiriman</h2>
                    <p class="muted">Kelola alamat serta lihat metode dan biaya pengiriman.</p>
                    <a class="btn btn-primary" href="pengiriman.php">Atur Pengiriman</a>
                </article>
                <article class="card">
                    <h2>Pengembalian & Penukaran</h2>
                    <p class="muted">Ajukan pengembalian barang atau penukaran barang dan pantau status permintaan.</p>
                    <a class="btn btn-primary" href="pengembalian-penukaran.php">Buat Pengajuan</a>
                </article>
                <article class="card">
                    <h2>Preferensi Notifikasi</h2>
                    <p class="muted">Atur pilihan saluran notifikasi Email dan WhatsApp pada akun Anda.</p>
                    <a class="btn btn-outline" href="profil.php?tab=notifikasi">Atur Notifikasi</a>
                </article>
                <article class="card">
                    <h2>Profil & Alamat</h2>
                    <p class="muted">Perbarui informasi akun dan daftar alamat.</p>
                    <a class="btn btn-outline" href="profil.php?tab=alamat">Kelola Alamat</a>
                </article>
            </div>
        </main>
    </body>
</html>
