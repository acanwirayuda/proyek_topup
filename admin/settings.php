<?php
// admin/settings.php
require_once __DIR__ . '/../includes/auth_check.php';
require_admin();

$admin_mode = true;
$page_title = "Pengaturan Website";
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf_token)) {
        $error = "Token keamanan kadaluarsa.";
    } else {
        $site_name = trim($_POST['site_name'] ?? 'GamingHouse');
        $midtrans_client_key = trim($_POST['midtrans_client_key'] ?? '');
        $midtrans_server_key = trim($_POST['midtrans_server_key'] ?? '');
        $midtrans_is_production = intval($_POST['midtrans_is_production'] ?? 0);

        if (empty($site_name)) {
            $error = "Nama website wajib diisi.";
        } else {
            try {
                // Update settings in database (assuming ID=1 since we seeded it)
                $stmt = $pdo->prepare("
                    UPDATE settings 
                    SET site_name = ?, logo = ?, favicon = ?, midtrans_client_key = ?, midtrans_server_key = ?, midtrans_is_production = ? 
                    WHERE id = 1
                ");
                $stmt->execute([$site_name, null, null, $midtrans_client_key, $midtrans_server_key, $midtrans_is_production]);
                $success = "Pengaturan website berhasil disimpan. Silakan segarkan halaman untuk melihat efek perubahan.";
            } catch (PDOException $e) {
                $error = "Gagal menyimpan pengaturan: " . $e->getMessage();
            }
        }
    }
}

// Fetch current settings
try {
    $stmt = $pdo->query("SELECT * FROM settings WHERE id = 1 LIMIT 1");
    $settings = $stmt->fetch();
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="admin-layout">
    <!-- Sidebar -->
    <?php require_once __DIR__ . '/../includes/admin_sidebar.php'; ?>

    <!-- Main Content -->
    <main class="admin-content">
        <div style="margin-bottom: 2rem;">
            <h1 style="font-size: 2rem; font-weight: 800; margin-bottom: 0.25rem;">Pengaturan Website</h1>
            <p style="color: var(--text-muted); font-size: 0.95rem;">Kelola konfigurasi nama aplikasi serta API Key Midtrans Payment Gateway Anda.</p>
        </div>

        <?php if (!empty($success)): ?>
            <div class="alert alert-success"><?= e($success) ?></div>
        <?php endif; ?>
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>

        <div class="glass" style="padding: 2.5rem; max-width: 800px; margin: 0 auto; box-shadow: 0 10px 30px rgba(0,0,0,0.3);">
            <form action="" method="POST">
                <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                
                <!-- General Section -->
                <h3 style="font-weight: 700; margin-bottom: 1.5rem; border-bottom: 1px solid var(--card-border); padding-bottom: 0.5rem; color: var(--secondary);">Konfigurasi Umum</h3>
                
                <div class="form-group" style="margin-bottom: 2.5rem;">
                    <label for="site_name">Nama Website / Toko</label>
                    <input type="text" id="site_name" name="site_name" class="form-input" required value="<?= e($settings['site_name'] ?? 'GamingHouse') ?>">
                </div>

                <!-- Midtrans Payment Section -->
                <h3 style="font-weight: 700; margin-bottom: 1.5rem; border-bottom: 1px solid var(--card-border); padding-bottom: 0.5rem; color: var(--primary);">Integrasi Midtrans Gateway</h3>

                <div class="form-group">
                    <label for="midtrans_is_production">Mode Transaksi Midtrans</label>
                    <select id="midtrans_is_production" name="midtrans_is_production" class="form-input" style="background-color: var(--bg);">
                        <option value="0" <?= (isset($settings['midtrans_is_production']) && $settings['midtrans_is_production'] == 0) ? 'selected' : '' ?>>Sandbox (Mode Pengujian / Simulasi)</option>
                        <option value="1" <?= (isset($settings['midtrans_is_production']) && $settings['midtrans_is_production'] == 1) ? 'selected' : '' ?>>Production (Mode Asli / Pembayaran Nyata)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="midtrans_client_key">Midtrans Client Key</label>
                    <input type="text" id="midtrans_client_key" name="midtrans_client_key" class="form-input" placeholder="Masukkan Client Key dari dashboard Midtrans" value="<?= e($settings['midtrans_client_key'] ?? '') ?>">
                </div>

                <div class="form-group" style="margin-bottom: 2.5rem;">
                    <label for="midtrans_server_key">Midtrans Server Key</label>
                    <input type="text" id="midtrans_server_key" name="midtrans_server_key" class="form-input" placeholder="Masukkan Server Key dari dashboard Midtrans" value="<?= e($settings['midtrans_server_key'] ?? '') ?>">
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 0.8rem; font-size: 1rem;">Simpan Semua Konfigurasi</button>
            </form>
        </div>
    </main>
</div>

<script src="<?= BASE_URL ?>assets/js/admin.js"></script>
</body>
</html>
