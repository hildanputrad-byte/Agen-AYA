<?php
$page_title = 'Pengguna';
require '_head.php';

if ($u['role'] !== 'Admin') {
http_response_code(403);
exit('Akses ditolak.');
}

$users = db()->query(
'SELECT * FROM users ORDER BY id DESC'
)->fetchAll();
?>
<div class="admin-top">
    <div>
        <span class="eyebrow">AKSES</span>
        <h1>Pengguna</h1>
        <p class="muted">
            Kelola akun Admin dan Kasir.
        </p>
    </div>
</div>
<div class="admin-card">
    <h2>Tambah Pengguna</h2>
    <form
    method="post"
    action="../api/admin.php"
    >
    <input
    type="hidden"
    name="action"
    value="save_user"
    >
    <?= csrf_field() ?>
    <div class="form-grid">
        <div class="field">
            <label>Nama</label>
            <input
            name="name"
            required
            >
        </div>
        <div class="field">
            <label>Username</label>
            <input
            name="username"
            required
            >
        </div>
        <div class="field">
            <label>Password</label>
            <input
            type="password"
            name="password"
            required
            minlength="6"
            >
        </div>
        <div class="field">
            <label>Role</label>
            <select name="role">
                <option>Admin</option>
                <option>Kasir</option>
            </select>
        </div>
    </div>
    <button
    class="btn btn-primary"
    style="margin-top:16px"
    >
    Tambah Pengguna
</button>
</form>
</div>
<div class="admin-card">
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Username</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $x): ?>
                <tr>
                    <td>
                        <?= e($x['name']) ?>
                    </td>
                    <td>
                        <?= e($x['username']) ?>
                    </td>
                    <td>
                        <?= e($x['role']) ?>
                    </td>
                    <td>
                        <span class="status <?= ($x['status'] !== 'Aktif' ? 'off' : '') ?>">
                            <?= e($x['status']) ?>
                        </span>
                    </td>
                    <td>
                        <?php if ($x['id'] != $u['id']): ?>
                        <form
                        method="post"
                        action="../api/admin.php"
                        >
                        <input
                        type="hidden"
                        name="action"
                        value="toggle_user"
                        >
                        <input
                        type="hidden"
                        name="id"
                        value="<?= $x['id'] ?>"
                        >
                        <?= csrf_field() ?>
                        <button class="btn btn-outline btn-sm">
                            Toggle Status
                        </button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
</div>
<?php require '_foot.php'; ?>
