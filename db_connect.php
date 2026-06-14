<?php
// Database Configuration
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'blog_website';

// Create connection
$conn = new mysqli($host, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set charset to utf8mb4
$conn->set_charset("utf8mb4");

// Start session
session_start();

// Helper functions
function clean_input($data) {
    global $conn;
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $conn->real_escape_string($data);
}

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function is_admin() {
    return isset($_SESSION['role']) && $_SESSION['role'] == 'admin';
}

function get_user_id() {
    return $_SESSION['user_id'] ?? null;
}

function get_username() {
    return $_SESSION['username'] ?? 'Guest';
}

function redirect($url) {
    header("Location: $url");
    exit();
}

function show_message($type, $message) {
    $_SESSION['message'] = [
        'type' => $type,
        'text' => $message
    ];
}

function display_message() {
    if (isset($_SESSION['message'])) {
        $msg = $_SESSION['message'];
        $alert_class = $msg['type'] == 'success' ? 'alert-success' : 'alert-danger';
        echo "<div class='alert $alert_class alert-dismissible fade show' role='alert'>
                {$msg['text']}
                <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
              </div>";
        unset($_SESSION['message']);
    }
}

function upload_file($file, $target_dir, $max_size = 5000000) {
    $target_file = $target_dir . basename($file["name"]);
    $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
    
    // Check file size
    if ($file["size"] > $max_size) {
        return ["success" => false, "error" => "File is too large."];
    }
    
    // Allow certain file formats
    if($imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg" && $imageFileType != "gif") {
        return ["success" => false, "error" => "Only JPG, JPEG, PNG & GIF files are allowed."];
    }
    
    // Generate unique filename
    $new_filename = uniqid() . '.' . $imageFileType;
    $target_file = $target_dir . $new_filename;
    
    if (move_uploaded_file($file["tmp_name"], $target_file)) {
        return ["success" => true, "filename" => $new_filename];
    } else {
        return ["success" => false, "error" => "Error uploading file."];
    }
}
?>
