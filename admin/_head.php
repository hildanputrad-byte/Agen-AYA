<?php
require_once __DIR__ . '/../config/config.php';

$u = require_admin();
$user = $u;
$pageTitle = $page_title ?? 'Admin';
$siteName = site_setting('site_name', 'Agen AYA');
$faviconPath = site_setting('favicon_path');
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> - <?= e($siteName) ?></title>

    <?php if ($faviconPath !== ''): ?>
        <link rel="icon" href="../<?= e($faviconPath) ?>">
    <?php endif; ?>

    <link rel="stylesheet" href="../assets/css/app.css?v=aya-mobile-fix-20261126">
    <script src="https://unpkg.com/lucide@latest" defer></script>
</head>
<body>
    <div class="admin-layout">
        <?php include __DIR__ . '/../components/admin_nav.php'; ?>

        <main class="admin-main">
