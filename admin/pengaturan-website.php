<?php
$page_title = 'Pengaturan Website';
require_once __DIR__ . '/../config/config.php';
$u = require_role('Admin');
$pdo = db();

/*
|--------------------------------------------------------------------------
| Simpan pengaturan umum dan informasi kontak
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $fields = [
        'site_name',
        'site_description',
        'contact_phone',
        'contact_email',
        'contact_address',
        'contact_map_url',
        'about_vision',
        'about_mission',
    ];

    try {
        $values = [];
        foreach ($fields as $field) {
            $values[$field] = trim((string) ($_POST[$field] ?? ''));
        }

        if ($values['site_name'] === '') {
            throw new RuntimeException('Nama website wajib diisi.');
        }
        if ($values['contact_email'] !== '' && !filter_var($values['contact_email'], FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Format email kontak tidak valid.');
        }
        if ($values['contact_map_url'] !== '' && !filter_var($values['contact_map_url'], FILTER_VALIDATE_URL)) {
            throw new RuntimeException('URL peta tidak valid.');
        }

        // Upload divalidasi sebelum database diubah. Upload bersifat opsional.
        $uploadedSettings = [];
        foreach (['logo' => 'logo_path', 'favicon' => 'favicon_path'] as $inputName => $settingKey) {
            if (isset($_FILES[$inputName]) && ($_FILES[$inputName]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $path = upload_image($_FILES[$inputName], 'site', $inputName);
                if ($path !== null) {
                    $uploadedSettings[$settingKey] = $path;
                }
            }
        }

        $pdo->beginTransaction();
        $statement = $pdo->prepare(
            'INSERT INTO site_settings (setting_key, setting_value)
             VALUES (?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
        );
        foreach ($values as $field => $value) {
            $statement->execute([$field, $value]);
        }
        foreach ($uploadedSettings as $settingKey => $uploadedPath) {
            $statement->execute([$settingKey, $uploadedPath]);
        }
        $pdo->commit();

        flash('success', 'Pengaturan website berhasil diperbarui.');
        redirect('pengaturan-website.php');
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Agen AYA website settings save failed: ' . $error->getMessage());
        $message = $error instanceof RuntimeException
            ? $error->getMessage()
            : 'Pengaturan gagal disimpan. Periksa database dan coba kembali.';
        flash('error', $message);
        redirect('pengaturan-website.php');
    }
}

/*
|--------------------------------------------------------------------------
| Ambil konfigurasi website saat ini
|--------------------------------------------------------------------------
*/
$settingKeys = [
    'site_name',
    'site_description',
    'contact_phone',
    'contact_email',
    'contact_address',
    'contact_map_url',
    'about_vision',
    'about_mission',
    'logo_path',
    'favicon_path',
];

$settings = [];

foreach ($settingKeys as $key) {
    $settings[$key] = site_setting($key);
}

$logoPath = $settings['logo_path'] ?: 'assets/images/logo.png';

// Template baru dimuat setelah request POST selesai agar redirect tidak bentrok dengan output.
require '_head.php';
?>

<section class="admin-top website-page-heading">
    <div>
        <span class="eyebrow">KONFIGURASI TOKO</span>
        <h1>Pengaturan Website</h1>
        <p class="muted">
            Atur identitas website, tampilan logo, favicon, dan informasi kontak toko.
        </p>
    </div>
</section>

