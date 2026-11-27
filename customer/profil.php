<?php

require_once __DIR__ . '/../config/config.php';

$customer = require_customer();

$tab = $_GET['tab'] ?? 'akun';

$allowedTabs = [
'akun',
'pesanan',
'riwayat',
'alamat',
'notifikasi',
'sering-dibeli',
'wishlist',
'bantuan',
'voucher',
'ulasan',
'pengaturan',
];

if (!in_array($tab, $allowedTabs, true)) {
$tab = 'akun';
}

$pdo = db();

if (!empty($customer['phone'])) {
$s = $pdo->prepare(
'UPDATE orders
SET customer_id=?
WHERE customer_id IS NULL
AND customer_phone=?'
);

$s->execute([
$customer['id'],
normalize_phone($customer['phone']),
]);
}

$s = $pdo->prepare(
'SELECT *
FROM customers
WHERE id=?
LIMIT 1'
);

$s->execute([$customer['id']]);

$customer = $s->fetch() ?: $customer;

$accountStats = ['orders'=>0,'completed'=>0,'wishlist'=>0,'vouchers'=>0];
if ($tab === 'akun') {
    $accountQuery = $pdo->prepare('SELECT COUNT(*) total, SUM(order_status=\'Selesai\') completed FROM orders WHERE customer_id=?');
    $accountQuery->execute([$customer['id']]);
    $accountStats = array_merge($accountStats, $accountQuery->fetch() ?: []);
    try {
        $countQuery = $pdo->prepare('SELECT COUNT(*) FROM wishlists WHERE customer_id=?');
        $countQuery->execute([$customer['id']]);
        $accountStats['wishlist'] = (int)$countQuery->fetchColumn();
        $countQuery = $pdo->prepare('SELECT COUNT(*) FROM claimed_coupons WHERE customer_id=?');
        $countQuery->execute([$customer['id']]);
        $accountStats['vouchers'] = (int)$countQuery->fetchColumn();
    } catch (Throwable $e) {}
    $accountStats['orders'] = (int)($accountStats['total'] ?? 0);
    $accountStats['completed'] = (int)($accountStats['completed'] ?? 0);
}

$flash = take_flash();
$orders = [];
$frequentProducts = [];
$wishlistProducts = [];
$addresses = [];
$claimedVouchers = [];
$myReviews = [];

if (in_array($tab, ['alamat', 'akun'], true)) {
$s = $pdo->prepare('SELECT * FROM customer_addresses WHERE customer_id=? ORDER BY is_default DESC, id DESC');
$s->execute([$customer['id']]);
$addresses = $s->fetchAll();
}

if ($tab === 'pesanan') {
$s = $pdo->prepare(
"SELECT
o.*,
cr.id AS review_id,
cr.service_rating,
cr.product_rating,
cr.comment AS review_comment
FROM orders o
LEFT JOIN customer_reviews cr ON cr.order_id=o.id
WHERE o.customer_id=?
AND o.order_status NOT IN ('Selesai', 'Dibatalkan')
ORDER BY o.id DESC"
);

$s->execute([$customer['id']]);
$orders = $s->fetchAll();
}

if ($tab === 'voucher') {
    $s = $pdo->prepare('SELECT cc.*,c.code,c.description,c.discount_type,c.discount_value,c.min_order,c.end_at FROM claimed_coupons cc JOIN coupons c ON c.id=cc.coupon_id WHERE cc.customer_id=? ORDER BY cc.claimed_at DESC');
    $s->execute([$customer['id']]);
    $claimedVouchers = $s->fetchAll();
}
if ($tab === 'ulasan') {
    $s = $pdo->prepare('SELECT cr.*,o.order_number FROM customer_reviews cr JOIN orders o ON o.id=cr.order_id WHERE cr.customer_id=? ORDER BY cr.created_at DESC');
    $s->execute([$customer['id']]);
    $myReviews = $s->fetchAll();
}
if ($tab === 'wishlist') {
$s = $pdo->prepare(
    'SELECT p.* FROM wishlists w
     INNER JOIN products p ON p.id=w.product_id
     WHERE w.customer_id=? AND p.status="Aktif"
     ORDER BY w.created_at DESC'
);
$s->execute([$customer['id']]);
$wishlistProducts = $s->fetchAll();
}

