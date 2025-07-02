<?php
// Start session
session_start();

// Include necessary files
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

// Check if user is logged in
if (!is_logged_in()) {
    redirect_to('../auth/login.php');
}

// Check if user is an employee (not admin)
if (!is_employee()) {
    redirect_to('../index.php');
}

// Get employee information
$employee_id = $_SESSION['employee_id'];
$employee = get_employee($employee_id);

// Initialize variables
$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Personal information update
    if (isset($_POST['update_profile'])) {
        $first_name = trim($_POST['first_name']);
        $last_name = trim($_POST['last_name']);
        $phone = trim($_POST['phone']);
        
        // Basic validation
        if (empty($first_name) || empty($last_name)) {
            $error = "First name and last name are required.";
        } else {
            // Get database connection
            global $conn;
            
            // Sanitize inputs
            $first_name_escaped = $conn->real_escape_string($first_name);
            $last_name_escaped = $conn->real_escape_string($last_name);
            $phone_escaped = $conn->real_escape_string($phone);
            $employee_id_escaped = $conn->real_escape_string($employee_id);
            
            // Update profile
            $query = "UPDATE employees 
                      SET first_name = '$first_name_escaped', 
                          last_name = '$last_name_escaped', 
                          phone = '$phone_escaped' 
                      WHERE employee_id = '$employee_id_escaped'";
            
            if ($conn->query($query)) {
                // Log the action
                log_action(
                    'Profile Update', 
                    'User', 
                    $employee_id, 
                    $employee_id, 
                    "User updated profile information", 
                    get_client_ip(), 
                    $_SERVER['HTTP_USER_AGENT']
                );
                
                $success = "Profile information updated successfully.";
                // Add this debugging code at the beginning after you get employee data
var_dump($employee);
// or
echo '<pre>';
print_r($employee);
echo '</pre>';
                // Refresh employee data
                $employee = get_employee($employee_id);
            } else {
                $error = "Error updating profile: " . $conn->error;
            }
        }
    }
    
    // Password update
    if (isset($_POST['update_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        // Validate input
        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $error = "All password fields are required.";
        } elseif (!password_verify($current_password, $employee['password'])) {
            $error = "Current password is incorrect.";
        } elseif (strlen($new_password) < 8) {
            $error = "New password must be at least 8 characters long.";
        } elseif ($new_password !== $confirm_password) {
            $error = "New passwords do not match.";
        } else {
            // Hash the new password
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            // Get database connection
            global $conn;
            
            // Sanitize inputs
            $hashed_password_escaped = $conn->real_escape_string($hashed_password);
            $employee_id_escaped = $conn->real_escape_string($employee_id);
            
            // Update password
            $query = "UPDATE employees SET password = '$hashed_password_escaped' WHERE employee_id = '$employee_id_escaped'";
            
            if ($conn->query($query)) {
                // Log the action
                log_action(
                    'Password Change', 
                    'User', 
                    $employee_id, 
                    $employee_id, 
                    "User changed their password", 
                    get_client_ip(), 
                    $_SERVER['HTTP_USER_AGENT']
                );
                
                $success = "Password updated successfully.";
            } else {
                $error = "Error updating password: " . $conn->error;
            }
        }
    }
    
    // Profile picture update
    if (isset($_POST['update_picture'])) {
        if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] == 0) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
            $max_size = 2 * 1024 * 1024; // 2MB
            
            if (!in_array($_FILES['profile_picture']['type'], $allowed_types)) {
                $error = "Only JPG, PNG, and GIF files are allowed.";
            } elseif ($_FILES['profile_picture']['size'] > $max_size) {
                $error = "File size must be less than 2MB.";
            } else {
                // Generate unique filename
                $file_extension = pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION);
                $new_filename = 'profile_' . $employee_id . '_' . time() . '.' . $file_extension;
                $upload_dir = '../assets/images/';
                
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                // Move uploaded file
                if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $upload_dir . $new_filename)) {
                    // Get database connection
                    global $conn;
                    
                    // Sanitize inputs
                    $new_filename_escaped = $conn->real_escape_string($new_filename);
                    $employee_id_escaped = $conn->real_escape_string($employee_id);
                    
                    // Update profile picture
                    $query = "UPDATE employees SET profile_picture = '$new_filename_escaped' WHERE employee_id = '$employee_id_escaped'";
                    
                    if ($conn->query($query)) {
                        // Log the action
                        log_action(
                            'Profile Picture Update', 
                            'User', 
                            $employee_id, 
                            $employee_id, 
                            "User updated profile picture", 
                            get_client_ip(), 
                            $_SERVER['HTTP_USER_AGENT']
                        );
                        
                        $success = "Profile picture updated successfully.";
                        
                        // Refresh employee data
                        $employee = get_employee($employee_id);
                    } else {
                        $error = "Error updating profile picture in database: " . $conn->error;
                    }
                } else {
                    $error = "Error uploading file.";
                }
            }
        } else {
            $error = "Please select a file to upload.";
        }
    }
}

