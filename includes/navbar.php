<?php
// includes/navbar.php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<nav class="navbar">
    <div class="container nav-container">
        <a href="<?= BASE_URL ?>" class="logo">
            Gaming<span>House</span>
        </a>
        <div class="nav-links">
            <a href="<?= BASE_URL ?>" class="nav-item <?= $current_page === 'index.php' ? 'active' : '' ?>">Home</a>
            <a href="<?= BASE_URL ?>check.php" class="nav-item <?= $current_page === 'check.php' ? 'active' : '' ?>">Lacak Transaksi</a>
            
            <?php if (isset($_SESSION['user_id'])): ?>
                <?php if ($_SESSION['user_role'] === 'admin'): ?>
                    <!-- Notification Bell Widget -->
                    <div class="notif-wrapper" style="position: relative; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; width: 38px; height: 38px; border-radius: 8px; background: rgba(255, 255, 255, 0.05); border: 1px solid var(--card-border); margin-right: 0.5rem;" id="notif-bell-btn">
                        <span style="font-size: 1.15rem;">🔔</span>
                        <span id="notif-badge" style="position: absolute; top: -5px; right: -5px; background: var(--danger); color: #fff; font-size: 0.65rem; padding: 0.15rem 0.35rem; border-radius: 50%; display: none; font-weight: 700; box-shadow: 0 0 8px var(--danger);">0</span>
                        
                        <!-- Notification Dropdown Menu -->
                        <div id="notif-dropdown" class="glass" style="display: none; position: absolute; top: 46px; right: 0; width: 300px; padding: 1.25rem; box-shadow: 0 10px 30px rgba(0,0,0,0.6); z-index: 9999; border-color: var(--secondary); text-align: left; cursor: default;">
                            <h5 style="margin-bottom: 0.75rem; border-bottom: 1px solid var(--card-border); padding-bottom: 0.5rem; display: flex; justify-content: space-between; align-items: center; font-size: 0.9rem;">
                                <span>Pesanan Masuk</span>
                                <span style="font-size: 0.75rem; color: var(--secondary); cursor: pointer;" id="notif-clear-btn">Bersihkan</span>
                            </h5>
                            <div id="notif-list" style="display: flex; flex-direction: column; gap: 0.5rem; max-height: 250px; overflow-y: auto;">
                                <p style="font-size: 0.8rem; color: var(--text-muted); text-align: center; margin: 1rem 0;" id="notif-empty-text">Tidak ada notifikasi baru</p>
                            </div>
                        </div>
                    </div>
                    <a href="<?= BASE_URL ?>admin/dashboard.php" class="btn btn-secondary">Dashboard Admin</a>
                <?php else: ?>
                    <a href="<?= BASE_URL ?>user/dashboard.php" class="btn btn-secondary">Dashboard User</a>
                <?php endif; ?>
                <a href="<?= BASE_URL ?>auth/logout.php" class="btn btn-outline">Logout</a>
            <?php else: ?>
                <a href="<?= BASE_URL ?>auth/login.php" class="nav-item">Login</a>
                <a href="<?= BASE_URL ?>auth/register.php" class="btn btn-primary">Daftar</a>
            <?php endif; ?>
        </div>
    </div>
</nav>
