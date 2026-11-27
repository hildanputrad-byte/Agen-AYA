<?php
require_once __DIR__ . '/../config/config.php';

track_store_visit('kontak.php');

$customer = current_customer();
$flash = take_flash();

$phone = site_setting('contact_phone', '0856-9727-5247');
$email = site_setting('contact_email');
$address = site_setting(
    'contact_address',
    'Jl. Pramuka Raya, Pancoran Mas, Kota Depok, Jawa Barat'
);
$mapUrl = site_setting(
    'contact_map_url',
    'https://www.google.com/maps?q=Jl.+Pramuka+Raya,+Pancoran+Mas,+Kota+Depok,+Jawa+Barat&output=embed'
);
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kontak Kami - Agen AYA</title>
    <link rel="stylesheet" href="../assets/css/app.css?v=aya-mobile-fix-20261126">
    <?php if (site_setting('favicon_path') !== ''): ?>
        <link rel="icon" href="../<?= e(site_setting('favicon_path')) ?>">
    <?php endif; ?>
</head>
<body>
    <?php include __DIR__ . '/../components/customer_nav.php'; ?>

    <main class="container section">
        <header class="catalog-header">
            <span class="eyebrow">HUBUNGI KAMI</span>
            <h1>Kontak Agen AYA</h1>
            <p class="muted">
                Sampaikan pertanyaan atau kebutuhan Anda. Tim Agen AYA akan membantu.
            </p>
        </header>

        <?php if ($flash): ?>
            <div class="flash <?= e($flash['type']) ?>">
                <?= e($flash['message']) ?>
            </div>
        <?php endif; ?>

        <div class="contact-grid">
            <section class="info-card">
                <h2>Informasi Toko</h2>

                <div class="contact-item">
                    <b>Nomor Telepon / WhatsApp</b>
                    <p><?= e($phone) ?></p>
                </div>

                <div class="contact-item">
                    <b>Email</b>
                    <p>
                        <?= $email !== ''
                            ? e($email)
                            : 'Email toko belum diatur oleh administrator.' ?>
                    </p>
                </div>

                <div class="contact-item">
                    <b>Alamat</b>
                    <p><?= nl2br(e($address)) ?></p>
                </div>

                <div class="store-map">
                    <iframe
                        src="<?= e($mapUrl) ?>"
                        title="Peta lokasi Agen AYA"
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade">
                    </iframe>
                </div>
            </section>

            <section class="card">
                <h2>Form Kontak</h2>
                <p class="muted">
                    Isi formulir berikut untuk mengirim pesan kepada Agen AYA.
                </p>

                <form method="post" action="../api/contact.php">
                    <?= csrf_field() ?>

                    <div class="field">
                        <label for="name">Nama</label>
                        <input
                            id="name"
                            name="name"
                            value="<?= e($customer['name'] ?? '') ?>"
                            maxlength="120"
                            required>
                    </div>

                    <div class="field">
                        <label for="email">Email</label>
                        <input
                            id="email"
                            type="email"
                            name="email"
                            value="<?= e($customer['email'] ?? '') ?>"
                            maxlength="160"
                            required>
                    </div>

                    <div class="field">
                        <label for="subject">Subjek</label>
                        <input
                            id="subject"
                            name="subject"
                            maxlength="180"
                            placeholder="Contoh: Pertanyaan pengiriman"
                            required>
                    </div>

                    <div class="field">
                        <label for="message">Pesan</label>
                        <textarea
                            id="message"
                            name="message"
                            rows="5"
                            maxlength="5000"
                            placeholder="Tuliskan pesan Anda..."
                            required></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary">
                        Kirim Pesan
                    </button>
                </form>
            </section>
        </div>
    </main>
</body>
</html>