// Include header
require_once '../includes/header.php';
?>

<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Edit Profile</h1>
        <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
    </div>
    
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <?php if (!empty($success)): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <div class="row">

        <!-- Profile Picture -->
        <div class="col-md-4">
            <div class="form-container">
                <h2 class="form-title">Profile Picture</h2>
                
                <div class="text-center mb-4">
                    <img src="<?php echo BASE_URL; ?>/assets/images/<?php echo !empty($employee['profile_picture']) ? $employee['profile_picture'] : 'default.jpg'; ?>" 
                         alt="Profile Picture" 
                         class="img-fluid rounded-circle" 
                         style="width: 200px; height: 200px; object-fit: cover;">
                </div>
                
                <form method="post" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="profile_picture">Upload New Picture</label>
                        <input type="file" id="profile_picture" name="profile_picture" class="form-control-file" required>
                        <small class="form-text text-muted">Max file size: 2MB. Allowed formats: JPG, PNG, GIF</small>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" name="update_picture" class="btn btn-primary btn-block">Update Picture</button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Personal Information -->
        <div class="col-md-8">
            <div class="form-container">
                <h2 class="form-title">Personal Information</h2>
                
                <form method="post">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="first_name">First Name</label>
                                <input type="text" id="first_name" name="first_name" class="form-control" value="<?php echo htmlspecialchars($employee['first_name']); ?>" required>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="last_name">Last Name</label>
                                <input type="text" id="last_name" name="last_name" class="form-control" value="<?php echo htmlspecialchars($employee['last_name']); ?>" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="email">Email Address</label>
                                <input type="email" id="email" class="form-control" value="<?php echo htmlspecialchars($employee['email']); ?>" disabled>
                                <small class="form-text text-muted">Email cannot be changed. Contact administrator for assistance.</small>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="phone">Phone Number</label>
                                <input type="tel" id="phone" name="phone" class="form-control" value="<?php echo htmlspecialchars($employee['phone']); ?>">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="department">Department</label>
                                <input type="text" id="department" class="form-control" value="<?php echo htmlspecialchars(get_department_name($employee['department_id'])); ?>" disabled>
                                <small class="form-text text-muted">Department cannot be changed. Contact administrator for assistance.</small>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="job_title">Job Title</label>
                                <input type="text" id="job_title" class="form-control" value="<?php echo htmlspecialchars($employee['job_title']); ?>" disabled>
                                <small class="form-text text-muted">Job title cannot be changed. Contact administrator for assistance.</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" name="update_profile" class="btn btn-primary">Update Profile</button>
                    </div>
                </form>
            </div>
            
            <!-- Change Password -->
            <div class="form-container mt-4">
                <h2 class="form-title">Change Password</h2>
                
                <form method="post">
                    <div class="form-group">
                        <label for="current_password">Current Password</label>
                        <input type="password" id="current_password" name="current_password" class="form-control" required>
                    </div>
                    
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
                        <button type="submit" name="update_password" class="btn btn-primary">Change Password</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include_once '../includes/footer.php'; ?>