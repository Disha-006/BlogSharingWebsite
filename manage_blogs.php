<?php
require_once '../backend/db_connect.php';

// Check if user is admin
if (!is_logged_in() || !is_admin()) {
    show_message('error', 'Access denied. Admin privileges required.');
    redirect('../login.php');
}

require_once '../backend/blog/blog_functions.php';

// Handle blog deletion
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $blog_id = clean_input($_GET['id']);
    $result = delete_blog($blog_id); // Admin can delete any blog
    
    if ($result['success']) {
        show_message('success', 'Blog deleted successfully');
    } else {
        show_message('error', $result['error']);
    }
    redirect('manage_blogs.php');
}

// Get filters
$status_filter = isset($_GET['status']) ? clean_input($_GET['status']) : '';
$search = isset($_GET['search']) ? clean_input($_GET['search']) : '';

// Get blogs
if ($status_filter || $search) {
    $blogs = [];
    $all_blogs = get_all_blogs();
    
    foreach ($all_blogs as $blog) {
        $match = true;
        
        if ($status_filter && $blog['status'] != $status_filter) {
            $match = false;
        }
        
        if ($search && !stripos($blog['title'], $search) && !stripos($blog['content'], $search) && 
            !stripos($blog['username'], $search)) {
            $match = false;
        }
        
        if ($match) {
            $blogs[] = $blog;
        }
    }
} else {
    $blogs = get_all_blogs();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Blogs - Admin Dashboard</title>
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
                            <a href="manage_blogs.php" class="active">
                                <i class="fas fa-file-alt"></i>Manage Blogs
                            </a>
                        </li>
                        <li>
                            <a href="pending_approvals.php">
                                <i class="fas fa-clock"></i>Pending Approvals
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
                        <h2><i class="fas fa-file-alt me-2"></i>Manage Blogs</h2>
                        <p class="text-muted">View and manage all blog posts</p>
                    </div>
                    <a href="dashboard.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                    </a>
                </div>

                <?php display_message(); ?>

                <!-- Filters -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" action="manage_blogs.php" class="row g-3">
                            <div class="col-md-4">
                                <input type="text" class="form-control" name="search" 
                                       placeholder="Search blogs..." value="<?php echo htmlspecialchars($search); ?>">
                            </div>
                            <div class="col-md-3">
                                <select class="form-select" name="status">
                                    <option value="">All Status</option>
                                    <option value="draft" <?php echo $status_filter == 'draft' ? 'selected' : ''; ?>>Draft</option>
                                    <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="approved" <?php echo $status_filter == 'approved' ? 'selected' : ''; ?>>Approved</option>
                                    <option value="rejected" <?php echo $status_filter == 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <button type="submit" class="btn btn-outline-primary w-100">
                                    <i class="fas fa-search me-2"></i>Filter
                                </button>
                            </div>
                            <div class="col-md-2">
                                <a href="manage_blogs.php" class="btn btn-outline-secondary w-100">
                                    <i class="fas fa-times me-2"></i>Clear
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Blogs Table -->
                <div class="card">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">
                            All Blogs
                            <span class="badge bg-primary ms-2"><?php echo count($blogs); ?></span>
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($blogs)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-file-alt fa-4x text-muted mb-3"></i>
                                <h4>No blogs found</h4>
                                <p class="text-muted">Try adjusting your filters or search terms.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Blog</th>
                                            <th>Author</th>
                                            <th>Category</th>
                                            <th>Status</th>
                                            <th>Views</th>
                                            <th>Created</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($blogs as $blog): ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <?php if ($blog['image']): ?>
                                                            <img src="../uploads/blogs/<?php echo htmlspecialchars($blog['image']); ?>" 
                                                                 class="rounded me-2" width="40" height="30" 
                                                                 style="object-fit: cover;" alt="Blog">
                                                        <?php endif; ?>
                                                        <div>
                                                            <a href="../blog.php?id=<?php echo $blog['id']; ?>" 
                                                               class="text-decoration-none fw-bold">
                                                                <?php echo htmlspecialchars($blog['title']); ?>
                                                            </a>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div>
                                                        <strong><?php echo htmlspecialchars($blog['full_name']); ?></strong>
                                                        <br><small class="text-muted">@<?php echo htmlspecialchars($blog['username']); ?></small>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="badge bg-primary"><?php echo htmlspecialchars($blog['category_name']); ?></span>
                                                </td>
                                                <td>
                                                    <span class="status-badge status-<?php echo $blog['status']; ?>">
                                                        <?php echo ucfirst($blog['status']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo $blog['views']; ?></td>
                                                <td>
                                                    <small><?php echo date('M j, Y', strtotime($blog['created_at'])); ?></small>
                                                </td>
                                                <td>
                                                    <div class="btn-group btn-group-sm">
                                                        <a href="../blog.php?id=<?php echo $blog['id']; ?>" 
                                                           class="btn btn-outline-info" title="View">
                                                            <i class="fas fa-eye"></i>
                                                        </a>
                                                        <?php if ($blog['status'] == 'pending'): ?>
                                                            <a href="pending_approvals.php?action=approved&id=<?php echo $blog['id']; ?>" 
                                                               class="btn btn-outline-success" title="Approve">
                                                                <i class="fas fa-check"></i>
                                                            </a>
                                                            <a href="pending_approvals.php?action=rejected&id=<?php echo $blog['id']; ?>" 
                                                               class="btn btn-outline-danger" title="Reject">
                                                                <i class="fas fa-times"></i>
                                                            </a>
                                                        <?php endif; ?>
                                                        <button onclick="deleteBlog(<?php echo $blog['id']; ?>)" 
                                                                class="btn btn-outline-danger" title="Delete">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function deleteBlog(blogId) {
            if (confirm('Are you sure you want to delete this blog? This action cannot be undone.')) {
                window.location.href = 'manage_blogs.php?delete=true&id=' + blogId;
            }
        }
    </script>
</body>
</html>
