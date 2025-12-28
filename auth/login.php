<?php
/**
 * User Login Handler
 * 
 * Handles user authentication with secure password verification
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
$required_fields = ['email', 'password'];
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
$email = sanitizeInput($input['email']);
$password = trim($input['password']);

// Additional validation
if (!isValidEmail($email)) {
    $errors['email'] = 'Please enter a valid email address';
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

    // Find user by email
    $stmt = $db->prepare("SELECT id, name, email, password, role FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    // Check if user exists and password is correct
    if (!$user || !password_verify($password, $user['password'])) {
        sendJsonResponse(['error' => 'Invalid email or password'], 401);
    }

    // Start session and store user data
    startSession();
    
    // Regenerate session ID for security
    session_regenerate_id(true);
    
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_role'] = $user['role'];

    // Return success response with user data
    sendJsonResponse([
        'success' => true,
        'message' => 'Login successful',
        'user' => [
            'id' => $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role']
        ]
    ], 200);

} catch (PDOException $e) {
    // Log error for debugging
    error_log("Login error: " . $e->getMessage());
    sendJsonResponse(['error' => 'Login failed'], 500);
} catch (Exception $e) {
    error_log("Login error: " . $e->getMessage());
    sendJsonResponse(['error' => 'Login failed'], 500);
}
?>