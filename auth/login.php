<?php
// auth/login.php
require_once __DIR__ . '/../includes/auth_check.php';
redirect_if_logged_in();

$error = '';
$success = '';

// Check session success messages
if (isset($_SESSION['success'])) {
    $success = $_SESSION['success'];
    unset($_SESSION['success']);
}
if (isset($_SESSION['error'])) {
    $error = $_SESSION['error'];
    unset($_SESSION['error']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $csrf_token = $_POST['csrf_token'] ?? '';

    // Verify CSRF
    if (!verify_csrf_token($csrf_token)) {
        $error = "Token CSRF tidak valid. Silakan coba lagi.";
    } elseif (empty($email) || empty($password)) {
        $error = "Email dan password wajib diisi.";
    } else {
        try {
            // Find user
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                if ($user['status'] === 'blocked') {
                    $error = "Akun Anda telah dinonaktifkan/diblokir oleh administrator.";
                } else {
                    // Set Session
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['user_name'] = $user['fullname'];
                    $_SESSION['user_role'] = $user['role'];

                    if ($user['role'] === 'admin') {
                        redirect('admin/dashboard.php');
                    } else {
                        redirect('user/dashboard.php');
                    }
                }
            } else {
                $error = "Email atau password yang Anda masukkan salah.";
            }
        } catch (PDOException $e) {
            $error = "Terjadi kesalahan sistem: " . $e->getMessage();
        }
    }
}

$page_title = "Login Pengguna";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container" style="min-height: 80vh; display: flex; align-items: center; justify-content: center; padding: 2rem 0;">
    <div class="glass" style="width: 100%; max-width: 450px; padding: 2.5rem; box-shadow: 0 10px 30px rgba(0,0,0,0.5);">
        <div style="text-align: center; margin-bottom: 2rem;">
            <h2 style="font-size: 2rem; font-weight: 800; margin-bottom: 0.5rem; background: linear-gradient(135deg, var(--secondary), var(--primary)); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">Masuk GamingHouse</h2>
            <p style="color: var(--text-muted); font-size: 0.9rem;">Masuk ke akun Anda untuk bertransaksi lebih cepat.</p>
        </div>

        <?php if (!empty($success)): ?>
            <div class="alert alert-success"><?= e($success) ?></div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>

        <form action="" method="POST">
            <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
            
            <div class="form-group">
                <label for="email">Alamat Email</label>
                <input type="email" id="email" name="email" class="form-input" placeholder="contoh@email.com" required value="<?= isset($_POST['email']) ? e($_POST['email']) : '' ?>">
            </div>

            <div class="form-group" style="margin-bottom: 2rem;">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" class="form-input" placeholder="Masukkan password Anda" required>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 0.8rem; font-size: 1rem;">Masuk</button>
        </form>

        <div style="text-align: center; margin-top: 1.5rem; font-size: 0.9rem; color: var(--text-muted);">
            Belum punya akun? <a href="<?= BASE_URL ?>auth/register.php" style="color: var(--secondary); font-weight: 600;">Daftar di sini</a>
        </div>

        <!-- Demo Accounts Info Box -->
        <div style="margin-top: 2rem; padding: 1rem; border-radius: 8px; background: rgba(255, 255, 255, 0.02); border: 1px solid var(--card-border); font-size: 0.8rem;">
            <strong style="color: var(--accent); display: block; margin-bottom: 0.5rem; text-align: center;">🔑 Akun Demo (Klik untuk Isi Otomatis)</strong>
            <div style="display: flex; flex-direction: column; gap: 0.5rem;">
                <div style="cursor: pointer; padding: 0.4rem; border-radius: 4px; background: rgba(108, 59, 255, 0.05); border: 1px dashed var(--primary);" 
                     onclick="document.getElementById('email').value='admin@gaminghouse.com'; document.getElementById('password').value='admin123';">
                     <strong>Admin:</strong> admin@gaminghouse.com (Sandi: admin123)
                </div>
                <div style="cursor: pointer; padding: 0.4rem; border-radius: 4px; background: rgba(0, 212, 255, 0.05); border: 1px dashed var(--secondary);" 
                     onclick="document.getElementById('email').value='user@gaminghouse.com'; document.getElementById('password').value='user123';">
                     <strong>Gamer:</strong> user@gaminghouse.com (Sandi: user123)
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
