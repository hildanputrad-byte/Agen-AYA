<?php
$page_title = 'CRM Pelanggan';

require_once __DIR__ . '/../config/config.php';
$u = require_role('Admin');
$pdo = db();

/*
|--------------------------------------------------------------------------
| Simpan riwayat interaksi pelanggan
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $customerId = (int) ($_POST['customer_id'] ?? 0);
    $interactionType = trim((string) ($_POST['interaction_type'] ?? 'Catatan'));
    $note = trim((string) ($_POST['note'] ?? ''));

    $customerQuery = $pdo->prepare(
        'SELECT id FROM customers WHERE id = ? LIMIT 1'
    );
    $customerQuery->execute([$customerId]);

    if ($customerQuery->fetch() && $note !== '') {
        $insertQuery = $pdo->prepare(
            'INSERT INTO crm_interactions
                (customer_id, interaction_type, note, created_by)
             VALUES (?, ?, ?, ?)'
        );

        $insertQuery->execute([
            $customerId,
            $interactionType,
            $note,
            (int) current_user()['id'],
        ]);

        flash('success', 'Riwayat interaksi berhasil disimpan.');
    } else {
        flash('error', 'Pilih pelanggan dan isi catatan interaksi.');
    }

    redirect('crm.php');
}

/*
|--------------------------------------------------------------------------
| Ambil data pelanggan beserta ringkasan aktivitas pembelian
|--------------------------------------------------------------------------
*/
$customers = $pdo->query(
    "SELECT
        c.*,
        (
            SELECT COUNT(*)
            FROM orders o
            WHERE o.customer_id = c.id
        ) AS order_count,
        (
            SELECT COALESCE(SUM(o.total), 0)
            FROM orders o
            WHERE o.customer_id = c.id
              AND o.order_status <> 'Dibatalkan'
        ) AS total_spend,
        (
            SELECT MAX(o.created_at)
            FROM orders o
            WHERE o.customer_id = c.id
        ) AS last_order
     FROM customers c
     ORDER BY c.created_at DESC"
)->fetchAll();

$interactions = $pdo->query(
    'SELECT
        i.*,
        c.name AS customer_name,
        u.name AS admin_name
     FROM crm_interactions i
     INNER JOIN customers c ON c.id = i.customer_id
     LEFT JOIN users u ON u.id = i.created_by
     ORDER BY i.created_at DESC, i.id DESC
     LIMIT 30'
)->fetchAll();

/*
|--------------------------------------------------------------------------
| Hitung ringkasan analisis pelanggan
|--------------------------------------------------------------------------
*/
$totalCustomers = count($customers);
$activeCustomers = 0;
$totalOrders = 0;
$totalSpend = 0;
$segments = ['Pelanggan Baru'=>0,'Pelanggan Aktif'=>0,'Pelanggan Berulang'=>0,'Pelanggan Tidak Aktif'=>0];

foreach ($customers as $customer) {
    if (($customer['status'] ?? '') === 'Aktif') {
        $activeCustomers++;
    }

    $totalOrders += (int) $customer['order_count'];
    $totalSpend += (float) $customer['total_spend'];
    $ordersForSegment = (int) $customer['order_count'];
    $lastOrderDate = $customer['last_order'] ? strtotime($customer['last_order']) : 0;
    if ($ordersForSegment >= 3) $segments['Pelanggan Berulang']++;
    elseif (!$lastOrderDate || $lastOrderDate < strtotime('-60 days')) $segments['Pelanggan Tidak Aktif']++;
    elseif ($ordersForSegment <= 1) $segments['Pelanggan Baru']++;
    else $segments['Pelanggan Aktif']++;
}
$productReviews = [];
try {
    $productReviews = $pdo->query('SELECT pr.rating,pr.comment,pr.created_at,p.name product_name,c.name customer_name,o.order_number FROM product_reviews pr JOIN products p ON p.id=pr.product_id JOIN customers c ON c.id=pr.customer_id JOIN orders o ON o.id=pr.order_id ORDER BY pr.created_at DESC LIMIT 30')->fetchAll();
} catch (Throwable $e) {}

