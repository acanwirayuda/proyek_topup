<?php
// index.php
require_once __DIR__ . '/includes/header.php';

// Fetch categories
try {
    $categories = $pdo->query("SELECT * FROM categories")->fetchAll();
    
    // Check if a specific category or search is requested
    $search = trim($_GET['search'] ?? '');
    $cat_id = intval($_GET['category'] ?? 0);

    $query = "SELECT g.*, c.name as category_name FROM games g JOIN categories c ON g.category_id = c.id WHERE g.status = 'active'";
    $params = [];

    if ($cat_id > 0) {
        $query .= " AND g.category_id = ?";
        $params[] = $cat_id;
    }

    if (!empty($search)) {
        $query .= " AND g.name LIKE ?";
        $params[] = '%' . $search . '%';
    }

    $query .= " ORDER BY g.name ASC";
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $games = $stmt->fetchAll();
    
} catch (PDOException $e) {
    $games = [];
    $categories = [];
}
?>

<!-- Hero Banner -->
<section class="container hero">
    <div class="hero-glow"></div>
    <h1>Top Up Game Instan <span>24 Jam Otomatis</span></h1>
    <p>Platform terpercaya untuk isi ulang Diamond, UC, Points, dan Voucher game favoritmu. Instant masuk, pembayaran lengkap, & aman.</p>
    
    <!-- Search Bar -->
    <form action="" method="GET" style="width: 100%; max-width: 500px; display: flex; gap: 0.5rem;" class="glass" style="padding: 0.5rem; border-radius: 12px;">
        <input type="text" name="search" class="form-input" placeholder="Cari game favoritmu..." value="<?= e($search) ?>" style="border: none; background: transparent; padding: 0.8rem 1.2rem;">
        <?php if ($cat_id > 0): ?>
            <input type="hidden" name="category" value="<?= $cat_id ?>">
        <?php endif; ?>
        <button type="submit" class="btn btn-primary" style="border-radius: 8px;">Cari</button>
    </form>
</section>

<!-- Main Game List Section -->
<section class="container" style="margin-top: 2rem;">
    <!-- Category Tabs -->
    <div style="display: flex; gap: 0.75rem; overflow-x: auto; padding-bottom: 1.5rem; margin-bottom: 2rem; border-bottom: 1px solid var(--card-border);">
        <a href="<?= BASE_URL ?>" class="btn <?= $cat_id === 0 ? 'btn-primary' : 'btn-outline' ?>" style="font-size: 0.9rem; white-space: nowrap;">Semua Game</a>
        <?php foreach ($categories as $cat): ?>
            <a href="?category=<?= $cat['id'] ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" class="btn <?= $cat_id === $cat['id'] ? 'btn-primary' : 'btn-outline' ?>" style="font-size: 0.9rem; white-space: nowrap;">
                <?= e($cat['name']) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <h2 class="section-title">Daftar Game Terpopuler</h2>

    <?php if (empty($games)): ?>
        <div class="glass" style="padding: 3rem; text-align: center; color: var(--text-muted);">
            <h3>Game tidak ditemukan</h3>
            <p>Maaf, kami tidak dapat menemukan game yang cocok dengan pencarian Anda.</p>
            <a href="<?= BASE_URL ?>" class="btn btn-secondary" style="margin-top: 1rem;">Reset Filter</a>
        </div>
    <?php else: ?>
        <div class="game-grid">
            <?php foreach ($games as $game): ?>
                <a href="<?= BASE_URL ?>game.php?slug=<?= e($game['slug']) ?>" class="game-card">
                    <!-- Dynamic game logo or fallback emoji card -->
                    <div style="position: relative;">
                        <?php 
                        $image_path = 'assets/images/' . $game['image'];
                        if (!empty($game['image']) && file_exists(__DIR__ . '/' . $image_path)): 
                        ?>
                            <img src="<?= BASE_URL . $image_path ?>" alt="<?= e($game['name']) ?>" style="width: 100%; height: 180px; object-fit: cover; border-bottom: 1px solid var(--card-border);">
                        <?php else: ?>
                            <div style="background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); width:100%; height:180px; display:flex; align-items:center; justify-content:center; flex-direction:column; border-bottom:1px solid var(--card-border);">
                                <span style="font-size: 3rem;">🎮</span>
                                <span style="margin-top:0.5rem; font-size: 0.75rem; color: var(--secondary); font-weight:700; text-transform: uppercase;"><?= e($game['category_name']) ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="game-card-body">
                        <h3 class="game-card-title"><?= e($game['name']) ?></h3>
                        <p style="font-size:0.8rem; color: var(--text-muted); margin-bottom: 0.75rem; text-overflow: ellipsis; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; height: 2.5rem;"><?= e($game['description']) ?></p>
                        <span class="btn btn-secondary" style="font-size: 0.8rem; width: 100%; padding: 0.4rem 0.8rem;">Top Up Sekarang</span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<!-- Promo & Info Banner Section -->
