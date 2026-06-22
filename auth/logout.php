<?php
// auth/logout.php
require_once __DIR__ . '/../config/config.php';

// Unset all session values
$_SESSION = [];

// Destroy session cookie if set
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy session
session_destroy();

// Start a fresh session to pass the success message
session_start();
$_SESSION['success'] = "Anda telah berhasil logout.";

header("Location: " . BASE_URL . "auth/login.php");
exit;
?>
