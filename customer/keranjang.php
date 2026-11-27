<?php

require_once __DIR__ . '/../config/config.php';

$cart = $_SESSION['cart'] ?? [];
$items = [];
$total = 0;

if ($cart) {

$in = implode(
',',
array_fill(
0,
count($cart),
'?'
)
);

$s = db()->prepare(
"SELECT p.*, c.name category
FROM products p
LEFT JOIN categories c ON c.id = p.category_id
WHERE p.id IN ($in)"
);

$s->execute(
array_keys($cart)
);

foreach ($s as $p) {

$q = min(
(int) $cart[$p['id']],
(int) $p['stock']
);

$items[] = [
'p' => $p,
'q' => $q,
't' => $q * product_price($p),
];

$total += $q * product_price($p);
}
}

?>
<!doctype html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta
        name="viewport"
        content="width=device-width,initial-scale=1"
        >
        <title>
            Keranjang - Agen AYA
        </title>
        <link
        rel="stylesheet"
        href="../assets/css/app.css?v=aya-mobile-fix-20261126"
        >
    <?php if (site_setting('favicon_path') !== ''): ?>
<link rel="icon" href="../<?= e(site_setting('favicon_path')) ?>">
<?php endif; ?>
</head>
    <body>
        <?php include __DIR__ . '/../components/customer_nav.php'; ?>
        <main class="container section">
            <div class="section-head cart-page-title">
                <div>
                    <span class="eyebrow">PESANAN</span>
                    <h1>Keranjang Belanja</h1>
                </div>
            </div>
            <?php if (!$items): ?>
            <div class="card cart-empty-state">
                <div class="cart-empty-icon" aria-hidden="true">🛒</div>
                <h2>Keranjang masih kosong</h2>
                <p>Yuk, pilih produk kebutuhan harian dari Agen AYA.</p>
                <a class="btn btn-primary" href="produk.php">Mulai Belanja</a>
            </div>
            <?php else: ?>
            <div class="cart-layout">
                <form
                class="card cart-products"
                method="post"
                action="../api/cart.php"
                >
                <div class="cart-store-heading">
                    <span class="store-dot" aria-hidden="true">✓</span>
                    <span>Agen AYA</span>
                </div>
                <input
                type="hidden"
                name="action"
                value="update"
                >
                <?php foreach ($items as $i): ?>
                <?php $p = $i['p']; ?>
                <div class="cart-item">
                    <div class="cart-item-image">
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
                        alt=""
                        >
                        <?php else: ?>
                        <span
                        style="font-size:20px;font-weight:900"
                        >
                        AYA
                    </span>
                    <?php endif; ?>
                </div>
                <div class="cart-item-info">
                    <a
                    class="cart-item-name"
                    href="detail-produk.php?id=<?= (int) $p['id'] ?>"
                    >
                    <?= e($p['name']) ?>
                </a>
                <div class="cart-item-price">
                    <?php if(product_price($p)<(float)$p['price']):?><del class="price-normal"><?= rupiah((float)$p['price']) ?></del><strong class="price-promo"><?= rupiah(product_price($p)) ?></strong><?php else:?><?= rupiah((float)$p['price']) ?><?php endif;?>
                </div>
                <div class="cart-item-unit">
                    per <?= e($p['unit']) ?>
                </div>
                <div class="cart-item-stock">
                    Stok tersedia: <?= (int) $p['stock'] ?>
                    <?= e($p['unit']) ?>
                </div>
            </div>
            <div class="cart-item-controls">
                <input
                type="number"
                name="qtys[<?= $p['id'] ?>]"
                value="<?= $i['q'] ?>"
                min="0"
                max="<?= $p['stock'] ?>"
                >
                <b class="cart-line-total">
                    <?= rupiah($i['t']) ?>
                </b>
                <button
                type="submit"
                class="cart-item-remove"
                name="remove_id"
                value="<?= (int) $p['id'] ?>"
                formnovalidate
                onclick="return confirm('Hapus produk ini dari keranjang?')"
                aria-label="Hapus <?= e($p['name']) ?> dari keranjang"
                >
                Hapus
            </button>
        </div>
    </div>
    <?php endforeach; ?>
    <div class="cart-update-row">
        <button class="btn btn-outline">
            Perbarui Keranjang
        </button>
    </div>
</form>
<aside class="cart-summary">
    <h2>Ringkasan Belanja</h2>
    <div class="summary-row">
        <span>
            Total item
        </span>
        <b>
            <?= array_sum(
            array_column(
            $items,
            'q'
            )
            ) ?>
        </b>
    </div>
    <div class="summary-total">
        <span>
            Total
        </span>
        <b>
            <?= rupiah($total) ?>
        </b>
    </div>
    <div class="cart-summary-note">
        <span aria-hidden="true">✓</span>
        <span>Periksa jumlah dan produk sebelum melanjutkan ke checkout.</span>
    </div>
    <a
    class="btn btn-primary"
    href="checkout.php"
    >
    Lanjut ke Checkout
</a>
<a class="cart-continue-link" href="produk.php">
    ← Lanjut Belanja
</a>
</aside>
</div>
<?php endif; ?>
</main>
</body>
</html>
