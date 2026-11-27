<?php
require_once __DIR__ . '/../config/config.php';

track_store_visit();
$customer = require_customer('login.php');
$s = db()->prepare(
"SELECT c.*, cc.status claim_status, cc.claimed_at, cc.used_at
FROM coupons c
LEFT JOIN claimed_coupons cc ON cc.coupon_id=c.id AND cc.customer_id=?
WHERE c.status='Aktif' AND c.show_customer=1
AND (c.start_at IS NULL OR c.start_at<=NOW())
AND (c.end_at IS NULL OR c.end_at>=NOW())
ORDER BY c.id DESC"
);
$s->execute([$customer['id']]);
$coupons = $s->fetchAll();
$h = db()->prepare(
'SELECT cc.*, c.code,c.description,c.discount_type,c.discount_value
FROM claimed_coupons cc INNER JOIN coupons c ON c.id=cc.coupon_id
WHERE cc.customer_id=? ORDER BY cc.claimed_at DESC'
);
$h->execute([$customer['id']]);
$history = $h->fetchAll();
?>
<!doctype html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Promo & Voucher - Agen AYA</title>
        <link rel="stylesheet" href="../assets/css/app.css?v=aya-mobile-fix-20261126">
    <?php if (site_setting('favicon_path') !== ''): ?>
<link rel="icon" href="../<?= e(site_setting('favicon_path')) ?>">
<?php endif; ?>
</head>
    <body>
        <?php include __DIR__ . '/../components/customer_nav.php'; ?>
        <main class="container section">
            <div class="catalog-header">
                <span class="eyebrow">PENAWARAN TOKO</span>
                <h1>Promo & Voucher</h1>
                <p class="muted">Klaim voucher terlebih dahulu, lalu gunakan kode saat pembayaran.</p>
            </div>
            <h2>Promo yang tersedia</h2>
            <?php if (!$coupons): ?>
            <div class="card muted">Belum ada promo aktif.</div>
            <?php else: ?>
            <div class="product-grid" style="grid-template-columns:repeat(auto-fit,minmax(min(100%,250px),1fr))">
                <?php foreach ($coupons as $c): ?>
                <article class="card">
                    <span class="tag">
                        <?= $c['discount_type']==='percent' ? e((string)$c['discount_value']).'%' : rupiah($c['discount_value']) ?> OFF</span>
                        <h3>
                            <?= e($c['code']) ?>
                        </h3>
                        <p>
                            <?= e($c['description'] ?: 'Voucher promo Agen AYA') ?>
                        </p>
                        <p class="muted">Minimum belanja: <?= rupiah($c['min_order']) ?>
                        </p>
                        <?php if ($c['end_at']): ?>
                        <small class="muted">Berlaku sampai <?= e(date('d-m-Y H:i',strtotime($c['end_at']))) ?>
                        </small>
                        <?php endif; ?>
                        <?php if ($c['claim_status'] === 'Digunakan'): ?>
                        <p>
                            <span class="status off">Sudah digunakan</span>
                        </p>
                        <?php elseif ($c['claim_status'] === 'Diklaim'): ?>
                        <p>
                            <span class="status">Sudah diklaim</span>
                        </p>
                        <?php else: ?>
                        <form method="post" action="../api/customer.php">
                            <input type="hidden" name="action" value="claim_coupon">
                            <input type="hidden" name="coupon_id" value="<?= (int)$c['id'] ?>">
                            <?= csrf_field() ?>
                            <button class="btn btn-primary">Klaim Voucher</button>
                        </form>
                        <?php endif; ?>
                    </article>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                <h2 style="margin-top:30px">Riwayat Voucher Saya</h2>
                <div class="card">
                    <?php if (!$history): ?>
                    <p class="muted">Belum ada voucher yang diklaim.</p>
                    <?php else: ?>
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Kode</th>
                                    <th>Diskon</th>
                                    <th>Status</th>
                                    <th>Tanggal Klaim</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($history as $v): ?>
                                <tr>
                                    <td>
                                        <b>
                                            <?= e($v['code']) ?>
                                        </b>
                                    </td>
                                    <td>
                                        <?= $v['discount_type']==='percent' ? e((string)$v['discount_value']).'%' : rupiah($v['discount_value']) ?>
                                    </td>
                                    <td>
                                        <span class="status <?= $v['status']==='Digunakan'?'off':'' ?>">
                                            <?= e($v['status']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?= e(date('d-m-Y',strtotime($v['claimed_at']))) ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
            </main>
        </body>
    </html>
