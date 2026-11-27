<?php
require_once __DIR__ . '/../config/config.php';
$customer = require_customer('login.php');
$pdo = db();

$summary = [
    'aktif' => 0,
    'selesai' => 0,
    'dibatalkan' => 0,
];
$count = $pdo->prepare('SELECT order_status, COUNT(*) AS total FROM orders WHERE customer_id = ? GROUP BY order_status');
$count->execute([$customer['id']]);
foreach ($count->fetchAll() as $row) {
    if (in_array($row['order_status'], ['Selesai'], true)) $summary['selesai'] += (int) $row['total'];
    elseif (in_array($row['order_status'], ['Dibatalkan'], true)) $summary['dibatalkan'] += (int) $row['total'];
    else $summary['aktif'] += (int) $row['total'];
}
$recentQuery = $pdo->prepare('SELECT order_number, order_status, payment_status, total, created_at FROM orders WHERE customer_id = ? ORDER BY id DESC LIMIT 5');
$recentQuery->execute([$customer['id']]);
$recentOrders = $recentQuery->fetchAll();
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pesanan Saya - Agen AYA</title>
    <link rel="stylesheet" href="../assets/css/app.css?v=20261124-customer-structure">
    <?php if (site_setting('favicon_path') !== ''): ?><link rel="icon" href="../<?= e(site_setting('favicon_path')) ?>"><?php endif; ?>
</head>
<body>
<?php include __DIR__ . '/../components/customer_nav.php'; ?>
<main class="container section customer-hub">
    <header class="catalog-header">
        <span class="eyebrow">PUSAT AKTIVITAS BELANJA</span>
        <h1>Pesanan Saya</h1>
        <p class="muted">Semua informasi pembelian Anda dikumpulkan di satu tempat agar mudah dipantau.</p>
    </header>

    <section class="order-overview-grid" aria-label="Ringkasan pesanan">
        <a class="order-overview-card" href="profil.php?tab=pesanan"><span class="overview-icon">▤</span><span class="overview-label">Pesanan Berjalan</span><strong><?= number_format($summary['aktif']) ?></strong><small>Perlu dipantau</small></a>
        <a class="order-overview-card" href="riwayat-pesanan.php"><span class="overview-icon">✓</span><span class="overview-label">Pesanan Selesai</span><strong><?= number_format($summary['selesai']) ?></strong><small>Lihat transaksi selesai</small></a>
        <a class="order-overview-card" href="riwayat-pesanan.php"><span class="overview-icon">◷</span><span class="overview-label">Dibatalkan</span><strong><?= number_format($summary['dibatalkan']) ?></strong><small>Lihat riwayat pembatalan</small></a>
    </section>

    <section class="customer-hub-section">
        <div class="section-head"><div><span class="eyebrow">AKSES CEPAT</span><h2>Kelola Aktivitas Belanja</h2></div></div>
        <div class="customer-hub-grid">
            <a class="customer-hub-card" href="profil.php?tab=pesanan"><span class="hub-icon">▣</span><span><strong>Pesanan Berjalan</strong><small>Lihat detail, status, dan tindakan pada pesanan aktif.</small></span><span class="hub-arrow">→</span></a>
            <a class="customer-hub-card" href="lacak-pesanan.php"><span class="hub-icon">◎</span><span><strong>Tracking Pengiriman</strong><small>Pantau proses pengantaran dan informasi kurir.</small></span><span class="hub-arrow">→</span></a>
            <a class="customer-hub-card" href="riwayat-pesanan.php"><span class="hub-icon">◷</span><span><strong>Riwayat Pesanan</strong><small>Temukan transaksi yang sudah selesai atau dibatalkan.</small></span><span class="hub-arrow">→</span></a>
            <a class="customer-hub-card" href="profil.php?tab=sering-dibeli"><span class="hub-icon">↻</span><span><strong>Sering Dibeli</strong><small>Pesan kembali produk yang pernah Anda beli.</small></span><span class="hub-arrow">→</span></a>
            <a class="customer-hub-card" href="profil.php?tab=wishlist"><span class="hub-icon">♡</span><span><strong>Wishlist</strong><small>Simpan produk yang ingin dibeli nanti.</small></span><span class="hub-arrow">→</span></a>
            <a class="customer-hub-card" href="pengembalian-penukaran.php"><span class="hub-icon">⇄</span><span><strong>Pengembalian & Penukaran</strong><small>Ajukan atau periksa permintaan layanan produk.</small></span><span class="hub-arrow">→</span></a>
        </div>
    </section>

    <section class="customer-hub-section">
        <div class="section-head"><div><span class="eyebrow">AKTIVITAS TERBARU</span><h2>Pesanan Terakhir</h2></div><a class="text-link" href="riwayat-pesanan.php">Lihat semua</a></div>
        <div class="card recent-order-list">
            <?php if (!$recentOrders): ?>
                <div class="empty-state"><h3>Belum ada pesanan</h3><p class="muted">Pesanan Anda akan muncul di sini setelah checkout berhasil.</p><a class="btn btn-primary" href="produk.php">Mulai Belanja</a></div>
            <?php else: foreach ($recentOrders as $order): ?>
                <a class="recent-order-row" href="<?= in_array($order['order_status'], ['Selesai', 'Dibatalkan'], true) ? 'riwayat-pesanan.php' : 'status-pesanan.php?order=' . urlencode($order['order_number']) ?>">
                    <span class="recent-order-icon">▤</span>
                    <span class="recent-order-main"><strong><?= e($order['order_number']) ?></strong><small><?= e(date('d M Y · H:i', strtotime($order['created_at']))) ?></small></span>
                    <span class="recent-order-status"><?= e($order['order_status']) ?></span>
                    <strong class="recent-order-total"><?= rupiah((float) $order['total']) ?></strong>
                    <span class="hub-arrow">→</span>
                </a>
            <?php endforeach; endif; ?>
        </div>
    </section>
</main>
</body>
</html>
