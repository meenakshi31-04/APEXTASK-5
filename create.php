<?php
require 'config.php';

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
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
        $user_id = $_SESSION['user_id'];

        if (empty($title) || empty($content)) {
            $error = "Please fill in all fields.";
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO posts (title, content, user_id) VALUES (?, ?, ?)");
                $stmt->execute([$title, $content, $user_id]);
                
                // Log activity if function exists
                if (function_exists('logActivity')) {
                    logActivity('create_post', "Created post: $title");
                }
                
                header("Location: index.php");
                exit;
            } catch (PDOException $e) {
                error_log("Create post error: " . $e->getMessage());
                $error = "Error creating post. Please try again.";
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
    <title>Create Post - Blog Portal</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="header">
        <h1>Create New Post</h1>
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
                           value="<?php echo isset($_POST['title']) ? htmlspecialchars($_POST['title']) : ''; ?>"
                           maxlength="255">
                </div>
                
                <div class="form-group">
                    <label for="content">Content:</label>
                    <textarea id="content" name="content" rows="10" required
                              placeholder="Write your post content here..."><?php echo isset($_POST['content']) ? htmlspecialchars($_POST['content']) : ''; ?></textarea>
                </div>
                
                <div class="text-center">
                    <button type="submit" class="btn">Create Post</button>
                    <a href="index.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>