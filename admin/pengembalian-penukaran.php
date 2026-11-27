<?php
declare(strict_types=1);
$page_title = 'Pengembalian & Penukaran';
require_once __DIR__ . '/_head.php';

$pdo = db();
$statuses = ['Diajukan', 'Menunggu Barang', 'Diperiksa', 'Disetujui', 'Ditolak', 'Selesai'];
$filter = trim((string)($_GET['status'] ?? ''));
$type = trim((string)($_GET['jenis'] ?? ''));
$search = trim((string)($_GET['q'] ?? ''));
$detailId = (int)($_GET['detail'] ?? 0);
$editing = null;
$detail = null;
$items = [];

try {
    $where = [];
    $params = [];
    if ($filter !== '' && in_array($filter, $statuses, true)) { $where[] = 'r.status=?'; $params[] = $filter; }
    if (in_array($type, ['Pengembalian','Penukaran'], true)) { $where[] = 'r.jenis=?'; $params[] = $type; }
    if ($search !== '') { $where[] = '(o.order_number LIKE ? OR o.customer_name LIKE ? OR r.id=?)'; $params[] = "%$search%"; $params[] = "%$search%"; $params[] = ctype_digit($search) ? (int)$search : 0; }
    $sql = "SELECT r.*, o.order_number, o.customer_name, o.customer_phone, o.customer_address
            FROM return_exchange_requests r JOIN orders o ON o.id=r.order_id";
    if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
    $sql .= ' ORDER BY r.created_at DESC';
    $stmt = $pdo->prepare($sql); $stmt->execute($params); $records = $stmt->fetchAll();

    $counts = $pdo->query("SELECT COUNT(*) total,
        SUM(status IN ('Diajukan','Menunggu Barang','Diperiksa')) pending,
        SUM(status='Disetujui') approved, SUM(status='Selesai') done
        FROM return_exchange_requests")->fetch();

    if ($detailId > 0) {
        $stmt = $pdo->prepare("SELECT r.*, o.order_number, o.customer_name, o.customer_phone, o.customer_address, o.total order_total, o.created_at order_date
            FROM return_exchange_requests r JOIN orders o ON o.id=r.order_id WHERE r.id=?");
        $stmt->execute([$detailId]); $detail = $stmt->fetch();
        if ($detail) {
            $stmt = $pdo->prepare('SELECT product_name, quantity, unit, price, total FROM order_items WHERE order_id=?');
            $stmt->execute([(int)$detail['order_id']]); $items = $stmt->fetchAll();
        }
    }
} catch (PDOException $e) {
    $records = []; $counts = ['total'=>0,'pending'=>0,'approved'=>0,'done'=>0];
    $tableMissing = true;
}
$flash = take_flash();
$fmt = static fn($v) => $v ? date('d/m/Y H:i', strtotime($v)) : '-';
?>
<div class="admin-top"><div><span class="eyebrow">TRANSAKSI TOKO</span><h1>Manajemen Pengembalian & Penukaran</h1><p class="muted">Pantau pengajuan pelanggan, periksa detail transaksi, dan perbarui status pengembalian atau penukaran.</p></div></div>
<?php if ($flash): ?><div class="flash <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
<?php if (!empty($tableMissing)): ?>
<div class="admin-card"><h2>Database belum disiapkan</h2><p class="muted">Jalankan file <b>database/pengembalian_penukaran.sql</b> melalui phpMyAdmin atau MySQL terlebih dahulu.</p></div>
<?php else: ?>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:14px;margin-bottom:18px">
<div class="admin-card"><small class="muted">Total pengajuan</small><h2><?= (int)$counts['total'] ?></h2></div>
<div class="admin-card"><small class="muted">Perlu ditindaklanjuti</small><h2><?= (int)$counts['pending'] ?></h2></div>
<div class="admin-card"><small class="muted">Disetujui</small><h2><?= (int)$counts['approved'] ?></h2></div>
<div class="admin-card"><small class="muted">Selesai</small><h2><?= (int)$counts['done'] ?></h2></div>
</div>
<?php if ($detail): ?>
<div class="admin-card" id="detail">
<div class="section-head"><div><h2>Detail Pengembalian & Penukaran</h2><p class="muted"><?= e($detail['order_number']) ?> · Pengajuan #<?= (int)$detail['id'] ?></p></div><a class="btn btn-outline" href="pengembalian-penukaran.php">Kembali ke daftar</a></div>
<div class="form-grid">
<div class="field"><label>Nama pelanggan</label><p><?= e($detail['customer_name']) ?></p></div>
<div class="field"><label>Nomor telepon</label><p><?= e($detail['customer_phone']) ?></p></div>
<div class="field"><label>Jenis permintaan</label><p><b><?= e($detail['jenis']) ?></b></p></div>
<div class="field"><label>Tanggal pengajuan</label><p><?= e($fmt($detail['created_at'])) ?></p></div>
<div class="field full"><label>Alamat pelanggan</label><p><?= nl2br(e($detail['customer_address'])) ?></p></div>
<div class="field full"><label>Produk dalam pesanan</label><div class="table-wrap"><table class="table"><thead><tr><th>Produk</th><th>Jumlah</th><th>Harga</th><th>Total</th></tr></thead><tbody><?php foreach($items as $it): ?><tr><td><?= e($it['product_name']) ?></td><td><?= (int)$it['quantity'] ?> <?= e($it['unit']) ?></td><td><?= rupiah((float)$it['price']) ?></td><td><?= rupiah((float)$it['total']) ?></td></tr><?php endforeach; ?></tbody></table></div></div>
<div class="field full"><label>Alasan pengajuan</label><p><?= nl2br(e($detail['alasan'])) ?></p></div>
<div class="field full"><label>Produk yang diminta (khusus penukaran)</label><p><?= e($detail['produk_pengganti'] ?: '-') ?></p></div>
<div class="field full"><label>Bukti / catatan pelanggan</label><p><?= nl2br(e($detail['bukti_catatan'] ?: '-')) ?></p></div>
<div class="field full"><label>Status saat ini</label><p><b><?= e($detail['status']) ?></b></p></div>
</div>
<form method="post" action="../Api/admin.php" class="form-grid" style="margin-top:18px">
<input type="hidden" name="action" value="update_return_exchange"><input type="hidden" name="id" value="<?= (int)$detail['id'] ?>"><?= csrf_field() ?>
<div class="field"><label for="status">Perbarui status</label><select name="status" id="status" required><?php foreach($statuses as $s): ?><option value="<?= e($s) ?>" <?= $detail['status']===$s?'selected':'' ?>><?= e($s) ?></option><?php endforeach; ?></select></div>
<div class="field full"><label for="admin_note">Catatan admin</label><textarea name="admin_note" id="admin_note" rows="3" maxlength="1000"><?= e($detail['admin_note'] ?? '') ?></textarea></div>
<div class="actions full"><button class="btn btn-primary" type="submit">Simpan Status</button><a class="btn btn-outline" href="pengembalian-penukaran.php">Batal</a></div>
</form>
</div>
<?php endif; ?>
<div class="admin-card">
<div class="section-head"><div><h2>Daftar Pengembalian & Penukaran</h2><p class="muted">Pilih detail untuk memeriksa alasan dan memperbarui status permintaan.</p></div></div>
<form method="get" class="form-grid" style="margin-bottom:18px">
<div class="field"><label for="q">Cari pesanan / pelanggan / ID</label><input id="q" name="q" value="<?= e($search) ?>" placeholder="Masukkan kata kunci"></div>
<div class="field"><label for="jenis">Jenis permintaan</label><select id="jenis" name="jenis"><option value="">Semua jenis</option><?php foreach(['Pengembalian','Penukaran'] as $t): ?><option <?= $type===$t?'selected':'' ?> value="<?= e($t) ?>"><?= e($t) ?></option><?php endforeach; ?></select></div>
<div class="field"><label for="filter-status">Status</label><select id="filter-status" name="status"><option value="">Semua status</option><?php foreach($statuses as $s): ?><option <?= $filter===$s?'selected':'' ?> value="<?= e($s) ?>"><?= e($s) ?></option><?php endforeach; ?></select></div>
<div class="actions" style="align-self:end"><button class="btn btn-primary" type="submit">Terapkan Filter</button><a class="btn btn-outline" href="pengembalian-penukaran.php">Reset</a></div>
</form>
<div class="table-wrap"><table class="table"><thead><tr><th>ID / Pesanan</th><th>Pelanggan</th><th>Jenis</th><th>Tanggal</th><th>Alasan</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
<?php if (!$records): ?><tr><td colspan="7" class="muted">Belum ada pengajuan pengembalian atau penukaran.</td></tr><?php endif; ?>
<?php foreach($records as $r): ?><tr><td><b>#<?= (int)$r['id'] ?></b><br><small><?= e($r['order_number']) ?></small></td><td><?= e($r['customer_name']) ?><br><small><?= e($r['customer_phone']) ?></small></td><td><?= e($r['jenis']) ?></td><td><?= e($fmt($r['created_at'])) ?></td><td><?= e(mb_strimwidth($r['alasan'],0,70,'…')) ?></td><td><span class="status-pill"><?= e($r['status']) ?></span></td><td><a class="btn btn-outline" href="?detail=<?= (int)$r['id'] ?>#detail">Lihat Detail</a></td></tr><?php endforeach; ?>
</tbody></table></div></div>
<?php endif; ?>
<?php require_once __DIR__ . '/_foot.php'; ?>
