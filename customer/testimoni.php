<?php
require_once __DIR__ . '/../config/config.php';

track_store_visit();
$reviews = db()->query(
"SELECT cr.*, c.name customer_name, o.order_number
FROM customer_reviews cr
INNER JOIN customers c ON c.id=cr.customer_id
INNER JOIN orders o ON o.id=cr.order_id
ORDER BY cr.created_at DESC LIMIT 100"
)->fetchAll();
$stats = db()->query(
'SELECT COUNT(*) total, AVG((service_rating + product_rating) / 2) average
FROM customer_reviews'
)->fetch();
?>
<!doctype html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Ulasan Pelanggan Agen AYA - Agen AYA</title>
        <link rel="stylesheet" href="../assets/css/app.css?v=aya-mobile-fix-20261126">
    <?php if (site_setting('favicon_path') !== ''): ?>
<link rel="icon" href="../<?= e(site_setting('favicon_path')) ?>">
<?php endif; ?>
</head>
    <body>
        <?php include __DIR__ . '/../components/customer_nav.php'; ?>
        <main class="container section">
            <div class="catalog-header">
                <span class="eyebrow">PENGALAMAN PELANGGAN</span>
                <h1>Ulasan Pelanggan Agen AYA</h1>
                <p class="muted">Penilaian pelanggan terhadap pelayanan dan produk Agen AYA.</p>
            </div>
            <div class="card" style="margin-bottom:18px">
                <div class="review-summary-stars" aria-label="Rata-rata <?= number_format((float)($stats['average'] ?? 0), 1) ?> dari 5 bintang">
                        <div class="review-stars review-stars-large" aria-hidden="true">
                            <?php for ($star = 1; $star <= 5; $star++): ?>
                                <span class="<?= $star <= round((float)($stats['average'] ?? 0)) ? 'is-filled' : '' ?>">★</span>
                            <?php endfor; ?>
                        </div>
                        <h2><?= number_format((float)($stats['average'] ?? 0), 1) ?><small> / 5</small></h2>
                    </div>
                    <p class="muted">
                        <?= (int)($stats['total'] ?? 0) ?> ulasan pelanggan</p>
                    </div>
                    <?php if (!$reviews): ?>
                    <div class="card muted">Belum ada testimoni pelanggan.</div>
                    <?php else: ?>
                    <div class="product-grid" style="grid-template-columns:repeat(auto-fit,minmax(min(100%,260px),1fr))">
                        <?php foreach ($reviews as $review): ?>
                        <article class="card">
                            <?php $averageRating = ((int)$review['service_rating'] + (int)$review['product_rating']) / 2; ?>
                            <div class="review-stars" aria-label="Rating <?= number_format($averageRating, 1) ?> dari 5 bintang">
                                <?php for ($star = 1; $star <= 5; $star++): ?>
                                    <span class="<?= $star <= round($averageRating) ? 'is-filled' : '' ?>">★</span>
                                <?php endfor; ?>
                                <small><?= number_format($averageRating, 1) ?>/5</small>
                            </div>
                            <h3>
                                <?= e($review['customer_name']) ?>
                            </h3>
                            <p class="muted">Pesanan <?= e($review['order_number']) ?>
                            </p>
                            <p>Pelayanan: <b class="rating-inline"><?= str_repeat('★', (int)$review['service_rating']) ?><span><?= str_repeat('☆', 5 - (int)$review['service_rating']) ?></span></b>
                                </p>
                                <p>Produk: <b class="rating-inline"><?= str_repeat('★', (int)$review['product_rating']) ?><span><?= str_repeat('☆', 5 - (int)$review['product_rating']) ?></span></b>
                                    </p>
                                    <?php if ($review['comment']): ?>
                                    <p>
                                        <?= nl2br(e($review['comment'])) ?>
                                    </p>
                                    <?php else: ?>
                                    <p class="muted">Pelanggan tidak menambahkan komentar.</p>
                                    <?php endif; ?>
                                    <small class="muted">
                                        <?= e(date('d-m-Y', strtotime($review['created_at']))) ?>
                                    </small>
                                </article>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                        </main>
                    </body>
                </html>
