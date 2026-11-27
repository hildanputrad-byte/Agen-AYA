<?php
$base = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\');
$flash = take_flash();
$customer = current_customer();
$wishCount = 0;
$notificationCount = 0;
if ($customer) {
    try {
        $q = db()->prepare('SELECT COUNT(*) FROM wishlists WHERE customer_id=?');
        $q->execute([$customer['id']]);
        $wishCount = (int)$q->fetchColumn();
        $q = db()->prepare("SELECT COUNT(*) FROM orders WHERE customer_id=? AND order_status IN ('Baru','Diproses')");
        $q->execute([$customer['id']]);
        $notificationCount = (int)$q->fetchColumn();
    } catch (Throwable $e) {}
}
?>
<header class="aya-customer-header">
    <nav class="navbar">
        <div class="container nav-inner aya-header-inner">
            <a class="brand" href="<?= e($base) ?>/index.php" aria-label="Agen AYA Beranda">
                <img src="<?= e($base) ?>/../<?= e(site_setting('logo_path', 'assets/images/logo.png')) ?>" alt="Logo Agen AYA" class="brand-logo">
                <span class="brand-caption"><strong>Agen AYA</strong><small>Gas LPG & kebutuhan harian</small></span>
            </a>
            <form class="aya-header-search" action="<?= e($base) ?>/produk.php" method="get" role="search">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.6"></circle><path d="m16 16 5 5"></path></svg>
                <input type="search" name="q" placeholder="Cari gas LPG, air mineral, dan kebutuhan lainnya..." value="<?= e($_GET['q'] ?? '') ?>" aria-label="Cari produk">
                <button type="submit">Cari</button>
            </form>
            <div class="aya-header-actions">
                <a class="aya-icon-link" href="<?= e($base) ?>/profil.php?tab=wishlist" title="Wishlist" aria-label="Wishlist"><svg viewBox="0 0 24 24"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8L12 21l8.8-8.6a5.5 5.5 0 0 0 0-7.8Z"></path></svg><?php if($wishCount):?><span class="aya-count"><?= $wishCount ?></span><?php endif;?></a>
                <a class="aya-icon-link" href="<?= e($base) ?>/riwayat-pesanan.php" title="Notifikasi pesanan" aria-label="Notifikasi pesanan"><svg viewBox="0 0 24 24"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"></path><path d="M10 21h4"></path></svg><?php if($notificationCount):?><span class="aya-count"><?= $notificationCount ?></span><?php endif;?></a>
                <a class="aya-icon-link aya-cart-link" href="<?= e($base) ?>/keranjang.php" title="Keranjang" aria-label="Keranjang"><svg viewBox="0 0 24 24"><path d="M3 3h2l2.4 12.2a2 2 0 0 0 2 1.6h8.8a2 2 0 0 0 2-1.6L22 7H6"></path><circle cx="9" cy="20" r="1.5"></circle><circle cx="18" cy="20" r="1.5"></circle></svg><span id="cartCount" class="aya-count aya-cart-count"><?= cart_count() ?></span></a>
                <?php if($customer):?><a class="aya-profile-link" href="<?= e($base) ?>/profil.php" title="Profil Saya"><span class="aya-avatar"><?= e(mb_strtoupper(mb_substr($customer['name'],0,1))) ?></span><span class="aya-profile-name">Profil</span></a><?php else:?><a class="btn btn-primary btn-sm" href="<?= e($base) ?>/login.php">Masuk</a><?php endif;?>
            </div>
            <button class="menu-toggle" id="menuToggle" type="button" aria-label="Buka menu" aria-expanded="false" aria-controls="customerNavigation"><span class="burger-lines" aria-hidden="true"><i></i><i></i><i></i></span></button>
        </div>
        <div class="aya-categories-bar"><div class="container aya-categories-inner"><a href="<?= e($base) ?>/index.php">Beranda</a><a href="<?= e($base) ?>/produk.php?category=Gas%20LPG">Gas LPG</a><a href="<?= e($base) ?>/produk.php?category=Air%20Mineral">Air Mineral</a><a href="<?= e($base) ?>/produk.php">Semua Produk</a><a href="<?= e($base) ?>/promo.php">Promo</a><a href="<?= e($base) ?>/tentang.php">Tentang Kami</a><a href="<?= e($base) ?>/kontak.php">Kontak</a></div></div>
    </nav>
    <div class="aya-mobile-search"><form action="<?= e($base) ?>/produk.php" method="get"><input type="search" name="q" placeholder="Cari produk..." value="<?= e($_GET['q'] ?? '') ?>"><button aria-label="Cari">⌕</button></form></div>
    <div class="nav-menu" id="customerNavigation"><div class="container nav-links"><a href="<?= e($base) ?>/index.php">Beranda</a><a href="<?= e($base) ?>/produk.php">Katalog</a><a href="<?= e($base) ?>/promo.php">Promo</a><a href="<?= e($base) ?>/tentang.php">Tentang Kami</a><a href="<?= e($base) ?>/kontak.php">Kontak Kami</a><a href="<?= e($base) ?>/faq.php">Bantuan</a><?php if($customer):?><a href="<?= e($base) ?>/profil.php">Profil Saya</a><a href="<?= e($base) ?>/riwayat-pesanan.php">Pesanan Saya</a><?php else:?><a href="<?= e($base) ?>/login.php">Masuk</a><?php endif;?></div></div>
</header>
<?php if($flash):?><div class="container"><div class="flash <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div></div><?php endif;?>
<script>
(()=>{const button=document.getElementById('menuToggle'),nav=document.getElementById('customerNavigation');if(!button||!nav)return;const close=()=>{document.body.classList.remove('nav-open');button.setAttribute('aria-expanded','false');button.setAttribute('aria-label','Buka menu');};button.addEventListener('click',()=>{const opened=document.body.classList.toggle('nav-open');button.setAttribute('aria-expanded',opened?'true':'false');button.setAttribute('aria-label',opened?'Tutup menu':'Buka menu');});nav.querySelectorAll('a').forEach(a=>a.addEventListener('click',close));window.addEventListener('resize',()=>{if(window.innerWidth>900)close();});})();
</script>
