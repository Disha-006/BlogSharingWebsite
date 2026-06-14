<?php
require_once '../backend/db_connect.php';

// If already logged in as admin, redirect to dashboard
if (is_logged_in() && is_admin()) {
    redirect('/BLOGSSS/admin/dashboard.php');
}

// Handle admin login form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    require_once '../backend/auth/auth_functions.php';
    
    $email_or_username = clean_input($_POST['email_or_username']);
    $password = $_POST['password'];
    
    $result = login_user($email_or_username, $password);
    
    if ($result['success']) {
        if ($result['user']['role'] == 'admin') {
            show_message('success', 'Welcome back, Admin!');
            redirect('/BLOGSSS/admin/dashboard.php');
        } else {
            show_message('error', 'Access denied. Admin privileges required.');
        }
    } else {
        show_message('error', $result['error']);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - The BlogHub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">
</head>
<body class="bg-light">
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="../index.php">
                <i class="fas fa-blog me-2"></i>The BlogHub
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="../index.php"><i class="fas fa-home me-1"></i>Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../login.php"><i class="fas fa-sign-in-alt me-1"></i>User Login</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Admin Login Form -->
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-4">
                <div class="card shadow border-danger">
                    <div class="card-body">
                        <div class="text-center mb-4">
                            <i class="fas fa-user-shield fa-4x text-danger mb-3"></i>
                            <h3>Admin Login</h3>
                            <p class="text-muted">Administrator Access Only</p>
                        </div>

                        <?php display_message(); ?>

                        <form method="POST" action="">
                            <div class="mb-3">
                                <label for="email_or_username" class="form-label">Email or Username</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                    <input type="text" class="form-control" id="email_or_username" 
                                           name="email_or_username" required 
                                           placeholder="Enter admin credentials">
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="password" class="form-label">Password</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                    <input type="password" class="form-control" id="password" 
                                           name="password" required placeholder="Enter admin password">
                                    <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="mb-3 form-check">
                                <input type="checkbox" class="form-check-input" id="remember">
                                <label class="form-check-label" for="remember">Remember me</label>
                            </div>

                            <button type="submit" class="btn btn-danger w-100 mb-3">
                                <i class="fas fa-shield-alt me-2"></i>Admin Login
                            </button>

                            <div class="text-center">
                                <p><small class="text-muted">
                                    Default Admin: admin / admin123
                                </small></p>
                                <p><a href="../login.php">User Login</a></p>
                                <p><a href="../index.php">Back to Site</a></p>
                            </div>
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
        // Toggle password visibility
        document.getElementById('togglePassword').addEventListener('click', function() {
            const passwordInput = document.getElementById('password');
            const icon = this.querySelector('i');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        });

        // Add security warning
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.querySelector('form');
            form.addEventListener('submit', function(e) {
                const username = document.getElementById('email_or_username').value;
                const password = document.getElementById('password').value;
                
                if (username.length < 3 || password.length < 6) {
                    e.preventDefault();
                    alert('Please enter valid admin credentials');
                }
            });
        });
    </script>
</body>
</html>
