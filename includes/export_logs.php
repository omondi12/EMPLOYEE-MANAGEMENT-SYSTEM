<?php
require_once 'config.php';
require_once 'functions.php';

// Check if user is logged in and is an admin
check_admin_login();

// Get filter parameters
$filter_action = isset($_POST['action_type']) ? $_POST['action_type'] : '';
$filter_entity = isset($_POST['entity_type']) ? $_POST['entity_type'] : '';
$filter_date_from = isset($_POST['date_from']) ? $_POST['date_from'] : '';
$filter_date_to = isset($_POST['date_to']) ? $_POST['date_to'] : '';
$filter_user = isset($_POST['user_id']) ? intval($_POST['user_id']) : 0;
$format = isset($_POST['format']) ? $_POST['format'] : 'csv';

// Get all logs without pagination
$logs = get_audit_logs($filter_action, $filter_entity, $filter_date_from, $filter_date_to, $filter_user, 10000, 0);

// Set the filename
$filename = 'audit_logs_' . date('Y-m-d') . '.' . $format;

if ($format == 'csv') {
    // Export as CSV
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=' . $filename);
    
    $output = fopen('php://output', 'w');
    
    // Add CSV header
    fputcsv($output, ['Date/Time', 'User', 'Action', 'Entity Type', 'Entity ID', 'IP Address', 'Details']);
    
    // Add data
    foreach ($logs as $log) {
        fputcsv($output, [
            $log['created_at'],
            $log['user_name'],
            $log['action_type'],
            $log['entity_type'],
            $log['entity_id'],
            $log['ip_address'],
            $log['action_details']
        ]);
    }
    
    fclose($output);
    exit;
    
} elseif ($format == 'pdf') {
    // If you have a PDF library like TCPDF or FPDF, use it here
    // This is a simplified example using HTML to PDF conversion
    
    // First create an HTML version of the logs
    $html = '<h1>Audit Logs</h1>';
    $html .= '<table border="1" cellpadding="5" cellspacing="0" width="100%">';
    $html .= '<tr bgcolor="#f2f2f2"><th>Date/Time</th><th>User</th><th>Action</th><th>Entity</th><th>Entity ID</th><th>IP Address</th></tr>';
    
    foreach ($logs as $log) {
        $html .= '<tr>';
        $html .= '<td>' . htmlspecialchars($log['created_at']) . '</td>';
        $html .= '<td>' . htmlspecialchars($log['user_name']) . '</td>';
        $html .= '<td>' . htmlspecialchars($log['action_type']) . '</td>';
        $html .= '<td>' . htmlspecialchars($log['entity_type']) . '</td>';
        $html .= '<td>' . htmlspecialchars($log['entity_id']) . '</td>';
        $html .= '<td>' . htmlspecialchars($log['ip_address']) . '</td>';
        $html .= '</tr>';
    }
    
    $html .= '</table>';
    
    // Note: In a real application, you would use a PDF library here
    // For this example, we'll just output the HTML with a message
    echo "<!DOCTYPE html><html><head><title>Audit Logs</title></head><body>";
    echo "<p>PDF export functionality requires a PDF library like TCPDF or FPDF to be installed.</p>";
    echo "<p>You can install one of these libraries and implement the PDF generation code here.</p>";
    echo "<h2>Example of how the PDF would look:</h2>";
    echo $html;
    echo "</body></html>";
    exit;
}

// Default fallback if format is not recognized
header('Location: ../admin/audit-logs.php');
exit;