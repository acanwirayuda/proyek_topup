<?php
// payment/midtrans.php
require_once __DIR__ . '/../config/config.php';

class MidtransGateway {
    private $server_key;
    private $is_production;
    private $api_url;

    public function __construct() {
        // Fetch keys from constants defined in config.php
        $this->server_key = MIDTRANS_SERVER_KEY ?: 'SB-Mid-server-yN7cUPbHly-7zFmBwB9Zc4_Q';
        $this->is_production = MIDTRANS_IS_PRODUCTION;
        $this->api_url = $this->is_production 
            ? 'https://app.midtrans.com/snap/v1/transactions' 
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
    }

    /**
     * Request a Snap payment redirect URL from Midtrans API
     */
    public function createTransaction($invoice, $amount, $product_name, $customer_name, $customer_email, $customer_phone) {
        $payload = [
            'transaction_details' => [
                'order_id' => $invoice,
                'gross_amount' => (int)$amount
            ],
            'item_details' => [
                [
                    'id' => 'prod-' . rand(100, 999),
                    'price' => (int)$amount,
                    'quantity' => 1,
                    'name' => $product_name
                ]
            ],
            'customer_details' => [
                'first_name' => $customer_name,
                'email' => $customer_email,
                'phone' => $customer_phone
            ]
        ];

        $ch = curl_init($this->api_url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Accept: application/json',
            'Authorization: Basic ' . base64_encode($this->server_key . ':')
        ]);

        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $result = json_decode($response, true);

        if ($http_code === 201 && isset($result['redirect_url'])) {
            return $result; // Returns full API response including token and redirect_url
        }

        return false;
    }

    /**
     * Verify Midtrans callback status signature
     */
    public function verifySignature($order_id, $status_code, $gross_amount, $incoming_signature) {
        $local_signature = hash('sha512', $order_id . $status_code . $gross_amount . $this->server_key);
        return $incoming_signature === $local_signature;
    }
}
?>
