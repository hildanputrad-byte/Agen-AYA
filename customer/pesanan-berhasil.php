<?php

require_once __DIR__ . '/../config/config.php';

$customer = require_customer();

$oid = (int) ($_SESSION['pending_order'] ?? 0);

$s = db()->prepare(
'SELECT *
FROM orders
WHERE id=?
AND customer_id=?
LIMIT 1'
);

$s->execute([
$oid,
$customer['id'],
]);

$o = $s->fetch();

if (!$o) {
redirect('profil.php?tab=pesanan');
}

$s = db()->prepare(
'SELECT *
FROM order_items
WHERE order_id=?
ORDER BY id ASC'
);

$s->execute([$oid]);

$items = $s->fetchAll();

unset($_SESSION['pending_order']);
?>
<!doctype html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
        >
        <title>Pesanan Berhasil - Agen AYA</title>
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
        <main class="container">
            <section class="success-head">
                <div class="success-icon">
                    ✓
                </div>
                <span class="eyebrow">
                    PESANAN BERHASIL
                </span>
                <h1>
                    Terima Kasih!
                </h1>
                <p class="muted">
                    Pesanan <?= e($o['order_number']) ?> sudah tercatat.
                </p>
            </section>
            <div class="success-layout">
                <div class="card">
                    <h2>
                        Status Pesanan
                    </h2>
                    <div class="summary-row">
                        <span>
                            Nomor Pesanan
                        </span>
                        <b>
                            <?= e($o['order_number']) ?>
                        </b>
                    </div>
                    <div class="summary-row">
                        <span>
                            Status Pesanan
                        </span>
                        <b>
                            <?= e(customer_order_status($o)) ?>
                        </b>
                    </div>
                    <div class="summary-row">
                        <span>
                            Status Pembayaran
                        </span>
                        <b>
                            <?= e($o['payment_status']) ?>
                        </b>
                    </div>
                    <div class="summary-row">
                        <span>
                            Metode Pembayaran
                        </span>
                        <b>
                            <?= e($o['payment_method']) ?>
                        </b>
                    </div>
                    <div class="summary-row">
                        <span>
                            Pengantaran
                        </span>
                        <b>
                            <?= $o['delivery_method'] === 'pickup'
                            ? 'Ambil di Tempat'
                            : 'Diantar'
                            ?>
                        </b>
                    </div>
                    <?php if ($o['coupon_code']): ?>
                    <div class="summary-row">
                        <span>
                            Kupon
                        </span>
                        <b>
                            <?= e($o['coupon_code']) ?>
                        </b>
                    </div>
                    <div class="summary-row">
                        <span>
                            Diskon
                        </span>
                        <b>
                            -<?= rupiah($o['discount']) ?>
                        </b>
                    </div>
                    <?php endif; ?>
                    <div class="summary-total">
                        <span>
                            Total
                        </span>
                        <b>
                            <?= rupiah($o['total']) ?>
                        </b>
                    </div>
                </div>
                <div class="card">
                    <h2>
                        Produk
                    </h2>
                    <?php foreach ($items as $item): ?>
                    <div class="summary-row">
                        <span>
                            <?= e($item['product_name']) ?>
                            ×
                            <?= (int) $item['quantity'] ?>
                        </span>
                        <b>
                            <?= rupiah($item['total']) ?>
                        </b>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div
            class="actions"
            style="justify-content:center;margin:30px 0"
            >
            <a
            class="btn btn-primary"
            href="status-pesanan.php?order=<?= urlencode($o['order_number']) ?>"
            >
            Pantau Status Pesanan
        </a>
        <?php if ($o['delivery_method'] === 'pickup'): ?>
        <a
        class="btn btn-outline"
        href="struk.php?order=<?= urlencode($o['order_number']) ?>"
        >
        Lihat Struk Pickup
    </a>
    <?php endif; ?>
    <a
    class="btn btn-outline"
    href="profil.php?tab=pesanan"
    >
    Pesanan Saya
</a>
<a
class="btn btn-outline"
href="produk.php"
>
Belanja Lagi
</a>
</div>
</main>
</body>
</html>
