<?php

require_once __DIR__ . '/../config/config.php';

$customer = require_customer();

$orderNumber = trim((string) ($_GET['order'] ?? ''));

if ($orderNumber === '') {
redirect('profil.php?tab=pesanan');
}

$s = db()->prepare(
'SELECT *
FROM orders
WHERE order_number=?
AND customer_id=?
LIMIT 1'
);

$s->execute([
$orderNumber,
$customer['id'],
]);

$o = $s->fetch();

if (!$o) {
flash('error', 'Pesanan tidak ditemukan.');
redirect('profil.php?tab=pesanan');
}

$shippingRecord = null;
if ($o['delivery_method'] === 'delivery') {
    $shippingQuery = db()->prepare(
        'SELECT id, shipping_status, courier_name, courier_phone,
                estimated_arrival, admin_note
         FROM shipping_records WHERE order_id=? LIMIT 1'
    );
    $shippingQuery->execute([(int)$o['id']]);
    $shippingRecord = $shippingQuery->fetch() ?: null;
}

$trackingHistory = [];
if ($shippingRecord) {
    $historyQuery = db()->prepare(
        'SELECT shipping_status, note, updated_by, created_at
         FROM shipping_tracking_history
         WHERE shipping_id = ?
         ORDER BY created_at DESC, id DESC'
    );
    $historyQuery->execute([(int) $shippingRecord['id']]);
    $trackingHistory = $historyQuery->fetchAll();
}

