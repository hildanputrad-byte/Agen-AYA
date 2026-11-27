<?php
$page_title = 'Analitik & Statistik';
require '_head.php';

$pdo = db();
$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) $from = date('Y-m-01');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) $to = date('Y-m-d');
if ($from > $to) { [$from, $to] = [$to, $from]; }

// Ringkasan penjualan dihitung dari pesanan yang tidak dibatalkan.
$summaryStmt = $pdo->prepare("SELECT COUNT(*) total_orders, COALESCE(SUM(total),0) total_sales FROM orders WHERE DATE(created_at) BETWEEN ? AND ? AND order_status <> 'Dibatalkan'");
$summaryStmt->execute([$from, $to]);
$summary = $summaryStmt->fetch();

$paidStmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE DATE(created_at) BETWEEN ? AND ? AND payment_status = 'Dibayar' AND order_status <> 'Dibatalkan'");
$paidStmt->execute([$from, $to]);
$paidOrders = (int)$paidStmt->fetchColumn();

// Statistik pengunjung. Tabel dibuat melalui migration database/analytics.sql.
$visitorReady = true;
try {
    $visitorStmt = $pdo->prepare("SELECT COUNT(DISTINCT visitor_key) unique_visitors, COUNT(*) page_views FROM analytics_visits WHERE DATE(visited_at) BETWEEN ? AND ?");
    $visitorStmt->execute([$from, $to]);
    $visitors = $visitorStmt->fetch() ?: ['unique_visitors' => 0, 'page_views' => 0];
    $dailyVisitorStmt = $pdo->prepare("SELECT DATE(visited_at) day, COUNT(DISTINCT visitor_key) visitors FROM analytics_visits WHERE DATE(visited_at) BETWEEN ? AND ? GROUP BY DATE(visited_at) ORDER BY day");
    $dailyVisitorStmt->execute([$from, $to]);
    $dailyVisitors = $dailyVisitorStmt->fetchAll();
} catch (PDOException $ex) {
    $visitorReady = false;
    $visitors = ['unique_visitors' => 0, 'page_views' => 0];
    $dailyVisitors = [];
}

$salesDailyStmt = $pdo->prepare("SELECT DATE(created_at) day, COALESCE(SUM(total),0) amount FROM orders WHERE DATE(created_at) BETWEEN ? AND ? AND order_status <> 'Dibatalkan' GROUP BY DATE(created_at) ORDER BY day");
$salesDailyStmt->execute([$from, $to]);
$salesDaily = $salesDailyStmt->fetchAll();

$bestStmt = $pdo->prepare("SELECT oi.product_name, oi.unit, SUM(oi.quantity) sold_qty, SUM(oi.total) revenue FROM order_items oi INNER JOIN orders o ON o.id = oi.order_id WHERE DATE(o.created_at) BETWEEN ? AND ? AND o.order_status <> 'Dibatalkan' AND o.payment_status = 'Dibayar' GROUP BY oi.product_id, oi.product_name, oi.unit ORDER BY sold_qty DESC, revenue DESC LIMIT 10");
$bestStmt->execute([$from, $to]);
$bestProducts = $bestStmt->fetchAll();

$maxSales = 0;
foreach ($salesDaily as $row) $maxSales = max($maxSales, (float)$row['amount']);
$maxVisitors = 0;
foreach ($dailyVisitors as $row) $maxVisitors = max($maxVisitors, (int)$row['visitors']);
?>
<div class="admin-top">
    <div>
        <span class="eyebrow">ANALISIS TOKO</span>
        <h1>Analitik &amp; Statistik</h1>
        <p class="muted">Pantau pengunjung, performa penjualan, dan produk terlaris Agen AYA.</p>
    </div>
</div>

