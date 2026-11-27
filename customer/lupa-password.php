<?php

require_once __DIR__ . '/../config/config.php';

if (current_customer()) {
redirect('profil.php');
}

$flash = take_flash();
?>
<!doctype html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Lupa Kata Sandi - Agen AYA</title>
        <link rel="stylesheet" href="../assets/css/app.css?v=aya-mobile-fix-20261126">
    <?php if (site_setting('favicon_path') !== ''): ?>
<link rel="icon" href="../<?= e(site_setting('favicon_path')) ?>">
<?php endif; ?>
</head>
    <body class="login-shell">
        <div>
            <div class="login-brand">
                <img
                src="../assets/images/logo.png"
                alt="Logo Agen AYA"
                class="customer-auth-logo"
                >
                <h1>Agen AYA</h1>
                <div class="muted">Ubah kata sandi pelanggan</div>
            </div>
            <div class="login-card">
                <h2>Lupa Kata Sandi?</h2>
                <p class="muted">
                    Masukkan email dan username yang terdaftar, lalu buat password baru.
                </p>
                <?php if ($flash): ?>
                <div class="flash <?= e($flash['type']) ?>">
                    <?= e($flash['message']) ?>
                </div>
                <?php endif; ?>
                <form method="post" action="../api/customer-auth.php">
                    <input type="hidden" name="action" value="forgot_password">
                    <?= csrf_field() ?>
                    <div class="field">
                        <label for="email">Email</label>
                        <input id="email" type="email" name="email" required autocomplete="email">
                    </div>
                    <div class="field" style="margin-top:12px">
                        <label for="username">Username</label>
                        <input id="username" name="username" required autocomplete="username">
                    </div>
                    <div class="field" style="margin-top:12px">
                        <label for="password">Password Baru</label>
                        <input id="password" type="password" name="password" required autocomplete="new-password">
                    </div>
                    <div class="field" style="margin-top:12px">
                        <label for="password_confirmation">Konfirmasi Password Baru</label>
                        <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">
                    </div>
                    <button
                    type="submit"
                    class="btn btn-primary w-full"
                    style="margin-top:18px"
                    >
                    Ubah Password
                </button>
            </form>
            <div class="auth-links">
                <a href="../login.php">Kembali ke Login</a>
            </div>
        </div>
    </div>
</body>
</html>
