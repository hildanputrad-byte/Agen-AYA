<?php

require_once __DIR__ . '/../config/config.php';

$order = null;
$shipping = null;
$trackingHistory = [];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $orderNumber = trim((string) ($_POST['order_number'] ?? ''));
    $phone = normalize_phone((string) ($_POST['phone'] ?? ''));

    $query = db()->prepare(
        'SELECT id, order_number, customer_name, customer_phone,
                order_status, payment_status, delivery_method,
                delivery_estimate, created_at, updated_at
         FROM orders
         WHERE order_number = ?
         LIMIT 1'
    );
    $query->execute([$orderNumber]);
    $candidate = $query->fetch();

    if (
        $candidate
        && hash_equals(normalize_phone($candidate['customer_phone']), $phone)
    ) {
        $order = $candidate;

        if ($order['delivery_method'] === 'delivery') {
            $shippingQuery = db()->prepare(
                'SELECT id, shipping_status, courier_name, courier_phone,
                        estimated_arrival, admin_note
                 FROM shipping_records
                 WHERE order_id = ?
                 LIMIT 1'
            );
            $shippingQuery->execute([(int) $order['id']]);
            $shipping = $shippingQuery->fetch() ?: null;

            if ($shipping) {
                $historyQuery = db()->prepare(
                    'SELECT shipping_status, note, updated_by, created_at
                     FROM shipping_tracking_history
                     WHERE shipping_id = ?
                     ORDER BY created_at DESC, id DESC'
                );
                $historyQuery->execute([(int) $shipping['id']]);
                $trackingHistory = $historyQuery->fetchAll();
            }
        }
    } else {
        $error = 'Pesanan tidak ditemukan. Periksa nomor pesanan dan nomor telepon yang digunakan saat checkout.';
    }
}

$trackingSteps = [
    'Menunggu Diproses' => 'Pesanan menunggu diproses',
    'Diproses' => 'Pesanan sedang disiapkan',
    'Dalam Pengiriman' => 'Kurir sedang mengantarkan pesanan',
    'Terkirim' => 'Pesanan telah diterima',
];

$currentStep = array_search(
    $shipping['shipping_status'] ?? '',
    array_keys($trackingSteps),
    true
);
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lacak Pesanan - Agen AYA</title>
    <link rel="stylesheet" href="../assets/css/app.css?v=aya-mobile-fix-20261126">
    <?php if (site_setting('favicon_path') !== ''): ?>
        <link rel="icon" href="../<?= e(site_setting('favicon_path')) ?>">
    <?php endif; ?>
