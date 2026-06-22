<?php
// user/profile.php
require_once __DIR__ . '/../includes/auth_check.php';
require_login();

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Fetch current user details
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (!verify_csrf_token($csrf_token)) {
        $error = "Token keamanan tidak valid. Silakan coba lagi.";
    } else {
        // Update general profile info
        if (isset($_POST['update_profile'])) {
            $fullname = trim($_POST['fullname'] ?? '');
            $phone = trim($_POST['phone'] ?? '');

            if (empty($fullname) || empty($phone)) {
                $error = "Nama Lengkap dan Nomor Handphone wajib diisi.";
            } else {
                try {
                    $stmt = $pdo->prepare("UPDATE users SET fullname = ?, phone = ? WHERE id = ?");
                    $stmt->execute([$fullname, $phone, $user_id]);
                    $_SESSION['user_name'] = $fullname; // Update session value
                    $success = "Profil Anda berhasil diperbarui.";
                    
                    // Refetch
                    $user['fullname'] = $fullname;
                    $user['phone'] = $phone;
                } catch (PDOException $e) {
                    $error = "Terjadi kesalahan database: " . $e->getMessage();
                }
            }
        }
        
        // Update password
        if (isset($_POST['update_password'])) {
            $current_pass = $_POST['current_pass'] ?? '';
            $new_pass = $_POST['new_pass'] ?? '';
            $confirm_pass = $_POST['confirm_pass'] ?? '';

            if (empty($current_pass) || empty($new_pass) || empty($confirm_pass)) {
                $error = "Semua kolom password harus diisi.";
            } elseif ($new_pass !== $confirm_pass) {
                $error = "Password baru dan konfirmasi password tidak cocok.";
            } elseif (strlen($new_pass) < 6) {
                $error = "Password baru minimal harus 6 karakter.";
            } else {
                // Verify current password
                if (password_verify($current_pass, $user['password'])) {
                    try {
                        $new_hashed = password_hash($new_pass, PASSWORD_DEFAULT);
                        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                        $stmt->execute([$new_hashed, $user_id]);
                        
                        // Refetch password hash
                        $user['password'] = $new_hashed;
                        $success = "Password Anda berhasil diganti.";
                    } catch (PDOException $e) {
                        $error = "Terjadi kesalahan: " . $e->getMessage();
                    }
                } else {
                    $error = "Password saat ini salah.";
                }
            }
        }
    }
}

$page_title = "Pengaturan Profil";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container" style="margin-top: 3rem; min-height: 75vh; margin-bottom: 4rem;">
    <!-- Dashboard Tabs -->
    <div style="display: flex; gap: 0.75rem; overflow-x: auto; padding-bottom: 1.5rem; margin-bottom: 2.5rem; border-bottom: 1px solid var(--card-border);">
        <a href="<?= BASE_URL ?>user/dashboard.php" class="btn btn-outline" style="font-size: 0.9rem; white-space: nowrap;">Ringkasan</a>
        <a href="<?= BASE_URL ?>user/history.php" class="btn btn-outline" style="font-size: 0.9rem; white-space: nowrap;">Riwayat Transaksi</a>
        <a href="<?= BASE_URL ?>user/profile.php" class="btn btn-primary" style="font-size: 0.9rem; white-space: nowrap;">Pengaturan Profil</a>
    </div>

    <?php if (!empty($success)): ?>
        <div class="alert alert-success"><?= e($success) ?></div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>

    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; align-items: start;">
        <!-- Edit Profile Form -->
        <div class="glass" style="padding: 2rem;">
            <h3 style="font-weight: 700; margin-bottom: 1.5rem; border-bottom: 1px solid var(--card-border); padding-bottom: 0.75rem; color: var(--secondary);">Informasi Profil</h3>
            
            <form action="" method="POST">
                <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                
                <div class="form-group">
                    <label for="email">Alamat Email (Tidak dapat diganti)</label>
                    <input type="email" id="email" class="form-input" value="<?= e($user['email']) ?>" readonly style="background: rgba(0,0,0,0.3); color: var(--text-muted); cursor: not-allowed;">
                </div>

                <div class="form-group">
                    <label for="fullname">Nama Lengkap</label>
                    <input type="text" id="fullname" name="fullname" class="form-input" required value="<?= e($user['fullname']) ?>">
                </div>

                <div class="form-group" style="margin-bottom: 2rem;">
                    <label for="phone">No. Handphone (WhatsApp)</label>
                    <input type="tel" id="phone" name="phone" class="form-input" required value="<?= e($user['phone']) ?>">
                </div>

                <button type="submit" name="update_profile" class="btn btn-primary" style="width: 100%;">Simpan Perubahan</button>
            </form>
        </div>

        <!-- Change Password Form -->
        <div class="glass" style="padding: 2rem;">
            <h3 style="font-weight: 700; margin-bottom: 1.5rem; border-bottom: 1px solid var(--card-border); padding-bottom: 0.75rem; color: var(--primary);">Ganti Password</h3>
            
            <form action="" method="POST">
                <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                
                <div class="form-group">
                    <label for="current_pass">Password Saat Ini</label>
                    <input type="password" id="current_pass" name="current_pass" class="form-input" placeholder="Masukkan password sekarang" required>
                </div>

                <div class="form-group">
                    <label for="new_pass">Password Baru</label>
                    <input type="password" id="new_pass" name="new_pass" class="form-input" placeholder="Minimal 6 karakter" required>
                </div>

                <div class="form-group" style="margin-bottom: 2rem;">
                    <label for="confirm_pass">Konfirmasi Password Baru</label>
                    <input type="password" id="confirm_pass" name="confirm_pass" class="form-input" placeholder="Ketik ulang password baru" required>
                </div>

                <button type="submit" name="update_password" class="btn btn-secondary" style="width: 100%;">Ganti Password</button>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
