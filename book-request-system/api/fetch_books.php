<?php
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once __DIR__ . '/../includes/auth.php';

// Must be POST from logged-in user
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Unauthorized request.']);
    exit;
}

require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json');

$userId   = $_SESSION['user_id'];
$category = trim($_POST['category'] ?? '');

// Map category name to API query
$queryMap = [
    'App Development'    => 'web+development',
    'Mobile Development' => 'mobile+development',
    'AI'                 => 'artificial+intelligence',
];

if (!array_key_exists($category, $queryMap)) {
    echo json_encode(['error' => 'Invalid category selected.']);
    exit;
}

// Rate limit: max 5 API calls per user per 24 hours
try {
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) as cnt FROM api_calls
         WHERE user_id = ? AND called_at > NOW() - INTERVAL 24 HOUR"
    );
    $stmt->execute([$userId]);
    $row = $stmt->fetch();

    if ($row['cnt'] >= 5) {
        // Still return books already in DB for this category
        $books = getBooksFromDB($pdo, $category);
        if (!empty($books)) {
            echo json_encode(['books' => $books]);
        } else {
            echo json_encode(['error' => 'API rate limit reached (5 per 24h). No books cached for this category.']);
        }
        exit;
    }
} catch (PDOException $e) {
    error_log("Rate limit check error: " . $e->getMessage());
}

// Call Google Books API
$query   = $queryMap[$category];
$apiUrl  = "https://www.googleapis.com/books/v1/volumes?q={$query}&maxResults=10";

$context = stream_context_create(['http' => ['timeout' => 10]]);
$response = @file_get_contents($apiUrl, false, $context);

if ($response === false) {
    // Fallback: return books already in DB
    $books = getBooksFromDB($pdo, $category);
    if (!empty($books)) {
        echo json_encode(['books' => $books]);
    } else {
        echo json_encode(['error' => 'Could not reach Google Books API. Please try again later.']);
    }
    exit;
}

$data  = json_decode($response, true);
$items = $data['items'] ?? [];

if (empty($items)) {
    echo json_encode(['error' => 'No books found for this category.']);
    exit;
}

// Log this API call
try {
    $pdo->prepare("INSERT INTO api_calls (user_id) VALUES (?)")->execute([$userId]);
} catch (PDOException $e) {
    error_log("API call log error: " . $e->getMessage());
}

// Insert books into DB (silently, skip duplicates)
$insertedTitles = [];
foreach ($items as $item) {
    $title  = $item['volumeInfo']['title']   ?? '';
    $author = implode(', ', $item['volumeInfo']['authors'] ?? ['Unknown']);

    if (empty($title)) continue;

    try {
        $check = $pdo->prepare("SELECT id FROM books WHERE title = ? AND category = ?");
        $check->execute([$title, $category]);
        if (!$check->fetch()) {
            $ins = $pdo->prepare("INSERT INTO books (title, author, category) VALUES (?, ?, ?)");
            $ins->execute([$title, $author, $category]);
        }
        $insertedTitles[] = $title;
    } catch (PDOException $e) {
        error_log("Book insert error: " . $e->getMessage());
    }
}

echo json_encode(['books' => $insertedTitles]);

// Helper: fetch cached books from DB for a category
function getBooksFromDB(PDO $pdo, string $category): array {
    try {
        $stmt = $pdo->prepare("SELECT title FROM books WHERE category = ?");
        $stmt->execute([$category]);
        return array_column($stmt->fetchAll(), 'title');
    } catch (PDOException $e) {
        error_log("getBooksFromDB error: " . $e->getMessage());
        return [];
    }
}
