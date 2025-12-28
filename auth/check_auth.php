<?php
/**
 * Authentication Check Handler
 * 
 * Checks if user is authenticated and returns user data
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
    // Start session
    startSession();
    
    // Check if user is logged in
    if (!isLoggedIn()) {
        sendJsonResponse([
            'authenticated' => false,
            'user' => null
        ], 200);
    }
    
    // Get current user data
    $user = getCurrentUser();
    
    sendJsonResponse([
        'authenticated' => true,
        'user' => $user
    ], 200);

} catch (Exception $e) {
    error_log("Auth check error: " . $e->getMessage());
    sendJsonResponse(['error' => 'Authentication check failed'], 500);
}
?>