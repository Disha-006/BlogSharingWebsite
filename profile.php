<?php
require_once 'backend/db_connect.php';
require_once 'backend/auth/auth_functions.php';

// Check if user is logged in
if (!is_logged_in()) {
    show_message('error', 'Please login to view profile');
    redirect('login.php');
}

$user_id = get_user_id();
$user = get_user_by_id($user_id);

// Handle profile update
if (isset($_POST['update_profile'])) {
    $full_name = clean_input($_POST['full_name']);
    $username = clean_input($_POST['username']);
    $email = clean_input($_POST['email']);
    
    // Handle profile image upload
    $profile_image = null;
    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] == 0) {
        $upload_result = upload_file($_FILES['profile_image'], 'uploads/profile/');
        if ($upload_result['success']) {
            $profile_image = $upload_result['filename'];
        } else {
            show_message('error', $upload_result['error']);
        }
    }
    
    // Update profile
    $result = update_user_profile($user_id, $full_name, $username, $email, $profile_image);
    
    if ($result['success']) {
        show_message('success', 'Profile updated successfully!');
        // Refresh user data
        $user = get_user_by_id($user_id);
    } else {
        show_message('error', $result['error']);
    }
}

// Handle password change
if (isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if ($new_password !== $confirm_password) {
        show_message('error', 'New passwords do not match');
    } elseif (strlen($new_password) < 6) {
        show_message('error', 'Password must be at least 6 characters long');
    } else {
        $result = update_password($user_id, $current_password, $new_password);
        
        if ($result['success']) {
            show_message('success', 'Password changed successfully!');
        } else {
            show_message('error', $result['error']);
        }
    }
}

// Get user statistics
$blog_stats_sql = "SELECT 
                    COUNT(*) as total_blogs,
                    SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as published_blogs,
                    SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) as drafts_blogs,
                    SUM(views) as total_views
                    FROM blogs WHERE user_id = $user_id";
$blog_stats_result = $conn->query($blog_stats_sql);
$blog_stats = $blog_stats_result->fetch_assoc();

// Get total likes received
$likes_sql = "SELECT COUNT(*) as total_likes 
              FROM likes l 
              JOIN blogs b ON l.blog_id = b.id 
              WHERE b.user_id = $user_id";
$likes_result = $conn->query($likes_sql);
$total_likes = $likes_result->fetch_assoc()['total_likes'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - The BlogHub</title>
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
                <li><a href="dashboard.php" class="nav-link">Dashboard</a></li>
                <li><a href="my_blogs.php" class="nav-link">My Blogs</a></li>
                <li><a href="profile.php" class="nav-link active">Profile</a></li>
                <li><a href="backend/auth/logout.php" class="nav-link">Logout</a></li>
            </ul>
        </div>
    </nav>

    <!-- Profile Content -->
    <div class="container py-4">
        <div class="row">
            <!-- Profile Header -->
            <div class="col-12">
                <div class="profile-header">
                    <div class="container">
                        <div class="row align-items-center">
                            <div class="col-md-3 text-center">
                                <img src="uploads/profile/<?php echo htmlspecialchars($user['profile_image'] ?: 'default-profile.png'); ?>" 
                                     class="profile-avatar" alt="Profile" style="width: 150px; height: 150px; object-fit: cover; border-radius: 50%; border: 4px solid var(--white); box-shadow: 0 4px 10px rgba(0,0,0,0.1);">
                            </div>
                            <div class="col-md-9 text-dark">
                                <h2><?php echo htmlspecialchars($user['full_name']); ?></h2>
                                <p class="lead">@<?php echo htmlspecialchars($user['username']); ?></p>
                                <p><i class="fas fa-envelope me-2"></i><?php echo htmlspecialchars($user['email']); ?></p>
                                <p><i class="fas fa-calendar me-2"></i>Member since <?php echo date('F Y', strtotime($user['created_at'])); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mt-4">
            <!-- Statistics -->
            <div class="col-md-4">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-chart-bar me-2"></i>Your Statistics</h5>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-6 mb-3">
                                <h4 class="text-primary"><?php echo $blog_stats['total_blogs']; ?></h4>
                                <small class="text-muted">Total Blogs</small>
                            </div>
                            <div class="col-6 mb-3">
                                <h4 class="text-success"><?php echo $blog_stats['published_blogs']; ?></h4>
                                <small class="text-muted">Published</small>
                            </div>
                            <div class="col-6 mb-3">
                                <h4 class="text-warning"><?php echo $blog_stats['drafts_blogs']; ?></h4>
                                <small class="text-muted">Drafts</small>
                            </div>
                            <div class="col-6 mb-3">
                                <h4 class="text-info"><?php echo $total_likes; ?></h4>
                                <small class="text-muted">Likes Received</small>
                            </div>
                        </div>
                        <div class="text-center mt-3">
                            <h5 class="text-secondary"><?php echo $blog_stats['total_views']; ?></h5>
                            <small class="text-muted">Total Views</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Edit Profile -->
            <div class="col-md-8">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-user-edit me-2"></i>Edit Profile</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="" enctype="multipart/form-data">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="full_name" class="form-label">Full Name</label>
                                    <input type="text" class="form-control" id="full_name" name="full_name" 
                                           value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="username" class="form-label">Username</label>
                                    <input type="text" class="form-control" id="username" name="username" 
                                           value="<?php echo htmlspecialchars($user['username']); ?>" required>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?php echo htmlspecialchars($user['email']); ?>" required>
                            </div>
                            <div class="mb-3">
                                <label for="profile_image" class="form-label">Profile Image</label>
                                <input type="file" class="form-control" id="profile_image" name="profile_image" 
                                       accept="image/*">
                                <div class="form-text">Leave empty to keep current image</div>
                            </div>
                            <button type="submit" name="update_profile" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>Update Profile
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Change Password -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-lock me-2"></i>Change Password</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                            <div class="mb-3">
                                <label for="current_password" class="form-label">Current Password</label>
                                <input type="password" class="form-control" id="current_password" 
                                       name="current_password" required>
                            </div>
                            <div class="mb-3">
                                <label for="new_password" class="form-label">New Password</label>
                                <input type="password" class="form-control" id="new_password" 
                                       name="new_password" required minlength="6">
                            </div>
                            <div class="mb-3">
                                <label for="confirm_password" class="form-label">Confirm New Password</label>
                                <input type="password" class="form-control" id="confirm_password" 
                                       name="confirm_password" required minlength="6">
                            </div>
                            <button type="submit" name="change_password" class="btn btn-warning">
                                <i class="fas fa-key me-2"></i>Change Password
                            </button>
                        </form>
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
        // Password confirmation validation
        document.getElementById('confirm_password').addEventListener('input', function() {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = this.value;
            
            if (newPassword !== confirmPassword) {
                this.setCustomValidity('Passwords do not match');
            } else {
                this.setCustomValidity('');
            }
        });

        // Profile image preview
        document.getElementById('profile_image').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    // You could show a preview here if needed
                    console.log('New profile image selected');
                };
                reader.readAsDataURL(file);
            }
        });
    </script>
</body>
</html>
