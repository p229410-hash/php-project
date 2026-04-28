<?php
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once __DIR__ . '/../includes/auth.php';
requireAuth('superadmin');
require_once __DIR__ . '/../config/db.php';

$success = '';
$error   = '';

// Handle password reset
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
    $userId = intval($_POST['user_id'] ?? 0);

    if ($userId > 0) {
        try {
            // Generate a random new password and hash it
            $newPassword = bin2hex(random_bytes(5)); // e.g. "a3f9b12c10"
            $hashed      = password_hash($newPassword, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hashed, $userId]);

            $success = "Password reset successfully. New password: <strong>" . htmlspecialchars($newPassword) . "</strong>";
        } catch (PDOException $e) {
            error_log("Password reset error: " . $e->getMessage());
            $error = "Could not reset password.";
        }
    }
}

// Handle delete user
if (isset($_GET['delete'])) {
    $userId = intval($_GET['delete']);
    if ($userId > 0) {
        try {
            // Delete user's requests first (FK safety), then the user
            $pdo->prepare("DELETE FROM book_requests WHERE user_id = ?")->execute([$userId]);
            $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$userId]);
            $success = "User account removed.";
        } catch (PDOException $e) {
            error_log("Delete user error: " . $e->getMessage());
            $error = "Could not delete user.";
        }
    }
}

// Fetch all users with request count
$users = [];
try {
    $users = $pdo->query(
        "SELECT u.id, u.username, u.email, u.created_at,
                COUNT(br.id) AS request_count
         FROM users u
         LEFT JOIN book_requests br ON br.user_id = u.id
         GROUP BY u.id
         ORDER BY u.created_at DESC"
    )->fetchAll();
} catch (PDOException $e) {
    error_log("Fetch users error: " . $e->getMessage());
    $error = "Could not load users.";
}

$pageTitle = "Manage Users";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="navbar">
    <span class="brand">📚 Super Admin Panel</span>
    <div class="nav-links">
        <a href="dashboard.php">Dashboard</a>
        <a href="manage_requests.php">Requests</a>
        <a href="manage_admins.php">Admins</a>
        <a href="../logout.php">Logout</a>
    </div>
</div>

<div class="container">

    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="card">
        <h2>All Registered Users</h2>

        <?php if (empty($users)): ?>
            <p style="color:#888;">No users found.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Requests</th>
                        <th>Joined</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $i => $user): ?>
                        <tr>
                            <td><?php echo $i + 1; ?></td>
                            <td><?php echo htmlspecialchars($user['username']); ?></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td><?php echo $user['request_count']; ?></td>
                            <td><?php echo date('d M Y', strtotime($user['created_at'])); ?></td>
                            <td style="display:flex; gap:8px; align-items:center;">
                                <!-- Reset Password -->
                                <form method="POST" action="" style="display:inline;">
                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                    <button type="submit" name="reset_password"
                                            class="btn btn-warning btn-sm"
                                            onclick="return confirm('Reset password for <?php echo htmlspecialchars($user['username']); ?>?')">
                                        Reset Password
                                    </button>
                                </form>
                                <!-- Delete User -->
                                <a href="?delete=<?php echo $user['id']; ?>"
                                   class="btn btn-danger btn-sm"
                                   onclick="return confirm('Permanently delete this user and all their requests?')">
                                    Delete
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
