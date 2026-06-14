<?php
require_once 'backend/db_connect.php';
require_once 'backend/blog/blog_functions.php';

// Check if user is logged in
if (!is_logged_in()) {
    show_message('error', 'Please login to edit blogs');
    redirect('login.php');
}

// Check if blog ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    show_message('error', 'Blog not found');
    redirect('my_blogs.php');
}

$blog_id = clean_input($_GET['id']);
$user_id = get_user_id();
$blog = get_blog_by_id($blog_id);

// Check if user owns the blog
if (!$blog || $blog['user_id'] != $user_id) {
    show_message('error', 'You don\'t have permission to edit this blog');
    redirect('my_blogs.php');
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = clean_input($_POST['title']);
    $short_description = clean_input($_POST['short_description']);
    $content = $_POST['content'];
    $category_id = clean_input($_POST['category_id']);
    $tags = clean_input($_POST['tags']);
    $action = clean_input($_POST['action']); // 'draft' or 'submit'
    
    // Validation
    if (empty($title) || empty($content) || empty($category_id)) {
        show_message('error', 'Title, content, and category are required');
    } else {
        // Handle image upload
        $image = null; // Default to no image
        if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $upload_result = upload_file($_FILES['image'], 'uploads/blogs/');
            if ($upload_result['success']) {
                $image = $upload_result['filename'];
            } else {
                show_message('error', $upload_result['error']);
            }
        } elseif (!empty($blog['image'])) {
            // Keep existing image if no new image uploaded
            $image = $blog['image'];
        }
        
        // Update blog
        $result = update_blog($blog_id, $title, $category_id, $short_description, $content, $tags, $image);
        
        if ($result['success']) {
            // Handle different actions
            if ($action == 'submit' && $blog['status'] == 'draft') {
                update_blog_status($blog_id, 'published');
                show_message('success', 'Blog updated and published successfully! It is now live and searchable.');
            } elseif ($action == 'update' && $blog['status'] == 'published') {
                show_message('success', 'Published blog updated successfully! Changes are now live.');
            } elseif ($action == 'draft' && $blog['status'] == 'draft') {
                show_message('success', 'Blog saved as draft!');
            } else {
                show_message('success', 'Blog updated successfully!');
            }
            redirect('my_blogs.php');
        } else {
            show_message('error', $result['error']);
        }
    }
}

