<?php
// includes/header.php
require_once __DIR__ . '/../config/config.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($page_title) ? $page_title . ' - ' . SITE_NAME : SITE_NAME . ' - Platform Top Up Game Tercepat & Terpercaya' ?></title>
    <!-- Meta SEO -->
    <meta name="description" content="Top Up game favoritmu dengan sistem pembayaran otomatis instant 24 jam. Proses cepat, aman, dan harga termurah.">
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Main Style -->
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
    <?php if (isset($admin_mode) && $admin_mode === true): ?>
        <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/admin.css">
    <?php endif; ?>
</head>
<body>
<?php require_once __DIR__ . '/navbar.php'; ?>
