<?php
// game.php
require_once __DIR__ . '/config/config.php';

// Fetch game detail
$slug = trim($_GET['slug'] ?? '');
if (empty($slug)) {
    redirect('index.php');
}

try {
    $stmt = $pdo->prepare("SELECT g.*, c.name as category_name FROM games g JOIN categories c ON g.category_id = c.id WHERE g.slug = ? AND g.status = 'active' LIMIT 1");
    $stmt->execute([$slug]);
    $game = $stmt->fetch();

    if (!$game) {
        redirect('index.php');
    }

    // Fetch active products/nominals for this game
    $stmt = $pdo->prepare("SELECT * FROM products WHERE game_id = ? AND status = 'active' ORDER BY price ASC");
    $stmt->execute([$game['id']]);
    $products = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

$error = '';
$success = '';

// Handle Top Up Checkout submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    $game_user_id = trim($_POST['game_user_id'] ?? '');
    $server_id = trim($_POST['server_id'] ?? '');
    $product_id = intval($_POST['product_id'] ?? 0);
    $payment_method = $_POST['payment_method'] ?? '';

    // Form validation
    if (!verify_csrf_token($csrf_token)) {
        $error = "Token keamanan kadaluarsa. Silakan muat ulang halaman.";
    } elseif (empty($game_user_id)) {
        $error = "User ID Game tidak boleh kosong.";
    } elseif ($game['slug'] === 'mobile-legends' && empty($server_id)) {
        $error = "Zone ID / Server ID wajib diisi untuk Mobile Legends.";
    } elseif ($product_id <= 0) {
        $error = "Silakan pilih nominal top up terlebih dahulu.";
    } elseif (empty($payment_method)) {
        $error = "Silakan pilih metode pembayaran Anda.";
    } else {
        // Validate product inside DB
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND game_id = ? AND status = 'active' LIMIT 1");
        $stmt->execute([$product_id, $game['id']]);
        $product = $stmt->fetch();

        if (!$product) {
            $error = "Produk nominal yang dipilih tidak valid.";
        } else {
            // Success validation, let's create invoice and save transaction
            $invoice = generate_invoice();
            $user_id = $_SESSION['user_id'] ?? null;
            $amount = $product['price'];

            try {
                $pdo->beginTransaction();

                // 1. Insert into transactions table
                $stmt = $pdo->prepare("INSERT INTO transactions (invoice_number, user_id, game_id, product_id, game_user_id, server_id, payment_method, amount, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
                $stmt->execute([$invoice, $user_id, $game['id'], $product['id'], $game_user_id, $server_id, $payment_method, $amount]);
                $transaction_id = $pdo->lastInsertId();

                // 2. Midtrans Integration Call
                require_once __DIR__ . '/payment/midtrans.php';
                $midtrans = new MidtransGateway();

                $buyer_email = $_SESSION['user_email'] ?? 'guest@gaminghouse.com';
                $buyer_name = $_SESSION['user_name'] ?? 'Gamer Guest';
                $buyer_phone = $_SESSION['user_phone'] ?? '081200000000';
                $product_name = $game['name'] . ' - ' . $product['name'];

                $result = $midtrans->createTransaction($invoice, $amount, $product_name, $buyer_name, $buyer_email, $buyer_phone);

                if ($result && isset($result['redirect_url'])) {
                    // Commit Transaction
                    $pdo->commit();
                    
                    // Redirect directly to Midtrans snap payment screen
                    header("Location: " . $result['redirect_url']);
                    exit;
                } else {
                    $pdo->rollBack();
                    // Custom fallback for simulation if Midtrans API key is not configured or fails
                    $error = "Koneksi Midtrans gagal / Simulasi lokal aktif. Menjalankan Simulasi Pembayaran Lokal...";
                    
                    // Let's implement local simulation directly
                    $pdo->beginTransaction();
                    $stmt = $pdo->prepare("INSERT INTO transactions (invoice_number, user_id, game_id, product_id, game_user_id, server_id, payment_method, amount, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
                    // Re-run insert since transaction rolled back
                    $invoice_sim = 'SIM-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
                    $stmt->execute([$invoice_sim, $user_id, $game['id'], $product['id'], $game_user_id, $server_id, $payment_method, $amount]);
                    $pdo->commit();
                    
                    // Redirect to a local success page simulator
                    redirect("payment/success.php?invoice=" . urlencode($invoice_sim));
                }

            } catch (Exception $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $error = "Terjadi kesalahan transaksi: " . $e->getMessage();
            }
        }
    }
}

$page_title = "Top Up " . $game['name'];
require_once __DIR__ . '/includes/header.php';
?>

<div class="container" style="margin-top: 2rem;">
    <!-- Breadcrumb -->
    <div style="font-size: 0.9rem; color: var(--text-muted); margin-bottom: 1.5rem;">
        <a href="<?= BASE_URL ?>" style="color: var(--secondary);">Home</a> &raquo; Top Up &raquo; <?= e($game['name']) ?>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="detail-grid">
        <!-- Sidebar Info Game -->
        <div class="game-sidebar glass" style="padding: 2rem;">
            <div style="text-align: center; margin-bottom: 1.5rem;">
                <?php 
                $image_path = 'assets/images/' . $game['image'];
                if (!empty($game['image']) && file_exists(__DIR__ . '/' . $image_path)): 
                ?>
                    <img src="<?= BASE_URL . $image_path ?>" alt="<?= e($game['name']) ?>" style="width: 100%; height: 160px; object-fit: cover; border-radius: 12px; border: 1px solid var(--card-border);">
                <?php else: ?>
                    <div style="background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); width: 100%; height: 160px; display: flex; align-items: center; justify-content: center; font-size: 4rem; border-radius: 12px; border: 1px solid var(--card-border);">🎮</div>
                <?php endif; ?>
                <h2 style="margin-top: 1rem; font-size: 1.5rem; font-weight: 700;"><?= e($game['name']) ?></h2>
                <span style="color: var(--secondary); font-size: 0.85rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;"><?= e($game['category_name']) ?></span>
            </div>
            
            <p style="color: var(--text-muted); font-size: 0.9rem; line-height: 1.6; margin-bottom: 1.5rem;">
                <?= e($game['description']) ?>
            </p>

            <div style="border-top: 1px solid var(--card-border); padding-top: 1.5rem;">
                <h4 style="font-weight: 600; margin-bottom: 0.75rem; color: var(--text-main);">Cara Melakukan Top Up:</h4>
                <ol style="color: var(--text-muted); font-size: 0.85rem; padding-left: 1.2rem; display: flex; flex-direction: column; gap: 0.5rem;">
                    <li>Masukkan data User ID & Server ID akun Anda.</li>
                    <li>Pilih nominal Diamond / UC yang ingin dibeli.</li>
                    <li>Pilih metode pembayaran yang tersedia.</li>
                    <li>Klik tombol <strong>Beli Sekarang</strong> untuk checkout.</li>
                    <li>Lakukan pembayaran sesuai instruksi. Diamond akan masuk otomatis ke akun Anda!</li>
                </ol>
            </div>
        </div>

        <!-- Form Top Up -->
        <form action="" method="POST">
            <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">

            <!-- Langkah 1: Input Akun -->
            <div class="glass" style="padding: 2rem; margin-bottom: 2rem;">
                <div class="card-title-step">
                    <span class="step-num">1</span>
                    <span>Lengkapi Data Akun Game</span>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label for="game_user_id">User ID Game</label>
                        <input type="text" id="game_user_id" name="game_user_id" class="form-input" placeholder="Masukkan User ID" required value="<?= isset($_POST['game_user_id']) ? e($_POST['game_user_id']) : '' ?>">
                    </div>

                    <?php if ($game['slug'] === 'mobile-legends'): ?>
                        <div class="form-group">
                            <label for="server_id">Zone ID / Server ID</label>
                            <input type="text" id="server_id" name="server_id" class="form-input" placeholder="Masukkan Zone ID" required value="<?= isset($_POST['server_id']) ? e($_POST['server_id']) : '' ?>">
                        </div>
                    <?php endif; ?>
                </div>
                <span style="font-size: 0.8rem; color: var(--text-muted);">Pastikan data akun Anda sudah benar. Kami tidak bertanggung jawab atas kesalahan pengisian ID.</span>
            </div>

            <!-- Langkah 2: Pilih Nominal -->
            <div class="glass" style="padding: 2rem; margin-bottom: 2rem;">
                <div class="card-title-step">
                    <span class="step-num">2</span>
                    <span>Pilih Nominal Top Up</span>
                </div>

                <?php if (empty($products)): ?>
                    <p style="color: var(--text-muted); text-align: center;">Maaf, belum ada produk/nominal yang aktif untuk game ini.</p>
                <?php else: ?>
                    <div class="nominal-grid">
                        <?php foreach ($products as $product): ?>
                            <div class="nominal-card <?= isset($_POST['product_id']) && intval($_POST['product_id']) === $product['id'] ? 'selected' : '' ?>">
                                <input type="radio" name="product_id" value="<?= $product['id'] ?>" required <?= isset($_POST['product_id']) && intval($_POST['product_id']) === $product['id'] ? 'checked' : '' ?>>
                                <div class="nominal-amount"><?= e($product['name']) ?></div>
                                <div class="nominal-price"><?= format_rupiah($product['price']) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Langkah 3: Pilih Pembayaran -->
            <div class="glass" style="padding: 2rem; margin-bottom: 2rem;">
                <div class="card-title-step">
                    <span class="step-num">3</span>
                    <span>Pilih Metode Pembayaran</span>
                </div>

                <div class="payment-grid">
                    <!-- QRIS -->
                    <div class="payment-card <?= isset($_POST['payment_method']) && $_POST['payment_method'] === 'QRIS' ? 'selected' : '' ?>">
                        <input type="radio" name="payment_method" value="QRIS" required <?= isset($_POST['payment_method']) && $_POST['payment_method'] === 'QRIS' ? 'checked' : '' ?>>
                        <div class="payment-info">
                            <span class="payment-name">QRIS (Gopay, OVO, Dana, LinkAja)</span>
                            <span class="payment-fee">Proses Instan · Biaya 1%</span>
                        </div>
                        <span style="font-size: 1.25rem;">📱</span>
                    </div>

                    <!-- Virtual Account BCA -->
                    <div class="payment-card <?= isset($_POST['payment_method']) && $_POST['payment_method'] === 'BCA_VA' ? 'selected' : '' ?>">
                        <input type="radio" name="payment_method" value="BCA_VA" required <?= isset($_POST['payment_method']) && $_POST['payment_method'] === 'BCA_VA' ? 'checked' : '' ?>>
                        <div class="payment-info">
                            <span class="payment-name">BCA Virtual Account</span>
                            <span class="payment-fee">Verifikasi Otomatis</span>
                        </div>
                        <span style="font-size: 1.25rem;">🏦</span>
                    </div>

                    <!-- Virtual Account Mandiri -->
                    <div class="payment-card <?= isset($_POST['payment_method']) && $_POST['payment_method'] === 'MANDIRI_VA' ? 'selected' : '' ?>">
                        <input type="radio" name="payment_method" value="MANDIRI_VA" required <?= isset($_POST['payment_method']) && $_POST['payment_method'] === 'MANDIRI_VA' ? 'checked' : '' ?>>
                        <div class="payment-info">
                            <span class="payment-name">Mandiri Virtual Account</span>
                            <span class="payment-fee">Verifikasi Otomatis</span>
                        </div>
                        <span style="font-size: 1.25rem;">🏦</span>
                    </div>

                    <!-- Virtual Account BRI -->
                    <div class="payment-card <?= isset($_POST['payment_method']) && $_POST['payment_method'] === 'BRI_VA' ? 'selected' : '' ?>">
                        <input type="radio" name="payment_method" value="BRI_VA" required <?= isset($_POST['payment_method']) && $_POST['payment_method'] === 'BRI_VA' ? 'checked' : '' ?>>
                        <div class="payment-info">
                            <span class="payment-name">BRI Virtual Account</span>
                            <span class="payment-fee">Verifikasi Otomatis</span>
                        </div>
                        <span style="font-size: 1.25rem;">🏦</span>
                    </div>
                </div>
            </div>

            <!-- Langkah 4: Submit Checkout -->
            <div class="glass" style="padding: 2rem;">
                <div class="card-title-step">
                    <span class="step-num">4</span>
                    <span>Konfirmasi Pembelian</span>
                </div>
                <p style="font-size: 0.9rem; color: var(--text-muted); margin-bottom: 1.5rem;">Dengan mengklik Beli Sekarang, Anda menyetujui Ketentuan Layanan kami bahwa semua transaksi bersifat final dan tidak dapat di-refund.</p>
                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 1rem; font-size: 1.1rem; border-radius: 12px;">Beli Sekarang</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
