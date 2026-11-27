<?php
$page_title = 'Manajemen Pembayaran';
require_once __DIR__ . '/../config/config.php';
$u = require_role('Admin');
$pdo = db();
$editId = (int) ($_GET['edit'] ?? 0);
$editingMethod = null;

if ($editId > 0) {
    $editQuery = $pdo->prepare(
        'SELECT * FROM payment_methods WHERE id = ? LIMIT 1'
    );
    $editQuery->execute([$editId]);
    $editingMethod = $editQuery->fetch();

    if (!$editingMethod) {
        flash('error', 'Metode pembayaran tidak ditemukan.');
        redirect('pembayaran.php');
    }
}

$methods = $pdo->query(
    'SELECT * FROM payment_methods ORDER BY id DESC'
)->fetchAll();

$showForm = isset($_GET['tambah']) || $editingMethod !== null;
$editingImage = trim((string) ($editingMethod['qris_image'] ?? ''));
$editingImageUrl = $editingImage !== ''
    ? '../' . ltrim($editingImage, '/')
    : '';
require '_head.php';
?>

<div class="admin-top">
    <div>
        <span class="eyebrow">PENGATURAN TOKO</span>
        <h1>Manajemen Pembayaran</h1>
        <p class="muted">
            Kelola metode pembayaran yang dapat dipilih pelanggan saat menyelesaikan pesanan.
        </p>
    </div>

    <a class="btn btn-primary" href="pembayaran.php?tambah=1">
        + Tambahkan Metode Pembayaran
    </a>
</div>

<?php if ($showForm): ?>
    <section class="admin-card" id="form-metode-pembayaran">
        <h2><?= $editingMethod ? 'Edit Metode Pembayaran' : 'Tambahkan Metode Pembayaran' ?></h2>

        <form method="post" action="../api/admin.php" enctype="multipart/form-data">
            <input type="hidden" name="action" value="save_payment_method">
            <input type="hidden" name="id" value="<?= (int) ($editingMethod['id'] ?? 0) ?>">
            <?= csrf_field() ?>

            <div class="form-grid">
                <div class="field">
                    <label for="name">Nama Metode Pembayaran</label>
                    <input
                        id="name"
                        name="name"
                        type="text"
                        maxlength="100"
                        value="<?= e($editingMethod['name'] ?? '') ?>"
                        placeholder="Contoh: Transfer Bank BRI"
                        required
                    >
                </div>

                <div class="field">
                    <label for="description">Deskripsi</label>
                    <input
                        id="description"
                        name="description"
                        type="text"
                        maxlength="255"
                        value="<?= e($editingMethod['description'] ?? '') ?>"
                        placeholder="Keterangan metode pembayaran"
                    >
                </div>

                <div class="field full">
                    <label for="instructions">Petunjuk Pembayaran</label>
                    <textarea
                        id="instructions"
                        name="instructions"
                        rows="4"
                        placeholder="Masukkan petunjuk pembayaran..."
                    ><?= e($editingMethod['instructions'] ?? '') ?></textarea>
                    <small class="muted">Petunjuk ini akan ditampilkan kepada pelanggan.</small>
                </div>

                <div class="field full">
                    <label style="display:flex;gap:10px;align-items:center">
                        <input
                            type="checkbox"
                            name="requires_proof"
                            value="1"
                            style="width:auto"
                            <?= !isset($editingMethod['requires_proof']) || (int) $editingMethod['requires_proof'] === 1 ? 'checked' : '' ?>
                        >
                        Metode ini memerlukan unggahan bukti pembayaran.
                    </label>
                </div>

                <div class="field full">
                    <label for="qris_image">Upload Foto Barcode QRIS (opsional)</label>
                    <input
                        type="file"
                        id="qris_image"
                        name="qris_image"
                        accept="image/jpeg,image/png,image/webp"
                    >
                    <small class="muted">
                        Format JPG, PNG, atau WEBP. Maksimal 4 MB. Kosongkan saat mengedit jika tidak ingin mengganti gambar lama.
                    </small>

                    <div class="qris-admin-preview" style="margin-top:15px">
                        <p><b>Preview Gambar QRIS</b></p>
                        <img
                            id="qrisPreview"
                            src="<?= e($editingImageUrl) ?>"
                            alt="Preview gambar QRIS"
                            style="max-width:220px;max-height:260px;object-fit:contain;border-radius:12px;padding:8px;background:#fff;border:1px solid #ddd;<?= $editingImageUrl !== '' ? '' : 'display:none;' ?>"
                        >
                        <p id="qrisNoImage" class="muted" style="<?= $editingImageUrl !== '' ? 'display:none;' : '' ?>">
                            Belum ada gambar QRIS.
                        </p>
                    </div>
                </div>
            </div>

            <div class="actions" style="margin-top:16px">
                <button class="btn btn-primary" type="submit">
                    <?= $editingMethod ? 'Simpan Perubahan' : 'Simpan Metode Pembayaran' ?>
                </button>
                <a class="btn btn-outline" href="pembayaran.php">Batal</a>
            </div>
        </form>
    </section>
