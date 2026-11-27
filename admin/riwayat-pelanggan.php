<?php
$page_title='Riwayat Pesanan Pelanggan';
require_once __DIR__ . '/../config/config.php';
$u = require_role('Admin');
$pdo=db();$id=(int)($_GET['id']??0);$q=$pdo->prepare('SELECT id,name,email,phone FROM customers WHERE id=?');$q->execute([$id]);$customer=$q->fetch();if(!$customer){flash('error','Pelanggan tidak ditemukan.');redirect('pelanggan.php');}
$q=$pdo->prepare('SELECT id,order_number,delivery_method,payment_method,payment_status,order_status,total,created_at FROM orders WHERE customer_id=? ORDER BY created_at DESC');$q->execute([$id]);$orders=$q->fetchAll();
require '_head.php';
?>
<div class="admin-top"><div><span class="eyebrow">DATA CUSTOMER</span><h1>Riwayat Pesanan</h1><p class="muted"><?= e($customer['name']) ?> · <?= e($customer['email']) ?> · <?= e($customer['phone']??'-') ?></p></div><a class="btn btn-outline" href="pelanggan.php">Kembali</a></div>
<div class="admin-card"><div class="table-wrap"><table class="table"><thead><tr><th>No. Pesanan</th><th>Tanggal</th><th>Pengiriman</th><th>Pembayaran</th><th>Status Pembayaran</th><th>Status Pesanan</th><th>Total</th><th>Detail</th></tr></thead><tbody>
<?php foreach($orders as $o): ?><tr><td><b><?= e($o['order_number']) ?></b></td><td><?= e(date('d-m-Y H:i',strtotime($o['created_at']))) ?></td><td><?= $o['delivery_method']==='delivery'?'Diantar':'Ambil di Tempat' ?></td><td><?= e($o['payment_method']) ?></td><td><?= e($o['payment_status']) ?></td><td><?= e($o['order_status']) ?></td><td><?= rupiah($o['total']) ?></td><td><a class="btn btn-outline btn-sm" href="pesanan.php?view=<?= (int)$o['id'] ?>">Lihat Pesanan</a></td></tr><?php endforeach; ?>
<?php if(!$orders): ?><tr><td colspan="8" class="muted">Pelanggan belum memiliki pesanan.</td></tr><?php endif; ?></tbody></table></div></div><?php require '_foot.php'; ?>