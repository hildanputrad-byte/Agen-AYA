<?php
$page_title = 'Promosi';
require '_head.php';

$promos = db()->query(
'SELECT * FROM promotions ORDER BY id DESC'
)->fetchAll();
?>
<div class="admin-top">
    <div>
        <span class="eyebrow">BERANDA CUSTOMER</span>
        <h1>Promosi</h1>
        <p class="muted">
            Banner sidebar dan hero customer dapat diubah dari sini.
        </p>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap">
        <a class="btn btn-outline" href="kupon.php">Kelola Voucher Promo</a>
        <a class="btn btn-primary" href="#form">+ Tambah Banner</a>
    </div>
</div>
<div id="form" class="admin-card">
    <h2>Tambah Promosi</h2>
    <form
    method="post"
    action="../api/admin.php"
    enctype="multipart/form-data"
    >
    <input
    type="hidden"
    name="action"
    value="save_promotion"
    >
    <?= csrf_field() ?>
    <div class="form-grid">
        <div class="field">
            <label>Judul</label>
            <input
            name="title"
            required
            >
        </div>
        <div class="field">
            <label>Status</label>
            <select name="status">
                <option>Aktif</option>
                <option>Nonaktif</option>
            </select>
        </div>
        <div class="field full">
            <label>Deskripsi</label>
            <textarea
            name="description"
            rows="3"
            ></textarea>
    </div>
    <div class="field">
        <label>Banner</label>
        <input
        type="file"
        name="image"
        accept="image/jpeg,image/png,image/webp"
        required
        >
    </div>
</div>
<button
class="btn btn-primary"
style="margin-top:16px"
>
Simpan Banner
</button>
</form>
</div>
<div class="admin-card">
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Banner</th>
                    <th>Judul</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($promos as $p): ?>
                <tr>
                    <td>
                        <img
                        class="thumb"
                        src="../<?= e($p['image']) ?>"
                        alt=""
                        >
                    </td>
                    <td>
                        <b>
                            <?= e($p['title']) ?>
                        </b>
                        <br>
                        <small>
                            <?= e($p['description']) ?>
                        </small>
                    </td>
                    <td>
                        <span class="status <?= ($p['status'] !== 'Aktif' ? 'off' : '') ?>">
                            <?= e($p['status']) ?>
                        </span>
                    </td>
                    <td>
                        <form
                        method="post"
                        action="../api/admin.php"
                        >
                        <input
                        type="hidden"
                        name="action"
                        value="delete_promotion"
                        >
                        <input
                        type="hidden"
                        name="id"
                        value="<?= $p['id'] ?>"
                        >
                        <?= csrf_field() ?>
                        <button
                        class="btn btn-danger btn-sm"
                        data-confirm="Hapus banner ini?"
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
