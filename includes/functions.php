<?php
require_once 'config.php';

// Generate a unique employee ID
function generateEmployeeID($department_prefix = 'EMP') {
    global $conn;
    
    // Get current year
    $year = date('Y');
    
    // Get the last employee ID
    $query = "SELECT MAX(emp_unique_id) as last_id FROM employees WHERE emp_unique_id LIKE '{$department_prefix}-%'";
    $result = mysqli_query($conn, $query);
    $row = mysqli_fetch_assoc($result);
    
    if ($row['last_id']) {
        // Extract the numeric part
        $parts = explode('-', $row['last_id']);
        $num = intval(end($parts)) + 1;
    } else {
        $num = 1;
    }
    
    // Format with leading zeros (6 digits)
    return $department_prefix . '-' . $year . '-' . str_pad($num, 6, '0', STR_PAD_LEFT);
}

// Log an action in the audit log
function logAudit($action_type, $entity_type, $entity_id, $action_details = '') {
    global $conn;
    
    if (!isset($_SESSION['employee_id'])) {
        return false; // Not logged in
    }
    
    $user_id = $_SESSION['employee_id'];
    $ip = $_SERVER['REMOTE_ADDR'];
    $user_agent = $_SERVER['HTTP_USER_AGENT'];
    
    $action_type = mysqli_real_escape_string($conn, $action_type);
    $entity_type = mysqli_real_escape_string($conn, $entity_type);
    $entity_id = intval($entity_id);
    $action_details = mysqli_real_escape_string($conn, $action_details);
    $ip = mysqli_real_escape_string($conn, $ip);
    $user_agent = mysqli_real_escape_string($conn, $user_agent);
    
    $query = "INSERT INTO audit_logs (action_type, entity_type, entity_id, user_id, action_details, ip_address, user_agent) 
              VALUES ('$action_type', '$entity_type', $entity_id, $user_id, '$action_details', '$ip', '$user_agent')";
    
    return mysqli_query($conn, $query);
}

// Log a status change
function logStatusChange($employee_id, $previous_status, $new_status, $reason, $reason_details = '') {
    global $conn;
    
    if (!isset($_SESSION['employee_id'])) {
        return false; // Not logged in
    }
    
    $approved_by = $_SESSION['employee_id'];
    
    $employee_id = intval($employee_id);
    $previous_status = mysqli_real_escape_string($conn, $previous_status);
    $new_status = mysqli_real_escape_string($conn, $new_status);
    $reason = mysqli_real_escape_string($conn, $reason);
    $reason_details = mysqli_real_escape_string($conn, $reason_details);
    
    $query = "INSERT INTO status_logs (employee_id, previous_status, new_status, reason, reason_details, approved_by) 
              VALUES ($employee_id, '$previous_status', '$new_status', '$reason', '$reason_details', $approved_by)";
    
    return mysqli_query($conn, $query);
}

// Get employee details
function getEmployeeDetails($employee_id) {
    global $conn;
    
    $employee_id = intval($employee_id);
    
    $query = "SELECT e.*, d.dept_name, r.role_name 
              FROM employees e 
              LEFT JOIN departments d ON e.department_id = d.dept_id
              LEFT JOIN roles r ON e.role_id = r.role_id
              WHERE e.employee_id = $employee_id";
    
    $result = mysqli_query($conn, $query);
    
    if ($result && mysqli_num_rows($result) > 0) {
        return mysqli_fetch_assoc($result);
    }
    
    return false;
}

// Check if user has a specific role
function hasRole($role_name) {
    global $conn;
    
    if (!isset($_SESSION['role_id'])) {
        return false;
    }
    
    $role_id = $_SESSION['role_id'];
    
    $query = "SELECT role_name FROM roles WHERE role_id = $role_id";
    $result = mysqli_query($conn, $query);
    
    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        return ($row['role_name'] == $role_name);
    }
    
    return false;
}

// Check if user is admin or supervisor
function isAdminOrSupervisor() {
    return (hasRole('Admin') || hasRole('Supervisor'));
}

// Send email notification
function sendEmail($to, $subject, $message) {
    // Set headers
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= 'From: County Employee Management <noreply@county.gov>' . "\r\n";
    
    // Send email
    return mail($to, $subject, $message, $headers);
}