<section class="container" style="margin-bottom: 4rem;">
    <div class="glass" style="background: linear-gradient(135deg, rgba(108, 59, 255, 0.1), rgba(0, 212, 255, 0.1)); border: 1px solid var(--primary); padding: 3rem; border-radius: 20px; display: flex; justify-content: space-between; align-items: center; gap: 2rem; flex-wrap: wrap;">
        <div style="max-width: 600px;">
            <span style="color: var(--accent); font-weight: 700; text-transform: uppercase; font-size: 0.85rem; letter-spacing: 1px;">Diskon & Promosi</span>
            <h2 style="font-size: 2rem; font-weight: 800; margin: 0.5rem 0 1rem 0;">Dapatkan Bonus Diamond Lebih Banyak!</h2>
            <p style="color: var(--text-muted);">Daftarkan akunmu sekarang dan lakukan transaksi pertama untuk mendapatkan kupon diskon hingga 15% untuk semua game.</p>
        </div>
        <div>
            <a href="<?= BASE_URL ?>auth/register.php" class="btn btn-primary" style="padding: 1rem 2rem; font-size: 1.1rem;">Daftar Akun Baru</a>
        </div>
    </div>
</section>

<!-- FAQ Section -->
<section class="container" style="margin-bottom: 4rem;">
    <h2 class="section-title">Pertanyaan yang Sering Diajukan (FAQ)</h2>
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
        <div class="glass" style="padding: 1.5rem;">
            <h4 style="font-weight: 600; color: var(--secondary); margin-bottom: 0.5rem;">Bagaimana cara top up game di GamingHouse?</h4>
            <p style="font-size: 0.9rem; color: var(--text-muted);">Pilih game yang diinginkan, masukkan User ID & Server ID Anda, pilih nominal diamond/UC, pilih metode pembayaran yang diinginkan, lalu selesaikan pembayaran. Pesanan Anda akan diproses otomatis.</p>
        </div>
        <div class="glass" style="padding: 1.5rem;">
            <h4 style="font-weight: 600; color: var(--secondary); margin-bottom: 0.5rem;">Berapa lama proses pengisian diamond?</h4>
            <p style="font-size: 0.9rem; color: var(--text-muted);">Proses top up kami menggunakan sistem otomatis yang terhubung langsung ke game server. Hanya butuh waktu 5-30 detik setelah pembayaran terverifikasi.</p>
        </div>
        <div class="glass" style="padding: 1.5rem;">
            <h4 style="font-weight: 600; color: var(--secondary); margin-bottom: 0.5rem;">Apakah metode pembayaran di sini aman?</h4>
            <p style="font-size: 0.9rem; color: var(--text-muted);">Ya, kami menggunakan Payment Gateway resmi Midtrans yang terenkripsi dan diawasi oleh Bank Indonesia. Anda bisa membayar lewat QRIS, E-wallet (GoPay, Dana, OVO, ShopeePay), dan Virtual Account Bank utama.</p>
        </div>
        <div class="glass" style="padding: 1.5rem;">
            <h4 style="font-weight: 600; color: var(--secondary); margin-bottom: 0.5rem;">Bagaimana melacak status transaksi saya?</h4>
            <p style="font-size: 0.9rem; color: var(--text-muted);">Anda bisa memasukkan nomor invoice pesanan Anda di menu "Lacak Transaksi" untuk mengetahui status pembayaran dan pengiriman top up game Anda.</p>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
