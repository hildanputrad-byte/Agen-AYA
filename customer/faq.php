<?php
require_once __DIR__ . '/../config/config.php';

track_store_visit('faq.php');

$faqs = [
    [
        'question' => 'Apakah saya harus mempunyai akun untuk membeli?',
        'answer' => 'Anda dapat melihat beranda dan katalog tanpa login. Untuk checkout dan melihat riwayat pesanan, silakan masuk atau daftar sebagai pelanggan.'
    ],
    [
        'question' => 'Bagaimana cara melakukan pemesanan?',
        'answer' => 'Pilih produk, tambahkan ke keranjang, periksa jumlah dan total harga, lalu lanjutkan ke checkout.'
    ],
    [
        'question' => 'Apa saja metode pembayaran yang tersedia?',
        'answer' => 'Saat ini tersedia Transfer Bank BCA, QRIS BCA, dan Tunai sesuai pilihan yang diaktifkan oleh toko. Pembayaran digital masih menggunakan proses manual pada tahap ini.'
    ],
    [
        'question' => 'Apakah Agen AYA melayani COD?',
        'answer' => 'Pelanggan dapat memilih pengantaran dan pembayaran tunai/COD jika opsi tersebut tersedia pada checkout. Pembayaran tunai dikonfirmasi oleh pihak Agen AYA setelah uang diterima.'
    ],
    [
        'question' => 'Apa perbedaan ambil di tempat dan pengantaran?',
        'answer' => 'Ambil di tempat berarti pelanggan mengambil pesanan langsung di Agen AYA. Pengantaran berarti pesanan dikirim ke alamat yang dipilih saat checkout.'
    ],
    [
        'question' => 'Di mana saya dapat melihat status pesanan?',
        'answer' => 'Masuk ke akun pelanggan, kemudian buka menu Profil Saya dan pilih Pesanan Saya atau Riwayat Pesanan.'
    ],
    [
        'question' => 'Bagaimana jika ingin membatalkan pesanan?',
        'answer' => 'Buka detail pesanan dan gunakan pilihan pembatalan apabila status pesanan masih memungkinkan. Pengajuan akan ditinjau oleh pihak Agen AYA.'
    ],
    [
        'question' => 'Bagaimana cara menghubungi Agen AYA?',
        'answer' => 'Gunakan informasi telepon, email, alamat, atau formulir pada halaman Kontak Kami.'
    ],
];
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>FAQ - Agen AYA</title>
    <link rel="stylesheet" href="../assets/css/app.css?v=aya-mobile-fix-20261126">
    <?php if (site_setting('favicon_path') !== ''): ?>
        <link rel="icon" href="../<?= e(site_setting('favicon_path')) ?>">
    <?php endif; ?>
</head>
<body>
    <?php include __DIR__ . '/../components/customer_nav.php'; ?>

    <main class="container section">
        <header class="catalog-header">
            <span class="eyebrow">PUSAT BANTUAN</span>
            <h1>Pertanyaan yang Sering Diajukan</h1>
            <p class="muted">
                Temukan jawaban seputar produk, pemesanan, pembayaran, dan pengiriman Agen AYA.
            </p>
        </header>

        <section class="card faq-list">
            <?php foreach ($faqs as $index => $faq): ?>
                <details <?= $index === 0 ? 'open' : '' ?>>
                    <summary><?= e($faq['question']) ?></summary>
                    <p><?= e($faq['answer']) ?></p>
                </details>
            <?php endforeach; ?>
        </section>

        <div class="card" style="margin-top:20px">
            <h2>Belum menemukan jawaban?</h2>
            <p class="muted">Hubungi tim Agen AYA melalui halaman Kontak Kami.</p>
            <a class="btn btn-primary" href="kontak.php">Hubungi Kami</a>
        </div>
    </main>
</body>
</html>
