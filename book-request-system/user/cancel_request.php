<?php
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once __DIR__ . '/../includes/auth.php';
requireAuth('user');
require_once __DIR__ . '/../config/db.php';

$userId    = $_SESSION['user_id'];
$requestId = intval($_GET['id'] ?? 0);

if ($requestId > 0) {
    try {
        // Only allow cancelling pending requests that belong to this user
        $stmt = $pdo->prepare(
            "DELETE FROM book_requests
             WHERE id = ? AND user_id = ? AND status = 'pending'"
        );
        $stmt->execute([$requestId, $userId]);
    } catch (PDOException $e) {
        error_log("Cancel request error: " . $e->getMessage());
    }
}

header("Location: dashboard.php");
exit;
