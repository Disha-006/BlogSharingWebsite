<?php
require_once '../backend/db_connect.php';

// Check if user is admin
if (!is_logged_in() || !is_admin()) {
    show_message('error', 'Access denied. Admin privileges required.');
    redirect('../login.php');
}

// Get user ID from URL
$user_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$admin_id = get_user_id();

// Validate user ID
if ($user_id <= 0) {
    show_message('error', 'Invalid user ID.');
    redirect('dashboard.php');
}

// Prevent admin from deleting themselves
if ($user_id == $admin_id) {
    show_message('error', 'You cannot delete your own admin account.');
    redirect('dashboard.php');
}

// Get user info before deletion
$user_sql = "SELECT * FROM users WHERE id = $user_id";
$user_result = $conn->query($user_sql);
$user = $user_result->fetch_assoc();

if (!$user) {
    show_message('error', 'User not found.');
    redirect('dashboard.php');
}

// Prevent deletion of other admins
if ($user['role'] == 'admin') {
    show_message('error', 'You cannot delete another admin account.');
    redirect('dashboard.php');
}

// Start transaction for safety
$conn->begin_transaction();

try {
    // Delete user's blogs first
    $delete_blogs_sql = "DELETE FROM blogs WHERE user_id = $user_id";
    $conn->query($delete_blogs_sql);
    
    // Delete user's comments
    $delete_comments_sql = "DELETE FROM comments WHERE user_id = $user_id";
    $conn->query($delete_comments_sql);
    
    // Delete user's likes
    $delete_likes_sql = "DELETE FROM likes WHERE user_id = $user_id";
    $conn->query($delete_likes_sql);
    
    // Delete user's profile image if exists
    if ($user['profile_image']) {
        $profile_image_path = '../uploads/profile/' . $user['profile_image'];
        if (file_exists($profile_image_path)) {
            unlink($profile_image_path);
        }
    }
    
    // Delete the user
    $delete_user_sql = "DELETE FROM users WHERE id = $user_id";
    $conn->query($delete_user_sql);
    
    // Commit transaction
    $conn->commit();
    
    show_message('success', "User '{$user['full_name']}' and all their associated data have been deleted successfully.");
    
} catch (Exception $e) {
    // Rollback on error
    $conn->rollback();
    show_message('error', 'Error deleting user: ' . $e->getMessage());
}

redirect('dashboard.php');
?>
