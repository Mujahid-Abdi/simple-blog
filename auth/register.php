<?php
/**
 * User Registration Handler
 * 
 * Handles user registration with validation and secure password hashing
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

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

// Validate required fields
$required_fields = ['name', 'email', 'password', 'confirmPassword'];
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
$confirmPassword = trim($input['confirmPassword']);

// Additional validation
if (!isValidEmail($email)) {
    $errors['email'] = 'Please enter a valid email address';
}

if (strlen($password) < 6) {
    $errors['password'] = 'Password must be at least 6 characters long';
}

if ($password !== $confirmPassword) {
    $errors['confirmPassword'] = 'Passwords do not match';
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
        VALUES (?, ?, ?, 'user', 'active', TRUE, NOW())
    ");
    
    $result = $stmt->execute([$name, $email, $hashedPassword]);

    if ($result) {
        $user_id = $db->lastInsertId();
        
        // Get the created user data
        $stmt = $db->prepare("
            SELECT id, name, email, role, status, email_verified
            FROM users 
            WHERE id = ?
        ");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
        
        // Start session and automatically log in the user
        startSession();
        
        // Regenerate session ID for security
        session_regenerate_id(true);
        
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role'] = $user['role'];

        sendJsonResponse([
            'success' => true,
            'message' => 'Account created successfully! You are now logged in.',
            'auto_login' => true,
            'user' => [
                'id' => (int)$user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'role' => $user['role'],
                'status' => $user['status'],
                'email_verified' => (bool)$user['email_verified']
            ]
        ], 201);
    } else {
        sendJsonResponse(['error' => 'Failed to create account'], 500);
    }

} catch (PDOException $e) {
    // Log error for debugging
    error_log("Registration error: " . $e->getMessage());
    
    // Check for duplicate email error
    if ($e->getCode() == 23000) {
        sendJsonResponse(['errors' => ['email' => 'Email already exists']], 400);
    }
    
    sendJsonResponse(['error' => 'Registration failed'], 500);
} catch (Exception $e) {
    error_log("Registration error: " . $e->getMessage());
    sendJsonResponse(['error' => 'Registration failed'], 500);
}
?>