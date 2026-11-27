<?php

declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

// Jika sesi aktif, arahkan ke halaman sesuai tipe akun.
if (current_user()) {
    redirect('admin/dashboard.php');
}
if (current_customer()) {
    redirect('customer/index.php');
}

$error = null;
$identity = trim((string)($_POST['identity'] ?? ''));
$flash = take_flash();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        check_csrf();
        $password = (string)($_POST['password'] ?? '');
        if ($identity === '' || $password === '') {
            throw new RuntimeException('Username/email dan password wajib diisi.');
        }

        $pdo = db();
        // Periksa akun Admin/Kasir terlebih dahulu. Akun customer tetap dicari
        // berdasarkan username atau email; role berasal dari database, bukan form.
        $adminStmt = $pdo->prepare('SELECT * FROM users WHERE username = ? AND status = "Aktif" LIMIT 1');
        $adminStmt->execute([$identity]);
        $admin = $adminStmt->fetch();

        if ($admin && password_verify($password, $admin['password_hash'])) {
            login_user($admin);
            flash('success', 'Berhasil masuk ke panel pengelolaan Agen AYA.');
            redirect('admin/dashboard.php');
        }

        $customerStmt = $pdo->prepare('SELECT * FROM customers WHERE (username = ? OR email = ?) AND status = "Aktif" LIMIT 1');
        $customerStmt->execute([$identity, strtolower($identity)]);
        $customer = $customerStmt->fetch();

        if ($customer && password_verify($password, $customer['password_hash'])) {
            login_customer($customer);
            flash('success', 'Selamat datang kembali, ' . $customer['name'] . '.');
            redirect('customer/index.php');
        }

        throw new RuntimeException('Username/email atau password salah, atau akun tidak aktif.');
    } catch (PDOException $e) {
        $error = 'Login belum dapat diproses. Periksa koneksi database dan konfigurasi aplikasi.';
    } catch (RuntimeException $e) {
        $error = $e->getMessage();
    } catch (Throwable $e) {
        // Detail database tidak ditampilkan kepada pengguna.
        $error = 'Login belum dapat diproses. Periksa koneksi database dan konfigurasi aplikasi.';
    }
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk Akun - Agen AYA</title>
    <link rel="stylesheet" href="assets/css/app.css?v=aya-unified-auth-20261127">
    <?php if (site_setting('favicon_path') !== ''): ?>
        <link rel="icon" href="<?= e(site_setting('favicon_path')) ?>">
    <?php endif; ?>
    <style>
        .unified-auth-wrap{width:min(460px,100%);margin:auto}
        .unified-auth-card{width:100%;box-sizing:border-box}
        .unified-auth-logo{width:76px;height:76px;object-fit:contain;border-radius:18px;margin:0 auto 12px;display:block}
        .unified-auth-subtitle{color:var(--muted);margin-top:6px}
        .unified-auth-note{font-size:13px;color:var(--muted);text-align:center;line-height:1.55;margin:16px 0 0}
        .unified-auth-links{display:flex;justify-content:center;gap:10px;flex-wrap:wrap;margin-top:16px;font-size:14px}
        .unified-auth-links a{font-weight:600}
        @media(max-width:480px){.login-shell{padding:14px}.unified-auth-card{padding:22px 18px;border-radius:16px}.unified-auth-logo{width:64px;height:64px}}
    </style>
</head>
<body class="login-shell">
    <main class="unified-auth-wrap">
        <header class="login-brand">
            <img src="assets/images/logo.png" alt="Logo Agen AYA" class="unified-auth-logo">
            <h1>Agen AYA</h1>
            <div class="unified-auth-subtitle">Gas LPG &amp; kebutuhan harian</div>
        </header>
        <section class="login-card unified-auth-card">
            <h2 style="text-align:center;margin-top:0">Masuk Akun</h2>
            <p class="muted" style="text-align:center;margin:0 0 20px">Gunakan akun Anda untuk berbelanja atau mengelola toko.</p>
            <?php if ($flash): ?>
                <div class="flash <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="flash error"><?= e($error) ?></div>
            <?php endif; ?>
            <form method="post" action="login.php">
                <?= csrf_field() ?>
                <div class="field">
                    <label for="identity">Username atau Email</label>
                    <input id="identity" name="identity" value="<?= e($identity) ?>" required autocomplete="username" autofocus>
                </div>
                <div class="field" style="margin-top:14px">
                    <label for="password">Password</label>
                    <input id="password" type="password" name="password" required autocomplete="current-password">
                </div>
                <button type="submit" class="btn btn-primary w-full" style="margin-top:20px">Masuk</button>
            </form>
            <div class="unified-auth-links">
                <a href="customer/lupa-password.php">Lupa password?</a>
                <span>·</span>
                <a href="customer/register.php">Daftar akun customer</a>
            </div>
            <p class="unified-auth-note">Sistem akan mengarahkan Anda secara otomatis sesuai jenis akun dan hak akses.</p>
            <a class="btn btn-outline w-full" href="customer/index.php" style="text-align:center;margin-top:18px">Kembali ke Toko</a>
        </section>
    </main>
</body>
</html>
