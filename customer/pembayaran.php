<?php
require_once __DIR__ . '/../config/config.php';

$customer = require_customer();

$orderId = (int) ($_SESSION['pending_order'] ?? 0);
if ($orderId < 1) {
    redirect('produk.php');
}

$pdo = db();

$orderQuery = $pdo->prepare(
    'SELECT *
     FROM orders
     WHERE id = ? AND customer_id = ?
     LIMIT 1'
);
$orderQuery->execute([$orderId, $customer['id']]);
$order = $orderQuery->fetch();

if (!$order) {
    redirect('produk.php');
}

$itemQuery = $pdo->prepare(
    'SELECT * FROM order_items WHERE order_id = ?'
);
$itemQuery->execute([$orderId]);
$items = $itemQuery->fetchAll();

$coupons = $pdo->query(
    "SELECT *
     FROM coupons
     WHERE status = 'Aktif'
       AND show_customer = 1
       AND (start_at IS NULL OR start_at <= NOW())
       AND (end_at IS NULL OR end_at >= NOW())
     ORDER BY id DESC"
)->fetchAll();

// Ambil metode pembayaran yang tersedia.
$paymentMethods = $pdo->query(
    "SELECT * FROM payment_methods WHERE name <> 'Midtrans Snap' ORDER BY id ASC"
)->fetchAll();

// Jika metode pembayaran lama sudah dihapus Admin, pilih metode pertama
// yang masih tersedia agar halaman Customer tetap mempunyai pilihan valid.
$selectedPaymentMethod = null;
foreach ($paymentMethods as $paymentMethod) {
    if (($paymentMethod['name'] ?? '') === ($order['payment_method'] ?? '')) {
        $selectedPaymentMethod = $paymentMethod['name'];
        break;
    }
}

if ($selectedPaymentMethod === null && !empty($paymentMethods)) {
    $selectedPaymentMethod = $paymentMethods[0]['name'];
}

$selectedMethodNeedsProof = false;
foreach ($paymentMethods as $paymentMethod) {
    if (($paymentMethod['name'] ?? '') === $selectedPaymentMethod) {
        $selectedMethodNeedsProof = (int) ($paymentMethod['requires_proof'] ?? 1) === 1;
        break;
    }
}

$flash = take_flash();
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pembayaran - Agen AYA</title>
    <link rel="stylesheet" href="../assets/css/app.css?v=aya-mobile-fix-20261126">
