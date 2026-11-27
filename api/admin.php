<?php
require_once __DIR__ . '/../config/config.php';

$u = require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
redirect('../admin/dashboard.php');
}

check_csrf();

$a = $_POST['action'] ?? '';
$pdo = db();

try {

switch ($a) {

case 'update_shipping_tracking':
    $orderId = (int)($_POST['order_id'] ?? 0);
    $status = trim((string)($_POST['shipping_status'] ?? ''));
    $allowedStatuses = ['Menunggu Diproses','Diproses','Dalam Pengiriman','Terkirim'];
    if ($orderId <= 0 || !in_array($status, $allowedStatuses, true)) {
        throw new RuntimeException('Data status pengiriman tidak valid.');
    }
    $orderStmt = $pdo->prepare("SELECT id, order_number FROM orders WHERE id=? AND delivery_method='delivery' LIMIT 1");
    $orderStmt->execute([$orderId]);
    $order = $orderStmt->fetch();
    if (!$order) throw new RuntimeException('Pesanan antar tidak ditemukan.');

    $pdo->beginTransaction();
    $find = $pdo->prepare('SELECT id, shipping_status FROM shipping_records WHERE order_id=? LIMIT 1');
    $find->execute([$orderId]);
    $record = $find->fetch();
    if (!$record) {
        $create = $pdo->prepare('INSERT INTO shipping_records (order_id, shipping_status) VALUES (?, ?)');
        $create->execute([$orderId, $status]);
        $shippingId = (int)$pdo->lastInsertId();
        $previousStatus = null;
    } else {
        $shippingId = (int)$record['id'];
        $previousStatus = $record['shipping_status'];
    }
    $arrival = trim((string)($_POST['estimated_arrival'] ?? ''));
    $arrival = $arrival !== '' ? str_replace('T', ' ', $arrival) . (strlen($arrival) === 16 ? ':00' : '') : null;
    $note = trim((string)($_POST['admin_note'] ?? ''));
    $courier = trim((string)($_POST['courier_name'] ?? ''));
    $phone = trim((string)($_POST['courier_phone'] ?? ''));
    $update = $pdo->prepare('UPDATE shipping_records SET shipping_status=?, estimated_arrival=?, admin_note=?, courier_name=?, courier_phone=? WHERE id=?');
    $update->execute([$status, $arrival, $note !== '' ? $note : null, $courier !== '' ? $courier : null, $phone !== '' ? $phone : null, $shippingId]);

    if ($previousStatus !== $status) {
        $history = $pdo->prepare('INSERT INTO shipping_tracking_history (shipping_id, shipping_status, note, updated_by) VALUES (?, ?, ?, ?)');
        $history->execute([$shippingId, $status, $note !== '' ? $note : 'Status pengiriman diperbarui Admin.', $u['name'] ?? 'Admin']);
    }
    $pdo->commit();
    flash('success', 'Status pengantaran berhasil diperbarui dan disinkronkan dengan tracking Customer.');
    redirect('../admin/pengiriman.php');



case 'save_product':

$id = (int) $_POST['id'];
$image = null;
$oldStock = null;
if ($id > 0) {
    $oldStockQuery = $pdo->prepare('SELECT stock FROM products WHERE id=?');
    $oldStockQuery->execute([$id]);
    $oldStockRow = $oldStockQuery->fetch();
    if ($oldStockRow) $oldStock = (int) $oldStockRow['stock'];
}

if (!empty($_FILES['image']['name'])) {
$image = upload_image(
$_FILES['image'],
'products',
'product'
);
}

$price_input = trim((string) ($_POST['price'] ?? ''));
$price_digits = preg_replace('/[^0-9]/', '', $price_input);

if ($price_digits === '') {
throw new RuntimeException('Harga wajib diisi.');
}

$price = (int) $price_digits;
$promo_input = trim((string) ($_POST['promo_price'] ?? ''));
$promo_digits = preg_replace('/[^0-9]/', '', $promo_input);
$promoPrice = $promo_digits === '' ? null : (int) $promo_digits;
if ($promoPrice !== null && ($promoPrice <= 0 || $promoPrice >= $price)) {
    throw new RuntimeException('Harga promo harus lebih besar dari Rp 0 dan lebih rendah dari harga normal.');
}

$data = [
trim($_POST['name']),
(int) $_POST['category_id'],
$price,
$promoPrice,
(int) $_POST['stock'],
trim($_POST['unit']),
trim($_POST['description']),
$_POST['status']
];

if ($id) {

if ($image) {

$s = $pdo->prepare(
'UPDATE products
SET name=?,category_id=?,price=?,promo_price=?,stock=?,unit=?,description=?,status=?,image=?
WHERE id=?'
);

$s->execute([
...$data,
$image,
$id
]);

} else {

$s = $pdo->prepare(
'UPDATE products
SET name=?,category_id=?,price=?,promo_price=?,stock=?,unit=?,description=?,status=?
WHERE id=?'
);

$s->execute([
...$data,
$id
]);
}

flash('success', 'Produk diperbarui.');

} else {

$s = $pdo->prepare(
'INSERT INTO products(name,category_id,price,promo_price,stock,unit,description,status,image)
VALUES(?,?,?,?,?,?,?,?,?)'
);

$s->execute([
...$data,
$image
]);

flash('success', 'Produk ditambahkan.');
}

// Catat perubahan stok dari menu Produk agar riwayat inventaris tetap sinkron.
// Kegagalan pencatatan (misalnya tabel belum diimpor) tidak menggagalkan simpan produk.
try {
    $savedProductId = $id;
    if (!$savedProductId) $savedProductId = (int) $pdo->lastInsertId();
    $newStock = (int) $_POST['stock'];
    $stockBefore = $oldStock ?? 0;
    if ($oldStock === null || $newStock !== $oldStock) {
        $movementType = $oldStock === null ? 'Masuk' : 'Penyesuaian';
        $movementQty = $oldStock === null ? $newStock : abs($newStock - $oldStock);
        $movementNote = $oldStock === null ? 'Stok awal dari penambahan produk' : 'Stok disesuaikan dari menu Produk';
        $movementInsert = $pdo->prepare('INSERT INTO stock_movements(product_id,movement_type,quantity,stock_before,stock_after,note,created_by) VALUES(?,?,?,?,?,?,?)');
        $movementInsert->execute([$savedProductId, $movementType, $movementQty, $stockBefore, $newStock, $movementNote, (int)($u['id'] ?? 0) ?: null]);
    }
} catch (Throwable $stockLogError) {
    // Tetap lanjut: nilai stok utama tersimpan di tabel products.
}

redirect('../admin/produk.php');

case 'delete_product':

$s = $pdo->prepare(
'DELETE FROM products WHERE id=?'
);

$s->execute([
(int) $_POST['id']
]);

flash('success', 'Produk dihapus.');

redirect('../admin/produk.php');

case 'save_category':
$id = (int)($_POST['id'] ?? 0);
$name = trim((string)($_POST['name'] ?? ''));
$description = trim((string)($_POST['description'] ?? ''));
if ($name === '') throw new RuntimeException('Nama kategori wajib diisi.');
$image = null;
if (!empty($_FILES['image']['name'])) $image = upload_image($_FILES['image'], 'categories', 'category');
if ($id > 0) {
    if ($image) {
        $s = $pdo->prepare('UPDATE categories SET name=?, description=?, image=? WHERE id=?');
        $s->execute([$name, $description ?: null, $image, $id]);
    } else {
        $s = $pdo->prepare('UPDATE categories SET name=?, description=? WHERE id=?');
        $s->execute([$name, $description ?: null, $id]);
    }
    flash('success', 'Kategori diperbarui.');
} else {
    $s = $pdo->prepare('INSERT INTO categories(name,description,image) VALUES(?,?,?)');
    $s->execute([$name, $description ?: null, $image]);
    flash('success', 'Kategori ditambahkan.');
}
redirect('../admin/kategori.php');

case 'delete_category':

$s = $pdo->prepare(
'DELETE FROM categories WHERE id=?'
);

$s->execute([
(int) $_POST['id']
]);

flash('success', 'Kategori dihapus.');

redirect('../admin/kategori.php');

case 'save_customer':
if (($u['role'] ?? '') !== 'Admin') throw new RuntimeException('Hanya Admin yang dapat mengelola pelanggan.');
$id = (int)($_POST['id'] ?? 0);
$name = trim((string)($_POST['name'] ?? ''));
$email = strtolower(trim((string)($_POST['email'] ?? '')));
$username = trim((string)($_POST['username'] ?? ''));
$phone = trim((string)($_POST['phone'] ?? ''));
$address = trim((string)($_POST['address'] ?? ''));
$status = (string)($_POST['status'] ?? 'Aktif');
$password = (string)($_POST['password'] ?? '');
if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $username === '') throw new RuntimeException('Nama, email valid, dan username wajib diisi.');
if (!in_array($status, ['Aktif','Nonaktif'], true)) throw new RuntimeException('Status pelanggan tidak valid.');
if ($id > 0) {
    if ($password !== '' && strlen($password) < 8) throw new RuntimeException('Password minimal 8 karakter.');
    if ($password !== '') {
        $q=$pdo->prepare('UPDATE customers SET name=?,email=?,username=?,phone=?,address=?,status=?,password_hash=? WHERE id=?');
        $q->execute([$name,$email,$username,$phone ?: null,$address ?: null,$status,password_hash($password,PASSWORD_DEFAULT),$id]);
    } else {
        $q=$pdo->prepare('UPDATE customers SET name=?,email=?,username=?,phone=?,address=?,status=? WHERE id=?');
        $q->execute([$name,$email,$username,$phone ?: null,$address ?: null,$status,$id]);
    }
    flash('success','Data pelanggan berhasil diperbarui.');
} else {
    if (strlen($password) < 8) throw new RuntimeException('Password minimal 8 karakter.');
    $q=$pdo->prepare('INSERT INTO customers(name,email,username,password_hash,phone,address,status) VALUES(?,?,?,?,?,?,?)');
    $q->execute([$name,$email,$username,password_hash($password,PASSWORD_DEFAULT),$phone ?: null,$address ?: null,$status]);
    flash('success','Pelanggan berhasil ditambahkan.');
}
redirect('../admin/pelanggan.php');

case 'delete_customer':
if (($u['role'] ?? '') !== 'Admin') throw new RuntimeException('Hanya Admin yang dapat menghapus pelanggan.');
$id=(int)($_POST['id'] ?? 0);
$q=$pdo->prepare('DELETE FROM customers WHERE id=?'); $q->execute([$id]);
if ($q->rowCount() < 1) throw new RuntimeException('Pelanggan tidak ditemukan.');
flash('success','Akun pelanggan dihapus. Riwayat pesanan tetap tersimpan.');
redirect('../admin/pelanggan.php');

case 'adjust_stock':
if (($u['role'] ?? '') !== 'Admin') throw new RuntimeException('Hanya Admin yang dapat mengubah stok.');
$productId=(int)($_POST['product_id'] ?? 0); $movement=(string)($_POST['movement'] ?? '');
$quantity=filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT); $note=trim((string)($_POST['note'] ?? ''));
if ($productId < 1 || $quantity === false || $quantity === null || $quantity < 0 || !in_array($movement,['in','out','adjust'],true)) throw new RuntimeException('Data penyesuaian stok tidak valid.');
if ($movement !== 'adjust' && $quantity < 1) throw new RuntimeException('Jumlah stok harus lebih dari nol.');
$pdo->beginTransaction();
try {
    $q=$pdo->prepare('SELECT stock FROM products WHERE id=? FOR UPDATE'); $q->execute([$productId]); $row=$q->fetch();
    if (!$row) throw new RuntimeException('Produk tidak ditemukan.');
    $before=(int)$row['stock'];
    $after=$movement==='in' ? $before+$quantity : ($movement==='out' ? $before-$quantity : $quantity);
    if ($after < 0) throw new RuntimeException('Stok keluar melebihi stok yang tersedia.');
    $type=['in'=>'Masuk','out'=>'Keluar','adjust'=>'Penyesuaian'][$movement];
    $q=$pdo->prepare('UPDATE products SET stock=? WHERE id=?'); $q->execute([$after,$productId]);
    $q=$pdo->prepare('INSERT INTO stock_movements(product_id,movement_type,quantity,stock_before,stock_after,note,created_by) VALUES(?,?,?,?,?,?,?)');
    $q->execute([$productId,$type,$quantity,$before,$after,$note ?: null,(int)($u['id'] ?? 0) ?: null]);
    $pdo->commit();
} catch(Throwable $e) { if($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
flash('success','Stok berhasil diperbarui dan dicatat dalam riwayat.');
redirect('../admin/stok.php');

case 'save_promotion':

$image = upload_image(
$_FILES['image'],
'promos',
'promo'
);

$s = $pdo->prepare(
'INSERT INTO promotions(title,description,image,status)
VALUES(?,?,?,?)'
);

$s->execute([
trim($_POST['title']),
trim($_POST['description']),
$image,
$_POST['status']
]);

flash('success', 'Banner promosi ditambahkan.');

redirect('../admin/promosi.php');

case 'delete_promotion':

$s = $pdo->prepare(
'DELETE FROM promotions WHERE id=?'
);

$s->execute([
(int) $_POST['id']
]);

flash('success', 'Banner dihapus.');

redirect('../admin/promosi.php');

case 'update_order':

$id = (int) ($_POST['id'] ?? 0);
$pdo->beginTransaction();

try {
    $s = $pdo->prepare('SELECT * FROM orders WHERE id=? FOR UPDATE');
    $s->execute([$id]);
    $order = $s->fetch();

    if (!$order) {
        throw new RuntimeException('Pesanan tidak ditemukan.');
    }

    $cancellationAction = $_POST['cancellation_action'] ?? 'none';

    if ($cancellationAction === 'approve') {
        if ($order['cancellation_status'] !== 'Diajukan') {
            throw new RuntimeException('Tidak ada permintaan pembatalan yang menunggu persetujuan.');
        }

        $items = $pdo->prepare(
            'SELECT product_id, quantity FROM order_items
             WHERE order_id=? AND product_id IS NOT NULL'
        );
        $items->execute([$id]);
        $restore = $pdo->prepare('UPDATE products SET stock=stock+? WHERE id=?');
        foreach ($items as $item) {
            $restore->execute([(int)$item['quantity'], (int)$item['product_id']]);
        }

        $s = $pdo->prepare(
            "UPDATE orders
             SET cancellation_status='Disetujui',
                 order_status='Dibatalkan',
                 payment_status='Dibatalkan'
             WHERE id=?"
        );
        $s->execute([$id]);

        $restoreVoucher = $pdo->prepare(
            "UPDATE claimed_coupons
             SET status='Diklaim', used_order_id=NULL, used_at=NULL
             WHERE used_order_id=?"
        );
        $restoreVoucher->execute([$id]);

    } elseif ($cancellationAction === 'reject') {
        if ($order['cancellation_status'] !== 'Diajukan') {
            throw new RuntimeException('Tidak ada permintaan pembatalan yang menunggu keputusan.');
        }
        $s = $pdo->prepare(
            "UPDATE orders SET cancellation_status='Ditolak' WHERE id=?"
        );
        $s->execute([$id]);

    } else {
        $allowedOrderStatuses = ['Baru', 'Diproses', 'Selesai', 'Dibatalkan'];
        $orderStatus = (string)($_POST['order_status'] ?? $order['order_status']);
        $estimate = trim((string)($_POST['delivery_estimate'] ?? ''));

        if (!in_array($orderStatus, $allowedOrderStatuses, true)) {
            throw new RuntimeException('Status pesanan tidak valid.');
        }

        // Status pembayaran tidak lagi dapat diubah dari formulir status pesanan.
        // Nilainya hanya berubah melalui konfirmasi bukti bayar atau persetujuan pembatalan.
        if ($order['payment_status'] === 'Dibatalkan' && $orderStatus !== 'Dibatalkan') {
            throw new RuntimeException('Pesanan yang sudah dibatalkan tidak dapat diproses kembali.');
        }

        if ($order['delivery_method'] !== 'delivery') {
            $estimate = '';
        }

        $s = $pdo->prepare(
            'UPDATE orders SET order_status=?, delivery_estimate=? WHERE id=?'
        );
        $s->execute([
            $orderStatus,
            $estimate !== '' ? $estimate : null,
            $id
        ]);

        // Catatan pengiriman baru dibuat saat Admin benar-benar mengubah
        // status pesanan menjadi Diproses (bukan saat Customer checkout).
        // Pastikan setiap pesanan antar yang berstatus Diproses memiliki
        // catatan pengiriman. Jangan bergantung pada perubahan status sebelumnya:
        // jika status pesanan sudah telanjur Diproses tetapi catatan pengiriman
        // belum terbentuk, penyimpanan ulang akan tetap membuat catatannya.
        if (
            $orderStatus === 'Diproses'
            && $order['delivery_method'] === 'delivery'
        ) {
            $previousShippingQuery = $pdo->prepare(
                'SELECT id, shipping_status
                 FROM shipping_records
                 WHERE order_id = ?
                 LIMIT 1'
            );
            $previousShippingQuery->execute([$id]);
            $previousShipping = $previousShippingQuery->fetch();

            $shipping = $pdo->prepare(
                "INSERT INTO shipping_records (order_id, shipping_status, processed_at)
                 VALUES (?, 'Diproses', NOW())
                 ON DUPLICATE KEY UPDATE
                    shipping_status = CASE
                        WHEN shipping_status = 'Menunggu Diproses' THEN 'Diproses'
                        ELSE shipping_status
                    END,
                    processed_at = COALESCE(processed_at, NOW())"
            );
            $shipping->execute([$id]);

            $shippingIdQuery = $pdo->prepare(
                'SELECT id FROM shipping_records WHERE order_id = ? LIMIT 1'
            );
            $shippingIdQuery->execute([$id]);
            $shippingId = (int) $shippingIdQuery->fetchColumn();

            $historyCount = $pdo->prepare(
                'SELECT COUNT(*) FROM shipping_tracking_history WHERE shipping_id = ?'
            );
            $historyCount->execute([$shippingId]);

            $hasHistory = (int) $historyCount->fetchColumn() > 0;
            $statusChanged = !$previousShipping
                || $previousShipping['shipping_status'] !== 'Diproses';

            if (!$hasHistory || $statusChanged) {
                $history = $pdo->prepare(
                    'INSERT INTO shipping_tracking_history
                        (shipping_id, shipping_status, note, updated_by)
                     VALUES (?, ?, ?, ?)'
                );
                $history->execute([
                    $shippingId,
                    'Diproses',
                    'Pesanan mulai diproses oleh toko.',
                    $u['name'] ?? 'Admin'
                ]);
            }
        }

        if ($orderStatus === 'Dibatalkan') {
            $restoreVoucher = $pdo->prepare(
                "UPDATE claimed_coupons
                 SET status='Diklaim', used_order_id=NULL, used_at=NULL
                 WHERE used_order_id=?"
            );
            $restoreVoucher->execute([$id]);
        }
    }

    $pdo->commit();
    flash('success', 'Status pesanan berhasil diperbarui.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $e;
}

redirect('../admin/pesanan.php?view=' . $id);

case 'confirm_order_payment':

if (($u['role'] ?? '') !== 'Admin') {
    throw new RuntimeException('Hanya Admin yang dapat mengonfirmasi pembayaran.');
}

$id = (int)($_POST['id'] ?? 0);
$pdo->beginTransaction();
try {
    $check = $pdo->prepare('SELECT * FROM orders WHERE id=? FOR UPDATE');
    $check->execute([$id]);
    $order = $check->fetch();

    if (!$order) {
        throw new RuntimeException('Pesanan tidak ditemukan.');
    }
    if ($order['order_status'] === 'Dibatalkan' || $order['cancellation_status'] === 'Disetujui'
        || $order['payment_status'] === 'Dibatalkan') {
        throw new RuntimeException('Pesanan yang dibatalkan tidak dapat dikonfirmasi pembayarannya.');
    }

    // Metode transfer/QRIS wajib memiliki bukti. Metode Tunai/COD tidak
    // membutuhkan file bukti, tetapi tetap harus dikonfirmasi Admin.
    $methodCheck = $pdo->prepare('SELECT requires_proof FROM payment_methods WHERE name = ? LIMIT 1');
    $methodCheck->execute([$order['payment_method']]);
    $methodConfig = $methodCheck->fetch();
    if (!$methodConfig) {
        throw new RuntimeException('Konfigurasi metode pembayaran pesanan tidak ditemukan.');
    }
    if ((int) $methodConfig['requires_proof'] === 1 && empty($order['payment_proof'])) {
        throw new RuntimeException('Customer belum mengunggah bukti pembayaran.');
    }
    if ($order['payment_status'] === 'Dibayar') {
        throw new RuntimeException('Pembayaran pesanan ini sudah dikonfirmasi sebelumnya.');
    }

    $update = $pdo->prepare(
        "UPDATE orders SET payment_status='Dibayar' WHERE id=?"
    );
    $update->execute([$id]);
    $pdo->commit();
    flash('success', 'Pembayaran berhasil dikonfirmasi. Status pembayaran menjadi Dibayar.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    throw $e;
}
redirect('../admin/pesanan.php?view=' . $id);

case 'save_user':

if ($u['role'] !== 'Admin') {
throw new RuntimeException(
'Hanya Admin yang dapat mengelola pengguna.'
);
}

$s = $pdo->prepare(
'INSERT INTO users(name,username,password_hash,role,status)
VALUES(?,?,?,? ,"Aktif")'
);

$s->execute([
trim($_POST['name']),
trim($_POST['username']),
password_hash(
$_POST['password'],
PASSWORD_DEFAULT
),
$_POST['role']
]);

flash('success', 'Pengguna ditambahkan.');

redirect('../admin/pengguna.php');

case 'save_coupon':

$id = (int) ($_POST['id'] ?? 0);
$code = strtoupper(trim((string) ($_POST['code'] ?? '')));
$description = trim((string) ($_POST['description'] ?? ''));
$type = $_POST['discount_type'] ?? 'percent';
$value = (float) ($_POST['discount_value'] ?? 0);
$minOrder = (float) ($_POST['min_order'] ?? 0);
$maxDiscount = (float) ($_POST['max_discount'] ?? 0);
$status = $_POST['status'] ?? 'Aktif';
$showCustomer = isset($_POST['show_customer']) ? 1 : 0;

if ($code === '' || !preg_match('/^[A-Z0-9_-]{3,50}$/', $code)) {
    throw new RuntimeException('Kode voucher wajib 3-50 karakter dan hanya boleh berisi huruf, angka, _ atau -.');
}
if (!in_array($type, ['percent', 'fixed'], true) || $value <= 0 || $minOrder < 0 || $maxDiscount < 0) {
    throw new RuntimeException('Jenis/nilai diskon atau ketentuan belanja tidak valid.');
}
if ($type === 'percent' && $value > 100) {
    throw new RuntimeException('Diskon persentase maksimal 100%.');
}
if (!in_array($status, ['Aktif', 'Nonaktif'], true)) {
    throw new RuntimeException('Status voucher tidak valid.');
}
$startRaw = trim((string) ($_POST['start_at'] ?? ''));
$endRaw = trim((string) ($_POST['end_at'] ?? ''));
$start = $startRaw !== '' ? str_replace('T', ' ', $startRaw) . (strlen($startRaw) === 16 ? ':00' : '') : null;
$end = $endRaw !== '' ? str_replace('T', ' ', $endRaw) . (strlen($endRaw) === 16 ? ':00' : '') : null;
if ($start && $end && strtotime($end) < strtotime($start)) {
    throw new RuntimeException('Tanggal berakhir voucher tidak boleh sebelum tanggal mulai.');
}
$check = $pdo->prepare('SELECT id FROM coupons WHERE code=? AND id<>? LIMIT 1');
$check->execute([$code, $id]);
if ($check->fetch()) {
    throw new RuntimeException('Kode voucher sudah digunakan. Silakan gunakan kode lain.');
}
$data = [$code, $description ?: null, $type, $value, $minOrder, $maxDiscount, $start, $end, $status, $showCustomer];
if ($id > 0) {
    $s = $pdo->prepare('UPDATE coupons SET code=?,description=?,discount_type=?,discount_value=?,min_order=?,max_discount=?,start_at=?,end_at=?,status=?,show_customer=? WHERE id=?');
    $s->execute([...$data, $id]);
    flash('success', 'Voucher promo berhasil diperbarui.');
} else {
    $s = $pdo->prepare('INSERT INTO coupons(code,description,discount_type,discount_value,min_order,max_discount,start_at,end_at,status,show_customer) VALUES(?,?,?,?,?,?,?,?,?,?)');
    $s->execute($data);
    flash('success', 'Voucher promo berhasil ditambahkan.');
}
redirect('../admin/kupon.php');

case 'toggle_coupon':

$s = $pdo->prepare(
"UPDATE coupons
SET status=IF(status='Aktif','Nonaktif','Aktif')
WHERE id=?"
);

$s->execute([
(int) $_POST['id']
]);

flash('success', 'Status kupon diperbarui.');

redirect('../admin/kupon.php');

case 'toggle_coupon_visibility':

$s = $pdo->prepare(
'UPDATE coupons
SET show_customer=IF(show_customer=1,0,1)
WHERE id=?'
);

$s->execute([
(int) $_POST['id']
]);

flash(
'success',
'Tampilan kupon untuk customer diperbarui.'
);

redirect('../admin/kupon.php');

case 'delete_coupon':

// Arsipkan kupon agar riwayat klaim dan penggunaan pelanggan tetap tersimpan.
$s = $pdo->prepare(
"UPDATE coupons SET status='Nonaktif', show_customer=0 WHERE id=?"
);

$s->execute([
(int) $_POST['id']
]);

flash('success', 'Kupon dinonaktifkan dan riwayat pelanggan tetap disimpan.');

redirect('../admin/kupon.php');

case 'toggle_user':

if ($u['role'] !== 'Admin') {
throw new RuntimeException('Akses ditolak.');
}

$id = (int) $_POST['id'];

$s = $pdo->prepare(
"UPDATE users
SET status=IF(status='Aktif','Nonaktif','Aktif')
WHERE id=?"
);

$s->execute([$id]);

flash('success', 'Status pengguna diperbarui.');

redirect('../admin/pengguna.php');

case 'save_blog_post':
if ($u['role'] !== 'Admin') {
throw new RuntimeException('Hanya Admin yang dapat mengubah pengaturan ini.');
}
$title = trim((string)($_POST['title'] ?? ''));
$excerpt = trim((string)($_POST['excerpt'] ?? ''));
$content = trim((string)($_POST['content'] ?? ''));
$status = $_POST['status'] ?? 'Draft';
$published = trim((string)($_POST['published_at'] ?? ''));
if ($title === '' || $content === '' || !in_array($status, ['Draft','Terbit'], true)) {
throw new RuntimeException('Judul, isi artikel, atau status tidak valid.');
}
$published = $published !== '' ? str_replace('T',' ',$published).(strlen($published)===16?':00':'') : null;
if ($status === 'Terbit' && !$published) $published = date('Y-m-d H:i:s');
$s = $pdo->prepare('INSERT INTO blog_posts(title,excerpt,content,status,published_at) VALUES(?,?,?,?,?)');
$s->execute([$title,$excerpt ?: null,$content,$status,$published]);
flash('success','Artikel berhasil disimpan.');
redirect('../admin/blog.php');

case 'toggle_blog_post':
if ($u['role'] !== 'Admin') {
throw new RuntimeException('Hanya Admin yang dapat mengubah pengaturan ini.');
}
$id = (int)($_POST['id'] ?? 0);
$s = $pdo->prepare("UPDATE blog_posts SET published_at=IF(status='Draft',COALESCE(published_at,NOW()),published_at), status=IF(status='Terbit','Draft','Terbit') WHERE id=?");
$s->execute([$id]);
flash('success','Status artikel diperbarui.');
redirect('../admin/blog.php');

case 'delete_blog_post':
if ($u['role'] !== 'Admin') {
throw new RuntimeException('Hanya Admin yang dapat mengubah pengaturan ini.');
}
$s = $pdo->prepare('DELETE FROM blog_posts WHERE id=?');
$s->execute([(int)($_POST['id'] ?? 0)]);
flash('success','Artikel dihapus.');
redirect('../admin/blog.php');

case 'save_payment_method':
    if (($u['role'] ?? '') !== 'Admin') {
        throw new RuntimeException('Hanya Admin yang dapat mengelola metode pembayaran.');
    }

    $id = (int) ($_POST['id'] ?? 0);
    $name = trim((string) ($_POST['name'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    $instructions = trim((string) ($_POST['instructions'] ?? ''));
    $requiresProof = isset($_POST['requires_proof']) ? 1 : 0;

    if ($name === '' || mb_strlen($name) > 100) {
        throw new RuntimeException('Nama metode pembayaran wajib diisi dan maksimal 100 karakter.');
    }

    // Ambil data lama ketika Admin sedang mengedit metode pembayaran.
    $existing = null;
    if ($id > 0) {
        $existingQuery = $pdo->prepare(
            'SELECT * FROM payment_methods WHERE id = ? LIMIT 1'
        );
        $existingQuery->execute([$id]);
        $existing = $existingQuery->fetch();

        if (!$existing) {
            throw new RuntimeException('Metode pembayaran tidak ditemukan.');
        }
    }

    // Cegah nama metode yang sama (tanpa membedakan huruf besar/kecil).
    $duplicateSql = 'SELECT id FROM payment_methods WHERE LOWER(name) = LOWER(?)';
    $duplicateParams = [$name];
    if ($id > 0) {
        $duplicateSql .= ' AND id <> ?';
        $duplicateParams[] = $id;
    }
    $duplicateSql .= ' LIMIT 1';

    $duplicateQuery = $pdo->prepare($duplicateSql);
    $duplicateQuery->execute($duplicateParams);
    if ($duplicateQuery->fetch()) {
        throw new RuntimeException('Metode pembayaran dengan nama tersebut sudah tersedia.');
    }

    // Fungsi upload_image menyimpan file ke /uploads/payment-methods/.
    $uploadedImage = upload_image(
        $_FILES['qris_image'] ?? [],
        'payment-methods',
        'qris'
    );

    // Pertahankan gambar lama apabila Admin tidak memilih file baru.
    $qrisImage = $uploadedImage ?: ($existing['qris_image'] ?? null);

    if (stripos($name, 'qris') !== false && !$qrisImage) {
        throw new RuntimeException('Silakan unggah gambar barcode QRIS terlebih dahulu.');
    }

    if ($id > 0) {
        $updateQuery = $pdo->prepare(
            'UPDATE payment_methods
             SET name = ?,
                 description = ?,
                 instructions = ?,
                 requires_proof = ?,
                 qris_image = ?
             WHERE id = ?'
        );
        $updateQuery->execute([
            $name,
            $description !== '' ? $description : null,
            $instructions !== '' ? $instructions : null,
            $requiresProof,
            $qrisImage,
            $id,
        ]);

        // Hapus file lama hanya jika gambar baru berhasil disimpan.
        $oldImage = (string) ($existing['qris_image'] ?? '');
        if (
            $uploadedImage
            && str_starts_with($oldImage, 'uploads/payment-methods/')
        ) {
            $oldImagePath = dirname(__DIR__) . '/' . $oldImage;
            if (is_file($oldImagePath)) {
                unlink($oldImagePath);
            }
        }

        flash('success', 'Metode pembayaran berhasil diperbarui.');
    } else {
        // Tabel payment_methods tidak memiliki kolom active.
        $insertQuery = $pdo->prepare(
            'INSERT INTO payment_methods
                (name, description, instructions, requires_proof, qris_image)
             VALUES (?, ?, ?, ?, ?)'
        );
        $insertQuery->execute([
            $name,
            $description !== '' ? $description : null,
            $instructions !== '' ? $instructions : null,
            $requiresProof,
            $qrisImage,
        ]);

        flash('success', 'Metode pembayaran berhasil ditambahkan.');
    }

    redirect('../admin/pembayaran.php');

case 'delete_payment_method':
    if (($u['role'] ?? '') !== 'Admin') {
        throw new RuntimeException('Hanya Admin yang dapat menghapus metode pembayaran.');
    }

    $id = (int) ($_POST['id'] ?? 0);
    if ($id < 1) {
        throw new RuntimeException('Metode pembayaran tidak valid.');
    }

    $existingQuery = $pdo->prepare(
        'SELECT qris_image FROM payment_methods WHERE id = ? LIMIT 1'
    );
    $existingQuery->execute([$id]);
    $existing = $existingQuery->fetch();

    if (!$existing) {
        throw new RuntimeException('Metode pembayaran tidak ditemukan.');
    }

    $deleteQuery = $pdo->prepare(
        'DELETE FROM payment_methods WHERE id = ?'
    );
    $deleteQuery->execute([$id]);

    // File dari assets bawaan tidak dihapus; hanya file hasil upload Admin.
    $oldImage = (string) ($existing['qris_image'] ?? '');
    if (str_starts_with($oldImage, 'uploads/payment-methods/')) {
        $oldImagePath = dirname(__DIR__) . '/' . $oldImage;
        if (is_file($oldImagePath)) {
            unlink($oldImagePath);
        }
    }

    flash('success', 'Metode pembayaran berhasil dihapus.');
    redirect('../admin/pembayaran.php');


case 'update_shipping_record':
if (($u['role'] ?? '') !== 'Admin') {
    throw new RuntimeException('Hanya Admin yang dapat mengelola pengiriman.');
}
$id = (int)($_POST['id'] ?? 0);
$status = (string)($_POST['shipping_status'] ?? '');
$allowedShippingStatuses = ['Menunggu Diproses', 'Diproses', 'Dalam Pengiriman', 'Terkirim'];
$arrivalInput = trim((string)($_POST['estimated_arrival'] ?? ''));
$note = trim((string)($_POST['admin_note'] ?? ''));
$courierName = trim((string)($_POST['courier_name'] ?? ''));
$courierPhone = normalize_phone((string)($_POST['courier_phone'] ?? ''));

if (
    $id < 1
    || !in_array($status, $allowedShippingStatuses, true)
    || mb_strlen($courierName) > 100
    || mb_strlen($courierPhone) > 25
) {
    throw new RuntimeException('Data pengiriman tidak valid.');
}
if (mb_strlen($note) > 500) {
    throw new RuntimeException('Catatan pengiriman maksimal 500 karakter.');
}
$arrival = null;
if ($arrivalInput !== '') {
    $date = DateTime::createFromFormat('Y-m-d\\TH:i', $arrivalInput);
    if (!$date || $date->format('Y-m-d\\TH:i') !== $arrivalInput) {
        throw new RuntimeException('Tanggal dan waktu estimasi tiba tidak valid.');
    }
    $arrival = $date->format('Y-m-d H:i:s');
}

$s = $pdo->prepare(
    'SELECT sr.order_id, sr.shipping_status AS previous_status,
            o.delivery_method
     FROM shipping_records sr
     JOIN orders o ON o.id = sr.order_id
     WHERE sr.id = ?
     LIMIT 1'
);
$s->execute([$id]);
$shipping = $s->fetch();
if (!$shipping || $shipping['delivery_method'] !== 'delivery') {
    throw new RuntimeException('Catatan pengiriman tidak ditemukan.');
}

$pdo->beginTransaction();
try {
    $s = $pdo->prepare(
        'UPDATE shipping_records
         SET shipping_status = ?, courier_name = ?, courier_phone = ?,
             estimated_arrival = ?, admin_note = ?
         WHERE id = ?'
    );
    $s->execute([
        $status,
        $courierName !== '' ? $courierName : null,
        $courierPhone !== '' ? $courierPhone : null,
        $arrival,
        $note !== '' ? $note : null,
        $id
    ]);

    if ($shipping['previous_status'] !== $status || $note !== '') {
        $history = $pdo->prepare(
            'INSERT INTO shipping_tracking_history
                (shipping_id, shipping_status, note, updated_by)
             VALUES (?, ?, ?, ?)'
        );
        $history->execute([
            $id,
            $status,
            $note !== '' ? $note : null,
            $u['name'] ?? 'Admin'
        ]);
    }

    // Sinkronkan estimasi kedatangan ke status pesanan Customer.
    $hariIndonesia = [
        'Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa',
        'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat',
        'Saturday' => 'Sabtu',
    ];
    $customerEstimate = null;
    if ($arrival !== null) {
        $arrivalDate = new DateTime($arrival);
        $customerEstimate = $hariIndonesia[$arrivalDate->format('l')]
            . ', ' . $arrivalDate->format('d-m-Y H:i') . ' WIB';
    }
    $s = $pdo->prepare('UPDATE orders SET delivery_estimate=? WHERE id=?');
    $s->execute([$customerEstimate, (int)$shipping['order_id']]);
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    throw $e;
}
flash('success', 'Informasi pengiriman berhasil diperbarui.');
redirect('../admin/pengiriman.php');

case 'delete_shipping_record':
if (($u['role'] ?? '') !== 'Admin') {
    throw new RuntimeException('Hanya Admin yang dapat mengelola pengiriman.');
}
$id = (int)($_POST['id'] ?? 0);
if ($id < 1) {
    throw new RuntimeException('Catatan pengiriman tidak valid.');
}
// Hanya menghapus catatan operasional pengiriman. Pesanan, item, pembayaran,
// dan riwayat Customer tetap tersimpan.
$s = $pdo->prepare('DELETE FROM shipping_records WHERE id=?');
$s->execute([$id]);
if ($s->rowCount() < 1) {
    throw new RuntimeException('Catatan pengiriman tidak ditemukan.');
}
flash('success', 'Catatan pengiriman dihapus. Riwayat pesanan Customer tetap tersimpan.');
redirect('../admin/pengiriman.php');

case 'save_shipping_option':
if ($u['role'] !== 'Admin') {
throw new RuntimeException('Hanya Admin yang dapat mengubah pengaturan ini.');
}
$id = (int)($_POST['id'] ?? 0);
$fee = (float)($_POST['fee'] ?? -1);
$active = (int)($_POST['active'] ?? 0);
$label = trim((string)($_POST['label'] ?? ''));
$description = trim((string)($_POST['description'] ?? ''));
if ($id < 1 || $fee < 0 || $label === '' || !in_array($active,[0,1],true)) {
throw new RuntimeException('Data metode pengiriman tidak valid.');
}
$s = $pdo->prepare('UPDATE shipping_options SET label=?,fee=?,description=?,active=? WHERE id=?');
$s->execute([$label,$fee,$description ?: null,$active,$id]);
flash('success','Pengaturan pengiriman diperbarui.');
redirect('../admin/pengiriman.php');


case 'update_return_exchange':
if (($u['role'] ?? '') !== 'Admin') {
    throw new RuntimeException('Hanya Admin yang dapat mengelola pengembalian dan penukaran.');
}
$id = (int)($_POST['id'] ?? 0);
$status = trim((string)($_POST['status'] ?? ''));
$note = trim((string)($_POST['admin_note'] ?? ''));
$allowed = ['Diajukan','Menunggu Barang','Diperiksa','Disetujui','Ditolak','Selesai'];
if ($id < 1 || !in_array($status, $allowed, true) || mb_strlen($note) > 1000) {
    throw new RuntimeException('Data pengembalian atau penukaran tidak valid.');
}
$stmt = $pdo->prepare('UPDATE return_exchange_requests SET status=?, admin_note=? WHERE id=?');
$stmt->execute([$status, $note !== '' ? $note : null, $id]);
if ($stmt->rowCount() < 1) {
    $stmt = $pdo->prepare('SELECT id FROM return_exchange_requests WHERE id=?');
    $stmt->execute([$id]);
    if (!$stmt->fetch()) throw new RuntimeException('Pengajuan tidak ditemukan.');
}
flash('success', 'Status pengembalian atau penukaran berhasil diperbarui.');
redirect('../admin/pengembalian-penukaran.php?detail=' . $id . '#detail');

default:
    throw new RuntimeException('Aksi Admin tidak dikenali.');
}
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    flash('error', $e->getMessage());

    $redirectTo = '../admin/dashboard.php';
    if (in_array($a, ['save_customer', 'delete_customer'], true)) {
        $redirectTo = '../admin/pelanggan.php';
    } elseif ($a === 'adjust_stock') {
        $redirectTo = '../admin/stok.php';
    } elseif (in_array($a, ['save_category', 'delete_category'], true)) {
        $redirectTo = '../admin/kategori.php';
    } elseif (in_array($a, ['save_payment_method', 'delete_payment_method'], true)) {
        $redirectTo = '../admin/pembayaran.php';
    } elseif (in_array($a, ['update_order', 'confirm_order_payment'], true)) {
        $redirectTo = '../admin/pesanan.php';
    } elseif (in_array($a, ['save_shipping_option', 'update_shipping_record', 'delete_shipping_record', 'update_shipping_tracking'], true)) {
        $redirectTo = '../admin/pengiriman.php';
    } elseif ($a === 'update_return_exchange') {
        $redirectTo = '../admin/pengembalian-penukaran.php';
    } elseif (in_array($a, ['save_blog_post', 'toggle_blog_post', 'delete_blog_post'], true)) {
        $redirectTo = '../admin/blog.php';
    }

    redirect($redirectTo);
}
