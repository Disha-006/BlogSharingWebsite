<?php
require_once 'backend/db_connect.php';

// Check if user is logged in
if (!is_logged_in()) {
    show_message('error', 'Please login to view your blogs');
    redirect('login.php');
}

require_once 'backend/blog/blog_functions.php';

$user_id = get_user_id();

// Handle search and filter
$search = isset($_GET['search']) ? clean_input($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? clean_input($_GET['status']) : '';
$category_filter = isset($_GET['category']) ? clean_input($_GET['category']) : '';

// Get user's blogs with filters
$blogs = get_user_blogs($user_id);

// Apply filters
if ($search || $status_filter || $category_filter) {
    $filtered_blogs = [];
    foreach ($blogs as $blog) {
        $match = true;
        
        if ($search && stripos($blog['title'], $search) === false && stripos($blog['content'], $search) === false) {
            $match = false;
        }
        
        if ($status_filter && $blog['status'] != $status_filter) {
            $match = false;
        }
        
        if ($category_filter && $blog['category_id'] != $category_filter) {
            $match = false;
        }
        
        if ($match) {
            $filtered_blogs[] = $blog;
        }
    }
    $blogs = $filtered_blogs;
}

// Get categories for filter
$categories_sql = "SELECT * FROM categories ORDER BY category_name";
$categories_result = $conn->query($categories_sql);
$categories = [];
if ($categories_result) {
    while ($row = $categories_result->fetch_assoc()) {
        $categories[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Blogs - BlogHub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="css/interface.css" rel="stylesheet">
    <style>
        /* Status badges for my_blogs page using interface.css variables */
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: var(--radius-sm);
            font-size: 0.75rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .status-published {
            background-color: var(--success);
            color: var(--white);
            border: 1px solid var(--success);
        }
        
        .status-draft {
            background-color: var(--warning);
            color: var(--white);
            border: 1px solid var(--warning);
        }
        
        .status-rejected {
            background-color: var(--danger);
            color: var(--white);
            border: 1px solid var(--danger);
        }
        
        .table-responsive {
            border-radius: 0.5rem;
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
        }
        
        .table {
            margin-bottom: 0;
        }
        
        .table th {
            background-color: #f8f9fa;
            border-bottom: 2px solid #dee2e6;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
            color: #495057;
        }
        
        .table td {
            vertical-align: middle;
            border-bottom: 1px solid #e9ecef;
        }
        
        .table tbody tr:hover {
            background-color: #f8f9fa;
        }
        
        .btn-group-sm .btn {
            padding: 0.25rem 0.5rem;
            font-size: 0.75rem;
        }
        
        .blog-content {
            max-width: 300px;
        }
        
        .blog-content h6 {
            font-weight: 600;
            color: #212529;
            margin-bottom: 0.25rem;
        }
        
        .blog-content h6:hover {
            color: #007bff;
        }
        
        .stats-card {
            border: none;
            border-radius: 0.75rem;
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
            transition: transform 0.2s ease-in-out;
        }
        
        .stats-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 0.25rem 0.5rem rgba(0, 0, 0, 0.1);
        }
        
        @media (max-width: 768px) {
            .blog-content {
                max-width: 200px;
            }
            
            .table-responsive {
                font-size: 0.875rem;
            }
            
            .btn-group-sm .btn {
                padding: 0.2rem 0.4rem;
                font-size: 0.7rem;
            }
        }
    </style>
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
                <li><a href="dashboard.php" class="nav-link">Dashboard</a></li>
                <li><a href="my_blogs.php" class="nav-link active">My Blogs</a></li>
                <li><a href="profile.php" class="nav-link">Profile</a></li>
                <li><a href="backend/auth/logout.php" class="nav-link">Logout</a></li>
            </ul>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-list me-2"></i>My Blogs</h2>
            <a href="add_blog.php" class="btn btn-primary">
                <i class="fas fa-plus me-2"></i>Add New Blog
            </a>
        </div>

        <?php display_message(); ?>

        <!-- Filters -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" action="my_blogs.php" class="row g-3">
                    <div class="col-md-4">
                        <input type="text" class="form-control" name="search" 
                               placeholder="Search blogs..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="col-md-3">
                        <select class="form-select" name="status">
                            <option value="">All Status</option>
                            <option value="draft" <?php echo $status_filter == 'draft' ? 'selected' : ''; ?>>Draft</option>
                            <option value="published" <?php echo $status_filter == 'published' ? 'selected' : ''; ?>>Published</option>
                            <option value="rejected" <?php echo $status_filter == 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select class="form-select" name="category">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>" 
                                        <?php echo $category_filter == $category['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($category['category_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-outline-primary w-100">
                            <i class="fas fa-search me-2"></i>Filter
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Blogs Table -->
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0">
                    <?php 
                    if ($search || $status_filter || $category_filter) {
                        echo "Filtered Results";
                    } else {
                        echo "All Blogs";
                    }
                    ?>
                    <span class="badge bg-primary ms-2"><?php echo count($blogs); ?></span>
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($blogs)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-file-alt fa-4x text-muted mb-3"></i>
                        <h4>No blogs found</h4>
                        <p class="text-muted">
                            <?php 
                            if ($search || $status_filter || $category_filter) {
                                echo 'Try adjusting your filters or search terms.';
                            } else {
                                echo 'You haven\'t written any blogs yet.';
                            }
                            ?>
                        </p>
                        <?php if (!$search && !$status_filter && !$category_filter): ?>
                            <a href="add_blog.php" class="btn btn-primary">Write Your First Blog</a>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Blog</th>
                                    <th>Category</th>
                                    <th>Status</th>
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
                                                    <img src="uploads/blogs/<?php echo htmlspecialchars($blog['image']); ?>" 
                                                         class="rounded me-3" width="60" height="40" 
                                                         style="object-fit: cover;" alt="Blog image">
                                                <?php else: ?>
                                                    <div class="bg-light rounded me-3 d-flex align-items-center justify-content-center" 
                                                         style="width: 60px; height: 40px;">
                                                        <i class="fas fa-image text-muted"></i>
                                                    </div>
                                                <?php endif; ?>
                                                <div class="blog-content">
                                                    <h6 class="mb-0">
                                                        <a href="view_blog.php?id=<?php echo $blog['id']; ?>" 
                                                           class="text-decoration-none">
                                                            <?php echo htmlspecialchars($blog['title']); ?>
                                                        </a>
                                                    </h6>
                                                    <small class="text-muted">
                                                        <?php 
                                                        $preview = strip_tags($blog['short_description'] ?: $blog['content']);
                                                        echo substr($preview, 0, 80) . '...';
                                                        ?>
                                                    </small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge bg-primary"><?php echo htmlspecialchars($blog['category_name']); ?></span>
                                        </td>
                                        <td>
                                            <span class="status-badge status-<?php echo $blog['status']; ?>">
                                                <?php 
                                                if ($blog['status'] == 'published' || $blog['status'] == 'approved') {
                                                    echo 'Published';
                                                } else {
                                                    echo ucfirst($blog['status']);
                                                }
                                                ?>
                                            </span>
                                        </td>
                                        <td>
                                            <small><?php echo date('M j, Y', strtotime($blog['created_at'])); ?></small>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="edit_blog.php?id=<?php echo $blog['id']; ?>" 
                                                   class="btn btn-outline-primary" title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="view_blog.php?id=<?php echo $blog['id']; ?>" 
                                                   class="btn btn-outline-info" title="View">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <?php if ($blog['status'] == 'draft'): ?>
                                                    <button onclick="publishBlog(<?php echo $blog['id']; ?>)" 
                                                            class="btn btn-success" title="Publish">
                                                        <i class="fas fa-globe"></i>
                                                    </button>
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

        <!-- Statistics -->
        <div class="row mt-4">
            <div class="col-md-3">
                <div class="card text-center stats-card">
                    <div class="card-body">
                        <h5 class="card-title text-primary"><?php echo count($blogs); ?></h5>
                        <p class="card-text">Total Blogs</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center stats-card">
                    <div class="card-body">
                        <h5 class="card-title text-success">
                            <?php 
                            $published_count = count(array_filter($blogs, function($blog) {
                                return $blog['status'] == 'published' || $blog['status'] == 'approved';
                            }));
                            echo $published_count;
                            ?>
                        </h5>
                        <p class="card-text">Published</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center stats-card">
                    <div class="card-body">
                        <h5 class="card-title text-warning">
                            <?php 
                            $draft_count = count(array_filter($blogs, function($blog) {
                                return $blog['status'] == 'draft';
                            }));
                            echo $draft_count;
                            ?>
                        </h5>
                        <p class="card-text">Drafts</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <h5 class="card-title text-info">
                            <?php 
                            $total_views = array_sum(array_column($blogs, 'views'));
                            echo $total_views;
                            ?>
                        </h5>
                        <p class="card-text">Total Views</p>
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
        function deleteBlog(blogId) {
            if (confirm('Are you sure you want to delete this blog? This action cannot be undone.')) {
                window.location.href = 'backend/blog/delete_blog.php?id=' + blogId;
            }
        }

        function publishBlog(blogId) {
            if (confirm('Are you sure you want to publish this blog? It will be visible to all users.')) {
                window.location.href = 'backend/blog/publish_blog.php?id=' + blogId;
            }
        }

        // Clear filters
        function clearFilters() {
            window.location.href = 'my_blogs.php';
        }

        // Add clear filters button if filters are active
        document.addEventListener('DOMContentLoaded', function() {
            <?php if ($search || $status_filter || $category_filter): ?>
                const filterForm = document.querySelector('form');
                const clearBtn = document.createElement('button');
                clearBtn.type = 'button';
                clearBtn.className = 'btn btn-outline-secondary ms-2';
                clearBtn.innerHTML = '<i class="fas fa-times me-2"></i>Clear';
                clearBtn.onclick = clearFilters;
                filterForm.querySelector('.col-md-2').appendChild(clearBtn);
            <?php endif; ?>
        });
    </script>
</body>
</html>
