<?php
require_once 'backend/db_connect.php';
require_once 'backend/blog/blog_functions.php';

// Check if blog ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    show_message('error', 'Blog not found');
    redirect('index.php');
}

$blog_id = clean_input($_GET['id']);
$blog = get_blog_by_id($blog_id);

if (!$blog) {
    show_message('error', 'Blog not found');
    redirect('index.php');
}

// Check if blog is published or user is the author
if ($blog['status'] != 'published' && (!is_logged_in() || get_user_id() != $blog['user_id'])) {
    show_message('error', 'This blog is not available for viewing');
    redirect('index.php');
}

// Increment views
increment_views($blog_id);

// Get comments
$comments_sql = "SELECT c.*, u.username, u.profile_image 
                 FROM comments c 
                 JOIN users u ON c.user_id = u.id 
                 WHERE c.blog_id = $blog_id 
                 ORDER BY c.created_at DESC";
$comments_result = $conn->query($comments_sql);
$comments = [];
if ($comments_result) {
    while ($row = $comments_result->fetch_assoc()) {
        $comments[] = $row;
    }
}

// Get like count and user's like status
$like_count = 0;
$user_liked = false;

$like_sql = "SELECT COUNT(*) as count FROM likes WHERE blog_id = $blog_id";
$like_result = $conn->query($like_sql);
if ($like_result) {
    $like_count = $like_result->fetch_assoc()['count'];
}

if (is_logged_in()) {
    $user_id = get_user_id();
    $user_like_sql = "SELECT COUNT(*) as count FROM likes WHERE blog_id = $blog_id AND user_id = $user_id";
    $user_like_result = $conn->query($user_like_sql);
    if ($user_like_result) {
        $user_liked = $user_like_result->fetch_assoc()['count'] > 0;
    }
}

