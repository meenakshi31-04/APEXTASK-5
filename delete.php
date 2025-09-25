<?php
require 'config.php';

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    die("Invalid request method.");
}

if (!isset($_SESSION['username'])) {
    die("Access denied. Please log in.");
}

// Basic CSRF token validation
$csrf_token = $_POST['csrf_token'] ?? '';
if (!isset($_SESSION['csrf_token']) || $csrf_token !== $_SESSION['csrf_token']) {
    die("Invalid form submission.");
}

// Get post ID
$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

if ($id <= 0) {
    die("Invalid post ID.");
}

try {
    // Get post details
    $stmt = $pdo->prepare("SELECT * FROM posts WHERE id = ?");
    $stmt->execute([$id]);
    $post = $stmt->fetch();
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

if (!$post) {
    die("Post not found.");
}

// Check permissions
if ($_SESSION['role'] !== 'admin' && $post['user_id'] != $_SESSION['user_id']) {
    die("Access denied.");
}

// Delete the post
try {
    $del = $pdo->prepare("DELETE FROM posts WHERE id = ?");
    $del->execute([$id]);
    
    // Log activity if function exists
    if (function_exists('logActivity')) {
        logActivity('delete_post', "Deleted post: " . $post['title']);
    }
    
    header("Location: index.php");
    exit;
} catch (PDOException $e) {
    die("Error deleting post: " . $e->getMessage());
}
?>