<?php
require 'config.php';

// Get current page for pagination
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * POSTS_PER_PAGE;

try {
    // Get posts with user information
    $stmt = $pdo->prepare("
        SELECT p.*, u.username 
        FROM posts p 
        JOIN users u ON p.user_id = u.id 
        ORDER BY p.created_at DESC 
        LIMIT ? OFFSET ?
    ");
    $stmt->bindValue(1, POSTS_PER_PAGE, PDO::PARAM_INT);
    $stmt->bindValue(2, $offset, PDO::PARAM_INT);
    $stmt->execute();
    $posts = $stmt->fetchAll();
    
    // Get total posts count for pagination
    $totalStmt = $pdo->query("SELECT COUNT(*) FROM posts");
    $totalPosts = $totalStmt->fetchColumn();
    $totalPages = ceil($totalPosts / POSTS_PER_PAGE);
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $posts = [];
    $totalPages = 1;
}

// Check for registration success message
$registered = isset($_GET['registered']) ? true : false;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blog Portal - Home</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="header">
        <h1>Blog Portal</h1>
        <div class="nav-buttons">
            <?php if (isset($_SESSION['username'])): ?>
                <a href="create.php" class="btn">Create Post</a>
                <a href="logout.php" class="btn btn-secondary">Logout (<?php echo sanitizeOutput($_SESSION['username']); ?>)</a>
            <?php else: ?>
                <a href="login.php" class="btn">Login</a>
                <a href="register.php" class="btn btn-secondary">Register</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="container">
        <?php if ($registered): ?>
            <div class="alert alert-success">
                <p>Registration successful! Please login with your credentials.</p>
            </div>
        <?php endif; ?>
        
        <?php if (empty($posts)): ?>
            <div class="card">
                <h2>Welcome to Blog Portal</h2>
                <p>No posts yet. Be the first to create one!</p>
                <?php if (!isset($_SESSION['username'])): ?>
                    <p><a href="register.php">Register</a> or <a href="login.php">login</a> to create posts.</p>
                <?php else: ?>
                    <p><a href="create.php" class="btn">Create Your First Post</a></p>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <?php foreach ($posts as $post): ?>
                <div class="card post-card">
                    <h2><?php echo sanitizeOutput($post['title']); ?></h2>
                    <p class="post-meta">
                        By <strong><?php echo sanitizeOutput($post['username']); ?></strong> 
                        on <?php echo date('F j, Y \a\t g:i A', strtotime($post['created_at'])); ?>
                    </p>
                    <div class="post-content">
                        <?php echo nl2br(sanitizeOutput($post['content'])); ?>
                    </div>
                    
                    <?php if (isset($_SESSION['user_id']) && (isAdmin() || $post['user_id'] == $_SESSION['user_id'])): ?>
                        <div class="post-actions">
                            <a href="edit.php?id=<?php echo $post['id']; ?>" class="btn btn-small">Edit</a>
                            <form action="delete.php" method="post" style="display: inline;">
                                <input type="hidden" name="id" value="<?php echo $post['id']; ?>">
                                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                <button type="submit" class="btn btn-small btn-danger" onclick="return confirm('Are you sure you want to delete this post?')">Delete</button>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>

            <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?php echo $page - 1; ?>" class="btn btn-small">Previous</a>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <a href="?page=<?php echo $i; ?>" class="<?php echo $i == $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
                    <?php endfor; ?>
                    
                    <?php if ($page < $totalPages): ?>
                        <a href="?page=<?php echo $page + 1; ?>" class="btn btn-small">Next</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</body>
</html>