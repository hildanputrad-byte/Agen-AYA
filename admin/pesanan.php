<?php
$page_title = 'Pesanan';
require '_head.php';

$pdo = db();
$orders = $pdo->query('SELECT * FROM orders ORDER BY id DESC')->fetchAll();
$view = (int) ($_GET['view'] ?? 0);
$detail = null;
$items = [];

if ($view) {
$s = $pdo->prepare('SELECT * FROM orders WHERE id=?');
$s->execute([$view]);
$detail = $s->fetch();

if ($detail) {
$s = $pdo->prepare('SELECT * FROM order_items WHERE order_id=?');
$s->execute([$view]);
$items = $s->fetchAll();
}
}
?>
<div class="admin-top">
    <div>
        <span class="eyebrow">TRANSAKSI</span>
        <h1>Pesanan</h1>
        <p class="muted">Kelola status pesanan, pembayaran, dan permintaan pembatalan customer.</p>
    </div>
</div>
<?php if ($detail): ?>
<div class="admin-card">
    <div class="section-head">
        <div>
            <h2>
                <?= e($detail['order_number']) ?>
            </h2>
            <p class="muted">
                <?= e($detail['customer_name']) ?> · <?= e($detail['customer_phone']) ?>
            </p>
        </div>
        <a class="btn btn-outline" href="pesanan.php">Tutup</a>
    </div>
    <p>
        <b>Alamat:</b>
        <?= e($detail['customer_address']) ?>
    </p>
    <p>
        <b>Pembayaran:</b>
        <?= e($detail['payment_method']) ?> · <b>
        <?= e($detail['payment_status']) ?>
    </b>
</p>
<?php if (!empty($detail['payment_proof'])): ?>
<div class="payment-info">
    <b>Bukti Pembayaran Customer</b>
    <p>
        <a href="../<?= e($detail['payment_proof']) ?>" target="_blank" rel="noopener">Buka bukti pembayaran</a>
    </p>
    <a href="../<?= e($detail['payment_proof']) ?>" target="_blank" rel="noopener">
        <img src="../<?= e($detail['payment_proof']) ?>" alt="Bukti pembayaran" style="display:block;width:min(100%,360px);max-height:360px;object-fit:contain;border-radius:12px;margin-top:10px">
    </a>
</div>
<?php else: ?>
<p class="muted">Metode ini tidak memerlukan upload bukti. Admin dapat mengonfirmasi setelah uang diterima.</p>
<?php endif; ?>
<p>
    <b>Total:</b>
    <?= rupiah($detail['total']) ?>
</p>
<?php if ($detail['coupon_code']): ?>
<p>
    <b>Kupon:</b>
    <?= e($detail['coupon_code']) ?> · Diskon <?= rupiah($detail['discount']) ?>
</p>
<?php endif; ?>
<?php if ($detail['cancellation_status'] !== 'Tidak Ada'): ?>
<div class="payment-info">
    <b>Permintaan Pembatalan: <?= e($detail['cancellation_status']) ?>
    </b>
    <?php if ($detail['cancellation_reason']): ?>
    <p>Alasan customer: <?= e($detail['cancellation_reason']) ?>
    </p>
    <?php endif; ?>
</div>
<?php endif; ?>
<div class="table-wrap">
    <table class="table">
        <thead>
            <tr>
                <th>Produk</th>
                <th>Harga</th>
                <th>Qty</th>
                <th>Total</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $i): ?>
            <tr>
                <td>
                    <?= e($i['product_name']) ?>
                </td>
                <td>
                    <?= rupiah($i['price']) ?>
                </td>
                <td>
                    <?= $i['quantity'] ?>
                    <?= e($i['unit']) ?>
                </td>
                <td>
                    <?= rupiah($i['total']) ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<form method="post" action="../api/admin.php" class="form-grid" style="margin-top:16px">
    <input type="hidden" name="action" value="update_order">
    <input type="hidden" name="id" value="<?= $detail['id'] ?>">
    <?= csrf_field() ?>
    <div class="field">
        <label>Status Pesanan</label>
        <select name="order_status">
            <?php foreach (['Baru', 'Diproses', 'Selesai', 'Dibatalkan'] as $v): ?>
            <option <?= $detail['order_status'] === $v ? 'selected' : '' ?>>
                <?= $v ?>
            </option>
            <?php endforeach; ?>
        </select>
    </div>
    <?php if ($detail['delivery_method'] === 'delivery'): ?>
    <div class="field full"><label>Jenis Layanan &amp; Jarak</label><div class="shipping-formula"><strong><?= e(ucfirst($detail['shipping_service'] ?? 'Diantar')) ?></strong> · <?= e($detail['manual_distance_km'] ?? '-') ?> km · Ongkir saat checkout: <?= rupiah((float)$detail['shipping_fee']) ?></div><small class="muted">Jika perlu koreksi ongkir, konfirmasi langsung kepada pelanggan sebelum memproses pesanan.</small></div>
    <div class="field full">
        <label for="delivery_estimate">Estimasi Barang Tiba</label>
        <input
        id="delivery_estimate"
        type="text"
        name="delivery_estimate"
        value="<?= e($detail['delivery_estimate'] ?? '') ?>"
        placeholder="Contoh: Hari ini, pukul 15.00–16.00 WIB"
        >
        <small class="muted">Isi estimasi yang akan terlihat oleh customer pada detail pesanan.</small>
    </div>
    <?php endif; ?>
    <div class="field">
        <label>Status Pembayaran (otomatis)</label>
        <input type="text" value="<?= e($detail['payment_status']) ?>" readonly>
        <small class="muted">Status berubah menjadi Dibayar hanya setelah Admin memeriksa dan mengonfirmasi bukti pembayaran. Jika pembatalan disetujui, status menjadi Dibatalkan.</small>
    </div>
    <?php if ($detail['cancellation_status'] === 'Diajukan'): ?>
    <div class="field full">
        <label>Tindakan Permintaan Pembatalan</label>
        <select name="cancellation_action">
            <option value="none">Tidak ada tindakan</option>
            <option value="approve">Setujui Pembatalan</option>
            <option value="reject">Tolak Pembatalan</option>
        </select>
    </div>
    <?php else: ?>
    <input type="hidden" name="cancellation_action" value="none">
    <?php endif; ?>
    <div class="full">
        <button class="btn btn-primary">Simpan Status Pesanan</button>
    </div>
