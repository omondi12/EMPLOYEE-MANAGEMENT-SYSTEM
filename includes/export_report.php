<?php
/**
 * Export Report Script
 * Exports reports in CSV and PDF formats
 */
require_once 'config.php';
require_once 'functions.php';

// Check if user is logged in and is an admin
check_admin_login();

// Validate request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../admin/reports.php');
    exit;
}

// Get parameters
$report_type = isset($_POST['report_type']) ? $_POST['report_type'] : '';
$date_from = isset($_POST['date_from']) ? $_POST['date_from'] : '';
$date_to = isset($_POST['date_to']) ? $_POST['date_to'] : '';
$format = isset($_POST['format']) ? $_POST['format'] : '';

// Validate parameters
if (empty($report_type) || empty($format) || !in_array($format, ['csv', 'pdf'])) {
    header('Location: ../admin/reports.php');
    exit;
}

// Get report data
$report_data = [];
$report_title = '';

switch ($report_type) {
    case 'status_summary':
        $report_data = get_employee_status_summary();
        $report_title = 'Employee Status Summary';
        break;
        
    case 'department_distribution':
        $report_data = get_department_distribution();
        $report_title = 'Department Distribution';
        break;
        
    case 'account_activity':
        if (empty($date_from) || empty($date_to)) {
            header('Location: ../admin/reports.php');
            exit;
        }
        $report_data = get_account_activity($date_from, $date_to);
        $report_title = 'Account Activity Timeline (' . format_date($date_from) . ' to ' . format_date($date_to) . ')';
        break;
        
    case 'login_attempts':
        if (empty($date_from) || empty($date_to)) {
            header('Location: ../admin/reports.php');
            exit;
        }
        $report_data = get_login_attempts($date_from, $date_to);
        $report_title = 'Login Attempts (' . format_date($date_from) . ' to ' . format_date($date_to) . ')';
        break;
        
    default:
        header('Location: ../admin/reports.php');
        exit;
}

// Check if data exists
if (empty($report_data)) {
    $_SESSION['alert'] = [
        'type' => 'warning',
        'message' => 'No data available for the selected report.'
    ];
    header('Location: ../admin/reports.php?report_type=' . urlencode($report_type));
    exit;
}

// Generate filename
$timestamp = date('Y-m-d_H-i-s');
$filename = 'report_' . $report_type . '_' . $timestamp;

// Export based on format
if ($format === 'csv') {
    export_csv($report_data, $report_type, $filename);
} else {
    export_html_as_pdf($report_data, $report_type, $report_title, $filename);
}

/**
 * Export data as CSV
 */
function export_csv($data, $report_type, $filename) {
    // Set headers for CSV download
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
    
    // Open output stream
    $output = fopen('php://output', 'w');
    
    // Add headers based on report type
    switch ($report_type) {
        case 'status_summary':
            fputcsv($output, ['Status', 'Count', 'Percentage']);
            $total = array_sum(array_column($data, 'count'));
            
            foreach ($data as $row) {
                $percentage = number_format(($row['count'] / $total) * 100, 1) . '%';
                fputcsv($output, [
                    ucfirst($row['status']),
                    $row['count'],
                    $percentage
                ]);
            }
            break;
            
        case 'department_distribution':
            fputcsv($output, ['Department', 'Count', 'Percentage']);
            $total = array_sum(array_column($data, 'count'));
            
            foreach ($data as $row) {
                $percentage = number_format(($row['count'] / $total) * 100, 1) . '%';
                fputcsv($output, [
                    $row['dept_name'],
                    $row['count'],
                    $percentage
                ]);
            }
            break;
            
        case 'account_activity':
            fputcsv($output, ['Date', 'Activations', 'Deactivations', 'Net Change']);
            
            foreach ($data as $row) {
                $net = $row['activations'] - $row['deactivations'];
                $sign = $net > 0 ? '+' : '';
                fputcsv($output, [
                    format_date($row['date']),
                    $row['activations'],
                    $row['deactivations'],
                    $sign . $net
                ]);
            }
            break;
            
        case 'login_attempts':
            fputcsv($output, ['Date', 'Successful Logins', 'Failed Attempts', 'Success Rate']);
            
            foreach ($data as $row) {
                $total = $row['successful'] + $row['failed'];
                $rate = $total > 0 ? ($row['successful'] / $total) * 100 : 0;
                fputcsv($output, [
                    format_date($row['date']),
                    $row['successful'],
                    $row['failed'],
                    number_format($rate, 1) . '%'
                ]);
            }
            break;
    }
    
    // Close the file
    fclose($output);
    exit;
}

/**
 * Export data as HTML and force download as PDF
 * This is a simplified approach that doesn't require external PDF libraries
 */