// Handle comment submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['comment'])) {
    if (!is_logged_in()) {
        show_message('error', 'Please login to comment');
        redirect('login.php');
    }
    
    $user_id = get_user_id();
    $comment_text = clean_input($_POST['comment_text']);
    
    if (empty($comment_text)) {
        show_message('error', 'Comment cannot be empty');
    } else {
        $comment_sql = "INSERT INTO comments (blog_id, user_id, comment_text) VALUES (?, ?, ?)";
        $comment_stmt = $conn->prepare($comment_sql);
        $comment_stmt->bind_param("iis", $blog_id, $user_id, $comment_text);
        
        if ($comment_stmt->execute()) {
            show_message('success', 'Comment added successfully!');
            redirect("blog.php?id=$blog_id");
        } else {
            show_message('error', 'Failed to add comment');
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($blog['title']); ?> - The BlogHub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="css/interface.css" rel="stylesheet">
</head>
<body style="background-color: var(--light);">
    <!-- Modern Navigation -->
    <nav class="navbar-modern">
        <div class="nav-container">
            <a href="home.php" class="nav-brand">
                <i class="fas fa-pen-fancy"></i>
                BlogHub
            </a>
            <ul class="nav-links">
                <?php if (is_logged_in()): ?>
                    <?php if (is_admin()): ?>
                        <li><a href="admin/dashboard.php" class="nav-link">Admin</a></li>
                    <?php else: ?>
                        <li><a href="dashboard.php" class="nav-link">Dashboard</a></li>
                    <?php endif; ?>
                    <li><a href="backend/auth/logout.php" class="nav-link">Logout</a></li>
                <?php else: ?>
                    <li><a href="login.php" class="nav-link">Login</a></li>
                    <li><a href="register.php" class="nav-link">Register</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>

    <!-- Blog Content -->
    <div class="container py-4">
        <?php display_message(); ?>

        <div class="row">
            <div class="col-lg-8">
                <!-- Blog Header -->
                <div class="card mb-4">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div>
                                <span class="badge bg-primary mb-2"><?php echo htmlspecialchars($blog['category_name']); ?></span>
                                <?php if ($blog['status'] != 'approved'): ?>
                                    <span class="status-badge status-<?php echo $blog['status']; ?> ms-2">
                                        <?php echo ucfirst($blog['status']); ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                            <div class="text-end">
                                <?php if (is_logged_in() && get_user_id() == $blog['user_id']): ?>
                                    <div class="btn-group btn-group-sm">
                                        <a href="edit_blog.php?id=<?php echo $blog['id']; ?>" class="btn btn-outline-primary">
                                            <i class="fas fa-edit"></i> Edit
                                        </a>
                                        <button onclick="deleteBlog(<?php echo $blog['id']; ?>)" class="btn btn-outline-danger">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <h1 class="mb-3"><?php echo htmlspecialchars($blog['title']); ?></h1>
                        
                        <!-- Blog Meta -->
                        <div class="blog-meta mb-4">
                            <div class="d-flex align-items-center mb-2">
                                <img src="uploads/profile/<?php echo htmlspecialchars($blog['profile_image'] ?: 'default-profile.png'); ?>" 
                                     class="rounded-circle me-2" width="40" height="40" alt="Author">
                                <div>
                                    <strong><?php echo htmlspecialchars($blog['full_name']); ?></strong>
                                    <div class="text-muted small">
                                        @<?php echo htmlspecialchars($blog['username']); ?> • 
                                        <?php echo date('M j, Y', strtotime($blog['created_at'])); ?>
                                    </div>
                                </div>
                            </div>
                            
                            <?php if ($blog['tags']): ?>
                                <div class="mb-2">
                                    <?php foreach (explode(',', $blog['tags']) as $tag): ?>
                                        <span class="badge bg-secondary me-1"><?php echo trim(htmlspecialchars($tag)); ?></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="d-flex align-items-center text-muted">
                                <span class="me-3"><i class="fas fa-eye me-1"></i><?php echo $blog['views']; ?> views</span>
                                <span class="me-3"><i class="fas fa-heart me-1"></i><?php echo $like_count; ?> likes</span>
                                <span><i class="fas fa-comment me-1"></i><?php echo count($comments); ?> comments</span>
                            </div>
                        </div>

                        <!-- Blog Image -->
                        <?php if ($blog['image']): ?>
                            <div class="mb-4">
                                <img src="uploads/blogs/<?php echo htmlspecialchars($blog['image']); ?>" 
                                     class="img-fluid rounded" alt="<?php echo htmlspecialchars($blog['title']); ?>">
                            </div>
                        <?php endif; ?>

                        <!-- Blog Content -->
                        <div class="blog-content" style="white-space: pre-wrap;">
                            <?php echo $blog['content']; ?>
                        </div>

                        <!-- Like and Share -->
                        <div class="border-top pt-3 mt-4">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <?php if (is_logged_in()): ?>
                                        <button class="btn <?php echo $user_liked ? 'btn-danger' : 'btn-outline-danger'; ?> like-btn" 
                                                onclick="toggleLike(<?php echo $blog['id']; ?>)" id="likeBtn">
                                            <i class="fas fa-heart me-2"></i>
                                            <span id="likeCount"><?php echo $like_count; ?></span> Likes
                                        </button>
                                    <?php else: ?>
                                        <button class="btn btn-outline-danger" onclick="alert('Please login to like this blog')">
                                            <i class="fas fa-heart me-2"></i><?php echo $like_count; ?> Likes
                                        </button>
                                    <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Comments Section -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-comments me-2"></i>Comments (<?php echo count($comments); ?>)
                        </h5>
                    </div>
                    <div class="card-body">
                        <!-- Comment Form -->
                        <?php if (is_logged_in()): ?>
                            <form method="POST" action="" class="mb-4">
                                <div class="mb-3">
                                    <label for="comment_text" class="form-label">Add a Comment</label>
                                    <textarea class="form-control" id="comment_text" name="comment_text" 
                                              rows="3" placeholder="Share your thoughts..." required></textarea>
                                </div>
                                <button type="submit" name="comment" class="btn btn-primary">
                                    <i class="fas fa-paper-plane me-2"></i>Post Comment
                                </button>
                            </form>
                        <?php else: ?>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                Please <a href="login.php">login</a> to add a comment.
                            </div>
                        <?php endif; ?>

                        <!-- Comments List -->
                        <?php if (empty($comments)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-comments fa-3x text-muted mb-3"></i>
                                <p class="text-muted">No comments yet. Be the first to comment!</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($comments as $comment): ?>
                                <div class="comment-card">
                                    <div class="d-flex">
                                        <img src="uploads/profile/<?php echo htmlspecialchars($comment['profile_image'] ?: 'default-profile.png'); ?>" 
                                             class="rounded-circle me-3" width="50" height="50" style="object-fit: cover;" alt="User">
                                        <div class="flex-grow-1">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <div>
                                                    <h6 class="mb-1"><?php echo htmlspecialchars($comment['username']); ?></h6>
                                                    <small class="text-muted">
                                                        <?php echo date('M j, Y H:i', strtotime($comment['created_at'])); ?>
                                                    </small>
                                                </div>
                                                <?php if (is_logged_in() && (get_user_id() == $comment['user_id'] || is_admin())): ?>
                                                    <button class="btn btn-sm btn-outline-danger" 
                                                            onclick="deleteComment(<?php echo $comment['id']; ?>)">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                            <p class="mb-0 mt-2"><?php echo htmlspecialchars($comment['comment_text']); ?></p>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="col-lg-4">
                <div class="sticky-top" style="top: 2rem; z-index: 1020;">
                    <!-- Author Info -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h6 class="mb-0">About Author</h6>
                        </div>
                        <div class="card-body text-center">
                            <img src="uploads/profile/<?php echo htmlspecialchars($blog['profile_image'] ?: 'default-profile.png'); ?>" 
                                 class="rounded-circle mb-3" width="80" height="80" alt="Author">
                            <h6><?php echo htmlspecialchars($blog['full_name']); ?></h6>
                            <p class="text-muted">@<?php echo htmlspecialchars($blog['username']); ?></p>
                            <small class="text-muted">Member since <?php echo date('M Y', strtotime($blog['created_at'])); ?></small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-dark text-white mt-5 py-4">
        <div class="container text-center">
            <p>&copy; 2024 The BlogHub. All rights reserved.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleLike(blogId) {
            const likeBtn = document.getElementById('likeBtn');
            const likeCount = document.getElementById('likeCount');
            const isLiked = likeBtn.classList.contains('btn-danger');
            
            fetch('backend/blog/toggle_like.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'blog_id=' + blogId
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    if (data.liked) {
                        likeBtn.classList.remove('btn-outline-danger');
                        likeBtn.classList.add('btn-danger');
                        likeCount.textContent = data.like_count;
                    } else {
                        likeBtn.classList.remove('btn-danger');
                        likeBtn.classList.add('btn-outline-danger');
                        likeCount.textContent = data.like_count;
                    }
                }
            })
            .catch(error => {
                console.error('Error:', error);
            });
        }

        function deleteComment(commentId) {
            if (confirm('Are you sure you want to delete this comment?')) {
                window.location.href = 'backend/blog/delete_comment.php?id=' + commentId;
            }
        }

        function deleteBlog(blogId) {
            if (confirm('Are you sure you want to delete this blog? This action cannot be undone.')) {
                window.location.href = 'backend/blog/delete_blog.php?id=' + blogId;
            }
        }

        function shareBlog() {
            if (navigator.share) {
                navigator.share({
                    title: '<?php echo htmlspecialchars($blog['title']); ?>',
                    text: '<?php echo htmlspecialchars(substr(strip_tags($blog['content']), 0, 150)); ?>...',
                    url: window.location.href
                });
            } else {
                // Fallback: copy to clipboard
                navigator.clipboard.writeText(window.location.href);
                alert('Blog URL copied to clipboard!');
            }
        }
    </script>
</body>
</html>
