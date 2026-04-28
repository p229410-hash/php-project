<?php
// Ensure session is started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Require a user to be logged in with a specific role.
 * Redirects to the appropriate login page if not authenticated.
 */
function requireAuth($role = 'user') {
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
        redirectToLogin($role);
    }
    if ($_SESSION['role'] !== $role) {
        redirectToLogin($role);
    }
}

/**
 * Redirect to the correct login page based on role.
 */
function redirectToLogin($role) {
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
}

/**
 * Check if user is already logged in (to skip login page).
 */
function isLoggedIn($role = 'user') {
    return isset($_SESSION['user_id']) && isset($_SESSION['role']) && $_SESSION['role'] === $role;
}
