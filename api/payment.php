<?php

require_once __DIR__ . '/../config/config.php';

$customer = require_customer('../customer/login.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
redirect('../customer/produk.php');
}

check_csrf();

$orderId = (int) ($_POST['order_id'] ?? 0);
$method = trim((string) ($_POST['payment_method'] ?? ''));
if ($method === '') {
    flash('error', 'Silakan pilih metode pembayaran terlebih dahulu.');
    redirect('../customer/pembayaran.php');
}
$action = $_POST['action'] ?? 'confirm_payment';

$pdo = db();

$s = $pdo->prepare(
'SELECT *
FROM orders
WHERE id=?
AND customer_id=?
LIMIT 1'
);

$s->execute([
$orderId,
$customer['id'],
]);

$order = $s->fetch();

if (!$order) {
flash(
'error',
'Pesanan tidak ditemukan.'
);

redirect('../customer/profil.php?tab=pesanan');
}

if ($action === 'apply_coupon') {

$code = strtoupper(
trim(
(string) (
$_POST['coupon_code'] ?? ''
)
)
);

if ($code === '') {
flash(
'error',
'Masukkan kode kupon.'
);

redirect('../customer/pembayaran.php');
}

$s = $pdo->prepare(
"SELECT *
FROM coupons
WHERE code=?
AND status='Aktif'
AND show_customer=1
AND (
start_at IS NULL
OR start_at<=NOW()
)
AND (
end_at IS NULL
OR end_at>=NOW()
)
LIMIT 1"
);

$s->execute([$code]);

$coupon = $s->fetch();

if (!$coupon) {
flash(
'error',
'Kupon tidak tersedia atau sudah tidak berlaku.'
);

redirect('../customer/pembayaran.php');
}

$claimQuery = $pdo->prepare(
'SELECT * FROM claimed_coupons
WHERE customer_id=? AND coupon_id=?
LIMIT 1'
);
$claimQuery->execute([$customer['id'], $coupon['id']]);
$claim = $claimQuery->fetch();

if (!$claim || ($claim['status'] === 'Digunakan' && (int)$claim['used_order_id'] !== $orderId)) {
flash('error', 'Klaim voucher ini terlebih dahulu melalui halaman Promo & Voucher.');
redirect('../customer/promo.php');
}

if (!empty($order['coupon_code']) && $order['coupon_code'] !== $coupon['code']) {
flash('error', 'Lepas voucher yang sedang digunakan sebelum mengganti dengan voucher lain.');
redirect('../customer/pembayaran.php');
}

if (
(float) $order['subtotal']
< (float) $coupon['min_order']
) {
flash(
'error',
'Minimal belanja untuk kupon ini adalah ' .
rupiah($coupon['min_order']) .
'.'
);

redirect('../customer/pembayaran.php');
}

$discount = $coupon['discount_type'] === 'percent'
? (
(float) $order['subtotal']
* (float) $coupon['discount_value']
/ 100
)
: (float) $coupon['discount_value'];

if ((float) $coupon['max_discount'] > 0) {
$discount = min(
$discount,
(float) $coupon['max_discount']
);
}

$discount = min(
$discount,
(float) $order['subtotal']
);

$total =
(float) $order['subtotal']
+ (float) ($order['shipping_fee'] ?? 0)
- $discount;

$s = $pdo->prepare(
'UPDATE orders
SET coupon_code=?,
discount=?,
total=?
WHERE id=?'
);

$s->execute([
$coupon['code'],
$discount,
$total,
$orderId,
]);

$claimUpdate = $pdo->prepare(
"UPDATE claimed_coupons
SET status='Digunakan', used_order_id=?, used_at=NOW()
WHERE id=?"
);
$claimUpdate->execute([$orderId, $claim['id']]);

flash(
'success',
'Kupon berhasil digunakan.'
);

redirect('../customer/pembayaran.php');
}

