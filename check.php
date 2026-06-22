<?php
// check.php
require_once __DIR__ . '/config/config.php';

$invoice_number = trim($_GET['invoice'] ?? '');
$transaction = null;
$error = '';

if (!empty($invoice_number)) {
    try {
        $stmt = $pdo->prepare("
            SELECT t.*, g.name as game_name, p.name as product_name 
            FROM transactions t 
            JOIN games g ON t.game_id = g.id 
            JOIN products p ON t.product_id = p.id 
            WHERE t.invoice_number = ? 
            LIMIT 1
        ");
        $stmt->execute([$invoice_number]);
        $transaction = $stmt->fetch();

        if (!$transaction) {
            $error = "Nomor invoice tidak ditemukan. Periksa kembali ejaan atau kode invoice Anda.";
        }
    } catch (PDOException $e) {
        $error = "Terjadi kesalahan database: " . $e->getMessage();
    }
}

// Local simulation helper: Allow completing transaction directly in local mode
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simulate_payment'])) {
    $invoice_to_pay = $_POST['invoice_to_pay'] ?? '';
    if (!empty($invoice_to_pay)) {
        try {
            $pdo->beginTransaction();
            // 1. Update transaction status
            $stmt = $pdo->prepare("UPDATE transactions SET status = 'completed' WHERE invoice_number = ?");
            $stmt->execute([$invoice_to_pay]);

            // 2. Fetch transaction details to record payment
            $stmt = $pdo->prepare("SELECT * FROM transactions WHERE invoice_number = ? LIMIT 1");
            $stmt->execute([$invoice_to_pay]);
            $tx = $stmt->fetch();

            if ($tx) {
                // Record into payments
                $stmt = $pdo->prepare("INSERT INTO payments (transaction_id, gateway_reference, payment_method, paid_amount, payment_status, paid_at) VALUES (?, ?, ?, ?, 'success', CURRENT_TIMESTAMP)");
                $stmt->execute([$tx['id'], 'SIM-REF-' . strtoupper(bin2hex(random_bytes(4))), $tx['payment_method'], $tx['amount']]);
            }
            $pdo->commit();
            
            $_SESSION['success_simulation'] = "Simulasi Pembayaran Berhasil! Pembayaran untuk " . $invoice_to_pay . " telah diverifikasi otomatis.";
            redirect("check.php?invoice=" . urlencode($invoice_to_pay));
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = "Simulasi gagal: " . $e->getMessage();
        }
    }
}

$page_title = "Lacak Transaksi";
require_once __DIR__ . '/includes/header.php';
?>

