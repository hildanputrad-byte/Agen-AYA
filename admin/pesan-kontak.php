<?php
$page_title = 'Pesan Kontak';
require_once __DIR__ . '/../config/config.php';
$u = require_role('Admin');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $messageId = (int) ($_POST['message_id'] ?? 0);
    $status = (string) ($_POST['status'] ?? '');

    if (!in_array($status, ['Baru', 'Dibaca', 'Dibalas'], true)) {
        flash('error', 'Status pesan tidak valid.');
    } else {
        $statement = $pdo->prepare(
            'UPDATE contact_messages SET status = ? WHERE id = ?'
        );
        $statement->execute([$status, $messageId]);
        flash('success', 'Status pesan berhasil diperbarui.');
    }

    redirect('pesan-kontak.php');
}

$messages = $pdo->query(
    'SELECT cm.*, c.name AS account_name
     FROM contact_messages cm
     LEFT JOIN customers c ON c.id = cm.customer_id
     ORDER BY cm.created_at DESC'
)->fetchAll();

require '_head.php';
?>
<div class="admin-top">
    <div>
        <span class="eyebrow">LAYANAN PELANGGAN</span>
        <h1>Pesan Kontak</h1>
        <p class="muted">
            Lihat pesan yang dikirim pelanggan melalui formulir Kontak Kami.
        </p>
    </div>
</div>

<div class="admin-card">
    <h2>Daftar Pesan Masuk</h2>

    <?php if (!$messages): ?>
        <div class="empty">Belum ada pesan yang masuk.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Pengirim</th>
                        <th>Subjek dan Pesan</th>
                        <th>Tanggal</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($messages as $message): ?>
                        <tr>
                            <td>
                                <b><?= e($message['name']) ?></b>
                                <br>
                                <small><?= e($message['email']) ?></small>
                            </td>
                            <td>
                                <b><?= e($message['subject']) ?></b>
                                <p><?= nl2br(e($message['message'])) ?></p>
                            </td>
                            <td><?= e($message['created_at']) ?></td>
                            <td><?= e($message['status']) ?></td>
                            <td>
                                <form method="post">
                                    <?= csrf_field() ?>
                                    <input
                                        type="hidden"
                                        name="message_id"
                                        value="<?= (int) $message['id'] ?>">
                                    <select name="status" aria-label="Status pesan">
                                        <?php foreach (['Baru', 'Dibaca', 'Dibalas'] as $status): ?>
                                            <option
                                                value="<?= e($status) ?>"
                                                <?= $message['status'] === $status ? 'selected' : '' ?>>
                                                <?= e($status) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button class="btn btn-primary btn-sm" type="submit">
                                        Simpan
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php require '_foot.php'; ?>