// Notify about account status change
function notifyStatusChange($employee_id, $new_status) {
    global $conn;
    
    $employee = getEmployeeDetails($employee_id);
    if (!$employee) {
        return false;
    }
    
    $to = $employee['email'];
    $subject = "Your Account Status Has Changed";
    
    $message = "<html><body>";
    $message .= "<h2>Account Status Update</h2>";
    $message .= "<p>Dear " . htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']) . ",</p>";
    $message .= "<p>Your account status has been changed to: <strong>" . ucfirst($new_status) . "</strong></p>";
    
    if ($new_status == 'active') {
        $message .= "<p>You can now log in to the County Employee Management System.</p>";
    } else {
        $message .= "<p>You will not be able to log in to the County Employee Management System until your account is reactivated.</p>";
    }
    
    $message .= "<p>If you have any questions, please contact the HR department.</p>";
    $message .= "<p>Thank you,<br>County Employee Management Team</p>";
    $message .= "</body></html>";
    
    return sendEmail($to, $subject, $message);
}

// Check if account is locked due to too many failed attempts
function isAccountLocked($email) {
    global $conn;
    
    $email = mysqli_real_escape_string($conn, $email);
    $time_limit = date('Y-m-d H:i:s', strtotime('-30 minutes')); // 30 minutes lockout period
    
    $query = "SELECT COUNT(*) as attempt_count FROM login_attempts 
              WHERE email = '$email' AND attempt_time > '$time_limit'";
    
    $result = mysqli_query($conn, $query);
    $row = mysqli_fetch_assoc($result);
    
    // Lock after 5 failed attempts
    return ($row['attempt_count'] >= 5);
}

// Record a failed login attempt
function recordFailedLogin($email) {
    global $conn;
    
    $email = mysqli_real_escape_string($conn, $email);
    $ip = mysqli_real_escape_string($conn, $_SERVER['REMOTE_ADDR']);
    
    $query = "INSERT INTO login_attempts (email, ip_address) VALUES ('$email', '$ip')";
    return mysqli_query($conn, $query);
}

// Clear failed login attempts
function clearFailedLogins($email) {
    global $conn;
    
    $email = mysqli_real_escape_string($conn, $email);
    
    $query = "DELETE FROM login_attempts WHERE email = '$email'";
    return mysqli_query($conn, $query);
}

// Check if user is logged in
function is_logged_in() {
    return isset($_SESSION['employee_id']) && !empty($_SESSION['employee_id']);
}

// Check if user is an employee (not admin)
function is_employee() {
    return isset($_SESSION['role_id']) && !hasRole('Admin');
}

// Get employee information (compatible with dashboard.php)
function get_employee($employee_id) {
    global $conn;
    
    $employee_id = intval($employee_id);
    
    $query = "SELECT * FROM employees WHERE employee_id = $employee_id";
    $result = mysqli_query($conn, $query);
    
    if ($result && mysqli_num_rows($result) > 0) {
        return mysqli_fetch_assoc($result);
    }
    
    return false;
}

// Get department information
function get_department($department_id) {
    global $conn;
    
    $department_id = intval($department_id);
    
    $query = "SELECT * FROM departments WHERE dept_id = $department_id";
    $result = mysqli_query($conn, $query);
    
    if ($result && mysqli_num_rows($result) > 0) {
        return mysqli_fetch_assoc($result);
    }
    
    return false;
}

// Redirect function if not already defined
function redirect_to($location) {
    header("Location: $location");
    exit;
}

/**
 * Check if user is logged in and has admin role
 * Redirects to login page if not logged in or forbidden page if not admin
 */
function check_admin_login() {
    // Start session if not already started
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    // Check if user is logged in
    if (!isset($_SESSION['employee_id'])) {
        // Not logged in, redirect to login page
        header("Location: ../auth/login.php");
        exit;
    }
    
    // Check if user has admin role (role_id = 1)
    if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 1) {
        // Not an admin, redirect to forbidden page
        header("Location: ../auth/forbidden.php");
        exit;
    }
    
    // User is logged in and is an admin, continue
    return true;
}

/**
 * Get count of records from a table with optional condition
 * 
 * @param string $table The table name
 * @param string $condition Optional WHERE condition
 * @return int Number of records
 */
function get_count($table, $condition = '') {
    global $conn;
    
    $query = "SELECT COUNT(*) as count FROM " . $table;
    
    if (!empty($condition)) {
        $query .= " WHERE " . $condition;
    }
    
    $result = mysqli_query($conn, $query);
    
    if ($result) {
        $row = mysqli_fetch_assoc($result);
        return $row['count'];
    }
    
    return 0;
}