if ($tab === 'sering-dibeli') {
$s = $pdo->prepare(
'SELECT
p.id,
p.name,
p.price,
p.promo_price,
p.unit,
p.image,
SUM(oi.quantity) AS total_quantity
FROM order_items oi
INNER JOIN orders o ON o.id=oi.order_id
LEFT JOIN products p ON p.id=oi.product_id
WHERE o.customer_id=?
AND o.order_status<>"Dibatalkan"
AND oi.product_id IS NOT NULL
GROUP BY
p.id,
p.name,
p.price,
p.promo_price,
p.unit,
p.image
ORDER BY total_quantity DESC, p.name ASC
LIMIT 6'
);

$s->execute([$customer['id']]);
$frequentProducts = $s->fetchAll();
}
?>
<!doctype html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
        >
        <title>Profil Pelanggan - Agen AYA</title>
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
            <?php if ($flash): ?>
            <div class="flash <?= e($flash['type']) ?>">
                <?= e($flash['message']) ?>
            </div>
            <?php endif; ?>
            <div class="profile-head card">
                <div class="profile-summary">
                    <?php if (!empty($customer['profile_photo'])): ?>
                    <img
                    class="profile-avatar"
                    src="../<?= e($customer['profile_photo']) ?>"
                    alt="Foto profil"
                    >
                    <?php else: ?>
                    <div class="profile-avatar profile-avatar-fallback">
                        <?= e(strtoupper(substr($customer['name'], 0, 1))) ?>
                    </div>
                    <?php endif; ?>
                    <div>
                        <span class="eyebrow">
                            PROFIL PELANGGAN
                        </span>
                        <h1>
                            <?= e($customer['name']) ?>
                        </h1>
                        <p class="muted">
                            @<?= e($customer['username']) ?>
                            ·
                            <?= e($customer['email']) ?>
                        </p>
                    </div>
                </div>
            </div>
            <div class="profile-layout">
                <aside class="profile-menu card">
                    <a
                    class="<?= $tab === 'akun' ? 'active' : '' ?>"
                    href="profil.php?tab=akun"
                    >
                    Dashboard Profil
                </a>
                <a
                class="<?= $tab === 'notifikasi' ? 'active' : '' ?>"
                href="profil.php?tab=notifikasi"
                >
                Preferensi Notifikasi
            </a>
            <a
            class="<?= $tab === 'pesanan' ? 'active' : '' ?>"
                href="profil.php?tab=pesanan"
                >
                Pesanan Saya
            </a>
            <a
            class="<?= $tab === 'riwayat' ? 'active' : '' ?>"
            href="riwayat-pesanan.php"
            >
            Riwayat Pesanan
        </a>
        <a
        class="<?= $tab === 'alamat' ? 'active' : '' ?>"
        href="profil.php?tab=alamat"
        >
        Daftar Alamat
    </a>
    <a
class="<?= $tab === 'wishlist' ? 'active' : '' ?>"
href="profil.php?tab=wishlist"
>
Wishlist Saya
</a>
<a
    class="<?= $tab === 'sering-dibeli' ? 'active' : '' ?>"
    href="profil.php?tab=sering-dibeli"
    >
    Sering Dibeli
</a>
<a class="<?= $tab === 'voucher' ? 'active' : '' ?>" href="profil.php?tab=voucher">Voucher Saya</a>
<a class="<?= $tab === 'ulasan' ? 'active' : '' ?>" href="profil.php?tab=ulasan">Ulasan Saya</a>
<a class="<?= $tab === 'pengaturan' ? 'active' : '' ?>" href="profil.php?tab=pengaturan">Pengaturan Akun</a>
<a
class="<?= $tab === 'bantuan' ? 'active' : '' ?>"
href="profil.php?tab=bantuan"
>
Pusat Bantuan
</a>
<a href="logout.php">
    Keluar
