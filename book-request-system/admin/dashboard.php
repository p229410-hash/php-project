<?php
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once __DIR__ . '/../includes/auth.php';
requireAuth('admin');
require_once __DIR__ . '/../config/db.php';

// Fetch all stats
$stats = [
    'total_users'     => 0,
    'total_requests'  => 0,
    'in_progress'     => 0,
    'completed'       => 0,
];

try {
    $row = $pdo->query("SELECT COUNT(DISTINCT user_id) as cnt FROM book_requests")->fetch();
    $stats['total_users'] = $row['cnt'];

    $row = $pdo->query("SELECT COUNT(*) as cnt FROM book_requests")->fetch();
    $stats['total_requests'] = $row['cnt'];

    $row = $pdo->query("SELECT COUNT(*) as cnt FROM book_requests WHERE status = 'in_progress'")->fetch();
    $stats['in_progress'] = $row['cnt'];

    $row = $pdo->query("SELECT COUNT(*) as cnt FROM book_requests WHERE status = 'completed'")->fetch();
    $stats['completed'] = $row['cnt'];
} catch (PDOException $e) {
    error_log("Admin stats error: " . $e->getMessage());
}

$pageTitle = "Admin Dashboard";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="navbar">
    <span class="brand">📚 Admin Panel</span>
    <div class="nav-links">
        <span style="color:#aaa;">Hello, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
        <a href="../logout.php">Logout</a>
    </div>
</div>

<div class="container">

    <div class="card">
        <h2>Dashboard Overview</h2>
        <p style="color:#888; font-size:14px;">Read-only statistics for the Book Request System.</p>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-number"><?php echo $stats['total_users']; ?></div>
            <div class="stat-label">Total Unique Users</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo $stats['total_requests']; ?></div>
            <div class="stat-label">Total Book Requests</div>
        </div>
        <div class="stat-card">
            <div class="stat-number" style="color:#1e40af"><?php echo $stats['in_progress']; ?></div>
            <div class="stat-label">Requests In Progress</div>
        </div>
        <div class="stat-card">
            <div class="stat-number" style="color:#166534"><?php echo $stats['completed']; ?></div>
            <div class="stat-label">Completed Requests</div>
        </div>
    </div>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
