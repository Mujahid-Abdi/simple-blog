<?php
/**
 * Edit User Handler
 * 
 * Handles editing of user information (Admin only)
 */

require_once '../config/db.php';

// Set CORS headers for frontend integration
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: PUT, POST');
header('Access-Control-Allow-Headers: Content-Type');

// Allow both PUT and POST for flexibility
if (!in_array($_SERVER['REQUEST_METHOD'], ['PUT', 'POST'])) {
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
$required_fields = ['id', 'name', 'email', 'role'];
$errors = [];

foreach ($required_fields as $field) {
    if (!isset($input[$field]) || ($field !== 'id' && empty(trim($input[$field])))) {
        $errors[$field] = ucfirst($field) . ' is required';
    }
}

// Validate user ID
if (isset($input['id']) && !is_numeric($input['id'])) {
    $errors['id'] = 'Valid user ID is required';
}

// If basic validation fails, return errors
if (!empty($errors)) {
    sendJsonResponse(['errors' => $errors], 400);
}

// Sanitize input data
$user_id = (int)$input['id'];
$name = sanitizeInput($input['name']);
$email = sanitizeInput($input['email']);
$role = sanitizeInput($input['role']);
$status = sanitizeInput($input['status'] ?? 'active');
$email_verified = isset($input['email_verified']) ? (bool)$input['email_verified'] : null;
$password = isset($input['password']) ? trim($input['password']) : null;

// Additional validation
if (!isValidEmail($email)) {
    $errors['email'] = 'Please enter a valid email address';
}

if (!in_array($role, ['admin', 'user'])) {
    $errors['role'] = 'Role must be either admin or user';
}

if (!in_array($status, ['active', 'inactive', 'suspended'])) {
    $errors['status'] = 'Status must be active, inactive, or suspended';
}

// Validate password if provided
if ($password && strlen($password) < 6) {
    $errors['password'] = 'Password must be at least 6 characters long';
}

// Prevent admin from changing their own role to user (safety check)
$current_user_id = getCurrentUserId();
if ($user_id == $current_user_id && $role !== 'admin') {
    $errors['role'] = 'You cannot change your own admin role';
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

    // Check if user exists
    $stmt = $db->prepare("SELECT id, email FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $existingUser = $stmt->fetch();

    if (!$existingUser) {
        sendJsonResponse(['error' => 'User not found'], 404);
    }

    // Check if email is already taken by another user
    $stmt = $db->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
    $stmt->execute([$email, $user_id]);
    if ($stmt->fetch()) {
        sendJsonResponse(['errors' => ['email' => 'Email already exists']], 400);
    }

    // Prepare update query
    if ($password) {
        // Update with password
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        if ($email_verified !== null) {
            $stmt = $db->prepare("
                UPDATE users 
                SET name = ?, email = ?, role = ?, status = ?, email_verified = ?, password = ?
                WHERE id = ?
            ");
            $result = $stmt->execute([$name, $email, $role, $status, $email_verified, $hashedPassword, $user_id]);
        } else {
            $stmt = $db->prepare("
                UPDATE users 
                SET name = ?, email = ?, role = ?, status = ?, password = ?
                WHERE id = ?
            ");
            $result = $stmt->execute([$name, $email, $role, $status, $hashedPassword, $user_id]);
        }
    } else {
        // Update without password
        if ($email_verified !== null) {
            $stmt = $db->prepare("
                UPDATE users 
                SET name = ?, email = ?, role = ?, status = ?, email_verified = ?
                WHERE id = ?
            ");
            $result = $stmt->execute([$name, $email, $role, $status, $email_verified, $user_id]);
        } else {
            $stmt = $db->prepare("
                UPDATE users 
                SET name = ?, email = ?, role = ?, status = ?
                WHERE id = ?
            ");
            $result = $stmt->execute([$name, $email, $role, $status, $user_id]);
        }
    }

    if ($result) {
        // Get the updated user data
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
            'message' => 'User updated successfully',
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
        ], 200);
    } else {
        sendJsonResponse(['error' => 'Failed to update user'], 500);
    }

} catch (PDOException $e) {
    error_log("Edit user error: " . $e->getMessage());
    
    // Check for duplicate email error
    if ($e->getCode() == 23000) {
        sendJsonResponse(['errors' => ['email' => 'Email already exists']], 400);
    }
    
    sendJsonResponse(['error' => 'Failed to update user'], 500);
} catch (Exception $e) {
    error_log("Edit user error: " . $e->getMessage());
    sendJsonResponse(['error' => 'Failed to update user'], 500);
}
?>