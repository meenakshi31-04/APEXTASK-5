<?php
require 'config.php';

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}

// Get post ID from URL
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    die("Invalid post ID.");
}

try {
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

$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Basic CSRF token validation
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!isset($_SESSION['csrf_token']) || $csrf_token !== $_SESSION['csrf_token']) {
        $error = "Invalid form submission. Please try again.";
    } else {
        $title = trim($_POST['title']);
        $content = trim($_POST['content']);
        
        if (empty($title) || empty($content)) {
            $error = "Please fill in all fields.";
        } else {
            try {
                $stmt = $pdo->prepare("UPDATE posts SET title = ?, content = ? WHERE id = ?");
                $stmt->execute([$title, $content, $id]);
                
                // Log activity if function exists
                if (function_exists('logActivity')) {
                    logActivity('edit_post', "Edited post: $title");
                }
                
                header("Location: index.php");
                exit;
            } catch (PDOException $e) {
                error_log("Edit post error: " . $e->getMessage());
                $error = "Error updating post. Please try again.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Post - Blog Portal</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="header">
        <h1>Edit Post</h1>
        <div class="nav-buttons">
            <a href="index.php" class="btn btn-secondary">Back to Home</a>
            <a href="logout.php" class="btn">Logout (<?php echo htmlspecialchars($_SESSION['username']); ?>)</a>
        </div>
    </div>

    <div class="container">
        <div class="card">
            <?php if (isset($error)): ?>
                <div class="alert alert-error">
                    <p><?php echo htmlspecialchars($error); ?></p>
                </div>
            <?php endif; ?>
            
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                
                <div class="form-group">
                    <label for="title">Title:</label>
                    <input type="text" id="title" name="title" required 
                           value="<?php echo isset($_POST['title']) ? htmlspecialchars($_POST['title']) : htmlspecialchars($post['title']); ?>"
                           maxlength="255">
                </div>
                
                <div class="form-group">
                    <label for="content">Content:</label>
                    <textarea id="content" name="content" rows="10" required><?php echo isset($_POST['content']) ? htmlspecialchars($_POST['content']) : htmlspecialchars($post['content']); ?></textarea>
                </div>
                
                <div class="text-center">
                    <button type="submit" class="btn">Update Post</button>
                    <a href="index.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>