<?php
$user = current_user();
$flash = take_flash();
$currentPage = basename($_SERVER['PHP_SELF'] ?? '');

$adminMenu = [
    ['file' => 'dashboard.php', 'label' => 'Dashboard', 'icon' => 'layout-dashboard'],
    ['file' => 'produk.php', 'label' => 'Produk', 'icon' => 'package'],
    ['file' => 'kategori.php', 'label' => 'Kategori', 'icon' => 'tags'],
    ['file' => 'stok.php', 'label' => 'Manajemen Stok', 'icon' => 'warehouse'],
    ['file' => 'promosi.php', 'label' => 'Promosi & Voucher', 'icon' => 'ticket-percent'],
    ['file' => 'pesanan.php', 'label' => 'Pesanan', 'icon' => 'shopping-bag'],
    ['file' => 'laporan.php', 'label' => 'Laporan & Analitik', 'icon' => 'chart-no-axes-combined'],

];

$managementMenu = [
    ['file' => 'blog.php', 'label' => 'Blog & Berita', 'icon' => 'file-text'],
    ['file' => 'pengiriman.php', 'label' => 'Pengiriman', 'icon' => 'map-pin'],
    ['file' => 'pengeluaran.php', 'label' => 'Laporan Pengeluaran', 'icon' => 'wallet'],
    ['file' => 'pengembalian-penukaran.php', 'label' => 'Pengembalian & Penukaran', 'icon' => 'refresh-ccw'],
    ['file' => 'pembayaran.php', 'label' => 'Pembayaran', 'icon' => 'credit-card'],
    ['file' => 'pengguna.php', 'label' => 'Pengguna', 'icon' => 'user-round-cog'],
    ['file' => 'crm.php', 'label' => 'CRM & Ulasan', 'icon' => 'users-round'],
    ['file' => 'pelanggan.php', 'label' => 'Pelanggan', 'icon' => 'contact-round'],
    ['file' => 'pengaturan-website.php', 'label' => 'Pengaturan Website', 'icon' => 'settings'],
    ['file' => 'pesan-kontak.php', 'label' => 'Pesan Kontak', 'icon' => 'mail'],
];
?>

<aside class="admin-sidebar">
    <a class="admin-brand" href="dashboard.php" aria-label="Agen AYA - Dashboard">
        <img
            src="../<?= e(site_setting('logo_path', 'assets/images/logo.png')) ?>"
            alt="Logo Agen AYA"
            class="admin-logo"
        >
        <span>
            <strong>Agen AYA</strong>
            <small>ERP Agen &amp; Distribusi</small>
        </span>
    </a>

    <div class="admin-user">
        <strong><?= e($user['name'] ?? 'Pengguna') ?></strong>
        <span><?= e($user['role'] ?? '') ?></span>
    </div>

    <nav class="admin-menu" aria-label="Menu admin">
        <span class="admin-menu-heading">MENU UTAMA</span>

        <?php foreach ($adminMenu as $item): ?>
            <?php
            $isActive = $currentPage === $item['file']
                || ($item['file'] === 'laporan.php' && $currentPage === 'analitik.php');
            ?>
            <a
                class="admin-menu-link <?= $isActive ? 'active' : '' ?>"
                href="<?= e($item['file']) ?>"
                <?= $isActive ? 'aria-current="page"' : '' ?>
            >
                <i data-lucide="<?= e($item['icon']) ?>" aria-hidden="true"></i>
                <span><?= e($item['label']) ?></span>
            </a>
        <?php endforeach; ?>

        <?php if (($user['role'] ?? '') === 'Admin'): ?>
            <span class="admin-menu-heading">MANAJEMEN</span>

            <?php foreach ($managementMenu as $item): ?>
                <?php $isActive = $currentPage === $item['file']; ?>
                <a
                    class="admin-menu-link <?= $isActive ? 'active' : '' ?>"
                    href="<?= e($item['file']) ?>"
                    <?= $isActive ? 'aria-current="page"' : '' ?>
                >
                    <i data-lucide="<?= e($item['icon']) ?>" aria-hidden="true"></i>
                    <span><?= e($item['label']) ?></span>
                </a>
            <?php endforeach; ?>
        <?php endif; ?>
    </nav>

    <div class="sidebar-bottom">
        <a href="../customer/index.php">Lihat Toko</a>
        <a href="../logout.php">Keluar</a>
    </div>
</aside>

<?php if ($flash): ?>
    <div class="admin-flash <?= e($flash['type']) ?>">
        <?= e($flash['message']) ?>
    </div>
<?php endif; ?>