if ($action === 'remove_coupon') {

$s = $pdo->prepare(
'UPDATE orders
SET coupon_code=NULL,
discount=0,
total=subtotal + shipping_fee
WHERE id=?'
);

$s->execute([$orderId]);

$restoreClaim = $pdo->prepare(
"UPDATE claimed_coupons
SET status='Diklaim', used_order_id=NULL, used_at=NULL
WHERE customer_id=? AND used_order_id=?"
);
$restoreClaim->execute([$customer['id'], $orderId]);

flash(
'success',
'Kupon dilepas dari pesanan.'
);

redirect('../customer/pembayaran.php');
}

// Aksi kupon ditangani di atas. Aksi pembayaran harus valid sebelum
// metode pembayaran diperiksa dari tabel payment_methods.
if (!in_array($action, ['confirm_payment', 'upload_proof'], true)) {
    flash('error', 'Aksi pembayaran tidak dikenal.');
    redirect('../customer/pembayaran.php');
}

$paymentQuery = $pdo->prepare(
    'SELECT * FROM payment_methods WHERE name = ? LIMIT 1'
);
$paymentQuery->execute([$method]);
$selectedMethod = $paymentQuery->fetch();

if (!$selectedMethod) {
    flash('error', 'Metode pembayaran tidak tersedia. Silakan pilih metode lain.');
    redirect('../customer/pembayaran.php');
}

if ($action === 'upload_proof') {

    // Memeriksa apakah metode pembayaran membutuhkan bukti.
    if (!(int) $selectedMethod['requires_proof']) {

        flash(
            'error',
            'Metode pembayaran ini tidak memerlukan bukti pembayaran.'
        );

        redirect('../customer/pembayaran.php');
    }

    if ($order['payment_status'] === 'Dibayar') {
        flash('error', 'Pembayaran pesanan ini sudah dikonfirmasi admin.');
        redirect('../customer/status-pesanan.php?order=' . urlencode($order['order_number']));
    }
    if (($order['order_status'] ?? '') === 'Dibatalkan' || ($order['payment_status'] ?? '') === 'Dibatalkan') {
        flash('error', 'Pesanan yang sudah dibatalkan tidak dapat menerima bukti pembayaran.');
        redirect('../customer/status-pesanan.php?order=' . urlencode($order['order_number']));
    }

try {
$proof = upload_image($_FILES['payment_proof'] ?? [], 'payments', 'payment');
if (!$proof) {
throw new RuntimeException('Pilih gambar bukti pembayaran terlebih dahulu.');
}

$s = $pdo->prepare(
'UPDATE orders
SET payment_method=?, payment_proof=?, payment_status=?
WHERE id=? AND customer_id=?'
);
$s->execute([
$method,
$proof,
'Menunggu Pembayaran',
$orderId,
$customer['id'],
]);

flash('success', 'Bukti pembayaran berhasil dikirim. Menunggu konfirmasi admin.');
} catch (Throwable $e) {
flash('error', $e->getMessage());
}

redirect('../customer/status-pesanan.php?order=' . urlencode($order['order_number']));
}

// Jangan izinkan pembayaran diproses untuk pesanan yang sudah dibatalkan.
if (($order['order_status'] ?? '') === 'Dibatalkan'
    || ($order['payment_status'] ?? '') === 'Dibatalkan') {
    flash('error', 'Pesanan yang sudah dibatalkan tidak dapat diproses pembayarannya.');
    redirect('../customer/status-pesanan.php?order=' . urlencode($order['order_number']));
}

// COD/Tunai maupun metode transfer tetap menunggu tindakan Admin.
// Penyimpanan metode tidak otomatis mengubah status menjadi Dibayar.
$update = $pdo->prepare(
    'UPDATE orders
     SET payment_method = ?, payment_status = ?
     WHERE id = ? AND customer_id = ?'
);
$update->execute([
    $method,
    'Menunggu Pembayaran',
    $orderId,
    $customer['id'],
]);

$_SESSION['pending_order'] = $orderId;
remember_customer_phone($order['customer_phone']);

redirect('../customer/pesanan-berhasil.php');
