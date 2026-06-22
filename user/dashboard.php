<?php
// user/dashboard.php
require_once __DIR__ . '/../includes/auth_check.php';
require_login();

// Redirect admin if they mistakenly open user dashboard
if ($_SESSION['user_role'] === 'admin') {
    redirect('admin/dashboard.php');
}

$user_id = $_SESSION['user_id'];
$stats = [
    'total_transactions' => 0,
    'total_spend' => 0.00,
    'completed_transactions' => 0
];
$recent_transactions = [];

try {
    // Fetch stats
    $stmt = $pdo->prepare("SELECT COUNT(*) as total, SUM(CASE WHEN status='completed' THEN amount ELSE 0 END) as spend, SUM(CASE WHEN status='completed' THEN 1 ELSE 0 END) as completed FROM transactions WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $res = $stmt->fetch();
    if ($res) {
        $stats['total_transactions'] = $res['total'];
        $stats['total_spend'] = $res['spend'] ?: 0.00;
        $stats['completed_transactions'] = $res['completed'];
    }

    // Fetch recent 5 transactions
    $stmt = $pdo->prepare("
        SELECT t.*, g.name as game_name, p.name as product_name 
        FROM transactions t 
        JOIN games g ON t.game_id = g.id 
        JOIN products p ON t.product_id = p.id 
        WHERE t.user_id = ? 
        ORDER BY t.created_at DESC 
        LIMIT 5
    ");
    $stmt->execute([$user_id]);
    $recent_transactions = $stmt->fetchAll();

} catch (PDOException $e) {
    // Handle error quietly or log
}

$page_title = "Dashboard Pengguna";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container" style="margin-top: 3rem; min-height: 75vh; margin-bottom: 4rem;">
    <!-- Dashboard Tabs -->
    <div style="display: flex; gap: 0.75rem; overflow-x: auto; padding-bottom: 1.5rem; margin-bottom: 2.5rem; border-bottom: 1px solid var(--card-border);">
        <a href="<?= BASE_URL ?>user/dashboard.php" class="btn btn-primary" style="font-size: 0.9rem; white-space: nowrap;">Ringkasan</a>
        <a href="<?= BASE_URL ?>user/history.php" class="btn btn-outline" style="font-size: 0.9rem; white-space: nowrap;">Riwayat Transaksi</a>
        <a href="<?= BASE_URL ?>user/profile.php" class="btn btn-outline" style="font-size: 0.9rem; white-space: nowrap;">Pengaturan Profil</a>
    </div>

    <!-- User Greet -->
    <div style="margin-bottom: 2rem;">
        <h2 style="font-size: 1.8rem; font-weight: 800;">Selamat Datang, <span style="color: var(--secondary);"><?= e($_SESSION['user_name']) ?></span>!</h2>
        <p style="color: var(--text-muted); font-size: 0.95rem;">Pantau riwayat top up game dan detail akun Anda di satu tempat.</p>
    </div>

    <!-- Widgets Grid -->
    <div class="widgets-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem; margin-bottom: 3rem;">
        <div class="widget-card glass">
            <div class="widget-title">Total Transaksi</div>
            <div class="widget-value"><?= $stats['total_transactions'] ?> <span>Pesanan</span></div>
        </div>

        <div class="widget-card glass">
            <div class="widget-title">Total Pengeluaran</div>
            <div class="widget-value"><?= format_rupiah($stats['total_spend']) ?></div>
        </div>

        <div class="widget-card glass">
            <div class="widget-title">Transaksi Sukses</div>
            <div class="widget-value"><?= $stats['completed_transactions'] ?> <span>Selesai</span></div>
        </div>
    </div>

    <!-- Recent Transactions Table -->
    <div>
        <h3 class="section-title">Transaksi Terbaru</h3>
        <?php if (empty($recent_transactions)): ?>
            <div class="glass" style="padding: 3rem; text-align: center; color: var(--text-muted);">
                <h4>Belum ada transaksi</h4>
                <p>Anda belum pernah melakukan top up game. Mulai top up sekarang juga!</p>
                <a href="<?= BASE_URL ?>" class="btn btn-primary" style="margin-top: 1rem;">Mulai Top Up</a>
            </div>
        <?php else: ?>
            <div class="table-responsive glass" style="padding: 1rem;">
                <table class="admin-table" style="margin-top: 0; background: transparent;">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>No. Invoice</th>
                            <th>Game</th>
                            <th>Nominal</th>
                            <th>Tujuan</th>
                            <th>Total Harga</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_transactions as $tx): ?>
                            <tr>
                                <td style="font-size: 0.85rem;"><?= date('d/m/Y H:i', strtotime($tx['created_at'])) ?></td>
                                <td style="font-weight: 600; letter-spacing: 0.5px;"><?= e($tx['invoice_number']) ?></td>
                                <td><?= e($tx['game_name']) ?></td>
                                <td style="color: var(--secondary); font-weight: 500;"><?= e($tx['product_name']) ?></td>
                                <td style="font-size: 0.9rem;"><?= e($tx['game_user_id']) ?> <?= !empty($tx['server_id']) ? '(' . e($tx['server_id']) . ')' : '' ?></td>
                                <td style="font-weight: 600; color: var(--accent);"><?= format_rupiah($tx['amount']) ?></td>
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
                                    <a href="<?= BASE_URL ?>check.php?invoice=<?= urlencode($tx['invoice_number']) ?>" class="btn btn-outline" style="font-size: 0.8rem; padding: 0.3rem 0.8rem;">Detail</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div style="text-align: center; margin-top: 1.5rem;">
                <a href="<?= BASE_URL ?>user/history.php" style="color: var(--secondary); font-weight: 600; font-size: 0.95rem;">Lihat Semua Transaksi &raquo;</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
