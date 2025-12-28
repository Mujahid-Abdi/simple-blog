-- =====================================================
-- COMPLETE BLOG DATABASE WITH USER MANAGEMENT
-- =====================================================
-- This file contains everything needed for a complete blog system
-- Run this on a fresh database or it will handle existing tables safely

-- Create and use database
CREATE DATABASE IF NOT EXISTS simple_blog;
USE simple_blog;

-- =====================================================
-- CORE TABLES
-- =====================================================

-- Enhanced Users table with all features
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user') DEFAULT 'user',
    status ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
    email_verified BOOLEAN DEFAULT FALSE,
    last_login TIMESTAMP NULL,
    failed_login_attempts INT DEFAULT 0,
    locked_until TIMESTAMP NULL,
    profile_image VARCHAR(255) NULL,
    bio TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Indexes for better performance
    INDEX idx_email (email),
    INDEX idx_role (role),
    INDEX idx_status (status),
    INDEX idx_created_at (created_at)
);

-- Posts table
CREATE TABLE IF NOT EXISTS posts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    user_id INT NOT NULL,
    status ENUM('published', 'draft') DEFAULT 'published',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_status (status),
    INDEX idx_created_at (created_at)
);

-- =====================================================
-- SESSION MANAGEMENT
-- =====================================================

-- User Sessions table for tracking active sessions
CREATE TABLE IF NOT EXISTS user_sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    session_id VARCHAR(128) NOT NULL UNIQUE,
    ip_address VARCHAR(45) NOT NULL,
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at TIMESTAMP NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_session_id (session_id),
    INDEX idx_user_id (user_id),
    INDEX idx_expires_at (expires_at),
    INDEX idx_active (is_active)
);

-- =====================================================
-- ACTIVITY TRACKING
-- =====================================================

-- User Activity Log for tracking all user actions
CREATE TABLE IF NOT EXISTS user_activity_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    action VARCHAR(100) NOT NULL,
    description TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    metadata JSON NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_user_id (user_id),
    INDEX idx_action (action),
    INDEX idx_created_at (created_at)
);

-- =====================================================
-- SECURITY TOKENS
-- =====================================================

-- Password Reset Tokens
CREATE TABLE IF NOT EXISTS password_reset_tokens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token VARCHAR(255) NOT NULL UNIQUE,
    expires_at TIMESTAMP NOT NULL,
    used BOOLEAN DEFAULT FALSE,
    used_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_token (token),
    INDEX idx_user_id (user_id),
    INDEX idx_expires_at (expires_at)
);

-- Email Verification Tokens
CREATE TABLE IF NOT EXISTS email_verification_tokens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token VARCHAR(255) NOT NULL UNIQUE,
    expires_at TIMESTAMP NOT NULL,
    used BOOLEAN DEFAULT FALSE,
    used_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_token (token),
    INDEX idx_user_id (user_id)
);

-- =====================================================
-- PERMISSION SYSTEM
-- =====================================================

-- User Permissions (granular permissions)
CREATE TABLE IF NOT EXISTS user_permissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    category VARCHAR(50) DEFAULT 'general',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    INDEX idx_name (name),
    INDEX idx_category (category)
);

-- Role Permissions (default permissions for each role)
CREATE TABLE IF NOT EXISTS role_permissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    role ENUM('admin', 'user') NOT NULL,
    permission_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (permission_id) REFERENCES user_permissions(id) ON DELETE CASCADE,
    UNIQUE KEY unique_role_permission (role, permission_id),
    INDEX idx_role (role)
);

-- User Custom Permissions (individual user permission overrides)
CREATE TABLE IF NOT EXISTS user_custom_permissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    permission_id INT NOT NULL,
    granted BOOLEAN DEFAULT TRUE,
    granted_by INT NULL,
    reason TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (permission_id) REFERENCES user_permissions(id) ON DELETE CASCADE,
    FOREIGN KEY (granted_by) REFERENCES users(id) ON DELETE SET NULL,
    UNIQUE KEY unique_user_permission (user_id, permission_id),
    INDEX idx_user_id (user_id),
    INDEX idx_granted (granted)
);

