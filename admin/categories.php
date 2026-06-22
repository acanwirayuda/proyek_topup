<?php
// admin/categories.php
require_once __DIR__ . '/../includes/auth_check.php';
require_admin();

$admin_mode = true;
$page_title = "Kelola Kategori";
$error = '';
$success = '';

// Handle actions
$action = $_GET['action'] ?? 'list';
$edit_id = intval($_GET['id'] ?? 0);
$edit_cat = null;

try {
    // If edit action, fetch specific category details
    if ($action === 'edit' && $edit_id > 0) {
        $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ? LIMIT 1");
        $stmt->execute([$edit_id]);
        $edit_cat = $stmt->fetch();
        if (!$edit_cat) {
            redirect('admin/categories.php');
        }
    }

    // Process Form
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $csrf_token = $_POST['csrf_token'] ?? '';
        if (!verify_csrf_token($csrf_token)) {
            $error = "Token keamanan kadaluarsa.";
        } else {
            // Save category (Add/Edit)
            if (isset($_POST['save_category'])) {
                $name = trim($_POST['name'] ?? '');

                if (empty($name)) {
                    $error = "Nama kategori wajib diisi.";
                } else {
                    if ($action === 'edit' && $edit_id > 0) {
                        // Update
                        $stmt = $pdo->prepare("UPDATE categories SET name = ? WHERE id = ?");
                        $stmt->execute([$name, $edit_id]);
                        $_SESSION['success'] = "Kategori berhasil diperbarui.";
                        redirect('admin/categories.php');
                    } else {
                        // Create
                        $stmt = $pdo->prepare("SELECT id FROM categories WHERE name = ?");
                        $stmt->execute([$name]);
                        if ($stmt->fetch()) {
                            $error = "Nama kategori ini sudah terdaftar.";
                        } else {
                            $stmt = $pdo->prepare("INSERT INTO categories (name) VALUES (?)");
                            $stmt->execute([$name]);
                            $_SESSION['success'] = "Kategori baru berhasil ditambahkan.";
                            redirect('admin/categories.php');
                        }
                    }
                }
            }
            
            // Delete category
            if (isset($_POST['delete_category'])) {
                $delete_id = intval($_POST['delete_id'] ?? 0);
                if ($delete_id > 0) {
                    $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
                    $stmt->execute([$delete_id]);
                    $_SESSION['success'] = "Kategori berhasil dihapus.";
                    redirect('admin/categories.php');
                }
            }
        }
    }

    // Fetch categories
    $categories = $pdo->query("SELECT * FROM categories ORDER BY id DESC")->fetchAll();

} catch (PDOException $e) {
    $error = "Database error: " . $e->getMessage();
}

// Session flash
if (isset($_SESSION['success'])) {
    $success = $_SESSION['success'];
    unset($_SESSION['success']);
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="admin-layout">
    <!-- Sidebar -->
    <?php require_once __DIR__ . '/../includes/admin_sidebar.php'; ?>

    <!-- Main Content -->
    <main class="admin-content">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h1 style="font-size: 2rem; font-weight: 800; margin-bottom: 0.25rem;">Manajemen Kategori</h1>
                <p style="color: var(--text-muted); font-size: 0.95rem;">Kelola kategori pengelompokkan game.</p>
            </div>
            <?php if ($action !== 'add' && $action !== 'edit'): ?>
                <a href="?action=add" class="btn btn-primary">+ Tambah Kategori Baru</a>
            <?php else: ?>
                <a href="categories.php" class="btn btn-outline">&larr; Kembali ke Daftar</a>
            <?php endif; ?>
        </div>

        <?php if (!empty($success)): ?>
            <div class="alert alert-success"><?= e($success) ?></div>
        <?php endif; ?>
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>

        <!-- Form Add/Edit View -->
        <?php if ($action === 'add' || $action === 'edit'): ?>
            <div class="glass" style="padding: 2.5rem; max-width: 600px; margin: 0 auto;">
                <h3 style="font-weight: 700; margin-bottom: 1.5rem; border-bottom: 1px solid var(--card-border); padding-bottom: 0.75rem; color: var(--secondary);">
                    <?= $action === 'edit' ? 'Edit Kategori: ' . e($edit_cat['name']) : 'Tambah Kategori Baru' ?>
                </h3>
                
                <form action="" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                    
                    <div class="form-group" style="margin-bottom: 2rem;">
                        <label for="name">Nama Kategori</label>
                        <input type="text" id="name" name="name" class="form-input" required placeholder="Contoh: Mobile Games, PC Games, Vouchers" value="<?= $action === 'edit' ? e($edit_cat['name']) : '' ?>">
                    </div>

                    <button type="submit" name="save_category" class="btn btn-primary" style="width: 100%; padding: 0.8rem; font-size: 1rem;">Simpan Kategori</button>
                </form>
            </div>
        <?php else: ?>
            <!-- List View -->
            <div class="glass" style="padding: 1.5rem;">
                <?php if (empty($categories)): ?>
                    <p style="text-align: center; color: var(--text-muted); padding: 2rem 0;">Belum ada data kategori. Silakan klik tombol "+ Tambah Kategori Baru" di atas.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="admin-table" style="margin-top: 0; background: transparent;">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nama Kategori</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($categories as $cat): ?>
                                    <tr>
                                        <td><?= $cat['id'] ?></td>
                                        <td style="font-weight: 600;"><?= e($cat['name']) ?></td>
                                        <td style="display: flex; gap: 0.5rem;">
                                            <a href="?action=edit&id=<?= $cat['id'] ?>" class="action-btn btn-edit" title="Edit Kategori">📝</a>
                                            
                                            <form action="" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus kategori ini? Game di bawah kategori ini akan di-set menjadi tidak berkategori.');" style="display: inline;">
                                                <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                                                <input type="hidden" name="delete_id" value="<?= $cat['id'] ?>">
                                                <button type="submit" name="delete_category" class="action-btn btn-delete" title="Hapus Kategori">🗑️</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </main>
</div>

<script src="<?= BASE_URL ?>assets/js/admin.js"></script>
</body>
</html>