$flash = take_flash();
?>
<!doctype html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
        >
        <title>Status Pesanan - Agen AYA</title>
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
            <div class="catalog-header">
                <span class="eyebrow">
                    STATUS PESANAN
                </span>
                <h1 id="orderNumber">
                    <?= e($o['order_number']) ?>
                </h1>
                <p class="muted">
                    Halaman ini memperbarui status secara otomatis setiap 5 detik.
                </p>
            </div>
            <div class="success-layout">
                <section class="card">
                    <h2>Status Pesanan</h2>
                    <?php if ($o['delivery_method'] === 'delivery'): ?>
                    <div class="tracking-panel" style="margin:16px 0 22px;box-shadow:none">
                        <h2>Perjalanan Pesanan</h2>
                        <p class="muted">Status pengiriman diperbarui oleh admin Agen AYA.</p>
                        <div class="tracking-timeline" id="trackingTimeline">
                            <?php
                            $trackingSteps = [
                                'Menunggu Diproses' => 'Pesanan menunggu diproses',
                                'Diproses' => 'Pesanan sedang disiapkan',
                                'Dalam Pengiriman' => 'Kurir sedang mengantarkan pesanan',
                                'Terkirim' => 'Pesanan telah diterima',
                            ];
                            $stepOrder = array_keys($trackingSteps);
                            $currentStep = array_search($shippingRecord['shipping_status'] ?? '', $stepOrder, true);
                            ?>
                            <?php foreach ($trackingSteps as $stepStatus => $stepLabel): ?>
                            <?php $stepIndex = array_search($stepStatus, $stepOrder, true); ?>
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
                                <strong id="trackingCourier"><?= e($shippingRecord['courier_name'] ?? 'Belum ditentukan') ?></strong>
                            </div>
                            <div class="tracking-meta-item">
                                <span>Nomor WhatsApp kurir</span>
                                <strong id="trackingCourierPhone"><?= e($shippingRecord['courier_phone'] ?? 'Belum tersedia') ?></strong>
                            </div>
                            <div class="tracking-meta-item">
                                <span>Estimasi tiba</span>
                                <strong id="trackingArrival"><?= e($shippingRecord['estimated_arrival'] ?? 'Menunggu konfirmasi admin') ?></strong>
                            </div>
                        </div>
                        <?php if (!empty($shippingRecord['admin_note'])): ?>
                        <div class="tracking-note" id="trackingNote"><?= e($shippingRecord['admin_note']) ?></div>
                        <?php else: ?>
                        <div class="tracking-note" id="trackingNote" hidden></div>
                        <?php endif; ?>
                        <div class="tracking-history" id="trackingHistory">
                            <?php foreach ($trackingHistory as $historyItem): ?>
                            <div class="tracking-history-item">
                                <span class="tracking-history-dot"></span>
                                <div>
                                    <strong><?= e($historyItem['shipping_status']) ?></strong>
                                    <?php if (!empty($historyItem['note'])): ?><p><?= e($historyItem['note']) ?></p><?php endif; ?>
                                    <small><?= e(date('d-m-Y H:i', strtotime($historyItem['created_at']))) ?> WIB<?= !empty($historyItem['updated_by']) ? ' · ' . e($historyItem['updated_by']) : '' ?></small>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            <?php if (!$trackingHistory): ?>
                            <p class="muted">Riwayat tracking akan muncul setelah admin memperbarui status pengiriman.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="tracking-note">
                        Pesanan ini menggunakan metode ambil di tempat. Silakan datang ke toko setelah pesanan siap diambil.
                    </div>
                    <?php endif; ?>
                    <div class="summary-row">
                        <span>
                            Status Pesanan
                        </span>
                        <b id="orderStatus">
                            <?= e(customer_order_status($o)) ?>
                        </b>
                    </div>
                    <div class="summary-row">
                        <span>
                            Status Pembayaran
                        </span>
                        <b id="paymentStatus">
                            <?= e($o['payment_status']) ?>
                        </b>
                    </div>
                    <div class="summary-row">
                        <span>
                            Metode Pembayaran
                        </span>
                        <b id="paymentMethod">
                            <?= e($o['payment_method']) ?>
                        </b>
                    </div>
                    <div class="summary-row">
                        <span>
                            Total
                        </span>
                        <b id="orderTotal">
                            <?= rupiah($o['total']) ?>
                        </b>
                    </div>
                    <?php if (!empty($o['payment_proof'])): ?>
                    <div class="payment-info" style="margin-top:14px">
                        <b>Bukti pembayaran sudah dikirim</b>
                        <p>Menunggu admin memeriksa dan mengonfirmasi pembayaran.</p>
                        <a href="../<?= e($o['payment_proof']) ?>" target="_blank" rel="noopener">Lihat bukti pembayaran</a>
                    </div>
                    <?php endif; ?>
                    <div class="summary-row">
                        <span>
                            Terakhir diperbarui
                        </span>
                        <b id="updatedAt">
                            <?= e($o['updated_at']) ?>
                        </b>
                    </div>
                    <div id="cancelBox" style="margin-top:20px">
                        <?php if ($o['cancellation_status'] === 'Diajukan'): ?>
                        <div class="payment-info">
                            <b>
                                Pembatalan sedang diajukan.
                            </b>
                            <p>
                                Pihak toko akan memeriksa permintaan Anda.
                            </p>
                        </div>
                        <?php elseif ($o['cancellation_status'] === 'Disetujui'): ?>
                        <div class="payment-info">
                            <b>
                                Pembatalan disetujui.
                            </b>
                        </div>
                        <?php elseif ($o['cancellation_status'] === 'Ditolak'): ?>
                        <div class="payment-info">
                            <b>
                                Permintaan pembatalan ditolak.
                            </b>
                        </div>
                        <?php elseif (!in_array($o['order_status'], ['Selesai', 'Dibatalkan'], true)): ?>
                        <form
                        method="post"
                        action="../api/customer.php"
                        class="cancel-form"
                        >
                        <input
                        type="hidden"
                        name="action"
                        value="request_cancel"
                        >
                        <input
                        type="hidden"
                        name="order_number"
                        value="<?= e($o['order_number']) ?>"
                        >
                        <?= csrf_field() ?>
                        <div class="field">
                            <label>
                                Ajukan Pembatalan
                            </label>
                            <textarea
                            name="reason"
                            rows="3"
                            placeholder="Alasan pembatalan (opsional)"
                            ></textarea>
                    </div>
                    <button
                    type="submit"
                    class="btn btn-danger"
                    data-confirm="Ajukan pembatalan pesanan ini?"
                    >
                    Ajukan Pembatalan
                </button>
            </form>
            <?php endif; ?>
        </div>
    </section>
    <aside class="summary">
        <h2>
            Informasi
        </h2>
        <p>
            <b>Pelanggan:</b>
            <br>
            <?= e($o['customer_name']) ?>
        </p>
        <p>
            <b>WhatsApp:</b>
            <br>
            <?= e($o['customer_phone']) ?>
        </p>
        <?php if ($o['delivery_method'] === 'delivery'): ?>
        <?php if ($shippingRecord): ?>
        <p>
            <b>Status Pengiriman:</b>
            <br>
            <?= e($shippingRecord['shipping_status']) ?>
        </p>
        <?php endif; ?>
        <p>
            <b>Estimasi Barang Tiba:</b>
            <br>
            <span id="deliveryEstimate">
                <?= e($o['delivery_estimate'] ?: 'Menunggu konfirmasi admin') ?>
            </span>
        </p>
        <?php if (!empty($shippingRecord['admin_note'])): ?>
        <p><b>Catatan Pengiriman:</b><br><?= e($shippingRecord['admin_note']) ?></p>
        <?php endif; ?>
        <?php endif; ?>
        <p>
            <b>Pengantaran:</b>
            <br>
            <?= $o['delivery_method'] === 'pickup'
            ? 'Ambil di Tempat'
            : 'Diantar'
            ?>
        </p>
        <?php if ($o['delivery_method'] === 'pickup'): ?>
        <a
        class="btn btn-outline w-full"
        href="struk.php?order=<?= urlencode($o['order_number']) ?>"
        >
        Lihat Struk Pickup
    </a>
    <?php endif; ?>
    <a
    class="btn btn-outline w-full"
    href="profil.php?tab=pesanan"
    style="margin-top:8px"
    >
    Kembali ke Pesanan
