<?php
require_once '../backend/db_connect.php';

// Check if user is admin
if (!is_logged_in() || !is_admin()) {
    show_message('error', 'Access denied. Admin privileges required.');
    redirect('../login.php');
}

// Get admin profile info
$admin_id = get_user_id();
$admin_sql = "SELECT * FROM users WHERE id = $admin_id";
$admin_result = $conn->query($admin_sql);
$admin = $admin_result->fetch_assoc();

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = clean_input($_POST['full_name']);
    $username = clean_input($_POST['username']);
    $email = clean_input($_POST['email']);
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validation
    if (empty($full_name) || empty($username) || empty($email)) {
        show_message('error', 'Full name, username, and email are required');
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        show_message('error', 'Invalid email format');
    } else {
        // Check if username or email already exists (excluding current user)
        $check_sql = "SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("ssi", $username, $email, $admin_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            show_message('error', 'Username or email already exists');
        } else {
            // Handle profile image upload
            $profile_image = $admin['profile_image'];
            if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] == 0) {
                $upload_result = upload_file($_FILES['profile_image'], '../uploads/profile/');
                if ($upload_result['success']) {
                    $profile_image = $upload_result['filename'];
                } else {
                    show_message('error', $upload_result['error']);
                }
            }

            // Handle password change if provided
            if (!empty($current_password)) {
                if ($current_password !== $admin['password']) {
                    show_message('error', 'Current password is incorrect');
                } elseif (empty($new_password)) {
                    show_message('error', 'New password is required');
                } elseif (!empty($confirm_password) && $new_password !== $confirm_password) {
                    show_message('error', 'New passwords do not match');
                } elseif (strlen($new_password) < 6) {
                    show_message('error', 'New password must be at least 6 characters long');
                } else {
                    // Update profile with new password
                    $update_sql = "UPDATE users SET full_name = ?, username = ?, email = ?, password = ?, profile_image = ? WHERE id = ?";
                    $update_stmt = $conn->prepare($update_sql);
                    $update_stmt->bind_param("sssssi", $full_name, $username, $email, $new_password, $profile_image, $admin_id);
                    
                    if ($update_stmt->execute()) {
                        show_message('success', 'Profile updated successfully!');
                        // Update session variables
                        $_SESSION['full_name'] = $full_name;
                        $_SESSION['username'] = $username;
                        $_SESSION['email'] = $email;
                        redirect('dashboard.php');
                    } else {
                        show_message('error', 'Error updating profile');
                    }
                }
            } else {
                // Update profile without password change
                $update_sql = "UPDATE users SET full_name = ?, username = ?, email = ?, profile_image = ? WHERE id = ?";
                $update_stmt = $conn->prepare($update_sql);
                $update_stmt->bind_param("ssssi", $full_name, $username, $email, $profile_image, $admin_id);
                
                if ($update_stmt->execute()) {
                    show_message('success', 'Profile updated successfully!');
                    // Update session variables
                    $_SESSION['full_name'] = $full_name;
                    $_SESSION['username'] = $username;
                    $_SESSION['email'] = $email;
                    redirect('dashboard.php');
                } else {
                    show_message('error', 'Error updating profile');
                }
            }
        }
    }
    
    // Refresh admin data
    $admin_result = $conn->query($admin_sql);
    $admin = $admin_result->fetch_assoc();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile - Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../css/interface.css" rel="stylesheet">
    <style>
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
        
        .form-control, .form-select {
            border-radius: 8px;
            border: 1px solid #e5e7eb;
            padding: 0.75rem 1rem;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: #dc2626;
            box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.1);
        }
        
        .btn-primary {
            background-color: #dc2626;
            border-color: #dc2626;
            border-radius: 8px;
            padding: 0.75rem 1.5rem;
        }
        
        .btn-primary:hover {
            background-color: #b91c1c;
            border-color: #b91c1c;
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
    </style>
</head>
<body style="background-color: #f9fafb;">
    <!-- Navigation -->
    <nav class="navbar-modern">
        <div class="nav-container">
            <a href="dashboard.php" class="nav-brand">
                <i class="fas fa-pen-fancy"></i>
                BlogHub <span class="badge bg-danger ms-2">Admin</span>
            </a>
            <ul class="nav-links">
                <li><a href="dashboard.php" class="nav-link">Dashboard</a></li>
                <li><a href="../backend/auth/logout.php" class="nav-link">Logout</a></li>
            </ul>
        </div>
    </nav>

    <div class="container py-4">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="admin-card">
                    <div class="card-header">
                        <h4 class="mb-0"><i class="fas fa-user-edit me-2"></i>Edit Profile</h4>
                    </div>
                    <div class="card-body">
                        <?php display_message(); ?>
                        
                        <form method="POST" action="" enctype="multipart/form-data">
                            <div class="text-center mb-4">
                                <?php if ($admin['profile_image']): ?>
                                    <img src="../uploads/profile/<?php echo htmlspecialchars($admin['profile_image']); ?>" 
                                         class="admin-profile-img mb-3" alt="Profile">
                                <?php else: ?>
                                    <div class="admin-icon-placeholder">
                                        <i class="fas fa-user-shield fa-3x text-primary"></i>
                                    </div>
                                <?php endif; ?>
                                <h5><?php echo htmlspecialchars($admin['full_name']); ?></h5>
                                <span class="badge bg-danger">Administrator</span>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="full_name" class="form-label">Full Name</label>
                                    <input type="text" class="form-control" id="full_name" 
                                           name="full_name" value="<?php echo htmlspecialchars($admin['full_name']); ?>" required>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label for="username" class="form-label">Username</label>
                                    <input type="text" class="form-control" id="username" 
                                           name="username" value="<?php echo htmlspecialchars($admin['username']); ?>" required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" 
                                       name="email" value="<?php echo htmlspecialchars($admin['email']); ?>" required>
                            </div>

                            <div class="mb-3">
                                <label for="profile_image" class="form-label">Profile Image</label>
                                <input type="file" class="form-control" id="profile_image" name="profile_image" accept="image/*">
                                <div class="form-text">Leave empty to keep current image</div>
                            </div>

                            <hr class="my-4">

                            <h5 class="mb-3">Change Password (Optional)</h5>
                            <p class="text-muted small mb-3">Leave blank if you don't want to change password</p>

                            <div class="mb-3">
                                <label for="current_password" class="form-label">Current Password</label>
                                <input type="password" class="form-control" id="current_password" 
                                       name="current_password" placeholder="Enter current password">
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="new_password" class="form-label">New Password</label>
                                    <input type="password" class="form-control" id="new_password" 
                                           name="new_password" placeholder="Enter new password">
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label for="confirm_password" class="form-label">Confirm New Password</label>
                                    <input type="password" class="form-control" id="confirm_password" 
                                           name="confirm_password" placeholder="Confirm new password">
                                </div>
                            </div>

                            <div class="d-flex justify-content-between">
                                <a href="dashboard.php" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Update Profile
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
