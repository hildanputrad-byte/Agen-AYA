<?php

require_once __DIR__ . '/../config/config.php';

track_store_visit();

$promos = db()
->query(
"SELECT *
FROM promotions
WHERE status='Aktif'
ORDER BY id DESC"
)
->fetchAll();

$products = db()
->query(
"SELECT p.*, c.name category
FROM products p
LEFT JOIN categories c ON c.id=p.category_id
WHERE p.status='Aktif'
ORDER BY p.id DESC
LIMIT 8"
)
->fetchAll();

$categories = db()->query('SELECT * FROM categories ORDER BY name')->fetchAll();
$bestProducts = db()->query("SELECT p.*,c.name category,COALESCE(SUM(CASE WHEN o.payment_status='Dibayar' THEN oi.quantity ELSE 0 END),0) sold FROM products p LEFT JOIN categories c ON c.id=p.category_id LEFT JOIN order_items oi ON oi.product_id=p.id LEFT JOIN orders o ON o.id=oi.order_id AND o.payment_status='Dibayar' AND o.order_status<>'Dibatalkan' WHERE p.status='Aktif' GROUP BY p.id ORDER BY sold DESC,p.id DESC LIMIT 8")->fetchAll();
$reviewsPreview = [];
try {$reviewsPreview = db()->query("SELECT cr.*,c.name customer_name,o.order_number FROM customer_reviews cr JOIN customers c ON c.id=cr.customer_id JOIN orders o ON o.id=cr.order_id ORDER BY cr.created_at DESC LIMIT 3")->fetchAll();} catch(Throwable $e) {}
$flash = take_flash();

?>
<!doctype html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta
        name="viewport"
        content="width=device-width,initial-scale=1"
        >
        <title>Beranda - Agen AYA</title>
        <link
        rel="stylesheet"
        href="../assets/css/app.css?v=aya-mobile-fix-20261126"
        >
        <!-- Panggil CDN Font Awesome untuk ikon menu -->
        <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"
        >
    <?php if (site_setting('favicon_path') !== ''): ?>
<link rel="icon" href="../<?= e(site_setting('favicon_path')) ?>">
<?php endif; ?>
</head>
    <body>
        <?php include __DIR__ . '/../components/customer_nav.php'; ?>
        <main>
            <div class="mobile-home-search">
                <a href="produk.php" aria-label="Cari produk">
                    <span aria-hidden="true">⌕</span>
                    <span>Cari gas LPG, air mineral, dan kebutuhan lainnya...</span>
                </a>
            </div>
            <nav class="mobile-shop-shortcuts" aria-label="Pintasan belanja">
                <a href="index.php">
                    <span class="shortcut-icon" aria-hidden="true">
                        <i class="fa-solid fa-house">
                        </i>
                    </span>
                    <span>Beranda</span>
                </a>
                <a href="produk.php">
                    <span class="shortcut-icon" aria-hidden="true">
                        <i class="fa-solid fa-cart-flatbed-suitcase">
                        </i>
                    </span>
                    <span>Katalog</span>
                </a>
                <a href="promo.php">
                    <span class="shortcut-icon" aria-hidden="true"><i class="fa-solid fa-tag"></i></span>
                    <span>Promo</span>
                </a>
                <a href="<?= current_customer()?'riwayat-pesanan.php':'login.php' ?>">
                    <span class="shortcut-icon" aria-hidden="true"><i class="fa-solid fa-receipt"></i></span>
                    <span>Pesanan</span>
                </a>
                <a href="faq.php">
                    <span class="shortcut-icon" aria-hidden="true"><i class="fa-solid fa-circle-question"></i></span>
                    <span>Bantuan</span>
                </a>
            </nav>
            <section class="hero">
                <div class="container hero-grid">
                    <div class="hero-slider">
                        <?php $first = $promos[0] ?? null; ?>
                        <img
                        id="heroImage"
                        src="<?= e(
                        $first
                        ? '../' . $first['image']
                        : '../assets/images/promo1.png'
                        ) ?>"
                        alt="Promo Agen AYA"
                        >
                        <div class="hero-copy">
                            <span
                            class="eyebrow"
                            style="color:#baf3c9"
                            >
                            AGEN LPG & KEBUTUHAN HARIAN
                        </span>
                        <h1 id="heroTitle">
                            <?= e(
                            $first['title']
                            ?? 'Belanja kebutuhan rumah tangga lebih mudah'
                            ) ?>
                        </h1>
                        <p id="heroDesc">
                            <?= e(
                            $first['description']
                            ?? 'Pesan gas LPG dan kebutuhan harian dari Agen AYA.'
                            ) ?>
                        </p>
                        <a
                        class="btn btn-primary"
                        href="produk.php"
                        >
                        Belanja Sekarang
                    </a>
                </div>
                <div class="hero-dots">
                    <?php foreach ($promos as $i => $p): ?>
                    <span
                    class="dot <?= !$i ? 'active' : '' ?>"
                    >
                </span>
                <?php endforeach; ?>
            </div>
        </div>
        <aside class="promo-side">
            <h3>
                Promo & Info
            </h3>
            <?php foreach (array_slice($promos, 0, 4) as $p): ?>
            <div class="promo-mini">
                <img
                src="<?= e('../' . $p['image']) ?>"
                alt=""
                >
                <div>
                    <b>
                        <?= e($p['title']) ?>
                    </b>
                    <div
                    class="muted"
                    style="font-size:12px"
                    >
                    <?= e($p['description']) ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </aside>
