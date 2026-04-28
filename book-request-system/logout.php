<?php
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Remember role before destroying session so we redirect to correct login
$role = $_SESSION['role'] ?? 'user';

// Completely destroy the session
$_SESSION = [];
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}
session_destroy();

// Redirect to the appropriate login page
switch ($role) {
    case 'admin':
        header("Location: /admin/login.php");
        break;
    case 'superadmin':
        header("Location: /superadmin/login.php");
        break;
    default:
        header("Location: /user/login.php");
        break;
}
exit;
