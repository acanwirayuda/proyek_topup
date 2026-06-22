<?php
// includes/admin_sidebar.php
$admin_page = basename($_SERVER['PHP_SELF']);
?>
<div class="admin-sidebar">
    <div style="margin-bottom: 1rem;">
        <a href="<?= BASE_URL ?>" class="logo" style="font-size: 1.3rem;">
            Gaming<span>House</span> <span style="font-size: 0.75rem; vertical-align: middle; background: var(--accent); color: var(--bg); padding: 0.15rem 0.4rem; border-radius: 4px; font-weight:700;">ADM</span>
        </a>
    </div>

    <div class="admin-menu">
        <a href="<?= BASE_URL ?>admin/dashboard.php" class="admin-menu-item <?= $admin_page === 'dashboard.php' ? 'active' : '' ?>">
            <span>📊</span> Dashboard
        </a>
        <a href="<?= BASE_URL ?>admin/games.php" class="admin-menu-item <?= $admin_page === 'games.php' ? 'active' : '' ?>">
            <span>🎮</span> Kelola Game
        </a>
        <a href="<?= BASE_URL ?>admin/categories.php" class="admin-menu-item <?= $admin_page === 'categories.php' ? 'active' : '' ?>">
            <span>🗂️</span> Kelola Kategori
        </a>
        <a href="<?= BASE_URL ?>admin/products.php" class="admin-menu-item <?= $admin_page === 'products.php' ? 'active' : '' ?>">
            <span>💎</span> Kelola Produk
        </a>
        <a href="<?= BASE_URL ?>admin/transactions.php" class="admin-menu-item <?= $admin_page === 'transactions.php' ? 'active' : '' ?>">
            <span>💸</span> Transaksi
        </a>
        <a href="<?= BASE_URL ?>admin/users.php" class="admin-menu-item <?= $admin_page === 'users.php' ? 'active' : '' ?>">
            <span>👥</span> Kelola User
        </a>
        <a href="<?= BASE_URL ?>admin/settings.php" class="admin-menu-item <?= $admin_page === 'settings.php' ? 'active' : '' ?>">
            <span>⚙️</span> Pengaturan Website
        </a>
    </div>

    <div style="margin-top: auto; border-top: 1px solid var(--card-border); padding-top: 1.5rem;">
        <div style="font-size: 0.8rem; color: var(--text-muted); margin-bottom: 0.75rem;">Masuk sebagai:<br><strong style="color:var(--text-main);"><?= e($_SESSION['user_name']) ?></strong></div>
        <a href="<?= BASE_URL ?>" class="btn btn-outline" style="font-size: 0.8rem; width: 100%; text-align: center; display: block; margin-bottom: 0.5rem;">Lihat Toko</a>
        <a href="<?= BASE_URL ?>auth/logout.php" class="btn btn-primary" style="font-size: 0.8rem; width: 100%; display: block; text-align: center; background: var(--danger); box-shadow: none;">Logout</a>
    </div>
</div>