<div class="admin-card analytics-filter-card">
    <form class="filterbar" method="get">
        <div class="field"><label for="from">Dari tanggal</label><input id="from" type="date" name="from" value="<?= e($from) ?>"></div>
        <div class="field"><label for="to">Sampai tanggal</label><input id="to" type="date" name="to" value="<?= e($to) ?>"></div>
        <button class="btn btn-primary" type="submit">Tampilkan</button>
        <a class="btn" href="laporan.php">Reset</a>
    </form>
</div>

<section class="analytics-section">
    <div class="analytics-section-heading"><div><span class="eyebrow">01 / TRAFIK TOKO</span><h2>Laporan Pengunjung</h2><p class="muted">Jumlah pengunjung unik dan total halaman yang dibuka.</p></div></div>
    <?php if (!$visitorReady): ?>
        <div class="admin-card analytics-notice">Data pengunjung belum aktif. Jalankan file <code>database/analytics.sql</code> melalui phpMyAdmin, lalu muat ulang halaman ini.</div>
    <?php else: ?>
        <div class="admin-grid analytics-stats">
            <div class="stat"><span>Pengunjung Unik</span><strong><?= number_format((int)$visitors['unique_visitors'], 0, ',', '.') ?></strong><small>Pengunjung berbeda pada periode ini</small></div>
            <div class="stat"><span>Total Kunjungan Halaman</span><strong><?= number_format((int)$visitors['page_views'], 0, ',', '.') ?></strong><small>Jumlah halaman yang dibuka</small></div>
        </div>
        <div class="admin-card">
            <div class="section-head"><div><h3>Pengunjung per Hari</h3><p class="muted">Berdasarkan sesi pengunjung yang tercatat.</p></div></div>
            <?php if (!$dailyVisitors): ?><p class="analytics-empty">Belum ada data pengunjung pada periode ini.</p><?php else: ?>
                <div class="analytics-bars">
                    <?php foreach ($dailyVisitors as $row): $height = $maxVisitors > 0 ? max(5, ((int)$row['visitors'] / $maxVisitors) * 100) : 5; ?>
                    <div class="analytics-bar-item"><strong><?= (int)$row['visitors'] ?></strong><div class="analytics-bar-track"><span style="height:<?= $height ?>%"></span></div><small><?= date('d/m', strtotime($row['day'])) ?></small></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</section>

