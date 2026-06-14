<?php
require_once 'backend/db_connect.php';

header('Content-Type: application/json');

// Get category ID from request
$category_id = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;

if ($category_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid category ID']);
    exit;
}

try {
    // Get blogs for the category with likes count
    $blogs_sql = "SELECT b.*, u.username, c.category_name,
                 (SELECT COUNT(*) FROM likes WHERE blog_id = b.id) as likes_count
                 FROM blogs b 
                 JOIN users u ON b.user_id = u.id 
                 JOIN categories c ON b.category_id = c.id 
                 WHERE b.category_id = ? AND b.status = 'published'
                 ORDER BY b.created_at DESC";
    
    $stmt = $conn->prepare($blogs_sql);
    $stmt->bind_param("i", $category_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $blogs = [];
    while ($row = $result->fetch_assoc()) {
        $blogs[] = $row;
    }
    
    echo json_encode([
        'success' => true,
        'blogs' => $blogs,
        'count' => count($blogs)
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching blogs: ' . $e->getMessage()
    ]);
}
?>
