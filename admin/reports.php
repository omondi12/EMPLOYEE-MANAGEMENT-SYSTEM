<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Check if user is logged in and is an admin
check_admin_login();

// Handle report generation
$report_type = isset($_GET['report_type']) ? $_GET['report_type'] : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : date('Y-m-01'); // First day of current month
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : date('Y-m-d'); // Current date

// Generate report data
$report_data = [];
$chart_data = [];

if ($report_type) {
    switch ($report_type) {
        case 'status_summary':
            $report_data = get_employee_status_summary();
            $chart_data = json_encode([
                'labels' => array_column($report_data, 'status'),
                'values' => array_column($report_data, 'count')
            ]);
            break;
            
        case 'department_distribution':
            $report_data = get_department_distribution();
            $chart_data = json_encode([
                'labels' => array_column($report_data, 'dept_name'),
                'values' => array_column($report_data, 'count')
            ]);
            break;
            
        case 'account_activity':
            $report_data = get_account_activity($date_from, $date_to);
            $chart_data = json_encode([
                'labels' => array_column($report_data, 'date'),
                'activations' => array_column($report_data, 'activations'),
                'deactivations' => array_column($report_data, 'deactivations')
            ]);
            break;
            
        case 'login_attempts':
            $report_data = get_login_attempts($date_from, $date_to);
            $chart_data = json_encode([
                'labels' => array_column($report_data, 'date'),
                'successful' => array_column($report_data, 'successful'),
                'failed' => array_column($report_data, 'failed')
            ]);
            break;
    }
}

// Page title
$page_title = "Reports";

// Include header
include_once '../includes/header.php';
?>

