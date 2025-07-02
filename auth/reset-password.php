<?php
// Start session
session_start();

// Include necessary files
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Initialize variables
$error = '';
$success = '';
$email = '';
$token = '';
$new_password = '';
$confirm_password = '';
$step = 'request'; // Default step is request form

// Check if token is in URL (reset password form)
if (isset($_GET['token']) && !empty($_GET['token'])) {
    $token = $_GET['token'];
    $step = 'reset';
    
    // Verify token is valid
    $stmt = mysqli_prepare($conn, "SELECT * FROM password_resets WHERE reset_token = ? AND expiry > NOW() AND is_used = 0");
    mysqli_stmt_bind_param($stmt, "s", $token);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if (mysqli_num_rows($result) === 0) {
        $error = "Invalid or expired password reset link. Please request a new one.";
        $step = 'request'; // Go back to request form
    }
}

// Handle password reset request form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_reset'])) {
    $email = trim($_POST['email']);
    
    if (empty($email)) {
        $error = "Please enter your email address.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        // Check if email exists in the database
        $stmt = mysqli_prepare($conn, "SELECT employee_id, first_name FROM employees WHERE email = ?");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($result);
        
        if ($user) {
            // Generate a unique token
            $token = bin2hex(random_bytes(32));
            $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            // Delete any existing reset requests for this user
            $stmt = mysqli_prepare($conn, "DELETE FROM password_resets WHERE employee_id = ?");
            mysqli_stmt_bind_param($stmt, "i", $user['employee_id']);
            mysqli_stmt_execute($stmt);
            
            // Insert new reset request
            $stmt = mysqli_prepare($conn, "INSERT INTO password_resets (employee_id, reset_token, expiry) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "iss", $user['employee_id'], $token, $expiry);
            mysqli_stmt_execute($stmt);
            
            // Send email with reset link
            $reset_link = BASE_URL . "/auth/reset-password.php?token=" . $token;
            $subject = "Password Reset Request";
            $message = "Hello " . $user['first_name'] . ",\n\n";
            $message .= "You recently requested to reset your password. Click the link below to reset it:\n\n";
            $message .= $reset_link . "\n\n";
            $message .= "This link will expire in 1 hour.\n\n";
            $message .= "If you did not request a password reset, please ignore this email.\n\n";
            $message .= "Regards,\nThe Employee Management System";
            
            // In a real system, you would use a proper email sending function
            // For this example, we'll log the email content
            error_log("Email to {$email}: {$message}");
            
            // For demo purposes, display the reset link
            $success = "A password reset link has been sent to your email address. <br>Demo link: <a href='{$reset_link}'>{$reset_link}</a>";
        } else {
            // Don't reveal that the email doesn't exist for security reasons
            $success = "If your email is registered, a password reset link will be sent to it.";
        }
    }
}

// Handle password reset form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    $token = $_POST['token'];
    
    if (empty($new_password) || empty($confirm_password)) {
        $error = "Please enter and confirm your new password.";
    } elseif (strlen($new_password) < 8) {
        $error = "Password must be at least 8 characters long.";
    } elseif ($new_password !== $confirm_password) {
        $error = "Passwords do not match.";
    } else {
        // Get reset request details
        $stmt = mysqli_prepare($conn, "SELECT * FROM password_resets WHERE reset_token = ? AND expiry > NOW() AND is_used = 0");
        mysqli_stmt_bind_param($stmt, "s", $token);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $reset = mysqli_fetch_assoc($result);
        
        if ($reset) {
            // Hash the new password
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            // Update user's password
            $stmt = mysqli_prepare($conn, "UPDATE employees SET password = ? WHERE employee_id = ?");
            mysqli_stmt_bind_param($stmt, "si", $hashed_password, $reset['employee_id']);
            mysqli_stmt_execute($stmt);
            
            // Mark reset token as used
            $stmt = mysqli_prepare($conn, "UPDATE password_resets SET is_used = 1 WHERE reset_id = ?");
            mysqli_stmt_bind_param($stmt, "i", $reset['reset_id']);
            mysqli_stmt_execute($stmt);
            
            // Log the action
            $ip_address = get_client_ip();
            $user_agent = $_SERVER['HTTP_USER_AGENT'];
            $action_type = 'Password Reset';
            $entity_type = 'User';
            $entity_id = $reset['employee_id'];
            $employee_id = $reset['employee_id'];
            $action_details = "User reset their password";
            
            $log_query = "INSERT INTO audit_logs (action_type, entity_type, entity_id, employee_id, action_details, ip_address, user_agent) 
                           VALUES (?, ?, ?, ?, ?, ?, ?)";
            $log_stmt = mysqli_prepare($conn, $log_query);
            mysqli_stmt_bind_param($log_stmt, "ssiisss", 
                $action_type, 
                $entity_type, 
                $entity_id, 
                $employee_id, 
                $action_details, 
                $ip_address, 
                $user_agent
            );
            mysqli_stmt_execute($log_stmt);
            
            $success = "Your password has been reset successfully. You can now <a href='login.php'>log in</a> with your new password.";
            $step = 'success';
        } else {
            $error = "Invalid or expired password reset link. Please request a new one.";
            $step = 'request';
        }
    }
}

// Include header
include_once '../includes/header.php';
?>

<div class="container">
    <div class="auth-container">
         
        
        <div class="form-container">
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if (!empty($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if ($step === 'request'): ?>
                <h2 class="form-title">Reset Your Password</h2>
                <p class="text-center mb-4">Enter your email address and we'll send you a link to reset your password.</p>
                
                <form method="post" action="reset-password.php">
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($email); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" name="request_reset" class="btn btn-primary btn-block">Request Password Reset</button>
                    </div>
                </form>
                
                <div class="auth-links">
                    <a href="login.php">Back to Login</a>
                </div>
            <?php elseif ($step === 'reset'): ?>
                <h2 class="form-title">Create New Password</h2>
                <p class="text-center mb-4">Please enter your new password below.</p>
                
                <form method="post" action="reset-password.php">
                    <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                    
                    <div class="form-group">
                        <label for="new_password">New Password</label>
                        <input type="password" id="new_password" name="new_password" class="form-control" required>
                        <small class="form-text text-muted">Password must be at least 8 characters long.</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Confirm New Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" name="reset_password" class="btn btn-primary btn-block">Reset Password</button>
                    </div>
                </form>
                
                <div class="auth-links">
                    <a href="login.php">Back to Login</a>
                </div>
            <?php elseif ($step === 'success'): ?>
                <div class="text-center">
                    <h2 class="form-title">Password Reset Complete</h2>
                    <p>Your password has been updated successfully.</p>
                    <a href="login.php" class="btn btn-primary mt-4">Log In Now</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include_once '../includes/footer.php'; ?>