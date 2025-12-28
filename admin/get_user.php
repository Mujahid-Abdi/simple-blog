<?php
/**
 * Get Single User Handler
 * 
 * Retrieves a single user's details for admin management (Admin only)
 */

require_once '../config/db.php';

// Set CORS headers for frontend integration
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

// Only allow GET requests
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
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

// Get user ID from URL parameter
$user_id = $_GET['id'] ?? null;

if (!$user_id || !is_numeric($user_id)) {
    sendJsonResponse(['error' => 'Valid user ID is required'], 400);
}

try {
    // Get database connection
    $db = getDB();
    if (!$db) {
        sendJsonResponse(['error' => 'Database connection failed'], 500);
    }

    // Get user with detailed information including posts
    $query = "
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
            COUNT(p.id) as post_count,
            COUNT(CASE WHEN p.status = 'published' THEN 1 END) as published_posts,
            COUNT(CASE WHEN p.status = 'draft' THEN 1 END) as draft_posts
        FROM users u
        LEFT JOIN posts p ON u.id = p.user_id
        WHERE u.id = ?
        GROUP BY u.id, u.name, u.email, u.role, u.status, u.email_verified, u.last_login, u.failed_login_attempts, u.created_at
    ";

    $stmt = $db->prepare($query);
    $stmt->execute([(int)$user_id]);
    $user = $stmt->fetch();

    if (!$user) {
        sendJsonResponse(['error' => 'User not found'], 404);
    }

    // Get user's recent posts
    $postsQuery = "
        SELECT 
            id,
            title,
            status,
            created_at
        FROM posts
        WHERE user_id = ?
        ORDER BY created_at DESC
        LIMIT 5
    ";

    $postsStmt = $db->prepare($postsQuery);
    $postsStmt->execute([(int)$user_id]);
    $recentPosts = $postsStmt->fetchAll();

    // Format recent posts
    $formattedPosts = array_map(function($post) {
        return [
            'id' => (int)$post['id'],
            'title' => $post['title'],
            'status' => $post['status'],
            'created_at' => $post['created_at'],
            'date' => date('Y-m-d', strtotime($post['created_at']))
        ];
    }, $recentPosts);

    // Format user data
    $formattedUser = [
        'id' => (int)$user['id'],
        'name' => $user['name'],
        'email' => $user['email'],
        'role' => $user['role'],
        'status' => $user['status'] ?? 'active',
        'email_verified' => (bool)($user['email_verified'] ?? false),
        'last_login' => $user['last_login'],
        'failed_login_attempts' => (int)($user['failed_login_attempts'] ?? 0),
        'created_at' => $user['created_at'],
        'date_joined' => date('Y-m-d', strtotime($user['created_at'])),
        'stats' => [
            'total_posts' => (int)$user['post_count'],
            'published_posts' => (int)$user['published_posts'],
            'draft_posts' => (int)$user['draft_posts']
        ],
        'recent_posts' => $formattedPosts
    ];

    sendJsonResponse([
        'success' => true,
        'user' => $formattedUser
    ], 200);

} catch (PDOException $e) {
    error_log("Get user error: " . $e->getMessage());
    sendJsonResponse(['error' => 'Failed to retrieve user'], 500);
} catch (Exception $e) {
    error_log("Get user error: " . $e->getMessage());
    sendJsonResponse(['error' => 'Failed to retrieve user'], 500);
}
?>