<div class="container" style="margin-top: 2rem; min-height: 70vh; margin-bottom: 4rem;">
    <div style="font-size: 0.9rem; color: var(--text-muted); margin-bottom: 1.5rem;">
        <a href="<?= BASE_URL ?>" style="color: var(--secondary);">Home</a> &raquo; Lacak Transaksi
    </div>

    <div style="max-width: 700px; margin: 0 auto;">
        <!-- Search Box -->
        <div class="glass" style="padding: 2.5rem; margin-bottom: 2rem; box-shadow: 0 8px 24px rgba(0,0,0,0.3);">
            <h2 style="font-size: 1.8rem; font-weight: 700; margin-bottom: 0.5rem; text-align: center;">Cek Status Pesanan</h2>
            <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 2rem; text-align: center;">Masukkan nomor invoice pembayaran Anda untuk melacak status top up secara real-time.</p>
            
            <?php if (isset($_SESSION['success_simulation'])): ?>
                <div class="alert alert-success" style="margin-bottom: 1.5rem;"><?= e($_SESSION['success_simulation']) ?></div>
                <?php unset($_SESSION['success_simulation']); ?>
            <?php endif; ?>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger" style="margin-bottom: 1.5rem;"><?= e($error) ?></div>
            <?php endif; ?>

            <form action="" method="GET" style="display: flex; gap: 0.75rem;">
                <input type="text" name="invoice" class="form-input" placeholder="Contoh: GH-20260620-XXXX" required value="<?= e($invoice_number) ?>" style="font-size: 1.05rem; letter-spacing: 0.5px;">
                <button type="submit" class="btn btn-primary" style="padding: 0 2rem; font-size: 1rem;">Cari</button>
            </form>
        </div>

        <!-- Result Box -->
        <?php if ($transaction): ?>
            <div class="glass" style="padding: 2.5rem; box-shadow: 0 10px 30px rgba(0,0,0,0.4); border-color: var(--primary);">
                <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--card-border); padding-bottom: 1.25rem; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
                    <div>
                        <span style="font-size: 0.8rem; color: var(--text-muted); text-transform: uppercase;">Nomor Invoice</span>
                        <h3 style="font-size: 1.3rem; font-weight: 700; color: var(--text-main); letter-spacing: 0.5px;"><?= e($transaction['invoice_number']) ?></h3>
                    </div>
                    <div>
                        <span style="font-size: 0.8rem; color: var(--text-muted); text-transform: uppercase; display: block; text-align: right;">Status</span>
                        <?php 
                        $status_class = 'badge-pending';
                        $status_text = 'Pending (Menunggu Pembayaran)';
                        if ($transaction['status'] === 'paid') {
                            $status_class = 'badge-paid';
                            $status_text = 'Dibayar';
                        } elseif ($transaction['status'] === 'completed') {
                            $status_class = 'badge-completed';
                            $status_text = 'Top Up Selesai';
                        } elseif ($transaction['status'] === 'failed') {
                            $status_class = 'badge-failed';
                            $status_text = 'Gagal';
                        } elseif ($transaction['status'] === 'expired') {
                            $status_class = 'badge-expired';
                            $status_text = 'Kadaluarsa';
                        }
                        ?>
                        <span class="badge <?= $status_class ?>" style="font-size: 0.85rem; padding: 0.4rem 1rem; margin-top: 0.25rem;"><?= $status_text ?></span>
                    </div>
                </div>

                <div style="display: flex; flex-direction: column; gap: 1.25rem;">
                    <div style="display: flex; justify-content: space-between; border-bottom: 1px dashed var(--card-border); padding-bottom: 0.75rem;">
                        <span style="color: var(--text-muted);">Nama Game</span>
                        <span style="font-weight: 600; color: var(--text-main);"><?= e($transaction['game_name']) ?></span>
                    </div>

                    <div style="display: flex; justify-content: space-between; border-bottom: 1px dashed var(--card-border); padding-bottom: 0.75rem;">
                        <span style="color: var(--text-muted);">Produk (Nominal)</span>
                        <span style="font-weight: 600; color: var(--secondary);"><?= e($transaction['product_name']) ?></span>
                    </div>

                    <div style="display: flex; justify-content: space-between; border-bottom: 1px dashed var(--card-border); padding-bottom: 0.75rem;">
                        <span style="color: var(--text-muted);">User ID Game</span>
                        <span style="font-weight: 600; color: var(--text-main);"><?= e($transaction['game_user_id']) ?> <?= !empty($transaction['server_id']) ? '(' . e($transaction['server_id']) . ')' : '' ?></span>
                    </div>

                    <div style="display: flex; justify-content: space-between; border-bottom: 1px dashed var(--card-border); padding-bottom: 0.75rem;">
                        <span style="color: var(--text-muted);">Metode Pembayaran</span>
                        <span style="font-weight: 600; color: var(--text-main);"><?= e($transaction['payment_method']) ?></span>
                    </div>

                    <div style="display: flex; justify-content: space-between; border-bottom: 1px dashed var(--card-border); padding-bottom: 0.75rem;">
                        <span style="color: var(--text-muted);">Total Pembayaran</span>
                        <span style="font-weight: 700; color: var(--accent); font-size: 1.2rem;"><?= format_rupiah($transaction['amount']) ?></span>
                    </div>

                    <div style="display: flex; justify-content: space-between; padding-bottom: 0.75rem;">
                        <span style="color: var(--text-muted);">Tanggal Transaksi</span>
                        <span style="font-size: 0.9rem;"><?= date('d F Y, H:i', strtotime($transaction['created_at'])) ?> WIB</span>
                    </div>
                </div>

                <!-- Simulation Widget for development test -->
                <?php if ($transaction['status'] === 'pending'): ?>
                    <div style="margin-top: 2rem; padding: 1.5rem; background: rgba(255, 184, 0, 0.05); border: 1px solid var(--accent); border-radius: 12px; text-align: center;">
                        <span style="display: block; font-weight: 700; color: var(--accent); margin-bottom: 0.5rem; font-size: 0.95rem;">⚡ Simulator Pembayaran Lokal (Developer Mode)</span>
                        <p style="font-size: 0.8rem; color: var(--text-muted); margin-bottom: 1rem;">Gunakan tombol di bawah ini untuk mensimulasikan konfirmasi pembayaran sukses tanpa perlu integrasi payment gateway langsung.</p>
                        
                        <form action="" method="POST">
                            <input type="hidden" name="invoice_to_pay" value="<?= e($transaction['invoice_number']) ?>">
                            <button type="submit" name="simulate_payment" class="btn btn-secondary" style="font-size: 0.85rem; padding: 0.5rem 1.5rem;">Simulasikan Bayar Sukses</button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