function export_html_as_pdf($data, $report_type, $report_title, $filename) {
    // Start output buffering
    ob_start();
    
    // Begin HTML content
    echo '<!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>' . htmlspecialchars($report_title) . '</title>
        <style>
            body {
                font-family: Arial, sans-serif;
                margin: 20px;
            }
            h1 {
                text-align: center;
                color: #333;
                margin-bottom: 20px;
            }
            table {
                width: 100%;
                border-collapse: collapse;
                margin-bottom: 20px;
            }
            th, td {
                border: 1px solid #ddd;
                padding: 8px;
                text-align: left;
            }
            th {
                background-color: #f2f2f2;
                font-weight: bold;
            }
            tr:nth-child(even) {
                background-color: #f9f9f9;
            }
            .timestamp {
                text-align: right;
                color: #777;
                font-style: italic;
                font-size: 12px;
                margin-top: 20px;
            }
            .total-row {
                font-weight: bold;
                background-color: #f2f2f2;
            }
        </style>
    </head>
    <body>
        <h1>' . htmlspecialchars($report_title) . '</h1>';
    
    // Create table based on report type
    echo '<table>';
    
    switch ($report_type) {
        case 'status_summary':
            echo '<tr>
                <th>Status</th>
                <th>Count</th>
                <th>Percentage</th>
            </tr>';
            
            $total = array_sum(array_column($data, 'count'));
            
            foreach ($data as $row) {
                $percentage = number_format(($row['count'] / $total) * 100, 1) . '%';
                echo '<tr>
                    <td>' . ucfirst(htmlspecialchars($row['status'])) . '</td>
                    <td>' . htmlspecialchars($row['count']) . '</td>
                    <td>' . $percentage . '</td>
                </tr>';
            }
            
            // Add total row
            echo '<tr class="total-row">
                <td>Total</td>
                <td>' . $total . '</td>
                <td>100%</td>
            </tr>';
            break;
            
        case 'department_distribution':
            echo '<tr>
                <th>Department</th>
                <th>Count</th>
                <th>Percentage</th>
            </tr>';
            
            $total = array_sum(array_column($data, 'count'));
            
            foreach ($data as $row) {
                $percentage = number_format(($row['count'] / $total) * 100, 1) . '%';
                echo '<tr>
                    <td>' . htmlspecialchars($row['dept_name']) . '</td>
                    <td>' . htmlspecialchars($row['count']) . '</td>
                    <td>' . $percentage . '</td>
                </tr>';
            }
            
            // Add total row
            echo '<tr class="total-row">
                <td>Total</td>
                <td>' . $total . '</td>
                <td>100%</td>
            </tr>';
            break;
            
        case 'account_activity':
            echo '<tr>
                <th>Date</th>
                <th>Activations</th>
                <th>Deactivations</th>
                <th>Net Change</th>
            </tr>';
            
            $total_activations = 0;
            $total_deactivations = 0;
            
            foreach ($data as $row) {
                $net = $row['activations'] - $row['deactivations'];
                $net_text = $net > 0 ? '+' . $net : $net;
                $net_color = $net > 0 ? 'green' : ($net < 0 ? 'red' : 'inherit');
                
                echo '<tr>
                    <td>' . format_date($row['date']) . '</td>
                    <td>' . htmlspecialchars($row['activations']) . '</td>
                    <td>' . htmlspecialchars($row['deactivations']) . '</td>
                    <td style="color: ' . $net_color . '">' . $net_text . '</td>
                </tr>';
                
                $total_activations += $row['activations'];
                $total_deactivations += $row['deactivations'];
            }
            
            $total_net = $total_activations - $total_deactivations;
            $total_net_text = $total_net > 0 ? '+' . $total_net : $total_net;
            $total_net_color = $total_net > 0 ? 'green' : ($total_net < 0 ? 'red' : 'inherit');
            
            // Add total row
            echo '<tr class="total-row">
                <td>Total</td>
                <td>' . $total_activations . '</td>
                <td>' . $total_deactivations . '</td>
                <td style="color: ' . $total_net_color . '">' . $total_net_text . '</td>
            </tr>';
            break;
            
        case 'login_attempts':
            echo '<tr>
                <th>Date</th>
                <th>Successful Logins</th>
                <th>Failed Attempts</th>
                <th>Success Rate</th>
            </tr>';
            
            $total_successful = 0;
            $total_failed = 0;
            
            foreach ($data as $row) {
                $total = $row['successful'] + $row['failed'];
                $rate = $total > 0 ? ($row['successful'] / $total) * 100 : 0;
                
                echo '<tr>
                    <td>' . format_date($row['date']) . '</td>
                    <td>' . htmlspecialchars($row['successful']) . '</td>
                    <td>' . htmlspecialchars($row['failed']) . '</td>
                    <td>' . number_format($rate, 1) . '%</td>
                </tr>';
                
                $total_successful += $row['successful'];
                $total_failed += $row['failed'];
            }
            
            $total_attempts = $total_successful + $total_failed;
            $total_rate = $total_attempts > 0 ? ($total_successful / $total_attempts) * 100 : 0;
            
            // Add total row
            echo '<tr class="total-row">
                <td>Total</td>
                <td>' . $total_successful . '</td>
                <td>' . $total_failed . '</td>
                <td>' . number_format($total_rate, 1) . '%</td>
            </tr>';
            break;
    }
    
    echo '</table>';
    
    // Add timestamp
    echo '<div class="timestamp">Generated on: ' . date('Y-m-d H:i:s') . '</div>';
    
    // Complete HTML document
    echo '</body></html>';
    
    // Get content from buffer
    $html_content = ob_get_clean();
    
    // Send appropriate headers for download as PDF
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $filename . '.pdf"');
    
    // For browsers that can handle HTML-to-PDF conversion on their own
    // Fall back to downloading as HTML file with PDF extension
    echo $html_content;
    exit;
}
?>