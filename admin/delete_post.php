<?php
/**
 * Delete Post Handler
 * 
 * Handles deletion of blog posts (Admin only)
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

// Get post ID from different sources based on request method
$post_id = null;

if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    // For DELETE requests, get ID from URL parameter
    $post_id = $_GET['id'] ?? null;
} else {
    // For POST requests, get ID from JSON body
    $input = json_decode(file_get_contents('php://input'), true);
    $post_id = $input['id'] ?? null;
}

// Validate post ID
if (!$post_id || !is_numeric($post_id)) {
    sendJsonResponse(['error' => 'Valid post ID is required'], 400);
}

$post_id = (int)$post_id;

try {
    // Get database connection
    $db = getDB();
    if (!$db) {
        sendJsonResponse(['error' => 'Database connection failed'], 500);
    }

    // Check if post exists and get its data before deletion
    $stmt = $db->prepare("
        SELECT 
            p.id,
            p.title,
            p.user_id,
            u.name as author_name
        FROM posts p
        INNER JOIN users u ON p.user_id = u.id
        WHERE p.id = ?
    ");
    $stmt->execute([$post_id]);
    $post = $stmt->fetch();

    if (!$post) {
        sendJsonResponse(['error' => 'Post not found'], 404);
    }

    // Delete the post
    $stmt = $db->prepare("DELETE FROM posts WHERE id = ?");
    $result = $stmt->execute([$post_id]);

    if ($result && $stmt->rowCount() > 0) {
        sendJsonResponse([
            'success' => true,
            'message' => 'Post deleted successfully',
            'deleted_post' => [
                'id' => (int)$post['id'],
                'title' => $post['title'],
                'author' => $post['author_name']
            ]
        ], 200);
    } else {
        sendJsonResponse(['error' => 'Failed to delete post'], 500);
    }

} catch (PDOException $e) {
    error_log("Delete post error: " . $e->getMessage());
    sendJsonResponse(['error' => 'Failed to delete post'], 500);
} catch (Exception $e) {
    error_log("Delete post error: " . $e->getMessage());
    sendJsonResponse(['error' => 'Failed to delete post'], 500);
}
?>