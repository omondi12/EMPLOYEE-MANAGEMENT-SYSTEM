<?php


require_once '../includes/config.php';
require_once '../includes/functions.php';


// Check if user is logged in and is an admin
check_admin_login();

// Handle filters
$filter_action = isset($_GET['action_type']) ? $_GET['action_type'] : '';
$filter_entity = isset($_GET['entity_type']) ? $_GET['entity_type'] : '';
$filter_date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$filter_date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$filter_user = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;

// Set up pagination
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$per_page = 20;
$offset = ($page - 1) * $per_page;

// Get audit logs based on filters
$logs = get_audit_logs($filter_action, $filter_entity, $filter_date_from, $filter_date_to, $filter_user, $per_page, $offset);
$total_logs = count_audit_logs($filter_action, $filter_entity, $filter_date_from, $filter_date_to, $filter_user);
$total_pages = ceil($total_logs / $per_page);

// Get admin users for filter dropdown
$admin_users = get_users_by_role([1, 2]); // Admin and Supervisor roles

// Page title
$page_title = "Audit Logs";

// Include header
include_once '../includes/header.php';
?>

<div class="container mt-4">
    <h1>Audit Logs</h1>
    
    <!-- Filters -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="audit-logs.php" class="row">
                <div class="col-md-2 mb-2">
                    <label for="action_type">Action Type</label>
                    <select name="action_type" id="action_type" class="form-control">
                        <option value="">All Actions</option>
                        <option value="login" <?php echo $filter_action == 'login' ? 'selected' : ''; ?>>Login</option>
                        <option value="logout" <?php echo $filter_action == 'logout' ? 'selected' : ''; ?>>Logout</option>
                        <option value="create" <?php echo $filter_action == 'create' ? 'selected' : ''; ?>>Create</option>
                        <option value="update" <?php echo $filter_action == 'update' ? 'selected' : ''; ?>>Update</option>
                        <option value="delete" <?php echo $filter_action == 'delete' ? 'selected' : ''; ?>>Delete</option>
                        <option value="activate" <?php echo $filter_action == 'activate' ? 'selected' : ''; ?>>Activate</option>
                        <option value="deactivate" <?php echo $filter_action == 'deactivate' ? 'selected' : ''; ?>>Deactivate</option>
                    </select>
                </div>
                <div class="col-md-2 mb-2">
                    <label for="entity_type">Entity Type</label>
                    <select name="entity_type" id="entity_type" class="form-control">
                        <option value="">All Entities</option>
                        <option value="employee" <?php echo $filter_entity == 'employee' ? 'selected' : ''; ?>>Employee</option>
                        <option value="account" <?php echo $filter_entity == 'account' ? 'selected' : ''; ?>>Account</option>
                        <option value="department" <?php echo $filter_entity == 'department' ? 'selected' : ''; ?>>Department</option>
                    </select>
                </div>
                <div class="col-md-2 mb-2">
                    <label for="date_from">Date From</label>
                    <input type="date" name="date_from" id="date_from" class="form-control" value="<?php echo $filter_date_from; ?>">
                </div>
                <div class="col-md-2 mb-2">
                    <label for="date_to">Date To</label>
                    <input type="date" name="date_to" id="date_to" class="form-control" value="<?php echo $filter_date_to; ?>">
                </div>
                <div class="col-md-2 mb-2">
                    <label for="user_id">User</label>
                    <select name="user_id" id="user_id" class="form-control">
                        <option value="0">All Users</option>
                        <?php foreach ($admin_users as $user): ?>
                        <option value="<?php echo $user['employee_id']; ?>" <?php echo $filter_user == $user['employee_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 mb-2">
                    <label>&nbsp;</label>
                    <button type="submit" class="btn btn-primary btn-block">Filter</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Logs Table -->
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Date/Time</th>
                            <th>User</th>
                            <th>Action</th>
                            <th>Entity</th>
                            <th>Details</th>
                            <th>IP Address</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($logs)): ?>
                        <tr>
                            <td colspan="6" class="text-center">No audit logs found</td>
                        </tr>
                        <?php else: ?>
                            <?php foreach ($logs as $log): ?>
                            <tr>
                                <td><?php echo format_datetime($log['created_at']); ?></td>
                                <td><?php echo htmlspecialchars($log['user_name']); ?></td>
                                <td>
                                    <?php
                                    // Set appropriate badge color based on action type
                                    $badge_class = 'secondary';
                                    switch ($log['action_type']) {
                                        case 'login':
                                        case 'create':
                                            $badge_class = 'success';
                                            break;
                                        case 'logout':
                                            $badge_class = 'info';
                                            break;
                                        case 'update':
                                        case 'activate':
                                            $badge_class = 'primary';
                                            break;
                                        case 'delete':
                                        case 'deactivate':
                                            $badge_class = 'danger';
                                            break;
                                    }
                                    ?>
                                    <span class="badge badge-<?php echo $badge_class; ?> text-info">
                                        <?php echo ucfirst(htmlspecialchars($log['action_type'])); ?>
                                    </span>
                                </td>
                                <td><?php echo ucfirst(htmlspecialchars($log['entity_type'])); ?></td>
                                <td>
                                <button class="btn btn-sm btn-outline-info view-details" type="button" data-toggle="modal" data-target="#logDetails<?php echo $log['audit_id']; ?>">
                                    View Details
                                </button>
                                    
                                    <!-- Details Modal -->
                                    <div class="modal fade" id="logDetails<?php echo $log['audit_id']; ?>" tabindex="-1" role="dialog" aria-hidden="true">
                                        <div class="modal-dialog" role="document">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Log Details</h5>
                                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                        <span aria-hidden="true">&times;</span>
                                                    </button>
                                                </div>
                                                <div class="modal-body">
                                                    <p><strong>Date/Time:</strong> <?php echo format_datetime($log['created_at']); ?></p>
                                                    <p><strong>User:</strong> <?php echo htmlspecialchars($log['user_name']); ?></p>
                                                    <p><strong>Action:</strong> <?php echo ucfirst(htmlspecialchars($log['action_type'])); ?></p>
                                                    <p><strong>Entity Type:</strong> <?php echo ucfirst(htmlspecialchars($log['entity_type'])); ?></p>
                                                    <p><strong>Entity ID:</strong> <?php echo htmlspecialchars($log['entity_id']); ?></p>
                                                    <p><strong>IP Address:</strong> <?php echo htmlspecialchars($log['ip_address']); ?></p>
                                                    <p><strong>User Agent:</strong> <?php echo htmlspecialchars($log['user_agent']); ?></p>
                                                    
                                                    <div class="mt-3">
                                                        <h6>Details:</h6>
                                                        <pre class="p-3 bg-light"><?php echo htmlspecialchars($log['action_details']); ?></pre>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($log['ip_address']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
            <nav aria-label="Page navigation">
                <ul class="pagination justify-content-center mt-4">
                    <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $page-1; ?>&action_type=<?php echo urlencode($filter_action); ?>&entity_type=<?php echo urlencode($filter_entity); ?>&date_from=<?php echo urlencode($filter_date_from); ?>&date_to=<?php echo urlencode($filter_date_to); ?>&user_id=<?php echo $filter_user; ?>">Previous</a>
                    </li>
                    
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $i; ?>&action_type=<?php echo urlencode($filter_action); ?>&entity_type=<?php echo urlencode($filter_entity); ?>&date_from=<?php echo urlencode($filter_date_from); ?>&date_to=<?php echo urlencode($filter_date_to); ?>&user_id=<?php echo $filter_user; ?>"><?php echo $i; ?></a>
                    </li>
                    <?php endfor; ?>
                    
                    <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $page+1; ?>&action_type=<?php echo urlencode($filter_action); ?>&entity_type=<?php echo urlencode($filter_entity); ?>&date_from=<?php echo urlencode($filter_date_from); ?>&date_to=<?php echo urlencode($filter_date_to); ?>&user_id=<?php echo $filter_user; ?>">Next</a>
                    </li>
                </ul>
            </nav>
            <?php endif; ?>
            
            <!-- Export Options -->
            <div class="mt-4 text-right">
                <form method="POST" action="../includes/export_logs.php" class="d-inline">
                    <input type="hidden" name="action_type" value="<?php echo htmlspecialchars($filter_action); ?>">
                    <input type="hidden" name="entity_type" value="<?php echo htmlspecialchars($filter_entity); ?>">
                    <input type="hidden" name="date_from" value="<?php echo htmlspecialchars($filter_date_from); ?>">
                    <input type="hidden" name="date_to" value="<?php echo htmlspecialchars($filter_date_to); ?>">
                    <input type="hidden" name="user_id" value="<?php echo $filter_user; ?>">
                    
                    <div class="btn-group">
                        <button type="submit" name="format" value="csv" class="btn btn-outline-secondary">
                            <i class="fas fa-file-csv"></i> Export CSV
                        </button>
                        <button type="submit" name="format" value="pdf" class="btn btn-outline-secondary">
                            <i class="fas fa-file-pdf"></i> Export PDF
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Get all "View Details" buttons
    var detailButtons = document.querySelectorAll('[data-toggle="modal"]');
    
    // Add click event to each button
    detailButtons.forEach(function(button) {
        button.addEventListener('click', function() {
            var targetId = this.getAttribute('data-target');
            var modalElement = document.querySelector(targetId);
            
            // Manual show/hide implementation if Bootstrap JS isn't working
            if(modalElement) {
                modalElement.style.display = 'block';
                modalElement.classList.add('show');
                document.body.classList.add('modal-open');
                
                // Close button functionality
                var closeButtons = modalElement.querySelectorAll('[data-dismiss="modal"]');
                closeButtons.forEach(function(closeBtn) {
                    closeBtn.addEventListener('click', function() {
                        modalElement.style.display = 'none';
                        modalElement.classList.remove('show');
                        document.body.classList.remove('modal-open');
                    });
                });
            }
        });
    });
});
</script>
<?php include_once '../includes/footer.php'; ?>

                                