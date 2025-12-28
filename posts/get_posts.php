<?php
/**
 * Get Posts Handler
 * 
 * Retrieves blog posts with optional filtering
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

try {
    // Get database connection
    $db = getDB();
    if (!$db) {
        sendJsonResponse(['error' => 'Database connection failed'], 500);
    }

    // Start session to check user role
    startSession();
    
    // Get query parameters
    $status = $_GET['status'] ?? 'published';
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
    $offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;
    $user_id = $_GET['user_id'] ?? null;

    // Build query based on user role and parameters
    $whereConditions = [];
    $params = [];

    // If not admin, only show published posts
    if (!isAdmin()) {
        $whereConditions[] = "p.status = 'published'";
    } else {
        // Admin can filter by status
        if ($status && $status !== 'all') {
            $whereConditions[] = "p.status = ?";
            $params[] = $status;
        }
    }

    // Filter by user if specified
    if ($user_id) {
        $whereConditions[] = "p.user_id = ?";
        $params[] = $user_id;
    }

    // Build WHERE clause
    $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

    // Get total count for pagination
    $countQuery = "
        SELECT COUNT(*) as total 
        FROM posts p 
        INNER JOIN users u ON p.user_id = u.id 
        $whereClause
    ";
    
    $countStmt = $db->prepare($countQuery);
    $countStmt->execute($params);
    $totalPosts = $countStmt->fetch()['total'];

    // Get posts with user information
    $query = "
        SELECT 
            p.id,
            p.title,
            p.content,
            p.status,
            p.created_at,
            p.updated_at,
            u.name as author_name,
            u.email as author_email
        FROM posts p
        INNER JOIN users u ON p.user_id = u.id
        $whereClause
        ORDER BY p.created_at DESC
        LIMIT ? OFFSET ?
    ";

    $params[] = $limit;
    $params[] = $offset;

    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $posts = $stmt->fetchAll();

    // Format posts data
    $formattedPosts = array_map(function($post) {
        return [
            'id' => (int)$post['id'],
            'title' => $post['title'],
            'content' => $post['content'],
            'status' => $post['status'],
            'author' => $post['author_name'],
            'author_email' => $post['author_email'],
            'date' => date('Y-m-d', strtotime($post['created_at'])),
            'created_at' => $post['created_at'],
            'updated_at' => $post['updated_at']
        ];
    }, $posts);

    sendJsonResponse([
        'success' => true,
        'posts' => $formattedPosts,
        'pagination' => [
            'total' => (int)$totalPosts,
            'limit' => $limit,
            'offset' => $offset,
            'has_more' => ($offset + $limit) < $totalPosts
        ]
    ], 200);

} catch (PDOException $e) {
    error_log("Get posts error: " . $e->getMessage());
    sendJsonResponse(['error' => 'Failed to retrieve posts'], 500);
} catch (Exception $e) {
    error_log("Get posts error: " . $e->getMessage());
    sendJsonResponse(['error' => 'Failed to retrieve posts'], 500);
}
?>