</a>
</aside>
<section class="profile-content">
    <?php if ($tab === 'akun'): ?>
    <section class="profile-summary-grid" aria-label="Ringkasan aktivitas pelanggan">
        <article class="profile-summary-card"><small>Total Pesanan</small><strong><?= number_format($accountStats['orders'],0,',','.') ?></strong><span>Semua transaksi</span></article>
        <article class="profile-summary-card"><small>Pesanan Selesai</small><strong><?= number_format($accountStats['completed'],0,',','.') ?></strong><span>Transaksi selesai</span></article>
        <article class="profile-summary-card"><small>Wishlist</small><strong><?= number_format($accountStats['wishlist'],0,',','.') ?></strong><span>Produk tersimpan</span></article>
        <article class="profile-summary-card"><small>Voucher</small><strong><?= number_format($accountStats['vouchers'],0,',','.') ?></strong><span>Voucher diklaim</span></article>
    </section>
    <div class="card">
        <div class="section-head">
            <div>
                <span class="eyebrow">
                    AKUN
                </span>
                <h2>
                    Edit Profil
                </h2>
                <p class="muted">
                    Lengkapi data agar proses pemesanan lebih mudah.
                </p>
            </div>
        </div>
        <form
        method="post"
        action="../api/customer-profile.php"
        enctype="multipart/form-data"
        >
        <input
        type="hidden"
        name="action"
        value="update_profile"
        >
        <?= csrf_field() ?>
        <div class="form-grid">
            <div class="field">
                <label for="name">
                    Nama Lengkap
                </label>
                <input
                id="name"
                name="name"
                value="<?= e($customer['name']) ?>"
                required
                >
            </div>
            <div class="field">
                <label for="email">
                    Email
                </label>
                <input
                id="email"
                type="email"
                name="email"
                value="<?= e($customer['email']) ?>"
                required
                >
            </div>
            <div class="field">
                <label for="username">
                    Username
                </label>
                <input
                id="username"
                name="username"
                value="<?= e($customer['username']) ?>"
                required
                >
            </div>
            <div class="field">
                <label for="phone">
                    Nomor WhatsApp
                </label>
                <input
                id="phone"
                name="phone"
                value="<?= e($customer['phone'] ?? '') ?>"
                placeholder="Contoh: 081234567890"
                >
            </div>
            <div class="field full">
                <label for="address">
                    Alamat
                </label>
                <textarea
                id="address"
                name="address"
                rows="4"
                placeholder="Alamat untuk kebutuhan pengantaran"
                >
                <?= e($customer['address'] ?? '') ?>
            </textarea>
        </div>
        <div class="field">
            <label for="profile_photo">
                Foto Profil
            </label>
            <input
            id="profile_photo"
            type="file"
            name="profile_photo"
            accept="image/jpeg,image/png,image/webp"
            >
        </div>
    </div>
    <button
    type="submit"
    class="btn btn-primary"
    style="margin-top:16px"
    >
    Simpan Profil
</button>
</form>
</div>
<div
class="card"
style="margin-top:20px"
>
<h2>
    Informasi Akun
</h2>
<p class="muted">
    Gunakan menu "Lupa kata sandi?" pada halaman login jika
    Anda ingin mengganti password.
</p>
<a
class="btn btn-outline"
href="lupa-password.php"
>
Ubah Password
</a>
</div>
<?php elseif ($tab === 'notifikasi' || $tab === 'pengaturan'): ?>
<div class="card">
    <span class="eyebrow">PREFERENSI AKUN</span>
    <h2>Pengaturan Notifikasi</h2>
    <p class="muted">
        Pilih saluran yang Anda izinkan untuk menerima informasi terkait akun dan pesanan.
        Pengaturan ini menyimpan preferensi Anda; pengiriman pesan otomatis memerlukan
        layanan notifikasi yang akan dikonfigurasi terpisah.
    </p>

    <form method="post" action="../api/customer-profile.php">
        <input type="hidden" name="action" value="save_notification_preferences">
        <?= csrf_field() ?>

        <div class="field">
            <label>
                <input
                    type="checkbox"
                    name="email_notifications"
                    value="1"
                    <?= !empty($customer['email_notifications']) ? 'checked' : '' ?>
                >
                Notifikasi melalui Email
            </label>
            <small class="form-help">
                Preferensi menerima informasi melalui alamat email akun.
            </small>
        </div>

        <div class="field" style="margin-top:16px">
            <label>
                <input
                    type="checkbox"
                    name="whatsapp_notifications"
                    value="1"
                    <?= !empty($customer['whatsapp_notifications']) ? 'checked' : '' ?>
                >
                Notifikasi melalui WhatsApp
            </label>
            <small class="form-help">
                Preferensi menerima informasi melalui nomor WhatsApp akun.
            </small>
        </div>

        <button type="submit" class="btn btn-primary" style="margin-top:18px">
            Simpan Preferensi
        </button>
    </form>
