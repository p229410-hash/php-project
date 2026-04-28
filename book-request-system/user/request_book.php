<?php
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once __DIR__ . '/../includes/auth.php';
requireAuth('user');
require_once __DIR__ . '/../config/db.php';

$userId   = $_SESSION['user_id'];
$username = $_SESSION['username'];
$email    = $_SESSION['email'];

$error   = '';
$success = '';

// Handle book request form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_request'])) {
    $category  = trim($_POST['category']   ?? '');
    $bookTitle = trim($_POST['book_title'] ?? '');

    if (empty($category) || empty($bookTitle)) {
        $error = "Please select a category and book title.";
    } else {
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO book_requests (user_id, book_title, category, status, notified)
                 VALUES (?, ?, ?, 'pending', 0)"
            );
            $stmt->execute([$userId, $bookTitle, $category]);
            $success = "Your request for \"$bookTitle\" has been submitted!";
        } catch (PDOException $e) {
            error_log("Request insert error: " . $e->getMessage());
            $error = "Could not submit your request. Please try again.";
        }
    }
}

$pageTitle = "Request a Book";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="navbar">
    <span class="brand">📚 Book Request System</span>
    <div class="nav-links">
        <a href="dashboard.php">My Dashboard</a>
        <a href="../logout.php">Logout</a>
    </div>
</div>

<div class="container">

    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <div class="card">
        <h2>Request a Book</h2>
        <p style="color:#888; font-size:14px; margin-bottom:20px;">
            Select a category to load books, then fill in the form.
        </p>

        <!-- Category selection loads books via JS/fetch -->
        <div class="form-group">
            <label>Category</label>
            <select id="categorySelect">
                <option value="">-- Select Category --</option>
                <option value="App Development">App Development</option>
                <option value="Mobile Development">Mobile Development</option>
                <option value="AI">AI</option>
            </select>
        </div>

        <div id="loadingMsg" style="display:none; color:#666; font-size:14px; margin-bottom:12px;">
            ⏳ Loading books...
        </div>
        <div id="apiError" style="display:none;" class="alert alert-error"></div>

        <!-- The actual form -->
        <form method="POST" action="" id="requestForm" style="display:none;">
            <input type="hidden" name="submit_request" value="1">

            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" value="<?php echo htmlspecialchars($username); ?>" readonly>
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" value="<?php echo htmlspecialchars($email); ?>" readonly>
            </div>
            <div class="form-group">
                <label>Category</label>
                <input type="text" name="category" id="selectedCategory" readonly>
            </div>
            <div class="form-group">
                <label>Book Title</label>
                <select name="book_title" id="bookTitleSelect" required>
                    <option value="">-- Select a Book --</option>
                </select>
            </div>

            <button type="submit" class="btn btn-primary">Submit Request</button>
        </form>
    </div>
</div>

<script>
    const categorySelect  = document.getElementById('categorySelect');
    const bookTitleSelect = document.getElementById('bookTitleSelect');
    const requestForm     = document.getElementById('requestForm');
    const selectedCat     = document.getElementById('selectedCategory');
    const loadingMsg      = document.getElementById('loadingMsg');
    const apiError        = document.getElementById('apiError');

    categorySelect.addEventListener('change', function () {
        const category = this.value;
        if (!category) {
            requestForm.style.display = 'none';
            return;
        }

        // Reset state
        apiError.style.display  = 'none';
        loadingMsg.style.display = 'block';
        requestForm.style.display = 'none';
        bookTitleSelect.innerHTML = '<option value="">Loading...</option>';

        // Send FormData POST to PHP handler
        const formData = new FormData();
        formData.append('category', category);

        fetch('../api/fetch_books.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                loadingMsg.style.display = 'none';

                if (data.error) {
                    apiError.textContent    = data.error;
                    apiError.style.display  = 'block';
                    return;
                }

                // Populate book dropdown
                bookTitleSelect.innerHTML = '<option value="">-- Select a Book --</option>';
                data.books.forEach(title => {
                    const opt = document.createElement('option');
                    opt.value       = title;
                    opt.textContent = title;
                    bookTitleSelect.appendChild(opt);
                });

                selectedCat.value         = category;
                requestForm.style.display = 'block';
            })
            .catch(() => {
                loadingMsg.style.display = 'none';
                apiError.textContent    = 'Failed to load books. Please try again.';
                apiError.style.display  = 'block';
            });
    });
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
