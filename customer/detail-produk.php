<?php

require_once __DIR__ . '/../config/config.php';

track_store_visit();

$s = db()->prepare(
"SELECT p.*, c.name category
FROM products p
LEFT JOIN categories c ON c.id = p.category_id
WHERE p.id = ? AND p.status = 'Aktif'"
);

$s->execute([
(int) ($_GET['id'] ?? 0)
]);

$p = $s->fetch();

if (!$p) {
http_response_code(404);
exit('Produk tidak ditemukan.');
}
$ratingSummary = ['average'=>0,'count'=>0];
$productReviews=[];
try {
    $ratingStmt=db()->prepare('SELECT AVG(rating) average,COUNT(*) count FROM product_reviews WHERE product_id=?');
    $ratingStmt->execute([$p['id']]);
    $ratingSummary=$ratingStmt->fetch() ?: $ratingSummary;
    $reviewStmt=db()->prepare('SELECT pr.*,c.name customer_name FROM product_reviews pr JOIN customers c ON c.id=pr.customer_id WHERE pr.product_id=? ORDER BY pr.created_at DESC LIMIT 12');
    $reviewStmt->execute([$p['id']]);
    $productReviews=$reviewStmt->fetchAll();
} catch(Throwable $e) {}
$related=db()->prepare('SELECT id,name,price,promo_price,image,stock,unit FROM products WHERE status="Aktif" AND category_id <=> ? AND id<>? ORDER BY id DESC LIMIT 4');
$related->execute([$p['category_id'],$p['id']]);
$relatedProducts=$related->fetchAll();
$shippingInfo = ['base_fee'=>5000,'base_distance_km'=>3,'extra_fee_per_km'=>1000,'minimum_fee'=>5000,'max_distance_km'=>10];
try { foreach(db()->query('SELECT setting_key,setting_value FROM shipping_settings')->fetchAll() as $shippingSetting) if(array_key_exists($shippingSetting['setting_key'],$shippingInfo)) $shippingInfo[$shippingSetting['setting_key']]=$shippingSetting['setting_value']; } catch(Throwable $e) {}
?>
<!doctype html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>
            <?= e($p['name']) ?> - Agen AYA</title>
            <link rel="stylesheet" href="../assets/css/app.css?v=aya-mobile-fix-20261126">
        <?php if (site_setting('favicon_path') !== ''): ?>
<link rel="icon" href="../<?= e(site_setting('favicon_path')) ?>">
<?php endif; ?>
</head>
        <body>
            <?php include __DIR__ . '/../components/customer_nav.php'; ?>
            <main class="container section">
                <div class="card product-detail-layout">
                    <div class="product-detail-image">
                        <?php if ($p['image']): ?>
                        <img
                        src="<?= e(
                        str_starts_with(
                        $p['image'],
                        'uploads/'
                        )
                        ? '../' . $p['image']
                        : $p['image']
                        ) ?>"
                        alt="<?= e($p['name']) ?>"
                        >
                        <?php else: ?>
                        <span class="product-placeholder">
                            AYA
                        </span>
                        <?php endif; ?>
                    </div>
                    <div class="product-detail-info">
                        <span class="tag">
                            <?= e($p['category'] ?? 'Produk') ?>
                        </span>
                        <h1>
                            <?= e($p['name']) ?>
                        </h1>
                        <div class="price">
                            <?php if (product_price($p) < (float)$p['price']): ?><del class="price-normal"><?= rupiah((float)$p['price']) ?></del><strong class="price-promo"><?= rupiah(product_price($p)) ?></strong><span class="promo-badge">PROMO</span><?php else: ?><?= rupiah((float)$p['price']) ?><?php endif; ?>
                        </div>
                        <p class="detail-description">
                            <?= nl2br(
                            e(
                            $p['description']
                            ?? 'Produk Agen AYA.'
                            )
                            ) ?>
                        </p>
                        <div class="product-service-info">
                            <strong>Informasi Pengiriman</strong>
                            <p>Ambil di Agen tersedia. Pengantaran mengikuti radius maksimum <?= e($shippingInfo['max_distance_km']) ?> km dan tarif yang dihitung pada checkout berdasarkan titik alamat Anda.</p>
                            <small>Tarif dasar <?= rupiah((float)$shippingInfo['base_fee']) ?> untuk <?= e($shippingInfo['base_distance_km']) ?> km · tambahan <?= rupiah((float)$shippingInfo['extra_fee_per_km']) ?>/km.</small>
                        </div>
                        <div class="product-detail-stock">
                        <p>
                            Stok:
                            <b>
                                <?= $p['stock'] ?>
                                <?= e($p['unit']) ?>
                            </b>
                        </p>
                        </div>
                        <form
                        class="detail-actions"
                        method="post"
                        action="../api/cart.php"
                        >
                        <input
                        type="hidden"
                        name="action"
                        value="add"
                        >
                        <input
                        type="hidden"
                        name="product_id"
                        value="<?= $p['id'] ?>"
                        >
                        <div
                        class="field"
                        style="max-width:120px"
                        >
                        <label>
                            Jumlah
                        </label>
                        <input
                        type="number"
                        name="qty"
                        min="1"
                        max="<?= $p['stock'] ?>"
                        value="1"
                        >
                    </div>
                    <button
                    class="btn btn-primary"
                    style="margin-top:14px"
                    <?= ($p['stock'] <= 0 ? 'disabled' : '') ?>
                    >
                    Tambah ke Keranjang
                </button>
            </form>
            <?php if ($customer = current_customer()): ?>
            <?php
            $wishCheck = db()->prepare('SELECT id FROM wishlists WHERE customer_id=? AND product_id=?');
            $wishCheck->execute([$customer['id'], $p['id']]);
            $isWishlisted = (bool)$wishCheck->fetch();
            ?>
            <form method="post" action="../api/customer.php" style="margin-top:10px">
                <input type="hidden" name="action" value="toggle_wishlist">
                <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                <?= csrf_field() ?>
                <button class="btn btn-outline" type="submit">
                    <?= $isWishlisted ? 'Hapus dari Wishlist' : '♡ Simpan ke Wishlist' ?>
                </button>
            </form>
            <?php else: ?>
            <p class="muted">
                <a href="login.php">Masuk</a> untuk menyimpan produk ke wishlist.</p>
            <?php endif; ?>
        </div>
    </div>
