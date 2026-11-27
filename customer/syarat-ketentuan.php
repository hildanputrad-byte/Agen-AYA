<?php
require_once __DIR__ . '/../config/config.php';
$pageTitle = 'Syarat dan Ketentuan';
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
                    <span class="eyebrow">INFORMASI LAYANAN</span>
                    <h1>
                        <?= e($pageTitle) ?>
                    </h1>
                    <p class="muted">Informasi penggunaan layanan website Agen AYA.</p>
                </div>
                <article class="card" style="max-width:900px;margin:0 auto;line-height:1.8">
                    <section style="margin-bottom:22px">
                        <h2>1. Ketentuan Umum</h2>
                        <p>Dengan mengakses dan menggunakan website Agen AYA, pelanggan dianggap telah membaca dan memahami ketentuan ini. Agen AYA dapat memperbarui ketentuan apabila diperlukan.</p>
                    </section>
                    <section style="margin-bottom:22px">
                        <h2>2. Akun Pelanggan</h2>
                        <p>Pelanggan bertanggung jawab menjaga kerahasiaan informasi akun dan memastikan data nama, nomor telepon, serta alamat pengiriman yang diberikan benar.</p>
                    </section>
                    <section style="margin-bottom:22px">
                        <h2>3. Produk dan Ketersediaan</h2>
                        <p>Informasi harga, stok, foto, dan deskripsi produk ditampilkan sebagai informasi belanja. Pesanan diproses berdasarkan ketersediaan stok yang tercatat pada sistem.</p>
                    </section>
                    <section style="margin-bottom:22px">
                        <h2>4. Pemesanan dan Pembayaran</h2>
                        <p>Pelanggan wajib memeriksa kembali isi keranjang, alamat, metode pengiriman, biaya, dan total sebelum mengirim pesanan. Pembayaran mengikuti metode yang tersedia pada halaman pembayaran.</p>
                    </section>
                    <section style="margin-bottom:22px">
                        <h2>5. Pengiriman dan Pengambilan</h2>
                        <p>Pilihan pengambilan di toko atau pengantaran mengikuti opsi dan biaya yang ditampilkan saat checkout. Estimasi pengiriman dapat berubah sesuai kondisi operasional.</p>
                    </section>
                    <section style="margin-bottom:22px">
                        <h2>6. Promo dan Voucher</h2>
                        <p>Voucher mengikuti masa berlaku, minimum transaksi, batas diskon, dan ketentuan yang tercantum. Voucher yang telah digunakan tidak dapat digunakan kembali.</p>
                    </section>
                    <section style="margin-bottom:22px">
                        <h2>7. Pembatalan dan Ulasan</h2>
                        <p>Permintaan pembatalan mengikuti status pesanan dan pemeriksaan admin. Ulasan harus disampaikan secara wajar, relevan, dan tidak mengandung konten melanggar hukum.</p>
                    </section>
                    <section style="margin-bottom:22px">
                        <h2>8. Perubahan Layanan</h2>
                        <p>Agen AYA dapat memperbarui produk, harga, promosi, maupun fitur website untuk menjaga kualitas layanan.</p>
                    </section>
                    <p class="muted">
                        <small>Terakhir diperbarui: 16 November 2026. Hubungi Agen AYA melalui informasi kontak pada halaman Beranda apabila terdapat pertanyaan.</small>
                    </p>
                </article>
            </main>
        </body>
    </html>