<?php if (site_setting('favicon_path') !== ''): ?>
<link rel="icon" href="../<?= e(site_setting('favicon_path')) ?>">
<?php endif; ?>
</head>
<body>
    <?php include __DIR__ . '/../components/customer_nav.php'; ?>

    <main class="container section">
        <div class="catalog-header">
            <span class="eyebrow">PEMBAYARAN</span>
            <h1>Pilih Metode Pembayaran</h1>
            <p class="muted">
                Pesanan <b><?= e($order['order_number']) ?></b>
                · Total <b><?= rupiah($order['total']) ?></b>
            </p>
        </div>

        <?php if ($flash): ?>
            <div class="flash <?= e($flash['type']) ?>">
                <?= e($flash['message']) ?>
            </div>
        <?php endif; ?>

        <div class="payment-layout">
            <section class="card">
                <?php if ($coupons): ?>
                    <div class="coupon-box">
                        <h3>Kupon / Diskon</h3>
                        <p class="muted">Gunakan kupon yang sedang tersedia.</p>

                        <div class="coupon-list">
                            <?php foreach ($coupons as $coupon): ?>
                                <div class="coupon-item">
                                    <div>
                                        <b><?= e($coupon['code']) ?></b>
                                        <small class="muted" style="display:block">
                                            <?= e($coupon['description'] ?: 'Kupon tersedia') ?>
                                        </small>
                                    </div>
                                    <span class="tag">
                                        <?= $coupon['discount_type'] === 'percent'
                                            ? e((string) $coupon['discount_value']) . '%'
                                            : rupiah($coupon['discount_value']) ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <form class="coupon-form" method="post" action="../api/payment.php">
                            <input
                                type="text"
                                name="coupon_code"
                                placeholder="Masukkan kode kupon"
                                value="<?= e($order['coupon_code'] ?? '') ?>"
                            >
                            <input type="hidden" name="action" value="apply_coupon">
                            <input type="hidden" name="order_id" value="<?= $orderId ?>">
                            <input type="hidden" name="payment_method" value="<?= e($selectedPaymentMethod ?? '') ?>">
                            <?= csrf_field() ?>
                            <button class="btn btn-outline" type="submit">Gunakan Kupon</button>
                        </form>

                        <?php if (!empty($order['coupon_code'])): ?>
                            <form method="post" action="../api/payment.php" class="coupon-remove">
                                <input type="hidden" name="action" value="remove_coupon">
                                <input type="hidden" name="order_id" value="<?= $orderId ?>">
                                <input type="hidden" name="payment_method" value="<?= e($selectedPaymentMethod ?? '') ?>">
                                <?= csrf_field() ?>
                                <button class="btn btn-danger btn-sm" type="submit">
                                    Lepas Kupon <?= e($order['coupon_code']) ?>
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if ($paymentMethods): ?>
                    <form id="paymentMethodForm" method="post" action="../api/payment.php" enctype="multipart/form-data">
                        <h3>Metode Pembayaran</h3>

                        <?php foreach ($paymentMethods as $method): ?>
                            <?php
                            $methodName = (string) ($method['name'] ?? '');
                            $storedImage = trim((string) ($method['qris_image'] ?? ''));
                            $imageUrl = $storedImage !== ''
                                ? '../' . ltrim($storedImage, '/')
                                : '';
                            $isSelected = $methodName === $selectedPaymentMethod;
                            ?>

                            <label class="payment-option">
                                <input
                                    type="radio"
                                    name="payment_method"
                                    value="<?= e($methodName) ?>"
                                    data-instructions="<?= e($method['instructions'] ?? '') ?>"
                                    data-qris-image="<?= e($imageUrl) ?>"
                                    data-requires-proof="<?= (int) ($method['requires_proof'] ?? 1) ?>"
                                    <?= $isSelected ? 'checked' : '' ?>
                                    required
                                >
                                <span>
                                    <b><?= e($methodName) ?></b>
                                    <small class="muted">
                                        <?= e($method['description'] ?? '') ?>
                                    </small>
                                </span>
                            </label>
                        <?php endforeach; ?>

                        <div id="payInfo" class="payment-info" aria-live="polite">
                            <b>Petunjuk Pembayaran</b>
                            <p>Pilih metode pembayaran terlebih dahulu.</p>
                        </div>

                        <div
                            class="field"
                            id="proofField"
                            style="margin-top:18px"
                            <?= $selectedMethodNeedsProof ? '' : 'hidden' ?>
                        >
                            <label for="payment_proof">Upload Bukti Pembayaran</label>
                            <input
                                id="payment_proof"
                                type="file"
                                name="payment_proof"
                                accept="image/jpeg,image/png,image/webp"
                            >
                            <small class="muted">
                                Format JPG, PNG, atau WEBP. Maksimal 4 MB.
                            </small>

                            <?php if (!empty($order['payment_proof'])): ?>
                                <p class="muted">Bukti pembayaran sudah dikirim:</p>
                                <a href="../<?= e($order['payment_proof']) ?>" target="_blank" rel="noopener">
                                    Lihat bukti pembayaran
                                </a>
                            <?php endif; ?>
                        </div>

                        <input type="hidden" name="action" id="paymentAction" value="confirm_payment">
                        <input type="hidden" name="order_id" value="<?= $orderId ?>">
                        <?= csrf_field() ?>

                        <div class="actions" style="margin-top:16px">
                            <button
                                class="btn btn-outline"
                                type="submit"
                                onclick="document.getElementById('paymentAction').value='confirm_payment'"
                            >
                                Lanjutkan dengan Metode Ini
                            </button>

                            <button
                                class="btn btn-primary"
                                type="submit"
                                id="uploadProofButton"
                                onclick="document.getElementById('paymentAction').value='upload_proof'"
                                <?= $selectedMethodNeedsProof ? '' : 'hidden' ?>
                            >
                                Kirim Bukti Pembayaran
                            </button>
                        </div>
                    </form>
                <?php else: ?>
                    <div class="flash error">
                        Belum ada metode pembayaran yang tersedia. Silakan hubungi Admin toko.
                    </div>
                <?php endif; ?>
            </section>

            <aside class="summary">
                <h2>Ringkasan</h2>

                <?php foreach ($items as $item): ?>
                    <div class="summary-row">
                        <span><?= e($item['product_name']) ?> × <?= (int) $item['quantity'] ?></span>
                        <b><?= rupiah($item['total']) ?></b>
                    </div>
                <?php endforeach; ?>

                <div class="summary-row">
                    <span>Subtotal</span>
                    <b><?= rupiah($order['subtotal']) ?></b>
                </div>

                <div class="summary-row">
                    <span>Biaya pengiriman</span>
                    <b>
                        <?= (float) ($order['shipping_fee'] ?? 0) > 0
                            ? rupiah($order['shipping_fee'])
                            : 'Gratis' ?>
                    </b>
                </div>

                <?php if ((float) $order['discount'] > 0): ?>
                    <div class="summary-row">
                        <span>Diskon <?= e($order['coupon_code'] ?? '') ?></span>
                        <b>-<?= rupiah($order['discount']) ?></b>
                    </div>
                <?php endif; ?>

                <div class="summary-total">
                    <span>Total</span>
                    <b><?= rupiah($order['total']) ?></b>
                </div>
            </aside>
        </div>
    </main>

    <script>
    (() => {
        const methodInputs = document.querySelectorAll('input[name="payment_method"]');
        const infoBox = document.getElementById('payInfo');
        const proofField = document.getElementById('proofField');
        const proofInput = document.getElementById('payment_proof');
        const uploadButton = document.getElementById('uploadProofButton');

        function updatePaymentDetails(selectedMethod) {
            if (!selectedMethod || !infoBox) return;

            infoBox.replaceChildren();

            const title = document.createElement('strong');
            title.textContent = selectedMethod.value;
            infoBox.appendChild(title);

            const instructions = document.createElement('p');
            instructions.textContent = selectedMethod.dataset.instructions ||
                'Silakan ikuti petunjuk pembayaran dari Agen AYA.';
            infoBox.appendChild(instructions);

            const qrisImageUrl = selectedMethod.dataset.qrisImage || '';
            if (qrisImageUrl) {
                const image = document.createElement('img');
                image.src = qrisImageUrl;
                image.alt = 'Barcode pembayaran ' + selectedMethod.value;
                image.className = 'qris-image';
                image.loading = 'lazy';

                image.addEventListener('error', () => {
                    image.remove();
                    const errorMessage = document.createElement('p');
                    errorMessage.className = 'muted';
                    errorMessage.textContent = 'Gambar QRIS belum dapat dimuat. Admin perlu memeriksa file gambar yang tersimpan.';
                    infoBox.appendChild(errorMessage);
                }, { once: true });

                infoBox.appendChild(image);
            }
        }

        function updateProofVisibility(selectedMethod) {
            if (!selectedMethod || !proofField || !uploadButton) return;

            const requiresProof = selectedMethod.dataset.requiresProof === '1';
            proofField.hidden = !requiresProof;
            uploadButton.hidden = !requiresProof;

            // Validasi file dilakukan server-side pada Api/payment.php.
            // Tidak dibuat required di browser karena pelanggan bisa menyimpan metode dulu.
            if (proofInput) proofInput.required = false;
        }

        function handleMethodChange(event) {
            updatePaymentDetails(event.currentTarget);
            updateProofVisibility(event.currentTarget);
        }

        methodInputs.forEach((input) => {
            input.addEventListener('change', handleMethodChange);
        });

        const initialSelection = document.querySelector('input[name="payment_method"]:checked');
        if (initialSelection) {
            updatePaymentDetails(initialSelection);
            updateProofVisibility(initialSelection);
        }
    })();
    </script>
</body>
</html>
