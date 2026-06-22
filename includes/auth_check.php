<?php
// includes/auth_check.php
require_once __DIR__ . '/../config/config.php';

/**
 * Guard to ensure user is logged in
 */
function require_login() {
    if (!isset($_SESSION['user_id'])) {
        $_SESSION['error'] = "Silakan login terlebih dahulu untuk mengakses halaman tersebut.";
        redirect('auth/login.php');
    }
}

/**
 * Guard to ensure user has admin role
 */
function require_admin() {
    require_login();
    if ($_SESSION['user_role'] !== 'admin') {
        $_SESSION['error'] = "Akses ditolak. Halaman ini hanya untuk Administrator.";
        redirect('index.php');
    }
}

/**
 * Guard to redirect already logged in users away from login/register pages
 */
function redirect_if_logged_in() {
    if (isset($_SESSION['user_id'])) {
        if ($_SESSION['user_role'] === 'admin') {
            redirect('admin/dashboard.php');
        } else {
            redirect('user/dashboard.php');
        }
    }
}
?>
