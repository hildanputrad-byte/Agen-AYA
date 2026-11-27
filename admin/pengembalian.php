<?php
$page_title='Pengembalian & Penukaran'; require '_head.php';
$rows=db()->query("SELECT r.*,o.order_number,o.customer_name,o.customer_phone FROM return_exchanges r JOIN orders o ON o.id=r.order_id ORDER BY r.id DESC")->fetchAll();
?>
<div class="admin-top"><div><span class="eyebrow">LAYANAN PESANAN</span><h1>Pengembalian & Penukaran</h1><p class="muted">Daftar permintaan dan status penanganan pelanggan.</p></div></div>
<div class="admin-card"><div class="table-wrap"><table class="table"><thead><tr><th>Pesanan / Pelanggan</th><th>Jenis</th><th>Alasan</th><th>Tanggal</th><th>Status & Tindakan</th></tr></thead><tbody>
<?php foreach($rows as $r): ?><tr><td><b><?=e($r['order_number'])?></b><br><?=e($r['customer_name'])?><br><small><?=e($r['customer_phone'])?></small></td><td><?=e($r['request_type'])?></td><td><?=nl2br(e($r['reason']))?></td><td><?=e($r['created_at'])?></td><td><form method="post" action="../Api/returns.php"><?=csrf_field()?><input type="hidden" name="id" value="<?=$r['id']?>"><select name="status"><?php foreach(['Diajukan','Diproses','Disetujui','Ditolak','Selesai'] as $v):?><option <?=$r['status']===$v?'selected':''?>><?=$v?></option><?php endforeach;?></select><textarea name="admin_note" rows="2" placeholder="Catatan untuk pelanggan"><?=e($r['admin_note'])?></textarea><button class="btn btn-primary btn-sm">Simpan</button></form></td></tr><?php endforeach;?>
<?php if(!$rows):?><tr><td colspan="5">Belum ada permintaan pengembalian atau penukaran.</td></tr><?php endif;?></tbody></table></div></div>
<?php require '_foot.php'; ?>