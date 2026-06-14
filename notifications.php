<?php
require_once '../backend/db_connect.php';

// Check if user is admin
if (!is_logged_in() || !is_admin()) {
    show_message('error', 'Access denied. Admin privileges required.');
    redirect('../login.php');
}

// Get all notifications (for admin view)
$notifications_sql = "SELECT n.*, u.username, u.full_name 
                     FROM notifications n 
                     JOIN users u ON n.user_id = u.id 
                     ORDER BY n.created_at DESC";
$notifications_result = $conn->query($notifications_sql);
$notifications = [];
if ($notifications_result) {
    while ($row = $notifications_result->fetch_assoc()) {
        $notifications[] = $row;
    }
}

// Get notification statistics
$total_notifications = count($notifications);
$unread_notifications = count(array_filter($notifications, function($n) {
    return $n['status'] == 'unread';
}));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - Admin Dashboard</title>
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
                            <a href="manage_categories.php">
                                <i class="fas fa-tags"></i>Categories
                            </a>
                        </li>
                        <li>
                            <a href="notifications.php" class="active">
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
                        <h2><i class="fas fa-bell me-2"></i>System Notifications</h2>
                        <p class="text-muted">View all user notifications in the system</p>
                    </div>
                    <div>
                        <span class="badge bg-info me-2"><?php echo $total_notifications; ?> Total</span>
                        <span class="badge bg-warning"><?php echo $unread_notifications; ?> Unread</span>
                    </div>
                </div>

                <?php display_message(); ?>

                <!-- Statistics -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="card text-center">
                            <div class="card-body">
                                <h3 class="text-info"><?php echo $total_notifications; ?></h3>
                                <p class="mb-0">Total Notifications</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card text-center">
                            <div class="card-body">
                                <h3 class="text-warning"><?php echo $unread_notifications; ?></h3>
                                <p class="mb-0">Unread Notifications</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Notifications List -->
                <div class="card">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">All User Notifications</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($notifications)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-bell-slash fa-4x text-muted mb-3"></i>
                                <h4>No Notifications</h4>
                                <p class="text-muted">No notifications have been sent to users yet.</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($notifications as $notification): ?>
                                <div class="notification-item <?php echo $notification['status'] == 'unread' ? 'unread' : ''; ?>">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div class="flex-grow-1">
                                            <div class="d-flex align-items-center mb-2">
                                                <strong><?php echo htmlspecialchars($notification['full_name']); ?></strong>
                                                <span class="badge bg-secondary ms-2">@<?php echo htmlspecialchars($notification['username']); ?></span>
                                                <?php if ($notification['status'] == 'unread'): ?>
                                                    <span class="badge bg-warning ms-2">Unread</span>
                                                <?php else: ?>
                                                    <span class="badge bg-success ms-2">Read</span>
                                                <?php endif; ?>
                                            </div>
                                            <p class="mb-2"><?php echo htmlspecialchars($notification['message']); ?></p>
                                            <small class="text-muted">
                                                <i class="fas fa-clock me-1"></i>
                                                <?php echo date('M j, Y H:i:s', strtotime($notification['created_at'])); ?>
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="card mt-4">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-bolt me-2"></i>Quick Actions</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3 mb-3">
                                <a href="dashboard.php" class="btn btn-primary w-100">
                                    <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                                </a>
                            </div>
                            <div class="col-md-3 mb-3">
                                <a href="pending_approvals.php" class="btn btn-warning w-100">
                                    <i class="fas fa-clock me-2"></i>Pending Approvals
                                </a>
                            </div>
                            <div class="col-md-3 mb-3">
                                <a href="manage_users.php" class="btn btn-info w-100">
                                    <i class="fas fa-users me-2"></i>Manage Users
                                </a>
                            </div>
                            <div class="col-md-3 mb-3">
                                <a href="manage_blogs.php" class="btn btn-success w-100">
                                    <i class="fas fa-file-alt me-2"></i>Manage Blogs
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-refresh notifications every 30 seconds
        setTimeout(function() {
            location.reload();
        }, 30000);
    </script>
</body>
</html>
