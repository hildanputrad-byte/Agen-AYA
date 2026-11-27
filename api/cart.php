<?php

require_once __DIR__ . '/../config/config.php';

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
$_SESSION['cart'] = [];
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

$id = (int) (
$_POST['product_id']
?? $_GET['product_id']
?? 0
);

$removeId = (int) ($_POST['remove_id'] ?? 0);

if ($removeId > 0) {
unset($_SESSION['cart'][$removeId]);

flash(
'success',
'Produk dihapus dari keranjang.'
);

redirect('../customer/keranjang.php');
}

if ($action === 'remove') {
if ($id > 0) {
unset($_SESSION['cart'][$id]);
}

flash(
'success',
'Produk dihapus dari keranjang.'
);
}

elseif ($action === 'add') {
$qty = max(
1,
(int) ($_POST['qty'] ?? 1)
);

$stmt = db()->prepare(
"SELECT id, stock
FROM products
WHERE id = ?
AND status = 'Aktif'"
);

$stmt->execute([$id]);

$product = $stmt->fetch();

if (
!$product ||
(int) $product['stock'] < 1
) {
flash(
'error',
'Produk tidak tersedia.'
);
} else {
$currentQty = (int) (
$_SESSION['cart'][$id] ?? 0
);

$_SESSION['cart'][$id] = min(
(int) $product['stock'],
$currentQty + $qty
);

flash(
'success',
'Produk ditambahkan ke keranjang.'
);
}
}

elseif ($action === 'update') {
foreach (
($_POST['qtys'] ?? []) as $pid => $quantity
) {
$pid = (int) $pid;
$quantity = (int) $quantity;

if ($pid < 1) {
continue;
}

$stmt = db()->prepare(
"SELECT stock
FROM products
WHERE id = ?"
);

$stmt->execute([$pid]);

$stock = (int) (
$stmt->fetchColumn() ?? 0
);

if ($quantity <= 0 || $stock <= 0) {
unset($_SESSION['cart'][$pid]);
continue;
}

$_SESSION['cart'][$pid] = min(
$stock,
$quantity
);
}

flash(
'success',
'Keranjang diperbarui.'
);
}

redirect('../customer/keranjang.php');
