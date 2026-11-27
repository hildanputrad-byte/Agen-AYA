<?php

require_once __DIR__ . '/../config/config.php';

$customer = require_customer();

$orderNumber = trim((string) ($_GET['order'] ?? ''));

if ($orderNumber === '') {
redirect('profil.php?tab=pesanan');
}

$pdo = db();

$s = $pdo->prepare(
'SELECT *
FROM orders
WHERE order_number=?
AND customer_id=?
AND delivery_method="pickup"
LIMIT 1'
);

$s->execute([
$orderNumber,
$customer['id'],
]);

$order = $s->fetch();

if (!$order) {
flash('error', 'Struk pesanan tidak ditemukan.');
redirect('profil.php?tab=pesanan');
}

$s = $pdo->prepare(
'SELECT *
FROM order_items
WHERE order_id=?
ORDER BY id ASC'
);

$s->execute([$order['id']]);
$items = $s->fetchAll();
?>
<!doctype html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
        >
        <title>Struk Pickup - <?= e($order['order_number']) ?>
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
            <div class="receipt-wrap">
                <section class="receipt card">
                    <div class="receipt-head">
                        <img
                        src="../assets/images/logo.png"
                        alt="Logo Agen AYA"
                        class="receipt-logo"
                        >
                        <div>
                            <span class="eyebrow">
                                BUKTI PICK UP
                            </span>
                            <h1>
                                Agen AYA
                            </h1>
                            <p class="muted">
                                Tunjukkan struk ini kepada kasir atau penjaga agen.
                            </p>
                        </div>
                    </div>
                    <div class="receipt-meta">
                        <div>
                            <span>Nomor Pesanan</span>
                            <b>
                                <?= e($order['order_number']) ?>
                            </b>
                        </div>
                        <div>
                            <span>Tanggal</span>
                            <b>
                                <?= e($order['created_at']) ?>
                            </b>
                        </div>
                        <div>
                            <span>Pelanggan</span>
                            <b>
                                <?= e($order['customer_name']) ?>
                            </b>
                        </div>
                        <div>
                            <span>Status</span>
                            <b>
                                <?= e(customer_order_status($order)) ?>
                            </b>
                        </div>
                    </div>
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Produk</th>
                                    <th>Qty</th>
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items as $item): ?>
                                <tr>
                                    <td>
                                        <?= e($item['product_name']) ?>
                                    </td>
                                    <td>
                                        <?= (int) $item['quantity'] ?>
                                        <?= e($item['unit']) ?>
                                    </td>
                                    <td>
                                        <?= rupiah($item['total']) ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="receipt-total">
                        <div>
                            <span>Subtotal</span>
                            <b>
                                <?= rupiah($order['subtotal']) ?>
                            </b>
                        </div>
                        <?php if ((float) $order['discount'] > 0): ?>
                        <div>
                            <span>Diskon</span>
                            <b>-<?= rupiah($order['discount']) ?>
                            </b>
                        </div>
                        <?php endif; ?>
                        <div class="receipt-grand-total">
                            <span>Total</span>
                            <b>
                                <?= rupiah($order['total']) ?>
                            </b>
                        </div>
                    </div>
                    <div class="payment-info">
                        <b>
                            Metode Pengambilan: Ambil di Agen
                        </b>
                        <p>
                            Silakan tunjukkan nomor pesanan dan struk ini
                            kepada kasir atau penjaga Agen AYA saat mengambil pesanan.
                        </p>
                    </div>
                    <div class="actions receipt-actions">
                        <button
                        type="button"
                        class="btn btn-primary"
                        onclick="window.print()"
                        >
                        Cetak Struk
                    </button>
                    <a
                    class="btn btn-outline"
                    href="profil.php?tab=pesanan"
                    >
                    Kembali ke Pesanan
                </a>
            </div>
        </section>
    </div>
</main>
</body>
</html>