</div>
<?php elseif ($tab === 'alamat'): ?>
<div class="card">
    <div class="section-head">
        <div>
            <span class="eyebrow">PENGIRIMAN</span>
            <h2>Daftar Alamat</h2>
            <p class="muted">Simpan beberapa alamat untuk mempercepat proses checkout.</p>
        </div>
    </div>
    <form method="post" action="../api/customer-profile.php" class="form-grid">
        <input type="hidden" name="action" value="save_address">
        <?= csrf_field() ?>
        <div class="field">
            <label>Label Alamat</label>
            <input name="label" placeholder="Rumah, Kantor, Kos" required>
        </div>
        <div class="field">
            <label>Nama Penerima</label>
            <input name="recipient_name" value="<?= e($customer['name']) ?>" required>
        </div>
        <div class="field">
            <label>Nomor WhatsApp</label>
            <input name="phone" value="<?= e($customer['phone'] ?? '') ?>" required>
        </div>
        <div class="field full">
            <label>Alamat Lengkap</label>
            <textarea name="address" rows="3" required placeholder="Nama jalan, nomor rumah, RT/RW, kelurahan, kecamatan"></textarea>
        </div>
        <div class="field full">
            <label>
                <input type="checkbox" name="is_default" value="1"> Jadikan alamat utama</label>
        </div>
        <div class="full">
            <button class="btn btn-primary" type="submit">Simpan Alamat</button>
        </div>
    </form>
</div>
<div class="card" style="margin-top:16px">
    <h2>Alamat Tersimpan</h2>
    <?php if (!$addresses): ?>
    <p class="muted">Belum ada alamat tersimpan.</p>
    <?php else: ?>
    <div class="address-list">
        <?php foreach ($addresses as $addressItem): ?>
        <article class="address-card">
            <div class="section-head">
                <div>
                    <b>
                        <?= e($addressItem['label']) ?>
                    </b>
                    <?php if ($addressItem['is_default']): ?>
                    <span class="status">Alamat utama</span>
                    <?php endif; ?>
                </div>
                <form method="post" action="../api/customer-profile.php" onsubmit="return confirm('Hapus alamat ini?')">
                    <input type="hidden" name="action" value="delete_address">
                    <input type="hidden" name="address_id" value="<?= (int) $addressItem['id'] ?>">
                    <?= csrf_field() ?>
                    <button class="btn btn-danger btn-sm" type="submit">Hapus</button>
                </form>
            </div>
            <p>
                <b>
                    <?= e($addressItem['recipient_name']) ?>
                </b> · <?= e($addressItem['phone']) ?>
            </p>
            <p class="muted">
                <?= nl2br(e($addressItem['address'])) ?>
            </p>
        </article>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>
