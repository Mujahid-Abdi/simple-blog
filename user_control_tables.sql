-- Enhanced User Control Database Tables
-- This file contains all tables needed for comprehensive user management and control

-- Make sure we're using the correct database
USE simple_blog;

-- =====================================================
-- CORE USER MANAGEMENT TABLES
-- =====================================================

-- Posts table (required for views)
CREATE TABLE IF NOT EXISTS posts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    user_id INT NOT NULL,
    status ENUM('published', 'draft') DEFAULT 'published',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Enhanced Users table with additional control fields
-- Alter existing users table to add new columns
-- Note: Run each ALTER statement separately if you get errors

-- Add new columns to existing users table
ALTER TABLE users 
ADD COLUMN status ENUM('active', 'inactive', 'suspended') DEFAULT 'active' AFTER role;

ALTER TABLE users 
ADD COLUMN email_verified BOOLEAN DEFAULT FALSE AFTER status;

ALTER TABLE users 
ADD COLUMN last_login TIMESTAMP NULL AFTER email_verified;

ALTER TABLE users 
ADD COLUMN failed_login_attempts INT DEFAULT 0 AFTER last_login;

ALTER TABLE users 
ADD COLUMN locked_until TIMESTAMP NULL AFTER failed_login_attempts;

ALTER TABLE users 
ADD COLUMN profile_image VARCHAR(255) NULL AFTER locked_until;

ALTER TABLE users 
ADD COLUMN bio TEXT NULL AFTER profile_image;

ALTER TABLE users 
ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at;

-- Add indexes for better performance
CREATE INDEX idx_email ON users (email);
CREATE INDEX idx_role ON users (role);
CREATE INDEX idx_status ON users (status);
CREATE INDEX idx_created_at ON users (created_at);

-- =====================================================
-- SESSION MANAGEMENT
-- =====================================================

-- User Sessions table for tracking active sessions
CREATE TABLE user_sessions (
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
CREATE TABLE user_activity_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    action VARCHAR(100) NOT NULL,
    description TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    metadata JSON NULL, -- Store additional data as JSON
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
CREATE TABLE password_reset_tokens (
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
CREATE TABLE email_verification_tokens (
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
CREATE TABLE user_permissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    category VARCHAR(50) DEFAULT 'general',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    INDEX idx_name (name),
    INDEX idx_category (category)
);

-- Role Permissions (default permissions for each role)
CREATE TABLE role_permissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    role ENUM('admin', 'user') NOT NULL,
    permission_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (permission_id) REFERENCES user_permissions(id) ON DELETE CASCADE,
    UNIQUE KEY unique_role_permission (role, permission_id),
    INDEX idx_role (role)
);

-- User Custom Permissions (individual user permission overrides)
CREATE TABLE user_custom_permissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    permission_id INT NOT NULL,
    granted BOOLEAN DEFAULT TRUE,
    granted_by INT NULL, -- Admin who granted the permission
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
CREATE TABLE user_profile_settings (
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
CREATE TABLE login_attempts (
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
CREATE TABLE admin_actions_log (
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
INSERT INTO user_permissions (name, description, category) VALUES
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
INSERT INTO role_permissions (role, permission_id) 
SELECT 'admin', id FROM user_permissions;

-- Assign basic permissions to user role
INSERT INTO role_permissions (role, permission_id) 
SELECT 'user', id FROM user_permissions 
WHERE name IN ('create_posts', 'edit_own_posts', 'delete_own_posts');

-- Insert default admin user (password: admin123)
INSERT INTO users (name, email, password, role, status, email_verified) VALUES 
('Admin User', 'admin@blog.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'active', TRUE);

-- Insert sample user (password: password123)
INSERT INTO users (name, email, password, role, status, email_verified) VALUES 
('John Doe', 'john@example.com', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'user', 'active', TRUE);

-- Insert default profile settings for users
INSERT INTO user_profile_settings (user_id) 
SELECT id FROM users;

-- =====================================================
-- USEFUL VIEWS FOR USER MANAGEMENT
-- =====================================================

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
-- CLEANUP PROCEDURES (Optional)
-- =====================================================

-- Procedure to clean up expired tokens
DELIMITER //
CREATE PROCEDURE CleanupExpiredTokens()
BEGIN
    DELETE FROM password_reset_tokens WHERE expires_at < NOW();
    DELETE FROM email_verification_tokens WHERE expires_at < NOW();
    DELETE FROM user_sessions WHERE expires_at < NOW();
END //
DELIMITER ;

-- Procedure to clean up old activity logs (keep last 6 months)
DELIMITER //
CREATE PROCEDURE CleanupOldActivityLogs()
BEGIN
    DELETE FROM user_activity_log WHERE created_at < DATE_SUB(NOW(), INTERVAL 6 MONTH);
    DELETE FROM login_attempts WHERE attempted_at < DATE_SUB(NOW(), INTERVAL 3 MONTH);
END //
DELIMITER ;