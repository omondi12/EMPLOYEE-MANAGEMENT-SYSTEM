<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

check_admin_login();

// Check if user has admin/supervisor privileges
if (!isAdminOrSupervisor()) {
    $_SESSION['error_message'] = "You don't have permission to access this page.";
    header("location: ../employee/dashboard.php");
    exit;
}

// Initialize variables
$employee_data = null;
$search_term = "";
$search_err = "";
$action_err = "";
$reason_err = "";

// Process search
if ($_SERVER["REQUEST_METHOD"] == "GET" && isset($_GET['search'])) {
    $search_term = trim($_GET['search']);
    
    if (empty($search_term)) {
        $search_err = "Please enter an Employee ID or Email to search.";
    } else {
        // Search by ID or Email
        $sql = "SELECT e.*, d.dept_name 
                FROM employees e 
                LEFT JOIN departments d ON e.department_id = d.dept_id
                WHERE e.emp_unique_id = ? OR e.email = ?";
                
        if ($stmt = mysqli_prepare($conn, $sql)) {
            mysqli_stmt_bind_param($stmt, "ss", $search_term, $search_term);
            
            if (mysqli_stmt_execute($stmt)) {
                $result = mysqli_stmt_get_result($stmt);
                
                if (mysqli_num_rows($result) > 0) {
                    $employee_data = mysqli_fetch_assoc($result);
                } else {
                    $search_err = "No employee found with that ID or Email.";
                }
            } else {
                $search_err = "Oops! Something went wrong. Please try again later.";
            }
            
            mysqli_stmt_close($stmt);
        }
    }
}

// Process activation/deactivation
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['employee_id'])) {
    $employee_id = intval($_POST['employee_id']);
    $action = $_POST['action'];
    $reason = $_POST['reason'];
    $reason_details = $_POST['reason_details'] ?? '';
    
    // Validate inputs
    if (!in_array($action, ['active', 'inactive', 'suspended'])) {
        $action_err = "Invalid action selected.";
    }
    
    if (empty($reason) && $action != 'active') {
        $reason_err = "Please select a reason for this action.";
    }
    
    // If no errors, process the status change
    if (empty($action_err) && empty($reason_err)) {
        // Get current status
        $status_query = "SELECT status FROM employees WHERE employee_id = ?";
        $status_stmt = mysqli_prepare($conn, $status_query);
        mysqli_stmt_bind_param($status_stmt, "i", $employee_id);
        mysqli_stmt_execute($status_stmt);
        mysqli_stmt_bind_result($status_stmt, $current_status);
        mysqli_stmt_fetch($status_stmt);
        mysqli_stmt_close($status_stmt);
        
        // Update status
        $update_query = "UPDATE employees SET status = ? WHERE employee_id = ?";
        $update_stmt = mysqli_prepare($conn, $update_query);
        mysqli_stmt_bind_param($update_stmt, "si", $action, $employee_id);
        
        if (mysqli_stmt_execute($update_stmt)) {
            // Log the status change
            logStatusChange($employee_id, $current_status, $action, $reason, $reason_details);
            
            // Log the action in audit trail
            $action_details = "Changed status from $current_status to $action. Reason: $reason";
            if (!empty($reason_details)) {
                $action_details .= " - $reason_details";
            }
            logAudit('status_change', 'employee', $employee_id, $action_details);
            
            // Send notification email
            notifyStatusChange($employee_id, $action);
            
            $_SESSION['success_message'] = "Employee status updated successfully.";
            header("location: activate-deactivate.php");
            exit;
        } else {
            $_SESSION['error_message'] = "Error updating employee status.";
        }
        
        mysqli_stmt_close($update_stmt);
    }
}

// Set page title
$page_title = "Activate/Deactivate Employee - County Employee Management";
include_once '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-md-12">
        <h2>Activate/Deactivate Employee</h2>
        <p>Search for an employee by ID or Email, then change their account status.</p>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5>Search Employee</h5>
            </div>
            <div class="card-body">
                <form method="GET" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" class="row g-3">
                    <div class="col-md-8">
                        <input type="text" name="search" class="form-control <?php echo (!empty($search_err)) ? 'is-invalid' : ''; ?>" 
                               placeholder="Enter Employee ID or Email" value="<?php echo $search_term; ?>">
                        <span class="invalid-feedback"><?php echo $search_err; ?></span>
                    </div>
                    <div class="col-md-4">
                        <button type="submit" class="btn btn-primary w-100">Search</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card bg-light">
            <div class="card-header">
                <h5>Quick Info</h5>
            </div>
            <div class="card-body">
                <p><strong>Active:</strong> Employee can log in and access the system.</p>
                <p><strong>Inactive:</strong> Employee account is disabled, cannot log in.</p>
                <p><strong>Suspended:</strong> Temporary hold on account, might be reactivated.</p>
            </div>
        </div>
    </div>
</div>