</a>
</aside>
</div>
</main>
<script>

    const orderNumber = <?= json_encode($orderNumber) ?>;

    const money = value =>
    'Rp ' + Number(value).toLocaleString('id-ID');

    function refreshOrderStatus() {

    fetch(
    '../api/order-status.php?order=' +
    encodeURIComponent(orderNumber),
    {
    cache: 'no-store'
    }
    )
    .then(response => response.json())
    .then(data => {

    if (!data.ok) {
    return;
    }

    const order = data.order;

    document.getElementById('orderStatus').textContent =
    order.display_status;

    document.getElementById('paymentStatus').textContent =
    order.payment_status;

    document.getElementById('paymentMethod').textContent =
    order.payment_method;

    document.getElementById('orderTotal').textContent =
    money(order.total);

    document.getElementById('updatedAt').textContent =
    order.updated_at;

    const estimateElement = document.getElementById('deliveryEstimate');
    if (estimateElement && order.delivery_estimate) {
    estimateElement.textContent = order.delivery_estimate;
    }

    const shipping = data.shipping;
    if (shipping) {
        const courier = document.getElementById('trackingCourier');
        const courierPhone = document.getElementById('trackingCourierPhone');
        const arrival = document.getElementById('trackingArrival');
        const note = document.getElementById('trackingNote');

        if (courier) courier.textContent = shipping.courier_name || 'Belum ditentukan';
        if (courierPhone) courierPhone.textContent = shipping.courier_phone || 'Belum tersedia';
        if (arrival) arrival.textContent = shipping.estimated_arrival || 'Menunggu konfirmasi admin';

        if (note) {
            note.textContent = shipping.admin_note || '';
            note.hidden = !shipping.admin_note;
        }

        const stepStatuses = [
            'Menunggu Diproses',
            'Diproses',
            'Dalam Pengiriman',
            'Terkirim'
        ];
        const currentIndex = stepStatuses.indexOf(shipping.shipping_status);
        const timeline = document.getElementById('trackingTimeline');

        if (timeline) {
            timeline.querySelectorAll('.tracking-step').forEach((step, index) => {
                step.classList.toggle('is-complete', currentIndex >= 0 && index <= currentIndex);
                step.classList.toggle('is-current', index === currentIndex);
            });
        }

        const historyContainer = document.getElementById('trackingHistory');
        if (historyContainer && Array.isArray(data.history)) {
            historyContainer.replaceChildren();

            data.history.forEach(item => {
                const row = document.createElement('div');
                row.className = 'tracking-history-item';

                const dot = document.createElement('span');
                dot.className = 'tracking-history-dot';

                const content = document.createElement('div');
                const title = document.createElement('strong');
                title.textContent = item.shipping_status;
                content.appendChild(title);

                if (item.note) {
                    const noteText = document.createElement('p');
                    noteText.textContent = item.note;
                    content.appendChild(noteText);
                }

                const time = document.createElement('small');
                time.textContent = item.created_at;
                content.appendChild(time);

                row.append(dot, content);
                historyContainer.appendChild(row);
            });
        }
    }

    const box = document.getElementById('cancelBox');

    if (order.cancellation_status === 'Diajukan') {

    box.innerHTML =
    '<div class="payment-info">' +
        '<b>Pembatalan sedang diajukan.</b>' +
        '<p>Pihak toko akan memeriksa permintaan Anda.</p>' +
    '</div>';

    } else if (order.cancellation_status === 'Disetujui') {

    box.innerHTML =
    '<div class="payment-info">' +
        '<b>Pembatalan disetujui.</b>' +
    '</div>';

    } else if (order.cancellation_status === 'Ditolak') {

    box.innerHTML =
    '<div class="payment-info">' +
        '<b>Permintaan pembatalan ditolak.</b>' +
    '</div>';

    }

    })
    .catch(() => {});

    }

    setInterval(refreshOrderStatus, 5000);

    refreshOrderStatus();

</script>
<script src="../assets/js/app.js">
</script>
</body>
</html>
