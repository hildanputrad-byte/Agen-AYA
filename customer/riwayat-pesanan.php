<?php
require_once __DIR__ . '/../config/config.php';

$customer = require_customer();
$pdo = db();
//SB-Mid-server-caEyCpQGgaZsRNQ1.EjrGMF3
$s = $pdo->prepare(
'SELECT o.*, cr.id AS review_id, cr.service_rating,
cr.product_rating, cr.comment AS review_comment
FROM orders o
LEFT JOIN customer_reviews cr ON cr.order_id=o.id
WHERE o.customer_id=?
AND o.order_status IN (\'Selesai\', \'Dibatalkan\')
ORDER BY o.updated_at DESC, o.id DESC'
);
$s->execute([$customer['id']]);
$orders = $s->fetchAll();
$flash = take_flash();
?>
<!doctype html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Riwayat Pesanan - Agen AYA</title>
        <link rel="stylesheet" href="../assets/css/app.css?v=aya-mobile-fix-20261126">
    <?php if (site_setting('favicon_path') !== ''): ?>
<link rel="icon" href="../<?= e(site_setting('favicon_path')) ?>">
<?php endif; ?>
</head>
    <body>
        <?php include __DIR__ . '/../components/customer_nav.php'; ?>
        <main class="container section">
            <?php if ($flash): ?>
            <div class="flash <?= e($flash['type']) ?>">
                <?= e($flash['message']) ?>
            </div>
            <?php endif; ?>
            <div class="catalog-header">
                <span class="eyebrow">AKUN PELANGGAN</span>
                <h1>Riwayat Pesanan</h1>
                <p class="muted">Pesanan yang sudah selesai atau dibatalkan tersimpan di halaman ini.</p>
            </div>
            <section class="card">
                <?php if (!$orders): ?>
                <div class="empty">Belum ada riwayat pesanan.</div>
                <?php else: ?>
                <div class="order-status-list">
                    <?php foreach ($orders as $order): ?>
                    <article class="order-profile-card">
                        <div class="section-head">
                            <div>
                                <span class="eyebrow">
                                    <?= e($order['order_number']) ?>
                                </span>
                                <h3>
                                    <?= e($order['created_at']) ?>
                                </h3>
                            </div>
                            <span class="status <?= $order['order_status'] === 'Dibatalkan' ? 'off' : '' ?>">
                                <?= e($order['order_status']) ?>
                            </span>
                        </div>
                        <div class="summary-row">
                            <span>Pembayaran</span>
                            <b>
                                <?= e($order['payment_status']) ?>
                            </b>
                        </div>
                        <div class="summary-row">
                            <span>Metode</span>
                            <b>
                                <?= e($order['payment_method']) ?>
                            </b>
                        </div>
                        <div class="summary-row">
                            <span>Pengantaran</span>
                            <b>
                                <?= $order['delivery_method'] === 'pickup' ? 'Ambil di Agen' : 'Diantar' ?>
                            </b>
                        </div>
                        <?php if ($order['delivery_method'] === 'delivery' && $order['delivery_estimate']): ?>
                        <div class="summary-row">
                            <span>Estimasi tiba</span>
                            <b>
                                <?= e($order['delivery_estimate']) ?>
                            </b>
                        </div>
                        <?php endif; ?>
                        <div class="summary-total">
                            <span>Total</span>
                            <b>
                                <?= rupiah($order['total']) ?>
                            </b>
                        </div>
                        <?php if ($order['order_status'] === 'Selesai'): ?>
                        <div class="review-box" style="margin-top:14px">
                            <?php if ($order['review_id']): ?>
                            <b>Ulasan Anda</b>
                            <p>Pelayanan: <b class="rating-inline"><?= str_repeat('★', (int)$order['service_rating']) ?><span><?= str_repeat('☆', 5 - (int)$order['service_rating']) ?></span></b> · Produk: <b class="rating-inline"><?= str_repeat('★', (int)$order['product_rating']) ?><span><?= str_repeat('☆', 5 - (int)$order['product_rating']) ?></span></b></p>
                            <?php if ($order['review_comment']): ?>
                            <p class="muted">
                                <?= e($order['review_comment']) ?>
                            </p>
                            <?php endif; ?>
                            <?php else: ?>
                            <b>Berikan Ulasan</b>
                            <form method="post" action="../api/customer-profile.php" class="form-grid" style="margin-top:10px">
                                <input type="hidden" name="action" value="submit_review">
                                <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                                <?= csrf_field() ?>
                                <div class="field">
                                    <label>Pelayanan</label>
                                    <select name="service_rating" required>
                                        <option value="">Pilih nilai</option>
                                        <?php for ($rating = 5; $rating >= 1; $rating--): ?>
                                        <option value="<?= $rating ?>">
                                            <?= str_repeat('★', $rating) ?><?= str_repeat('☆', 5 - $rating) ?> (<?= $rating ?>/5)</option>
                                            <?php endfor; ?>
                                        </select>
                                    </div>
                                    <div class="field">
                                        <label>Produk</label>
                                        <select name="product_rating" required>
                                            <option value="">Pilih nilai</option>
                                            <?php for ($rating = 5; $rating >= 1; $rating--): ?>
                                            <option value="<?= $rating ?>">
                                                <?= str_repeat('★', $rating) ?><?= str_repeat('☆', 5 - $rating) ?> (<?= $rating ?>/5)</option>
                                                <?php endfor; ?>
                                            </select>
                                        </div>
                                        <div class="field full">
                                            <label>Komentar</label>
                                            <textarea name="comment" rows="3" placeholder="Ceritakan pengalaman Anda."></textarea>
                                        </div>
                                        <div class="full">
                                            <button class="btn btn-primary" type="submit">Kirim Ulasan</button>
                                        </div>
                                    </form>
                                    <?php endif; ?>
                                </div>
                                <?php endif; ?>
                                <div class="actions" style="margin-top:14px">
                                    <a class="btn btn-outline btn-sm" href="status-pesanan.php?order=<?= urlencode($order['order_number']) ?>">Lihat Detail</a>
                                </div>
                            </article>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </section>
                    <p style="margin-top:16px">
                        <a class="btn btn-outline" href="profil.php?tab=pesanan">Kembali ke Pesanan Saya</a>
                    </p>
                </main>
                <script src="../assets/js/app.js">
                </script>
            </body>
        </html>
