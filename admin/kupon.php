<?php
$page_title = 'Kupon';
require '_head.php';
$coupons = db()->query('SELECT * FROM coupons ORDER BY id DESC')->fetchAll();
$editing = null;
if (isset($_GET['edit'])) {
    $stmt = db()->prepare('SELECT * FROM coupons WHERE id=?');
    $stmt->execute([(int) $_GET['edit']]);
    $editing = $stmt->fetch() ?: null;
}
$dt = static function ($value) { return $value ? date('Y-m-d\TH:i', strtotime($value)) : ''; };
?>
<div class="admin-top">
    <div>
        <span class="eyebrow">PROMO TOKO</span>
        <h1>Voucher Promo</h1>
        <p class="muted">Buat, lihat, edit, aktifkan, nonaktifkan, dan arsipkan voucher diskon untuk pelanggan.</p>
    </div>
</div>
<div class="admin-card">
    <h2><?= $editing ? 'Edit Voucher Promo' : 'Tambah Voucher Promo' ?></h2>
    <form method="post" action="../api/admin.php">
        <input type="hidden" name="action" value="save_coupon">
        <input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">
        <?= csrf_field() ?>
        <div class="form-grid">
            <div class="field">
                <label>Kode Kupon</label>
                <input name="code" placeholder="Contoh: HEMAT10" value="<?= e($editing['code'] ?? '') ?>" required>
            </div>
            <div class="field">
                <label>Status</label>
                <select name="status">
                    <option value="Aktif" <?= (($editing['status'] ?? 'Aktif') === 'Aktif') ? 'selected' : '' ?>>Aktif</option>
                    <option value="Nonaktif" <?= (($editing['status'] ?? '') === 'Nonaktif') ? 'selected' : '' ?>>Nonaktif</option>
                </select>
            </div>
            <div class="field">
                <label>Jenis Diskon</label>
                <select name="discount_type">
                    <option value="percent" <?= (($editing['discount_type'] ?? 'percent') === 'percent') ? 'selected' : '' ?>>Persentase (%)</option>
                    <option value="fixed" <?= (($editing['discount_type'] ?? '') === 'fixed') ? 'selected' : '' ?>>Nominal (Rp)</option>
                </select>
            </div>
            <div class="field">
                <label>Nilai Diskon</label>
                <input type="number" name="discount_value" min="0.01" step="0.01" value="<?= e($editing['discount_value'] ?? '') ?>" required>
            </div>
            <div class="field">
                <label>Minimal Belanja</label>
                <input type="number" name="min_order" min="0" step="0.01" value="<?= e($editing['min_order'] ?? '0') ?>">
            </div>
            <div class="field">
                <label>Maksimal Diskon</label>
                <input type="number" name="max_discount" min="0" step="0.01" value="<?= e($editing['max_discount'] ?? '0') ?>">
            </div>
            <div class="field">
                <label>Mulai</label>
                <input type="datetime-local" name="start_at" value="<?= e($dt($editing['start_at'] ?? null)) ?>">
            </div>
            <div class="field">
                <label>Berakhir</label>
                <input type="datetime-local" name="end_at" value="<?= e($dt($editing['end_at'] ?? null)) ?>">
            </div>
            <div class="field full">
                <label>Deskripsi</label>
                <input name="description" placeholder="Contoh: Diskon 10% untuk belanja minimal Rp100.000" value="<?= e($editing['description'] ?? '') ?>">
            </div>
            <div class="field full">
                <label style="display:flex;gap:8px;align-items:center">
                    <input type="checkbox" name="show_customer" value="1" <?= !isset($editing) || !$editing || !empty($editing['show_customer']) ? 'checked' : '' ?>>
                    Tampilkan kupon di halaman pembayaran customer
                </label>
            </div>
        </div>
        <button class="btn btn-primary" style="margin-top:16px"><?= $editing ? 'Simpan Perubahan Voucher' : 'Simpan Voucher' ?></button>
        <?php if ($editing): ?>
            <a class="btn btn-outline" style="margin-top:16px" href="kupon.php">Batal Edit</a>
        <?php endif; ?>
    </form>
</div>
<div class="admin-card">
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Diskon</th>
                    <th>Periode</th>
                    <th>Status</th>
                    <th>Tampil Customer</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($coupons as $c): ?>
                <tr>
                    <td>
                        <b>
                            <?= e($c['code']) ?>
                        </b>
                        <br>
                        <small>
                            <?= e($c['description'] ?? '') ?>
                        </small>
                    </td>
                    <td>
                        <?= $c['discount_type'] === 'percent'
                        ? e((string) $c['discount_value']) . '%'
                        : rupiah($c['discount_value']) ?>
                        <?php if ((float)$c['min_order'] > 0): ?>
                        <br>
                        <small>Min. <?= rupiah($c['min_order']) ?>
                        </small>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?= e($c['start_at'] ?: '-') ?>
                        <br>
                        <?= e($c['end_at'] ?: '-') ?>
                    </td>
                    <td>
                        <span class="status <?= $c['status'] !== 'Aktif' ? 'off' : '' ?>">
                            <?= e($c['status']) ?>
                        </span>
                    </td>
                    <td>
                        <span class="status <?= !$c['show_customer'] ? 'off' : '' ?>">
                            <?= $c['show_customer'] ? 'Ya' : 'Tidak' ?>
                        </span>
                    </td>
                    <td>
                        <div class="actions">
                            <a class="btn btn-outline btn-sm" href="kupon.php?edit=<?= (int) $c['id'] ?>">Edit</a>
                            <form method="post" action="../api/admin.php">
                                <input type="hidden" name="action" value="toggle_coupon">
                                <input type="hidden" name="id" value="<?= $c['id'] ?>">
                                <?= csrf_field() ?>
                                <button class="btn btn-outline btn-sm">Aktif/Nonaktif</button>
                            </form>
                            <form method="post" action="../api/admin.php">
                                <input type="hidden" name="action" value="toggle_coupon_visibility">
                                <input type="hidden" name="id" value="<?= $c['id'] ?>">
                                <?= csrf_field() ?>
                                <button class="btn btn-outline btn-sm">Tampil/Sembunyikan</button>
                            </form>
                            <form method="post" action="../api/admin.php">
                                <input type="hidden" name="action" value="delete_coupon">
                                <input type="hidden" name="id" value="<?= $c['id'] ?>">
                                <?= csrf_field() ?>
                                <button class="btn btn-danger btn-sm" data-confirm="Nonaktifkan dan arsipkan voucher ini? Riwayat klaim tetap disimpan.">Arsipkan</button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$coupons): ?>
                <tr>
                    <td colspan="6" class="muted">Belum ada kupon.</td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require '_foot.php';
