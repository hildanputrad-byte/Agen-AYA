<?php
require_once __DIR__ . '/../config/config.php';
$pageTitle = 'Kebijakan Privasi';
?>
<!doctype html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>
            <?= e($pageTitle) ?> - Agen AYA</title>
            <link rel="stylesheet" href="../assets/css/app.css?v=aya-mobile-fix-20261126">
        <?php if (site_setting('favicon_path') !== ''): ?>
<link rel="icon" href="../<?= e(site_setting('favicon_path')) ?>">
<?php endif; ?>
</head>
        <body>
            <?php include __DIR__ . '/../components/customer_nav.php'; ?>
            <main class="container section">
                <div class="catalog-header">
                    <span class="eyebrow">PRIVASI PELANGGAN</span>
                    <h1>
                        <?= e($pageTitle) ?>
                    </h1>
                    <p class="muted">Informasi penggunaan layanan website Agen AYA.</p>
                </div>
                <article class="card" style="max-width:900px;margin:0 auto;line-height:1.8">
                    <section style="margin-bottom:22px">
                        <h2>1. Informasi yang Dikumpulkan</h2>
                        <p>Website dapat menyimpan nama, email, username, nomor telepon, alamat, informasi pesanan, dan data ulasan yang diberikan pelanggan.</p>
                    </section>
                    <section style="margin-bottom:22px">
                        <h2>2. Penggunaan Informasi</h2>
                        <p>Informasi digunakan untuk mengelola akun, memproses pesanan, menghubungi pelanggan terkait transaksi, mengatur pengiriman, dan meningkatkan layanan.</p>
                    </section>
                    <section style="margin-bottom:22px">
                        <h2>3. Keamanan Data</h2>
                        <p>Agen AYA menerapkan pembatasan akses melalui akun dan fitur sistem. Pelanggan tetap perlu menjaga kerahasiaan kata sandi dan tidak membagikan akses akun.</p>
                    </section>
                    <section style="margin-bottom:22px">
                        <h2>4. Pembagian Informasi</h2>
                        <p>Informasi pelanggan digunakan untuk operasional Agen AYA dan tidak ditampilkan sebagai informasi publik. Informasi hanya dapat diakses pihak yang memerlukan untuk memproses layanan atau apabila diwajibkan oleh ketentuan hukum.</p>
                    </section>
                    <section style="margin-bottom:22px">
                        <h2>5. Cookies dan Sesi</h2>
                        <p>Website dapat menggunakan sesi browser untuk menjaga login dan proses keranjang agar fitur website berjalan dengan baik.</p>
                    </section>
                    <section style="margin-bottom:22px">
                        <h2>6. Hak Pelanggan</h2>
                        <p>Pelanggan dapat memeriksa dan memperbarui data profil serta alamat melalui menu Profil Saya. Hubungi Agen AYA jika membutuhkan bantuan terkait data akun.</p>
                    </section>
                    <section style="margin-bottom:22px">
                        <h2>7. Perubahan Kebijakan</h2>
                        <p>Kebijakan ini dapat diperbarui mengikuti perubahan fitur dan kebutuhan operasional website. Versi terbaru akan ditampilkan pada halaman ini.</p>
                    </section>
                    <p class="muted">
                        <small>Terakhir diperbarui: 16 November 2026. Hubungi Agen AYA melalui informasi kontak pada halaman Beranda apabila terdapat pertanyaan.</small>
                    </p>
                </article>
            </main>
        </body>
    </html>
