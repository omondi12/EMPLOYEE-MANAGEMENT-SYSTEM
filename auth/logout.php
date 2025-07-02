<?php
// Start session
 

// Include the functions and config
require_once '../includes/functions.php';
require_once '../includes/config.php';

// Log the logout action in audit log if user is logged in
if (isset($_SESSION['employee_id'])) {
    $employee_id = $_SESSION['employee_id'];
    $ip_address = get_client_ip();
    $user_agent = $_SERVER['HTTP_USER_AGENT'];
    
    log_action(
        'Logout', 
        'User', 
        $employee_id, 
        $employee_id, 
        "User logged out successfully", 
        $ip_address, 
        $user_agent
    );
}

// Unset all session variables
$_SESSION = array();

// If it's desired to kill the session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(), 
        '', 
        time() - 42000,
        $params["path"], 
        $params["domain"],
        $params["secure"], 
        $params["httponly"]
    );
}

// Destroy the session
session_destroy();

// Redirect to login page with a success message
$_SESSION['flash_message'] = "You have been successfully logged out.";
$_SESSION['flash_type'] = "success";

// Redirect to login page
header("Location: " . BASE_URL . "/auth/login.php");
exit();
?>