<?php
require_once '../config/config.php';
requireManager();

$pdo = getDBConnection();

// Get date range for reports
$startDate = $_GET['start_date'] ?? date('Y-m-01'); // First day of current month
$endDate = $_GET['end_date'] ?? date('Y-m-t'); // Last day of current month

// Employee attendance summary
$stmt = $pdo->prepare("
    SELECT 
        u.employee_id,
        u.first_name,
        u.last_name,
        u.department,
        u.hourly_rate,
        COUNT(tr.id) as total_days,
        SUM(tr.total_hours) as total_hours,
        SUM(tr.overtime_hours) as overtime_hours,
        SUM(CASE WHEN tr.status = 'approved' THEN tr.total_hours ELSE 0 END) as approved_hours,
        SUM(CASE WHEN tr.status = 'approved' THEN tr.overtime_hours ELSE 0 END) as approved_overtime
    FROM users u
    LEFT JOIN time_records tr ON u.employee_id = tr.employee_id 
        AND tr.date BETWEEN ? AND ?
    WHERE u.role = 'employee' AND u.status = 'active'
    GROUP BY u.employee_id
    ORDER BY u.first_name
");
$stmt->execute([$startDate, $endDate]);
$employeeReports = $stmt->fetchAll();

// Department summary
$stmt = $pdo->prepare("
    SELECT 
        u.department,
        COUNT(DISTINCT u.employee_id) as employee_count,
        COUNT(tr.id) as total_records,
        SUM(tr.total_hours) as total_hours,
        SUM(tr.overtime_hours) as overtime_hours,
        AVG(tr.total_hours) as avg_hours_per_day
    FROM users u
    LEFT JOIN time_records tr ON u.employee_id = tr.employee_id 
        AND tr.date BETWEEN ? AND ? AND tr.status = 'approved'
    WHERE u.role = 'employee' AND u.status = 'active'
    GROUP BY u.department
    ORDER BY total_hours DESC
");
$stmt->execute([$startDate, $endDate]);
$departmentReports = $stmt->fetchAll();

// Daily attendance summary
$stmt = $pdo->prepare("
    SELECT 
        tr.date,
        COUNT(tr.id) as attendance_count,
        SUM(tr.total_hours) as daily_hours,
        SUM(tr.overtime_hours) as daily_overtime,
        COUNT(CASE WHEN tr.status = 'pending' THEN 1 END) as pending_count
    FROM time_records tr
    WHERE tr.date BETWEEN ? AND ?
    GROUP BY tr.date
    ORDER BY tr.date DESC
");
$stmt->execute([$startDate, $endDate]);
$dailyReports = $stmt->fetchAll();

// Overall statistics
$stmt = $pdo->prepare("
    SELECT 
        COUNT(DISTINCT tr.employee_id) as active_employees,
        COUNT(tr.id) as total_records,
        SUM(tr.total_hours) as total_hours,
        SUM(tr.overtime_hours) as total_overtime,
        AVG(tr.total_hours) as avg_hours,
        COUNT(CASE WHEN tr.status = 'approved' THEN 1 END) as approved_records,
        COUNT(CASE WHEN tr.status = 'pending' THEN 1 END) as pending_records
    FROM time_records tr
    WHERE tr.date BETWEEN ? AND ?
");
$stmt->execute([$startDate, $endDate]);
$overallStats = $stmt->fetch();

// Calculate payroll estimates
$totalPayroll = 0;
foreach ($employeeReports as $employee) {
    $regularPay = $employee['approved_hours'] * $employee['hourly_rate'];
    $overtimePay = $employee['approved_overtime'] * $employee['hourly_rate'] * 1.5;
    $totalPayroll += ($regularPay + $overtimePay);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg">
        <div class="container">
            <a class="navbar-brand" href="#">
                <img src="../assets/images/711.jpg" alt="7-Eleven" width="40" height="30" class="logo">
                ETTS Manager
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">
                            <i class="fas fa-tachometer-alt me-1"></i>Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="employees.php">
                            <i class="fas fa-users me-1"></i>Employees
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="schedules.php">
                            <i class="fas fa-calendar me-1"></i>Schedules
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="approvals.php">
                            <i class="fas fa-check-circle me-1"></i>Approvals
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="reports.php">
                            <i class="fas fa-chart-bar me-1"></i>Reports
                        </a>
                    </li>
                </ul>
                
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-tie me-1"></i><?php echo $_SESSION['first_name']; ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="../auth/logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <?php displayAlert(); ?>
        
        <!-- Header and Date Filter -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-chart-bar me-2"></i>Reports & Analytics</h2>
            <form method="GET" class="d-flex">
                <input type="date" class="form-control me-2" name="start_date" value="<?php echo $startDate; ?>">
                <input type="date" class="form-control me-2" name="end_date" value="<?php echo $endDate; ?>">
                <button type="submit" class="btn btn-primary">Filter</button>
            </form>
        </div>

        <!-- Overall Statistics -->
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-number"><?php echo $overallStats['active_employees'] ?? 0; ?></div>
                    <div class="stat-label">Active Employees</div>
                </div>
            </div>
            
            <div class="col-md-3 mb-3">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($overallStats['total_hours'] ?? 0, 1); ?></div>
                    <div class="stat-label">Total Hours</div>
                </div>
            </div>
            
            <div class="col-md-3 mb-3">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-plus-circle"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($overallStats['total_overtime'] ?? 0, 1); ?></div>
                    <div class="stat-label">Overtime Hours</div>
                </div>
            </div>
            
            <div class="col-md-3 mb-3">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                    <div class="stat-number">₱<?php echo number_format($totalPayroll, 0); ?></div>
                    <div class="stat-label">Est. Payroll (₱)</div>
                </div>
            </div>
        </div>

        <!-- Charts Row -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-chart-pie me-2"></i>Hours by Department</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="departmentChart" width="400" height="200"></canvas>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-chart-line me-2"></i>Daily Attendance Trend</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="attendanceChart" width="400" height="200"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Department Summary -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-building me-2"></i>Department Summary</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Department</th>
                                <th>Employees</th>
                                <th>Total Records</th>
                                <th>Total Hours</th>
                                <th>Overtime Hours</th>
                                <th>Avg Hours/Day</th>
                                <th>Productivity</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($departmentReports as $dept): ?>
                                <tr>
                                    <td><strong><?php echo $dept['department']; ?></strong></td>
                                    <td><?php echo $dept['employee_count']; ?></td>
                                    <td><?php echo $dept['total_records']; ?></td>
                                    <td><?php echo number_format($dept['total_hours'] ?? 0, 1); ?> hrs</td>
                                    <td><?php echo number_format($dept['overtime_hours'] ?? 0, 1); ?> hrs</td>
                                    <td><?php echo number_format($dept['avg_hours_per_day'] ?? 0, 1); ?> hrs</td>
                                    <td>
                                        <?php 
                                        $productivity = ($dept['total_hours'] ?? 0) / max(1, $dept['employee_count']);
                                        $color = $productivity >= 160 ? 'success' : ($productivity >= 120 ? 'warning' : 'danger');
                                        ?>
                                        <span class="badge bg-<?php echo $color; ?>">
                                            <?php echo number_format($productivity, 1); ?> hrs/emp
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Employee Detailed Report -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-users me-2"></i>Employee Detailed Report</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped" id="employeeReportTable">
                        <thead>
                            <tr>
                                <th>Employee</th>
                                <th>Department</th>
                                <th>Days Worked</th>
                                <th>Total Hours</th>
                                <th>Overtime</th>
                                <th>Approved Hours</th>
                                <th>Hourly Rate</th>
                                <th>Est. Earnings</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($employeeReports as $employee): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo $employee['first_name'] . ' ' . $employee['last_name']; ?></strong><br>
                                        <small class="text-muted"><?php echo $employee['employee_id']; ?></small>
                                    </td>
                                    <td><?php echo $employee['department']; ?></td>
                                    <td><?php echo $employee['total_days']; ?></td>
                                    <td><?php echo number_format($employee['total_hours'] ?? 0, 1); ?> hrs</td>
                                    <td><?php echo number_format($employee['overtime_hours'] ?? 0, 1); ?> hrs</td>
                                    <td><?php echo number_format($employee['approved_hours'] ?? 0, 1); ?> hrs</td>
                                    <td>₱<?php echo number_format($employee['hourly_rate'], 2); ?></td>
                                    <td>
                                        <?php 
                                        $regularPay = $employee['approved_hours'] * $employee['hourly_rate'];
                                        $overtimePay = $employee['approved_overtime'] * $employee['hourly_rate'] * 1.5;
                                        $totalEarnings = $regularPay + $overtimePay;
                                        ?>
                                        <strong>₱<?php echo number_format($totalEarnings, 2); ?></strong>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Daily Attendance -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-calendar-day me-2"></i>Daily Attendance Summary</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Day</th>
                                <th>Attendance</th>
                                <th>Total Hours</th>
                                <th>Overtime</th>
                                <th>Pending Records</th>
                                <th>Avg Hours/Employee</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($dailyReports as $daily): ?>
                                <tr>
                                    <td><?php echo formatDate($daily['date']); ?></td>
                                    <td><?php echo date('l', strtotime($daily['date'])); ?></td>
                                    <td><?php echo $daily['attendance_count']; ?> employees</td>
                                    <td><?php echo number_format($daily['daily_hours'] ?? 0, 1); ?> hrs</td>
                                    <td><?php echo number_format($daily['daily_overtime'] ?? 0, 1); ?> hrs</td>
                                    <td>
                                        <?php if ($daily['pending_count'] > 0): ?>
                                            <span class="badge bg-warning"><?php echo $daily['pending_count']; ?></span>
                                        <?php else: ?>
                                            <span class="badge bg-success">0</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php echo number_format(($daily['daily_hours'] ?? 0) / max(1, $daily['attendance_count']), 1); ?> hrs
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/app.js"></script>
    
    <script>
        // Department Chart
        const deptCtx = document.getElementById('departmentChart').getContext('2d');
        const departmentChart = new Chart(deptCtx, {
            type: 'doughnut',
            data: {
                labels: [<?php echo implode(',', array_map(function($d) { return '"' . $d['department'] . '"'; }, $departmentReports)); ?>],
                datasets: [{
                    data: [<?php echo implode(',', array_map(function($d) { return $d['total_hours'] ?? 0; }, $departmentReports)); ?>],
                    backgroundColor: ['#FF6600', '#00A651', '#FFB74D', '#42A5F5', '#AB47BC', '#66BB6A'],
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });

        // Attendance Trend Chart
        const attCtx = document.getElementById('attendanceChart').getContext('2d');
        const attendanceChart = new Chart(attCtx, {
            type: 'line',
            data: {
                labels: [<?php echo implode(',', array_map(function($d) { return '"' . date('M j', strtotime($d['date'])) . '"'; }, array_reverse($dailyReports))); ?>],
                datasets: [{
                    label: 'Daily Attendance',
                    data: [<?php echo implode(',', array_map(function($d) { return $d['attendance_count']; }, array_reverse($dailyReports))); ?>],
                    borderColor: '#FF6600',
                    backgroundColor: 'rgba(255, 102, 0, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });
    </script>
</body>
</html>
