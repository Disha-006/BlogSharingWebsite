<?php
require_once 'backend/db_connect.php';

// Check if user is logged in
if (!is_logged_in()) {
    show_message('error', 'Please login to create a blog');
    redirect('login.php');
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    require_once 'backend/blog/blog_functions.php';
    
    $user_id = get_user_id();
    
    // Debug: Check if user exists
    if (!$user_id) {
        show_message('error', 'User not logged in');
        redirect('login.php');
    }
    
    // Verify user exists in database
    $user_check_sql = "SELECT id FROM users WHERE id = ?";
    $user_check_stmt = $conn->prepare($user_check_sql);
    $user_check_stmt->bind_param("i", $user_id);
    $user_check_stmt->execute();
    $user_result = $user_check_stmt->get_result();
    
    if ($user_result->num_rows === 0) {
        // Clear session and redirect to login
        session_destroy();
        show_message('error', 'User account not found. Please login again.');
        redirect('login.php');
    }
    
    $title = clean_input($_POST['title']);
    $short_description = clean_input($_POST['short_description']);
    $content = $_POST['content'];
    $category_id = clean_input($_POST['category_id']);
    $tags = clean_input($_POST['tags']);
    $action = clean_input($_POST['action']); // 'draft' or 'submit'
    
    // Handle "Other" category
    if ($category_id === 'other') {
        $other_category = clean_input($_POST['other_category']);
        if (empty($other_category)) {
            show_message('error', 'Please specify the custom category name');
        } else {
            // Check if category already exists
            $check_sql = "SELECT id FROM categories WHERE category_name = ?";
            $check_stmt = $conn->prepare($check_sql);
            $check_stmt->bind_param("s", $other_category);
            $check_stmt->execute();
            $result = $check_stmt->get_result();
            
            if ($result->num_rows > 0) {
                // Category exists, use its ID
                $category_id = $result->fetch_assoc()['id'];
            } else {
                // Create new category
                $insert_sql = "INSERT INTO categories (category_name) VALUES (?)";
                $insert_stmt = $conn->prepare($insert_sql);
                $insert_stmt->bind_param("s", $other_category);
                
                if ($insert_stmt->execute()) {
                    $category_id = $conn->insert_id;
                    show_message('success', 'New category "' . htmlspecialchars($other_category) . '" created successfully!');
                } else {
                    show_message('error', 'Failed to create new category');
                    redirect('add_blog.php');
                }
            }
        }
    }
    
    // Validation
    if (empty($title) || empty($content) || empty($category_id)) {
        show_message('error', 'Title, content, and category are required');
    } else {
        // Handle image upload
        $image = null;
        if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $upload_result = upload_file($_FILES['image'], 'uploads/blogs/');
            if ($upload_result['success']) {
                $image = $upload_result['filename'];
            } else {
                show_message('error', $upload_result['error']);
            }
        }
        
        // Determine status
        $status = ($action == 'submit') ? 'published' : 'draft';
        
        // Create blog
        $result = create_blog($user_id, $title, $category_id, $short_description, $content, $tags, $image, $status);
        
        if ($result['success']) {
            if ($status == 'published') {
                show_message('success', 'Blog published successfully! It is now live and searchable.');
            } else {
                show_message('success', 'Blog saved as draft!');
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
    <title>Add Blog - The BlogHub</title>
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
                
                <li><a href="my_blogs.php" class="nav-link">My Blogs</a></li>
                <li><a href="profile.php" class="nav-link">Profile</a></li>
                <li><a href="backend/auth/logout.php" class="nav-link">Logout</a></li>
            </ul>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card-modern">
                    <div class="card-body">
                        <div class="blog-form-header">
                            <h2>
                                <i class="fas fa-pen me-2"></i>Create New Blog
                            </h2>
                            <p>Share your thoughts and stories with the world</p>
                        </div>

                        <?php display_message(); ?>

                        <form method="POST" action="" enctype="multipart/form-data">
                            <div class="blog-form-group">
                                <label class="blog-form-label">
                                    <i class="fas fa-heading me-2"></i>Blog Title *
                                </label>
                                <input type="text" class="blog-form-input" id="title" name="title" 
                                       placeholder="Enter an engaging title for your blog" required>
                            </div>

                            <div class="blog-form-group">
                                <label class="blog-form-label">
                                    <i class="fas fa-folder me-2"></i>Category *
                                </label>
                                <select class="blog-form-select" id="category_id" name="category_id" required onchange="toggleOtherCategory()">
                                    <option value="">Select a category</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?php echo $category['id']; ?>">
                                            <?php echo htmlspecialchars($category['category_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                    <option value="other">Other (Specify below)</option>
                                </select>
                            </div>

                            <div class="blog-form-group" id="other_category_group" style="display: none;">
                                <label class="blog-form-label">
                                    <i class="fas fa-plus me-2"></i>Custom Category *
                                </label>
                                <input type="text" class="blog-form-input" id="other_category" name="other_category" 
                                       placeholder="Enter your custom category name">
                                <div class="blog-form-help">Please specify the category you'd like to use.</div>
                            </div>

                            <div class="blog-form-group">
                                <label class="blog-form-label">
                                    <i class="fas fa-align-left me-2"></i>Short Description
                                </label>
                                <textarea class="blog-form-textarea" id="short_description" name="short_description" 
                                          rows="3" placeholder="Brief description for blog listings"></textarea>
                                <div class="blog-form-help">This will appear in blog listings and search results.</div>
                            </div>

                            <div class="blog-form-group">
                                <label class="blog-form-label">
                                    <i class="fas fa-edit me-2"></i>Blog Content *
                                </label>
                                <textarea class="blog-form-textarea" id="content" name="content" required 
                                          placeholder="Write your amazing blog content here..." rows="12"></textarea>
                            </div>

                            <div class="blog-form-group">
                                <label class="blog-form-label">
                                    <i class="fas fa-tags me-2"></i>Tags
                                </label>
                                <input type="text" class="blog-form-input" id="tags" name="tags" 
                                       placeholder="web, development, tutorial">
                                <div class="blog-form-help">Separate tags with commas.</div>
                            </div>

                            <div class="blog-form-group">
                                <label class="blog-form-label">
                                    <i class="fas fa-image me-2"></i>Featured Image
                                </label>
                                <input type="file" class="blog-form-input" id="image" name="image" 
                                       accept="image/*">
                            
                                <div class="blog-form-actions">
                                    <button type="submit" name="action" value="draft" class="btn-outline">
                                        <i class="fas fa-save me-2"></i>Save as Draft
                                    </button>
                                    <button type="submit" name="action" value="submit" class="btn-modern">
                                        <i class="fas fa-paper-plane me-2"></i>Publish Now
                                    </button>
                                </div>
                            </div>

                            <div class="blog-tips-card">
                                <h6>
                                    <i class="fas fa-info-circle me-2"></i>Writing Tips
                                </h6>
                                <ul>
                                    <li>Use clear and engaging titles</li>
                                    <li>Break content into paragraphs</li>
                                    <li>Add relevant images to enhance readability</li>
                                    <li>Use proper tags for better visibility</li>
                                    <li>Proofread before submitting</li>
                                </ul>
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
    <script src="https://cdn.jsdelivr.net/npm/jquery@3.6.0/dist/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-bs5.min.js"></script>
    <script>
        // Toggle custom category field
        function toggleOtherCategory() {
            const categorySelect = document.getElementById('category_id');
            const otherCategoryGroup = document.getElementById('other_category_group');
            const otherCategoryInput = document.getElementById('other_category');
            
            if (categorySelect.value === 'other') {
                otherCategoryGroup.style.display = 'block';
                otherCategoryInput.required = true;
            } else {
                otherCategoryGroup.style.display = 'none';
                otherCategoryInput.required = false;
                otherCategoryInput.value = '';
            }
        }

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
                ],
                callbacks: {
                    onImageUpload: function(files) {
                        for (let i = 0; i < files.length; i++) {
                            uploadImage(files[i]);
                        }
                    }
                }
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
                        <p class="text-muted mt-2">Image preview</p>
                    `;
                };
                reader.readAsDataURL(file);
            } else {
                preview.innerHTML = '';
            }
        });

        // Auto-save draft functionality
        let autoSaveTimer;
        function autoSave() {
            clearTimeout(autoSaveTimer);
            autoSaveTimer = setTimeout(function() {
                const content = $('#content').summernote('code');
                const title = $('#title').val();
                
                if (title || content) {
                    // You can implement auto-save here if needed
                    console.log('Auto-saving draft...');
                }
            }, 30000); // Auto-save after 30 seconds of inactivity
        }

        // Auto-save on content change
        $('#content').on('summernote.change', function() {
            autoSave();
        });

        $('#title').on('input', function() {
            autoSave();
        });

        // Character counter for title
        $('#title').on('input', function() {
            const maxLength = 100;
            const currentLength = $(this).val().length;
            const remaining = maxLength - currentLength;
            
            if (remaining < 0) {
                $(this).val($(this).val().substring(0, maxLength));
            }
        });
    </script>
</body>
</html>
