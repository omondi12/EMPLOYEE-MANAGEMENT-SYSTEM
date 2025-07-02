<?php
require_once 'includes/config.php';
require_once 'includes/db.php';

// Check if admin account exists
try {
    // First check if the table exists
    $tableCheckQuery = "SHOW TABLES LIKE 'employees'";
    $tableCheckResult = mysqli_query($conn, $tableCheckQuery);
    
    $adminExists = false;
    
    if (mysqli_num_rows($tableCheckResult) > 0) {
        // Table exists, now check for admin
        $adminQuery = "SELECT COUNT(*) as count FROM employees WHERE role_id = 1";
        $adminResult = mysqli_query($conn, $adminQuery);
        
        if ($adminResult) {
            $row = mysqli_fetch_assoc($adminResult);
            $adminExists = ($row['count'] > 0);
        }
    }

    // Redirect to installation if admin doesn't exist
    if (!$adminExists) {
        header("Location: install.php");
        exit;
    }

    // If admin exists, redirect to login page
    header("Location: auth/login.php");
    exit;
    
} catch (Exception $e) {
    // If we encounter an error (like tables not existing), redirect to installation
    header("Location: install.php");
    exit;
}
?>