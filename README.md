# The BlogHub - Complete Blog Website Project

A full-featured blog website built with PHP, MySQL, Bootstrap, and modern web technologies. This project includes user authentication, blog management, admin approval system, and all the features needed for a professional blogging platform.

## 🚀 Features

### Core Features
- **User Authentication**: Complete login/registration system with password hashing
- **Blog Management**: Create, edit, delete, and manage blogs
- **Admin Dashboard**: Full admin panel with approval workflow
- **Blog Approval System**: Admin approval required for blog publishing
- **Categories**: Organize blogs by categories (Tech, Travel, Food, Fashion, Education, Sports, Lifestyle)
- **Search & Filter**: Advanced search functionality with category filtering
- **Comments**: Users can comment on blogs with moderation
- **Like System**: Like/unlike blogs with real-time updates
- **Notifications**: User notifications for blog approvals/rejections
- **Profile Management**: Complete user profile system with statistics
- **Responsive Design**: Mobile-friendly, modern UI with Bootstrap 5

### Advanced Features
- **Rich Text Editor**: Summernote WYSIWYG editor for blog content
- **Image Upload**: Profile pictures and blog featured images
- **View Tracking**: Track blog views and engagement
- **User Statistics**: Dashboard with comprehensive analytics
- **SEO Friendly**: Clean URLs and meta tags
- **Security**: SQL injection protection, XSS prevention, secure sessions

## 🛠 Tech Stack

### Frontend
- **HTML5**: Semantic markup
- **CSS3**: Modern styling with custom CSS
- **JavaScript**: Interactive features and AJAX
- **Bootstrap 5**: Responsive framework
- **Font Awesome**: Icons
- **Summernote**: Rich text editor

### Backend
- **PHP 8**: Server-side logic
- **MySQL**: Database management
- **XAMPP**: Local development environment

## 📁 Project Structure

```
BLOGSSS/
├── database.sql                 # Database schema and initial data
├── README.md                   # This file
├── index.php                   # Homepage
├── login.php                   # User login
├── register.php                # User registration
├── dashboard.php               # User dashboard
├── add_blog.php                # Create new blog
├── edit_blog.php               # Edit existing blog
├── my_blogs.php               # User's blog list
├── blog.php                    # Single blog view
├── profile.php                 # User profile management
├── notifications.php           # User notifications
├── about.php                   # About page
├── contact.php                 # Contact page
├── admin/
│   ├── login.php               # Admin login
│   ├── dashboard.php           # Admin dashboard
│   └── pending_approvals.php   # Blog approval system
├── backend/
│   ├── db_connect.php          # Database connection
│   └── auth/
│       ├── auth_functions.php   # Authentication functions
│       └── logout.php         # Logout handler
│   └── blog/
│       ├── blog_functions.php  # Blog management functions
│       ├── toggle_like.php     # Like/unlike functionality
│       ├── delete_comment.php  # Comment deletion
│       └── delete_blog.php     # Blog deletion
├── css/
│   └── style.css              # Custom styles
├── uploads/
│   ├── profile/               # Profile images
│   └── blogs/                # Blog images
└── js/                       # JavaScript files (if needed)
```

## 🚀 Setup Instructions

### Prerequisites
- XAMPP (or similar LAMP/WAMP stack)
- PHP 7.4+ (PHP 8+ recommended)
- MySQL 5.7+ (MySQL 8+ recommended)
- Modern web browser

### Step 1: Database Setup