</div>
</section>
<section class="section aya-category-section"><div class="container"><div class="section-head"><div><span class="eyebrow">BELANJA BERDASARKAN KATEGORI</span><h2>Produk kebutuhan harian</h2><p class="muted">Pilih kategori untuk menemukan barang yang Anda cari.</p></div><a class="btn btn-outline" href="produk.php">Semua Produk</a></div><div class="aya-category-grid"><?php foreach($categories as $category):?><a class="aya-category-tile" href="produk.php?category=<?= urlencode($category['name']) ?>"><span class="aya-category-symbol"><?= stripos($category['name'],'gas')!==false?'♨':'◉' ?></span><strong><?= e($category['name']) ?></strong><small>Jelajahi kategori →</small></a><?php endforeach;?></div></div></section>
<section class="section aya-best-section"><div class="container"><div class="section-head"><div><span class="eyebrow">PILIHAN PELANGGAN</span><h2>Produk Terlaris</h2><p class="muted">Produk yang banyak dibeli pelanggan Agen AYA.</p></div><a class="btn btn-outline" href="produk.php">Lihat Semua</a></div><div class="product-grid"><?php foreach($bestProducts as $bp):?><article class="product-card"><a class="product-img" href="detail-produk.php?id=<?= (int)$bp['id'] ?>"><?php if($bp['image']):?><img src="<?= e(str_starts_with($bp['image'],'uploads/')?'../'.$bp['image']:$bp['image']) ?>" alt="<?= e($bp['name']) ?>" loading="lazy"><?php else:?><span class="product-placeholder">AYA</span><?php endif;?></a><div class="product-body"><span class="tag"><?= e($bp['category']??'Produk') ?></span><h3><a href="detail-produk.php?id=<?= (int)$bp['id'] ?>"><?= e($bp['name']) ?></a></h3><div class="price"><?php if(product_price($bp)<(float)$bp['price']):?><del class="price-normal"><?= rupiah((float)$bp['price']) ?></del><strong class="price-promo"><?= rupiah(product_price($bp)) ?></strong><span class="promo-badge">PROMO</span><?php else:?><?= rupiah((float)$bp['price']) ?><?php endif;?></div><small class="muted"><?= (int)$bp['sold'] ?> terjual</small><a class="btn btn-outline btn-sm" href="detail-produk.php?id=<?= (int)$bp['id'] ?>">Lihat Produk</a></div></article><?php endforeach;?></div></div></section>
<?php if ($promos): ?><section class="section aya-promo-section"><div class="container"><div class="section-head"><div><span class="eyebrow">PROMO SPESIAL</span><h2>Penawaran terbaru</h2><p class="muted">Lihat informasi promo yang sedang tersedia di Agen AYA.</p></div><a class="btn btn-outline" href="promo.php">Semua Promo</a></div><div class="aya-promo-grid"><?php foreach(array_slice($promos,0,3) as $promo):?><a class="aya-promo-card" href="promo.php"><?php if($promo['image']):?><img src="<?= e('../'.$promo['image']) ?>" alt="<?= e($promo['title']) ?>" loading="lazy"><?php endif;?><div><strong><?= e($promo['title']) ?></strong><p><?= e($promo['description']) ?></p></div></a><?php endforeach;?></div></div></section><?php endif; ?>
<section class="section">
    <div class="container">
        <div class="section-head">
            <div>
                <span class="eyebrow">
                    KATALOG
                </span>
                <h2>
                    Rekomendasi Produk
                </h2>
                <p class="muted">
                    Produk kebutuhan harian yang tersedia di Agen AYA.
                </p>
            </div>
            <a
            class="btn btn-outline"
            href="produk.php"
            >
            Lihat Semua
        </a>
    </div>
    <div class="product-grid">
        <?php foreach ($products as $p): ?>
        <article class="product-card">
            <a
            class="product-img"
            href="detail-produk.php?id=<?= $p['id'] ?>"
            >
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
        </a>
        <div class="product-body">
            <span class="tag">
                <?= e($p['category'] ?? 'Produk') ?>
            </span>
            <h3>
                <?= e($p['name']) ?>
            </h3>
            <div class="price">
                <?php if(product_price($p)<(float)$p['price']):?><del class="price-normal"><?= rupiah((float)$p['price']) ?></del><strong class="price-promo"><?= rupiah(product_price($p)) ?></strong><span class="promo-badge">PROMO</span><?php else:?><?= rupiah((float)$p['price']) ?><?php endif;?>
            </div>
            <div
            class="muted"
            style="font-size:12px"
            >
            Stok
            <?= e((string) $p['stock']) ?>
            <?= e($p['unit']) ?>
        </div>
    </div>
