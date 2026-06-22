<?php
// payment/success.php
require_once __DIR__ . '/../config/config.php';

$invoice = trim($_GET['invoice'] ?? '');
$transaction = null;

if (!empty($invoice)) {
    try {
        $stmt = $pdo->prepare("
            SELECT t.*, g.name as game_name, p.name as product_name 
            FROM transactions t 
            JOIN games g ON t.game_id = g.id 
            JOIN products p ON t.product_id = p.id 
            WHERE t.invoice_number = ? 
            LIMIT 1
        ");
        $stmt->execute([$invoice]);
        $transaction = $stmt->fetch();
    } catch (PDOException $e) {
        // fail silently
    }
}

$page_title = "Checkout Berhasil";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container" style="margin-top: 4rem; min-height: 70vh; display: flex; align-items: center; justify-content: center; margin-bottom: 4rem;">
    <div class="glass" style="width: 100%; max-width: 600px; padding: 3rem; text-align: center; box-shadow: 0 10px 30px rgba(0,0,0,0.4); border-color: var(--success);">
        <div style="font-size: 4rem; margin-bottom: 1rem; color: var(--success);">✅</div>
        <h2 style="font-size: 2rem; font-weight: 800; margin-bottom: 0.5rem; color: var(--text-main);">Invoice Berhasil Dibuat</h2>
        <p style="color: var(--text-muted); font-size: 0.95rem; margin-bottom: 2rem;">Transaksi Anda telah berhasil didaftarkan ke sistem.</p>

        <?php if ($transaction): ?>
            <div style="background: rgba(15, 23, 42, 0.4); border: 1px solid var(--card-border); border-radius: 12px; padding: 1.5rem; text-align: left; margin-bottom: 2rem; font-size: 0.9rem;">
                <div style="display: flex; justify-content: space-between; border-bottom: 1px dashed var(--card-border); padding-bottom: 0.5rem; margin-bottom: 0.5rem;">
                    <span style="color: var(--text-muted);">No. Invoice:</span>
                    <strong style="color: var(--text-main);"><?= e($transaction['invoice_number']) ?></strong>
                </div>
                <div style="display: flex; justify-content: space-between; border-bottom: 1px dashed var(--card-border); padding-bottom: 0.5rem; margin-bottom: 0.5rem;">
                    <span style="color: var(--text-muted);">Game:</span>
                    <span style="color: var(--text-main); font-weight: 600;"><?= e($transaction['game_name']) ?></span>
                </div>
                <div style="display: flex; justify-content: space-between; border-bottom: 1px dashed var(--card-border); padding-bottom: 0.5rem; margin-bottom: 0.5rem;">
                    <span style="color: var(--text-muted);">Nominal:</span>
                    <span style="color: var(--secondary); font-weight: 600;"><?= e($transaction['product_name']) ?></span>
                </div>
                <div style="display: flex; justify-content: space-between; border-bottom: 1px dashed var(--card-border); padding-bottom: 0.5rem; margin-bottom: 0.5rem;">
                    <span style="color: var(--text-muted);">Tujuan ID:</span>
                    <span style="color: var(--text-main);"><?= e($transaction['game_user_id']) ?> <?= !empty($transaction['server_id']) ? '(' . e($transaction['server_id']) . ')' : '' ?></span>
                </div>
                <div style="display: flex; justify-content: space-between; font-size: 1.05rem; padding-top: 0.25rem;">
                    <span style="color: var(--text-muted); font-weight: 600;">Total Harga:</span>
                    <strong style="color: var(--accent);"><?= format_rupiah($transaction['amount']) ?></strong>
                </div>
            </div>
            
            <div style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
                <a href="<?= BASE_URL ?>check.php?invoice=<?= urlencode($transaction['invoice_number']) ?>" class="btn btn-primary" style="padding: 0.75rem 2rem;">Lacak Transaksi & Bayar</a>
                <a href="<?= BASE_URL ?>" class="btn btn-outline" style="padding: 0.75rem 2rem;">Kembali ke Home</a>
            </div>
        <?php else: ?>
            <p style="color: var(--danger); margin-bottom: 2rem;">Detail transaksi tidak ditemukan atau nomor invoice kosong.</p>
            <a href="<?= BASE_URL ?>" class="btn btn-outline" style="padding: 0.75rem 2rem;">Kembali ke Home</a>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
