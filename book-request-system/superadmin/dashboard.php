<?php
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once __DIR__ . '/../includes/auth.php';
requireAuth('superadmin');

$pageTitle = "Super Admin Dashboard";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="navbar">
    <span class="brand">📚 Super Admin Panel</span>
    <div class="nav-links">
        <a href="manage_requests.php">Requests</a>
        <a href="manage_users.php">Users</a>
        <a href="manage_admins.php">Admins</a>
        <a href="../logout.php">Logout</a>
    </div>
</div>

<div class="container">
    <div class="card">
        <h2>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?> 🛡️</h2>
        <p style="color:#888; font-size:14px; margin-top:8px;">
            You have full control over the system. Use the navigation above to manage requests, users, and admins.
        </p>
    </div>

    <div class="stats-grid">
        <div class="stat-card" style="cursor:pointer;" onclick="location.href='manage_requests.php'">
            <div class="stat-number">📋</div>
            <div class="stat-label">Manage Requests</div>
        </div>
        <div class="stat-card" style="cursor:pointer;" onclick="location.href='manage_users.php'">
            <div class="stat-number">👤</div>
            <div class="stat-label">Manage Users</div>
        </div>
        <div class="stat-card" style="cursor:pointer;" onclick="location.href='manage_admins.php'">
            <div class="stat-number">🔑</div>
            <div class="stat-label">Manage Admins</div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
