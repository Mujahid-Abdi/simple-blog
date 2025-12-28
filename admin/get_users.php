<?php
/**
 * Get Users Handler
 * 
 * Retrieves all users for admin management (Admin only)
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

    // Get query parameters for pagination and filtering
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
    $offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;
    $role = $_GET['role'] ?? null;
    $search = $_GET['search'] ?? null;

    // Build query conditions
    $whereConditions = [];
    $params = [];

    // Filter by role if specified
    if ($role && in_array($role, ['admin', 'user'])) {
        $whereConditions[] = "role = ?";
        $params[] = $role;
    }

    // Search by name or email
    if ($search) {
        $whereConditions[] = "(name LIKE ? OR email LIKE ?)";
        $searchTerm = '%' . $search . '%';
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }

    // Build WHERE clause
    $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

    // Get total count for pagination
    $countQuery = "SELECT COUNT(*) as total FROM users $whereClause";
    $countStmt = $db->prepare($countQuery);
    $countStmt->execute($params);
    $totalUsers = $countStmt->fetch()['total'];

    // Get users with post counts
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
            COUNT(p.id) as post_count
        FROM users u
        LEFT JOIN posts p ON u.id = p.user_id
        $whereClause
        GROUP BY u.id, u.name, u.email, u.role, u.status, u.email_verified, u.last_login, u.failed_login_attempts, u.created_at
        ORDER BY u.created_at DESC
        LIMIT ? OFFSET ?
    ";

    $params[] = $limit;
    $params[] = $offset;

    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $users = $stmt->fetchAll();

    // Format users data
    $formattedUsers = array_map(function($user) {
        return [
            'id' => (int)$user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
            'status' => $user['status'] ?? 'active',
            'email_verified' => (bool)($user['email_verified'] ?? false),
            'last_login' => $user['last_login'],
            'failed_login_attempts' => (int)($user['failed_login_attempts'] ?? 0),
            'post_count' => (int)$user['post_count'],
            'created_at' => $user['created_at'],
            'date_joined' => date('Y-m-d', strtotime($user['created_at']))
        ];
    }, $users);

    sendJsonResponse([
        'success' => true,
        'users' => $formattedUsers,
        'pagination' => [
            'total' => (int)$totalUsers,
            'limit' => $limit,
            'offset' => $offset,
            'has_more' => ($offset + $limit) < $totalUsers
        ]
    ], 200);

} catch (PDOException $e) {
    error_log("Get users error: " . $e->getMessage());
    sendJsonResponse(['error' => 'Failed to retrieve users'], 500);
} catch (Exception $e) {
    error_log("Get users error: " . $e->getMessage());
    sendJsonResponse(['error' => 'Failed to retrieve users'], 500);
}
?>