<section class="analytics-section">
    <div class="analytics-section-heading"><div><span class="eyebrow">02 / PERFORMA BISNIS</span><h2>Laporan Penjualan</h2><p class="muted">Ringkasan transaksi dan perkembangan omzet berdasarkan periode.</p></div></div>
    <div class="admin-grid analytics-stats">
        <div class="stat"><span>Total Penjualan</span><strong><?= rupiah((float)$summary['total_sales']) ?></strong><small>Pesanan selain yang dibatalkan</small></div>
        <div class="stat"><span>Total Transaksi</span><strong><?= number_format((int)$summary['total_orders'], 0, ',', '.') ?></strong><small>Pesanan pada periode ini</small></div>
        <div class="stat"><span>Transaksi Dibayar</span><strong><?= number_format($paidOrders, 0, ',', '.') ?></strong><small>Status pembayaran sudah dibayar</small></div>
    </div>
    <div class="admin-card">
        <div class="section-head"><div><h3>Grafik Penjualan Harian</h3><p class="muted">Nilai penjualan per tanggal.</p></div></div>
        <?php if (!$salesDaily): ?><p class="analytics-empty">Belum ada transaksi pada periode ini.</p><?php else: ?>
            <?php
            // Koordinat grafik dibuat dari data penjualan harian agar garis mengikuti perubahan omzet.
            $chartWidth = 1000;
            $chartTop = 28;
            $chartBottom = 205;
            $chartHeight = $chartBottom - $chartTop;
            $salesPoints = [];
            $salesCount = count($salesDaily);
            foreach ($salesDaily as $index => $row) {
                $x = $salesCount > 1 ? 55 + ($index * (890 / ($salesCount - 1))) : 500;
                $value = (float)$row['amount'];
                $y = $chartBottom - (($maxSales > 0 ? $value / $maxSales : 0) * 155);
                $salesPoints[] = ['x' => $x, 'y' => $y, 'value' => $value, 'day' => $row['day']];
            }
            $linePath = '';
            foreach ($salesPoints as $index => $point) {
                if ($index === 0) {
                    $linePath = 'M ' . round($point['x'], 2) . ' ' . round($point['y'], 2);
                } else {
                    $previous = $salesPoints[$index - 1];
                    $midX = ($previous['x'] + $point['x']) / 2;
                    $linePath .= ' Q ' . round($previous['x'], 2) . ' ' . round($previous['y'], 2) . ' ' . round($midX, 2) . ' ' . round(($previous['y'] + $point['y']) / 2, 2);
                    if ($index === $salesCount - 1) {
                        $linePath .= ' T ' . round($point['x'], 2) . ' ' . round($point['y'], 2);
                    }
                }
            }
            $areaPath = $linePath . ' L ' . round($salesPoints[$salesCount - 1]['x'], 2) . ' ' . $chartBottom . ' L ' . round($salesPoints[0]['x'], 2) . ' ' . $chartBottom . ' Z';
            ?>
            <div class="analytics-curve-wrap">
                <svg class="analytics-curve-chart" viewBox="0 0 <?= $chartWidth ?> 270" role="img" aria-label="Grafik kurva penjualan harian">
                    <defs>
                        <linearGradient id="salesAreaGradient" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#159b83" stop-opacity=".24"/>
                            <stop offset="100%" stop-color="#159b83" stop-opacity=".015"/>
                        </linearGradient>
                    </defs>
                    <?php foreach ([50, 100, 150, 200] as $gridY): ?>
                        <line x1="42" y1="<?= $gridY ?>" x2="958" y2="<?= $gridY ?>" class="analytics-chart-grid"/>
                    <?php endforeach; ?>
                    <path d="<?= e($areaPath) ?>" fill="url(#salesAreaGradient)"/>
                    <path d="<?= e($linePath) ?>" class="analytics-curve-line"/>
                    <?php foreach ($salesPoints as $point): ?>
                        <circle cx="<?= round($point['x'], 2) ?>" cy="<?= round($point['y'], 2) ?>" r="5" class="analytics-curve-dot">
                            <title><?= e(date('d/m/Y', strtotime($point['day']))) ?>: <?= e(rupiah($point['value'])) ?></title>
                        </circle>
                        <text x="<?= round($point['x'], 2) ?>" y="<?= max(16, round($point['y'] - 13, 2)) ?>" text-anchor="middle" class="analytics-chart-value"><?= e(rupiah($point['value'])) ?></text>
                        <text x="<?= round($point['x'], 2) ?>" y="242" text-anchor="middle" class="analytics-chart-date"><?= e(date('d/m', strtotime($point['day']))) ?></text>
                    <?php endforeach; ?>
                </svg>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="analytics-section">
    <div class="analytics-section-heading"><div><span class="eyebrow">03 / PRODUK UNGGULAN</span><h2>Laporan Produk Terlaris</h2><p class="muted">Peringkat produk berdasarkan jumlah unit yang terjual dan sudah dibayar.</p></div></div>
    <div class="admin-card">
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Peringkat</th><th>Nama Produk</th><th>Jumlah Terjual</th><th>Total Pendapatan</th></tr></thead>
            <tbody>
            <?php if (!$bestProducts): ?><tr><td colspan="4" class="analytics-empty">Belum ada produk terjual pada periode ini.</td></tr>
            <?php else: foreach ($bestProducts as $i => $product): ?>
                <tr><td><span class="analytics-rank">#<?= $i + 1 ?></span></td><td><strong><?= e($product['product_name']) ?></strong></td><td><?= number_format((int)$product['sold_qty'], 0, ',', '.') ?> <?= e($product['unit']) ?></td><td><?= rupiah((float)$product['revenue']) ?></td></tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table></div>
    </div>
</section>
<?php require '_foot.php'; ?>
