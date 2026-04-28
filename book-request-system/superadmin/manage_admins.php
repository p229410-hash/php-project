<?php
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once __DIR__ . '/../includes/auth.php';
requireAuth('superadmin');
require_once __DIR__ . '/../config/db.php';

$success = '';
$error   = '';

// Handle add new admin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_admin'])) {
    $newUsername = trim($_POST['new_username'] ?? '');
    $newPassword = $_POST['new_password']      ?? '';

    if (empty($newUsername) || empty($newPassword)) {
        $error = "Username and password are required.";
    } elseif (strlen($newPassword) < 6) {
        $error = "Password must be at least 6 characters.";
    } else {
        try {
            // Check if username already exists in admins table
            $check = $pdo->prepare("SELECT id FROM admins WHERE username = ?");
            $check->execute([$newUsername]);
            if ($check->fetch()) {
                $error = "Admin username already exists.";
            } else {
                $hashed = password_hash($newPassword, PASSWORD_DEFAULT);
                $stmt   = $pdo->prepare("INSERT INTO admins (username, password, is_superadmin) VALUES (?, ?, 0)");
                $stmt->execute([$newUsername, $hashed]);
                $success = "Admin \"" . htmlspecialchars($newUsername) . "\" added successfully.";
            }
        } catch (PDOException $e) {
            error_log("Add admin error: " . $e->getMessage());
            $error = "Could not add admin.";
        }
    }
}

// Handle delete admin (cannot delete super admins)
if (isset($_GET['delete'])) {
    $adminId = intval($_GET['delete']);
    if ($adminId > 0) {
        try {
            $check = $pdo->prepare("SELECT is_superadmin FROM admins WHERE id = ?");
            $check->execute([$adminId]);
            $row = $check->fetch();

            if (!$row) {
                $error = "Admin not found.";
            } elseif ($row['is_superadmin'] == 1) {
                $error = "Super Admin cannot be deleted.";
            } else {
                $pdo->prepare("DELETE FROM admins WHERE id = ?")->execute([$adminId]);
                $success = "Admin deleted.";
            }
        } catch (PDOException $e) {
            error_log("Delete admin error: " . $e->getMessage());
            $error = "Could not delete admin.";
        }
    }
}

// Fetch all admins
$admins = [];
try {
    $admins = $pdo->query(
        "SELECT id, username, is_superadmin, created_at FROM admins ORDER BY created_at DESC"
    )->fetchAll();
} catch (PDOException $e) {
    error_log("Fetch admins error: " . $e->getMessage());
    $error = "Could not load admins.";
}

$pageTitle = "Manage Admins";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="navbar">
    <span class="brand">📚 Super Admin Panel</span>
    <div class="nav-links">
        <a href="dashboard.php">Dashboard</a>
        <a href="manage_requests.php">Requests</a>
        <a href="manage_users.php">Users</a>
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

    <!-- Add New Admin Form -->
    <div class="card">
        <h2>Add New Admin</h2>
        <form method="POST" action="" style="display:flex; gap:16px; align-items:flex-end; flex-wrap:wrap;">
            <div class="form-group" style="margin-bottom:0; flex:1; min-width:180px;">
                <label>Username</label>
                <input type="text" name="new_username" placeholder="Admin username" required>
            </div>
            <div class="form-group" style="margin-bottom:0; flex:1; min-width:180px;">
                <label>Password</label>
                <input type="password" name="new_password" placeholder="Min. 6 characters" required>
            </div>
            <div>
                <button type="submit" name="add_admin" class="btn btn-success">Add Admin</button>
            </div>
        </form>
    </div>

    <!-- Admin List -->
    <div class="card">
        <h2>All Admins</h2>

        <?php if (empty($admins)): ?>
            <p style="color:#888;">No admins found.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Username</th>
                        <th>Role</th>
                        <th>Created</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($admins as $i => $admin): ?>
                        <tr>
                            <td><?php echo $i + 1; ?></td>
                            <td><?php echo htmlspecialchars($admin['username']); ?></td>
                            <td>
                                <?php if ($admin['is_superadmin']): ?>
                                    <span class="badge badge-completed">Super Admin</span>
                                <?php else: ?>
                                    <span class="badge badge-pending">Admin</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo date('d M Y', strtotime($admin['created_at'])); ?></td>
                            <td>
                                <?php if (!$admin['is_superadmin']): ?>
                                    <a href="?delete=<?php echo $admin['id']; ?>"
                                       class="btn btn-danger btn-sm"
                                       onclick="return confirm('Delete admin <?php echo htmlspecialchars($admin['username']); ?>?')">
                                        Delete
                                    </a>
                                <?php else: ?>
                                    <span style="color:#aaa; font-size:13px;">Protected</span>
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
