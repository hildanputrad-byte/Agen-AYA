<?php
$page_title = 'Dashboard';
require '_head.php';

$pdo = db();

$stats = [];

$stats['products'] = (int) $pdo->query(
"SELECT COUNT(*) FROM products WHERE status='Aktif'"
)->fetchColumn();

$stats['orders'] = (int) $pdo->query(
'SELECT COUNT(*) FROM orders'
)->fetchColumn();

$stats['sales'] = (float) $pdo->query(
"SELECT COALESCE(SUM(total),0) FROM orders WHERE order_status<>'Dibatalkan'"
)->fetchColumn();

$stats['pending'] = (int) $pdo->query(
"SELECT COUNT(*) FROM orders WHERE payment_status='Menunggu Pembayaran'"
)->fetchColumn();
$stats['customers'] = (int) $pdo->query('SELECT COUNT(*) FROM customers')->fetchColumn();
$stats['cancel_requests'] = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE cancellation_status='Diajukan'")->fetchColumn();
$stats['delivery'] = 0;
try { $stats['delivery'] = (int)$pdo->query("SELECT COUNT(*) FROM shipping_records WHERE shipping_status IN ('Menunggu Diproses','Diproses','Dalam Pengiriman')")->fetchColumn(); } catch (Throwable $e) {}
$best = $pdo->query("SELECT product_name,COALESCE(SUM(quantity),0) sold,COALESCE(SUM(oi.total),0) revenue FROM order_items oi JOIN orders o ON o.id=oi.order_id WHERE o.payment_status='Dibayar' AND o.order_status<>'Dibatalkan' GROUP BY product_name ORDER BY sold DESC,revenue DESC LIMIT 5")->fetchAll();

$recent = $pdo->query(
'SELECT * FROM orders ORDER BY id DESC LIMIT 8'
)->fetchAll();

$low = $pdo->query(
"SELECT p.name,p.stock,p.unit,c.name category
FROM products p
LEFT JOIN categories c ON c.id=p.category_id
WHERE p.status='Aktif'
ORDER BY p.stock ASC
LIMIT 6"
)->fetchAll();
?>
<div class="admin-top">
    <div>
        <span class="eyebrow">PANEL ADMIN</span>
        <h1>Dashboard</h1>
        <p class="muted">
            Ringkasan aktivitas Agen AYA.
        </p>
    </div>
    <a class="btn btn-primary" href="produk.php">
        Kelola Produk
    </a>
</div>
<div class="admin-grid">
    <div class="stat">
        <span>Produk Aktif</span>
        <strong>
            <?= $stats['products'] ?>
        </strong>
    </div>
    <div class="stat">
        <span>Total Pesanan</span>
        <strong>
            <?= $stats['orders'] ?>
        </strong>
    </div>
    <div class="stat">
        <span>Total Penjualan</span>
        <strong>
            <?= rupiah($stats['sales']) ?>
        </strong>
    </div>
    <div class="stat">
        <span>Menunggu Pembayaran</span>
        <strong>
            <?= $stats['pending'] ?>
        </strong>
    </div>
</div>
<div class="admin-grid">
    <div class="stat"><span>Total Pelanggan</span><strong><?= number_format($stats['customers'],0,',','.') ?></strong><small>Akun Customer terdaftar</small></div>
    <div class="stat"><span>Pengiriman Aktif</span><strong><?= number_format($stats['delivery'],0,',','.') ?></strong><small>Perlu dipantau admin</small></div>
    <div class="stat"><span>Permintaan Pembatalan</span><strong><?= number_format($stats['cancel_requests'],0,',','.') ?></strong><small>Menunggu keputusan admin</small></div>
</div>
<div class="admin-card">
    <div class="section-head">
        <div>
            <h2>Pesanan Terbaru</h2>
            <p class="muted">
                Transaksi yang baru masuk.
            </p>
        </div>
        <a href="pesanan.php">
            Lihat semua →
        </a>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Pesanan</th>
                    <th>Pelanggan</th>
                    <th>Pembayaran</th>
                    <th>Status</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recent as $o): ?>
                <tr>
                    <td>
                        <b>
                            <?= e($o['order_number']) ?>
                        </b>
                        <br>
                        <small class="muted">
                            <?= e($o['created_at']) ?>
                        </small>
                    </td>
                    <td>
                        <?= e($o['customer_name']) ?>
                    </td>
                    <td>
                        <?= e($o['payment_method']) ?>
                        <br>
                        <span class="status">
                            <?= e($o['payment_status']) ?>
                        </span>
                    </td>
                    <td>
                        <?= e($o['order_status']) ?>
                    </td>
                    <td>
                        <b>
                            <?= rupiah($o['total']) ?>
                        </b>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$recent): ?>
                <tr>
                    <td colspan="5" class="muted">
                        Belum ada pesanan.
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<div class="admin-card">
    <h2>Stok Perlu Dipantau</h2>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Produk</th>
                    <th>Kategori</th>
                    <th>Stok</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($low as $p): ?>
                <tr>
                    <td>
                        <?= e($p['name']) ?>
                    </td>
                    <td>
                        <?= e($p['category'] ?? '-') ?>
                    </td>
                    <td>
                        <span class="status <?= ($p['stock'] <= 5 ? 'off' : '') ?>">
                            <?= $p['stock'] ?>
                            <?= e($p['unit']) ?>
                        </span>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<div class="admin-card"><div class="section-head"><div><h2>Produk Terlaris</h2><p class="muted">Ringkasan barang dengan jumlah penjualan terbanyak pada transaksi dibayar.</p></div><a href="laporan.php">Analitik lengkap</a></div><div class="table-wrap"><table class="table"><thead><tr><th>Produk</th><th>Jumlah Terjual</th><th>Nilai Penjualan</th></tr></thead><tbody><?php foreach($best as $product):?><tr><td><?= e($product['product_name']) ?></td><td><?= number_format((int)$product['sold'],0,',','.') ?></td><td><?= rupiah((float)$product['revenue']) ?></td></tr><?php endforeach;?><?php if(!$best):?><tr><td colspan="3" class="muted">Belum ada penjualan yang dibayar.</td></tr><?php endif;?></tbody></table></div></div>
<?php require '_foot.php'; ?>
