<?php
require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

// Check if installation has already been completed
$installationComplete = false;

try {
    // Check if the employees table exists
    $tableCheckQuery = "SHOW TABLES LIKE 'employees'";
    $tableCheckResult = mysqli_query($conn, $tableCheckQuery);
    
    if (mysqli_num_rows($tableCheckResult) > 0) {
        // Table exists, check for admin
        $adminQuery = "SELECT COUNT(*) as count FROM employees WHERE role_id = 1";
        $adminResult = mysqli_query($conn, $adminQuery);
        
        if ($adminResult) {
            $row = mysqli_fetch_assoc($adminResult);
            if ($row['count'] > 0) {
                $installationComplete = true;
            }
        }
    }
} catch (Exception $e) {
    // Tables might not exist yet, which is expected on first run
}

// Process form submission
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$installationComplete) {
    // Validate input
    $firstName = trim($_POST['first_name']);
    $lastName = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $confirmPassword = trim($_POST['confirm_password']);
    
    // Basic validation
    if (empty($firstName) || empty($lastName) || empty($email) || empty($password)) {
        $error = "All fields are required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format";
    } elseif ($password !== $confirmPassword) {
        $error = "Passwords do not match";
    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters long";
    } else {
        // Start transaction
        mysqli_autocommit($conn, FALSE);
        $successFlag = true;
        
        try {
            // Make sure the departments table has at least one entry
            $deptInsertQuery = "INSERT IGNORE INTO departments (dept_name) VALUES ('Administration')";
            if (!mysqli_query($conn, $deptInsertQuery)) {
                $successFlag = false;
                throw new Exception("Error creating department: " . mysqli_error($conn));
            }
            
            // Get the department ID
            $deptQuery = "SELECT dept_id FROM departments WHERE dept_name = 'Administration' LIMIT 1";
            $deptResult = mysqli_query($conn, $deptQuery);
            if (!$deptResult) {
                $successFlag = false;
                throw new Exception("Error getting department ID: " . mysqli_error($conn));
            }
            
            $deptRow = mysqli_fetch_assoc($deptResult);
            $deptId = $deptRow['dept_id'];
            
            // Generate a unique employee ID
            $empUniqueId = 'ADMIN-' . sprintf('%04d', 1);
            
            // Hash the password
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            
            // Create a variable for the job title
            $jobTitle = 'System Administrator';
            
            // Insert admin user
            $adminInsertQuery = "INSERT INTO employees 
                (emp_unique_id, first_name, last_name, email, password, department_id, job_title, status, role_id, created_by) 
                VALUES (?, ?, ?, ?, ?, ?, ?, 'active', 1, 1)";
            
            $adminStmt = mysqli_prepare($conn, $adminInsertQuery);
            mysqli_stmt_bind_param($adminStmt, 'sssssis', 
                $empUniqueId, 
                $firstName, 
                $lastName, 
                $email, 
                $hashedPassword, 
                $deptId, 
                $jobTitle
            );
            
            if (!mysqli_stmt_execute($adminStmt)) {
                $successFlag = false;
                throw new Exception("Error creating admin account: " . mysqli_stmt_error($adminStmt));
            }
            
            // Get the new admin ID
            $adminId = mysqli_insert_id($conn);
            
            // Log the status change
            $statusLogQuery = "INSERT INTO status_logs 
                (employee_id, previous_status, new_status, reason, approved_by) 
                VALUES (?, 'inactive', 'active', 'New Hire', ?)";
                
            $statusStmt = mysqli_prepare($conn, $statusLogQuery);
            mysqli_stmt_bind_param($statusStmt, 'ii', $adminId, $adminId);
            
            if (!mysqli_stmt_execute($statusStmt)) {
                $successFlag = false;
                throw new Exception("Error logging status change: " . mysqli_stmt_error($statusStmt));
            }
            
            // Create a variable for the audit message
            $auditMessage = 'Initial admin account created during system setup';
            
            // Log the audit
            $auditQuery = "INSERT INTO audit_logs 
                (action_type, entity_type, entity_id, user_id, action_details, ip_address) 
                VALUES ('create', 'employee', ?, ?, ?, ?)";
                
            $auditStmt = mysqli_prepare($conn, $auditQuery);
            $ipAddress = $_SERVER['REMOTE_ADDR'];
            mysqli_stmt_bind_param($auditStmt, 'iiss', $adminId, $adminId, $auditMessage, $ipAddress);
            
            if (!mysqli_stmt_execute($auditStmt)) {
                $successFlag = false;
                throw new Exception("Error logging audit: " . mysqli_stmt_error($auditStmt));
            }
            
            // If everything succeeded, commit the transaction
            if ($successFlag) {
                mysqli_commit($conn);
                $message = "Admin account created successfully. <a href='auth/login.php'>Login now</a>";
                $installationComplete = true;
            } else {
                mysqli_rollback($conn);
                $error = "An error occurred during setup. Please try again.";
            }
            
        } catch (Exception $e) {
            // Roll back the transaction if something failed
            mysqli_rollback($conn);
            $error = "Error: " . $e->getMessage();
        }
        
        // Reset autocommit to true
        mysqli_autocommit($conn, TRUE);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Installation</title>
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body>
    <div class="container">
        <div class="card">
            <h1>Employee Management System Setup</h1>
            
            <?php if ($installationComplete && empty($message)): ?>
                <div class="alert alert-info">
                    The system has already been initialized. <a href="auth/login.php">Go to login page</a>
                </div>
            <?php elseif (!empty($message)): ?>
                <div class="alert alert-success"><?php echo $message; ?></div>
            <?php else: ?>
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <p>Create the initial admin account to get started:</p>
                
                <form method="post" action="install.php">
                    <div class="form-group">
                        <label for="first_name">First Name</label>
                        <input type="text" id="first_name" name="first_name" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="last_name">Last Name</label>
                        <input type="text" id="last_name" name="last_name" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" required>
                        <small>Must be at least 8 characters long</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Confirm Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" required>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Create Admin Account</button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>