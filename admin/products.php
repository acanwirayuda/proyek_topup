<?php
// admin/products.php
require_once __DIR__ . '/../includes/auth_check.php';
require_admin();

$admin_mode = true;
$page_title = "Kelola Produk";
$error = '';
$success = '';

// Handle actions
$action = $_GET['action'] ?? 'list';
$edit_id = intval($_GET['id'] ?? 0);
$edit_product = null;

try {
    // Fetch active games list for form dropdowns
    $games = $pdo->query("SELECT * FROM games WHERE status = 'active' ORDER BY name ASC")->fetchAll();

    // If edit action, fetch specific product details
    if ($action === 'edit' && $edit_id > 0) {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? LIMIT 1");
        $stmt->execute([$edit_id]);
        $edit_product = $stmt->fetch();
        if (!$edit_product) {
            redirect('admin/products.php');
        }
    }

    // Process Form Add/Edit
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $csrf_token = $_POST['csrf_token'] ?? '';
        if (!verify_csrf_token($csrf_token)) {
            $error = "Token keamanan kadaluarsa.";
        } else {
            // Save Product
            if (isset($_POST['save_product'])) {
                $game_id = intval($_POST['game_id'] ?? 0);
                $name = trim($_POST['name'] ?? '');
                $diamond_amount = intval($_POST['diamond_amount'] ?? 0);
                $price = floatval($_POST['price'] ?? 0.00);
                $status = $_POST['status'] ?? 'active';

                if ($game_id <= 0 || empty($name) || $price <= 0) {
                    $error = "Game, Nama Produk, dan Harga wajib diisi.";
                } else {
                    if ($action === 'edit' && $edit_id > 0) {
                        // Update
                        $stmt = $pdo->prepare("UPDATE products SET game_id = ?, name = ?, diamond_amount = ?, price = ?, status = ? WHERE id = ?");
                        $stmt->execute([$game_id, $name, $diamond_amount, $price, $status, $edit_id]);
                        $_SESSION['success'] = "Data produk berhasil diperbarui.";
                        redirect('admin/products.php');
                    } else {
                        // Create
                        $stmt = $pdo->prepare("INSERT INTO products (game_id, name, diamond_amount, price, status) VALUES (?, ?, ?, ?, ?)");
                        $stmt->execute([$game_id, $name, $diamond_amount, $price, $status]);
                        $_SESSION['success'] = "Produk baru berhasil ditambahkan.";
                        redirect('admin/products.php');
                    }
                }
            }
            
            // Delete product
            if (isset($_POST['delete_product'])) {
                $delete_id = intval($_POST['delete_id'] ?? 0);
                if ($delete_id > 0) {
                    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
                    $stmt->execute([$delete_id]);
                    $_SESSION['success'] = "Produk berhasil dihapus.";
                    redirect('admin/products.php');
                }
            }
        }
    }

    // Fetch products
    $products = $pdo->query("
        SELECT p.*, g.name as game_name 
        FROM products p 
        JOIN games g ON p.game_id = g.id 
        ORDER BY g.name ASC, p.price ASC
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
                <h1 style="font-size: 2rem; font-weight: 800; margin-bottom: 0.25rem;">Manajemen Produk & Nominal</h1>
                <p style="color: var(--text-muted); font-size: 0.95rem;">Kelola nominal diamond/UC beserta harganya untuk tiap game.</p>
            </div>
            <?php if ($action !== 'add' && $action !== 'edit'): ?>
                <a href="?action=add" class="btn btn-primary">+ Tambah Produk Baru</a>
            <?php else: ?>
                <a href="products.php" class="btn btn-outline">&larr; Kembali ke Daftar</a>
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
                    <?= $action === 'edit' ? 'Edit Produk' : 'Tambah Produk Baru' ?>
                </h3>
                
                <form action="" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                    
                    <div class="form-group">
                        <label for="game_id">Pilih Game</label>
                        <select id="game_id" name="game_id" class="form-input" required style="background-color: var(--bg);">
                            <option value="">-- Pilih Game --</option>
                            <?php foreach ($games as $g): ?>
                                <option value="<?= $g['id'] ?>" 
                                    <?= ($action === 'edit' && $edit_product['game_id'] == $g['id']) ? 'selected' : '' ?>>
                                    <?= e($g['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="name">Nama Produk / Nominal</label>
                        <input type="text" id="name" name="name" class="form-input" required placeholder="Contoh: 86 Diamonds, 325 UC, 1000 Points" value="<?= $action === 'edit' ? e($edit_product['name']) : '' ?>">
                    </div>

                    <div class="form-group">
                        <label for="diamond_amount">Jumlah Nominal Angka (Untuk API otomasi di masa depan)</label>
                        <input type="number" id="diamond_amount" name="diamond_amount" class="form-input" placeholder="Contoh: 86" value="<?= $action === 'edit' ? e($edit_product['diamond_amount']) : '0' ?>">
                    </div>

                    <div class="form-group">
                        <label for="price">Harga Jual (IDR Rupiah)</label>
                        <input type="number" step="0.01" id="price" name="price" class="form-input" required placeholder="Contoh: 22000" value="<?= $action === 'edit' ? e($edit_product['price']) : '' ?>">
                    </div>

                    <div class="form-group" style="margin-bottom: 2rem;">
                        <label for="status">Status Produk</label>
                        <select id="status" name="status" class="form-input" style="background-color: var(--bg);">
                            <option value="active" <?= ($action === 'edit' && $edit_product['status'] === 'active') ? 'selected' : '' ?>>Aktif (Dapat dibeli)</option>
                            <option value="inactive" <?= ($action === 'edit' && $edit_product['status'] === 'inactive') ? 'selected' : '' ?>>Non-aktif (Disembunyikan)</option>
                        </select>
                    </div>

                    <button type="submit" name="save_product" class="btn btn-primary" style="width: 100%; padding: 0.8rem; font-size: 1rem;">Simpan Produk</button>
                </form>
            </div>
        <?php else: ?>
            <!-- List View -->
            <div class="glass" style="padding: 1.5rem;">
                <?php if (empty($products)): ?>
                    <p style="text-align: center; color: var(--text-muted); padding: 2rem 0;">Belum ada data produk nominal. Silakan klik tombol "+ Tambah Produk Baru" di atas.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="admin-table" style="margin-top: 0; background: transparent;">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Game</th>
                                    <th>Nama Produk (Nominal)</th>
                                    <th>Nilai Angka</th>
                                    <th>Harga Jual</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($products as $p): ?>
                                    <tr>
                                        <td><?= $p['id'] ?></td>
                                        <td style="font-weight: 500;"><?= e($p['game_name']) ?></td>
                                        <td style="color: var(--secondary); font-weight: 600;"><?= e($p['name']) ?></td>
                                        <td><?= $p['diamond_amount'] ?></td>
                                        <td style="font-weight: 600; color: var(--accent);"><?= format_rupiah($p['price']) ?></td>
                                        <td>
                                            <span class="badge <?= $p['status'] === 'active' ? 'badge-completed' : 'badge-expired' ?>">
                                                <?= $p['status'] === 'active' ? 'Aktif' : 'Non-aktif' ?>
                                            </span>
                                        </td>
                                        <td style="display: flex; gap: 0.5rem;">
                                            <a href="?action=edit&id=<?= $p['id'] ?>" class="action-btn btn-edit" title="Edit Produk">📝</a>
                                            
                                            <form action="" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus produk ini?');" style="display: inline;">
                                                <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                                                <input type="hidden" name="delete_id" value="<?= $p['id'] ?>">
                                                <button type="submit" name="delete_product" class="action-btn btn-delete" title="Hapus Produk">🗑️</button>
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
