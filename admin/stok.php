<?php
$page_title='Manajemen Stok'; require '_head.php';
if (($u['role'] ?? '') !== 'Admin') { http_response_code(403); exit('Akses ditolak.'); }
$pdo=db();
// Ambil data produk secara terpisah dari riwayat. Jika tabel riwayat belum
// tersedia, daftar produk tetap tampil dan tidak dianggap kosong.
$products=[];
$history=[];
$history_error=false;
try {
    $products=$pdo->query('SELECT p.id,p.name,p.stock,p.unit,p.status,c.name category_name FROM products p LEFT JOIN categories c ON c.id=p.category_id ORDER BY p.name')->fetchAll();
} catch(Throwable $e) {
    $product_error=true;
}
try {
    $history=$pdo->query('SELECT sm.*,p.name product_name FROM stock_movements sm JOIN products p ON p.id=sm.product_id ORDER BY sm.created_at DESC LIMIT 30')->fetchAll();
} catch(Throwable $e) {
    $history_error=true;
}
$low=count(array_filter($products,fn($p)=>(int)$p['stock']>0&&(int)$p['stock']<=5));
$empty=count(array_filter($products,fn($p)=>(int)$p['stock']<=0));
?>
<div class="admin-top"><div><span class="eyebrow">INVENTARIS</span><h1>Manajemen Stok</h1><p class="muted">Pantau persediaan gas LPG dan air mineral, catat stok masuk maupun keluar.</p></div></div>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:14px"><div class="admin-card"><small class="muted">Jenis Produk</small><h2><?= count($products) ?></h2></div><div class="admin-card"><small class="muted">Stok Menipis (≤ 5)</small><h2><?= $low ?></h2></div><div class="admin-card"><small class="muted">Stok Habis</small><h2><?= $empty ?></h2></div></div>
<div class="admin-card"><h2>Daftar Stok Produk</h2><?php if(!empty($product_error)): ?><div class="alert alert-danger">Data produk gagal dimuat. Periksa tabel products dan koneksi database.</div><?php endif; ?><div class="table-wrap"><table class="table"><thead><tr><th>Produk</th><th>Kategori</th><th>Stok Saat Ini</th><th>Status Stok</th><th>Penyesuaian Stok</th></tr></thead><tbody>
<?php foreach($products as $p): $stock=(int)$p['stock']; ?><tr><td><b><?= e($p['name']) ?></b></td><td><?= e($p['category_name']??'-') ?></td><td><b><?= $stock ?> <?= e($p['unit']) ?></b></td><td><?php if($stock<=0): ?><span class="status off">Habis</span><?php elseif($stock<=5): ?><span class="status" style="background:#fff2d8;color:#8a5a00">Menipis</span><?php else: ?><span class="status">Tersedia</span><?php endif; ?></td><td><form method="post" action="../api/admin.php" class="actions" style="align-items:center"><input type="hidden" name="action" value="adjust_stock"><input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>"><?= csrf_field() ?><select name="movement" style="max-width:120px"><option value="in">Stok Masuk</option><option value="out">Stok Keluar</option><option value="adjust">Atur Stok</option></select><input type="number" name="quantity" min="0" step="1" required placeholder="Jumlah" style="max-width:100px"><input name="note" maxlength="255" placeholder="Catatan (opsional)" style="max-width:160px"><button class="btn btn-primary btn-sm">Simpan</button></form></td></tr><?php endforeach; ?>
<?php if(!$products): ?><tr><td colspan="5" class="muted">Belum ada produk.</td></tr><?php endif; ?></tbody></table></div></div>
<div class="admin-card"><h2>Riwayat Perubahan Stok</h2><?php if(!empty($history_error)): ?><div class="alert alert-warning">Tabel riwayat stok belum tersedia atau belum diperbarui. Daftar produk di atas tetap tersinkron.</div><?php endif; ?><div class="table-wrap"><table class="table"><thead><tr><th>Waktu</th><th>Produk</th><th>Jenis</th><th>Jumlah</th><th>Stok Akhir</th><th>Catatan</th></tr></thead><tbody><?php foreach($history as $h): ?><tr><td><?= e(date('d-m-Y H:i',strtotime($h['created_at']))) ?></td><td><?= e($h['product_name']) ?></td><td><?= e($h['movement_type']) ?></td><td><?= (int)$h['quantity'] ?></td><td><?= (int)$h['stock_after'] ?></td><td><?= e($h['note']??'-') ?></td></tr><?php endforeach; ?><?php if(!$history): ?><tr><td colspan="6" class="muted">Belum ada riwayat perubahan stok.</td></tr><?php endif; ?></tbody></table></div></div>
<?php require '_foot.php'; ?>