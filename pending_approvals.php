<?php
require_once '../backend/db_connect.php';

// Check if user is admin
if (!is_logged_in() || !is_admin()) {
    show_message('error', 'Access denied. Admin privileges required.');
    redirect('../login.php');
}

require_once '../backend/blog/blog_functions.php';

// Handle approval/rejection
if (isset($_GET['action']) && isset($_GET['id'])) {
    $blog_id = clean_input($_GET['id']);
    $action = clean_input($_GET['action']);
    
    // Get blog details for notification
    $blog = get_blog_by_id($blog_id);
    
    if ($blog) {
        // Update blog status
        $result = update_blog_status($blog_id, $action);
        
        if ($result['success']) {
            // Create notification for user
            $notification_message = '';
            if ($action == 'approved') {
                $notification_message = "Your blog \"{$blog['title']}\" has been approved and is now live!";
            } elseif ($action == 'rejected') {
                $notification_message = "Your blog \"{$blog['title']}\" has been rejected. Please review the guidelines and try again.";
            }
            
            $notification_sql = "INSERT INTO notifications (user_id, message, status) VALUES (?, ?, 'unread')";
            $notification_stmt = $conn->prepare($notification_sql);
            $notification_stmt->bind_param("is", $blog['user_id'], $notification_message);
            $notification_stmt->execute();
            
            show_message('success', "Blog {$action} successfully!");
        } else {
            show_message('error', $result['error']);
        }
    }
    
    redirect('pending_approvals.php');
}

