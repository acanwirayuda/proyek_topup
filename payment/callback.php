<?php
// payment/callback.php
require_once __DIR__ . '/../config/config.php';

// Accept only POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo "Method Not Allowed";
    exit;
}

// Get the raw POST body content
$raw_notification = file_get_contents('php://input');
$notification = json_decode($raw_notification, true);

if (!$notification) {
    http_response_code(400);
    echo "Invalid Payload";
    exit;
}

// Extract attributes from notification payload
$order_id = $notification['order_id'] ?? '';
$status_code = $notification['status_code'] ?? '';
$gross_amount = $notification['gross_amount'] ?? '';
$signature_key = $notification['signature_key'] ?? '';
$transaction_status = $notification['transaction_status'] ?? '';
$payment_type = $notification['payment_type'] ?? '';
$transaction_id_gateway = $notification['transaction_id'] ?? '';

// Verify Midtrans Signature Key using gateway helper class
require_once __DIR__ . '/midtrans.php';
$midtrans = new MidtransGateway();

if (!$midtrans->verifySignature($order_id, $status_code, $gross_amount, $signature_key)) {
    http_response_code(403);
    echo "Signature verification failed";
    exit;
}

try {
    // Begin DB transaction
    $pdo->beginTransaction();

    // Fetch transaction by invoice
    $stmt = $pdo->prepare("SELECT * FROM transactions WHERE invoice_number = ? LIMIT 1");
    $stmt->execute([$order_id]);
    $transaction = $stmt->fetch();

    if ($transaction) {
        $new_status = 'pending';
        $payment_status = 'pending';

        if ($transaction_status == 'capture') {
            if ($payment_type == 'credit_card') {
                if ($notification['fraud_status'] == 'accept') {
                    $new_status = 'completed';
                    $payment_status = 'success';
                } else {
                    $new_status = 'failed';
                    $payment_status = 'fraud';
                }
            }
        } elseif ($transaction_status == 'settlement') {
            $new_status = 'completed';
            $payment_status = 'success';
        } elseif ($transaction_status == 'pending') {
            $new_status = 'pending';
            $payment_status = 'pending';
        } elseif ($transaction_status == 'deny') {
            $new_status = 'failed';
            $payment_status = 'denied';
        } elseif ($transaction_status == 'expire') {
            $new_status = 'expired';
            $payment_status = 'expired';
        } elseif ($transaction_status == 'cancel') {
            $new_status = 'failed';
            $payment_status = 'cancelled';
        }

        // 1. Update status in transactions
        $stmt = $pdo->prepare("UPDATE transactions SET status = ? WHERE id = ?");
        $stmt->execute([$new_status, $transaction['id']]);

        // 2. Insert or update payments record
        // Check if payments record already exists
        $stmt = $pdo->prepare("SELECT id FROM payments WHERE transaction_id = ? LIMIT 1");
        $stmt->execute([$transaction['id']]);
        $existing_payment = $stmt->fetch();

        if ($existing_payment) {
            $stmt = $pdo->prepare("
                UPDATE payments 
                SET gateway_reference = ?, payment_method = ?, paid_amount = ?, payment_status = ?, paid_at = CURRENT_TIMESTAMP 
                WHERE transaction_id = ?
            ");
            $stmt->execute([$transaction_id_gateway, $payment_type, $gross_amount, $payment_status, $transaction['id']]);
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO payments (transaction_id, gateway_reference, payment_method, paid_amount, payment_status, paid_at) 
                VALUES (?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
            ");
            $stmt->execute([$transaction['id'], $transaction_id_gateway, $payment_type, $gross_amount, $payment_status]);
        }

        $pdo->commit();
        echo "OK - Callback processed and saved successfully";
    } else {
        $pdo->rollBack();
        http_response_code(404);
        echo "Invoice / Order ID not found";
    }
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo "Callback Database error: " . $e->getMessage();
}
?>