</head>
<body>
    <?php include '../components/customer_nav.php'; ?>

    <main class="container section tracking-page">
        <header class="catalog-header tracking-heading">
            <span class="eyebrow">LAYANAN PELANGGAN</span>
            <h1>Lacak Pesanan</h1>
            <p class="muted">
                Masukkan nomor pesanan dan nomor telepon saat checkout
                untuk melihat perkembangan pesanan.
            </p>
        </header>

        <section class="tracking-panel">
            <form method="post" class="tracking-search-form">
                <?= csrf_field() ?>

                <div class="field">
                    <label for="order_number">Nomor Pesanan</label>
                    <input
                        id="order_number"
                        name="order_number"
                        type="text"
                        required
                        placeholder="Contoh: AYA-..."
                        value="<?= e($_POST['order_number'] ?? '') ?>"
                    >
                </div>

                <div class="field">
                    <label for="phone">Nomor Telepon</label>
                    <input
                        id="phone"
                        name="phone"
                        type="tel"
                        inputmode="tel"
                        required
                        placeholder="Nomor telepon saat checkout"
                        value="<?= e($_POST['phone'] ?? '') ?>"
                    >
                </div>

                <div class="tracking-search-action">
                    <button class="btn btn-primary" type="submit">
                        Lacak Pesanan
                    </button>
                </div>
            </form>

            <?php if ($error !== ''): ?>
                <p class="flash error"><?= e($error) ?></p>
            <?php endif; ?>
        </section>

        <?php if ($order): ?>
            <section class="tracking-order-card">
                <div class="tracking-order-head">
                    <div>
                        <span class="eyebrow">DETAIL PESANAN</span>
                        <h2><?= e($order['order_number']) ?></h2>
                        <p class="muted">
                            Dibuat pada <?= e(date('d-m-Y H:i', strtotime($order['created_at']))) ?> WIB
                        </p>
                    </div>
                    <span class="status">
                        <?= e(customer_order_status($order)) ?>
                    </span>
                </div>

                <div class="tracking-meta">
                    <div class="tracking-meta-item">
                        <span>Nama pelanggan</span>
                        <strong><?= e($order['customer_name']) ?></strong>
                    </div>
                    <div class="tracking-meta-item">
                        <span>Status pembayaran</span>
                        <strong><?= e($order['payment_status']) ?></strong>
                    </div>
                    <div class="tracking-meta-item">
                        <span>Metode pemenuhan</span>
                        <strong>
                            <?= $order['delivery_method'] === 'delivery'
                                ? 'Diantar kurir toko'
                                : 'Ambil di toko'
                            ?>
                        </strong>
                    </div>
                    <div class="tracking-meta-item">
                        <span>Terakhir diperbarui</span>
                        <strong><?= e(date('d-m-Y H:i', strtotime($order['updated_at']))) ?> WIB</strong>
                    </div>
                </div>
            </section>

            <?php if ($order['delivery_method'] === 'delivery'): ?>
                <section class="tracking-panel">
                    <h2>Perjalanan Pesanan</h2>
                    <?php if ($shipping): ?>
                        <div class="tracking-timeline">
                            <?php foreach ($trackingSteps as $stepStatus => $stepLabel): ?>
                                <?php $stepIndex = array_search($stepStatus, array_keys($trackingSteps), true); ?>
                                <div class="tracking-step <?= $currentStep !== false && $stepIndex <= $currentStep ? 'is-complete' : '' ?> <?= $stepIndex === $currentStep ? 'is-current' : '' ?>">
                                    <span class="tracking-step-marker"><?= $stepIndex + 1 ?></span>
                                    <div class="tracking-step-content">
                                        <strong><?= e($stepLabel) ?></strong>
                                        <p><?= e($stepStatus) ?></p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="tracking-meta">
                            <div class="tracking-meta-item">
                                <span>Nama kurir</span>
                                <strong><?= e($shipping['courier_name'] ?: 'Belum ditentukan') ?></strong>
                            </div>
                            <div class="tracking-meta-item">
                                <span>Nomor WhatsApp kurir</span>
                                <strong><?= e($shipping['courier_phone'] ?: 'Belum tersedia') ?></strong>
                            </div>
                            <div class="tracking-meta-item">
                                <span>Estimasi tiba</span>
                                <strong>
                                    <?= $shipping['estimated_arrival']
                                        ? e(date('d-m-Y H:i', strtotime($shipping['estimated_arrival']))) . ' WIB'
                                        : 'Menunggu konfirmasi admin'
                                    ?>
                                </strong>
                            </div>
                        </div>

                        <?php if (!empty($shipping['admin_note'])): ?>
                            <div class="tracking-note">
                                <?= e($shipping['admin_note']) ?>
                            </div>
                        <?php endif; ?>

                        <div class="tracking-history">
                            <h3>Riwayat Pembaruan</h3>
                            <?php foreach ($trackingHistory as $history): ?>
                                <div class="tracking-history-item">
                                    <span class="tracking-history-dot"></span>
                                    <div>
                                        <strong><?= e($history['shipping_status']) ?></strong>
                                        <?php if (!empty($history['note'])): ?>
                                            <p><?= e($history['note']) ?></p>
                                        <?php endif; ?>
                                        <small>
                                            <?= e(date('d-m-Y H:i', strtotime($history['created_at']))) ?> WIB
                                            <?= !empty($history['updated_by']) ? ' · ' . e($history['updated_by']) : '' ?>
                                        </small>
                                    </div>
                                </div>
                            <?php endforeach; ?>

                            <?php if (!$trackingHistory): ?>
                                <p class="muted">
                                    Riwayat tracking akan muncul setelah admin memperbarui status pengiriman.
                                </p>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <p class="muted">
                            Pesanan belum masuk ke tahap persiapan pengiriman.
                            Informasi tracking akan muncul setelah pesanan diproses oleh admin.
                        </p>
                    <?php endif; ?>
                </section>
            <?php else: ?>
                <section class="tracking-panel">
                    <h2>Pengambilan di Toko</h2>
                    <p class="muted">
                        Pesanan ini menggunakan metode ambil di tempat.
                        Silakan datang ke toko setelah pesanan siap diambil.
                    </p>
                    <strong>Status pesanan: <?= e(customer_order_status($order)) ?></strong>
                </section>
            <?php endif; ?>
        <?php endif; ?>
    </main>

    <script src="../assets/js/app.js"></script>
</body>
</html>
