<?php
// Start session
session_start();
if (!isset($_SESSION['employee_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

// Include necessary files
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

 

// Get employee information
$employee_id = $_SESSION['employee_id']; // Using user_id instead of employee_id
$employee = get_employee($employee_id);

// Get department information if needed
$department = isset($employee['department_id']) ? get_department($employee['department_id']) : null;

// Include header
require_once '../includes/header.php';
?>

<!-- Your dashboard HTML here -->
<div class="container mt-4">
    <h1>Employee Dashboard</h1>
    <div class="card">
        <div class="card-header">
            Welcome, <?php echo htmlspecialchars($_SESSION['name']); ?>
        </div>
        <div class="card-body">
            <p>You are logged in as an employee.</p>
            <?php if (isset($_SESSION['flash_message'])): ?>
        <div class="alert alert-<?php echo $_SESSION['flash_type']; ?>">
            <?php 
                echo $_SESSION['flash_message']; 
                unset($_SESSION['flash_message']);
                unset($_SESSION['flash_type']);
            ?>
        </div>
    <?php endif; ?>
    
    <div class="dashboard-cards">
        <div class="card">
            <div class="card-title">Account Status</div>
            <div class="card-value">
                <span class="status status-<?php echo strtolower($employee['status']); ?>">
                    <?php echo ucfirst($employee['status']); ?>
                </span>
            </div>
        </div>
        
        <div class="card">
            <div class="card-title">Department</div>
            <div class="card-value"><?php echo $department['dept_name']; ?></div>
        </div>
        
        <div class="card">
            <div class="card-title">Job Title</div>
            <div class="card-value"><?php echo $employee['job_title']; ?></div>
        </div>
        
        <div class="card">
            <div class="card-title">Last Login</div>
            <div class="card-value">
                <?php echo $employee['last_login'] ? date('M d, Y H:i', strtotime($employee['last_login'])) : 'First Login'; ?>
            </div>
        </div>
    </div>
    
    <div class="row">
        <div class="col-md-12">
            <div class="form-container">
                <h2 class="form-title">Your Information</h2>
                
                <div class="row">
                    <div class="col-md-3">
                        <div class="text-center mb-4">
                            <img src="<?php echo BASE_URL; ?>/assets/images/<?php echo $employee['profile_picture']; ?>" 
                                 alt="Profile Picture" 
                                 class="img-fluid rounded-circle" 
                                 style="width: 150px; height: 150px; object-fit: cover;">
                        </div>
                    </div>
                    
                    <div class="col-md-9">
                        <table class="table">
                            <tr>
                                <th>Employee ID:</th>
                                <td><?php echo htmlspecialchars($employee['emp_unique_id']); ?></td>
                            </tr>
                            <tr>
                                <th>Full Name:</th>
                                <td><?php echo htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']); ?></td>
                            </tr>
                            <tr>
                                <th>Email:</th>
                                <td><?php echo htmlspecialchars($employee['email']); ?></td>
                            </tr>
                            <tr>
                                <th>Phone:</th>
                                <td><?php echo htmlspecialchars($employee['phone']); ?></td>
                            </tr>
                            <tr>
                                <th>Department:</th>
                                <td><?php echo htmlspecialchars($department['dept_name']); ?></td>
                            </tr>
                            <tr>
                                <th>Job Title:</th>
                                <td><?php echo htmlspecialchars($employee['job_title']); ?></td>
                            </tr>
                            <tr>
                                <th>Account Status:</th>
                                <td>
                                    <span class="status status-<?php echo strtolower($employee['status']); ?>">
                                        <?php echo ucfirst($employee['status']); ?>
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <th>Registered On:</th>
                                <td><?php echo date('F d, Y', strtotime($employee['created_at'])); ?></td>
                            </tr>
                        </table>
                        
                        <div class="mt-4">
                            <a href="<?php echo BASE_URL; ?>/employee/profile.php" class="btn btn-primary">Edit Profile</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Recent Account Activity Section -->
    <div class="form-container mt-4">
        <h2 class="form-title">Recent Account Activity</h2>
        
        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>Date & Time</th>
                        <th>Activity</th>
                        <th>IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $sql = "SELECT * FROM audit_logs 
                    WHERE user_id = ? 
                    ORDER BY created_at DESC 
                    LIMIT 10";
                    
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "i", $employee_id);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $logs = mysqli_fetch_all($result, MYSQLI_ASSOC);
                    
                    if (count($logs) > 0):
                        foreach ($logs as $log):
                    ?>
                    <tr>
                        <td><?php echo date('M d, Y H:i:s', strtotime($log['created_at'])); ?></td>
                        <td><?php echo htmlspecialchars($log['action_type'] . ' - ' . $log['action_details']); ?></td>
                        <td><?php echo htmlspecialchars($log['ip_address']); ?></td>
                    </tr>
                    <?php 
                        endforeach;
                    else:
                    ?>
                    <tr>
                        <td colspan="3" class="text-center">No recent activity found.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
        </div>
    </div>
</div>


 

<?php include_once '../includes/footer.php'; ?>