<?php endif; ?>

<section class="admin-card">
    <div style="margin-bottom:16px">
        <h2>Metode Pembayaran yang Tersedia</h2>
        <p class="muted">Daftar metode pembayaran yang telah ditambahkan ke dalam sistem.</p>
    </div>

    <?php if ($methods): ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Nama Metode</th>
                        <th>Deskripsi</th>
                        <th>Gambar QRIS</th>
                        <th>Bukti Pembayaran</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($methods as $method): ?>
                        <?php
                        $methodImage = trim((string) ($method['qris_image'] ?? ''));
                        $methodImageUrl = $methodImage !== ''
                            ? '../' . ltrim($methodImage, '/')
                            : '';
                        ?>
                        <tr>
                            <td><b><?= e($method['name']) ?></b></td>
                            <td><?= e($method['description'] ?: '-') ?></td>
                            <td>
                                <?php if ($methodImageUrl !== ''): ?>
                                    <img
                                        src="<?= e($methodImageUrl) ?>"
                                        alt="QRIS <?= e($method['name']) ?>"
                                        loading="lazy"
                                        style="width:65px;height:65px;object-fit:contain;border-radius:8px"
                                    >
                                <?php else: ?>
                                    <span class="muted">Tidak ada</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= (int) $method['requires_proof'] ? 'Diperlukan' : 'Tidak diperlukan' ?>
                            </td>
                            <td>
                                <div style="display:flex;gap:6px;flex-wrap:wrap">
                                    <a
                                        href="pembayaran.php?edit=<?= (int) $method['id'] ?>"
                                        class="btn btn-outline btn-sm"
                                    >Edit</a>

                                    <form
                                        method="post"
                                        action="../api/admin.php"
                                        onsubmit="return confirm('Yakin ingin menghapus metode pembayaran ini?')"
                                    >
                                        <input type="hidden" name="action" value="delete_payment_method">
                                        <input type="hidden" name="id" value="<?= (int) $method['id'] ?>">
                                        <?= csrf_field() ?>
                                        <button class="btn btn-danger btn-sm" type="submit">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <p class="muted">Belum ada metode pembayaran.</p>
    <?php endif; ?>
</section>

<script>
(() => {
    const input = document.getElementById('qris_image');
    const preview = document.getElementById('qrisPreview');
    const emptyMessage = document.getElementById('qrisNoImage');

    if (!input || !preview || !emptyMessage) return;

    let currentObjectUrl = null;

    input.addEventListener('change', () => {
        const file = input.files && input.files[0];
        if (!file) return;

        if (currentObjectUrl) URL.revokeObjectURL(currentObjectUrl);
        currentObjectUrl = URL.createObjectURL(file);
        preview.src = currentObjectUrl;
        preview.style.display = 'block';
        emptyMessage.style.display = 'none';
    });
})();
</script>

<?php require '_foot.php'; ?>
