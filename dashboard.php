<?php
require_once '../backend/db_connect.php';

// Check if user is admin
if (!is_logged_in() || !is_admin()) {
    show_message('error', 'Access denied. Admin privileges required.');
    redirect('../login.php');
}

require_once '../backend/blog/blog_functions.php';

// Get statistics
$stats = get_blog_statistics();

// Get all users for management
$all_users_sql = "SELECT * FROM users ORDER BY created_at DESC";
$all_users_result = $conn->query($all_users_sql);
$all_users = [];
if ($all_users_result) {
    while ($row = $all_users_result->fetch_assoc()) {
        $all_users[] = $row;
    }
}

// Get all published blogs for management
$all_blogs_sql = "SELECT b.*, u.username, u.profile_image, c.category_name 
                  FROM blogs b 
                  JOIN users u ON b.user_id = u.id 
                  JOIN categories c ON b.category_id = c.id 
                  WHERE b.status IN ('published', 'approved')
                  ORDER BY b.created_at DESC";
$all_blogs_result = $conn->query($all_blogs_sql);
$all_blogs = [];
if ($all_blogs_result) {
    while ($row = $all_blogs_result->fetch_assoc()) {
        $all_blogs[] = $row;
    }
}

// Get admin profile info
$admin_id = get_user_id();
$admin_sql = "SELECT * FROM users WHERE id = $admin_id";
$admin_result = $conn->query($admin_sql);
$admin = $admin_result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - The BlogHub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../css/interface.css" rel="stylesheet">
    <style>
        /* Admin Dashboard Custom Styles */
        .dashboard-sidebar {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.07);
            padding: 1.5rem;
            margin-bottom: 2rem;
            border: 1px solid #e5e7eb;
        }
        
        .sidebar-menu {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .sidebar-menu li {
            margin-bottom: 0.5rem;
        }
        
        .sidebar-menu li a {
            display: flex;
            align-items: center;
            padding: 0.75rem 1rem;
            color: #6b7280;
            text-decoration: none;
            border-radius: 8px;
            transition: all 0.3s ease;
            font-weight: 500;
        }
        
        .sidebar-menu li a:hover {
            background-color: #f3f4f6;
            color: #374151;
        }
        
        .sidebar-menu li a.active {
            background-color: #dc2626;
            color: white;
        }
        
        .sidebar-menu li a i {
            width: 20px;
            margin-right: 0.75rem;
        }
        
        .stats-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            text-align: center;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.07);
            border: 1px solid #e5e7eb;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .stats-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.1);
        }
        
        .stats-number {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        
        .stats-label {
            color: #6b7280;
            font-size: 0.875rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        
        .admin-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.07);
            border: 1px solid #e5e7eb;
            margin-bottom: 2rem;
        }
        
        .admin-card .card-header {
            background: white;
            border-bottom: 1px solid #e5e7eb;
            border-radius: 12px 12px 0 0 !important;
            padding: 1.25rem 1.5rem;
        }
        
        .admin-card .card-body {
            padding: 1.5rem;
        }
        
        .table-responsive {
            border-radius: 8px;
            overflow: hidden;
        }
        
        .table {
            margin-bottom: 0;
        }
        
        .table th {
            background-color: #f9fafb;
            border-bottom: 1px solid #e5e7eb;
            font-weight: 600;
            color: #374151;
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.05em;
            padding: 1rem;
        }
        
        .table td {
            vertical-align: middle;
            padding: 1rem;
            border-bottom: 1px solid #f3f4f6;
        }
        
        .table td:first-child {
            max-width: 400px;
        }
        
        .blog-title {
            font-weight: 600;
            color: #374151;
            margin-bottom: 0.25rem;
            line-height: 1.4;
        }
        
        .blog-preview {
            color: #6b7280;
            font-size: 0.875rem;
            line-height: 1.4;
            margin: 0;
        }
        
        .author-cell {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .author-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            object-fit: cover;
        }
        
        .author-avatar-placeholder {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: #f3f4f6;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #9ca3af;
            font-size: 0.75rem;
        }
        
        .blog-thumbnail {
            width: 60px;
            height: 40px;
            border-radius: 6px;
            object-fit: cover;
        }
        
        .blog-thumbnail-placeholder {
            width: 60px;
            height: 40px;
            border-radius: 6px;
            background: #f3f4f6;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #9ca3af;
            margin-right: 0.75rem;
        }
        
        .table tbody tr:hover {
            background-color: #f9fafb;
        }
        
        .btn-sm {
            padding: 0.375rem 0.75rem;
            font-size: 0.875rem;
            border-radius: 6px;
        }
        
        .badge {
            font-size: 0.75rem;
            font-weight: 500;
            padding: 0.375rem 0.625rem;
            border-radius: 6px;
        }
        
        .text-muted {
            color: #6b7280 !important;
        }
        
        .admin-profile-img {
            width: 120px;
            height: 120px;
            object-fit: cover;
            border-radius: 50%;
            border: 4px solid #f3f4f6;
        }
        
        .admin-icon-placeholder {
            width: 120px;
            height: 120px;
            background: #f3f4f6;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            border: 4px solid #f3f4f6;
        }
        
        @media (max-width: 768px) {
            .dashboard-sidebar {
                margin-bottom: 1rem;
            }
            
            .stats-card {
                margin-bottom: 1rem;
            }
            
            .table {
                font-size: 0.875rem;
            }
            
            .table th,
            .table td {
                padding: 0.75rem 0.5rem;
            }
        }
    </style>
