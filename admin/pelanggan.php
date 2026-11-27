<?php
$page_title='Manajemen Pelanggan';
require_once __DIR__ . '/../config/config.php';
$u = require_role('Admin');
$pdo=db(); $editId=(int)($_GET['edit']??0); $editing=null;
if($editId){$q=$pdo->prepare('SELECT id,name,email,username,phone,address,status FROM customers WHERE id=?');$q->execute([$editId]);$editing=$q->fetch();if(!$editing){flash('error','Pelanggan tidak ditemukan.');redirect('pelanggan.php');}}
$keyword=trim((string)($_GET['q']??''));
$sql="SELECT c.*,COUNT(DISTINCT o.id) order_count,COALESCE(SUM(CASE WHEN o.order_status <> 'Dibatalkan' THEN o.total ELSE 0 END),0) total_order FROM customers c LEFT JOIN orders o ON o.customer_id=c.id";
$params=[]; if($keyword!==''){$sql.=' WHERE c.name LIKE ? OR c.email LIKE ? OR c.phone LIKE ?';$like='%'.$keyword.'%';$params=[$like,$like,$like];}
$sql.=' GROUP BY c.id ORDER BY c.created_at DESC';$q=$pdo->prepare($sql);$q->execute($params);$customers=$q->fetchAll();
require '_head.php';
?>
<div class="admin-top"><div><span class="eyebrow">DATA CUSTOMER</span><h1>Manajemen Pelanggan</h1><p class="muted">Kelola data akun pelanggan dan lihat riwayat transaksinya.</p></div></div>
<div class="admin-card" id="form-pelanggan"><h2><?= $editing?'Edit Pelanggan':'Tambah Pelanggan' ?></h2>
<form class="form-grid" method="post" action="../api/admin.php"><input type="hidden" name="action" value="save_customer"><input type="hidden" name="id" value="<?= (int)($editing['id']??0) ?>"><?= csrf_field() ?>
<div class="field"><label>Nama Lengkap</label><input name="name" maxlength="120" required value="<?= e($editing['name']??'') ?>"></div>
<div class="field"><label>Email</label><input type="email" name="email" maxlength="160" required value="<?= e($editing['email']??'') ?>"></div>
<div class="field"><label>Username</label><input name="username" maxlength="60" required value="<?= e($editing['username']??'') ?>"></div>
<div class="field"><label>Nomor Telepon</label><input name="phone" maxlength="30" value="<?= e($editing['phone']??'') ?>"></div>
<div class="field"><label>Password <?= $editing?'(kosongkan jika tidak diganti)':'' ?></label><input type="password" name="password" minlength="8" <?= $editing?'':'required' ?> autocomplete="new-password"></div>
<div class="field"><label>Status</label><select name="status"><option value="Aktif" <?= ($editing['status']??'Aktif')==='Aktif'?'selected':'' ?>>Aktif</option><option value="Nonaktif" <?= ($editing['status']??'')==='Nonaktif'?'selected':'' ?>>Nonaktif</option></select></div>
<div class="field full"><label>Alamat</label><textarea name="address" rows="3"><?= e($editing['address']??'') ?></textarea></div>
<div class="actions full"><button class="btn btn-primary" type="submit"><?= $editing?'Simpan Perubahan':'Tambah Pelanggan' ?></button><?php if($editing): ?><a class="btn btn-outline" href="pelanggan.php">Batal</a><?php endif; ?></div></form></div>
<div class="admin-card"><div class="section-head"><div><h2>Daftar Pelanggan</h2><p class="muted">Jumlah data: <?= count($customers) ?> pelanggan</p></div><form method="get" class="actions"><input name="q" placeholder="Cari nama/email/telepon" value="<?= e($keyword) ?>"><button class="btn btn-outline">Cari</button></form></div>
<div class="table-wrap"><table class="table"><thead><tr><th>Pelanggan</th><th>Kontak</th><th>Alamat</th><th>Pesanan</th><th>Total Transaksi</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
<?php foreach($customers as $c): ?><tr><td><b><?= e($c['name']) ?></b><br><small><?= e($c['username']) ?></small></td><td><?= e($c['email']) ?><br><small><?= e($c['phone']??'-') ?></small></td><td><?= e($c['address']??'-') ?></td><td><?= (int)$c['order_count'] ?></td><td><?= rupiah($c['total_order']) ?></td><td><span class="status <?= $c['status']==='Aktif'?'':'off' ?>"><?= e($c['status']) ?></span></td><td><div class="actions"><a class="btn btn-outline btn-sm" href="riwayat-pelanggan.php?id=<?= (int)$c['id'] ?>">Riwayat</a><a class="btn btn-outline btn-sm" href="pelanggan.php?edit=<?= (int)$c['id'] ?>#form-pelanggan">Edit</a><form method="post" action="../api/admin.php" onsubmit="return confirm('Hapus akun pelanggan ini? Riwayat pesanan tetap disimpan.')"><input type="hidden" name="action" value="delete_customer"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><?= csrf_field() ?><button class="btn btn-danger btn-sm">Hapus</button></form></div></td></tr><?php endforeach; ?>
<?php if(!$customers): ?><tr><td colspan="7" class="muted">Data pelanggan tidak ditemukan.</td></tr><?php endif; ?></tbody></table></div></div>
<?php require '_foot.php'; ?>