<?php
require_once 'backend/db_connect.php';

// Get latest approved blogs for homepage
$latest_blogs = [];
$categories = [];

// Fetch categories
$cat_sql = "SELECT * FROM categories ORDER BY category_name";
$cat_result = $conn->query($cat_sql);
if ($cat_result) {
    while ($row = $cat_result->fetch_assoc()) {
        $categories[] = $row;
    }
}

// Fetch latest published blogs with likes count - more flexible query
$blog_sql = "SELECT b.*, u.username, u.profile_image, c.category_name,
             (SELECT COUNT(*) FROM likes WHERE blog_id = b.id) as likes_count
             FROM blogs b 
             LEFT JOIN users u ON b.user_id = u.id 
             LEFT JOIN categories c ON b.category_id = c.id 
             WHERE b.status IN ('published', 'approved') 
             ORDER BY b.created_at DESC";

// Debug: Show the query and check for errors
error_log("Blog SQL: " . $blog_sql);

// First, let's check what's actually in the blogs table
$debug_sql = "SELECT id, title, status FROM blogs ORDER BY created_at DESC LIMIT 10";
$debug_result = $conn->query($debug_sql);
error_log("Debug SQL: " . $debug_sql);
if ($debug_result) {
    while ($row = $debug_result->fetch_assoc()) {
        error_log("Blog in DB: ID=" . $row['id'] . ", Title=" . $row['title'] . ", Status=" . $row['status']);
    }
}

$blog_result = $conn->query($blog_sql);

if (!$blog_result) {
    error_log("Query failed: " . $conn->error);
} else {
    error_log("Query successful, found " . $blog_result->num_rows . " rows");
    while ($row = $blog_result->fetch_assoc()) {
        $latest_blogs[] = $row;
        error_log("Blog found: " . $row['title'] . " (status: " . $row['status'] . ")");
    }
}

// Handle search
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search_term = clean_input($_GET['search']);
    $search_sql = "SELECT b.*, u.username, u.profile_image, c.category_name 
                   FROM blogs b 
                   JOIN users u ON b.user_id = u.id 
                   JOIN categories c ON b.category_id = c.id 
                   WHERE b.status = 'published' AND 
                         (b.title LIKE '%$search_term%' OR 
                          b.content LIKE '%$search_term%' OR 
                          u.username LIKE '%$search_term%' OR 
                          c.category_name LIKE '%$search_term%')
                   ORDER BY b.created_at DESC";
    $blog_result = $conn->query($search_sql);
    $latest_blogs = [];
    if ($blog_result) {
        while ($row = $blog_result->fetch_assoc()) {
            $latest_blogs[] = $row;
        }
    }
}