<div class="container mt-4">
    <h1>Reports</h1>
    
    <!-- Report Selection -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="reports.php" class="row">
                <div class="col-md-4 mb-2">
                    <label for="report_type">Report Type</label>
                    <select name="report_type" id="report_type" class="form-control" required>
                        <option value="">Select Report Type</option>
                        <option value="status_summary" <?php echo $report_type == 'status_summary' ? 'selected' : ''; ?>>Employee Status Summary</option>
                        <option value="department_distribution" <?php echo $report_type == 'department_distribution' ? 'selected' : ''; ?>>Department Distribution</option>
                        <option value="account_activity" <?php echo $report_type == 'account_activity' ? 'selected' : ''; ?>>Account Activity Timeline</option>
                        <option value="login_attempts" <?php echo $report_type == 'login_attempts' ? 'selected' : ''; ?>>Login Attempts</option>
                    </select>
                </div>
                
                <div class="col-md-3 mb-2 date-range <?php echo !in_array($report_type, ['account_activity', 'login_attempts']) ? 'd-none' : ''; ?>">
                    <label for="date_from">From Date</label>
                    <input type="date" name="date_from" id="date_from" class="form-control" value="<?php echo $date_from; ?>">
                </div>
                
                <div class="col-md-3 mb-2 date-range <?php echo !in_array($report_type, ['account_activity', 'login_attempts']) ? 'd-none' : ''; ?>">
                    <label for="date_to">To Date</label>
                    <input type="date" name="date_to" id="date_to" class="form-control" value="<?php echo $date_to; ?>">
                </div>
                
                <div class="col-md-2 mb-2">
                    <label>&nbsp;</label>
                    <button type="submit" class="btn btn-primary btn-block">Generate Report</button>
                </div>
            </form>
        </div>
    </div>
    
    <?php if ($report_type): ?>
    <!-- Report Results -->
    <div class="card">
        <div class="card-header">
            <h5>
                <?php
                switch ($report_type) {
                    case 'status_summary':
                        echo 'Employee Status Summary';
                        break;
                    case 'department_distribution':
                        echo 'Department Distribution';
                        break;
                    case 'account_activity':
                        echo 'Account Activity Timeline';
                        break;
                    case 'login_attempts':
                        echo 'Login Attempts';
                        break;
                }
                ?>
                <?php if (in_array($report_type, ['account_activity', 'login_attempts'])): ?>
                <small class="text-muted">
                    (<?php echo format_date($date_from); ?> to <?php echo format_date($date_to); ?>)
                </small>
                <?php endif; ?>
            </h5>
        </div>
        <div class="card-body">
            <!-- Chart Container -->
            <div class="chart-container" style="position: relative; height:300px; width:100%">
                <canvas id="reportChart"></canvas>
            </div>
            
            <!-- Data Table -->
            <div class="table-responsive mt-4">
    <table class="table table-striped">
        <thead>
            <tr>
                <?php switch ($report_type): 
                    case 'status_summary': ?>
                        <th>Status</th>
                        <th>Count</th>
                        <th>Percentage</th>
                    <?php break;
                    
                    case 'department_distribution': ?>
                        <th>Department</th>
                        <th>Count</th>
                        <th>Percentage</th>
                    <?php break;
                    
                    case 'account_activity': ?>
                        <th>Date</th>
                        <th>Activations</th>
                        <th>Deactivations</th>
                        <th>Net Change</th>
                    <?php break;
                    
                    case 'login_attempts': ?>
                        <th>Date</th>
                        <th>Successful Logins</th>
                        <th>Failed Attempts</th>
                        <th>Success Rate</th>
                    <?php break;
                endswitch; ?>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($report_data)): ?>
                <tr>
                    <td colspan="4" class="text-center">No data available for the selected criteria</td>
                </tr>
            <?php else: ?>
                <?php switch ($report_type): 
                    case 'status_summary': 
                        $total = array_sum(array_column($report_data, 'count')); 
                        foreach ($report_data as $row): ?>
                            <tr>
                                <td><?php echo ucfirst(htmlspecialchars($row['status'])); ?></td>
                                <td><?php echo $row['count']; ?></td>
                                <td><?php echo number_format(($row['count'] / $total) * 100, 1); ?>%</td>
                            </tr>
                        <?php endforeach; 
                        break;
                    
                    case 'department_distribution': 
                        $total = array_sum(array_column($report_data, 'count')); 
                        foreach ($report_data as $row): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['dept_name']); ?></td>
                                <td><?php echo $row['count']; ?></td>
                                <td><?php echo number_format(($row['count'] / $total) * 100, 1); ?>%</td>
                            </tr>
                        <?php endforeach;
                        break;
                    
                    case 'account_activity': 
                        foreach ($report_data as $row): ?>
                            <tr>
                                <td><?php echo format_date($row['date']); ?></td>
                                <td><?php echo $row['activations']; ?></td>
                                <td><?php echo $row['deactivations']; ?></td>
                                <td>
                                    <?php
                                    $net = $row['activations'] - $row['deactivations'];
                                    $class = $net > 0 ? 'text-success' : ($net < 0 ? 'text-danger' : 'text-muted');
                                    $sign = $net > 0 ? '+' : '';
                                    echo "<span class='$class'>$sign$net</span>";
                                    ?>
                                </td>
                            </tr>
                        <?php endforeach;
                        break;
                    
                    case 'login_attempts': 
                        foreach ($report_data as $row): ?>
                            <tr>
                                <td><?php echo format_date($row['date']); ?></td>
                                <td><?php echo $row['successful']; ?></td>
                                <td><?php echo $row['failed']; ?></td>
                                <td>
                                    <?php
                                    $total = $row['successful'] + $row['failed'];
                                    $rate = $total > 0 ? ($row['successful'] / $total) * 100 : 0;
                                    echo number_format($rate, 1) . '%';
                                    ?>
                                </td>
                            </tr>
                        <?php endforeach;
                        break;
                endswitch; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>  
            <!-- Export Options -->
            <div class="mt-4 text-right">
                <form method="POST" action="../includes/export_report.php" class="d-inline">
                    <input type="hidden" name="report_type" value="<?php echo htmlspecialchars($report_type); ?>">
                    <input type="hidden" name="date_from" value="<?php echo htmlspecialchars($date_from); ?>">
                    <input type="hidden" name="date_to" value="<?php echo htmlspecialchars($date_to); ?>">
                    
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
    <?php else: ?>
    <!-- Report Selection Guidance -->
    <div class="row">
        <div class="col-md-3 mb-4">
            <div class="card h-100">
                <div class="card-body text-center">
                    <i class="fas fa-chart-pie fa-4x text-primary mb-3"></i>
                    <h5>Employee Status Summary</h5>
                    <p class="text-muted">View the distribution of employees by status (active, inactive, suspended)</p>
                    <a href="?report_type=status_summary" class="btn btn-sm btn-outline-primary">Generate Report</a>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-4">
            <div class="card h-100">
                <div class="card-body text-center">
                    <i class="fas fa-building fa-4x text-success mb-3"></i>
                    <h5>Department Distribution</h5>
                    <p class="text-muted">See how employees are distributed across departments</p>
                    <a href="?report_type=department_distribution" class="btn btn-sm btn-outline-success">Generate Report</a>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-4">
            <div class="card h-100">
                <div class="card-body text-center">
                    <i class="fas fa-user-clock fa-4x text-info mb-3"></i>
                    <h5>Account Activity Timeline</h5>
                    <p class="text-muted">Track account activations and deactivations over time</p>
                    <a href="?report_type=account_activity" class="btn btn-sm btn-outline-info">Generate Report</a>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-4">
            <div class="card h-100">
                <div class="card-body text-center">
                    <i class="fas fa-sign-in-alt fa-4x text-warning mb-3"></i>
                    <h5>Login Attempts</h5>
                    <p class="text-muted">Analyze successful and failed login attempts</p>
                    <a href="?report_type=login_attempts" class="btn btn-sm btn-outline-warning">Generate Report</a>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Chart.js for report visualization -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Show/hide date range inputs based on report type
    const reportTypeSelect = document.getElementById('report_type');
    const dateRangeInputs = document.querySelectorAll('.date-range');
    
    if (reportTypeSelect) {
        reportTypeSelect.addEventListener('change', function() {
            const needsDateRange = ['account_activity', 'login_attempts'].includes(this.value);
            dateRangeInputs.forEach(input => {
                if (needsDateRange) {
                    input.classList.remove('d-none');
                } else {
                    input.classList.add('d-none');
                }
            });
        });
    }
    
   // Generate chart based on report type
