<?php
require_once '../backend/db_connect.php';

// Check if user is admin
if (!is_logged_in() || !is_admin()) {
    show_message('error', 'Access denied. Admin privileges required.');
    redirect('../login.php');
}

// Handle category actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_category'])) {
        $category_name = clean_input($_POST['category_name']);
        
        if (!empty($category_name)) {
            $insert_sql = "INSERT INTO categories (category_name) VALUES (?)";
            $insert_stmt = $conn->prepare($insert_sql);
            $insert_stmt->bind_param("s", $category_name);
            
            if ($insert_stmt->execute()) {
                show_message('success', 'Category added successfully!');
            } else {
                show_message('error', 'Failed to add category');
            }
        }
    }
    
    redirect('manage_categories.php');
}

if (isset($_GET['delete']) && isset($_GET['id'])) {
    $category_id = clean_input($_GET['id']);
    
    // Check if category has blogs
    $check_sql = "SELECT COUNT(*) as count FROM blogs WHERE category_id = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("i", $category_id);
    $check_stmt->execute();
    $blog_count = $check_stmt->get_result()->fetch_assoc()['count'];
    
    if ($blog_count == 0) {
        $delete_sql = "DELETE FROM categories WHERE id = ?";
        $delete_stmt = $conn->prepare($delete_sql);
        $delete_stmt->bind_param("i", $category_id);
        
        if ($delete_stmt->execute()) {
            show_message('success', 'Category deleted successfully!');
        } else {
            show_message('error', 'Failed to delete category');
        }
    } else {
        show_message('error', 'Cannot delete category with existing blogs');
    }
    
    redirect('manage_categories.php');
}

// Get all categories
$categories_sql = "SELECT c.*, COUNT(b.id) as blog_count 
                   FROM categories c 
                   LEFT JOIN blogs b ON c.id = b.category_id 
                   GROUP BY c.id 
                   ORDER BY c.category_name";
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
    <title>Manage Categories - Admin Dashboard</title>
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
                            <a href="pending_approvals.php">
                                <i class="fas fa-clock"></i>Pending Approvals
                            </a>
                        </li>
                        <li>
                            <a href="manage_categories.php" class="active">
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
                        <h2><i class="fas fa-tags me-2"></i>Manage Categories</h2>
                        <p class="text-muted">Create and manage blog categories</p>
                    </div>
                    <a href="dashboard.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                    </a>
                </div>

                <?php display_message(); ?>

                <div class="row">
                    <!-- Add Category Form -->
                    <div class="col-md-4 mb-4">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Add New Category</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="">
                                    <div class="mb-3">
                                        <label for="category_name" class="form-label">Category Name</label>
                                        <input type="text" class="form-control" id="category_name" 
                                               name="category_name" required placeholder="Enter category name">
                                    </div>
                                    <button type="submit" name="add_category" class="btn btn-primary w-100">
                                        <i class="fas fa-plus me-2"></i>Add Category
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Categories List -->
                    <div class="col-md-8 mb-4">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">
                                    All Categories
                                    <span class="badge bg-primary ms-2"><?php echo count($categories); ?></span>
                                </h5>
                            </div>
                            <div class="card-body">
                                <?php if (empty($categories)): ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-tags fa-3x text-muted mb-3"></i>
                                        <h5>No Categories</h5>
                                        <p class="text-muted">No categories have been created yet.</p>
                                    </div>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Category Name</th>
                                                    <th>Blog Count</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($categories as $category): ?>
                                                    <tr>
                                                        <td>
                                                            <strong><?php echo htmlspecialchars($category['category_name']); ?></strong>
                                                        </td>
                                                        <td>
                                                            <span class="badge bg-info"><?php echo $category['blog_count']; ?></span>
                                                        </td>
                                                        <td>
                                                            <div class="btn-group btn-group-sm">
                                                                <button class="btn btn-outline-primary" disabled title="Edit">
                                                                    <i class="fas fa-edit"></i>
                                                                </button>
                                                                <?php if ($category['blog_count'] == 0): ?>
                                                                    <button onclick="deleteCategory(<?php echo $category['id']; ?>, '<?php echo htmlspecialchars($category['category_name']); ?>')" 
                                                                            class="btn btn-outline-danger" title="Delete">
                                                                        <i class="fas fa-trash"></i>
                                                                    </button>
                                                                <?php else: ?>
                                                                    <button class="btn btn-outline-secondary" disabled 
                                                                            title="Cannot delete category with blogs">
                                                                        <i class="fas fa-trash"></i>
                                                                    </button>
                                                                <?php endif; ?>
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

                <!-- Category Statistics -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Category Statistics</h5>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <?php 
                            $total_categories = count($categories);
                            $total_blogs_in_categories = array_sum(array_column($categories, 'blog_count'));
                            $empty_categories = count(array_filter($categories, function($cat) {
                                return $cat['blog_count'] == 0;
                            }));
                            ?>
                            <div class="col-md-3 mb-3">
                                <h4 class="text-primary"><?php echo $total_categories; ?></h4>
                                <p class="mb-0">Total Categories</p>
                            </div>
                            <div class="col-md-3 mb-3">
                                <h4 class="text-success"><?php echo $total_blogs_in_categories; ?></h4>
                                <p class="mb-0">Total Blogs</p>
                            </div>
                            <div class="col-md-3 mb-3">
                                <h4 class="text-info"><?php echo $total_categories > 0 ? round($total_blogs_in_categories / $total_categories, 1) : 0; ?></h4>
                                <p class="mb-0">Avg Blogs/Category</p>
                            </div>
                            <div class="col-md-3 mb-3">
                                <h4 class="text-warning"><?php echo $empty_categories; ?></h4>
                                <p class="mb-0">Empty Categories</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function deleteCategory(categoryId, categoryName) {
            if (confirm(`Are you sure you want to delete category "${categoryName}"? This action cannot be undone.`)) {
                window.location.href = 'manage_categories.php?delete=true&id=' + categoryId;
            }
        }

        // Auto-focus on category name input
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('category_name').focus();
        });

        // Handle form submission with validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const categoryName = document.getElementById('category_name').value.trim();
            
            if (!categoryName) {
                e.preventDefault();
                alert('Please enter a category name');
                return;
            }
            
            if (categoryName.length < 2) {
                e.preventDefault();
                alert('Category name must be at least 2 characters long');
                return;
            }
        });
    </script>
</body>
</html>
