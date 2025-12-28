<?php
/**
 * Delete User Handler
 * 
 * Handles deletion of users (Admin only)
 */

require_once '../config/db.php';

// Set CORS headers for frontend integration
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: DELETE, POST');
header('Access-Control-Allow-Headers: Content-Type');

// Allow both DELETE and POST for flexibility
if (!in_array($_SERVER['REQUEST_METHOD'], ['DELETE', 'POST'])) {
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

// Get user ID from different sources based on request method
$user_id = null;

if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    // For DELETE requests, get ID from URL parameter
    $user_id = $_GET['id'] ?? null;
} else {
    // For POST requests, get ID from JSON body
    $input = json_decode(file_get_contents('php://input'), true);
    $user_id = $input['id'] ?? null;
}

// Validate user ID
if (!$user_id || !is_numeric($user_id)) {
    sendJsonResponse(['error' => 'Valid user ID is required'], 400);
}

$user_id = (int)$user_id;

// Prevent admin from deleting themselves
$current_user_id = getCurrentUserId();
if ($user_id == $current_user_id) {
    sendJsonResponse(['error' => 'You cannot delete your own account'], 400);
}

try {
    // Get database connection
    $db = getDB();
    if (!$db) {
        sendJsonResponse(['error' => 'Database connection failed'], 500);
    }

    // Check if user exists and get their data before deletion
    $stmt = $db->prepare("
        SELECT 
            u.id,
            u.name,
            u.email,
            u.role,
            COUNT(p.id) as post_count
        FROM users u
        LEFT JOIN posts p ON u.id = p.user_id
        WHERE u.id = ?
        GROUP BY u.id, u.name, u.email, u.role
    ");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();

    if (!$user) {
        sendJsonResponse(['error' => 'User not found'], 404);
    }

    // Start transaction for data integrity
    $db->beginTransaction();

    try {
        // Delete user's posts first (due to foreign key constraint)
        $stmt = $db->prepare("DELETE FROM posts WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $deleted_posts = $stmt->rowCount();

        // Delete the user
        $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
        $result = $stmt->execute([$user_id]);

        if ($result && $stmt->rowCount() > 0) {
            // Commit transaction
            $db->commit();

            sendJsonResponse([
                'success' => true,
                'message' => 'User deleted successfully',
                'deleted_user' => [
                    'id' => (int)$user['id'],
                    'name' => $user['name'],
                    'email' => $user['email'],
                    'role' => $user['role'],
                    'deleted_posts' => $deleted_posts
                ]
            ], 200);
        } else {
            // Rollback transaction
            $db->rollback();
            sendJsonResponse(['error' => 'Failed to delete user'], 500);
        }

    } catch (Exception $e) {
        // Rollback transaction on error
        $db->rollback();
        throw $e;
    }

} catch (PDOException $e) {
    error_log("Delete user error: " . $e->getMessage());
    sendJsonResponse(['error' => 'Failed to delete user'], 500);
} catch (Exception $e) {
    error_log("Delete user error: " . $e->getMessage());
    sendJsonResponse(['error' => 'Failed to delete user'], 500);
}
?>