require '_head.php';
?>

<section class="admin-top crm-page-heading">
    <div>
        <span class="eyebrow">CUSTOMER RELATIONSHIP MANAGEMENT</span>
        <h1>CRM Pelanggan</h1>
        <p class="muted">
            Kelola data pelanggan, dokumentasikan interaksi, dan pantau aktivitas pembelian.
        </p>
    </div>
</section>

<section class="admin-grid crm-stats" aria-label="Ringkasan pelanggan">
    <article class="stat">
        <span>Total Leads / Pelanggan</span>
        <strong><?= number_format($totalCustomers, 0, ',', '.') ?></strong>
        <small>Seluruh pelanggan terdaftar</small>
    </article>

    <article class="stat">
        <span>Pelanggan Aktif</span>
        <strong><?= number_format($activeCustomers, 0, ',', '.') ?></strong>
        <small>Pelanggan dengan status aktif</small>
    </article>

    <article class="stat">
        <span>Total Pesanan</span>
        <strong><?= number_format($totalOrders, 0, ',', '.') ?></strong>
        <small>Akumulasi pesanan pelanggan</small>
    </article>

    <article class="stat">
        <span>Total Belanja</span>
        <strong class="crm-stat-currency"><?= rupiah($totalSpend) ?></strong>
        <small>Tidak termasuk pesanan dibatalkan</small>
    </article>
</section>

<section class="admin-grid crm-stats crm-segment-stats" aria-label="Segmentasi pelanggan">
    <?php foreach ($segments as $segmentName => $segmentCount): ?>
        <article class="stat"><span><?= e($segmentName) ?></span><strong><?= number_format($segmentCount, 0, ',', '.') ?></strong><small>Segment otomatis berdasarkan frekuensi dan waktu pesanan</small></article>
    <?php endforeach; ?>