<?php elseif ($tab === 'pesanan'): ?>
<div class="card">
    <div class="section-head">
        <div>
            <span class="eyebrow">
                PESANAN SAYA
            </span>
            <h2>
                Status Pesanan
            </h2>
            <p class="muted">
                Pantau pembayaran, proses, pengantaran, pickup,
                dan ulasan pesanan Anda.
            </p>
        </div>
    </div>
    <?php if (!$orders): ?>
    <div class="empty">
        Belum ada pesanan pada akun ini.
    </div>
    <?php else: ?>
    <div class="order-status-list">
        <?php foreach ($orders as $order): ?>
        <?php
        $displayStatus = customer_order_status($order);
        ?>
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
                <span class="status">
                    <?= e($displayStatus) ?>
                </span>
            </div>
            <div class="summary-row">
                <span>
                    Pembayaran
                </span>
                <b>
                    <?= e($order['payment_status']) ?>
                </b>
            </div>
            <div class="summary-row">
                <span>
                    Pengantaran
                </span>
                <b>
                    <?= $order['delivery_method'] === 'pickup'
                    ? 'Ambil di Agen'
                    : 'Diantar'
                    ?>
                </b>
            </div>
            <?php if ($order['delivery_method'] === 'delivery' && !empty($order['delivery_estimate'])): ?>
            <div class="summary-row">
                <span>Estimasi tiba</span>
                <b>
                    <?= e($order['delivery_estimate']) ?>
                </b>
            </div>
            <?php endif; ?>
            <div class="summary-total">
                <span>
                    Total
                </span>
                <b>
                    <?= rupiah($order['total']) ?>
                </b>
            </div>
            <div
            class="actions"
            style="margin-top:14px"
            >
            <a
            class="btn btn-primary btn-sm"
            href="status-pesanan.php?order=<?= urlencode($order['order_number']) ?>"
            >
            Lihat Status
        </a>
        <?php if ($order['delivery_method'] === 'pickup'): ?>
        <a
        class="btn btn-outline btn-sm"
        href="struk.php?order=<?= urlencode($order['order_number']) ?>"
        >
        Lihat Struk Pickup
    </a>
    <?php endif; ?>
</div>
<?php if ($order['order_status'] === 'Selesai'): ?>
<div class="review-box">
    <?php if ($order['review_id']): ?>
    <h4>
        Ulasan Anda
    </h4>
    <p>
        Pelayanan:
        <b class="rating-inline"><?= str_repeat('★', (int)$order['service_rating']) ?><span><?= str_repeat('☆', 5 - (int)$order['service_rating']) ?></span></b>
        · Produk:
        <b class="rating-inline"><?= str_repeat('★', (int)$order['product_rating']) ?><span><?= str_repeat('☆', 5 - (int)$order['product_rating']) ?></span></b>
    </p>
    <?php if ($order['review_comment']): ?>
    <p class="muted">
        <?= e($order['review_comment']) ?>
    </p>
    <?php endif; ?>
    <?php else: ?>
    <h4>
        Berikan Ulasan
    </h4>
    <form
    method="post"
    action="../api/customer-profile.php"
    >
    <input
    type="hidden"
    name="action"
    value="submit_review"
    >
    <input
    type="hidden"
    name="order_id"
    value="<?= $order['id'] ?>"
    >
    <?= csrf_field() ?>
    <div class="form-grid">
        <div class="field">
            <label>
                Pelayanan
            </label>
            <select name="service_rating" required>
                <option value="">
                    Pilih nilai
                </option>
                <?php for ($rating = 5; $rating >= 1; $rating--): ?>
                <option value="<?= $rating ?>">
                    <?= str_repeat('★', $rating) ?><?= str_repeat('☆', 5 - $rating) ?> (<?= $rating ?>/5)
                </option>
                <?php endfor; ?>
            </select>
        </div>
        <div class="field">
            <label>
                Produk
            </label>
            <select name="product_rating" required>
                <option value="">
                    Pilih nilai
                </option>
                <?php for ($rating = 5; $rating >= 1; $rating--): ?>
                <option value="<?= $rating ?>">
                    <?= str_repeat('★', $rating) ?><?= str_repeat('☆', 5 - $rating) ?> (<?= $rating ?>/5)
                </option>
                <?php endfor; ?>
            </select>
        </div>
        <div class="field full">
            <label>
                Komentar
            </label>
            <textarea
            name="comment"
            rows="3"
            placeholder="Ceritakan pengalaman Anda."
            ></textarea>
    </div>