<form method="post" enctype="multipart/form-data" class="website-settings-form">
    <?= csrf_field() ?>

    <section class="admin-card website-settings-card">
        <div class="website-section-heading">
            <span class="website-section-icon">01</span>
            <div>
                <h2>Pengaturan Umum</h2>
                <p class="muted">Informasi dasar yang digunakan sebagai identitas website.</p>
            </div>
        </div>

        <div class="form-grid website-form-grid">
            <div class="field">
                <label for="site_name">Nama Website</label>
                <input
                    id="site_name"
                    type="text"
                    name="site_name"
                    value="<?= e($settings['site_name']) ?>"
                    placeholder="Contoh: Agen AYA"
                    required
                >
            </div>

            <div class="field website-field-full">
                <label for="site_description">Deskripsi Website</label>
                <textarea
                    id="site_description"
                    name="site_description"
                    rows="3"
                    placeholder="Tuliskan deskripsi singkat toko..."
                ><?= e($settings['site_description']) ?></textarea>
            </div>
        </div>
    </section>

    <section class="admin-card website-settings-card">
        <div class="website-section-heading">
            <span class="website-section-icon">02</span>
            <div>
                <h2>Identitas Visual</h2>
                <p class="muted">Kelola logo utama dan favicon yang tampil pada website.</p>
            </div>
        </div>

        <div class="website-visual-grid">
            <div class="website-upload-panel">
                <div class="website-preview website-logo-preview">
                    <img src="../<?= e($logoPath) ?>" alt="Logo website saat ini">
                </div>

                <div class="field">
                    <label for="logo">Logo Website</label>
                    <input
                        id="logo"
                        type="file"
                        name="logo"
                        accept="image/png,image/jpeg,image/webp"
                    >
                    <small class="form-help">
                        Format JPG, PNG, atau WEBP. Ukuran maksimal 4 MB.
                    </small>
                </div>
            </div>

            <div class="website-upload-panel">
                <div class="website-preview website-favicon-preview">
                    <?php if ($settings['favicon_path'] !== ''): ?>
                        <img
                            src="../<?= e($settings['favicon_path']) ?>"
                            alt="Favicon website saat ini"
                        >
                    <?php else: ?>
                        <span>AYA</span>
                    <?php endif; ?>
                </div>

                <div class="field">
                    <label for="favicon">Favicon Website</label>
                    <input
                        id="favicon"
                        type="file"
                        name="favicon"
                        accept="image/png,image/jpeg,image/webp"
                    >
                    <small class="form-help">
                        Gunakan gambar persegi agar favicon terlihat jelas.
                    </small>
                </div>
            </div>
        </div>
    </section>

    <section class="admin-card website-settings-card">
        <div class="website-section-heading">
            <span class="website-section-icon">03</span>
            <div>
                <h2>Informasi Kontak</h2>
                <p class="muted">Informasi yang dapat digunakan pelanggan untuk menghubungi toko.</p>
            </div>
        </div>

        <div class="form-grid website-form-grid">
            <div class="field">
                <label for="contact_phone">Nomor Telepon / WhatsApp</label>
                <input
                    id="contact_phone"
                    type="text"
                    name="contact_phone"
                    value="<?= e($settings['contact_phone']) ?>"
                    placeholder="Contoh: 08xxxxxxxxxx"
                >
            </div>

            <div class="field">
                <label for="contact_email">Email Kontak</label>
                <input
                    id="contact_email"
                    type="email"
                    name="contact_email"
                    value="<?= e($settings['contact_email']) ?>"
                    placeholder="email@contoh.com"
                >
            </div>

            <div class="field website-field-full">
                <label for="contact_address">Alamat Toko</label>
                <textarea
                    id="contact_address"
                    name="contact_address"
                    rows="3"
                    placeholder="Masukkan alamat lengkap toko..."
                ><?= e($settings['contact_address']) ?></textarea>
            </div>
        </div>
    </section>

    <section class="admin-card website-settings-card">
        <div class="website-section-heading">
            <span class="website-section-icon">04</span>
            <div>
                <h2>Profil dan Lokasi Toko</h2>
                <p class="muted">
                    Informasi ini ditampilkan pada halaman Tentang Kami dan Kontak Kami.
                </p>
            </div>
        </div>

        <div class="form-grid website-form-grid">
            <div class="field website-field-full">
                <label for="about_vision">Visi Agen AYA</label>
                <textarea
                    id="about_vision"
                    name="about_vision"
                    rows="3"
                    placeholder="Tuliskan visi Agen AYA..."
                ><?= e($settings['about_vision']) ?></textarea>
            </div>

            <div class="field website-field-full">
                <label for="about_mission">Misi Agen AYA</label>
                <textarea
                    id="about_mission"
                    name="about_mission"
                    rows="4"
                    placeholder="Tuliskan misi Agen AYA..."
                ><?= e($settings['about_mission']) ?></textarea>
            </div>

            <div class="field website-field-full">
                <label for="contact_map_url">URL Embed Google Maps</label>
                <input
                    id="contact_map_url"
                    type="url"
                    name="contact_map_url"
                    value="<?= e($settings['contact_map_url']) ?>"
                    placeholder="https://www.google.com/maps?...&output=embed"
                >
                <small class="form-help">
                    Gunakan URL sematan (embed) dari Google Maps.
                </small>
            </div>
        </div>
    </section>

    <div class="website-save-bar">
        <p class="muted">Pastikan informasi sudah benar sebelum menyimpan perubahan.</p>
        <button type="submit" class="btn btn-primary">
            Simpan Pengaturan
        </button>
    </div>
</form>

<?php require '_foot.php'; ?>