<?php if ($report_type && !empty($chart_data)): ?>
const ctx = document.getElementById('reportChart').getContext('2d');
let chartConfig;

<?php switch ($report_type): 
    case 'status_summary': ?>
        chartConfig = {
            type: 'pie',
            data: {
                labels: <?php echo $chart_data; ?>.labels,
                datasets: [{
                    data: <?php echo $chart_data; ?>.values,
                    backgroundColor: ['#28a745', '#ffc107', '#dc3545', '#6c757d'],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'right'
                    }
                }
            }
        };
    <?php break;
    
    case 'department_distribution': ?>
        chartConfig = {
            type: 'bar',
            data: {
                labels: <?php echo $chart_data; ?>.labels,
                datasets: [{
                    label: 'Employees',
                    data: <?php echo $chart_data; ?>.values,
                    backgroundColor: 'rgba(54, 162, 235, 0.6)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        }
                    }
                }
            }
        };
    <?php break;
    
    case 'account_activity': ?>
        chartConfig = {
            type: 'line',
            data: {
                labels: <?php echo $chart_data; ?>.labels,
                datasets: [
                    {
                        label: 'Activations',
                        data: <?php echo $chart_data; ?>.activations,
                        borderColor: 'rgba(40, 167, 69, 1)',
                        backgroundColor: 'rgba(40, 167, 69, 0.1)',
                        fill: true,
                        tension: 0.4
                    },
                    {
                        label: 'Deactivations',
                        data: <?php echo $chart_data; ?>.deactivations,
                        borderColor: 'rgba(220, 53, 69, 1)',
                        backgroundColor: 'rgba(220, 53, 69, 0.1)',
                        fill: true,
                        tension: 0.4
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        }
                    }
                }
            }
        };
    <?php break;
    
    case 'login_attempts': ?>
        chartConfig = {
            type: 'line',
            data: {
                labels: <?php echo $chart_data; ?>.labels,
                datasets: [
                    {
                        label: 'Successful Logins',
                        data: <?php echo $chart_data; ?>.successful,
                        borderColor: 'rgba(40, 167, 69, 1)',
                        backgroundColor: 'rgba(40, 167, 69, 0.1)',
                        fill: true
                    },
                    {
                        label: 'Failed Attempts',
                        data: <?php echo $chart_data; ?>.failed,
                        borderColor: 'rgba(220, 53, 69, 1)',
                        backgroundColor: 'rgba(220, 53, 69, 0.1)',
                        fill: true
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        }
                    }
                }
            }
        };
    <?php break;
endswitch; ?>

new Chart(ctx, chartConfig);
<?php endif; ?>
});
</script>
<?php include_once '../includes/footer.php'; ?>