/**
 * Get recent status changes
 * 
 * @param string $status The status to check for (active, inactive, suspended)
 * @param int $limit Number of records to return
 * @return array Array of status changes
 */
function get_recent_status_changes($status, $limit = 5) {
   global $conn;
   
   // Return empty array if connection isn't valid
   if (!$conn) {
       error_log("Database connection not available in get_recent_status_changes");
       return [];
   }
   
   $query = "SELECT sl.*, 
             CONCAT(e.first_name, ' ', e.last_name) as employee_name,
             d.dept_name as department,
             CONCAT(a.first_name, ' ', a.last_name) as approved_by
             FROM status_logs sl
             JOIN employees e ON sl.employee_id = e.id
             JOIN departments d ON e.department_id = d.dept_id
             JOIN employees a ON sl.approved_by = a.id
             WHERE sl.new_status = ?
             ORDER BY sl.action_date DESC
             LIMIT ?";
   
   $stmt = mysqli_prepare($conn, $query);
   
   // Check if prepare was successful
   if ($stmt === false) {
       error_log("Error preparing statement: " . mysqli_error($conn));
       return [];
   }
   
   // Now it's safe to bind parameters
   mysqli_stmt_bind_param($stmt, 'si', $status, $limit);
   
   // Check if execution was successful
   if (!mysqli_stmt_execute($stmt)) {
       error_log("Error executing statement: " . mysqli_stmt_error($stmt));
       mysqli_stmt_close($stmt);
       return [];
   }
   
   $result = mysqli_stmt_get_result($stmt);
   $changes = [];
   
   if ($result) {
       while ($row = mysqli_fetch_assoc($result)) {
           $changes[] = $row;
       }
   } else {
       error_log("Error getting result: " . mysqli_stmt_error($stmt));
   }
   
   mysqli_stmt_close($stmt);
   return $changes;
}

/**
 * Format date for display
 * 
 * @param string $date Date string from database
 * @return string Formatted date
 */
function format_date($date) {
    $timestamp = strtotime($date);
    return date('M j, Y, g:i a', $timestamp);
}

/**
 * Get audit logs with filtering options
 * 
 * @param string $action_type Filter by action type
 * @param string $entity_type Filter by entity type
 * @param string $date_from Filter by start date
 * @param string $date_to Filter by end date
 * @param int $user_id Filter by user ID
 * @param int $limit Number of records to return
 * @param int $offset Starting position for records
 * @return array Array of audit log records
 */