-- =====================================================
-- USER PROFILES & SETTINGS
-- =====================================================

-- User Profile Settings
CREATE TABLE IF NOT EXISTS user_profile_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    timezone VARCHAR(50) DEFAULT 'UTC',
    language VARCHAR(10) DEFAULT 'en',
    theme ENUM('light', 'dark', 'auto') DEFAULT 'light',
    notifications_email BOOLEAN DEFAULT TRUE,
    notifications_browser BOOLEAN DEFAULT TRUE,
    privacy_profile_public BOOLEAN DEFAULT FALSE,
    privacy_show_email BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- =====================================================
-- SECURITY & AUDIT
-- =====================================================

-- Login Attempts (for security monitoring)
CREATE TABLE IF NOT EXISTS login_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(100) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    user_agent TEXT,
    success BOOLEAN DEFAULT FALSE,
    failure_reason VARCHAR(100) NULL,
    attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    INDEX idx_email (email),
    INDEX idx_ip_address (ip_address),
    INDEX idx_attempted_at (attempted_at),
    INDEX idx_success (success)
);

-- Admin Actions Log (for auditing admin activities)
CREATE TABLE IF NOT EXISTS admin_actions_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_user_id INT NOT NULL,
    action VARCHAR(100) NOT NULL,
    target_type ENUM('user', 'post', 'system') NOT NULL,
    target_id INT NULL,
    old_values JSON NULL,
    new_values JSON NULL,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (admin_user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_admin_user_id (admin_user_id),
    INDEX idx_action (action),
    INDEX idx_target (target_type, target_id),
    INDEX idx_created_at (created_at)
);

-- =====================================================
-- SAMPLE DATA INSERTION
-- =====================================================

-- Insert default permissions
INSERT IGNORE INTO user_permissions (name, description, category) VALUES
-- Content Management
('create_posts', 'Create new blog posts', 'content'),
('edit_own_posts', 'Edit own blog posts', 'content'),
('edit_all_posts', 'Edit any blog posts', 'content'),
('delete_own_posts', 'Delete own blog posts', 'content'),
('delete_all_posts', 'Delete any blog posts', 'content'),
('publish_posts', 'Publish blog posts', 'content'),

-- User Management
('view_users', 'View user list', 'users'),
('create_users', 'Create new users', 'users'),
('edit_users', 'Edit user accounts', 'users'),
('delete_users', 'Delete user accounts', 'users'),
('manage_user_roles', 'Change user roles', 'users'),
('suspend_users', 'Suspend/unsuspend users', 'users'),

-- Administration
('view_admin_dashboard', 'Access admin dashboard', 'admin'),
('view_analytics', 'View site analytics', 'admin'),
('manage_settings', 'Manage system settings', 'admin'),
('view_logs', 'View system logs', 'admin'),
('manage_permissions', 'Manage user permissions', 'admin'),

-- Moderation
('moderate_comments', 'Moderate user comments', 'moderation'),
('moderate_content', 'Moderate user content', 'moderation');

-- Assign all permissions to admin role
INSERT IGNORE INTO role_permissions (role, permission_id) 
SELECT 'admin', id FROM user_permissions;

-- Assign basic permissions to user role
INSERT IGNORE INTO role_permissions (role, permission_id) 
SELECT 'user', id FROM user_permissions 
WHERE name IN ('create_posts', 'edit_own_posts', 'delete_own_posts');

