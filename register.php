<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Initialize variables
$first_name = $last_name = $email = $password = $confirm_password = $phone = $job_title = "";
$first_name_err = $last_name_err = $email_err = $password_err = $confirm_password_err = $phone_err = $job_title_err = $department_err = "";

// Get departments for dropdown
$departments_query = "SELECT * FROM departments ORDER BY dept_name";
$departments_result = mysqli_query($conn, $departments_query);

// Process form data when submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Validate first name
    if (empty(trim($_POST["first_name"]))) {
        $first_name_err = "Please enter your first name.";
    } else {
        $first_name = trim($_POST["first_name"]);
    }
    
    // Validate last name
    if (empty(trim($_POST["last_name"]))) {
        $last_name_err = "Please enter your last name.";
    } else {
        $last_name = trim($_POST["last_name"]);
    }
    
    // Validate email
    if (empty(trim($_POST["email"]))) {
        $email_err = "Please enter your email.";
    } else {
        // Prepare a select statement to check if email already exists
        $sql = "SELECT employee_id FROM employees WHERE email = ?";
        
        if ($stmt = mysqli_prepare($conn, $sql)) {
            mysqli_stmt_bind_param($stmt, "s", $param_email);
            $param_email = trim($_POST["email"]);
            
            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_store_result($stmt);
                
                if (mysqli_stmt_num_rows($stmt) > 0) {
                    $email_err = "This email is already registered.";
                } else {
                    $email = trim($_POST["email"]);
                }
            } else {
                echo "Oops! Something went wrong. Please try again later.";
            }
            
            mysqli_stmt_close($stmt);
        }
    }
    
    // Validate phone number
    if (!empty(trim($_POST["phone"]))) {
        // Simple validation to ensure phone has at least 10 digits
        if (strlen(preg_replace('/[^0-9]/', '', trim($_POST["phone"]))) < 10) {
            $phone_err = "Please enter a valid phone number.";
        } else {
            $phone = trim($_POST["phone"]);
        }
    }
    
    // Validate job title
    if (empty(trim($_POST["job_title"]))) {
        $job_title_err = "Please enter your job title.";
    } else {
        $job_title = trim($_POST["job_title"]);
    }
    
    // Validate department
    if (empty($_POST["department_id"])) {
        $department_err = "Please select your department.";
    }
    
    // Validate password
    if (empty(trim($_POST["password"]))) {
        $password_err = "Please enter a password.";     
    } elseif (strlen(trim($_POST["password"])) < 8) {
        $password_err = "Password must have at least 8 characters.";
    } else {
        $password = trim($_POST["password"]);
    }
    
    // Validate confirm password
    if (empty(trim($_POST["confirm_password"]))) {
        $confirm_password_err = "Please confirm password.";     
    } else {
        $confirm_password = trim($_POST["confirm_password"]);
        if (empty($password_err) && ($password != $confirm_password)) {
            $confirm_password_err = "Passwords did not match.";
        }
    }
    
    // Check input errors before inserting in database
    if (empty($first_name_err) && empty($last_name_err) && empty($email_err) && 
        empty($password_err) && empty($confirm_password_err) && empty($job_title_err) && empty($department_err)) {
        
        // Generate unique employee ID
        $dept_query = "SELECT dept_name FROM departments WHERE dept_id = ?";
        $dept_stmt = mysqli_prepare($conn, $dept_query);
        mysqli_stmt_bind_param($dept_stmt, "i", $_POST["department_id"]);
        mysqli_stmt_execute($dept_stmt);
        mysqli_stmt_store_result($dept_stmt);
        mysqli_stmt_bind_result($dept_stmt, $dept_name);
        mysqli_stmt_fetch($dept_stmt);
        mysqli_stmt_close($dept_stmt);
        
        $dept_prefix = substr(strtoupper(preg_replace('/[^a-zA-Z]/', '', $dept_name)), 0, 3);
        $emp_unique_id = generateEmployeeID($dept_prefix);
        
        // Prepare an insert statement
        $sql = "INSERT INTO employees (emp_unique_id, first_name, last_name, email, password, phone, department_id, job_title, role_id, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        if ($stmt = mysqli_prepare($conn, $sql)) {
            // Set parameters
            $param_emp_id = $emp_unique_id;
            $param_firstname = $first_name;
            $param_lastname = $last_name;
            $param_email = $email;
            $param_password = password_hash($password, PASSWORD_DEFAULT); // Hash the password
            $param_phone = $phone;
            $param_department = $_POST["department_id"];
            $param_job_title = $job_title;
            $param_role_id = 3; // Default to 'Employee' role
            $param_status = 'inactive'; // Default status is inactive
            
            // Bind variables to the prepared statement as parameters
            mysqli_stmt_bind_param($stmt, "ssssssisis", $param_emp_id, $param_firstname, $param_lastname, 
                $param_email, $param_password, $param_phone, $param_department, $param_job_title, 
                $param_role_id, $param_status);
            
            // Attempt to execute the prepared statement
            if (mysqli_stmt_execute($stmt)) {
                // Get the new employee ID
                $new_employee_id = mysqli_insert_id($conn);
                
                // Log the registration
                logAudit('register', 'employee', $new_employee_id, 'New employee registration');
                
                // Send notification to HR/Admin
                $admin_query = "SELECT email FROM employees WHERE role_id = 1 LIMIT 1"; // Role 1 is Admin
                $admin_result = mysqli_query($conn, $admin_query);
                if ($admin_result && mysqli_num_rows($admin_result) > 0) {
                    $admin_row = mysqli_fetch_assoc($admin_result);
                    $admin_email = $admin_row['email'];
                    
                    $subject = "New Employee Registration";
                    $message = "<html><body>";
                    $message .= "<h2>New Employee Registration</h2>";
                    $message .= "<p>A new employee has registered and needs account activation:</p>";
                    $message .= "<p><strong>Name:</strong> " . htmlspecialchars($first_name . ' ' . $last_name) . "</p>";
                    $message .= "<p><strong>Employee ID:</strong> " . htmlspecialchars($emp_unique_id) . "</p>";
                    $message .= "<p><strong>Email:</strong> " . htmlspecialchars($email) . "</p>";
                    $message .= "<p><strong>Department:</strong> " . htmlspecialchars($dept_name) . "</p>";
                    $message .= "<p><strong>Job Title:</strong> " . htmlspecialchars($job_title) . "</p>";
                    $message .= "<p>Please login to the system to review and activate this account.</p>";
                    $message .= "</body></html>";
                    
                    sendEmail($admin_email, $subject, $message);
                }
                
                // Redirect to login page with success message
                $_SESSION['success_message'] = "Registration successful! Your account needs to be activated by an administrator before you can log in.";
                header("location: auth/login.php");
                exit;
            } else {
                echo "Oops! Something went wrong. Please try again later.";
            }
            
            // Close statement
            mysqli_stmt_close($stmt);
        }
    }
}

