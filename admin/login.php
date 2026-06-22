<?php
// admin/login.php
require_once __DIR__ . '/../includes/auth_check.php';

// Redirect if already logged in as admin
if (isset($_SESSION['user_id']) && $_SESSION['user_role'] === 'admin') {
    redirect('admin/dashboard.php');
}

$error = '';
$success = '';

if (isset($_SESSION['error'])) {
    $error = $_SESSION['error'];
    unset($_SESSION['error']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $csrf_token = $_POST['csrf_token'] ?? '';

    if (!verify_csrf_token($csrf_token)) {
        $error = "Token CSRF tidak valid.";
    } elseif (empty($email) || empty($password)) {
        $error = "Email dan password wajib diisi.";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND role = 'admin' LIMIT 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                if ($user['status'] === 'blocked') {
                    $error = "Akun administrator ini dinonaktifkan.";
                } else {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['user_name'] = $user['fullname'];
                    $_SESSION['user_role'] = $user['role'];
                    
                    redirect('admin/dashboard.php');
                }
            } else {
                $error = "Kredensial login administrator salah atau peran Anda bukan Admin.";
            }
        } catch (PDOException $e) {
            $error = "Terjadi kesalahan sistem: " . $e->getMessage();
        }
    }
}

$page_title = "Admin Login - GamingHouse Control Panel";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container" style="min-height: 85vh; display: flex; align-items: center; justify-content: center; padding: 2rem 0;">
    <div class="glass" style="width: 100%; max-width: 450px; padding: 2.5rem; border-color: var(--primary); box-shadow: 0 0 25px var(--primary-glow);">
        <div style="text-align: center; margin-bottom: 2rem;">
            <span style="font-size: 3rem;">⚡</span>
            <h2 style="font-size: 1.8rem; font-weight: 800; margin-top: 0.5rem; background: linear-gradient(135deg, var(--primary), var(--secondary)); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">GamingHouse Admin</h2>
            <p style="color: var(--text-muted); font-size: 0.85rem;">Portal khusus masuk staf dan administrator website.</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>

        <form action="" method="POST">
            <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
            
            <div class="form-group">
                <label for="email">Email Administrator</label>
                <input type="email" id="email" name="email" class="form-input" placeholder="admin@gaminghouse.com" required value="<?= isset($_POST['email']) ? e($_POST['email']) : '' ?>">
            </div>

            <div class="form-group" style="margin-bottom: 2rem;">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" class="form-input" placeholder="Masukkan password" required>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 0.8rem; font-size: 1rem; background: var(--primary);">Masuk Panel Kontrol</button>
        </form>

        <div style="margin-top: 2rem; padding: 1.0rem; border-radius: 8px; background: rgba(108, 59, 255, 0.05); border: 1px dashed var(--primary); font-size: 0.8rem; text-align: center; cursor: pointer;"
             onclick="document.getElementById('email').value='admin@gaminghouse.com'; document.getElementById('password').value='admin123';">
            <span style="color: var(--accent); font-weight: 600;">🔑 Masuk Cepat Administrator Demo</span><br>
            admin@gaminghouse.com (Sandi: admin123)
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
