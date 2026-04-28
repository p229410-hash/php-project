<?php
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once __DIR__ . '/../includes/auth.php';
requireAuth('user');
require_once __DIR__ . '/../config/db.php';

$userId   = $_SESSION['user_id'];
$username = $_SESSION['username'];

// Fetch user's requests
$requests = [];
try {
    $stmt = $pdo->prepare(
        "SELECT id, book_title, category, status, created_at, notified
         FROM book_requests
         WHERE user_id = ?
         ORDER BY created_at DESC"
    );
    $stmt->execute([$userId]);
    $requests = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Dashboard fetch error: " . $e->getMessage());
}

// Collect notifications for status changes not yet seen
$notifications = [];
foreach ($requests as $req) {
    if ($req['notified'] == 1 && $req['status'] !== 'pending') {
        $label = $req['status'] === 'in_progress' ? 'In Progress' : 'Completed';
        $notifications[] = "Your request for \"" . htmlspecialchars($req['book_title']) . "\" is now $label.";

        // Mark as seen so notification only shows once
        try {
            $upd = $pdo->prepare("UPDATE book_requests SET notified = 0 WHERE id = ?");
            $upd->execute([$req['id']]);
        } catch (PDOException $e) {
            error_log("Notif update error: " . $e->getMessage());
        }
    }
}

$pageTitle = "My Dashboard";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="navbar">
    <span class="brand">📚 Book Request System</span>
    <div class="nav-links">
        <a href="request_book.php">Request a Book</a>
        <a href="../logout.php">Logout</a>
    </div>
</div>

<div class="container">

    <?php if (!empty($notifications)): ?>
        <?php foreach ($notifications as $note): ?>
            <div class="alert alert-info">🔔 <?php echo $note; ?></div>
        <?php endforeach; ?>
    <?php endif; ?>

    <div class="card">
        <h2>Hello, <?php echo htmlspecialchars($username); ?> 👋</h2>
        <p style="color:#666; font-size:14px;">Here are all your book requests.</p>
    </div>

    <div class="card">
        <h2>My Book Requests</h2>

        <?php if (empty($requests)): ?>
            <p style="color:#888; font-size:14px;">You haven't made any requests yet. <a href="request_book.php">Request a book</a>.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Book Title</th>
                        <th>Category</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($requests as $i => $req): ?>
                        <tr>
                            <td><?php echo $i + 1; ?></td>
                            <td><?php echo htmlspecialchars($req['book_title']); ?></td>
                            <td><?php echo htmlspecialchars($req['category']); ?></td>
                            <td>
                                <?php
                                $badgeClass = match($req['status']) {
                                    'in_progress' => 'badge-progress',
                                    'completed'   => 'badge-completed',
                                    default       => 'badge-pending',
                                };
                                $label = match($req['status']) {
                                    'in_progress' => 'In Progress',
                                    'completed'   => 'Completed',
                                    default       => 'Pending',
                                };
                                ?>
                                <span class="badge <?php echo $badgeClass; ?>"><?php echo $label; ?></span>
                            </td>
                            <td><?php echo date('d M Y', strtotime($req['created_at'])); ?></td>
                            <td>
                                <?php if ($req['status'] === 'pending'): ?>
                                    <a href="cancel_request.php?id=<?php echo $req['id']; ?>"
                                       class="btn btn-danger btn-sm"
                                       onclick="return confirm('Cancel this request?')">Cancel</a>
                                <?php else: ?>
                                    <span style="color:#aaa; font-size:13px;">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
