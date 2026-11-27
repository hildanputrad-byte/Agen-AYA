<?php
require_once __DIR__ . '/../config/config.php';

track_store_visit();
$id = (int)($_GET['id'] ?? 0);
if ($id > 0) {
$s = db()->prepare("SELECT * FROM blog_posts WHERE id=? AND status='Terbit' AND (published_at IS NULL OR published_at<=NOW()) LIMIT 1");
$s->execute([$id]);
$post = $s->fetch();
if (!$post) { http_response_code(404); exit('Artikel tidak ditemukan.'); }
} else {
$posts = db()->query("SELECT id,title,excerpt,published_at,created_at FROM blog_posts WHERE status='Terbit' AND (published_at IS NULL OR published_at<=NOW()) ORDER BY COALESCE(published_at,created_at) DESC")->fetchAll();
}
?>
<!doctype html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>
            <?= isset($post) ? e($post['title']) : 'Blog & Berita' ?> - Agen AYA</title>
            <link rel="stylesheet" href="../assets/css/app.css?v=aya-mobile-fix-20261126">
        <?php if (site_setting('favicon_path') !== ''): ?>
<link rel="icon" href="../<?= e(site_setting('favicon_path')) ?>">
<?php endif; ?>
</head>
        <body>
            <?php include __DIR__ . '/../components/customer_nav.php'; ?>
            <main class="container section">
                <?php if (isset($post)): ?>
                <article class="card" style="max-width:900px;margin:auto;line-height:1.8">
                    <a href="blog.php" class="btn btn-outline btn-sm">← Semua Artikel</a>
                    <span class="eyebrow" style="display:block;margin-top:18px">BLOG & BERITA AGEN AYA</span>
                    <h1>
                        <?= e($post['title']) ?>
                    </h1>
                    <p class="muted">
                        <?= e(date('d F Y', strtotime($post['published_at'] ?: $post['created_at']))) ?>
                    </p>
                    <?php if ($post['excerpt']): ?>
                    <p>
                        <b>
                            <?= e($post['excerpt']) ?>
                        </b>
                    </p>
                    <?php endif; ?>
                    <div>
                        <?= nl2br(e($post['content'])) ?>
                    </div>
                </article>
                <?php else: ?>
                <div class="catalog-header">
                    <span class="eyebrow">INFORMASI DAN TIPS</span>
                    <h1>Blog & Berita Agen AYA</h1>
                    <p class="muted">Artikel seputar produk dan kebutuhan rumah tangga.</p>
                </div>
                <?php if (!$posts): ?>
                <div class="card muted">Belum ada artikel yang diterbitkan.</div>
                <?php else: ?>
                <div class="product-grid" style="grid-template-columns:repeat(auto-fit,minmax(min(100%,260px),1fr))">
                    <?php foreach ($posts as $item): ?>
                    <article class="card">
                        <span class="eyebrow">ARTIKEL AGEN AYA</span>
                        <h2>
                            <?= e($item['title']) ?>
                        </h2>
                        <p class="muted">
                            <?= e($item['excerpt'] ?: 'Baca informasi selengkapnya dari Agen AYA.') ?>
                        </p>
                        <small class="muted">
                            <?= e(date('d-m-Y', strtotime($item['published_at'] ?: $item['created_at']))) ?>
                        </small>
                        <p>
                            <a class="btn btn-primary" href="blog.php?id=<?= (int)$item['id'] ?>">Baca Artikel</a>
                        </p>
                    </article>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                <?php endif; ?>
            </main>
        </body>
    </html>