</section>
<section class="admin-card crm-card">
    <div class="crm-card-heading">
        <div>
            <h2>Daftar Leads / Pelanggan</h2>
            <p class="muted">Informasi kontak dan ringkasan aktivitas pembelian.</p>
        </div>
        <span class="crm-count"><?= number_format($totalCustomers, 0, ',', '.') ?> pelanggan</span>
    </div>

    <div class="table-wrap">
        <table class="table crm-table">
            <thead>
                <tr>
                    <th>Pelanggan</th>
                    <th>Kontak</th>
                    <th>Pesanan</th>
                    <th>Total Belanja</th>
                    <th>Segmen</th>
                    <th>Pesanan Terakhir</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($customers): ?>
                    <?php foreach ($customers as $customer): ?>
                        <tr>
                            <td>
                                <strong><?= e($customer['name']) ?></strong>
                                <small class="crm-secondary">
                                    <?= e($customer['username']) ?>
                                </small>
                                <span class="status <?= ($customer['status'] ?? '') !== 'Aktif' ? 'off' : '' ?>">
                                    <?= e($customer['status'] ?? '-') ?>
                                </span>
                            </td>
                            <td>
                                <span><?= e($customer['email'] ?? '-') ?></span>
                                <small class="crm-secondary">
                                    <?= e($customer['phone'] ?? '-') ?>
                                </small>
                            </td>
                            <td><?= number_format((int) $customer['order_count'], 0, ',', '.') ?></td>
                            <td><?= rupiah((float) $customer['total_spend']) ?></td>
                            <td>
                                <?php $segmentLabel = (int)$customer['order_count'] >= 3 ? 'Pelanggan Berulang' : ((!$customer['last_order'] || strtotime($customer['last_order']) < strtotime('-60 days')) ? 'Pelanggan Tidak Aktif' : ((int)$customer['order_count'] <= 1 ? 'Pelanggan Baru' : 'Pelanggan Aktif')); ?>
                                <span class="tag"><?= e($segmentLabel) ?></span>
                            </td>
                            <td><?= e($customer['last_order'] ?: 'Belum ada pesanan') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="crm-empty">
                            Belum ada data pelanggan.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<div class="crm-content-grid">
    <section class="admin-card crm-card">
        <div class="crm-card-heading">
            <div>
                <h2>Catat Interaksi</h2>
                <p class="muted">Simpan komunikasi atau tindak lanjut pelanggan.</p>
            </div>
        </div>

        <form method="post" class="crm-form">
            <?= csrf_field() ?>

            <div class="field">
                <label for="customer_id">Pelanggan</label>
                <select id="customer_id" name="customer_id" required>
                    <option value="">Pilih pelanggan</option>
                    <?php foreach ($customers as $customer): ?>
                        <option value="<?= (int) $customer['id'] ?>">
                            <?= e($customer['name']) ?> — <?= e($customer['email'] ?? '-') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field">
                <label for="interaction_type">Jenis Interaksi</label>
                <select id="interaction_type" name="interaction_type" required>
                    <option value="Catatan">Catatan</option>
                    <option value="Telepon">Telepon</option>
                    <option value="WhatsApp">WhatsApp</option>
                    <option value="Email">Email</option>
                    <option value="Komplain">Komplain</option>
                    <option value="Follow-up">Follow-up</option>
                </select>
            </div>

            <div class="field">
                <label for="note">Catatan Interaksi</label>
                <textarea
                    id="note"
                    name="note"
                    rows="5"
                    placeholder="Tuliskan ringkasan komunikasi atau kebutuhan pelanggan..."
                    required
                ></textarea>
            </div>

            <button type="submit" class="btn btn-primary">
                Simpan Interaksi
            </button>
        </form>
    </section>

    <section class="admin-card crm-card">
        <div class="crm-card-heading">
            <div>
                <h2>Riwayat Interaksi</h2>
                <p class="muted">30 interaksi terbaru yang tercatat.</p>
            </div>
        </div>

        <?php if ($interactions): ?>
            <div class="crm-timeline">
                <?php foreach ($interactions as $interaction): ?>
                    <article class="crm-timeline-item">
                        <span class="crm-timeline-dot"></span>
                        <div class="crm-timeline-content">
                            <div class="crm-interaction-title">
                                <strong><?= e($interaction['customer_name']) ?></strong>
                                <span><?= e($interaction['interaction_type']) ?></span>
                            </div>

                            <p><?= nl2br(e($interaction['note'])) ?></p>

                            <small>
                                <?= e($interaction['created_at']) ?>
                                · Dicatat oleh <?= e($interaction['admin_name'] ?: 'Admin') ?>
                            </small>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="crm-empty-state">
                <strong>Belum ada riwayat interaksi</strong>
                <p>Interaksi pelanggan yang disimpan akan tampil di bagian ini.</p>
            </div>
        <?php endif; ?>
    </section>
</div>
<section class="admin-card crm-card"><div class="crm-card-heading"><div><h2>Ulasan Produk</h2><p class="muted">Rating produk dari transaksi yang selesai.</p></div><span class="crm-count"><?= count($productReviews) ?> ulasan</span></div><div class="table-wrap"><table class="table"><thead><tr><th>Pelanggan</th><th>Produk</th><th>Rating</th><th>Ulasan</th><th>Pesanan / Tanggal</th></tr></thead><tbody><?php foreach($productReviews as $pr):?><tr><td><?= e($pr['customer_name']) ?></td><td><?= e($pr['product_name']) ?></td><td><span class="rating-inline"><?= str_repeat('★',(int)$pr['rating']) ?><span><?= str_repeat('☆',5-(int)$pr['rating']) ?></span></span></td><td><?= e($pr['comment']?:'-') ?></td><td><?= e($pr['order_number']) ?><br><small><?= e($pr['created_at']) ?></small></td></tr><?php endforeach;?><?php if(!$productReviews):?><tr><td colspan="5" class="muted">Belum ada ulasan produk. Data akan muncul setelah migrasi dan pelanggan mengirim ulasan.</td></tr><?php endif;?></tbody></table></div></section>

<?php require '_foot.php'; ?>