function get_audit_logs($action_type = '', $entity_type = '', $date_from = '', $date_to = '', $user_id = 0, $limit = 20, $offset = 0) {
    global $conn; // Changed from $db to $conn to match your db file
    
    // Check if $conn is not set
    if (!isset($conn) || $conn === null) {
        // Include the database connection file directly if needed
        require_once 'db.php';
        
        // If still null, return empty array
        if (!isset($conn) || $conn === null) {
            error_log("Database connection is null in get_audit_logs function");
            return [];
        }
    }
    
    $params = [];
    $where_clauses = [];
    
    // Build WHERE clause based on filters
    if (!empty($action_type)) {
        $where_clauses[] = "a.action_type = ?";
        $params[] = $action_type;
    }
    
    if (!empty($entity_type)) {
        $where_clauses[] = "a.entity_type = ?";
        $params[] = $entity_type;
    }
    
    if (!empty($date_from)) {
        $where_clauses[] = "a.created_at >= ?";
        $params[] = $date_from . ' 00:00:00';
    }
    
    if (!empty($date_to)) {
        $where_clauses[] = "a.created_at <= ?";
        $params[] = $date_to . ' 23:59:59';
    }
    
    if (!empty($user_id) && $user_id > 0) {
        $where_clauses[] = "a.user_id = ?";
        $params[] = $user_id;
    }
    
    // Always include a WHERE clause, even if there are no filters
    $where_sql = empty($where_clauses) ? '1=1' : implode(' AND ', $where_clauses);
    
    // Add limit and offset to params
    $params[] = $limit;
    $params[] = $offset;
    
    $query = "SELECT a.*, 
              CONCAT(IFNULL(e.first_name, ''), ' ', IFNULL(e.last_name, '')) as user_name
              FROM audit_logs a
              LEFT JOIN employees e ON a.user_id = e.employee_id
              WHERE $where_sql
              ORDER BY a.created_at DESC
              LIMIT ? OFFSET ?";
    
    try {
        $stmt = $conn->prepare($query);
        
        if (!$stmt) {
            error_log("Prepare statement failed: " . $conn->error);
            return [];
        }
        
        // Only bind parameters if we have any
        if (!empty($params)) {
            // Build types string based on number of parameters
            $types = str_repeat('s', count($params) - 2) . 'ii'; // String params + 2 integers for limit and offset
            
            // Bind parameters
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        
        $logs = [];
        while ($row = $result->fetch_assoc()) {
            $logs[] = $row;
        }
        
        return $logs;
    } catch (Exception $e) {
        error_log("Error in get_audit_logs: " . $e->getMessage());
        return [];
    }
}
/**
 * Count total number of audit logs matching the filters
 * 
 * @param string $action_type Filter by action type
 * @param string $entity_type Filter by entity type
 * @param string $date_from Filter by start date
 * @param string $date_to Filter by end date
 * @param int $user_id Filter by user ID
 * @return int Total number of matching records
 */
function count_audit_logs($action_type = '', $entity_type = '', $date_from = '', $date_to = '', $user_id = 0) {
    global $conn; // Changed from $db to $conn
    
    // Check if $conn is not set
    if (!isset($conn) || $conn === null) {
        require_once 'db.php';
        if (!isset($conn) || $conn === null) {
            error_log("Database connection is null in count_audit_logs function");
            return 0;
        }
    }
    
    $params = [];
    $where_clauses = [];
    
    // Build WHERE clause based on filters
    if (!empty($action_type)) {
        $where_clauses[] = "a.action_type = ?";
        $params[] = $action_type;
    }
    
    if (!empty($entity_type)) {
        $where_clauses[] = "a.entity_type = ?";
        $params[] = $entity_type;
    }
    
    if (!empty($date_from)) {
        $where_clauses[] = "a.created_at >= ?";
        $params[] = $date_from . ' 00:00:00';
    }
    
    if (!empty($date_to)) {
        $where_clauses[] = "a.created_at <= ?";
        $params[] = $date_to . ' 23:59:59';
    }
    
    if (!empty($user_id) && $user_id > 0) {
        $where_clauses[] = "a.user_id = ?";
        $params[] = $user_id;
    }
    
    $where_sql = empty($where_clauses) ? '1=1' : implode(' AND ', $where_clauses);
    
    $query = "SELECT COUNT(*) as total
              FROM audit_logs a
              LEFT JOIN employees e ON a.user_id = e.employee_id
              WHERE $where_sql";
    
    try {
        $stmt = $conn->prepare($query);
        
        if (!$stmt) {
            error_log("Prepare statement failed: " . $conn->error);
            return 0;
        }
        
        // Only bind parameters if we have any
        if (!empty($params)) {
            // Build types string
            $types = str_repeat('s', count($params));
            
            // Bind parameters
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        
        return intval($row['total']);
    } catch (Exception $e) {
        error_log("Error in count_audit_logs: " . $e->getMessage());
        return 0;
    }
}
/**
 * Format a datetime string for display in a user-friendly format
 * 
 * @param string $datetime The datetime string to format
 * @return string Formatted datetime
 */
function format_datetime($datetime) {
    if (empty($datetime)) {
        return '';
    }
    
    $date = new DateTime($datetime);
    return $date->format('M d, Y h:i A'); // Example: Jan 15, 2025 02:30 PM
}
/**
 * Get users by role
 * 
 * @param int $role_id Role ID to filter by (optional)
 * @return array Array of users with the specified role
 */
function get_users_by_role($role_id = null) {
    global $conn;
    
    // Build the query based on whether role_id is provided
    $query = "SELECT e.employee_id, CONCAT(e.first_name, ' ', e.last_name) as full_name, r.role_name 
              FROM employees e
              LEFT JOIN roles r ON e.role_id = r.role_id";
    
    // Add WHERE clause if role_id is specified
    if ($role_id !== null) {
        $role_id = intval($role_id);
        $query .= " WHERE e.role_id = $role_id";
    }
    
    $query .= " ORDER BY e.first_name, e.last_name";
    
    $result = mysqli_query($conn, $query);
    
    $users = [];
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $users[] = $row;
        }
    }
    
    return $users;
}

 
 

