<footer class="aya-footer">
    <div class="container aya-footer-grid">
        <div>
            <strong class="aya-footer-brand">Agen AYA</strong>
            <p>Agen LPG dan kebutuhan rumah tangga harian. Belanja mudah, aman, dan praktis.</p>
        </div>
        <div>
            <b>Belanja</b>
            <a href="produk.php">Katalog Produk</a>
            <a href="promo.php">Promo</a>
            <a href="keranjang.php">Keranjang</a>
        </div>
        <div>
            <b>Bantuan</b>
            <a href="faq.php">FAQ</a>
            <a href="kontak.php">Kontak</a>
            <a href="syarat-ketentuan.php">Syarat &amp; Ketentuan</a>
            <a href="kebijakan-privasi.php">Kebijakan Privasi</a>
        </div>
        <div>
            <b>Kontak Agen</b>
            <span><?= e(site_setting('contact_phone', 'Kontak belum diatur')) ?></span>
            <span><?= e(site_setting('contact_email', 'Email belum diatur')) ?></span>
            <span><?= e(site_setting('contact_address', 'Alamat belum diatur')) ?></span>
        </div>
    </div>
    <div class="container aya-footer-bottom">
        © <?= date('Y') ?> Agen AYA · Gas LPG &amp; Air Mineral
    </div>
</footer>
