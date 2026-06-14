<?php
require_once '../backend/db_connect.php';

// Check if user is admin
if (!is_logged_in() || !is_admin()) {
    show_message('error', 'Access denied. Admin privileges required.');
    redirect('../login.php');
}

// Handle user actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $user_id = clean_input($_GET['id']);
    $action = clean_input($_GET['action']);
    
    if ($action == 'delete') {
        // Don't allow admin to delete themselves
        if ($user_id != get_user_id()) {
            $delete_sql = "DELETE FROM users WHERE id = ? AND role = 'user'";
            $delete_stmt = $conn->prepare($delete_sql);
            $delete_stmt->bind_param("i", $user_id);
            
            if ($delete_stmt->execute()) {
                show_message('success', 'User deleted successfully');
            } else {
                show_message('error', 'Failed to delete user');
            }
        } else {
            show_message('error', 'You cannot delete your own account');
        }
    }
    
    redirect('manage_users.php');
}

// Get all users
$users_sql = "SELECT * FROM users ORDER BY created_at DESC";
$users_result = $conn->query($users_sql);
$users = [];
if ($users_result) {
    while ($row = $users_result->fetch_assoc()) {
        $users[] = $row;
    }
}

// Get user statistics
$total_users = count($users);
$recent_users = count(array_filter($users, function($user) {
    return strtotime($user['created_at']) > strtotime('-7 days');
}));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Admin Dashboard</title>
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
                            <a href="manage_users.php" class="active">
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
                        <h2><i class="fas fa-users me-2"></i>Manage Users</h2>
                        <p class="text-muted">View and manage all registered users</p>
                    </div>
                    <a href="dashboard.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                    </a>
                </div>

                <?php display_message(); ?>

                <!-- Statistics -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="card text-center">
                            <div class="card-body">
                                <h3 class="text-primary"><?php echo $total_users; ?></h3>
                                <p class="mb-0">Total Users</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card text-center">
                            <div class="card-body">
                                <h3 class="text-success"><?php echo $recent_users; ?></h3>
                                <p class="mb-0">New This Week</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Users Table -->
                <div class="card">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">
                            All Users
                            <span class="badge bg-primary ms-2"><?php echo count($users); ?></span>
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($users)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-users fa-4x text-muted mb-3"></i>
                                <h4>No users found</h4>
                                <p class="text-muted">No users have registered yet.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>User</th>
                                            <th>Email</th>
                                            <th>Role</th>
                                            <th>Member Since</th>
                                            <th>Blogs</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($users as $user): ?>
                                            <?php
                                            // Get user's blog count
                                            $blog_count_sql = "SELECT COUNT(*) as count FROM blogs WHERE user_id = ?";
                                            $blog_count_stmt = $conn->prepare($blog_count_sql);
                                            $blog_count_stmt->bind_param("i", $user['id']);
                                            $blog_count_stmt->execute();
                                            $blog_count = $blog_count_stmt->get_result()->fetch_assoc()['count'];
                                            ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <img src="../uploads/profile/<?php echo htmlspecialchars($user['profile_image'] ?: 'default-profile.png'); ?>" 
                                                             class="rounded-circle me-2" width="40" height="40" alt="User">
                                                        <div>
                                                            <strong><?php echo htmlspecialchars($user['full_name']); ?></strong>
                                                            <br><small class="text-muted">@<?php echo htmlspecialchars($user['username']); ?></small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                                <td>
                                                    <span class="badge <?php echo $user['role'] == 'admin' ? 'bg-danger' : 'bg-primary'; ?>">
                                                        <?php echo ucfirst($user['role']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <small><?php echo date('M j, Y', strtotime($user['created_at'])); ?></small>
                                                </td>
                                                <td><?php echo $blog_count; ?></td>
                                                <td>
                                                    <div class="btn-group btn-group-sm">
                                                        <a href="mailto:<?php echo htmlspecialchars($user['email']); ?>" 
                                                           class="btn btn-outline-primary" title="Email">
                                                            <i class="fas fa-envelope"></i>
                                                        </a>
                                                        <?php if ($user['role'] == 'user' && $user['id'] != get_user_id()): ?>
                                                            <button onclick="deleteUser(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['username']); ?>')" 
                                                                    class="btn btn-outline-danger" title="Delete User">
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
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function deleteUser(userId, username) {
            if (confirm(`Are you sure you want to delete user "${username}"? This action cannot be undone and will delete all their blogs.`)) {
                window.location.href = 'manage_users.php?action=delete&id=' + userId;
            }
        }
    </script>
</body>
</html>
