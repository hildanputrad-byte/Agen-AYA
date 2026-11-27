<?php

require_once __DIR__ . '/../config/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
redirect('../login.php');
}

check_csrf();

$action = $_POST['action'] ?? '';
$pdo = db();

try {
switch ($action) {
case 'login':
$identity = trim((string) ($_POST['identity'] ?? ''));
$password = (string) ($_POST['password'] ?? '');

if ($identity === '' || $password === '') {
throw new RuntimeException('Username/email dan password wajib diisi.');
}

$s = $pdo->prepare(
'SELECT *
FROM customers
WHERE (username=? OR email=?)
AND status="Aktif"
LIMIT 1'
);

$s->execute([$identity, strtolower($identity)]);
$customer = $s->fetch();

if (
!$customer
|| !password_verify($password, $customer['password_hash'])
) {
throw new RuntimeException('Username/email atau password salah.');
}

login_customer($customer);

flash('success', 'Selamat datang kembali, ' . $customer['name'] . '.');
redirect('../customer/index.php');

case 'register':
$name = trim((string) ($_POST['name'] ?? ''));
$email = strtolower(trim((string) ($_POST['email'] ?? '')));
$username = trim((string) ($_POST['username'] ?? ''));
$password = (string) ($_POST['password'] ?? '');
$passwordConfirmation = (string) ($_POST['password_confirmation'] ?? '');

if ($name === '' || $email === '' || $username === '' || $password === '') {
throw new RuntimeException('Semua data pendaftaran wajib diisi.');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
throw new RuntimeException('Format email tidak valid.');
}

if (!preg_match('/^[A-Za-z0-9._-]{4,60}$/', $username)) {
throw new RuntimeException(
'Username harus 4-60 karakter dan hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda minus.'
);
}

if (strlen($password) < 6) {
throw new RuntimeException('Password minimal 6 karakter.');
}

if ($password !== $passwordConfirmation) {
throw new RuntimeException('Konfirmasi password tidak sama.');
}

$s = $pdo->prepare(
'SELECT id
FROM customers
WHERE email=? OR username=?
LIMIT 1'
);

$s->execute([$email, $username]);

if ($s->fetch()) {
throw new RuntimeException('Email atau username sudah digunakan.');
}

// Username customer tidak boleh bertabrakan dengan akun Admin/Kasir.
$adminUsernameCheck = $pdo->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
$adminUsernameCheck->execute([$username]);
if ($adminUsernameCheck->fetch()) {
    throw new RuntimeException('Username sudah digunakan. Silakan pilih username lain.');
}

$s = $pdo->prepare(
'INSERT INTO customers(name,email,username,password_hash,status)
VALUES(?,?,?, ?,"Aktif")'
);

$s->execute([
$name,
$email,
$username,
password_hash($password, PASSWORD_DEFAULT),
]);

$id = (int) $pdo->lastInsertId();

$s = $pdo->prepare('SELECT * FROM customers WHERE id=?');
$s->execute([$id]);
$customer = $s->fetch();

login_customer($customer);

flash('success', 'Akun berhasil dibuat. Selamat datang di Agen AYA.');
redirect('../customer/profil.php');

case 'forgot_password':
$email = strtolower(trim((string) ($_POST['email'] ?? '')));
$username = trim((string) ($_POST['username'] ?? ''));
$password = (string) ($_POST['password'] ?? '');
$passwordConfirmation = (string) ($_POST['password_confirmation'] ?? '');

if ($email === '' || $username === '' || $password === '') {
throw new RuntimeException('Email, username, dan password baru wajib diisi.');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
throw new RuntimeException('Format email tidak valid.');
}

if (strlen($password) < 6) {
throw new RuntimeException('Password baru minimal 6 karakter.');
}

if ($password !== $passwordConfirmation) {
throw new RuntimeException('Konfirmasi password tidak sama.');
}

$s = $pdo->prepare(
'SELECT *
FROM customers
WHERE email=? AND username=? AND status="Aktif"
LIMIT 1'
);

$s->execute([$email, $username]);
$customer = $s->fetch();

if (!$customer) {
throw new RuntimeException('Data akun tidak ditemukan. Periksa email dan username.');
}

$s = $pdo->prepare(
'UPDATE customers
SET password_hash=?
WHERE id=?'
);

$s->execute([
password_hash($password, PASSWORD_DEFAULT),
$customer['id'],
]);

flash('success', 'Password berhasil diubah. Silakan masuk dengan password baru.');
redirect('../login.php');

default:
throw new RuntimeException('Permintaan autentikasi tidak valid.');
}
} catch (Throwable $e) {
flash('error', $e->getMessage());

if ($action === 'register') {
redirect('../customer/register.php');
}

if ($action === 'forgot_password') {
redirect('../customer/lupa-password.php');
}

redirect('../login.php');
}
