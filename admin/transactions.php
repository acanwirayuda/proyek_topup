<?php
// admin/transactions.php
require_once __DIR__ . '/../includes/auth_check.php';
require_admin();

$admin_mode = true;
$page_title = "Kelola Transaksi";
$error = '';
$success = '';

// Handle status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $csrf_token = $_POST['csrf_token'] ?? '';
    $tx_id = intval($_POST['tx_id'] ?? 0);
    $new_status = $_POST['status'] ?? '';

    if (!verify_csrf_token($csrf_token)) {
        $error = "Token keamanan kadaluarsa.";
    } elseif ($tx_id <= 0 || !in_array($new_status, ['pending', 'paid', 'completed', 'failed', 'expired'])) {
        $error = "Data status atau ID transaksi tidak valid.";
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE transactions SET status = ? WHERE id = ?");
            $stmt->execute([$new_status, $tx_id]);
            $success = "Status transaksi berhasil diperbarui menjadi " . strtoupper($new_status) . ".";
        } catch (PDOException $e) {
            $error = "Gagal memperbarui status: " . $e->getMessage();
        }
    }
}

// Fetch orders
$status_filter = trim($_GET['status'] ?? 'all');
$search = trim($_GET['search'] ?? '');
$transactions = [];

try {
    $query = "
        SELECT t.*, g.name as game_name, p.name as product_name, u.fullname as customer_name 
        FROM transactions t 
        JOIN games g ON t.game_id = g.id 
        JOIN products p ON t.product_id = p.id 
        LEFT JOIN users u ON t.user_id = u.id
    ";
    
    $where_clauses = [];
    $params = [];

    if ($status_filter !== 'all' && in_array($status_filter, ['pending', 'paid', 'completed', 'failed', 'expired'])) {
        $where_clauses[] = "t.status = ?";
        $params[] = $status_filter;
    }

    if (!empty($search)) {
        $where_clauses[] = "(t.invoice_number LIKE ? OR t.game_user_id LIKE ?)";
        $params[] = '%' . $search . '%';
        $params[] = '%' . $search . '%';
    }

    if (!empty($where_clauses)) {
        $query .= " WHERE " . implode(" AND ", $where_clauses);
    }

    $query .= " ORDER BY t.created_at DESC";
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $transactions = $stmt->fetchAll();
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
            <h1 style="font-size: 2rem; font-weight: 800; margin-bottom: 0.25rem;">Manajemen Transaksi</h1>
            <p style="color: var(--text-muted); font-size: 0.95rem;">Pantau pembayaran, ubah status, dan kelola semua pesanan top up.</p>
        </div>

        <?php if (!empty($success)): ?>
            <div class="alert alert-success"><?= e($success) ?></div>
        <?php endif; ?>
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>

        <!-- Search and Filter Panel -->
        <div class="glass" style="padding: 1.5rem; margin-bottom: 2rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div style="display: flex; gap: 0.5rem; overflow-x: auto;">
                <a href="?status=all<?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" class="btn <?= $status_filter === 'all' ? 'btn-secondary' : 'btn-outline' ?>" style="font-size: 0.8rem; padding: 0.4rem 0.8rem;">Semua</a>
                <a href="?status=pending<?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" class="btn <?= $status_filter === 'pending' ? 'btn-secondary' : 'btn-outline' ?>" style="font-size: 0.8rem; padding: 0.4rem 0.8rem;">Pending</a>
                <a href="?status=completed<?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" class="btn <?= $status_filter === 'completed' ? 'btn-secondary' : 'btn-outline' ?>" style="font-size: 0.8rem; padding: 0.4rem 0.8rem;">Selesai</a>
                <a href="?status=failed<?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" class="btn <?= $status_filter === 'failed' ? 'btn-secondary' : 'btn-outline' ?>" style="font-size: 0.8rem; padding: 0.4rem 0.8rem;">Gagal</a>
            </div>

            <form action="" method="GET" style="display: flex; gap: 0.5rem; width: 100%; max-width: 350px;">
                <input type="hidden" name="status" value="<?= e($status_filter) ?>">
                <input type="text" name="search" class="form-input" placeholder="Cari invoice atau ID..." value="<?= e($search) ?>" style="font-size: 0.85rem; padding: 0.5rem 0.75rem;">
                <button type="submit" class="btn btn-primary" style="font-size: 0.85rem; padding: 0.5rem 1rem;">Cari</button>
            </form>
        </div>

        <!-- Transactions List -->
        <div class="glass" style="padding: 1.5rem;">
            <?php if (empty($transactions)): ?>
                <p style="text-align: center; color: var(--text-muted); padding: 2rem 0;">Tidak ditemukan data transaksi yang sesuai.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="admin-table" style="margin-top: 0; background: transparent;">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Invoice</th>
                                <th>Pelanggan</th>
                                <th>Game / Nominal</th>
                                <th>Tujuan ID</th>
                                <th>Metode / Harga</th>
                                <th>Status</th>
                                <th>Aksi / Kelola</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($transactions as $tx): ?>
                                <tr>
                                    <td style="font-size: 0.8rem;"><?= date('d/m/y H:i', strtotime($tx['created_at'])) ?></td>
                                    <td style="font-weight: 600; letter-spacing: 0.5px;"><?= e($tx['invoice_number']) ?></td>
                                    <td style="font-size: 0.9rem;">
                                        <?= $tx['customer_name'] ? e($tx['customer_name']) : '<span style="color:var(--text-muted); font-style:italic;">Guest</span>' ?>
                                    </td>
                                    <td>
                                        <div style="font-weight: 500;"><?= e($tx['game_name']) ?></div>
                                        <div style="color: var(--secondary); font-size: 0.85rem;"><?= e($tx['product_name']) ?></div>
                                    </td>
                                    <td style="font-size: 0.85rem; font-family: monospace;">
                                        ID: <?= e($tx['game_user_id']) ?><br>
                                        <?= !empty($tx['server_id']) ? 'Server: ' . e($tx['server_id']) : '' ?>
                                    </td>
                                    <td>
                                        <div style="font-size: 0.85rem; color: var(--text-muted);"><?= e($tx['payment_method']) ?></div>
                                        <div style="font-weight: 600; color: var(--accent);"><?= format_rupiah($tx['amount']) ?></div>
                                    </td>
                                    <td>
                                        <?php 
                                        $badge = 'badge-pending';
                                        $text = 'Pending';
                                        if ($tx['status'] === 'paid') {
                                            $badge = 'badge-paid';
                                            $text = 'Dibayar';
                                        } elseif ($tx['status'] === 'completed') {
                                            $badge = 'badge-completed';
                                            $text = 'Selesai';
                                        } elseif ($tx['status'] === 'failed') {
                                            $badge = 'badge-failed';
                                            $text = 'Gagal';
                                        } elseif ($tx['status'] === 'expired') {
                                            $badge = 'badge-expired';
                                            $text = 'Kadaluarsa';
                                        }
                                        ?>
                                        <span class="badge <?= $badge ?>"><?= $text ?></span>
                                    </td>
                                    <td>
                                        <!-- Quick Status Form -->
                                        <form action="" method="POST" style="display: flex; gap: 0.25rem; align-items: center;">
                                            <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                                            <input type="hidden" name="tx_id" value="<?= $tx['id'] ?>">
                                            
                                            <select name="status" class="form-input" style="font-size: 0.75rem; padding: 0.25rem 0.5rem; width: 110px; background-color: var(--bg);">
                                                <option value="pending" <?= $tx['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                                <option value="paid" <?= $tx['status'] === 'paid' ? 'selected' : '' ?>>Paid</option>
                                                <option value="completed" <?= $tx['status'] === 'completed' ? 'selected' : '' ?>>Completed</option>
                                                <option value="failed" <?= $tx['status'] === 'failed' ? 'selected' : '' ?>>Failed</option>
                                                <option value="expired" <?= $tx['status'] === 'expired' ? 'selected' : '' ?>>Expired</option>
                                            </select>
                                            
                                            <button type="submit" name="update_status" class="btn btn-primary" style="font-size: 0.75rem; padding: 0.3rem 0.6rem; border-radius: 4px; box-shadow: none;">OK</button>
                                        </form>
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
