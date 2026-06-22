<?php
// user/history.php
require_once __DIR__ . '/../includes/auth_check.php';
require_login();

$user_id = $_SESSION['user_id'];
$status_filter = trim($_GET['status'] ?? 'all');
$transactions = [];

try {
    $query = "
        SELECT t.*, g.name as game_name, p.name as product_name 
        FROM transactions t 
        JOIN games g ON t.game_id = g.id 
        JOIN products p ON t.product_id = p.id 
        WHERE t.user_id = ?
    ";
    $params = [$user_id];

    if ($status_filter !== 'all' && in_array($status_filter, ['pending', 'paid', 'completed', 'failed', 'expired'])) {
        $query .= " AND t.status = ?";
        $params[] = $status_filter;
    }

    $query .= " ORDER BY t.created_at DESC";
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $transactions = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

$page_title = "Riwayat Transaksi";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container" style="margin-top: 3rem; min-height: 75vh; margin-bottom: 4rem;">
    <!-- Dashboard Tabs -->
    <div style="display: flex; gap: 0.75rem; overflow-x: auto; padding-bottom: 1.5rem; margin-bottom: 2.5rem; border-bottom: 1px solid var(--card-border);">
        <a href="<?= BASE_URL ?>user/dashboard.php" class="btn btn-outline" style="font-size: 0.9rem; white-space: nowrap;">Ringkasan</a>
        <a href="<?= BASE_URL ?>user/history.php" class="btn btn-primary" style="font-size: 0.9rem; white-space: nowrap;">Riwayat Transaksi</a>
        <a href="<?= BASE_URL ?>user/profile.php" class="btn btn-outline" style="font-size: 0.9rem; white-space: nowrap;">Pengaturan Profil</a>
    </div>

    <div style="margin-bottom: 2rem;">
        <h2 style="font-size: 1.8rem; font-weight: 800; margin-bottom: 0.5rem;">Riwayat Top Up</h2>
        <p style="color: var(--text-muted); font-size: 0.95rem;">Lihat dan cari semua detail transaksi pembelian top up game Anda.</p>
    </div>

    <!-- Filter Bar -->
    <div style="display: flex; gap: 0.5rem; overflow-x: auto; margin-bottom: 2rem; padding-bottom: 0.5rem;">
        <a href="?status=all" class="btn <?= $status_filter === 'all' ? 'btn-secondary' : 'btn-outline' ?>" style="font-size: 0.8rem; padding: 0.4rem 1rem;">Semua</a>
        <a href="?status=pending" class="btn <?= $status_filter === 'pending' ? 'btn-secondary' : 'btn-outline' ?>" style="font-size: 0.8rem; padding: 0.4rem 1rem;">Pending</a>
        <a href="?status=completed" class="btn <?= $status_filter === 'completed' ? 'btn-secondary' : 'btn-outline' ?>" style="font-size: 0.8rem; padding: 0.4rem 1rem;">Selesai</a>
        <a href="?status=failed" class="btn <?= $status_filter === 'failed' ? 'btn-secondary' : 'btn-outline' ?>" style="font-size: 0.8rem; padding: 0.4rem 1rem;">Gagal</a>
    </div>

    <!-- Table content -->
    <?php if (empty($transactions)): ?>
        <div class="glass" style="padding: 4rem; text-align: center; color: var(--text-muted);">
            <h4>Tidak ada data transaksi</h4>
            <p>Tidak ditemukan data transaksi dengan filter yang dipilih.</p>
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
                        <th>Tujuan ID</th>
                        <th>Total Harga</th>
                        <th>Metode Bayar</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($transactions as $tx): ?>
                        <tr>
                            <td style="font-size: 0.85rem;"><?= date('d/m/Y H:i', strtotime($tx['created_at'])) ?></td>
                            <td style="font-weight: 600; letter-spacing: 0.5px;"><?= e($tx['invoice_number']) ?></td>
                            <td><?= e($tx['game_name']) ?></td>
                            <td style="color: var(--secondary); font-weight: 500;"><?= e($tx['product_name']) ?></td>
                            <td style="font-size: 0.9rem;"><?= e($tx['game_user_id']) ?> <?= !empty($tx['server_id']) ? '(' . e($tx['server_id']) . ')' : '' ?></td>
                            <td style="font-weight: 600; color: var(--accent);"><?= format_rupiah($tx['amount']) ?></td>
                            <td><?= e($tx['payment_method']) ?></td>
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
                                <a href="<?= BASE_URL ?>check.php?invoice=<?= urlencode($tx['invoice_number']) ?>" class="btn btn-outline" style="font-size: 0.8rem; padding: 0.3rem 0.8rem;">Lacak</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
