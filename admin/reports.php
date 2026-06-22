<?php
// admin/reports.php
require_once __DIR__ . '/../includes/auth_check.php';
require_admin();

$admin_mode = true;
$page_title = "Laporan Transaksi";
$error = '';

$start_date = $_GET['start_date'] ?? date('Y-m-01'); // First day of current month
$end_date = $_GET['end_date'] ?? date('Y-m-t');     // Last day of current month
$game_id = intval($_GET['game_id'] ?? 0);

$report_data = [];
$summary = [
    'total_sales' => 0,
    'total_revenue' => 0.00,
    'average_value' => 0.00
];

try {
    $games = $pdo->query("SELECT id, name FROM games ORDER BY name ASC")->fetchAll();

    // Query report data
    $query = "
        SELECT t.*, g.name as game_name, p.name as product_name 
        FROM transactions t 
        JOIN games g ON t.game_id = g.id 
        JOIN products p ON t.product_id = p.id 
        WHERE t.status = 'completed' AND DATE(t.created_at) BETWEEN ? AND ?
    ";
    $params = [$start_date, $end_date];

    if ($game_id > 0) {
        $query .= " AND t.game_id = ?";
        $params[] = $game_id;
    }

    $query .= " ORDER BY t.created_at ASC";
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $report_data = $stmt->fetchAll();

    // Calculate summaries
    if (!empty($report_data)) {
        $summary['total_sales'] = count($report_data);
        foreach ($report_data as $row) {
            $summary['total_revenue'] += $row['amount'];
        }
        $summary['average_value'] = $summary['total_revenue'] / $summary['total_sales'];
    }

} catch (PDOException $e) {
    $error = "Gagal mengambil data laporan: " . $e->getMessage();
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="admin-layout">
    <!-- Sidebar -->
    <?php require_once __DIR__ . '/../includes/admin_sidebar.php'; ?>

    <!-- Main Content -->
    <main class="admin-content">
        <div style="margin-bottom: 2rem;">
            <h1 style="font-size: 2rem; font-weight: 800; margin-bottom: 0.25rem;">Laporan Penjualan</h1>
            <p style="color: var(--text-muted); font-size: 0.95rem;">Lacak omzet dan statistik transaksi sukses berdasarkan periode tertentu.</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>

        <!-- Filter Form -->
        <div class="glass" style="padding: 1.5rem; margin-bottom: 2rem;">
            <form action="" method="GET" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)) 100px; gap: 1rem; align-items: end;">
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="start_date">Tanggal Mulai</label>
                    <input type="date" id="start_date" name="start_date" class="form-input" value="<?= e($start_date) ?>">
                </div>

                <div class="form-group" style="margin-bottom: 0;">
                    <label for="end_date">Tanggal Selesai</label>
                    <input type="date" id="end_date" name="end_date" class="form-input" value="<?= e($end_date) ?>">
                </div>

                <div class="form-group" style="margin-bottom: 0;">
                    <label for="game_id">Filter Game</label>
                    <select id="game_id" name="game_id" class="form-input" style="background-color: var(--bg);">
                        <option value="0">Semua Game</option>
                        <?php foreach ($games as $g): ?>
                            <option value="<?= $g['id'] ?>" <?= $game_id === $g['id'] ? 'selected' : '' ?>><?= e($g['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary" style="height: 42px;">Filter</button>
            </form>
        </div>

        <!-- Summary Panel -->
        <div class="widgets-grid" style="grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));">
            <div class="widget-card glass">
                <div class="widget-title">Total Penjualan Sukses</div>
                <div class="widget-value"><?= $summary['total_sales'] ?> <span>Item</span></div>
            </div>

            <div class="widget-card glass">
                <div class="widget-title">Total Omzet Pendapatan</div>
                <div class="widget-value" style="color: var(--secondary);"><?= format_rupiah($summary['total_revenue']) ?></div>
            </div>

            <div class="widget-card glass">
                <div class="widget-title">Rata-Rata Per Transaksi</div>
                <div class="widget-value" style="color: var(--accent);"><?= format_rupiah($summary['average_value']) ?></div>
            </div>
        </div>

        <!-- Report Table -->
        <div class="glass" style="padding: 1.5rem; margin-top: 2rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--card-border); padding-bottom: 0.75rem; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
                <h3 style="font-size: 1.25rem; font-weight: 700;">Data Transaksi Terfilter</h3>
                <div style="display: flex; gap: 0.5rem;">
                    <!-- Simulated Export Buttons -->
                    <button onclick="alert('Mengekspor Laporan sebagai PDF (Simulasi)...')" class="btn btn-outline" style="font-size: 0.8rem; padding: 0.4rem 1rem;">📄 Ekspor PDF</button>
                    <button onclick="alert('Mengekspor Laporan sebagai Excel (Simulasi)...')" class="btn btn-outline" style="font-size: 0.8rem; padding: 0.4rem 1rem;">📊 Ekspor Excel</button>
                </div>
            </div>

            <?php if (empty($report_data)): ?>
                <p style="text-align: center; color: var(--text-muted); padding: 2rem 0;">Tidak ada data penjualan sukses pada periode ini.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="admin-table" style="margin-top: 0; background: transparent;">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>No. Invoice</th>
                                <th>Game</th>
                                <th>Nominal</th>
                                <th>Tujuan ID</th>
                                <th>Metode Bayar</th>
                                <th>Omzet Bersih</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($report_data as $row): ?>
                                <tr>
                                    <td><?= date('d/m/Y H:i', strtotime($row['created_at'])) ?></td>
                                    <td style="font-weight: 600; font-family: monospace;"><?= e($row['invoice_number']) ?></td>
                                    <td><?= e($row['game_name']) ?></td>
                                    <td style="color: var(--secondary);"><?= e($row['product_name']) ?></td>
                                    <td style="font-size: 0.85rem;"><?= e($row['game_user_id']) ?> <?= !empty($row['server_id']) ? '(' . e($row['server_id']) . ')' : '' ?></td>
                                    <td><?= e($row['payment_method']) ?></td>
                                    <td style="font-weight: 600; color: var(--success);"><?= format_rupiah($row['amount']) ?></td>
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
