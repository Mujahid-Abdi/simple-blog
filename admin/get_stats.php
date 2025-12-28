<?php
/**
 * Get Admin Statistics Handler
 * 
 * Retrieves dashboard statistics for admin panel (Admin only)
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

try {
    // Get database connection
    $db = getDB();
    if (!$db) {
        sendJsonResponse(['error' => 'Database connection failed'], 500);
    }

    // Get post statistics
    $postStatsQuery = "
        SELECT 
            COUNT(*) as total_posts,
            COUNT(CASE WHEN status = 'published' THEN 1 END) as published_posts,
            COUNT(CASE WHEN status = 'draft' THEN 1 END) as draft_posts
        FROM posts
    ";
    
    $postStmt = $db->prepare($postStatsQuery);
    $postStmt->execute();
    $postStats = $postStmt->fetch();

    // Get user statistics
    $userStatsQuery = "
        SELECT 
            COUNT(*) as total_users,
            COUNT(CASE WHEN role = 'admin' THEN 1 END) as admin_users,
            COUNT(CASE WHEN role = 'user' THEN 1 END) as regular_users,
            COUNT(CASE WHEN status = 'active' THEN 1 END) as active_users,
            COUNT(CASE WHEN status = 'inactive' THEN 1 END) as inactive_users,
            COUNT(CASE WHEN status = 'suspended' THEN 1 END) as suspended_users
        FROM users
    ";
    
    $userStmt = $db->prepare($userStatsQuery);
    $userStmt->execute();
    $userStats = $userStmt->fetch();

    // Get recent activity (last 30 days)
    $activityQuery = "
        SELECT 
            COUNT(DISTINCT p.user_id) as active_authors,
            COUNT(p.id) as posts_last_30_days
        FROM posts p
        WHERE p.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    ";
    
    $activityStmt = $db->prepare($activityQuery);
    $activityStmt->execute();
    $activityStats = $activityStmt->fetch();

    // Format statistics
    $stats = [
        'posts' => [
            'total' => (int)$postStats['total_posts'],
            'published' => (int)$postStats['published_posts'],
            'drafts' => (int)$postStats['draft_posts']
        ],
        'users' => [
            'total' => (int)$userStats['total_users'],
            'admins' => (int)$userStats['admin_users'],
            'regular' => (int)$userStats['regular_users'],
            'active' => (int)$userStats['active_users'],
            'inactive' => (int)$userStats['inactive_users'],
            'suspended' => (int)$userStats['suspended_users']
        ],
        'activity' => [
            'active_authors' => (int)$activityStats['active_authors'],
            'posts_last_30_days' => (int)$activityStats['posts_last_30_days']
        ]
    ];

    sendJsonResponse([
        'success' => true,
        'stats' => $stats
    ], 200);

} catch (PDOException $e) {
    error_log("Get stats error: " . $e->getMessage());
    sendJsonResponse(['error' => 'Failed to retrieve statistics'], 500);
} catch (Exception $e) {
    error_log("Get stats error: " . $e->getMessage());
    sendJsonResponse(['error' => 'Failed to retrieve statistics'], 500);
}
?>