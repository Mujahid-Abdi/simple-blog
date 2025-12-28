-- Simple Blog Database Schema
-- Run this SQL in phpMyAdmin or MySQL command line

CREATE DATABASE IF NOT EXISTS simple_blog;
USE simple_blog;

-- Users table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Posts table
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

-- Insert default admin user (password: admin123)
INSERT INTO users (name, email, password, role) VALUES 
('Admin User', 'admin@blog.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- Insert sample user (password: password123)
INSERT INTO users (name, email, password, role) VALUES 
('John Doe', 'john@example.com', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'user');

-- Insert sample posts
INSERT INTO posts (title, content, user_id, status) VALUES 
('Getting Started with Web Development', 'Web development is an exciting field that combines creativity with technical skills. In this comprehensive guide, we will explore the fundamentals of HTML, CSS, and JavaScript. Whether you are a complete beginner or looking to refresh your knowledge, this post will provide you with the essential building blocks for creating modern web applications.', 1, 'published'),
('The Future of JavaScript Frameworks', 'JavaScript frameworks continue to evolve at a rapid pace, with new tools and libraries emerging regularly. In this analysis, we examine the current landscape of popular frameworks like React, Vue, and Angular, while also looking at emerging technologies that might shape the future of web development.', 1, 'published'),
('CSS Grid vs Flexbox: When to Use Each', 'Understanding when to use CSS Grid versus Flexbox is crucial for modern web layout design. Both are powerful tools, but they excel in different scenarios. CSS Grid is perfect for two-dimensional layouts where you need precise control over both rows and columns.', 1, 'published'),
('Building Responsive Web Applications', 'Responsive design is no longer optional in today\'s multi-device world. This comprehensive tutorial covers mobile-first design principles, flexible grid systems, and media query strategies that ensure your applications work seamlessly across all screen sizes.', 1, 'published'),
('Advanced JavaScript Patterns', 'Take your JavaScript skills to the next level with advanced programming patterns and techniques. This in-depth exploration covers module patterns, closures, prototypal inheritance, and modern ES6+ features that can make your code more maintainable and efficient.', 1, 'draft');