</div>
<button
type="submit"
class="btn btn-primary"
style="margin-top:12px"
>
Kirim Ulasan
</button>
</form>
<?php endif; ?>
</div>
<?php endif; ?>
</article>
<?php endforeach; ?>
</div>
<?php endif; ?>
</div>
<?php elseif ($tab === 'wishlist'): ?>
<div class="card">
    <span class="eyebrow">PRODUK TERSIMPAN</span>
    <h2>Wishlist Saya</h2>
    <p class="muted">Produk yang Anda sukai dan simpan untuk dibeli nanti.</p>
    <?php if (!$wishlistProducts): ?>
        <div class="empty">
            Wishlist masih kosong. Jelajahi katalog dan simpan produk yang Anda sukai.
            <p><a class="btn btn-primary btn-sm" href="produk.php">Jelajahi Katalog</a></p>
        </div>
    <?php else: ?>
        <div class="product-grid wishlist-grid">
            <?php foreach ($wishlistProducts as $product): ?>
                <article class="product-card wishlist-card">
                    <a class="product-img" href="detail-produk.php?id=<?= (int)$product['id'] ?>">
                        <?php if (!empty($product['image'])): ?>
                            <img src="<?= e(str_starts_with($product['image'], 'uploads/') ? '../'.$product['image'] : $product['image']) ?>" alt="<?= e($product['name']) ?>" loading="lazy">
                        <?php else: ?><span class="product-placeholder">AYA</span><?php endif; ?>
                    </a>
                    <div class="product-body">
                        <h3><?= e($product['name']) ?></h3>
                        <div class="price"><?= rupiah(product_price($product)) ?></div>
                        <p class="muted">Stok: <?= (int)$product['stock'] ?> <?= e($product['unit']) ?></p>
                        <div class="actions">
                            <a class="btn btn-primary btn-sm" href="detail-produk.php?id=<?= (int)$product['id'] ?>">Lihat</a>
                            <form method="post" action="../api/customer.php">
                                <input type="hidden" name="action" value="remove_wishlist">
                                <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
                                <?= csrf_field() ?>
                                <button class="btn btn-outline btn-sm" type="submit">Hapus</button>
                            </form>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?php elseif ($tab === 'sering-dibeli'): ?>
<div class="card">
    <span class="eyebrow">
        PRODUK FAVORIT
    </span>
    <h2>
        Produk yang Sering Dibeli
    </h2>
    <p class="muted">
        Daftar produk berdasarkan jumlah pembelian dari akun Anda.
    </p>
    <?php if (!$frequentProducts): ?>
    <div class="empty">
        Belum ada riwayat pembelian untuk menghitung produk favorit.
    </div>
    <?php else: ?>
    <div class="product-grid">
        <?php foreach ($frequentProducts as $product): ?>
        <article class="product-card">
            <a
            class="product-img"
            href="detail-produk.php?id=<?= $product['id'] ?>"
            >
            <?php if ($product['image']): ?>
            <img
            src="<?= e(
            str_starts_with(
            $product['image'],
            'uploads/'
            )
            ? '../' . $product['image']
            : $product['image']
            ) ?>"
            alt="<?= e($product['name']) ?>"
            >
            <?php else: ?>
            <span class="product-placeholder">
                AYA
            </span>
            <?php endif; ?>
        </a>
        <div class="product-body">
            <h3>
                <?= e($product['name']) ?>
            </h3>
            <div class="price">
                <?= rupiah(product_price($product)) ?>
            </div>
            <div class="muted">
                Total dibeli:
                <?= (int) $product['total_quantity'] ?>
                <?= e($product['unit']) ?>
            </div>
        </div>
    </article>
    <?php endforeach; ?>