<?php if ($employee_data): ?>
<div class="row">
    <div class="col-md-12">
        <div class="card mb-4">
            <div class="card-header">
                <h5>Employee Information</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-borderless">
                            <tr>
                                <th>Employee ID:</th>
                                <td><?php echo htmlspecialchars($employee_data['emp_unique_id']); ?></td>
                            </tr>
                            <tr>
                                <th>Name:</th>
                                <td><?php echo htmlspecialchars($employee_data['first_name'] . ' ' . $employee_data['last_name']); ?></td>
                            </tr>
                            <tr>
                                <th>Email:</th>
                                <td><?php echo htmlspecialchars($employee_data['email']); ?></td>
                            </tr>
                            <tr>
                                <th>Department:</th>
                                <td><?php echo htmlspecialchars($employee_data['dept_name']); ?></td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-borderless">
                            <tr>
                                <th>Job Title:</th>
                                <td><?php echo htmlspecialchars($employee_data['job_title']); ?></td>
                            </tr>
                            <tr>
                                <th>Current Status:</th>
                                <td>
                                    <span class="badge <?php 
                                        echo $employee_data['status'] == 'active' ? 'bg-success' : 
                                             ($employee_data['status'] == 'suspended' ? 'bg-warning' : 'bg-danger'); 
                                    ?>">
                                        <?php echo ucfirst($employee_data['status']); ?>
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <th>Created Date:</th>
                                <td><?php echo date('M d, Y', strtotime($employee_data['created_at'])); ?></td>
                            </tr>
                            <tr>
                                <th>Last Login:</th>
                                <td>
                                    <?php 
                                    echo $employee_data['last_login'] ? 
                                        date('M d, Y H:i', strtotime($employee_data['last_login'])) : 
                                        'Never logged in'; 
                                    ?>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>

                <hr>

                <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
                    <input type="hidden" name="employee_id" value="<?php echo $employee_data['employee_id']; ?>">
                    
                    <div class="row mb-3">
                        <label class="col-sm-3 col-form-label">Select Action:</label>
                        <div class="col-sm-9">
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="action" id="action_active" value="active" 
                                       <?php echo $employee_data['status'] == 'active' ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="action_active">
                                    <span class="badge bg-success">Activate</span>
                                </label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="action" id="action_inactive" value="inactive" 
                                       <?php echo $employee_data['status'] == 'inactive' ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="action_inactive">
                                    <span class="badge bg-danger">Deactivate</span>
                                </label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="action" id="action_suspended" value="suspended" 
                                       <?php echo $employee_data['status'] == 'suspended' ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="action_suspended">
                                    <span class="badge bg-warning">Suspend</span>
                                </label>
                            </div>
                            <?php if (!empty($action_err)) { ?>
                                <div class="text-danger"><?php echo $action_err; ?></div>
                            <?php } ?>
                        </div>
                    </div>
                    
                    <div class="row mb-3" id="reason-section">
                        <label class="col-sm-3 col-form-label">Reason:</label>
                        <div class="col-sm-9">
                            <select class="form-select <?php echo (!empty($reason_err)) ? 'is-invalid' : ''; ?>" name="reason" id="reason">
                                <option value="">Select Reason</option>
                                <option value="New Hire">New Hire</option>
                                <option value="Resignation">Resignation</option>
                                <option value="Termination">Termination</option>
                                <option value="Retirement">Retirement</option>
                                <option value="Leave">Leave of Absence</option>
                                <option value="Other">Other</option>
                            </select>
                            <span class="invalid-feedback"><?php echo $reason_err; ?></span>
                        </div>
                    </div>
                    
                    <div class="row mb-3" id="reason-details-section" style="display: none;">
                        <label class="col-sm-3 col-form-label">Details:</label>
                        <div class="col-sm-9">
                            <textarea class="form-control" name="reason_details" rows="3" placeholder="Provide additional details about the reason for this action"></textarea>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <label class="col-sm-3 col-form-label">Authorization:</label>
                        <div class="col-sm-9">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="confirm_action" required>
                                <label class="form-check-label" for="confirm_action">
                                    I, <?php echo $_SESSION['name']; ?>, authorize this action on <?php echo date('M d, Y'); ?>
                                </label>
                            </div>
                        </div>
                    </div>
                    
                    <div class="text-center mt-4">
                        <button type="submit" class="btn btn-primary">Submit</button>
                        <a href="activate-deactivate.php" class="btn btn-secondary ms-2">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript for Dynamic Form Elements -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Show/hide reason selector based on action
    const actionRadios = document.querySelectorAll('input[name="action"]');
    const reasonSection = document.getElementById('reason-section');
    
    actionRadios.forEach(radio => {
        radio.addEventListener('change', function() {
            if (this.value === 'active') {
                reasonSection.style.display = 'none';
                document.getElementById('reason').value = 'New Hire';
            } else {
                reasonSection.style.display = 'flex';
            }
        });
    });
    
    // Show/hide details field when 'Other' is selected
    const reasonSelect = document.getElementById('reason');
    const detailsSection = document.getElementById('reason-details-section');
    
    reasonSelect.addEventListener('change', function() {
        if (this.value === 'Other') {
            detailsSection.style.display = 'flex';
        } else {
            detailsSection.style.display = 'none';
        }
    });
    
    // Initialize based on current values
    const activeAction = document.querySelector('input[name="action"]:checked');
    if (activeAction && activeAction.value === 'active') {
        reasonSection.style.display = 'none';
    }
    
    if (reasonSelect.value === 'Other') {
        detailsSection.style.display = 'flex';
    }
});
</script>
<?php endif; ?>

<?php include_once '../includes/footer.php'; ?>