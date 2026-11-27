<?php
$page_title = 'Produk';
require '_head.php';

$pdo = db();

$edit = (int) ($_GET['edit'] ?? 0);
$product = null;

if ($edit) {
$s = $pdo->prepare(
'SELECT * FROM products WHERE id=?'
);

$s->execute([$edit]);
$product = $s->fetch();
}

$cats = $pdo->query(
'SELECT * FROM categories ORDER BY name'
)->fetchAll();

$products = $pdo->query(
'SELECT p.*,c.name category
FROM products p
LEFT JOIN categories c ON c.id=p.category_id
ORDER BY p.id DESC'
)->fetchAll();
?>
<div class="admin-top">
    <div>
        <span class="eyebrow">INVENTORI</span>
        <h1>Produk</h1>
        <p class="muted">
            Tambah, ubah, dan atur stok produk.
        </p>
    </div>
    <?php if (!$edit): ?>
    <a class="btn btn-primary" href="produk.php?new=1">
        + Tambah Produk
    </a>
    <?php endif; ?>
</div>
<?php if ($edit || isset($_GET['new'])): ?>
<div id="form" class="admin-card">
    <h2>
        <?= $edit ? 'Edit Produk' : 'Tambah Produk' ?>
    </h2>
    <form
    method="post"
    action="../api/admin.php"
    enctype="multipart/form-data"
    >
    <input
    type="hidden"
    name="action"
    value="save_product"
    >
    <input
    type="hidden"
    name="id"
    value="<?= $product['id'] ?? 0 ?>"
    >
    <?= csrf_field() ?>
    <div class="form-grid">
        <div class="field">
            <label>Nama Produk</label>
            <input
            name="name"
            value="<?= e($product['name'] ?? '') ?>"
            required
            >
        </div>
        <div class="field">
            <label>Kategori</label>
            <select
            name="category_id"
            required
            >
            <?php foreach ($cats as $c): ?>
            <option
            value="<?= $c['id'] ?>"
            <?= ($c['id'] == ($product['category_id'] ?? 0) ? 'selected' : '') ?>
            >
            <?= e($c['name']) ?>
        </option>
        <?php endforeach; ?>
    </select>
</div>
<div class="field">
    <label>Harga</label>
    <input
    type="text"
    name="price"
    inputmode="numeric"
    autocomplete="off"
    placeholder="Contoh: 50.000"
    value="<?= e(
    !empty($product['price'])
    ? number_format((float) $product['price'], 0, ',', '.')
    : ''
    ) ?>"
    required
    >
</div>
<div class="field">
    <label>Harga Promo (opsional)</label>
    <input
        type="text"
        name="promo_price"
        inputmode="numeric"
        autocomplete="off"
        placeholder="Kosongkan jika tidak promo"
        value="<?= e(!empty($product['promo_price']) ? number_format((float)$product['promo_price'], 0, ',', '.') : '') ?>"
    >
    <small class="muted">Harga promo harus lebih rendah dari harga normal.</small>
</div>
<div class="field">
    <label>Stok</label>
    <input
    type="number"
    name="stock"
    min="0"
    value="<?= e((string) ($product['stock'] ?? 0)) ?>"
    required
    >
</div>
<div class="field">
    <label>Satuan</label>
    <input
    name="unit"
    value="<?= e($product['unit'] ?? 'pcs') ?>"
    required
    >
</div>
<div class="field">
    <label>Status</label>
    <select name="status">
        <option <?= ($product['status'] ?? 'Aktif') === 'Aktif' ? 'selected' : '' ?>>
            Aktif
        </option>
        <option <?= ($product['status'] ?? '') === 'Nonaktif' ? 'selected' : '' ?>>
            Nonaktif
        </option>
    </select>
</div>
<div class="field full">
    <label>Deskripsi</label>
    <textarea
    name="description"
    rows="4"
    >
    <?= e($product['description'] ?? '') ?>
</textarea>
</div>
<div class="field">
    <label>
        Foto Produk <?= $edit ? '(opsional)' : '' ?>
    </label>
    <input
    type="file"
    name="image"
    accept="image/jpeg,image/png,image/webp"
    <?= !$edit ? 'required' : '' ?>
    >
</div>
</div>
<div
class="actions"
style="margin-top:16px"
>
<button class="btn btn-primary">
    Simpan
</button>
<a
class="btn btn-outline"
href="produk.php"
>
Batal
</a>
</div>
</form>
</div>
<?php endif; ?>
<div class="admin-card">
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Foto</th>
                    <th>Produk</th>
                    <th>Kategori</th>
                    <th>Harga / Promo</th>
                    <th>Stok</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $p): ?>
                <tr>
                    <td>
                        <?php if ($p['image']): ?>
                        <img
                        class="thumb"
                        src="../<?= e($p['image']) ?>"
                        alt=""
                        >
                        <?php else: ?>
                        <div
                        class="thumb"
                        style="display:grid;place-items:center"
                        >
                        AYA
                    </div>
                    <?php endif; ?>
                </td>
                <td>
                    <b>
                        <?= e($p['name']) ?>
                    </b>
                </td>
                <td>
                    <?= e($p['category'] ?? '-') ?>
                </td>
                <td>
                    <?= rupiah($p['price']) ?><?php if(!empty($p['promo_price']) && (float)$p['promo_price']<(float)$p['price']):?><br><small class="status">Promo <?= rupiah((float)$p['promo_price']) ?></small><?php endif;?>
                </td>
                <td>
                    <?= $p['stock'] ?>
                    <?= e($p['unit']) ?>
                </td>
                <td>
                    <span class="status <?= ($p['status'] !== 'Aktif' ? 'off' : '') ?>">
                        <?= e($p['status']) ?>
                    </span>
                </td>
                <td class="actions">
                    <a
                    class="btn btn-outline btn-sm"
                    href="produk.php?edit=<?= $p['id'] ?>"
                    >
                    Edit
                </a>
                <form
                method="post"
                action="../api/admin.php"
                >
                <input
                type="hidden"
                name="action"
                value="delete_product"
                >
                <input
                type="hidden"
                name="id"
                value="<?= $p['id'] ?>"
                >
                <?= csrf_field() ?>
                <button
                class="btn btn-danger btn-sm"
                data-confirm="Hapus produk ini?"
                >
                Hapus
            </button>
        </form>
    </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
</div>
<?php require '_foot.php'; ?>
