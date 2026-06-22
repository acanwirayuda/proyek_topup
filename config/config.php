<?php
// config/config.php

// Start session if not started yet
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Base URL definition
define('BASE_URL', 'http://localhost/topup/');

// Database connection
require_once __DIR__ . '/database.php';

// Fetch settings from database
$site_name = "GamingHouse";
$midtrans_client_key = "";
$midtrans_server_key = "";
$midtrans_is_production = false;

try {
    $stmt = $pdo->query("SELECT * FROM settings LIMIT 1");
    $settings = $stmt->fetch();
    if ($settings) {
        $site_name = $settings['site_name'];
        $midtrans_client_key = $settings['midtrans_client_key'];
        $midtrans_server_key = $settings['midtrans_server_key'];
        $midtrans_is_production = (bool)$settings['midtrans_is_production'];
    }
} catch (PDOException $e) {
    // Silent fallback if table settings doesn't exist yet
}

define('SITE_NAME', $site_name);
define('MIDTRANS_CLIENT_KEY', $midtrans_client_key);
define('MIDTRANS_SERVER_KEY', $midtrans_server_key);
define('MIDTRANS_IS_PRODUCTION', $midtrans_is_production);

// General Helpers

/**
 * Format number to IDR Rupiah
 */
function format_rupiah($amount) {
    return 'Rp ' . number_format($amount, 0, ',', '.');
}

/**
 * Generate CSRF Token
 */
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF Token
 */
function verify_csrf_token($token) {
    if (!isset($_SESSION['csrf_token']) || $token !== $_SESSION['csrf_token']) {
        return false;
    }
    return true;
}

/**
 * Redirect utility
 */
function redirect($url) {
    header("Location: " . BASE_URL . $url);
    exit;
}

/**
 * Generate Invoice Number (e.g. GH-20260620-XXXXX)
 */
function generate_invoice() {
    return 'GH-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
}

/**
 * Helper to escape output (XSS Protection)
 */
function e($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}
?>
