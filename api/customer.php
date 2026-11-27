<?php

require_once __DIR__ . '/../config/config.php';

$customer = require_customer('../customer/login.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
redirect('../customer/profil.php?tab=pesanan');
}

check_csrf();

$action = $_POST['action'] ?? '';
$orderNumber = trim((string) ($_POST['order_number'] ?? ''));

if ($action === 'toggle_wishlist' || $action === 'remove_wishlist') {
$productId = (int)($_POST['product_id'] ?? 0);
$check = db()->prepare("SELECT id FROM products WHERE id=? AND status='Aktif' LIMIT 1");
$check->execute([$productId]);
if (!$check->fetch()) {
flash('error', 'Produk tidak ditemukan atau tidak tersedia.');
redirect('../customer/produk.php');
}
if ($action === 'remove_wishlist') {
$q = db()->prepare('DELETE FROM wishlists WHERE customer_id=? AND product_id=?');
$q->execute([$customer['id'], $productId]);
flash('success', 'Produk dihapus dari wishlist.');
redirect('../customer/wishlist.php');
}
$q = db()->prepare('SELECT id FROM wishlists WHERE customer_id=? AND product_id=?');
$q->execute([$customer['id'], $productId]);
if ($q->fetch()) {
$q = db()->prepare('DELETE FROM wishlists WHERE customer_id=? AND product_id=?');
$q->execute([$customer['id'], $productId]);
flash('success', 'Produk dihapus dari wishlist.');
} else {
$q = db()->prepare('INSERT INTO wishlists(customer_id,product_id) VALUES(?,?)');
$q->execute([$customer['id'], $productId]);
flash('success', 'Produk disimpan ke wishlist.');
}
$returnTo = $_POST['return_to'] ?? '';
if ($returnTo === 'produk.php') {
    redirect('../customer/produk.php');
}
if ($returnTo === 'profil.php?tab=wishlist') {
    redirect('../customer/profil.php?tab=wishlist');
}
redirect('../customer/detail-produk.php?id=' . $productId);
}

if ($action === 'claim_coupon') {
$couponId = (int)($_POST['coupon_id'] ?? 0);
$q = db()->prepare(
"SELECT id FROM coupons WHERE id=? AND status='Aktif' AND show_customer=1
AND (start_at IS NULL OR start_at<=NOW())
AND (end_at IS NULL OR end_at>=NOW()) LIMIT 1"
);
$q->execute([$couponId]);
if (!$q->fetch()) {
flash('error', 'Voucher tidak tersedia atau sudah berakhir.');
redirect('../customer/promo.php');
}
try {
$q = db()->prepare('INSERT INTO claimed_coupons(customer_id,coupon_id) VALUES(?,?)');
$q->execute([$customer['id'], $couponId]);
flash('success', 'Voucher berhasil diklaim. Gunakan saat pembayaran.');
} catch (PDOException $e) {
if ((string)$e->getCode() === '23000') {
flash('error', 'Voucher ini sudah pernah kamu klaim.');
} else {
throw $e;
}
}
redirect('../customer/promo.php');
}

if (
$action !== 'request_cancel' ||
$orderNumber === ''
) {
flash(
'error',
'Permintaan pembatalan tidak valid.'
);

redirect('../customer/profil.php?tab=pesanan');
}

$pdo = db();

$s = $pdo->prepare(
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
flash(
'error',
'Pesanan tidak ditemukan.'
);

redirect('../customer/profil.php?tab=pesanan');
}

if (
in_array(
$o['order_status'],
['Selesai', 'Dibatalkan'],
true
)
) {
flash(
'error',
'Pesanan yang sudah selesai atau dibatalkan tidak dapat diajukan pembatalan.'
);

redirect(
'../customer/status-pesanan.php?order=' .
urlencode($orderNumber)
);
}

if (
in_array(
$o['cancellation_status'],
['Diajukan', 'Disetujui'],
true
)
) {
flash(
'error',
'Permintaan pembatalan untuk pesanan ini sudah diajukan.'
);

redirect(
'../customer/status-pesanan.php?order=' .
urlencode($orderNumber)
);
}

$reason = trim((string) ($_POST['reason'] ?? ''));

$s = $pdo->prepare(
"UPDATE orders
SET cancellation_status='Diajukan',
cancellation_reason=?
WHERE id=?"
);

$s->execute([
$reason ?: null,
$o['id']
]);

flash(
'success',
'Permintaan pembatalan sudah dikirim ke pihak toko.'
);

redirect(
'../customer/status-pesanan.php?order=' .
urlencode($orderNumber)
);
