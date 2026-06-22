<?php
// admin/get_new_orders.php
require_once __DIR__ . '/../config/config.php';

header('Content-Type: application/json');

// Ensure caller is logged in admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized access']);
    exit;
}

$since = intval($_GET['since'] ?? 0);
if ($since <= 0) {
    // If no since timestamp is provided, default to check transactions in the last 15 seconds
    $since = time() - 15;
}

try {
    // Query transactions since timestamp
    $stmt = $pdo->prepare("
        SELECT t.invoice_number, t.amount, t.game_user_id, t.status, g.name as game_name, p.name as product_name, UNIX_TIMESTAMP(t.created_at) as created_time
        FROM transactions t
        JOIN games g ON t.game_id = g.id
        JOIN products p ON t.product_id = p.id
        WHERE UNIX_TIMESTAMP(t.created_at) > ?
        ORDER BY t.created_at ASC
    ");
    $stmt->execute([$since]);
    $new_transactions = $stmt->fetchAll();

    echo json_encode([
        'status' => 'success',
        'timestamp' => time(),
        'orders' => $new_transactions
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}
?>
