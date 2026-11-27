<?php

require_once __DIR__ . '/../config/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
redirect('../customer/profil.php');
}

$customer = require_customer('../customer/login.php');
check_csrf();

$action = $_POST['action'] ?? '';
$pdo = db();

try {
switch ($action) {
case 'update_profile':
$name = trim((string) ($_POST['name'] ?? ''));
$email = strtolower(trim((string) ($_POST['email'] ?? '')));
$username = trim((string) ($_POST['username'] ?? ''));
$phone = normalize_phone((string) ($_POST['phone'] ?? ''));
$address = trim((string) ($_POST['address'] ?? ''));

if ($name === '' || $email === '' || $username === '') {
throw new RuntimeException('Nama, email, dan username wajib diisi.');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
throw new RuntimeException('Format email tidak valid.');
}

if (!preg_match('/^[A-Za-z0-9._-]{4,60}$/', $username)) {
throw new RuntimeException('Format username tidak valid.');
}

$s = $pdo->prepare(
'SELECT id
FROM customers
WHERE (email=? OR username=?)
AND id<>?
LIMIT 1'
);

$s->execute([
$email,
$username,
$customer['id'],
]);

if ($s->fetch()) {
throw new RuntimeException('Email atau username sudah digunakan pelanggan lain.');
}

$photo = $customer['profile_photo'];

if (
isset($_FILES['profile_photo'])
&& ($_FILES['profile_photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE
) {
$photo = upload_image(
$_FILES['profile_photo'],
'customers',
'profile'
);
}

$s = $pdo->prepare(
'UPDATE customers
SET name=?,email=?,username=?,phone=?,address=?,profile_photo=?
WHERE id=?'
);

$s->execute([
$name,
$email,
$username,
$phone ?: null,
$address ?: null,
$photo,
$customer['id'],
]);

if ($phone !== '') {
$s = $pdo->prepare(
'UPDATE orders
SET customer_id=?
WHERE customer_id IS NULL
AND customer_phone=?'
);

$s->execute([
$customer['id'],
$phone,
]);
}

$s = $pdo->prepare('SELECT * FROM customers WHERE id=?');
$s->execute([$customer['id']]);
$updated = $s->fetch();

login_customer($updated);

flash('success', 'Profil pelanggan berhasil diperbarui.');
redirect('../customer/profil.php?tab=akun');

case 'save_notification_preferences':
    $emailNotifications = isset($_POST['email_notifications']) ? 1 : 0;
    $whatsappNotifications = isset($_POST['whatsapp_notifications']) ? 1 : 0;

    $statement = $pdo->prepare(
        'UPDATE customers
         SET email_notifications = ?,
             whatsapp_notifications = ?
         WHERE id = ?'
    );

    $statement->execute([
        $emailNotifications,
        $whatsappNotifications,
        $customer['id'],
    ]);

    $statement = $pdo->prepare(
        'SELECT * FROM customers WHERE id = ? LIMIT 1'
    );
    $statement->execute([$customer['id']]);
    $updatedCustomer = $statement->fetch();

    if ($updatedCustomer) {
        login_customer($updatedCustomer);
    }

    flash('success', 'Preferensi notifikasi berhasil disimpan.');
    redirect('../customer/profil.php?tab=notifikasi');

case 'save_address':
$addressId = (int) ($_POST['address_id'] ?? 0);
$label = trim((string) ($_POST['label'] ?? 'Alamat'));
$recipient = trim((string) ($_POST['recipient_name'] ?? ''));
$phone = normalize_phone((string) ($_POST['phone'] ?? ''));
$address = trim((string) ($_POST['address'] ?? ''));
$isDefault = isset($_POST['is_default']) ? 1 : 0;

if ($recipient === '' || $phone === '' || $address === '') {
throw new RuntimeException('Nama penerima, nomor telepon, dan alamat wajib diisi.');
}

if ($isDefault) {
$s = $pdo->prepare('UPDATE customer_addresses SET is_default=0 WHERE customer_id=?');
$s->execute([$customer['id']]);
}

if ($addressId > 0) {
$s = $pdo->prepare(
'UPDATE customer_addresses
SET label=?,recipient_name=?,phone=?,address=?,is_default=?
WHERE id=? AND customer_id=?'
);
$s->execute([$label, $recipient, $phone, $address, $isDefault, $addressId, $customer['id']]);
} else {
$s = $pdo->prepare(
'INSERT INTO customer_addresses(customer_id,label,recipient_name,phone,address,is_default)
VALUES(?,?,?,?,?,?)'
);
$s->execute([$customer['id'], $label, $recipient, $phone, $address, $isDefault]);
}

flash('success', 'Alamat berhasil disimpan.');
redirect('../customer/profil.php?tab=alamat');

case 'delete_address':
$s = $pdo->prepare('DELETE FROM customer_addresses WHERE id=? AND customer_id=?');
$s->execute([(int) ($_POST['address_id'] ?? 0), $customer['id']]);
flash('success', 'Alamat berhasil dihapus.');
redirect('../customer/profil.php?tab=alamat');

case 'submit_review':
$orderId = (int) ($_POST['order_id'] ?? 0);
$serviceRating = (int) ($_POST['service_rating'] ?? 0);
$productRating = (int) ($_POST['product_rating'] ?? 0);
$comment = trim((string) ($_POST['comment'] ?? ''));

if ($orderId < 1) {
throw new RuntimeException('Pesanan tidak valid.');
}

if (
$serviceRating < 1
|| $serviceRating > 5
|| $productRating < 1
|| $productRating > 5
) {
throw new RuntimeException('Nilai pelayanan dan produk harus 1 sampai 5.');
}

$s = $pdo->prepare(
'SELECT *
FROM orders
WHERE id=? AND customer_id=? AND order_status="Selesai"
LIMIT 1'
);

$s->execute([
$orderId,
$customer['id'],
]);

$order = $s->fetch();

if (!$order) {
throw new RuntimeException('Pesanan tidak dapat diberi ulasan.');
}

$s = $pdo->prepare(
'SELECT id
FROM customer_reviews
WHERE order_id=?
LIMIT 1'
);

$s->execute([$orderId]);

if ($s->fetch()) {
throw new RuntimeException('Pesanan ini sudah memiliki ulasan.');
}

$s = $pdo->prepare(
'INSERT INTO customer_reviews(
customer_id,
order_id,
service_rating,
product_rating,
comment
) VALUES(?,?,?,?,?)'
);

$s->execute([
$customer['id'],
$orderId,
$serviceRating,
$productRating,
$comment ?: null,
]);

// Rating produk disimpan pada setiap produk di pesanan yang telah selesai.
$productItems = $pdo->prepare('SELECT product_id FROM order_items WHERE order_id=? AND product_id IS NOT NULL');
$productItems->execute([$orderId]);
$reviewProduct = $pdo->prepare('INSERT IGNORE INTO product_reviews(customer_id,order_id,product_id,rating,comment) VALUES(?,?,?,?,?)');
foreach ($productItems->fetchAll(PDO::FETCH_COLUMN) as $reviewProductId) {
    $reviewProduct->execute([$customer['id'], $orderId, (int)$reviewProductId, $productRating, $comment ?: null]);
}

flash('success', 'Terima kasih. Ulasan Anda berhasil dikirim.');
redirect('../customer/riwayat-pesanan.php');

default:
throw new RuntimeException('Aksi profil tidak valid.');
}
} catch (Throwable $e) {
flash('error', $e->getMessage());

if ($action === 'submit_review') {
redirect('../customer/riwayat-pesanan.php');
}

redirect('../customer/profil.php?tab=akun');
}
