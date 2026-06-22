<?php
// admin/dashboard.php
require_once __DIR__ . '/../includes/auth_check.php';
require_admin();

$admin_mode = true;
$page_title = "Admin Dashboard";

$stats = [
    'revenue' => 0.00,
    'total_tx' => 0,
    'total_users' => 0,
    'pending_orders' => 0,
    'completed_orders' => 0
];
$recent_orders = [];

try {
    // 1. Fetch Revenue (completed)
    $res = $pdo->query("SELECT SUM(amount) as rev FROM transactions WHERE status = 'completed'")->fetch();
    $stats['revenue'] = $res['rev'] ?: 0.00;

    // 2. Fetch Total Transactions
    $res = $pdo->query("SELECT COUNT(*) as cnt FROM transactions")->fetch();
    $stats['total_tx'] = $res['cnt'];

    // 3. Fetch Total Users (except admins)
    $res = $pdo->query("SELECT COUNT(*) as cnt FROM users WHERE role = 'user'")->fetch();
    $stats['total_users'] = $res['cnt'];

    // 4. Fetch Pending Transactions
    $res = $pdo->query("SELECT COUNT(*) as cnt FROM transactions WHERE status = 'pending'")->fetch();
    $stats['pending_orders'] = $res['cnt'];

    // 5. Fetch Completed Transactions
    $res = $pdo->query("SELECT COUNT(*) as cnt FROM transactions WHERE status = 'completed'")->fetch();
    $stats['completed_orders'] = $res['cnt'];

    // 6. Fetch recent 8 orders
    $recent_orders = $pdo->query("
        SELECT t.*, g.name as game_name, p.name as product_name, u.fullname as customer_name 
        FROM transactions t 
        JOIN games g ON t.game_id = g.id 
        JOIN products p ON t.product_id = p.id 
        LEFT JOIN users u ON t.user_id = u.id 
        ORDER BY t.created_at DESC 
        LIMIT 8
    ")->fetchAll();

} catch (PDOException $e) {
    // Fail silently or handle
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="admin-layout">
    <!-- Sidebar -->
    <?php require_once __DIR__ . '/../includes/admin_sidebar.php'; ?>

    <!-- Main Content -->
    <main class="admin-content">
        <div style="margin-bottom: 2rem;">
            <h1 style="font-size: 2rem; font-weight: 800; margin-bottom: 0.25rem;">Dashboard Ringkasan</h1>
            <p style="color: var(--text-muted); font-size: 0.95rem;">Selamat datang kembali di panel administrator GamingHouse.</p>
        </div>

        <!-- Widgets Grid -->
        <div class="widgets-grid">
            <div class="widget-card glass">
                <div class="widget-title">Total Pendapatan</div>
                <div class="widget-value" style="color: var(--secondary);"><?= format_rupiah($stats['revenue']) ?></div>
            </div>

            <div class="widget-card glass">
                <div class="widget-title">Total Transaksi</div>
                <div class="widget-value"><?= $stats['total_tx'] ?> <span>Pesanan</span></div>
            </div>

            <div class="widget-card glass">
                <div class="widget-title">Total Pengguna</div>
                <div class="widget-value"><?= $stats['total_users'] ?> <span>Gamer</span></div>
            </div>

            <div class="widget-card glass">
                <div class="widget-title">Pesanan Pending</div>
                <div class="widget-value" style="color: var(--warning);"><?= $stats['pending_orders'] ?> <span>Antrean</span></div>
            </div>
        </div>

        <!-- Recent Transactions -->
        <div class="glass" style="padding: 1.5rem; margin-top: 2rem;">
            <h3 style="font-size: 1.25rem; font-weight: 700; margin-bottom: 1.25rem; border-bottom: 1px solid var(--card-border); padding-bottom: 0.75rem;">Transaksi Terbaru</h3>
            
            <?php if (empty($recent_orders)): ?>
                <p style="text-align: center; color: var(--text-muted); padding: 2rem 0;">Belum ada pesanan masuk di website Anda.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="admin-table" style="margin-top: 0; background: transparent;">
                        <thead>
                            <tr>
                                <th>Invoice</th>
                                <th>Pelanggan</th>
                                <th>Game</th>
                                <th>Nominal</th>
                                <th>Tujuan ID</th>
                                <th>Metode</th>
                                <th>Jumlah</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_orders as $order): ?>
                                <tr>
                                    <td style="font-weight: 600; letter-spacing: 0.5px;"><?= e($order['invoice_number']) ?></td>
                                    <td><?= $order['customer_name'] ? e($order['customer_name']) : '<span style="color:var(--text-muted); font-style:italic;">Guest (Tamu)</span>' ?></td>
                                    <td><?= e($order['game_name']) ?></td>
                                    <td style="color: var(--secondary); font-weight: 500;"><?= e($order['product_name']) ?></td>
                                    <td style="font-size: 0.85rem;"><?= e($order['game_user_id']) ?> <?= !empty($order['server_id']) ? '(' . e($order['server_id']) . ')' : '' ?></td>
                                    <td><?= e($order['payment_method']) ?></td>
                                    <td style="font-weight: 600; color: var(--accent);"><?= format_rupiah($order['amount']) ?></td>
                                    <td>
                                        <?php 
                                        $badge = 'badge-pending';
                                        $text = 'Pending';
                                        if ($order['status'] === 'paid') {
                                            $badge = 'badge-paid';
                                            $text = 'Dibayar';
                                        } elseif ($order['status'] === 'completed') {
                                            $badge = 'badge-completed';
                                            $text = 'Selesai';
                                        } elseif ($order['status'] === 'failed') {
                                            $badge = 'badge-failed';
                                            $text = 'Gagal';
                                        } elseif ($order['status'] === 'expired') {
                                            $badge = 'badge-expired';
                                            $text = 'Kadaluarsa';
                                        }
                                        ?>
                                        <span class="badge <?= $badge ?>"><?= $text ?></span>
                                    </td>
                                    <td>
                                        <a href="<?= BASE_URL ?>admin/transactions.php?invoice=<?= urlencode($order['invoice_number']) ?>" class="btn btn-outline" style="font-size: 0.75rem; padding: 0.25rem 0.5rem;">Kelola</a>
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