</div>
<?php endif; ?>
</div>
<?php elseif ($tab === 'voucher'): ?>
<div class="card"><span class="eyebrow">VOUCHER & PROMO</span><h2>Voucher Saya</h2><p class="muted">Voucher yang sudah Anda klaim. Cari voucher tambahan di halaman Promo.</p><a class="btn btn-outline" href="promo.php">Cari Voucher</a><?php if(!$claimedVouchers):?><div class="empty" style="margin-top:15px">Belum ada voucher yang diklaim.</div><?php else:?><div class="voucher-profile-list"><?php foreach($claimedVouchers as $voucher):?><article class="voucher-profile-card"><div><strong><?= e($voucher['code']) ?></strong><p><?= e($voucher['description']?:'Voucher Agen AYA') ?></p><small><?= $voucher['discount_type']==='percent'?e(number_format((float)$voucher['discount_value'],0)).'%':rupiah((float)$voucher['discount_value']) ?> · Minimum <?= rupiah((float)$voucher['min_order']) ?></small></div><span class="status <?= $voucher['status']==='Digunakan'?'off':'' ?>"><?= e($voucher['status']) ?></span></article><?php endforeach;?></div><?php endif;?></div>
<?php elseif ($tab === 'ulasan'): ?>
<div class="card"><span class="eyebrow">FEEDBACK</span><h2>Ulasan Saya</h2><p class="muted">Riwayat rating pelayanan dan produk yang pernah Anda kirim.</p><?php if(!$myReviews):?><div class="empty">Belum ada ulasan. Ulasan dapat dikirim dari pesanan yang telah selesai.</div><?php else:?><div class="product-review-grid"><?php foreach($myReviews as $review):?><article class="review-card"><strong><?= e($review['order_number']) ?></strong><p>Pelayanan: <span class="rating-inline"><?= str_repeat('★',(int)$review['service_rating']) ?><span><?= str_repeat('☆',5-(int)$review['service_rating']) ?></span></span></p><p>Produk: <span class="rating-inline"><?= str_repeat('★',(int)$review['product_rating']) ?><span><?= str_repeat('☆',5-(int)$review['product_rating']) ?></span></span></p><?php if($review['comment']):?><p><?= nl2br(e($review['comment'])) ?></p><?php endif;?><small><?= e($review['created_at']) ?></small></article><?php endforeach;?></div><?php endif;?></div>
<?php else: ?>
<div class="card">
    <span class="eyebrow">
        PUSAT BANTUAN
    </span>
    <h2>
        FAQ Agen AYA
    </h2>
    <p class="muted">
        Jawaban singkat untuk pertanyaan yang sering ditanyakan pelanggan.
    </p>
    <div class="faq-list">
        <details open>
            <summary>
                Apakah saya harus mempunyai akun untuk membeli?
            </summary>
            <p>
                Ya. Anda tetap dapat melihat beranda, katalog,
                dan informasi toko tanpa login, tetapi harus
                mempunyai akun pelanggan untuk melanjutkan checkout
                dan pembayaran.
            </p>
        </details>
        <details>
            <summary>
                Bagaimana cara melakukan pemesanan?
            </summary>
            <p>
                Pilih produk, masukkan ke keranjang, lalu lanjutkan
                ke checkout setelah login sebagai pelanggan.
            </p>
        </details>
        <details>
            <summary>
                Apa saja metode pembayaran yang tersedia?
            </summary>
            <p>
                Agen AYA menyediakan Transfer Bank BCA, QRIS BCA,
                dan Tunai.
            </p>
        </details>
        <details>
            <summary>
                Apa perbedaan pickup dan pengantaran?
            </summary>
            <p>
                Pickup berarti pesanan diambil langsung di Agen AYA.
                Pengantaran berarti pesanan dikirim ke alamat pelanggan.
            </p>
        </details>
        <details>
            <summary>
                Di mana saya melihat status pesanan?
            </summary>
            <p>
                Buka Profil Pelanggan lalu pilih menu
                "Pesanan Saya". Status akan diperbarui sesuai proses
                yang dilakukan pihak toko.
            </p>
        </details>
        <details>
            <summary>
                Bagaimana jika saya ingin membatalkan pesanan?
            </summary>
            <p>
                Buka "Pesanan Saya", pilih pesanan yang masih dapat
                dibatalkan, lalu ajukan pembatalan kepada pihak toko.
            </p>
        </details>
    </div>
</div>
<?php endif; ?>
</section>
</div>
</main>
<script src="../assets/js/app.js">
</script>
</body>
</html>
