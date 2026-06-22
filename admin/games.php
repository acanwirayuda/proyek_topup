<?php
// admin/games.php
require_once __DIR__ . '/../includes/auth_check.php';
require_admin();

$admin_mode = true;
$page_title = "Kelola Game";
$error = '';
$success = '';

// Handle actions
$action = $_GET['action'] ?? 'list';
$edit_id = intval($_GET['id'] ?? 0);
$edit_game = null;

try {
    // Fetch categories for form selects
    $categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();

    // If edit action, fetch specific game details
    if ($action === 'edit' && $edit_id > 0) {
        $stmt = $pdo->prepare("SELECT * FROM games WHERE id = ? LIMIT 1");
        $stmt->execute([$edit_id]);
        $edit_game = $stmt->fetch();
        if (!$edit_game) {
            redirect('admin/games.php');
        }
    }

    // Process Add Game or Edit Game Form
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $csrf_token = $_POST['csrf_token'] ?? '';
        if (!verify_csrf_token($csrf_token)) {
            $error = "Token keamanan kadaluarsa.";
        } else {
            if (isset($_POST['save_game'])) {
                $name = trim($_POST['name'] ?? '');
                $category_id = intval($_POST['category_id'] ?? 0);
                $description = trim($_POST['description'] ?? '');
                $status = $_POST['status'] ?? 'active';
                
                // Helper to create slug
                $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));

                if (empty($name) || $category_id <= 0) {
                    $error = "Nama Game dan Kategori wajib diisi/dipilih.";
                } else {
                    if ($action === 'edit' && $edit_id > 0) {
                        // Update
                        $stmt = $pdo->prepare("UPDATE games SET name = ?, slug = ?, category_id = ?, description = ?, status = ? WHERE id = ?");
                        $stmt->execute([$name, $slug, $category_id, $description, $status, $edit_id]);
                        $_SESSION['success'] = "Data game berhasil diperbarui.";
                        redirect('admin/games.php');
                    } else {
                        // Create
                        // Check unique slug
                        $stmt = $pdo->prepare("SELECT id FROM games WHERE slug = ?");
                        $stmt->execute([$slug]);
                        if ($stmt->fetch()) {
                            $error = "Game dengan nama serupa sudah ada.";
                        } else {
                            $stmt = $pdo->prepare("INSERT INTO games (name, slug, category_id, description, status) VALUES (?, ?, ?, ?, ?)");
                            $stmt->execute([$name, $slug, $category_id, $description, $status]);
                            $_SESSION['success'] = "Game baru berhasil ditambahkan.";
                            redirect('admin/games.php');
                        }
                    }
                }
            }
            
            // Delete action
            if (isset($_POST['delete_game'])) {
                $delete_id = intval($_POST['delete_id'] ?? 0);
                if ($delete_id > 0) {
                    $stmt = $pdo->prepare("DELETE FROM games WHERE id = ?");
                    $stmt->execute([$delete_id]);
                    $_SESSION['success'] = "Game berhasil dihapus.";
                    redirect('admin/games.php');
                }
            }
        }
    }

    // Fetch games for listing
    $games = $pdo->query("
        SELECT g.*, c.name as category_name 
        FROM games g 
        LEFT JOIN categories c ON g.category_id = c.id 
        ORDER BY g.id DESC
    ")->fetchAll();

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
                <h1 style="font-size: 2rem; font-weight: 800; margin-bottom: 0.25rem;">Manajemen Game</h1>
                <p style="color: var(--text-muted); font-size: 0.95rem;">Kelola daftar game yang didukung untuk top up.</p>
            </div>
            <?php if ($action !== 'add' && $action !== 'edit'): ?>
                <a href="?action=add" class="btn btn-primary">+ Tambah Game Baru</a>
            <?php else: ?>
                <a href="games.php" class="btn btn-outline">&larr; Kembali ke Daftar</a>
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
            <div class="glass" style="padding: 2.5rem; max-width: 700px; margin: 0 auto;">
                <h3 style="font-weight: 700; margin-bottom: 1.5rem; border-bottom: 1px solid var(--card-border); padding-bottom: 0.75rem; color: var(--secondary);">
                    <?= $action === 'edit' ? 'Edit Game: ' . e($edit_game['name']) : 'Tambah Game Baru' ?>
                </h3>
                
                <form action="" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                    
                    <div class="form-group">
                        <label for="name">Nama Game</label>
                        <input type="text" id="name" name="name" class="form-input" required placeholder="Contoh: Mobile Legends, Free Fire" value="<?= $action === 'edit' ? e($edit_game['name']) : '' ?>">
                    </div>

                    <div class="form-group">
                        <label for="category_id">Kategori</label>
                        <select id="category_id" name="category_id" class="form-input" required style="background-color: var(--bg);">
                            <option value="">-- Pilih Kategori --</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>" 
                                    <?= ($action === 'edit' && $edit_game['category_id'] == $cat['id']) ? 'selected' : '' ?>>
                                    <?= e($cat['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="description">Deskripsi Singkat</label>
                        <textarea id="description" name="description" class="form-input" rows="4" placeholder="Keterangan mengenai game, region, dll..."><?= $action === 'edit' ? e($edit_game['description']) : '' ?></textarea>
                    </div>

                    <div class="form-group" style="margin-bottom: 2rem;">
                        <label for="status">Status Game</label>
                        <select id="status" name="status" class="form-input" style="background-color: var(--bg);">
                            <option value="active" <?= ($action === 'edit' && $edit_game['status'] === 'active') ? 'selected' : '' ?>>Aktif (Tampil di Home)</option>
                            <option value="inactive" <?= ($action === 'edit' && $edit_game['status'] === 'inactive') ? 'selected' : '' ?>>Non-aktif (Disembunyikan)</option>
                        </select>
                    </div>

                    <button type="submit" name="save_game" class="btn btn-primary" style="width: 100%; padding: 0.8rem; font-size: 1rem;">Simpan Game</button>
                </form>
            </div>
        <?php else: ?>
            <!-- List Game View -->
            <div class="glass" style="padding: 1.5rem;">
                <?php if (empty($games)): ?>
                    <p style="text-align: center; color: var(--text-muted); padding: 2rem 0;">Belum ada data game. Silakan klik tombol "+ Tambah Game Baru" di atas.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="admin-table" style="margin-top: 0; background: transparent;">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nama Game</th>
                                    <th>Kategori</th>
                                    <th>Slug</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($games as $g): ?>
                                    <tr>
                                        <td><?= $g['id'] ?></td>
                                        <td style="font-weight: 600;"><?= e($g['name']) ?></td>
                                        <td><?= e($g['category_name']) ?></td>
                                        <td style="font-family: monospace; font-size: 0.85rem; color: var(--text-muted);"><?= e($g['slug']) ?></td>
                                        <td>
                                            <span class="badge <?= $g['status'] === 'active' ? 'badge-completed' : 'badge-expired' ?>">
                                                <?= $g['status'] === 'active' ? 'Aktif' : 'Non-aktif' ?>
                                            </span>
                                        </td>
                                        <td style="display: flex; gap: 0.5rem;">
                                            <a href="?action=edit&id=<?= $g['id'] ?>" class="action-btn btn-edit" title="Edit Game">📝</a>
                                            
                                            <form action="" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus game ini? Semua produk di dalamnya juga akan terhapus.');" style="display: inline;">
                                                <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                                                <input type="hidden" name="delete_id" value="<?= $g['id'] ?>">
                                                <button type="submit" name="delete_game" class="action-btn btn-delete" title="Hapus Game">🗑️</button>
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