</article>
<?php endforeach; ?>
</div>
</div>
</section>
<section class="section aya-benefits"><div class="container"><div class="section-head"><div><span class="eyebrow">LAYANAN AGEN AYA</span><h2>Belanja lebih praktis dan terpercaya</h2></div></div><div class="aya-category-grid"><article class="aya-category-tile"><span class="aya-category-symbol">✓</span><strong>Produk Terjamin</strong><small>Informasi produk dan stok jelas</small></article><article class="aya-category-tile"><span class="aya-category-symbol">↗</span><strong>Pengiriman Terukur</strong><small>Ongkir dihitung sesuai jarak layanan</small></article><article class="aya-category-tile"><span class="aya-category-symbol">⌁</span><strong>Pemesanan Mudah</strong><small>Checkout dan riwayat pesanan tersedia</small></article><article class="aya-category-tile"><span class="aya-category-symbol">◎</span><strong>Customer Support</strong><small>Informasi bantuan dan kontak toko</small></article></div></div></section>
<section
id="tentang"
class="section"
>
<div class="container about-grid">
    <div>
        <span class="eyebrow">
            TENTANG KAMI
        </span>
        <h2>
            Agen AYA, teman belanja kebutuhan harian
        </h2>
        <p class="muted">
            <?= e(site_setting(
                'site_description',
                'Kami menyediakan gas LPG dan air mineral dengan proses pemesanan yang praktis.'
            )) ?>
        </p>
        <a class="btn btn-outline" href="tentang.php">Selengkapnya Tentang Kami</a>
    </div>
    <div class="info-card">
        <h3>
            Kenapa belanja di Agen AYA?
        </h3>
        <p>
            ✓ Katalog produk jelas dan mudah dicari
        </p>
        <p>
            ✓ Pesanan tercatat untuk diproses admin
        </p>
        <p>
            ✓ Pilihan pembayaran Transfer BCA, QRIS BCA, atau Tunai
        </p>
    </div>
