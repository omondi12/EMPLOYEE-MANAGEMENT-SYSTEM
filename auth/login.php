<?php
 session_start();
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Check for existing session - FIXED SECTION
if (isset($_SESSION['employee_id'])) {
    // Redirect based on role
    if ($_SESSION['role_id'] == 1) {
        header("Location: ../admin/dashboard.php");
        exit;
    } else {
        header("Location: ../employee/dashboard.php");
        exit;
    }
}

// Initialize variables
$email = $password = "";
$email_err = $password_err = $login_err = "";

// Process login data when form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Validate email
    if (empty(trim($_POST["email"]))) {
        $email_err = "Please enter your email.";
    } else {
        $email = trim($_POST["email"]);
    }
    
    // Validate password
    if (empty(trim($_POST["password"]))) {
        $password_err = "Please enter your password.";
    } else {
        $password = trim($_POST["password"]);
    }
    
    // Check for too many failed login attempts
    $attemptsQuery = "SELECT COUNT(*) as count FROM login_attempts 
                     WHERE email = ? AND attempt_time > (NOW() - INTERVAL 15 MINUTE)";
    $attemptsStmt = mysqli_prepare($conn, $attemptsQuery);
    mysqli_stmt_bind_param($attemptsStmt, "s", $email);
    mysqli_stmt_execute($attemptsStmt);
    $attemptsResult = mysqli_stmt_get_result($attemptsStmt);
    $attemptsRow = mysqli_fetch_assoc($attemptsResult);
    $attempts = $attemptsRow['count'];
    
    if ($attempts >= 5) {
        $login_err = "Too many failed login attempts. Please try again later or reset your password.";
    }
    // Validate credentials
    else if (empty($email_err) && empty($password_err)) {
        // Prepare a select statement
        $sql = "SELECT employee_id, emp_unique_id, first_name, last_name, email, password, status, role_id FROM employees WHERE email = ?";
        
        if ($stmt = mysqli_prepare($conn, $sql)) {
            // Bind variables to the statement as parameters
            mysqli_stmt_bind_param($stmt, "s", $param_email);
            
            // Set parameters
            $param_email = $email;
            
            // Execute the statement
            if (mysqli_stmt_execute($stmt)) {
                // Store result
                mysqli_stmt_store_result($stmt);
                
                // Check if email exists, if yes then verify password
                if (mysqli_stmt_num_rows($stmt) == 1) {
                    // Bind result variables
                    mysqli_stmt_bind_result($stmt, $id, $emp_id, $first_name, $last_name, $email, $hashed_password, $status, $role_id);
                    
                    if (mysqli_stmt_fetch($stmt)) {
                        if (password_verify($password, $hashed_password)) {
                            // Check if account is active
                            if ($status == 'active') {
                                // Password is correct, clear existing session data
                                session_regenerate_id(true);
                                
                                // Store data in session variables - CONSISTENCY IS KEY HERE
                                $_SESSION['employee_id'] = $id;  // Keep as user_id for consistency
                                $_SESSION['emp_unique_id'] = $emp_id;
                                $_SESSION['name'] = $first_name . ' ' . $last_name;
                                $_SESSION['email'] = $email;
                                $_SESSION['role_id'] = $role_id;
                                
                                // Update last login timestamp
                                $update_query = "UPDATE employees SET last_login = NOW() WHERE employee_id = $id";
                                mysqli_query($conn, $update_query);
                                
                                // Log the successful login
                                $logQuery = "INSERT INTO audit_logs (action_type, entity_type, entity_id, employee_id, action_details, ip_address, user_agent) 
                                    VALUES ('login', 'employee', ?, ?, 'Successful login', ?, ?)";
                               $logStmt = mysqli_prepare($conn, $logQuery);
                               if (!$logStmt) {
                                   // Log the error for debugging
                                   error_log("Prepare failed: " . mysqli_error($conn));
                                   // Continue with login even if logging fails
                               } else {
                                   $ipAddress = $_SERVER['REMOTE_ADDR'];
                                   $userAgent = $_SERVER['HTTP_USER_AGENT'];
                                   mysqli_stmt_bind_param($logStmt, "iiss", 
                                       $id, 
                                       $id,
                                       $ipAddress,
                                       $userAgent
                                   );
                                   mysqli_stmt_execute($logStmt);
                                   mysqli_stmt_close($logStmt);
                               }
                                
                                // Redirect based on role
                                if ($role_id == 1) {
                                    header("Location: ../admin/dashboard.php");
                                } else {
                                    header("Location: ../employee/dashboard.php");
                                }
                                exit;
                            } else {
                                $login_err = "Your account is not active. Please contact the administrator.";
                                
                                // Log failed attempt
                                $failedQuery = "INSERT INTO login_attempts (email, ip_address) VALUES (?, ?)";
                                $failedStmt = mysqli_prepare($conn, $failedQuery);
                                $ipAddress = $_SERVER['REMOTE_ADDR'];
                                mysqli_stmt_bind_param($failedStmt, "ss", $email, $ipAddress);
                                mysqli_stmt_execute($failedStmt);
                            }
                        } else {
                            // Password is not valid, record failed attempt
                            $login_err = "Invalid email or password.";
                            
                            // Log failed attempt
                            $failedQuery = "INSERT INTO login_attempts (email, ip_address) VALUES (?, ?)";
                            $failedStmt = mysqli_prepare($conn, $failedQuery);
                            $ipAddress = $_SERVER['REMOTE_ADDR'];
                            mysqli_stmt_bind_param($failedStmt, "ss", $email, $ipAddress);
                            mysqli_stmt_execute($failedStmt);
                        }
                    }
                } else {
                    // Email doesn't exist, record failed attempt
                    $login_err = "Invalid email or password.";
                    
                    // Log failed attempt
                    $failedQuery = "INSERT INTO login_attempts (email, ip_address) VALUES (?, ?)";
                    $failedStmt = mysqli_prepare($conn, $failedQuery);
                    $ipAddress = $_SERVER['REMOTE_ADDR'];
                    mysqli_stmt_bind_param($failedStmt, "ss", $email, $ipAddress);
                    mysqli_stmt_execute($failedStmt);
                }
            } else {
                $login_err = "Oops! Something went wrong. Please try again later.";
            }
            
            // Close statement
            mysqli_stmt_close($stmt);
        }
    }
}

// Set page title
$page_title = "Login - Employee Management System";
include_once '../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-5">
        <div class="card shadow-lg border-0 rounded-lg mt-5">
            <div class="card-header">
                <h3 class="text-center font-weight-light my-4">Login</h3>
            </div>
            <div class="card-body">
                <?php if (!empty($login_err)) { ?>
                    <div class="alert alert-danger"><?php echo $login_err; ?></div>
                <?php } ?>
                
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" name="email" id="email" class="form-control <?php echo (!empty($email_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $email; ?>">
                        <span class="invalid-feedback"><?php echo $email_err; ?></span>
                    </div>
                    
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" name="password" id="password" class="form-control <?php echo (!empty($password_err)) ? 'is-invalid' : ''; ?>">
                        <span class="invalid-feedback"><?php echo $password_err; ?></span>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="remember-me" name="remember-me">
                            <label class="form-check-label" for="remember-me">Remember Me</label>
                        </div>
                    </div>
                    
                    <div class="d-grid">
                        <button type="submit" class="btn btn-outline-success">Login</button>
                    </div>
                </form>
            </div>
            <div class="card-footer text-center py-3">
                <div class="small">
                    <a href="reset-password.php">Forgot Password?</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once '../includes/footer.php'; ?>
    
 