<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Check if user is logged in and is an admin
 
session_start();
if (!isset($_SESSION['employee_id'])) {
    header("Location: ../auth/login.php");
    exit;
}
// Get dashboard statistics
$stats = [
    'total_employees' => get_count('employees'),
    'active_employees' => get_count('employees', "status = 'active'"),
    'inactive_employees' => get_count('employees', "status = 'inactive'"),
    'suspended_employees' => get_count('employees', "status = 'suspended'"),
    'recent_activations' => get_recent_status_changes('active', 5),
    'recent_deactivations' => get_recent_status_changes('inactive', 5)
];

// Page title
$page_title = "Admin Dashboard";

// Include header
include_once '../includes/header.php';
?>

<div class="container mt-4">
    <h1>Admin Dashboard</h1>
    
    <div class="row mt-4">
        <!-- Statistics Cards -->
        <div class="col-md-3">
            <div class="card bg-primary text-white mb-4">
                <div class="card-body">
                    <h5>Total Employees</h5>
                    <h2><?php echo $stats['total_employees']; ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white mb-4">
                <div class="card-body">
                    <h5>Active Employees</h5>
                    <h2><?php echo $stats['active_employees']; ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-dark mb-4">
                <div class="card-body">
                    <h5>Inactive Employees</h5>
                    <h2><?php echo $stats['inactive_employees']; ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-danger text-white mb-4">
                <div class="card-body">
                    <h5>Suspended Employees</h5>
                    <h2><?php echo $stats['suspended_employees']; ?></h2>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row mt-4">
        <!-- Recent Activity -->
        <div class="col-md-6">
            <div class="card mb-4">
                <div class="card-header">
                    <h5>Recent Activations</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Employee</th>
                                    <th>Department</th>
                                    <th>Approved By</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($stats['recent_activations'] as $activation): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($activation['employee_name']); ?></td>
                                    <td><?php echo htmlspecialchars($activation['department']); ?></td>
                                    <td><?php echo htmlspecialchars($activation['approved_by']); ?></td>
                                    <td><?php echo format_date($activation['action_date']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($stats['recent_activations'])): ?>
                                <tr>
                                    <td colspan="4" class="text-center">No recent activations</td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="card mb-4">
                <div class="card-header">
                    <h5>Recent Deactivations</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Employee</th>
                                    <th>Department</th>
                                    <th>Reason</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($stats['recent_deactivations'] as $deactivation): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($deactivation['employee_name']); ?></td>
                                    <td><?php echo htmlspecialchars($deactivation['department']); ?></td>
                                    <td><?php echo htmlspecialchars($deactivation['reason']); ?></td>
                                    <td><?php echo format_date($deactivation['action_date']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($stats['recent_deactivations'])): ?>
                                <tr>
                                    <td colspan="4" class="text-center">No recent deactivations</td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row mt-4">
        <!-- Quick Links -->
        <div class="col-md-12">
            <div class="card mb-4">
                <div class="card-header">
                    <h5>Quick Actions</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <a href="manage-employees.php" class="btn btn-primary btn-block">
                                <i class="fas fa-users"></i> Manage Employees
                            </a>
                        </div>
                        <div class="col-md-3 mb-3">
                            <a href="activate-deactivate.php" class="btn btn-success btn-block">
                                <i class="fas fa-toggle-on"></i> Activate/Deactivate
                            </a>
                        </div>
                        <div class="col-md-3 mb-3">
                            <a href="audit-logs.php" class="btn btn-info btn-block">
                                <i class="fas fa-history"></i> Audit Logs
                            </a>
                        </div>
                        <div class="col-md-3 mb-3">
                            <a href="reports.php" class="btn btn-secondary btn-block">
                                <i class="fas fa-chart-bar"></i> Reports
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once '../includes/footer.php'; ?>