<section class="product-reviews-section">
    <div class="section-head"><div><h2>Ulasan Produk</h2><p class="muted">Rating dari pelanggan yang menyelesaikan pesanan.</p></div><div class="product-review-summary"><strong><?= number_format((float)$ratingSummary['average'],1) ?></strong><span>★</span><small><?= (int)$ratingSummary['count'] ?> ulasan</small></div></div>
    <?php if($productReviews):?><div class="product-review-grid"><?php foreach($productReviews as $review):?><article class="review-card"><div class="review-card-top"><strong><?= e($review['customer_name']) ?></strong><span class="rating-inline"><?= str_repeat('★',(int)$review['rating']) ?><span><?= str_repeat('☆',5-(int)$review['rating']) ?></span></span></div><small class="muted"><?= e(date('d M Y',strtotime($review['created_at']))) ?></small><?php if($review['comment']):?><p><?= nl2br(e($review['comment'])) ?></p><?php endif;?></article><?php endforeach;?></div><?php else:?><div class="catalog-empty"><p>Belum ada ulasan. Ulasan produk akan ditampilkan setelah pelanggan menyelesaikan pesanan dan memberi penilaian.</p></div><?php endif;?>
</section>
<?php if($relatedProducts):?><section class="related-products"><div class="section-head"><div><h2>Produk Terkait</h2><p class="muted">Produk lain yang mungkin Anda butuhkan.</p></div></div><div class="product-grid"><?php foreach($relatedProducts as $related):?><article class="product-card"><a class="product-img" href="detail-produk.php?id=<?= (int)$related['id'] ?>"><?php if($related['image']):?><img src="<?= e(str_starts_with($related['image'],'uploads/')?'../'.$related['image']:$related['image']) ?>" alt="<?= e($related['name']) ?>" loading="lazy"><?php else:?><span class="product-placeholder">AYA</span><?php endif;?></a><div class="product-body"><h3><a href="detail-produk.php?id=<?= (int)$related['id'] ?>"><?= e($related['name']) ?></a></h3><div class="price"><?= rupiah(product_price($related)) ?></div><a class="btn btn-outline btn-sm" href="detail-produk.php?id=<?= (int)$related['id'] ?>">Lihat Detail</a></div></article><?php endforeach;?></div></section><?php endif;?>
</main>
<?php include __DIR__.'/../components/customer_footer.php'; ?>
</body>
</html>