-- Insert default admin user (password: admin123)
INSERT IGNORE INTO users (name, email, password, role, status, email_verified) VALUES 
('Admin User', 'admin@blog.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'active', TRUE);

-- Insert sample user (password: password123)
INSERT IGNORE INTO users (name, email, password, role, status, email_verified) VALUES 
('John Doe', 'john@example.com', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'user', 'active', TRUE);

-- Insert sample posts
INSERT IGNORE INTO posts (title, content, user_id, status) VALUES 
('Getting Started with Web Development', 'Web development is an exciting field that combines creativity with technical skills. In this comprehensive guide, we will explore the fundamentals of HTML, CSS, and JavaScript. Whether you are a complete beginner or looking to refresh your knowledge, this post will provide you with the essential building blocks for creating modern web applications.', 1, 'published'),
('The Future of JavaScript Frameworks', 'JavaScript frameworks continue to evolve at a rapid pace, with new tools and libraries emerging regularly. In this analysis, we examine the current landscape of popular frameworks like React, Vue, and Angular, while also looking at emerging technologies that might shape the future of web development.', 1, 'published'),
('CSS Grid vs Flexbox: When to Use Each', 'Understanding when to use CSS Grid versus Flexbox is crucial for modern web layout design. Both are powerful tools, but they excel in different scenarios. CSS Grid is perfect for two-dimensional layouts where you need precise control over both rows and columns.', 1, 'published'),
('Building Responsive Web Applications', 'Responsive design is no longer optional in today\'s multi-device world. This comprehensive tutorial covers mobile-first design principles, flexible grid systems, and media query strategies that ensure your applications work seamlessly across all screen sizes.', 1, 'published'),
('Advanced JavaScript Patterns', 'Take your JavaScript skills to the next level with advanced programming patterns and techniques. This in-depth exploration covers module patterns, closures, prototypal inheritance, and modern ES6+ features that can make your code more maintainable and efficient.', 1, 'draft');

-- Insert default profile settings for users
INSERT IGNORE INTO user_profile_settings (user_id) 
SELECT id FROM users;

-- =====================================================
-- USEFUL VIEWS FOR USER MANAGEMENT
-- =====================================================

-- Drop views if they exist
DROP VIEW IF EXISTS user_summary;
DROP VIEW IF EXISTS recent_user_activity;

-- View for user summary with permissions
CREATE VIEW user_summary AS
SELECT 
    u.id,
    u.name,
    u.email,
    u.role,
    u.status,
    u.email_verified,
    u.last_login,
    u.failed_login_attempts,
    u.created_at,
    COUNT(DISTINCT p.id) as post_count,
    COUNT(DISTINCT s.id) as active_sessions
FROM users u
LEFT JOIN posts p ON u.id = p.user_id
LEFT JOIN user_sessions s ON u.id = s.user_id AND s.is_active = TRUE AND s.expires_at > NOW()
GROUP BY u.id, u.name, u.email, u.role, u.status, u.email_verified, u.last_login, u.failed_login_attempts, u.created_at;

-- View for recent user activity
CREATE VIEW recent_user_activity AS
SELECT 
    ual.id,
    ual.user_id,
    u.name as user_name,
    u.email as user_email,
    ual.action,
    ual.description,
    ual.ip_address,
    ual.created_at
FROM user_activity_log ual
LEFT JOIN users u ON ual.user_id = u.id
ORDER BY ual.created_at DESC;

-- =====================================================
-- CLEANUP PROCEDURES
-- =====================================================

-- Procedure to clean up expired tokens
DELIMITER //
CREATE PROCEDURE IF NOT EXISTS CleanupExpiredTokens()
BEGIN
    DELETE FROM password_reset_tokens WHERE expires_at < NOW();
    DELETE FROM email_verification_tokens WHERE expires_at < NOW();
    DELETE FROM user_sessions WHERE expires_at < NOW();
END //
DELIMITER ;

-- Procedure to clean up old activity logs (keep last 6 months)
DELIMITER //
CREATE PROCEDURE IF NOT EXISTS CleanupOldActivityLogs()
BEGIN
    DELETE FROM user_activity_log WHERE created_at < DATE_SUB(NOW(), INTERVAL 6 MONTH);
    DELETE FROM login_attempts WHERE attempted_at < DATE_SUB(NOW(), INTERVAL 3 MONTH);
END //
DELIMITER ;

-- =====================================================
-- COMPLETION MESSAGE
-- =====================================================

SELECT 'Complete blog database with user management created successfully!' as result;
SELECT 'Default admin: admin@blog.com / admin123' as admin_login;
SELECT 'Default user: john@example.com / password123' as user_login;