/**
 * Get employees based on search and filter criteria
 */
function get_employees($search_term, $status, $department, $limit, $offset) {
    global $conn;
    
    $sql = "SELECT e.*, d.dept_name 
            FROM employees e
            LEFT JOIN departments d ON e.department_id = d.dept_id
            WHERE 1=1";
    
    $params = array();
    
    // Add search term filter
    if (!empty($search_term)) {
        $sql .= " AND (e.emp_unique_id LIKE ? OR 
                 e.first_name LIKE ? OR 
                 e.last_name LIKE ? OR 
                 e.email LIKE ?)";
        $search_param = "%$search_term%";
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
    }
    
    // Add status filter
    if (!empty($status)) {
        $sql .= " AND e.status = ?";
        $params[] = $status;
    }
    
    // Add department filter
    if (!empty($department) && $department > 0) {
        $sql .= " AND e.department_id = ?";
        $params[] = $department;
    }
    
    // Add pagination
    $sql .= " ORDER BY e.last_name ASC LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    
    $stmt = $conn->prepare($sql);
    
    if ($params) {
        $types = str_repeat('s', count($params) - 2) . 'ii'; // All strings except limit & offset
        $stmt->bind_param($types, ...$params);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    $employees = array();
    while ($row = $result->fetch_assoc()) {
        $employees[] = $row;
    }
    
    return $employees;
}

/**
 * Count total employees based on search and filter criteria
 */
function count_employees($search_term, $status, $department) {
    global $conn;
    
    $sql = "SELECT COUNT(*) as total 
            FROM employees e
            LEFT JOIN departments d ON e.department_id = d.dept_id
            WHERE 1=1";
    
    $params = array();
    
    // Add search term filter
    if (!empty($search_term)) {
        $sql .= " AND (e.emp_unique_id LIKE ? OR 
                 e.first_name LIKE ? OR 
                 e.last_name LIKE ? OR 
                 e.email LIKE ?)";
        $search_param = "%$search_term%";
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
    }
    
    // Add status filter
    if (!empty($status)) {
        $sql .= " AND e.status = ?";
        $params[] = $status;
    }
    
    // Add department filter
    if (!empty($department) && $department > 0) {
        $sql .= " AND e.department_id = ?";
        $params[] = $department;
    }
    
    $stmt = $conn->prepare($sql);
    
    if ($params) {
        $types = str_repeat('s', count($params)); // All parameters are strings
        $stmt->bind_param($types, ...$params);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    
    return $row['total'];
}

/**
 * Get all departments for dropdown
 */
function get_all_departments() {
    global $conn;
    
    $sql = "SELECT dept_id, dept_name FROM departments ORDER BY dept_name ASC";
    $result = $conn->query($sql);
    
    $departments = array();
    while ($row = $result->fetch_assoc()) {
        $departments[] = $row;
    }
    
    return $departments;
}

/**
 * Get the client's IP address
 * 
 * @return string The client IP address
 */
function get_client_ip() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        // IP from shared internet
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        // IP passed from proxy
        $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
    } else {
        // Remote IP address
        $ip = $_SERVER['REMOTE_ADDR'];
    }
    return $ip;
}

/**
 * Log user actions to audit log
 * 
 * @param string $action Action name
 * @param string $entity_type Entity type (User, Employee, etc.)
 * @param int $user_id ID of user performing the action
 * @param int $entity_id ID of entity being acted upon
 * @param string $description Description of the action
 * @param string $ip_address IP address of user
 * @param string $user_agent User agent of the browser
 * @return bool Success status
 */
function log_action($action, $entity_type, $user_id, $entity_id, $description, $ip_address, $user_agent) {
    global $conn;
    
    $sql = "INSERT INTO audit_logs (action, entity_type, user_id, entity_id, description, ip_address, user_agent) 
            VALUES (?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($sql);
    
    // Check if prepare was successful
    if ($stmt === false) {
        // Log the error or handle it appropriately
        error_log("Database error: " . $conn->error);
        return false;
    }
    
    $stmt->bind_param("ssiisss", $action, $entity_type, $user_id, $entity_id, $description, $ip_address, $user_agent);
    
    $result = $stmt->execute();
    $stmt->close();
    
    return $result;

}

/**
 * Get employee status summary (active, inactive, suspended)
 * @return array Array of status counts
 */
function get_employee_status_summary() {
    global $conn;
    $query = "SELECT status, COUNT(*) as count 
              FROM employees 
              GROUP BY status 
              ORDER BY count DESC";
    
    $stmt = $conn->prepare($query);
    $stmt->execute();
    
    $result = $stmt->get_result();
    $data = [];
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }
    
    return $data;
}

