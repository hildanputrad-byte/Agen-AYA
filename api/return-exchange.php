<?php
require_once __DIR__ . '/../config/config.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect('../customer/pengembalian-penukaran.php'); }
$customer = require_customer('../customer/login.php');
check_csrf();
$action = (string)($_POST['action'] ?? '');
if ($action !== 'create_return_exchange') { flash('error', 'Aksi tidak dikenali.'); redirect('../customer/pengembalian-penukaran.php'); }
$orderId = (int)($_POST['order_id'] ?? 0);
$jenis = trim((string)($_POST['jenis'] ?? ''));
$alasan = trim((string)($_POST['alasan'] ?? ''));
$replacement = trim((string)($_POST['produk_pengganti'] ?? ''));
$notes = trim((string)($_POST['bukti_catatan'] ?? ''));
try {
 if ($orderId < 1 || !in_array($jenis, ['Pengembalian','Penukaran'], true) || $alasan === '') { throw new RuntimeException('Lengkapi pesanan, jenis pengajuan, dan alasan.'); }
 if ($jenis === 'Penukaran' && $replacement === '') { throw new RuntimeException('Tuliskan produk pengganti yang diinginkan.'); }
 if (mb_strlen($alasan) > 2000 || mb_strlen($replacement) > 255 || mb_strlen($notes) > 2000) { throw new RuntimeException('Panjang keterangan melebihi batas.'); }
 $pdo = db();
 $check = $pdo->prepare("SELECT id FROM orders WHERE id=? AND customer_id=? AND order_status='Selesai' LIMIT 1");
 $check->execute([$orderId, $customer['id']]);
 if (!$check->fetch()) { throw new RuntimeException('Pesanan tidak ditemukan atau belum memenuhi syarat pengajuan.'); }
 $duplicate = $pdo->prepare('SELECT id FROM return_exchange_requests WHERE order_id=? LIMIT 1');
 $duplicate->execute([$orderId]);
 if ($duplicate->fetch()) { throw new RuntimeException('Pesanan ini sudah memiliki pengajuan pengembalian atau penukaran.'); }
 $insert = $pdo->prepare('INSERT INTO return_exchange_requests(order_id,jenis,alasan,produk_pengganti,bukti_catatan) VALUES(?,?,?,?,?)');
 $insert->execute([$orderId,$jenis,$alasan,$jenis === 'Penukaran' ? $replacement : null,$notes ?: null]);
 flash('success', 'Pengajuan ' . strtolower($jenis) . ' berhasil dikirim. Silakan pantau statusnya di halaman ini.');
} catch (Throwable $e) {
 flash('error', $e instanceof PDOException ? 'Pengajuan belum dapat disimpan. Pastikan database pengembalian & penukaran sudah disiapkan.' : $e->getMessage());
}
redirect('../customer/pengembalian-penukaran.php');
