<?php
$page_title = 'Kategori';
require_once __DIR__ . '/../config/config.php';
$u = require_role('Admin');
$pdo = db();
$editId = (int)($_GET['edit'] ?? 0);
$editing = null;
if ($editId > 0) {
    $q = $pdo->prepare('SELECT * FROM categories WHERE id=?'); $q->execute([$editId]); $editing = $q->fetch();
    if (!$editing) { flash('error','Kategori tidak ditemukan.'); redirect('kategori.php'); }
}
$cats = $pdo->query('SELECT c.*, COUNT(p.id) products_count FROM categories c LEFT JOIN products p ON p.category_id=c.id GROUP BY c.id ORDER BY c.name')->fetchAll();
require '_head.php';
?>
<div class="admin-top"><div><span class="eyebrow">KATALOG</span><h1>Manajemen Kategori</h1><p class="muted">Kelola nama, deskripsi, dan gambar kategori produk.</p></div></div>
<div class="admin-card" id="form-kategori"><h2><?= $editing ? 'Edit Kategori' : 'Tambah Kategori' ?></h2>
<form class="form-grid" method="post" action="../api/admin.php" enctype="multipart/form-data">
<input type="hidden" name="action" value="save_category"><input type="hidden" name="id" value="<?= (int)($editing['id'] ?? 0) ?>"><?= csrf_field() ?>
<div class="field"><label>Nama Kategori</label><input name="name" maxlength="100" required value="<?= e($editing['name'] ?? '') ?>"></div>
<div class="field"><label>Deskripsi</label><input name="description" maxlength="255" value="<?= e($editing['description'] ?? '') ?>"></div>
<div class="field full"><label>Gambar Kategori (JPG/PNG/WEBP, maks. 4 MB)</label><input type="file" name="image" accept="image/jpeg,image/png,image/webp"></div>
<?php if (!empty($editing['image'])): ?><div class="field full"><img class="thumb" style="width:110px;height:90px" src="../<?= e($editing['image']) ?>" alt="Gambar kategori"></div><?php endif; ?>
<div class="actions full"><button class="btn btn-primary" type="submit"><?= $editing ? 'Simpan Perubahan' : 'Tambah Kategori' ?></button><?php if($editing): ?><a class="btn btn-outline" href="kategori.php">Batal</a><?php endif; ?></div>
</form></div>
<div class="admin-card"><h2>Daftar Kategori</h2><div class="table-wrap"><table class="table"><thead><tr><th>Gambar</th><th>Nama</th><th>Deskripsi</th><th>Jumlah Produk</th><th>Aksi</th></tr></thead><tbody>
<?php foreach($cats as $c): ?><tr><td><?php if($c['image']): ?><img class="thumb" src="../<?= e($c['image']) ?>" alt=""><?php else: ?><span class="muted">Belum ada</span><?php endif; ?></td><td><b><?= e($c['name']) ?></b></td><td><?= e($c['description'] ?? '-') ?></td><td><?= (int)$c['products_count'] ?></td><td><div class="actions"><a class="btn btn-outline btn-sm" href="kategori.php?edit=<?= (int)$c['id'] ?>#form-kategori">Edit</a><form method="post" action="../api/admin.php" onsubmit="return confirm('Hapus kategori ini? Produk terkait akan menjadi tanpa kategori.')"><input type="hidden" name="action" value="delete_category"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><?= csrf_field() ?><button class="btn btn-danger btn-sm">Hapus</button></form></div></td></tr><?php endforeach; ?>
<?php if(!$cats): ?><tr><td colspan="5" class="muted">Belum ada kategori.</td></tr><?php endif; ?></tbody></table></div></div>
<?php require '_foot.php'; ?>