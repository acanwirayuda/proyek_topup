<?php
// admin/users.php
require_once __DIR__ . '/../includes/auth_check.php';
require_admin();

$admin_mode = true;
$page_title = "Kelola User";
$error = '';
$success = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf_token)) {
        $error = "Token keamanan kadaluarsa.";
    } else {
        // Toggle Block Status
        if (isset($_POST['toggle_block'])) {
            $user_id = intval($_POST['user_id'] ?? 0);
            $current_status = $_POST['current_status'] ?? '';
            
            if ($user_id > 0) {
                // Cannot block themselves
                if ($user_id === $_SESSION['user_id']) {
                    $error = "Anda tidak dapat memblokir akun Anda sendiri.";
                } else {
                    $new_status = ($current_status === 'blocked') ? 'active' : 'blocked';
                    try {
                        $stmt = $pdo->prepare("UPDATE users SET status = ? WHERE id = ?");
                        $stmt->execute([$new_status, $user_id]);
                        $success = "Status pengguna berhasil diperbarui menjadi " . strtoupper($new_status) . ".";
                    } catch (PDOException $e) {
                        $error = "Gagal memperbarui status: " . $e->getMessage();
                    }
                }
            }
        }

        // Delete User
        if (isset($_POST['delete_user'])) {
            $user_id = intval($_POST['user_id'] ?? 0);
            if ($user_id > 0) {
                if ($user_id === $_SESSION['user_id']) {
                    $error = "Anda tidak dapat menghapus akun Anda sendiri.";
                } else {
                    try {
                        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                        $stmt->execute([$user_id]);
                        $success = "Pengguna berhasil dihapus.";
                    } catch (PDOException $e) {
                        $error = "Gagal menghapus pengguna: " . $e->getMessage();
                    }
                }
            }
        }
    }
}

// Fetch users
try {
    $users = $pdo->query("SELECT * FROM users ORDER BY role ASC, id DESC")->fetchAll();
} catch (PDOException $e) {
    $error = "Database error: " . $e->getMessage();
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="admin-layout">
    <!-- Sidebar -->
    <?php require_once __DIR__ . '/../includes/admin_sidebar.php'; ?>

    <!-- Main Content -->
    <main class="admin-content">
        <div style="margin-bottom: 2rem;">
            <h1 style="font-size: 2rem; font-weight: 800; margin-bottom: 0.25rem;">Manajemen Pengguna</h1>
            <p style="color: var(--text-muted); font-size: 0.95rem;">Kelola daftar pengguna terdaftar beserta hak akses mereka.</p>
        </div>

        <?php if (!empty($success)): ?>
            <div class="alert alert-success"><?= e($success) ?></div>
        <?php endif; ?>
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>

        <!-- Users List -->
        <div class="glass" style="padding: 1.5rem;">
            <?php if (empty($users)): ?>
                <p style="text-align: center; color: var(--text-muted); padding: 2rem 0;">Belum ada pengguna terdaftar.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="admin-table" style="margin-top: 0; background: transparent;">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nama Lengkap</th>
                                <th>Email</th>
                                <th>No. Handphone</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Terdaftar Pada</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $u): ?>
                                <tr>
                                    <td><?= $u['id'] ?></td>
                                    <td style="font-weight: 600;"><?= e($u['fullname']) ?></td>
                                    <td style="font-family: monospace;"><?= e($u['email']) ?></td>
                                    <td><?= e($u['phone']) ?: '-' ?></td>
                                    <td>
                                        <span class="badge" style="background: <?= $u['role'] === 'admin' ? 'var(--primary)' : 'rgba(255,255,255,0.05)' ?>; color: var(--text-main); border: 1px solid var(--card-border);">
                                            <?= strtoupper($u['role']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge <?= $u['status'] === 'active' ? 'badge-completed' : ($u['status'] === 'blocked' ? 'badge-failed' : 'badge-expired') ?>">
                                            <?= strtoupper($u['status']) ?>
                                        </span>
                                    </td>
                                    <td style="font-size: 0.85rem;"><?= date('d/m/Y H:i', strtotime($u['created_at'])) ?></td>
                                    <td>
                                        <?php if ($u['id'] !== $_SESSION['user_id']): ?>
                                            <div style="display: flex; gap: 0.25rem;">
                                                <!-- Toggle Block -->
                                                <form action="" method="POST" style="display: inline;">
                                                    <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                                                    <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                                    <input type="hidden" name="current_status" value="<?= $u['status'] ?>">
                                                    <button type="submit" name="toggle_block" class="btn <?= $u['status'] === 'blocked' ? 'btn-outline' : 'btn-secondary' ?>" style="font-size: 0.75rem; padding: 0.3rem 0.6rem; box-shadow: none;">
                                                        <?= $u['status'] === 'blocked' ? 'Unblock' : 'Block' ?>
                                                    </button>
                                                </form>

                                                <!-- Delete User -->
                                                <form action="" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus akun user ini?');" style="display: inline;">
                                                    <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                                                    <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                                    <button type="submit" name="delete_user" class="action-btn btn-delete" title="Hapus User">🗑️</button>
                                                </form>
                                            </div>
                                        <?php else: ?>
                                            <span style="font-size: 0.8rem; color: var(--text-muted); font-style: italic;">Akun Anda</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<script src="<?= BASE_URL ?>assets/js/admin.js"></script>
</body>
</html>