// Handle category filter
if (isset($_GET['category']) && !empty($_GET['category'])) {
    $category_id = clean_input($_GET['category']);
    $cat_blog_sql = "SELECT b.*, u.username, u.profile_image, c.category_name 
                     FROM blogs b 
                     JOIN users u ON b.user_id = u.id 
                     JOIN categories c ON b.category_id = c.id 
                     WHERE b.status = 'published' AND b.category_id = $category_id 
                     ORDER BY b.created_at DESC";
    $blog_result = $conn->query($cat_blog_sql);
    $latest_blogs = [];
    if ($blog_result) {
        while ($row = $blog_result->fetch_assoc()) {
            $latest_blogs[] = $row;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>The BlogHub - Modern Blogging Platform</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="css/interface.css" rel="stylesheet">
</head>
<body>
    <!-- Modern Navigation -->
    <nav class="navbar-modern">
        <div class="nav-container">
            <a href="home.php" class="nav-brand">
                <i class="fas fa-pen-fancy"></i>
                BlogHub
            </a>
            <ul class="nav-links">
                <?php if (is_logged_in()): ?>
                    <?php if (is_admin()): ?>
                        <li><a href="admin/dashboard.php" class="nav-link">Admin</a></li>
                    <?php else: ?>
                        <li><a href="dashboard.php" class="nav-link">Dashboard</a></li>
                    <?php endif; ?>
                    <li><a href="backend/auth/logout.php" class="nav-link">Logout</a></li>
                <?php else: ?>
                    <li><a href="login.php" class="nav-link">Login</a></li>
                    <li><a href="register.php" class="nav-link">Register</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-modern">
        <div class="hero-content">
            <h1 class="hero-title">Share Your Story With The World</h1>
            <p class="hero-subtitle">Join thousands of writers sharing their thoughts, ideas, and experiences on BlogHub</p>
            
            <!-- Search Section -->
            <div class="search-modern">
                <form method="GET" action="home.php">
                    <input type="text" class="search-input" name="search" 
                           placeholder="Search blogs, topics, or authors..." 
                           value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                    <button type="submit" class="search-btn">
                        <i class="fas fa-search"></i>
                    </button>
                </form>
            </div>
        </div>
    </section>

    <!-- Categories Section -->
    <section id="categories" class="py-5">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="display-4 fw-bold">Explore Categories</h2>
                <p class="lead text-muted">Find content that interests you</p>
            </div>
            
            <div class="grid-modern">
                <?php 
                $category_classes = ['tech', 'travel', 'food', 'fashion', 'education', 'sports', 'lifestyle'];
                $category_icons = ['laptop-code', 'plane', 'utensils', 'tshirt', 'graduation-cap', 'football-ball', 'heart'];
                foreach ($categories as $index => $category): 
                    $class = $category_classes[$index % count($category_classes)];
                    $icon = $category_icons[$index % count($category_icons)];
                ?>
                    <div class="card-modern" onclick="window.location.href='home.php?category=<?php echo $category['id']; ?>'">
                        <div class="card-body text-center">
                            <div class="mb-3">
                                <div style="width: 60px; height: 60px; background: var(--primary); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto;">
                                    <i class="fas fa-<?php echo $icon; ?> text-white fa-2x"></i>
                                </div>
                            </div>
                            <h3 class="card-title"><?php echo htmlspecialchars($category['category_name']); ?></h3>
                            <p class="card-description">Discover amazing stories in <?php echo htmlspecialchars($category['category_name']); ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Latest Blogs Section -->
    <section class="py-5" style="background-color: var(--light);">
        <div class="container">

            
            <div class="text-center mb-5">
                <h2 class="display-4 fw-bold">
                    <?php 
                    if (isset($_GET['search'])) {
                        echo "Search Results";
                    } elseif (isset($_GET['category'])) {
                        echo "Category: " . htmlspecialchars($categories[array_search($_GET['category'], array_column($categories, 'id'))]['category_name']);
                    } else {
                        echo "Latest Published Blogs";
                    }
                    ?>
                </h2>
                <p class="lead text-muted">
                    <?php 
                    if (isset($_GET['search'])) {
                        echo "Found " . count($latest_blogs) . " results for \"" . htmlspecialchars($_GET['search']) . "\"";
                    } else {
                        echo "Fresh content from our community (" . count($latest_blogs) . " blogs found)";
                    }
                    ?>
                </p>
                <?php if (isset($_GET['search']) || isset($_GET['category'])): ?>
                    <a href="home.php" class="btn-outline">
                        <i class="fas fa-times me-2"></i>Clear Filter
                    </a>
                <?php endif; ?>
            </div>

            <?php if (empty($latest_blogs)): ?>
                <div class="text-center py-5">
                    <div style="width: 100px; height: 100px; background: var(--light); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 2rem;">
                        <i class="fas fa-search fa-3x text-muted"></i>
                    </div>
                    <h3>No stories found</h3>
                    <p class="text-muted">Try searching with different keywords or browse categories.</p>
                </div>
            <?php else: ?>
                <div class="grid-modern">
                    <?php foreach ($latest_blogs as $blog): ?>
                        <div class="card-modern">
                            <?php if ($blog['image']): ?>
                                <img src="uploads/blogs/<?php echo htmlspecialchars($blog['image']); ?>" 
                                     class="card-image" alt="<?php echo htmlspecialchars($blog['title']); ?>">
                            <?php else: ?>
                                <div class="card-image" style="background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%); display: flex; align-items: center; justify-content: center;">
                                    <i class="fas fa-image fa-3x text-white"></i>
                                </div>
                            <?php endif; ?>
                            <div class="card-body">
                                <div class="card-meta">
                                    <span class="category-pill <?php echo $category_classes[array_search($blog['category_name'], array_column($categories, 'category_name')) % count($category_classes)]; ?>">
                                        <?php echo htmlspecialchars($blog['category_name']); ?>
                                    </span>
                                    <span><i class="fas fa-user me-1"></i><?php echo htmlspecialchars($blog['username']); ?></span>
                                    <span><i class="fas fa-clock me-1"></i><?php echo date('M j, Y', strtotime($blog['created_at'])); ?></span>
                                </div>
                                <h3 class="card-title"><?php echo htmlspecialchars($blog['title']); ?></h3>
                                <p class="card-description">
                                    <?php echo substr(htmlspecialchars($blog['short_description'] ?: strip_tags($blog['content'])), 0, 120) . '...'; ?>
                                </p>
                                <div class="card-footer">
                                    <div>
                                        <span class="text-muted"><i class="fas fa-eye me-1"></i><?php echo number_format($blog['views']); ?></span>
                                        <span class="text-muted ms-3"><i class="fas fa-heart me-1"></i><?php echo number_format($blog['likes_count']); ?></span>
                                    </div>
                                    <a href="blog.php?id=<?php echo $blog['id']; ?>" class="btn-modern">
                                        Read More <i class="fas fa-arrow-right ms-2"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Call to Action -->
    <section class="py-5">
        <div class="container">
            <div class="card-modern text-center" style="background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%); color: white;">
                <div class="card-body">
                    <h2 class="display-4 fw-bold mb-3">Ready to Share Your Story?</h2>
                    <p class="lead mb-4">Join our community of writers and start sharing your thoughts with the world.</p>
                    <?php if (is_logged_in()): ?>
                        <a href="add_blog.php" class="btn-modern" style="background: white; color: var(--primary);">
                            <i class="fas fa-pen me-2"></i>Write Your Story
                        </a>
                    <?php else: ?>
                        <a href="register.php" class="btn-modern" style="background: white; color: var(--primary);">
                            <i class="fas fa-user-plus me-2"></i>Join BlogHub
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Modern Footer -->
    <footer class="footer-modern">
        <div class="footer-content">
            <div class="footer-section">
                <h3>BlogHub</h3>
                <p>Your modern platform for sharing stories, ideas, and experiences with a global community.</p>
                <div class="d-flex gap-3 mt-3">
                    <a href="#"><i class="fab fa-facebook-f"></i></a>
                    <a href="#"><i class="fab fa-twitter"></i></a>
                    <a href="#"><i class="fab fa-instagram"></i></a>
                    <a href="#"><i class="fab fa-linkedin-in"></i></a>
                </div>
            </div>
            <div class="footer-section">
                <h3>Quick Links</h3>
                <div class="d-flex flex-column gap-2">
                    <a href="home.php">Home</a>
                    
                    <a href="register.php">Register</a>
                </div>
            </div>
            <div class="footer-section">
                <h3>Categories</h3>
                <div class="d-flex flex-column gap-2">
                    <?php foreach (array_slice($categories, 0, 5) as $category): ?>
                        <a href="home.php?category=<?php echo $category['id']; ?>">
                            <?php echo htmlspecialchars($category['category_name']); ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
           
        </div>
        <div class="footer-bottom">
            <p>&copy; 2024 BlogHub. All rights reserved. </p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });

        // Add fade-in animation to cards
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver(function(entries) {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('fade-in');
                }
            });
        }, observerOptions);

        document.querySelectorAll('.card-modern').forEach(card => {
            observer.observe(card);
        });
    </script>
</body>
</html>