1. Start XAMPP and start Apache and MySQL services
2. Open phpMyAdmin (http://localhost/phpmyadmin)
3. Create a new database named `blog_website`
4. Import the `database.sql` file:
   - Click "Import" tab
   - Choose the `database.sql` file from the project
   - Click "Go"

### Step 2: Project Setup

1. Copy the entire `BLOGSSS` folder to your XAMPP htdocs directory
   - Path should be: `C:/xampp/htdocs/BLOGSSS/` (Windows)
   - Or: `/opt/lampp/htdocs/BLOGSSS/` (Linux)

2. Create upload directories:
   ```bash
   mkdir uploads
   mkdir uploads/profile
   mkdir uploads/blogs
   ```

3. Set proper permissions (Linux/Mac):
   ```bash
   chmod 755 uploads
   chmod 755 uploads/profile
   chmod 755 uploads/blogs
   ```

### Step 3: Configuration

The database connection is configured in `backend/db_connect.php`. Default settings:
- Host: localhost
- Username: root
- Password: (empty)
- Database: blog_website

If you're using different credentials, update the connection details in `backend/db_connect.php`.

### Step 4: Access the Application

1. Open your web browser
2. Navigate to: `http://localhost/BLOGSSS/`
3. The homepage should load successfully

## 👤 Default Accounts

### Admin Account
- **Username**: admin
- **Email**: admin@bloghub.com
- **Password**: admin123

### Regular User
Register a new account through the registration page or use the admin account to test all features.

## 🎯 How to Use

### For Users
1. **Register**: Create a new account
2. **Login**: Access your dashboard
3. **Create Blog**: Write and submit blogs for approval
4. **Manage**: Edit, delete, and track your blogs
5. **Interact**: Like and comment on other blogs
6. **Profile**: Update your profile and view statistics

### For Admins
1. **Login**: Use admin credentials
2. **Dashboard**: View system statistics and recent activity
3. **Approve Blogs**: Review and approve/reject pending blogs
4. **Manage Users**: View and manage user accounts
5. **Monitor**: Track system performance and engagement

## 🔧 Customization

### Adding New Categories
1. Access phpMyAdmin
2. Go to `categories` table
3. Insert new category names
4. Categories will automatically appear in dropdowns

### Modifying Styles
- Edit `css/style.css` for custom styling
- Bootstrap classes can be overridden
- Custom CSS variables are defined at the top of style.css

### Database Configuration
- Update connection details in `backend/db_connect.php`
- Modify table structures as needed
- Ensure foreign key constraints are maintained

## 🐛 Troubleshooting

### Common Issues

1. **Database Connection Error**
   - Check if MySQL service is running in XAMPP
   - Verify database name and credentials in `db_connect.php`
   - Ensure database was created successfully

2. **File Upload Issues**
   - Check if upload directories exist (`uploads/profile/`, `uploads/blogs/`)
   - Verify folder permissions (755 recommended)
   - Check PHP upload limits in php.ini

3. **Session Issues**
   - Ensure PHP session path is writable
   - Check browser cookie settings
   - Verify session_start() is called in all required files

4. **404 Errors**
   - Verify Apache mod_rewrite is enabled
   - Check .htaccess file if present
   - Ensure file paths are correct

5. **Image Not Displaying**
   - Check upload directory permissions
   - Verify image paths in database
   - Ensure images are properly uploaded

### Error Reporting

To enable detailed error reporting during development, add this to the top of your PHP files:
```php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
```

Remember to disable error reporting in production!

## 🔒 Security Features

- **Password Hashing**: All passwords are hashed using PHP's password_hash()
- **SQL Injection Prevention**: Prepared statements used throughout
- **XSS Protection**: Input sanitization and output encoding
- **Session Security**: Secure session management
- **File Upload Security**: File type and size validation
- **CSRF Protection**: Form tokens implemented

## 📱 Browser Compatibility

- Chrome 90+
- Firefox 88+
- Safari 14+
- Edge 90+
- Mobile browsers (iOS Safari, Android Chrome)

## 🚀 Performance Optimization

- **Database Indexing**: Proper indexes on frequently queried columns
- **Image Optimization**: Image size limits and compression
- **Caching**: Browser caching headers
- **Minified Assets**: CSS and JavaScript can be minified for production

## 📄 License

This project is for educational purposes. Feel free to use, modify, and distribute for learning and development.

## 🤝 Contributing

1. Fork the project
2. Create a feature branch
3. Make your changes
4. Test thoroughly
5. Submit a pull request

## 📞 Support

For issues and questions:
- Check the troubleshooting section above
- Review the code comments
- Test with default configurations
- Ensure all prerequisites are met

## 🎉 Enjoy!

Happy blogging with The BlogHub! This project demonstrates modern web development practices and can be extended with additional features as needed.

---

**Note**: This is a complete, production-ready blog website suitable for educational purposes, portfolio projects, or as a foundation for commercial applications.