// Get pending blogs
$pending_blogs = get_all_blogs('pending');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pending Approvals - Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../css/interface.css" rel="stylesheet">
</head>
<body style="background-color: var(--light);">
    <!-- Modern Navigation -->
    <nav class="navbar-modern">
        <div class="nav-container">
            <a href="../home.php" class="nav-brand">
                <i class="fas fa-pen-fancy"></i>
                BlogHub <span class="badge bg-danger ms-2">Admin</span>
            </a>
            <ul class="nav-links">
                <li><a href="../home.php" class="nav-link">View Site</a></li>
                <li><a href="../backend/auth/logout.php" class="nav-link">Logout</a></li>
            </ul>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container-fluid py-4">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3">
                <div class="dashboard-sidebar">
                    <ul class="sidebar-menu">
                        <li>
                            <a href="dashboard.php">
                                <i class="fas fa-tachometer-alt"></i>Dashboard
                            </a>
                        </li>
                        <li>
                            <a href="manage_users.php">
                                <i class="fas fa-users"></i>Manage Users
                            </a>
                        </li>
                        <li>
                            <a href="manage_blogs.php">
                                <i class="fas fa-file-alt"></i>Manage Blogs
                            </a>
                        </li>
                        <li>
                            <a href="pending_approvals.php" class="active">
                                <i class="fas fa-clock"></i>Pending Approvals
                                <?php if (count($pending_blogs) > 0): ?>
                                    <span class="badge bg-warning ms-auto"><?php echo count($pending_blogs); ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <li>
                            <a href="manage_categories.php">
                                <i class="fas fa-tags"></i>Categories
                            </a>
                        </li>
                        <li>
                            <a href="notifications.php">
                                <i class="fas fa-bell"></i>Notifications
                            </a>
                        </li>
                        <li>
                            <a href="#">
                                <i class="fas fa-cog"></i>Settings
                            </a>
                        </li>
                        <li>
                            <a href="../index.php">
                                <i class="fas fa-home"></i>View Site
                            </a>
                        </li>
                        <li>
                            <a href="../backend/auth/logout.php">
                                <i class="fas fa-sign-out-alt"></i>Logout
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-md-9">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2><i class="fas fa-clock me-2"></i>Pending Approvals</h2>
                        <p class="text-muted">Review and moderate blog submissions</p>
                    </div>
                    <div>
                        <span class="badge bg-warning fs-6"><?php echo count($pending_blogs); ?> Pending</span>
                    </div>
                </div>

                <?php display_message(); ?>

                <?php if (empty($pending_blogs)): ?>
                    <div class="card">
                        <div class="card-body text-center py-5">
                            <i class="fas fa-check-circle fa-4x text-success mb-3"></i>
                            <h4>All Caught Up!</h4>
                            <p class="text-muted">No blogs are currently pending approval.</p>
                            <a href="dashboard.php" class="btn btn-primary">
                                <i class="fas fa-tachometer-alt me-2"></i>Back to Dashboard
                            </a>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="card">
                        <div class="card-header bg-white">
                            <h5 class="mb-0">Blogs Pending Approval</h5>
                        </div>
                        <div class="card-body">
                            <?php foreach ($pending_blogs as $blog): ?>
                                <div class="border rounded p-4 mb-4">
                                    <div class="row">
                                        <div class="col-md-8">
                                            <div class="d-flex align-items-start mb-3">
                                                <?php if ($blog['image']): ?>
                                                    <img src="../uploads/blogs/<?php echo htmlspecialchars($blog['image']); ?>" 
                                                         class="rounded me-3" width="100" height="70" 
                                                         style="object-fit: cover;" alt="Blog image">
                                                <?php else: ?>
                                                    <div class="bg-light rounded me-3 d-flex align-items-center justify-content-center" 
                                                         style="width: 100px; height: 70px;">
                                                        <i class="fas fa-image text-muted"></i>
                                                    </div>
                                                <?php endif; ?>
                                                <div class="flex-grow-1">
                                                    <h5 class="mb-1"><?php echo htmlspecialchars($blog['title']); ?></h5>
                                                    <p class="text-muted mb-2">
                                                        <i class="fas fa-user me-1"></i><?php echo htmlspecialchars($blog['full_name']); ?> (@<?php echo htmlspecialchars($blog['username']); ?>)
                                                        <span class="ms-3"><i class="fas fa-tag me-1"></i><?php echo htmlspecialchars($blog['category_name']); ?></span>
                                                        <span class="ms-3"><i class="fas fa-calendar me-1"></i><?php echo date('M j, Y H:i', strtotime($blog['created_at'])); ?></span>
                                                    </p>
                                                    <?php if ($blog['short_description']): ?>
                                                        <p class="mb-2"><?php echo htmlspecialchars($blog['short_description']); ?></p>
                                                    <?php endif; ?>
                                                    <?php if ($blog['tags']): ?>
                                                        <div class="mb-2">
                                                            <?php foreach (explode(',', $blog['tags']) as $tag): ?>
                                                                <span class="badge bg-secondary me-1"><?php echo trim(htmlspecialchars($tag)); ?></span>
                                                            <?php endforeach; ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            
                                            <!-- Content Preview -->
                                            <div class="bg-light p-3 rounded mb-3">
                                                <h6>Content Preview:</h6>
                                                <p class="mb-0">
                                                    <?php 
                                                    $content_preview = strip_tags($blog['content']);
                                                    echo substr($content_preview, 0, 300) . '...';
                                                    ?>
                                                </p>
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-4">
                                            <div class="d-grid gap-2">
                                                <button class="btn btn-outline-info" data-bs-toggle="modal" 
                                                        data-bs-target="#blogModal<?php echo $blog['id']; ?>">
                                                    <i class="fas fa-eye me-2"></i>View Full Blog
                                                </button>
                                                
                                                <a href="pending_approvals.php?action=approved&id=<?php echo $blog['id']; ?>" 
                                                   class="btn btn-success" 
                                                   onclick="return confirm('Approve this blog?')">
                                                    <i class="fas fa-check me-2"></i>Approve
                                                </a>
                                                
                                                <a href="pending_approvals.php?action=rejected&id=<?php echo $blog['id']; ?>" 
                                                   class="btn btn-danger" 
                                                   onclick="return confirm('Reject this blog?')">
                                                    <i class="fas fa-times me-2"></i>Reject
                                                </a>
                                                
                                                <a href="mailto:<?php echo htmlspecialchars($blog['email']); ?>" 
                                                   class="btn btn-outline-secondary">
                                                    <i class="fas fa-envelope me-2"></i>Contact Author
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Full Blog Modal -->
                                <div class="modal fade" id="blogModal<?php echo $blog['id']; ?>" tabindex="-1">
                                    <div class="modal-dialog modal-lg">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title"><?php echo htmlspecialchars($blog['title']); ?></h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <div class="mb-3">
                                                    <strong>Author:</strong> <?php echo htmlspecialchars($blog['full_name']); ?> (@<?php echo htmlspecialchars($blog['username']); ?>)
                                                </div>
                                                <div class="mb-3">
                                                    <strong>Category:</strong> <?php echo htmlspecialchars($blog['category_name']); ?>
                                                </div>
                                                <div class="mb-3">
                                                    <strong>Tags:</strong> 
                                                    <?php 
                                                    if ($blog['tags']) {
                                                        foreach (explode(',', $blog['tags']) as $tag) {
                                                            echo '<span class="badge bg-secondary me-1">' . trim(htmlspecialchars($tag)) . '</span>';
                                                        }
                                                    } else {
                                                        echo 'None';
                                                    }
                                                    ?>
                                                </div>
                                                <div class="mb-3">
                                                    <strong>Content:</strong>
                                                    <div class="mt-2 p-3 border rounded">
                                                        <?php echo $blog['content']; ?>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                                <a href="pending_approvals.php?action=approved&id=<?php echo $blog['id']; ?>" 
                                                   class="btn btn-success">
                                                    <i class="fas fa-check me-2"></i>Approve
                                                </a>
                                                <a href="pending_approvals.php?action=rejected&id=<?php echo $blog['id']; ?>" 
                                                   class="btn btn-danger">
                                                    <i class="fas fa-times me-2"></i>Reject
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