</div>
</section>
<section class="section aya-testimonials"><div class="container"><div class="section-head"><div><span class="eyebrow">CERITA PELANGGAN</span><h2>Ulasan dari pelanggan Agen AYA</h2><p class="muted">Pengalaman belanja dan pelayanan yang dibagikan pelanggan.</p></div><a href="testimoni.php" class="btn btn-outline">Semua Ulasan</a></div><div class="aya-testimonial-grid"><?php foreach($reviewsPreview as $review):?><article class="aya-testimonial-card"><div class="rating-inline"><?= str_repeat('★',max(1,(int)round(((int)$review['service_rating']+(int)$review['product_rating'])/2))) ?><span><?= str_repeat('☆',5-max(1,(int)round(((int)$review['service_rating']+(int)$review['product_rating'])/2))) ?></span></div><p><?= e($review['comment']?:'Terima kasih telah berbelanja di Agen AYA.') ?></p><strong><?= e($review['customer_name']) ?></strong><small>Pesanan <?= e($review['order_number']) ?></small></article><?php endforeach;?><?php if(!$reviewsPreview):?><div class="info-card"><p class="muted">Ulasan pelanggan akan tampil di sini setelah transaksi selesai dan pelanggan memberikan penilaian.</p></div><?php endif;?></div></div></section>
<section
id="kontak"
class="section"
>
<div class="container contact-grid">
    <div>
        <span class="eyebrow">
            KONTAK TOKO
        </span>
        <h2>
            Hubungi Agen AYA
        </h2>
        <p class="muted">
            Silakan hubungi toko untuk informasi stok,
            pengantaran, dan pemesanan.
        </p>
    </div>
    <div class="info-card">
        <div class="contact-item">
            <b>
                WhatsApp
            </b>
            <div>
                <?= e(site_setting('contact_phone', '0856-9727-5247')) ?>
            </div>
        </div>
        <div class="contact-item">
            <b>Email</b>
            <div>
                <?= e(site_setting('contact_email', 'Email belum tersedia')) ?>
            </div>
        </div>
        <div class="contact-item">
            <b>
                Alamat
            </b>
            <div>
                <?= e(site_setting(
                    'contact_address',
                    'Jl. Pramuka Raya, Pancoran Mas, Kota Depok, Jawa Barat'
                )) ?>
            </div>
        </div>
        <div class="store-map">
            <iframe
            src="<?= e(site_setting(
                'contact_map_url',
                'https://www.google.com/maps?q=Jl.+Pramuka+Raya,+Pancoran+Mas,+Kota+Depok,+Jawa+Barat&output=embed'
            )) ?>"
            title="Lokasi Agen AYA"
            loading="lazy"
            referrerpolicy="no-referrer-when-downgrade"
            >
        </iframe>
    </div>
    <div class="contact-item">
        <b>
            Jam Operasional
        </b>
        <div>
            Senin–Sabtu, 08.00–20.00
        </div>
    </div>
</div>
</div>
</section>
</main>
<?php include __DIR__ . '/../components/customer_footer.php'; ?>
<script>
    const promos = <?= json_encode(
    array_map(
    fn($p) => [
    'title' => $p['title'],
    'description' => $p['description'],
    'image' => '../' . $p['image'],
    ],
    $promos
    ),
    JSON_UNESCAPED_SLASHES
    ) ?>;

    let pi = 0;

    if (promos.length > 1) {
    setInterval(() => {
    pi = (pi + 1) % promos.length;

    heroImage.src = promos[pi].image;
    heroTitle.textContent = promos[pi].title;
    heroDesc.textContent = promos[pi].description;

    document
    .querySelectorAll('.dot')
    .forEach((d, i) =>
    d.classList.toggle(
    'active',
    i === pi
    )
    );
    }, 5000);
    }
</script>
</body>
</html>