// Get categories for dropdown
$categories_sql = "SELECT * FROM categories ORDER BY category_name";
$categories_result = $conn->query($categories_sql);
$categories = [];
if ($categories_result) {
    while ($row = $categories_result->fetch_assoc()) {
        $categories[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Blog - The BlogHub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-bs5.min.css" rel="stylesheet">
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
                <li><a href="profile.php" class="nav-link">Profile</a></li>
                <li><a href="backend/auth/logout.php" class="nav-link">Logout</a></li>
            </ul>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container py-4">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="blog-form">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h2><i class="fas fa-edit me-2"></i>Edit Blog</h2>
                        <div>
                            <span class="status-badge status-<?php echo $blog['status']; ?> me-2">
                                <?php echo ucfirst($blog['status']); ?>
                            </span>
                            <a href="my_blogs.php" class="btn btn-secondary">
                                <i class="fas fa-arrow-left me-2"></i>Back to My Blogs
                            </a>
                        </div>
                    </div>

                    <?php display_message(); ?>

                    <form method="POST" action="" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label for="title" class="form-label">Blog Title *</label>
                            <input type="text" class="form-control" id="title" name="title" 
                                   value="<?php echo htmlspecialchars($blog['title']); ?>" required>
                        </div>

                        <div class="mb-3">
                            <label for="short_description" class="form-label">Short Description</label>
                            <textarea class="form-control" id="short_description" name="short_description" 
                                      rows="3"><?php echo htmlspecialchars($blog['short_description']); ?></textarea>
                            <div class="form-text">This will appear in blog listings and search results.</div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="category_id" class="form-label">Category *</label>
                                <select class="form-select" id="category_id" name="category_id" required>
                                    <option value="">Select a category</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?php echo $category['id']; ?>" 
                                                <?php echo $blog['category_id'] == $category['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($category['category_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="tags" class="form-label">Tags</label>
                                <input type="text" class="form-control" id="tags" name="tags" 
                                       value="<?php echo htmlspecialchars($blog['tags']); ?>">
                                <div class="form-text">Separate tags with commas.</div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="image" class="form-label">Featured Image</label>
                            <input type="file" class="form-control" id="image" name="image" 
                                   accept="image/*">
                            <div class="form-text">Leave empty to keep current image. Recommended size: 1200x600px.</div>
                            <?php if ($blog['image']): ?>
                                <div class="mt-2">
                                    <small class="text-muted">Current image:</small><br>
                                    <img src="uploads/blogs/<?php echo htmlspecialchars($blog['image']); ?>" 
                                         class="img-thumbnail mt-1" style="max-height: 100px;" alt="Current image">
                                </div>
                            <?php endif; ?>
                            <div id="imagePreview" class="mt-2"></div>
                        </div>

                        <div class="mb-4">
                            <label for="content" class="form-label">Blog Content *</label>
                            <textarea class="form-control" id="content" name="content" required><?php echo $blog['content']; ?></textarea>
                            <div class="form-text">Edit your blog content here.</div>
                        </div>

                        <div class="d-flex justify-content-between">
                            <div>
                                <?php if ($blog['status'] == 'draft'): ?>
                                    <button type="submit" name="action" value="draft" class="btn btn-outline-primary">
                                        <i class="fas fa-save me-2"></i>Save as Draft
                                    </button>
                                    <button type="submit" name="action" value="submit" class="btn btn-success ms-2">
                                        <i class="fas fa-paper-plane me-2"></i>Publish Now
                                    </button>
                                <?php else: ?>
                                    <button type="submit" name="action" value="update" class="btn btn-primary">
                                        <i class="fas fa-edit me-2"></i>Update Published Blog
                                    </button>
                                <?php endif; ?>
                            </div>
                            <a href="my_blogs.php" class="btn btn-secondary">Cancel</a>
                        </div>
                    </form>
                </div>

                <!-- Blog Info -->
                <div class="card mt-4">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>Blog Information</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>Created:</strong> <?php echo date('M j, Y H:i', strtotime($blog['created_at'])); ?></p>
                                <p><strong>Last Updated:</strong> <?php echo date('M j, Y H:i', strtotime($blog['updated_at'])); ?></p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Status:</strong> <span class="status-badge status-<?php echo $blog['status']; ?>"><?php echo ucfirst($blog['status']); ?></span></p>
                            </div>
                        </div>
                        <?php if ($blog['status'] == 'pending'): ?>
                            <div class="alert alert-warning mt-3">
                                <i class="fas fa-clock me-2"></i>
                                This blog is currently pending approval. You can edit it, but changes will require re-approval.
                            </div>
                        <?php elseif ($blog['status'] == 'published'): ?>
                            <div class="alert alert-success mt-3">
                                <i class="fas fa-globe me-2"></i>
                                This blog is published and live on the site. You can edit it, but changes will require re-publishing.
                            </div>
                        <?php elseif ($blog['status'] == 'rejected'): ?>
                            <div class="alert alert-danger mt-3">
                                <i class="fas fa-times-circle me-2"></i>
                                This blog was rejected. You can edit and resubmit for approval.
                            </div>
                        <?php endif; ?>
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
    <script src="https://cdn.jsdelivr.net/npm/jquery@3.6.0/dist/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-bs5.min.js"></script>
    <script>
        // Initialize Summernote editor
        $(document).ready(function() {
            $('#content').summernote({
                height: 300,
                toolbar: [
                    ['style', ['style']],
                    ['font', ['bold', 'italic', 'underline', 'clear']],
                    ['fontname', ['fontname']],
                    ['color', ['color']],
                    ['para', ['ul', 'ol', 'paragraph']],
                    ['table', ['table']],
                    ['insert', ['link', 'picture', 'video']],
                    ['view', ['fullscreen', 'codeview', 'help']]
                ]
            });
        });

        // Image preview
        document.getElementById('image').addEventListener('change', function(e) {
            const file = e.target.files[0];
            const preview = document.getElementById('imagePreview');
            
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.innerHTML = `
                        <img src="${e.target.result}" class="img-thumbnail mt-2" style="max-height: 200px;">
                        <p class="text-muted mt-2">New image preview</p>
                    `;
                };
                reader.readAsDataURL(file);
            } else {
                preview.innerHTML = '';
            }
        });

        // Auto-save functionality
        let autoSaveTimer;
        function autoSave() {
            clearTimeout(autoSaveTimer);
            autoSaveTimer = setTimeout(function() {
                const content = $('#content').summernote('code');
                const title = $('#title').val();
                
                if (title || content) {
                    console.log('Auto-saving draft...');
                    // You can implement auto-save here if needed
                }
            }, 30000);
        }

        // Auto-save on content change
        $('#content').on('summernote.change', function() {
            autoSave();
        });

        $('#title').on('input', function() {
            autoSave();
        });
    </script>
</body>
</html>
