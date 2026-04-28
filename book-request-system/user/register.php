<?php
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once __DIR__ . '/../includes/auth.php';

// Already logged in? Redirect to dashboard
if (isLoggedIn('user')) {
    header("Location: dashboard.php");
    exit;
}

require_once __DIR__ . '/../config/db.php';

$error   = '';
$success = '';

// Handle registration form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email']    ?? '');
    $password = $_POST['password']      ?? '';

    // Basic validation
    if (empty($username) || empty($email) || empty($password)) {
        $error = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } else {
        try {
            // Check if username or email already exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            if ($stmt->fetch()) {
                $error = "Username or email already taken.";
            } else {
                // Insert new user with hashed password
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
                $stmt->execute([$username, $email, $hashed]);
                $success = "Account created! You can now log in.";
            }
        } catch (PDOException $e) {
            error_log("Register error: " . $e->getMessage());
            $error = "Something went wrong. Please try again.";
        }
    }
}

$pageTitle = "Register";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="auth-wrapper">
    <div class="auth-box">
        <h2>Create Account</h2>
        <p>Join the Book Request System</p>

        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <div class="form-group">
            <label>Username</label>
            <input type="text" name="username" id="username" placeholder="Enter username" required>
        </div>
        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" id="email" placeholder="Enter email" required>
        </div>
        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password" id="password" placeholder="Min. 6 characters" required>
        </div>
        <button class="btn btn-primary" id="registerBtn">Register</button>

        <div class="switch-link">
            Already have an account? <a href="login.php">Log in</a>
        </div>
    </div>
</div>

<script>
    // Submit form via fetch to avoid page reload flash
    document.getElementById('registerBtn').addEventListener('click', function() {
        const form = document.createElement('form');
        form.method = 'POST';
        ['username','email','password'].forEach(id => {
            const input = document.createElement('input');
            input.name  = id;
            input.value = document.getElementById(id).value;
            form.appendChild(input);
        });
        document.body.appendChild(form);
        form.submit();
    });
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
