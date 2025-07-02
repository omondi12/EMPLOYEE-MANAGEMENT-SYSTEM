<?php
// Include this file at the top of all admin pages
session_start();

// Check if the user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 1) {
    // Redirect to login page
    header("Location: ../auth/login.php");
    exit;
}

// Check for session timeout (60 minutes)
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 3600)) {
    // Destroy the session and redirect to login
    session_unset();
    session_destroy();
    header("Location: ../auth/login.php?timeout=1");
    exit;
}

// Update last activity time
$_SESSION['last_activity'] = time();
?>