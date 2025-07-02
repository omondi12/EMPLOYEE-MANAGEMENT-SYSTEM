<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Check if user is logged in and is an admin
check_admin_login();

// Handle employee search
$search_term = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter_status = isset($_GET['status']) ? $_GET['status'] : '';
$filter_dept = isset($_GET['department']) ? intval($_GET['department']) : 0;

// Set up pagination
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

// Get employees based on filters
$employees = get_employees($search_term, $filter_status, $filter_dept, $per_page, $offset);
$total_employees = count_employees($search_term, $filter_status, $filter_dept);
$total_pages = ceil($total_employees / $per_page);

// Get all departments for filter dropdown
$departments = get_all_departments();

// Page title
$page_title = "Manage Employees";

// Include header
include_once '../includes/header.php';
?>

<style>
    /* Lightbox styles */
    .lightbox-overlay {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0, 0, 0, 0.85);
        z-index: 1050;
        justify-content: center;
        align-items: center;
        cursor: pointer;
    }
    
    .lightbox-content {
        max-width: 80%;
        max-height: 80%;
        position: relative;
    }
    
    .lightbox-image {
        max-width: 100%;
        max-height: 80vh;
        border: 5px solid white;
        border-radius: 5px;
    }
    
    .lightbox-close {
        position: absolute;
        top: -40px;
        right: 0;
        color: white;
        font-size: 24px;
        cursor: pointer;
    }
    
    .lightbox-caption {
        text-align: center;
        color: white;
        margin-top: 10px;
        font-size: 16px;
    }
    
    .profile-thumbnail {
        cursor: pointer;
        transition: transform 0.2s;
    }
    
    .profile-thumbnail:hover {
        transform: scale(1.1);
    }
</style>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Manage Employees</h1>
        <a href="../register.php" class="btn btn-primary">
            <i class="fas fa-user-plus"></i> Add New Employee
        </a>
    </div>
    
    <!-- Search and Filters -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="manage-employees.php" class="row">
                <div class="col-md-4 mb-2">
                    <div class="input-group">
                        <input type="text" name="search" class="form-control" placeholder="Search by ID, name, or email" value="<?php echo htmlspecialchars($search_term); ?>">
                        <div class="input-group-append">
                            <button class="btn btn-outline-secondary" type="submit">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-2">
                    <select name="status" class="form-control">
                        <option value="">All Statuses</option>
                        <option value="active" <?php echo $filter_status == 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo $filter_status == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        <option value="suspended" <?php echo $filter_status == 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                    </select>
                </div>
                <div class="col-md-3 mb-2">
                    <select name="department" class="form-control">
                        <option value="0">All Departments</option>
                        <?php foreach ($departments as $dept): ?>
                        <option value="<?php echo $dept['dept_id']; ?>" <?php echo $filter_dept == $dept['dept_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($dept['dept_name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 mb-2">
                    <button type="submit" class="btn btn-primary btn-block">Filter</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Employees Table -->
    <div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Photo</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Department</th>
                        <th>Job Title</th>
                        <th>Status</th>
                        <th>Last Login</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($employees)): ?>
                    <tr>
                        <td colspan="9" class="text-center">No employees found</td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($employees as $employee): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($employee['emp_unique_id']); ?></td>
                            <td>
                                <img src="../assets/images/<?php echo $employee['profile_picture']; ?>" 
                                    class="rounded-circle profile-thumbnail" 
                                    style="width: 40px; height: 40px; object-fit: cover;"
                                    data-employee-name="<?php echo htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']); ?>">
                            </td>
                            <td>
                                <?php echo htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']); ?>
                            </td>
                            <td><?php echo htmlspecialchars($employee['email']); ?></td>
                            <td><?php echo htmlspecialchars($employee['dept_name']); ?></td>
                            <td><?php echo htmlspecialchars($employee['job_title']); ?></td>
                            <td>
                                <?php if ($employee['status'] == 'active'): ?>
                                    <span class="badge badge-success text-success">Active</span>
                                <?php elseif ($employee['status'] == 'inactive'): ?>
                                    <span class="badge badge-warning text-danger">Inactive</span>
                                <?php else: ?>
                                    <span class="badge badge-danger text-warning">Suspended</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php 
                                echo $employee['last_login'] 
                                    ? format_date($employee['last_login']) 
                                    : 'Never logged in'; 
                                ?>
                            </td>
                            <td>
                                <div class="btn-group">
                                    <a href="activate-deactivate.php?id=<?php echo $employee['employee_id']; ?>" class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-toggle-on"></i>
                                    </a>
                                    <a href="#" class="btn btn-sm btn-outline-info" data-toggle="modal" data-target="#viewEmployee<?php echo $employee['employee_id']; ?>">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="#" class="btn btn-sm btn-outline-danger" data-toggle="modal" data-target="#deleteEmployee<?php echo $employee['employee_id']; ?>">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                                       
                                    <!-- View Employee Modal -->
                                    <div class="modal fade" id="viewEmployee<?php echo $employee['employee_id']; ?>" tabindex="-1" role="dialog" aria-hidden="true">
                                        <div class="modal-dialog modal-lg" role="document">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Employee Details</h5>
                                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                        <span aria-hidden="true">&times;</span>
                                                    </button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="row">
                                                    <div class="col-md-4 text-center mb-3">
                                                        <img src="../assets/images/<?php echo $employee['profile_picture']; ?>" class="img-fluid rounded-circle" style="max-width: 150px;">
                                                    </div>
                                                        <div class="col-md-8">
                                                            <h4><?php echo htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']); ?></h4>
                                                            <p class="text-muted"><?php echo htmlspecialchars($employee['job_title']); ?></p>
                                                            
                                                            <div class="row mt-3">
                                                                <div class="col-md-6">
                                                                    <p><strong>Employee ID:</strong> <?php echo htmlspecialchars($employee['emp_unique_id']); ?></p>
                                                                    <p><strong>Email:</strong> <?php echo htmlspecialchars($employee['email']); ?></p>
                                                                    <p><strong>Phone:</strong> <?php echo htmlspecialchars($employee['phone']); ?></p>
                                                                </div>
                                                                <div class="col-md-6">
                                                                    <p><strong>Department:</strong> <?php echo htmlspecialchars($employee['dept_name']); ?></p>
                                                                    <p><strong>Status:</strong> <?php echo ucfirst(htmlspecialchars($employee['status'])); ?></p>
                                                                    <p><strong>Created:</strong> <?php echo format_date($employee['created_at']); ?></p>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Delete Employee Modal -->
                                    <div class="modal fade" id="deleteEmployee<?php echo $employee['employee_id']; ?>" tabindex="-1" role="dialog" aria-hidden="true">
                                        <div class="modal-dialog" role="document">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Confirm Deletion</h5>
                                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                        <span aria-hidden="true">&times;</span>
                                                    </button>
                                                </div>
                                                <div class="modal-body">
                                                    <p>Are you sure you want to delete the employee record for <strong><?php echo htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']); ?></strong>?</p>
                                                    <p class="text-danger">This action cannot be undone. All associated data will be permanently removed.</p>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                                                    <form action="../includes/process_employee.php" method="POST">
                                                        <input type="hidden" name="action" value="delete_employee">
                                                        <input type="hidden" name="employee_id" value="<?php echo $employee['employee_id']; ?>">
                                                        <button type="submit" class="btn btn-danger">Delete Employee</button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </td>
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
                        <a class="page-link" href="?page=<?php echo $page-1; ?>&search=<?php echo urlencode($search_term); ?>&status=<?php echo urlencode($filter_status); ?>&department=<?php echo $filter_dept; ?>">Previous</a>
                    </li>
                    
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search_term); ?>&status=<?php echo urlencode($filter_status); ?>&department=<?php echo $filter_dept; ?>"><?php echo $i; ?></a>
                    </li>
                    <?php endfor; ?>
                    
                    <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $page+1; ?>&search=<?php echo urlencode($search_term); ?>&status=<?php echo urlencode($filter_status); ?>&department=<?php echo $filter_dept; ?>">Next</a>
                    </li>
                </ul>
            </nav>
            <?php endif; ?>
        </div>
    </div>
    <div id="profileLightbox" class="lightbox-overlay">
    <div class="lightbox-content">
        <span class="lightbox-close">&times;</span>
        <img class="lightbox-image" src="" alt="Employee Profile">
        <div class="lightbox-caption"></div>
    </div>
