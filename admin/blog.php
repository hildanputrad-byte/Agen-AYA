<?php
$page_title = 'Blog & Berita';
require '_head.php';
if (($u['role'] ?? '') !== 'Admin') { http_response_code(403); exit('Akses ditolak.'); }
$posts = db()->query('SELECT * FROM blog_posts ORDER BY created_at DESC')->fetchAll();
?>
<div class="admin-top">
    <div>
        <span class="eyebrow">KONTEN WEBSITE</span>
        <h1>Blog & Berita</h1>
        <p class="muted">Buat artikel informasi produk dan kebutuhan rumah tangga untuk pelanggan.</p>
    </div>
</div>
<div class="admin-card">
    <h2>Tambah Artikel</h2>
    <form method="post" action="../api/admin.php">
        <input type="hidden" name="action" value="save_blog_post">
        <?= csrf_field() ?>
        <div class="form-grid">
            <div class="field full">
                <label>Judul Artikel</label>
                <input name="title" maxlength="180" required>
            </div>
            <div class="field full">
                <label>Ringkasan</label>
                <textarea name="excerpt" rows="2" maxlength="500"></textarea>
            </div>
            <div class="field full">
                <label>Isi Artikel</label>
                <textarea name="content" rows="8" required></textarea>
            </div>
            <div class="field">
                <label>Status</label>
                <select name="status">
                    <option value="Draft">Draft</option>
                    <option value="Terbit">Terbit</option>
                </select>
            </div>
            <div class="field">
                <label>Jadwalkan terbit (opsional)</label>
                <input type="datetime-local" name="published_at">
            </div>
        </div>
        <button class="btn btn-primary" style="margin-top:14px">Simpan Artikel</button>
    </form>
</div>
<div class="admin-card">
    <h2>Daftar Artikel</h2>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Judul</th>
                    <th>Status</th>
                    <th>Tanggal</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($posts as $post): ?>
                <tr>
                    <td>
                        <b>
                            <?= e($post['title']) ?>
                        </b>
                        <br>
                        <small>
                            <?= e($post['excerpt'] ?? '') ?>
                        </small>
                    </td>
                    <td>
                        <span class="status <?= $post['status']==='Draft'?'off':'' ?>">
                            <?= e($post['status']) ?>
                        </span>
                    </td>
                    <td>
                        <?= e($post['published_at'] ?: $post['created_at']) ?>
                    </td>
                    <td>
                        <div class="actions">
                            <form method="post" action="../api/admin.php">
                                <input type="hidden" name="action" value="toggle_blog_post">
                                <input type="hidden" name="id" value="<?= (int)$post['id'] ?>">
                                <?= csrf_field() ?>
                                <button class="btn btn-outline btn-sm">Terbit/Draft</button>
                            </form>
                            <form method="post" action="../api/admin.php">
                                <input type="hidden" name="action" value="delete_blog_post">
                                <input type="hidden" name="id" value="<?= (int)$post['id'] ?>">
                                <?= csrf_field() ?>
                                <button class="btn btn-danger btn-sm" data-confirm="Hapus artikel ini?">Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$posts): ?>
                <tr>
                    <td colspan="4" class="muted">Belum ada artikel.</td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require '_foot.php'; ?>
