<?php
require_once __DIR__ . '/../config/config.php';

track_store_visit();
$customer = require_customer('login.php');
$options = db()->query('SELECT * FROM shipping_options WHERE active=1 ORDER BY id')->fetchAll();
$s = db()->prepare('SELECT * FROM customer_addresses WHERE customer_id=? ORDER BY is_default DESC,id DESC');
$s->execute([$customer['id']]); $addresses=$s->fetchAll();
?>
<!doctype html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Pengaturan Pengiriman - Agen AYA</title>
        <link rel="stylesheet" href="../assets/css/app.css?v=aya-mobile-fix-20261126">
    <?php if (site_setting('favicon_path') !== ''): ?>
<link rel="icon" href="../<?= e(site_setting('favicon_path')) ?>">
<?php endif; ?>
</head>
    <body>
        <?php include __DIR__ . '/../components/customer_nav.php'; ?>
        <main class="container section">
            <div class="catalog-header">
                <span class="eyebrow">PENGIRIMAN</span>
                <h1>Pengaturan Pengiriman</h1>
                <p class="muted">Kelola alamat tersimpan dan lihat pilihan serta biaya pengiriman Agen AYA.</p>
            </div>
            <div class="card" style="margin-bottom:18px">
                <div class="actions" style="justify-content:space-between;align-items:center">
                    <h2>Alamat Pengiriman</h2>
                    <a class="btn btn-primary btn-sm" href="profil.php?tab=alamat">Kelola Alamat</a>
                </div>
                <?php if (!$addresses): ?>
                <p class="muted">Belum ada alamat tersimpan. Tambahkan alamat melalui menu Kelola Alamat.</p>
                <?php else: foreach ($addresses as $a): ?>
                <div class="summary-row">
                    <span>
                        <b>
                            <?= e($a['label']) ?>
                            <?= $a['is_default']?' · Utama':'' ?>
                        </b>
                        <br>
                        <?= e($a['recipient_name']) ?> · <?= e($a['phone']) ?>
                        <br>
                        <small class="muted">
                            <?= e($a['address']) ?>
                        </small>
                    </span>
                </div>
                <?php endforeach; endif; ?>
            </div>
            <div class="card">
                <h2>Metode dan Biaya Pengiriman</h2>
                <?php if (!$options): ?>
                <p class="muted">Belum ada metode pengiriman aktif. Silakan hubungi admin toko.</p>
                <?php else: foreach ($options as $o): ?>
                <div class="summary-row">
                    <span>
                        <b>
                            <?= e($o['label']) ?>
                        </b>
                        <br>
                        <small class="muted">
                            <?= e($o['description'] ?? '') ?>
                        </small>
                    </span>
                    <b>
                        <?= $o['method']==='delivery'?'Ongkir dihitung dari radius layanan':((float)$o['fee']>0?rupiah($o['fee']):'Gratis') ?>
                    </b>
                </div>
                <?php endforeach; endif; ?>
                <p class="muted">
                    <small>Biaya final ditampilkan kembali pada halaman checkout sebelum pesanan dikirim.</small>
                </p>
            </div>
        </main>
    </body>
</html>