</form>

<?php
$detailMethodQuery = $pdo->prepare('SELECT requires_proof FROM payment_methods WHERE name = ? LIMIT 1');
$detailMethodQuery->execute([$detail['payment_method']]);
$detailMethodConfig = $detailMethodQuery->fetch();
$detailNeedsProof = $detailMethodConfig ? (int) $detailMethodConfig['requires_proof'] === 1 : true;
$canConfirmPayment = !$detailNeedsProof || !empty($detail['payment_proof']);
?>
<?php if ($canConfirmPayment && $detail['payment_status'] !== 'Dibayar' && $detail['payment_status'] !== 'Dibatalkan'): ?>
<form method="post" action="../api/admin.php" style="margin-top:14px"
      onsubmit="return confirm('Pastikan pembayaran benar-benar sudah diterima. Lanjutkan konfirmasi?')">
    <input type="hidden" name="action" value="confirm_order_payment">
    <input type="hidden" name="id" value="<?= (int)$detail['id'] ?>">
    <?= csrf_field() ?>
    <button class="btn btn-primary" type="submit">Konfirmasi Pembayaran → Tandai Dibayar</button>
</form>
<?php elseif ($detail['payment_status'] === 'Dibayar'): ?>
<p class="flash success" style="margin-top:14px">Pembayaran sudah dikonfirmasi dan status Dibayar terkunci.</p>
<?php endif; ?>
</div>
<?php endif; ?>
<div class="admin-card">
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Pesanan</th>
                    <th>Pelanggan</th>
                    <th>Pengantaran</th>
                    <th>Bukti Bayar</th>
                    <th>Pembayaran</th>
                    <th>Status</th>
                    <th>Pembatalan</th>
                    <th>Total</th>
                    <th>
                    </th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $o): ?>
                <tr>
                    <td>
                        <b>
                            <?= e($o['order_number']) ?>
                        </b>
                        <br>
                        <small>
                            <?= e($o['created_at']) ?>
                        </small>
                    </td>
                    <td>
                        <?= e($o['customer_name']) ?>
                    </td>
                    <td>
                        <?= $o['delivery_method'] === 'pickup' ? 'Ambil' : 'Diantar' ?>
                        <?php if (!empty($o['delivery_estimate'])): ?>
                        <br>
                        <small>
                            <?= e($o['delivery_estimate']) ?>
                        </small>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if (!empty($o['payment_proof'])): ?>
                        <a href="../<?= e($o['payment_proof']) ?>" target="_blank" rel="noopener">Lihat bukti</a>
                        <?php else: ?>
                        <span class="muted">Belum ada</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?= e($o['payment_method']) ?>
                        <br>
                        <span class="status <?= $o['payment_status'] === 'Dibayar' ? '' : 'off' ?>">
                            <?= e($o['payment_status']) ?>
                        </span>
                    </td>
                    <td>
                        <?= e($o['order_status']) ?>
                    </td>
                    <td>
                        <span class="status <?= $o['cancellation_status'] === 'Tidak Ada' ? 'off' : '' ?>">
                            <?= e($o['cancellation_status']) ?>
                        </span>
                    </td>
                    <td>
                        <?= rupiah($o['total']) ?>
                    </td>
                    <td>
                        <a class="btn btn-outline btn-sm" href="pesanan.php?view=<?= $o['id'] ?>">Detail</a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$orders): ?>
                <tr>
                    <td colspan="9" class="muted">Belum ada pesanan.</td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require '_foot.php'; ?>
