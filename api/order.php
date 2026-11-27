<?php

require_once __DIR__ . '/../config/config.php';

$customer = require_customer('../customer/login.php');

if (
$_SERVER['REQUEST_METHOD'] !== 'POST'
|| empty($_SESSION['cart'])
) {
redirect('../customer/keranjang.php');
}

check_csrf();

$name = trim((string) ($_POST['customer_name'] ?? ''));
$phone = normalize_phone(
(string) ($_POST['customer_phone'] ?? '')
);
$address = trim(
(string) ($_POST['customer_address'] ?? '')
);
$delivery = $_POST['delivery_method'] ?? 'pickup';
$savedAddressId = (int) ($_POST['saved_address_id'] ?? 0);
$shippingService = (string)($_POST['shipping_service'] ?? 'regular');
$manualDistance = trim((string)($_POST['manual_distance_km'] ?? ''));
$manualDistance = $manualDistance !== '' && is_numeric($manualDistance) ? (float)$manualDistance : null;
$deliveryLat = null; $deliveryLng = null;

if (
!$name
|| !$phone
|| !in_array($delivery, ['pickup', 'delivery'], true)
|| ($delivery === 'delivery' && (($address === '' && $savedAddressId < 1) || !in_array($shippingService,['instant','regular'],true) || $manualDistance===null || $manualDistance<=0))
) {
flash(
'error',
'Data checkout belum lengkap.'
);

redirect('../customer/checkout.php');
}

$pdo = db();

// Alamat hanya dibutuhkan untuk metode Diantar. Untuk Ambil di Tempat,
// simpan NULL agar data alamat tidak menjadi syarat checkout.
if ($delivery === 'pickup') {
    $address = null;
    $deliveryLat = null;
    $deliveryLng = null;
} elseif ($savedAddressId > 0) {
    $addressQuery = $pdo->prepare(
        'SELECT recipient_name, phone, address
         FROM customer_addresses
         WHERE id = ? AND customer_id = ?
         LIMIT 1'
    );
    $addressQuery->execute([$savedAddressId, $customer['id']]);
    $savedAddress = $addressQuery->fetch();

    if (!$savedAddress) {
        flash('error', 'Alamat tersimpan tidak valid. Silakan pilih alamat lain.');
        redirect('../customer/checkout.php');
    }

    $name = trim((string) $savedAddress['recipient_name']);
    $phone = normalize_phone((string) $savedAddress['phone']);
    $address = trim((string) $savedAddress['address']);

    if ($name === '' || $phone === '' || $address === '') {
        flash('error', 'Data alamat tersimpan belum lengkap. Silakan perbarui alamat.');
        redirect('../customer/checkout.php');
    }
}


$pdo->beginTransaction();

try {

$cart = $_SESSION['cart'];

$in = implode(
',',
array_fill(
0,
count($cart),
'?'
)
);

$s = $pdo->prepare(
"SELECT *
FROM products
WHERE id IN ($in)
AND status='Aktif'
FOR UPDATE"
);

$s->execute(array_keys($cart));

$products = $s->fetchAll();

if (count($products) !== count($cart)) {
throw new RuntimeException(
'Ada produk di keranjang yang sudah tidak tersedia.'
);
}

$shippingQuery = $pdo->prepare('SELECT fee FROM shipping_options WHERE method=? AND active=1 LIMIT 1');
$shippingQuery->execute([$delivery]);
$shippingOption = $shippingQuery->fetch();
if (!$shippingOption) throw new RuntimeException('Metode pengiriman tersebut sedang tidak tersedia.');
$shippingFee = (float)$shippingOption['fee'];
$deliveryDistance = null;
if ($delivery === 'delivery') {
    $deliveryDistance = round((float)$manualDistance, 2);
    $settings=[]; foreach($pdo->query('SELECT setting_key,setting_value FROM shipping_settings')->fetchAll() as $row) $settings[$row['setting_key']]=$row['setting_value'];
    $prefix=$shippingService; $max=(float)($settings[$prefix.'_max_distance_km']??0);
    if($max>0 && $deliveryDistance>$max) throw new RuntimeException('Jarak melewati batas layanan '.ucfirst($shippingService).' ('.$max.' km). Silakan pilih layanan lain atau Ambil di Agen.');
    $base=(float)($settings[$prefix.'_base_fee']??0); $included=(float)($settings[$prefix.'_included_km']??0); $per=(float)($settings[$prefix.'_per_km']??0); $minimum=(float)($settings[$prefix.'_minimum_fee']??0);
    $shippingFee=max($minimum,$base+ceil(max(0,$deliveryDistance-$included))*$per);
} else { $shippingService=null; $manualDistance=null; }

$total = 0;
$lines = [];

foreach ($products as $product) {

$quantity = (int) $cart[$product['id']];

if (
$quantity < 1
|| $quantity > $product['stock']
) {
throw new RuntimeException(
'Stok produk ' .
$product['name'] .
' tidak mencukupi.'
);
}

$effectivePrice = product_price($product);
$line = $quantity * $effectivePrice;

$total += $line;

$lines[] = [
$product,
$quantity,
$line,
$effectivePrice,
];
}

$number =
'AYA-' .
date('Ymd-His') .
'-' .
random_int(100, 999);

$s = $pdo->prepare(
'INSERT INTO orders(
customer_id,
order_number,
customer_name,
customer_phone,
customer_address,
delivery_lat,
delivery_lng,
delivery_distance_km,
delivery_method,
shipping_service,
manual_distance_km,
subtotal,
shipping_fee,
total
) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
);

$s->execute([
$customer['id'],
$number,
$name,
$phone,
$address,
$deliveryLat,
$deliveryLng,
$deliveryDistance,
$delivery,
$shippingService,
$manualDistance,
$total,
$shippingFee,
$total + $shippingFee,
]);

$orderId = (int) $pdo->lastInsertId();

// Catatan pengiriman belum dibuat di tahap checkout.
// Catatan baru dibuat Admin saat status pesanan diubah menjadi Diproses.

$itemStatement = $pdo->prepare(
'INSERT INTO order_items(
order_id,
product_id,
product_name,
price,
quantity,
unit,
total
) VALUES(?,?,?,?,?,?,?)'
);

$stockStatement = $pdo->prepare(
'UPDATE products
SET stock=stock-?
WHERE id=?'
);

foreach ($lines as [$product, $quantity, $line, $effectivePrice]) {

$itemStatement->execute([
$orderId,
$product['id'],
$product['name'],
$effectivePrice,
$quantity,
$product['unit'],
$line,
]);

$stockStatement->execute([
$quantity,
$product['id'],
]);
}

$pdo->commit();

$_SESSION['cart'] = [];
$_SESSION['pending_order'] = $orderId;

remember_customer_phone($phone);

redirect('../customer/pembayaran.php');

} catch (Throwable $e) {

if ($pdo->inTransaction()) {
$pdo->rollBack();
}

flash(
'error',
$e->getMessage()
);

redirect('../customer/checkout.php');
}