// Set page title
$page_title = "Register - County Employee Management";
include_once 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card shadow-lg border-0 rounded-lg mt-5">
            <div class="card-header">
                <h3 class="text-center font-weight-light my-4">Create Account</h3>
            </div>
            <div class="card-body">
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" enctype="multipart/form-data">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="first_name" class="form-label">First Name</label>
                                <input type="text" name="first_name" id="first_name" class="form-control <?php echo (!empty($first_name_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $first_name; ?>">
                                <span class="invalid-feedback"><?php echo $first_name_err; ?></span>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="last_name" class="form-label">Last Name</label>
                                <input type="text" name="last_name" id="last_name" class="form-control <?php echo (!empty($last_name_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $last_name; ?>">
                                <span class="invalid-feedback"><?php echo $last_name_err; ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" name="email" id="email" class="form-control <?php echo (!empty($email_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $email; ?>">
                                <span class="invalid-feedback"><?php echo $email_err; ?></span>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="phone" class="form-label">Phone Number</label>
                                <input type="tel" name="phone" id="phone" class="form-control <?php echo (!empty($phone_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $phone; ?>">
                                <span class="invalid-feedback"><?php echo $phone_err; ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="department_id" class="form-label">Department</label>
                                <select name="department_id" id="department_id" class="form-select <?php echo (!empty($department_err)) ? 'is-invalid' : ''; ?>">
                                    <option value="">Select Department</option>
                                    <option value="1">Environment & Natural Resources</option>
                                    <option value="2">Youth, Sports, Gender, Culture, Social Services, Co-operatives & Special Programmes</option>
                                    <option value="3">Finance, IT & Economic Planning</option>
                                    <option value="4">Public Service</option>
                                    <option value="5">Agriculture, Livestock & Irrigation</option>
                                    <option value="6">Energy, Transport & Infrastructure Development</option>
                                    <option value="7">Commerce, Trade, Industry & Investment</option>
                                    <option value="8">Health, Water & Sanitation</option>
                                    <option value="9">Education & Technical Training</option>
                                    <option value="10">Lands, Housing & Planning</option>
                                    <?php 
                                    if ($departments_result) {
                                        while ($row = mysqli_fetch_assoc($departments_result)) {
                                            $selected = ($_POST["department_id"] == $row['dept_id']) ? 'selected' : '';
                                            echo "<option value='" . $row['dept_id'] . "' $selected>" . $row['dept_name'] . "</option>";
                                        }
                                    }
                                    ?>
                                </select>
                                <span class="invalid-feedback"><?php echo $department_err; ?></span>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="job_title" class="form-label">Job Title</label>
                                <input type="text" name="job_title" id="job_title" class="form-control <?php echo (!empty($job_title_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $job_title; ?>">
                                <span class="invalid-feedback"><?php echo $job_title_err; ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="password" class="form-label">Password</label>
                                <input type="password" name="password" id="password" class="form-control <?php echo (!empty($password_err)) ? 'is-invalid' : ''; ?>">
                                <span class="invalid-feedback"><?php echo $password_err; ?></span>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="confirm_password" class="form-label">Confirm Password</label>
                                <input type="password" name="confirm_password" id="confirm_password" class="form-control <?php echo (!empty($confirm_password_err)) ? 'is-invalid' : ''; ?>">
                                <span class="invalid-feedback"><?php echo $confirm_password_err; ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="terms" name="terms" required>
                            <label class="form-check-label" for="terms">
                                I agree to the terms and conditions
                            </label>
                        </div>
                    </div>
                    
                    <div class="mt-4 mb-0">
                        <div class="d-grid">
                            <button type="submit" class="btn btn-outline-success btn-block">Create Account</button>
                        </div>
                    </div>
                </form>
            </div>
            <div class="card-footer text-center py-3">
                <div class="small"><a href="auth/login.php">Already have an account? Go to login</a></div>
            </div>
        </div>
    </div>
</div>

<?php include_once 'includes/footer.php'; ?>