</head>
<body style="background-color: #f9fafb;">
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

    <!-- Admin Dashboard Content -->
    <div class="container-fluid py-4">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3">
                <div class="dashboard-sidebar">
                    <div class="text-center mb-4">
                        <i class="fas fa-user-shield fa-4x text-danger mb-3"></i>
                        <h5>Administrator</h5>
                        <p class="text-muted"><?php echo htmlspecialchars($_SESSION['full_name']); ?></p>
                    </div>

                    <ul class="sidebar-menu">
                        <li>
                            <a href="dashboard.php" class="active">
                                <i class="fas fa-tachometer-alt"></i>Dashboard
                            </a>
                        </li>
                        <li>
                            <a href="dashboard.php#users">
                                <i class="fas fa-users"></i>All Users
                                <?php if (count($all_users) > 0): ?>
                                    <span class="badge bg-primary ms-auto"><?php echo count($all_users); ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <li>
                            <a href="dashboard.php#blogs">
                                <i class="fas fa-file-alt"></i>All Published Blogs
                                <?php if (count($all_blogs) > 0): ?>
                                    <span class="badge bg-primary ms-auto"><?php echo count($all_blogs); ?></span>
                                <?php endif; ?>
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
                <?php display_message(); ?>

                <!-- Admin Profile Section -->
                <div class="admin-card">
                    <div class="card-header">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="mb-0"><i class="fas fa-user-shield me-2"></i>Admin Profile</h5>
                            <a href="edit_profile.php" class="btn btn-sm btn-primary">
                                <i class="fas fa-edit me-1"></i>Edit Profile
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3 text-center">
                                <?php if ($admin['profile_image']): ?>
                                    <img src="../uploads/profile/<?php echo htmlspecialchars($admin['profile_image']); ?>" 
                                         class="admin-profile-img mb-3" alt="Profile">
                                <?php else: ?>
                                    <div class="admin-icon-placeholder">
                                        <i class="fas fa-user-shield fa-3x text-primary"></i>
                                    </div>
                                <?php endif; ?>
                                <h6 class="mb-2"><?php echo htmlspecialchars($admin['full_name']); ?></h6>
                                <span class="badge bg-danger">Administrator</span>
                            </div>
                            <div class="col-md-9">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <small class="text-muted d-block">Username</small>
                                        <strong><?php echo htmlspecialchars($admin['username']); ?></strong>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <small class="text-muted d-block">Email</small>
                                        <strong><?php echo htmlspecialchars($admin['email']); ?></strong>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <small class="text-muted d-block">Member Since</small>
                                        <strong><?php echo date('M j, Y', strtotime($admin['created_at'])); ?></strong>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <small class="text-muted d-block">Role</small>
                                        <span class="badge bg-danger">Administrator</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Statistics Overview -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-3">
                        <div class="stats-card">
                            <div class="stats-number text-primary"><?php echo count($all_users); ?></div>
                            <div class="stats-label">Total Users</div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="stats-card">
                            <div class="stats-number text-info"><?php echo count($all_blogs); ?></div>
                            <div class="stats-label">Published Blogs</div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="stats-card">
                            <div class="stats-number text-success"><?php echo $stats['total_comments']; ?></div>
                            <div class="stats-label">Total Comments</div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="stats-card">
                            <div class="stats-number text-warning">7</div>
                            <div class="stats-label">Categories</div>
                        </div>
                    </div>
                </div>

                <!-- All Users Management -->
                <div id="users" class="admin-card">
                    <div class="card-header">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="mb-0"><i class="fas fa-users me-2"></i>All Users (<?php echo count($all_users); ?>)</h5>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>User</th>
                                        <th>Username</th>
                                        <th>Email</th>
                                        <th>Role</th>
                                        <th>Joined</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($all_users as $user): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <?php if ($user['profile_image']): ?>
                                                        <img src="../uploads/profile/<?php echo htmlspecialchars($user['profile_image']); ?>" 
                                                             class="rounded-circle me-2" width="40" height="40" 
                                                             style="object-fit: cover;" alt="Profile">
                                                    <?php else: ?>
                                                        <div class="bg-light rounded-circle me-2 d-flex align-items-center justify-content-center" 
                                                             style="width: 40px; height: 40px;">
                                                            <i class="fas fa-user text-muted"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                    <div>
                                                        <strong><?php echo htmlspecialchars($user['full_name']); ?></strong>
                                                        <?php if ($user['role'] == 'admin'): ?>
                                                            <span class="badge bg-danger ms-1">Admin</span>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>@<?php echo htmlspecialchars($user['username']); ?></td>
                                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                                            <td>
                                                <?php if ($user['role'] == 'admin'): ?>
                                                    <span class="badge bg-danger">Admin</span>
                                                <?php else: ?>
                                                    <span class="badge bg-primary">User</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                                            <td>
                                                <?php if ($user['id'] != $admin_id): ?>
                                                    <button onclick="deleteUser(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['full_name']); ?>')" 
                                                            class="btn btn-sm btn-outline-danger" title="Delete User">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                <?php else: ?>
                                                    <span class="text-muted">Current Admin</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- All Published Blogs Management -->
                <div id="blogs" class="admin-card">
                    <div class="card-header">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="mb-0"><i class="fas fa-file-alt me-2"></i>All Published Blogs (<?php echo count($all_blogs); ?>)</h5>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Blog</th>
                                        <th>Author</th>
                                        <th>Category</th>
                                        <th>Status</th>
                                        <th>Created</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($all_blogs as $blog): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-start">
                                                    <?php if ($blog['image']): ?>
                                                        <img src="../uploads/blogs/<?php echo htmlspecialchars($blog['image']); ?>" 
                                                             class="blog-thumbnail me-3" alt="Blog">
                                                    <?php else: ?>
                                                        <div class="blog-thumbnail-placeholder me-3">
                                                            <i class="fas fa-image"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                    <div>
                                                        <h6 class="blog-title"><?php echo htmlspecialchars($blog['title']); ?></h6>
                                                        <p class="blog-preview">
                                                            <?php echo substr(htmlspecialchars($blog['short_description'] ?: strip_tags($blog['content'])), 0, 80) . '...'; ?>
                                                        </p>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="author-cell">
                                                    <?php if ($blog['profile_image']): ?>
                                                        <img src="../uploads/profile/<?php echo htmlspecialchars($blog['profile_image']); ?>" 
                                                             class="author-avatar" alt="Profile">
                                                    <?php else: ?>
                                                        <div class="author-avatar-placeholder">
                                                            <i class="fas fa-user"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                    <span><?php echo htmlspecialchars($blog['username']); ?></span>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-primary"><?php echo htmlspecialchars($blog['category_name']); ?></span>
                                            </td>
                                            <td>
                                                <?php 
                                                $status = ($blog['status'] == 'published' || $blog['status'] == 'approved') ? 'Published' : ucfirst($blog['status']);
                                                $color = ($blog['status'] == 'published' || $blog['status'] == 'approved') ? 'success' : 'warning';
                                                ?>
                                                <span class="badge bg-<?php echo $color; ?>"><?php echo $status; ?></span>
                                            </td>
                                            <td><?php echo date('M j, Y', strtotime($blog['created_at'])); ?></td>
                                            <td>
                                                <a href="../blog.php?id=<?php echo $blog['id']; ?>" 
                                                   class="btn btn-sm btn-outline-info me-1" title="View Blog" target="_blank">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <button onclick="deleteBlog(<?php echo $blog['id']; ?>, '<?php echo htmlspecialchars($blog['title']); ?>')" 
                                                        class="btn btn-sm btn-outline-danger" title="Delete Blog">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- JavaScript for Delete Functions -->
    <script>
        function deleteUser(userId, userName) {
            if (confirm('Are you sure you want to delete user "' + userName + '"? This action cannot be undone.')) {
                window.location.href = 'delete_user.php?id=' + userId;
            }
        }

        function deleteBlog(blogId, blogTitle) {
            if (confirm('Are you sure you want to delete blog "' + blogTitle + '"? This action cannot be undone.')) {
                window.location.href = 'delete_blog.php?id=' + blogId;
            }
        }
    </script>
</body>
</html>
