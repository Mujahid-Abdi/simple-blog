<?php
/**
 * Edit Post Handler
 * 
 * Handles editing of existing blog posts (Admin only)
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
$required_fields = ['id', 'title', 'content'];
$errors = [];

foreach ($required_fields as $field) {
    if (!isset($input[$field]) || ($field !== 'id' && empty(trim($input[$field])))) {
        $errors[$field] = ucfirst($field) . ' is required';
    }
}

// Validate post ID
if (isset($input['id']) && !is_numeric($input['id'])) {
    $errors['id'] = 'Valid post ID is required';
}

// If basic validation fails, return errors
if (!empty($errors)) {
    sendJsonResponse(['errors' => $errors], 400);
}

// Sanitize input data
$post_id = (int)$input['id'];
$title = sanitizeInput($input['title']);
$content = trim($input['content']); // Don't strip HTML tags from content
$status = isset($input['status']) ? sanitizeInput($input['status']) : 'published';

// Validate status
if (!in_array($status, ['published', 'draft'])) {
    $status = 'published';
}

// Additional validation
if (strlen($title) > 255) {
    $errors['title'] = 'Title must be less than 255 characters';
}

if (strlen($content) < 10) {
    $errors['content'] = 'Content must be at least 10 characters long';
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

    // Check if post exists
    $stmt = $db->prepare("SELECT id, user_id FROM posts WHERE id = ?");
    $stmt->execute([$post_id]);
    $existingPost = $stmt->fetch();

    if (!$existingPost) {
        sendJsonResponse(['error' => 'Post not found'], 404);
    }

    // Update post
    $stmt = $db->prepare("
        UPDATE posts 
        SET title = ?, content = ?, status = ?, updated_at = NOW()
        WHERE id = ?
    ");
    
    $result = $stmt->execute([$title, $content, $status, $post_id]);

    if ($result) {
        // Get the updated post data
        $stmt = $db->prepare("
            SELECT 
                p.id,
                p.title,
                p.content,
                p.status,
                p.created_at,
                p.updated_at,
                u.name as author_name
            FROM posts p
            INNER JOIN users u ON p.user_id = u.id
            WHERE p.id = ?
        ");
        $stmt->execute([$post_id]);
        $post = $stmt->fetch();

        sendJsonResponse([
            'success' => true,
            'message' => 'Post updated successfully',
            'post' => [
                'id' => (int)$post['id'],
                'title' => $post['title'],
                'content' => $post['content'],
                'status' => $post['status'],
                'author' => $post['author_name'],
                'date' => date('Y-m-d', strtotime($post['created_at'])),
                'created_at' => $post['created_at'],
                'updated_at' => $post['updated_at']
            ]
        ], 200);
    } else {
        sendJsonResponse(['error' => 'Failed to update post'], 500);
    }

} catch (PDOException $e) {
    error_log("Edit post error: " . $e->getMessage());
    sendJsonResponse(['error' => 'Failed to update post'], 500);
} catch (Exception $e) {
    error_log("Edit post error: " . $e->getMessage());
    sendJsonResponse(['error' => 'Failed to update post'], 500);
}
?>