<?php

require_once __DIR__ . '/../config/config.php';
track_store_visit();

$categories = db()->query('SELECT * FROM categories ORDER BY name')->fetchAll();
$search = trim((string) ($_GET['q'] ?? ''));
$category = trim((string) ($_GET['category'] ?? ''));
$minimumPrice = $_GET['min'] ?? '';
$maximumPrice = $_GET['max'] ?? '';
$sort = $_GET['sort'] ?? 'newest';

$query = "SELECT p.*, c.name category
          FROM products p
          LEFT JOIN categories c ON c.id = p.category_id
          WHERE p.status = 'Aktif'";
$params = [];

if ($search !== '') {
    $query .= ' AND (p.name LIKE ? OR p.description LIKE ?)';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}

if ($category !== '') {
    $query .= ' AND c.name = ?';
    $params[] = $category;
}

if ($minimumPrice !== '' && is_numeric($minimumPrice)) {
    $query .= ' AND (CASE WHEN p.promo_price > 0 AND p.promo_price < p.price THEN p.promo_price ELSE p.price END) >= ?';
    $params[] = (float) $minimumPrice;
}

if ($maximumPrice !== '' && is_numeric($maximumPrice)) {
    $query .= ' AND (CASE WHEN p.promo_price > 0 AND p.promo_price < p.price THEN p.promo_price ELSE p.price END) <= ?';
    $params[] = (float) $maximumPrice;
}

$orderOptions = [
    'newest' => 'p.id DESC',
    'price_low' => '(CASE WHEN p.promo_price > 0 AND p.promo_price < p.price THEN p.promo_price ELSE p.price END) ASC',
    'price_high' => '(CASE WHEN p.promo_price > 0 AND p.promo_price < p.price THEN p.promo_price ELSE p.price END) DESC',
    'name' => 'p.name ASC',
    'stock' => 'p.stock DESC',
];
$query .= ' ORDER BY ' . ($orderOptions[$sort] ?? $orderOptions['newest']);

$productQuery = db()->prepare($query);
$productQuery->execute($params);
$products = $productQuery->fetchAll();

$ratings = [];
$wishlisted = [];

try {
    $ratingRows = db()->query(
        'SELECT product_id, AVG(rating) average, COUNT(*) total
         FROM product_reviews
         GROUP BY product_id'
    )->fetchAll();

    foreach ($ratingRows as $ratingRow) {
        $ratings[(int) $ratingRow['product_id']] = $ratingRow;
    }
} catch (Throwable $e) {
    // Katalog tetap dapat dibuka jika migrasi ulasan belum dijalankan.
}

$customer = current_customer();

