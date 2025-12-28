<?php
/**
 * User Logout Handler
 * 
 * Handles user logout and session cleanup
 */

require_once '../config/db.php';

// Set CORS headers for frontend integration
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET');
header('Access-Control-Allow-Headers: Content-Type');

// Allow both GET and POST for logout
if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'])) {
    sendJsonResponse(['error' => 'Method not allowed'], 405);
}

try {
    // Start session
    startSession();
    
    // Check if user is logged in
    if (!isLoggedIn()) {
        sendJsonResponse(['error' => 'Not logged in'], 401);
    }
    
    // Clear all session variables
    $_SESSION = [];
    
    // Destroy the session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    // Destroy the session
    session_destroy();
    
    sendJsonResponse([
        'success' => true,
        'message' => 'Logged out successfully'
    ], 200);

} catch (Exception $e) {
    error_log("Logout error: " . $e->getMessage());
    sendJsonResponse(['error' => 'Logout failed'], 500);
}
?>