</div>
</div>
<script>
    $(document).ready(function() {
    console.log("Document ready function executed");
    
    // Make profile thumbnails clickable
    $('.profile-thumbnail').on('click', function() {
        console.log("Profile thumbnail clicked");
        var imgSrc = $(this).attr('src');
        var employeeName = $(this).data('employee-name');
        
        // Set the image in the lightbox
        $('.lightbox-image').attr('src', imgSrc);
        $('.lightbox-caption').text(employeeName);
        
        // Show the lightbox
        $('#profileLightbox').css('display', 'flex');
    });
    
    // Close lightbox when clicking the overlay or close button
    $('#profileLightbox, .lightbox-close').on('click', function() {
        console.log("Lightbox close clicked");
        $('#profileLightbox').hide();
    });
    
    // Prevent closing when clicking on the image itself
    $('.lightbox-image').on('click', function(e) {
        console.log("Lightbox image clicked");
        e.stopPropagation();
    });
});
</script>
<script>
$(document).ready(function() {
    console.log("Document ready function executed");
    
    // Make profile thumbnails clickable
    $('.profile-thumbnail').on('click', function() {
        console.log("Profile thumbnail clicked");
        var imgSrc = $(this).attr('src');
        var employeeName = $(this).data('employee-name');
        
        // Set the image in the lightbox
        $('.lightbox-image').attr('src', imgSrc);
        $('.lightbox-caption').text(employeeName);
        
        // Show the lightbox
        $('#profileLightbox').css('display', 'flex');
    });
    
    // Close lightbox when clicking the overlay or close button
    $('#profileLightbox, .lightbox-close').on('click', function() {
        console.log("Lightbox close clicked");
        $('#profileLightbox').hide();
    });
    
    // Prevent closing when clicking on the image itself
    $('.lightbox-image').on('click', function(e) {
        console.log("Lightbox image clicked");
        e.stopPropagation();
    });
    
    // Explicitly initialize all Bootstrap modals
    $('.modal').modal({
        show: false // Prevent modals from showing automatically
    });
    
    // Fix for view employee modal
    $('[data-toggle="modal"]').on('click', function() {
        var targetModal = $(this).data('target');
        console.log("Opening modal: " + targetModal);
        $(targetModal).modal('show');
    });
});

// Add keyboard event handling for ESC key to close lightbox
$(document).keyup(function(e) {
    if (e.key === "Escape" && $('#profileLightbox').is(':visible')) {
        $('#profileLightbox').hide();
    }
});
</script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/js/bootstrap.bundle.min.js"></script>
<?php include_once '../includes/footer.php'; ?>