/**
 * Get department distribution of employees
 * @return array Array of department counts
 */
function get_department_distribution() {
    global $conn;
    $query = "SELECT d.dept_name, COUNT(e.employee_id) as count 
              FROM departments d
              LEFT JOIN employees e ON d.dept_id = e.department_id
              GROUP BY d.dept_id, d.dept_name
              ORDER BY count DESC";
    
    $stmt = $conn->prepare($query);
    $stmt->execute();
    
    $result = $stmt->get_result();
    $data = [];
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }
    
    return $data;
}

/**
 * Get account activity timeline (activations and deactivations)
 * @param string $date_from Start date (YYYY-MM-DD)
 * @param string $date_to End date (YYYY-MM-DD)
 * @return array Array of daily account activity
 */
function get_account_activity($date_from, $date_to) {
    global $conn;
    
    // Create a date range array
    $start = new DateTime($date_from);
    $end = new DateTime($date_to);
    $end->modify('+1 day'); // Include end date
    
    $interval = DateInterval::createFromDateString('1 day');
    $period = new DatePeriod($start, $interval, $end);
    
    $result = [];
    
    foreach ($period as $dt) {
        $current_date = $dt->format("Y-m-d");
        
        // Get activations (status changed to 'active')
        $activate_query = "SELECT COUNT(*) as count
                          FROM status_logs
                          WHERE new_status = 'active'
                          AND DATE(action_date) = ?";
        
        $stmt = $conn->prepare($activate_query);
        $stmt->bind_param("s", $current_date);
        $stmt->execute();
        $activate_result = $stmt->get_result();
        $row = $activate_result->fetch_assoc();
        $activations = $row['count'] ?? 0;
        
        // Get deactivations (status changed from 'active' to something else)
        $deactivate_query = "SELECT COUNT(*) as count
                            FROM status_logs
                            WHERE previous_status = 'active'
                            AND new_status != 'active'
                            AND DATE(action_date) = ?";
        
        $stmt = $conn->prepare($deactivate_query);
        $stmt->bind_param("s", $current_date);
        $stmt->execute();
        $deactivate_result = $stmt->get_result();
        $row = $deactivate_result->fetch_assoc();
        $deactivations = $row['count'] ?? 0;
        
        $result[] = [
            'date' => $current_date,
            'activations' => $activations,
            'deactivations' => $deactivations
        ];
    }
    
    return $result;
}

/**
 * Get login attempts (successful and failed)
 * @param string $date_from Start date (YYYY-MM-DD)
 * @param string $date_to End date (YYYY-MM-DD)
 * @return array Array of daily login statistics
 */
function get_login_attempts($date_from, $date_to) {
    global $conn;
    
    // Create a date range array
    $start = new DateTime($date_from);
    $end = new DateTime($date_to);
    $end->modify('+1 day'); // Include end date
    
    $interval = DateInterval::createFromDateString('1 day');
    $period = new DatePeriod($start, $interval, $end);
    
    $result = [];
    
    foreach ($period as $dt) {
        $current_date = $dt->format("Y-m-d");
        
        // Get successful logins (from audit_logs where action_type is 'login')
        $success_query = "SELECT COUNT(*) as count
                         FROM audit_logs
                         WHERE action_type = 'login'
                         AND DATE(created_at) = ?";
        
        $stmt = $conn->prepare($success_query);
        $stmt->bind_param("s", $current_date);
        $stmt->execute();
        $success_result = $stmt->get_result();
        $row = $success_result->fetch_assoc();
        $successful = $row['count'] ?? 0;
        
        // Get failed login attempts
        $failed_query = "SELECT COUNT(*) as count
                        FROM login_attempts
                        WHERE DATE(attempt_time) = ?";
        
        $stmt = $conn->prepare($failed_query);
        $stmt->bind_param("s", $current_date);
        $stmt->execute();
        $failed_result = $stmt->get_result();
        $row = $failed_result->fetch_assoc();
        $failed = $row['count'] ?? 0;
        
        $result[] = [
            'date' => $current_date,
            'successful' => $successful,
            'failed' => $failed
        ];
    }
    
    return $result;
}
?>