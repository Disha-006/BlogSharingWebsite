<?php
require_once '../backend/db_connect.php';

// Check if user is admin
if (!is_logged_in() || !is_admin()) {
    show_message('error', 'Access denied. Admin privileges required.');
    redirect('../login.php');
}

// Get blog ID from URL
$blog_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Validate blog ID
if ($blog_id <= 0) {
    show_message('error', 'Invalid blog ID.');
    redirect('dashboard.php');
}

// Get blog info before deletion
$blog_sql = "SELECT b.*, u.username FROM blogs b JOIN users u ON b.user_id = u.id WHERE b.id = $blog_id";
$blog_result = $conn->query($blog_sql);
$blog = $blog_result->fetch_assoc();

if (!$blog) {
    show_message('error', 'Blog not found.');
    redirect('dashboard.php');
}

// Start transaction for safety
$conn->begin_transaction();

try {
    // Delete blog's comments
    $delete_comments_sql = "DELETE FROM comments WHERE blog_id = $blog_id";
    $conn->query($delete_comments_sql);
    
    // Delete blog's likes
    $delete_likes_sql = "DELETE FROM likes WHERE blog_id = $blog_id";
    $conn->query($delete_likes_sql);
    
    // Delete blog's image if exists
    if ($blog['image']) {
        $blog_image_path = '../uploads/blogs/' . $blog['image'];
        if (file_exists($blog_image_path)) {
            unlink($blog_image_path);
        }
    }
    
    // Delete the blog
    $delete_blog_sql = "DELETE FROM blogs WHERE id = $blog_id";
    $conn->query($delete_blog_sql);
    
    // Commit transaction
    $conn->commit();
    
    show_message('success', "Blog '{$blog['title']}' by {$blog['username']} has been deleted successfully.");
    
} catch (Exception $e) {
    // Rollback on error
    $conn->rollback();
    show_message('error', 'Error deleting blog: ' . $e->getMessage());
}

redirect('dashboard.php');
?>
