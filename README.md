# Simple Blog Backend - PHP & MySQL

A secure, well-structured PHP backend for a simple blog system with user authentication and role-based access control.

## Features

- **User Authentication**: Secure registration and login with password hashing
- **Role-Based Access**: Admin and user roles with appropriate permissions
- **Blog Management**: Full CRUD operations for blog posts
- **Session Management**: Secure session handling
- **Security**: PDO prepared statements, input validation, and sanitization
- **RESTful API**: Clean API endpoints for frontend integration

## Requirements

- **XAMPP** (Apache, MySQL, PHP 7.4+)
- **PHP Extensions**: PDO, PDO_MySQL
- **MySQL Database**

## Installation

### 1. Setup XAMPP
1. Download and install [XAMPP](https://www.apachefriends.org/)
2. Start Apache and MySQL services
3. Open phpMyAdmin (http://localhost/phpmyadmin)

### 2. Create Database
1. In phpMyAdmin, create a new database named `simple_blog`
2. Import the `database.sql` file or run the SQL commands manually
3. The database will be created with sample data including:
   - Admin user: `admin@blog.com` / `admin123`
   - Regular user: `john@example.com` / `password123`
   - Sample blog posts

### 3. Configure Backend
1. Copy all backend files to your XAMPP `htdocs` directory:
   ```
   htdocs/
   ├── simple-blog-backend/
   │   ├── config/
   │   ├── auth/
   │   ├── admin/
   │   ├── posts/
   │   └── .htaccess
   ```

2. Update database configuration in `config/db.php` if needed:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'simple_blog');
   define('DB_USER', 'root');
   define('DB_PASS', ''); // Default XAMPP password is empty
   ```

### 4. Test Installation
Visit: `http://localhost/simple-blog-backend/auth/check_auth.php`
You should see: `{"authenticated":false,"user":null}`

## API Endpoints

### Authentication
- `POST /auth/register.php` - User registration
- `POST /auth/login.php` - User login
- `GET|POST /auth/logout.php` - User logout
- `GET /auth/check_auth.php` - Check authentication status

### Posts (Public)
- `GET /posts/get_posts.php` - Get all published posts
- `GET /posts/get_post.php?id={id}` - Get single post

### Admin Only
- `POST /admin/create_post.php` - Create new post
- `PUT|POST /admin/edit_post.php` - Edit existing post
- `DELETE|POST /admin/delete_post.php` - Delete post
- `GET /admin/get_stats.php` - Get dashboard statistics

## API Usage Examples

### Register User
```javascript
fetch('http://localhost/simple-blog-backend/auth/register.php', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/json',
    },
    body: JSON.stringify({
        name: 'John Doe',
        email: 'john@example.com',
        password: 'password123',
        confirmPassword: 'password123'
    })
});
```

### Login User
```javascript
fetch('http://localhost/simple-blog-backend/auth/login.php', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/json',
    },
    body: JSON.stringify({
        email: 'admin@blog.com',
        password: 'admin123'
    })
});
```

### Get Posts
```javascript
fetch('http://localhost/simple-blog-backend/posts/get_posts.php')
    .then(response => response.json())
    .then(data => console.log(data));
```

### Create Post (Admin)
```javascript
fetch('http://localhost/simple-blog-backend/admin/create_post.php', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/json',
    },
    body: JSON.stringify({
        title: 'My New Post',
        content: 'This is the content of my new post...',
        status: 'published'
    })
});
```

## Database Schema

### Users Table
```sql
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

### Posts Table
```sql
CREATE TABLE posts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    user_id INT NOT NULL,
    status ENUM('published', 'draft') DEFAULT 'published',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

## Security Features

- **Password Hashing**: Uses PHP's `password_hash()` with bcrypt
- **Prepared Statements**: All database queries use PDO prepared statements
- **Input Validation**: Comprehensive validation and sanitization
- **Session Security**: Secure session configuration and regeneration
- **Role-Based Access**: Admin-only endpoints protected
- **CORS Headers**: Configured for frontend integration
- **Error Handling**: Proper error logging and user-friendly messages

## File Structure

```
simple-blog-backend/
├── config/
│   └── db.php              # Database configuration and utilities
├── auth/
│   ├── register.php        # User registration
│   ├── login.php          # User login
│   ├── logout.php         # User logout
│   └── check_auth.php     # Authentication check
├── posts/
│   ├── get_posts.php      # Get all posts
│   └── get_post.php       # Get single post
├── admin/
│   ├── create_post.php    # Create post (admin)
│   ├── edit_post.php      # Edit post (admin)
│   ├── delete_post.php    # Delete post (admin)
│   └── get_stats.php      # Dashboard stats (admin)
├── .htaccess              # Security and configuration
├── database.sql           # Database schema and sample data
└── README.md             # This file
```

## Testing

### Test Credentials
- **Admin**: `admin@blog.com` / `admin123`
- **User**: `john@example.com` / `password123`

### Manual Testing
1. Test registration with new user data
2. Test login with valid/invalid credentials
3. Test post creation (admin only)
4. Test post retrieval (public)
5. Test authentication checks

## Troubleshooting

### Common Issues

1. **Database Connection Failed**
   - Check XAMPP MySQL is running
   - Verify database credentials in `config/db.php`
   - Ensure `simple_blog` database exists

2. **CORS Errors**
   - Check `.htaccess` file is present
   - Verify Apache mod_rewrite is enabled

3. **Session Issues**
   - Check PHP session configuration
   - Ensure cookies are enabled in browser

4. **Permission Errors**
   - Verify file permissions in htdocs directory
   - Check Apache error logs

### Debug Mode
To enable debug mode, add this to `config/db.php`:
```php
ini_set('display_errors', 1);
error_reporting(E_ALL);
```

## Production Considerations

Before deploying to production:

1. **Security**
   - Change default database credentials
   - Enable HTTPS
   - Update CORS origins to specific domains
   - Set secure session cookies

2. **Performance**
   - Enable PHP OPcache
   - Implement database connection pooling
   - Add caching layer (Redis/Memcached)

3. **Monitoring**
   - Set up error logging
   - Monitor database performance
   - Implement rate limiting

## License

This project is open source and available under the [MIT License](LICENSE).

## User Management (Admin)

The admin panel now includes comprehensive user management functionality:

### User Management Endpoints

- `GET /admin/get_users.php` - Get all users with pagination and filtering
- `GET /admin/get_user.php?id={id}` - Get single user details
- `POST /admin/create_user.php` - Create new user (admin only)
- `PUT|POST /admin/edit_user.php` - Edit existing user
- `DELETE|POST /admin/delete_user.php` - Delete user

### User Management Features

**📋 User Listing**
- Paginated user list with search functionality
- Filter by role (admin/user)
- Search by name or email
- Display post counts for each user
- Sort by registration date

**👤 User Details**
- Complete user profile information
- User statistics (total posts, published, drafts)
- Recent posts by user
- Account creation date

**✏️ User Editing**
- Update user name, email, and role
- Optional password reset
- Email uniqueness validation
- Role change restrictions (admin cannot demote themselves)

**🗑️ User Deletion**
- Safe user deletion with post cleanup
- Prevent self-deletion by admin
- Transaction-based deletion for data integrity
- Cascade deletion of user's posts

**➕ User Creation**
- Admin can create new users directly
- Set initial role (admin/user)
- Password validation and hashing
- Email uniqueness checking

### API Usage Examples

#### Get All Users
```javascript
fetch('http://localhost/simple-blog-backend/admin/get_users.php?limit=10&offset=0')
    .then(response => response.json())
    .then(data => console.log(data));
```

#### Search Users
```javascript
fetch('http://localhost/simple-blog-backend/admin/get_users.php?search=john&role=user')
    .then(response => response.json())
    .then(data => console.log(data));
```

#### Create New User
```javascript
fetch('http://localhost/simple-blog-backend/admin/create_user.php', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/json',
    },
    body: JSON.stringify({
        name: 'New User',
        email: 'newuser@example.com',
        password: 'password123',
        role: 'user'
    })
});
```

#### Edit User
```javascript
fetch('http://localhost/simple-blog-backend/admin/edit_user.php', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/json',
    },
    body: JSON.stringify({
        id: 5,
        name: 'Updated Name',
        email: 'updated@example.com',
        role: 'admin',
        password: 'newpassword123' // Optional
    })
});
```

#### Delete User
```javascript
fetch('http://localhost/simple-blog-backend/admin/delete_user.php', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/json',
    },
    body: JSON.stringify({
        id: 5
    })
});
```

### Security Features

**🔒 Admin-Only Access**
- All user management endpoints require admin authentication
- Role-based access control prevents unauthorized access

**🛡️ Safety Measures**
- Admin cannot delete their own account
- Admin cannot change their own role to user
- Email uniqueness validation across all operations
- Transaction-based operations for data integrity

**🔐 Data Protection**
- Password hashing for new/updated passwords
- Input validation and sanitization
- SQL injection prevention with prepared statements
- Proper error handling and logging

### Updated Dashboard Statistics

The admin dashboard now includes additional user statistics:
- Total users count
- Admin users count
- Regular users count
- Enhanced user management overview