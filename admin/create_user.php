<?php
/**
 * Create User Handler
 * 
 * Handles creation of new users by admin (Admin only)
 */

require_once '../config/db.php';

// Set CORS headers for frontend integration
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJsonResponse(['error' => 'Method not allowed'], 405);
}

// Start session and check authentication
startSession();

// Check if user is logged in and is admin
if (!isLoggedIn()) {
    sendJsonResponse(['error' => 'Authentication required'], 401);
}

if (!isAdmin()) {
    sendJsonResponse(['error' => 'Admin access required'], 403);
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

// Validate required fields
$required_fields = ['name', 'email', 'password', 'role'];
$errors = [];

foreach ($required_fields as $field) {
    if (!isset($input[$field]) || empty(trim($input[$field]))) {
        $errors[$field] = ucfirst($field) . ' is required';
    }
}

// If basic validation fails, return errors
if (!empty($errors)) {
    sendJsonResponse(['errors' => $errors], 400);
}

// Sanitize input data
$name = sanitizeInput($input['name']);
$email = sanitizeInput($input['email']);
$password = trim($input['password']);
$role = sanitizeInput($input['role']);
$status = sanitizeInput($input['status'] ?? 'active');
$email_verified = isset($input['email_verified']) ? (bool)$input['email_verified'] : true;

// Additional validation
if (!isValidEmail($email)) {
    $errors['email'] = 'Please enter a valid email address';
}

if (strlen($password) < 6) {
    $errors['password'] = 'Password must be at least 6 characters long';
}

if (!in_array($role, ['admin', 'user'])) {
    $errors['role'] = 'Role must be either admin or user';
}

if (!in_array($status, ['active', 'inactive', 'suspended'])) {
    $errors['status'] = 'Status must be active, inactive, or suspended';
}

// If validation fails, return errors
if (!empty($errors)) {
    sendJsonResponse(['errors' => $errors], 400);
}

try {
    // Get database connection
    $db = getDB();
    if (!$db) {
        sendJsonResponse(['error' => 'Database connection failed'], 500);
    }

    // Check if email already exists
    $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    
    if ($stmt->fetch()) {
        sendJsonResponse(['errors' => ['email' => 'Email already exists']], 400);
    }

    // Hash password securely
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    // Insert new user
    $stmt = $db->prepare("
        INSERT INTO users (name, email, password, role, status, email_verified, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, NOW())
    ");
    
    $result = $stmt->execute([$name, $email, $hashedPassword, $role, $status, $email_verified]);

    if ($result) {
        $user_id = $db->lastInsertId();
        
        // Get the created user data
        $stmt = $db->prepare("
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
                COUNT(p.id) as post_count
            FROM users u
            LEFT JOIN posts p ON u.id = p.user_id
            WHERE u.id = ?
            GROUP BY u.id, u.name, u.email, u.role, u.status, u.email_verified, u.last_login, u.failed_login_attempts, u.created_at
        ");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();

        sendJsonResponse([
            'success' => true,
            'message' => 'User created successfully',
            'user' => [
                'id' => (int)$user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'role' => $user['role'],
                'status' => $user['status'],
                'email_verified' => (bool)$user['email_verified'],
                'last_login' => $user['last_login'],
                'failed_login_attempts' => (int)$user['failed_login_attempts'],
                'post_count' => (int)$user['post_count'],
                'created_at' => $user['created_at'],
                'date_joined' => date('Y-m-d', strtotime($user['created_at']))
            ]
        ], 201);
    } else {
        sendJsonResponse(['error' => 'Failed to create user'], 500);
    }

} catch (PDOException $e) {
    // Log error for debugging
    error_log("Create user error: " . $e->getMessage());
    
    // Check for duplicate email error
    if ($e->getCode() == 23000) {
        sendJsonResponse(['errors' => ['email' => 'Email already exists']], 400);
    }
    
    sendJsonResponse(['error' => 'User creation failed'], 500);
} catch (Exception $e) {
    error_log("Create user error: " . $e->getMessage());
    sendJsonResponse(['error' => 'User creation failed'], 500);
}
?>