if ($customer) {
    try {
        $wishlistQuery = db()->prepare('SELECT product_id FROM wishlists WHERE customer_id = ?');
        $wishlistQuery->execute([$customer['id']]);
        $wishlisted = array_map('intval', $wishlistQuery->fetchAll(PDO::FETCH_COLUMN));
    } catch (Throwable $e) {
        // Wishlist ditampilkan kosong apabila tabel belum tersedia.
    }
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Katalog Produk - Agen AYA</title>
    <link rel="stylesheet" href="../assets/css/app.css?v=aya-mobile-fix-20261126">
    <?php if (site_setting('favicon_path') !== ''): ?>
        <link rel="icon" href="../<?= e(site_setting('favicon_path')) ?>">
    <?php endif; ?>
</head>
<body>
    <?php include __DIR__ . '/../components/customer_nav.php'; ?>

    <main class="container catalog-page">
        <section class="catalog-heading">
            <span class="eyebrow">AYA MARKETPLACE</span>
            <h1>Belanja Kebutuhan Harian</h1>
            <p class="muted">Temukan gas LPG dan air mineral dengan cepat, mudah, dan nyaman.</p>
        </section>

        <nav class="catalog-category-chips" aria-label="Kategori produk">
            <a class="<?= $category === '' ? 'active' : '' ?>" href="produk.php">Semua</a>
            <?php foreach ($categories as $categoryItem): ?>
                <a
                    class="<?= $category === $categoryItem['name'] ? 'active' : '' ?>"
                    href="produk.php?category=<?= urlencode($categoryItem['name']) ?>"
                >
                    <?= e($categoryItem['name']) ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <form class="catalog-filter-card" method="get">
            <div class="field catalog-search-field">
                <label for="catalogQuery">Pencarian produk</label>
                <input id="catalogQuery" name="q" value="<?= e($search) ?>" placeholder="Contoh: LPG 3 kg, Aqua galon">
            </div>
            <div class="field">
                <label for="catalogCategory">Kategori</label>
                <select id="catalogCategory" name="category">
                    <option value="">Semua kategori</option>
                    <?php foreach ($categories as $categoryItem): ?>
                        <option value="<?= e($categoryItem['name']) ?>" <?= $category === $categoryItem['name'] ? 'selected' : '' ?>>
                            <?= e($categoryItem['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="minimumPrice">Harga minimum</label>
                <input id="minimumPrice" name="min" type="number" min="0" value="<?= e((string) $minimumPrice) ?>" placeholder="Rp 0">
            </div>
            <div class="field">
                <label for="maximumPrice">Harga maksimum</label>
                <input id="maximumPrice" name="max" type="number" min="0" value="<?= e((string) $maximumPrice) ?>" placeholder="Tanpa batas">
            </div>
            <div class="field">
                <label for="catalogSort">Urutkan</label>
                <select id="catalogSort" name="sort">
                    <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Produk terbaru</option>
                    <option value="price_low" <?= $sort === 'price_low' ? 'selected' : '' ?>>Harga termurah</option>
                    <option value="price_high" <?= $sort === 'price_high' ? 'selected' : '' ?>>Harga termahal</option>
                    <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Nama A–Z</option>
                    <option value="stock" <?= $sort === 'stock' ? 'selected' : '' ?>>Stok tersedia</option>
                </select>
            </div>
            <button class="btn btn-primary" type="submit">Terapkan Filter</button>
            <a class="btn btn-outline" href="produk.php">Reset</a>
        </form>

        <div class="catalog-results-heading">
            <span><?= count($products) ?> produk ditemukan</span>
            <span class="muted">Produk aktif dan stok diperbarui oleh Admin</span>
        </div>

        <div class="product-grid catalog-products">
            <?php foreach ($products as $product): ?>
                <?php
                $rating = $ratings[(int) $product['id']] ?? null;
                $isWishlisted = in_array((int) $product['id'], $wishlisted, true);
                ?>
                <article class="product-card aya-product-card">
                    <a class="product-img" href="detail-produk.php?id=<?= (int) $product['id'] ?>">
                        <?php if ($product['image']): ?>
                            <img
                                src="<?= e(str_starts_with($product['image'], 'uploads/') ? '../' . $product['image'] : $product['image']) ?>"
                                alt="<?= e($product['name']) ?>"
                                loading="lazy"
                            >
                        <?php else: ?>
                            <span class="product-placeholder">AYA</span>
                        <?php endif; ?>
                    </a>

                    <?php if ($customer): ?>
                        <form class="product-wishlist" method="post" action="../api/customer.php">
                            <input type="hidden" name="action" value="toggle_wishlist">
                            <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                            <input type="hidden" name="return_to" value="produk.php">
                            <?= csrf_field() ?>
                            <button
                                type="submit"
                                class="<?= $isWishlisted ? 'saved' : '' ?>"
                                aria-label="<?= $isWishlisted ? 'Hapus dari wishlist' : 'Simpan ke wishlist' ?>"
                                title="Wishlist"
                            >
                                <?= $isWishlisted ? '♥' : '♡' ?>
                            </button>
                        </form>
                    <?php endif; ?>

                    <div class="product-body">
                        <span class="tag"><?= e($product['category'] ?? 'Produk') ?></span>
                        <h3>
                            <a href="detail-produk.php?id=<?= (int) $product['id'] ?>">
                                <?= e($product['name']) ?>
                            </a>
                        </h3>

                        <?php if ($rating): ?>
                            <div class="product-rating" title="Rating <?= number_format((float) $rating['average'], 1) ?>/5">
                                <span>★</span> <?= number_format((float) $rating['average'], 1) ?>
                                <small>(<?= (int) $rating['total'] ?>)</small>
                            </div>
                        <?php else: ?>
                            <div class="product-rating muted">Belum ada ulasan</div>
                        <?php endif; ?>

                        <div class="price product-price-display">
                            <?php if (product_price($product) < (float) $product['price']): ?>
                                <del><?= rupiah((float) $product['price']) ?></del>
                                <strong><?= rupiah(product_price($product)) ?></strong>
                                <span class="promo-badge">PROMO</span>
                            <?php else: ?>
                                <?= rupiah((float) $product['price']) ?>
                            <?php endif; ?>
                        </div>
                        <div class="product-stock-line">
                            <span class="stock-pill <?= (int) $product['stock'] <= 0 ? 'out' : ((int) $product['stock'] <= 5 ? 'low' : '') ?>">
                                <?= (int) $product['stock'] > 0 ? 'Stok tersedia' : 'Stok habis' ?>
                            </span>
                            <small><?= (int) $product['stock'] ?> <?= e($product['unit']) ?></small>
                        </div>

                        <div class="product-card-actions">
                            <a class="btn btn-outline btn-sm" href="detail-produk.php?id=<?= (int) $product['id'] ?>">Detail</a>
                            <form method="post" action="../api/cart.php">
                                <input type="hidden" name="action" value="add">
                                <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                                <input type="hidden" name="qty" value="1">
                                <button class="btn btn-primary btn-sm" <?= (int) $product['stock'] <= 0 ? 'disabled' : '' ?>>
                                    <?= (int) $product['stock'] > 0 ? 'Tambah' : 'Habis' ?>
                                </button>
                            </form>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <?php if (!$products): ?>
            <div class="catalog-empty">
                <h2>Produk tidak ditemukan</h2>
                <p>Coba ubah kata pencarian, kategori, atau rentang harga.</p>
                <a class="btn btn-primary" href="produk.php">Tampilkan semua produk</a>
            </div>
        <?php endif; ?>
    </main>

    <?php include __DIR__ . '/../components/customer_footer.php'; ?>
</body>
</html>
