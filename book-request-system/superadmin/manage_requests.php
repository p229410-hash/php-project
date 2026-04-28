<?php
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once __DIR__ . '/../includes/auth.php';
requireAuth('superadmin');
require_once __DIR__ . '/../config/db.php';

$success = '';
$error   = '';

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $reqId  = intval($_POST['request_id'] ?? 0);
    $status = $_POST['status'] ?? '';
    $allowed = ['pending', 'in_progress', 'completed'];

    if ($reqId > 0 && in_array($status, $allowed)) {
        try {
            // Update status and set notified flag so user sees notification
            $stmt = $pdo->prepare("UPDATE book_requests SET status = ?, notified = 1 WHERE id = ?");
            $stmt->execute([$status, $reqId]);
            $success = "Request status updated.";
        } catch (PDOException $e) {
            error_log("Update status error: " . $e->getMessage());
            $error = "Could not update status.";
        }
    }
}

// Handle delete request
if (isset($_GET['delete'])) {
    $reqId = intval($_GET['delete']);
    if ($reqId > 0) {
        try {
            $pdo->prepare("DELETE FROM book_requests WHERE id = ?")->execute([$reqId]);
            $success = "Request deleted.";
        } catch (PDOException $e) {
            error_log("Delete request error: " . $e->getMessage());
            $error = "Could not delete request.";
        }
    }
}

// Fetch all requests with username
$requests = [];
try {
    $requests = $pdo->query(
        "SELECT br.id, br.book_title, br.category, br.status, br.created_at, u.username
         FROM book_requests br
         JOIN users u ON u.id = br.user_id
         ORDER BY br.created_at DESC"
    )->fetchAll();
} catch (PDOException $e) {
    error_log("Fetch requests error: " . $e->getMessage());
    $error = "Could not load requests.";
}

$pageTitle = "Manage Requests";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="navbar">
    <span class="brand">📚 Super Admin Panel</span>
    <div class="nav-links">
        <a href="dashboard.php">Dashboard</a>
        <a href="manage_users.php">Users</a>
        <a href="manage_admins.php">Admins</a>
        <a href="../logout.php">Logout</a>
    </div>
</div>

<div class="container">

    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="card">
        <h2>All Book Requests</h2>

        <?php if (empty($requests)): ?>
            <p style="color:#888;">No requests found.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>User</th>
                        <th>Book Title</th>
                        <th>Category</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($requests as $i => $req): ?>
                        <tr>
                            <td><?php echo $i + 1; ?></td>
                            <td><?php echo htmlspecialchars($req['username']); ?></td>
                            <td><?php echo htmlspecialchars($req['book_title']); ?></td>
                            <td><?php echo htmlspecialchars($req['category']); ?></td>
                            <td>
                                <!-- Inline status update form -->
                                <form method="POST" action="" style="display:inline;">
                                    <input type="hidden" name="request_id" value="<?php echo $req['id']; ?>">
                                    <input type="hidden" name="update_status" value="1">
                                    <select name="status" onchange="this.form.submit()" style="padding:4px 8px; border-radius:4px; border:1px solid #ddd;">
                                        <option value="pending"     <?php echo $req['status']==='pending'     ? 'selected':'' ?>>Pending</option>
                                        <option value="in_progress" <?php echo $req['status']==='in_progress' ? 'selected':'' ?>>In Progress</option>
                                        <option value="completed"   <?php echo $req['status']==='completed'   ? 'selected':'' ?>>Completed</option>
                                    </select>
                                </form>
                            </td>
                            <td><?php echo date('d M Y', strtotime($req['created_at'])); ?></td>
                            <td>
                                <a href="?delete=<?php echo $req['id']; ?>"
                                   class="btn btn-danger btn-sm"
                                   onclick="return confirm('Delete this request?')">Delete</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
