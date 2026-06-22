<?php
// auth/register.php
require_once __DIR__ . '/../includes/auth_check.php';
redirect_if_logged_in();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = trim($_POST['fullname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $csrf_token = $_POST['csrf_token'] ?? '';

    // Verify CSRF
    if (!verify_csrf_token($csrf_token)) {
        $error = "Token CSRF tidak valid. Silakan coba lagi.";
    } elseif (empty($fullname) || empty($email) || empty($phone) || empty($password)) {
        $error = "Semua kolom form pendaftaran wajib diisi.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format alamat email tidak valid.";
    } elseif (strlen($password) < 6) {
        $error = "Password harus minimal 6 karakter.";
    } else {
        try {
            // Check if email already exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = "Alamat email ini sudah terdaftar. Gunakan email lain.";
            } else {
                // Insert User
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (fullname, email, phone, password, role, status) VALUES (?, ?, ?, ?, 'user', 'active')");
                $stmt->execute([$fullname, $email, $phone, $hashed_password]);

                $user_id = $pdo->lastInsertId();

                // Auto login
                $_SESSION['user_id'] = $user_id;
                $_SESSION['user_email'] = $email;
                $_SESSION['user_name'] = $fullname;
                $_SESSION['user_role'] = 'user';

                $_SESSION['success'] = "Pendaftaran berhasil! Selamat datang di GamingHouse.";
                redirect('user/dashboard.php');
            }
        } catch (PDOException $e) {
            $error = "Terjadi kesalahan sistem: " . $e->getMessage();
        }
    }
}

$page_title = "Pendaftaran Akun";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container" style="min-height: 80vh; display: flex; align-items: center; justify-content: center; padding: 2rem 0;">
    <div class="glass" style="width: 100%; max-width: 500px; padding: 2.5rem; box-shadow: 0 10px 30px rgba(0,0,0,0.5);">
        <div style="text-align: center; margin-bottom: 2rem;">
            <h2 style="font-size: 2rem; font-weight: 800; margin-bottom: 0.5rem; background: linear-gradient(135deg, var(--secondary), var(--primary)); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">Gabung GamingHouse</h2>
            <p style="color: var(--text-muted); font-size: 0.9rem;">Daftar untuk menikmati histori topup dan penawaran spesial.</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>

        <form action="" method="POST">
            <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
            
            <div class="form-group">
                <label for="fullname">Nama Lengkap</label>
                <input type="text" id="fullname" name="fullname" class="form-input" placeholder="Masukkan nama lengkap Anda" required value="<?= isset($_POST['fullname']) ? e($_POST['fullname']) : '' ?>">
            </div>

            <div class="form-group">
                <label for="email">Alamat Email</label>
                <input type="email" id="email" name="email" class="form-input" placeholder="contoh@email.com" required value="<?= isset($_POST['email']) ? e($_POST['email']) : '' ?>">
            </div>

            <div class="form-group">
                <label for="phone">No. Handphone (WhatsApp)</label>
                <input type="tel" id="phone" name="phone" class="form-input" placeholder="08xxxxxxxxxx" required value="<?= isset($_POST['phone']) ? e($_POST['phone']) : '' ?>">
            </div>

            <div class="form-group" style="margin-bottom: 2rem;">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" class="form-input" placeholder="Minimal 6 karakter" required>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 0.8rem; font-size: 1rem;">Daftar Akun</button>
        </form>

        <div style="text-align: center; margin-top: 1.5rem; font-size: 0.9rem; color: var(--text-muted);">
            Sudah punya akun? <a href="<?= BASE_URL ?>auth/login.php" style="color: var(--secondary); font-weight: 600;">Login di sini</a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
