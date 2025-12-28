<?php
/**
 * Create Post Handler
 * 
 * Handles creation of new blog posts (Admin only)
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
$required_fields = ['title', 'content'];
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

    // Get current user ID
    $user_id = getCurrentUserId();

    // Insert new post
    $stmt = $db->prepare("
        INSERT INTO posts (title, content, user_id, status, created_at) 
        VALUES (?, ?, ?, ?, NOW())
    ");
    
    $result = $stmt->execute([$title, $content, $user_id, $status]);

    if ($result) {
        $post_id = $db->lastInsertId();
        
        // Get the created post data
        $stmt = $db->prepare("
            SELECT 
                p.id,
                p.title,
                p.content,
                p.status,
                p.created_at,
                u.name as author_name
            FROM posts p
            INNER JOIN users u ON p.user_id = u.id
            WHERE p.id = ?
        ");
        $stmt->execute([$post_id]);
        $post = $stmt->fetch();

        sendJsonResponse([
            'success' => true,
            'message' => 'Post created successfully',
            'post' => [
                'id' => (int)$post['id'],
                'title' => $post['title'],
                'content' => $post['content'],
                'status' => $post['status'],
                'author' => $post['author_name'],
                'date' => date('Y-m-d', strtotime($post['created_at'])),
                'created_at' => $post['created_at']
            ]
        ], 201);
    } else {
        sendJsonResponse(['error' => 'Failed to create post'], 500);
    }

} catch (PDOException $e) {
    error_log("Create post error: " . $e->getMessage());
    sendJsonResponse(['error' => 'Failed to create post'], 500);
} catch (Exception $e) {
    error_log("Create post error: " . $e->getMessage());
    sendJsonResponse(['error' => 'Failed to create post'], 500);
}
?>