<?php
// Initialize the page title
if (!isset($page_title)) {
    $page_title = 'County Employee Management System';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/styles.css">
    <style>
        img{
            width: 100px;
            height: 80px;
            border-radius: 8px;
        }
    header{
    background-color: #2E7D32;
    color: white;
    padding: 15px 0;
    box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
  }
    </style>
    <style>
    html, body {
        height: 100%;
        margin: 0;
    }
    
    body {
        display: flex;
        flex-direction: column;
        min-height: 100vh;
    }
    
    .content-wrapper {
        flex: 1 0 auto;
    }
    
    footer {
        flex-shrink: 0;
    }
</style>
</head>
<body>
    <!-- Navbar -->
     
    <nav class="navbar navbar-expand-lg navbar-dark bg-success">
        <div class="container">
            <a class="navbar-brand" href="/employee_management/index.php"><img src="/employee_management/assets/images/logo5.png" alt="Welcome">
            Murang'a County Employee Management</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <?php if (isset($_SESSION['employee_id'])): ?>
                        <!-- Check if user is admin or supervisor -->
                        <?php if (isAdminOrSupervisor()): ?>
                            <!-- Admin/Supervisor navigation -->
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle" href="#" id="adminDropdown" role="button" data-bs-toggle="dropdown">
                                    Admin
                                </a>
                                <ul class="dropdown-menu">
                                    <li><a class="dropdown-item" href="/employee_management/admin/dashboard.php">Dashboard</a></li>
                                    <li><a class="dropdown-item" href="/employee_management/admin/manage-employees.php">Manage Employees</a></li>
                                    <li><a class="dropdown-item" href="/employee_management/admin/activate-deactivate.php">Activate/Deactivate</a></li>
                                    <li><a class="dropdown-item" href="/employee_management/admin/audit-logs.php">Audit Logs</a></li>
                                    <li><a class="dropdown-item" href="/employee_management/admin/reports.php">Reports</a></li>
                                </ul>
                            </li>
                            <!-- Admin/Supervisor only sees logout option -->
                            <li class="nav-item">
                                <a class="nav-link" href="/employee_management/auth/logout.php">Logout</a>
                            </li>
                        <?php else: ?>
                            <!-- Regular employee navigation -->
                            <li class="nav-item">
                                <a class="nav-link" href="/employee_management/employee/dashboard.php">Dashboard</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="/employee_management/employee/profile.php">Profile</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="/employee_management/auth/logout.php">Logout</a>
                            </li>
                        <?php endif; ?>
                    <?php else: ?>
                        <!-- Employee is not logged in -->
                        <li class="nav-item">
                            <a class="nav-link" href="/employee_management/index.php">Home</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="/employee_management/auth/login.php">Login</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="/employee_management/register.php">Register</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
    
    <!-- Main Content Container -->
    <div class="container mt-4 content-wrapper">
        <?php
        // Display session flash messages if they exist
        if (isset($_SESSION['success_message'])) {
            echo '<div class="alert alert-success alert-dismissible fade show" role="alert">';
            echo $_SESSION['success_message'];
            echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
            echo '</div>';
            unset($_SESSION['success_message']);
        }
        
        if (isset($_SESSION['error_message'])) {
            echo '<div class="alert alert-danger alert-dismissible fade show" role="alert">';
            echo $_SESSION['error_message'];
            echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
            echo '</div>';
            unset($_SESSION['error_message']);
        }
        ?>