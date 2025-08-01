<?php
require_once '../config/config.php';
requireManager();

$pdo = getDBConnection();

// Handle schedule management
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create_schedule') {
        $employeeId = $_POST['employee_id'];
        $date = $_POST['date'];
        $shiftStart = $_POST['shift_start'];
        $shiftEnd = $_POST['shift_end'];
        $breakDuration = (int)$_POST['break_duration'];
        
        try {
            // Check if schedule already exists
            $stmt = $pdo->prepare("SELECT id FROM shift_schedules WHERE employee_id = ? AND date = ?");
            $stmt->execute([$employeeId, $date]);
            
            if ($stmt->fetch()) {
                showAlert('Schedule already exists for this employee on this date.', 'warning');
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO shift_schedules (employee_id, date, shift_start, shift_end, break_duration, created_by) 
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$employeeId, $date, $shiftStart, $shiftEnd, $breakDuration, $_SESSION['employee_id']]);
                showAlert('Schedule created successfully!', 'success');
            }
        } catch (PDOException $e) {
            showAlert('Error creating schedule.', 'danger');
        }
        
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit();
    }
    
    if ($action === 'update_schedule') {
        $scheduleId = (int)$_POST['schedule_id'];
        $shiftStart = $_POST['shift_start'];
        $shiftEnd = $_POST['shift_end'];
        $breakDuration = (int)$_POST['break_duration'];
        
        try {
            $stmt = $pdo->prepare("
                UPDATE shift_schedules 
                SET shift_start = ?, shift_end = ?, break_duration = ?
                WHERE id = ?
            ");
            $stmt->execute([$shiftStart, $shiftEnd, $breakDuration, $scheduleId]);
            showAlert('Schedule updated successfully!', 'success');
        } catch (PDOException $e) {
            showAlert('Error updating schedule.', 'danger');
        }
        
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit();
    }
    
    if ($action === 'delete_schedule') {
        $scheduleId = (int)$_POST['schedule_id'];
        
        try {
            $stmt = $pdo->prepare("DELETE FROM shift_schedules WHERE id = ?");
            $stmt->execute([$scheduleId]);
            showAlert('Schedule deleted successfully!', 'success');
        } catch (PDOException $e) {
            showAlert('Error deleting schedule.', 'danger');
        }
        
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit();
    }
}

// Get all employees for dropdown
$stmt = $pdo->prepare("SELECT employee_id, first_name, last_name, department FROM users WHERE role = 'employee' AND status = 'active' ORDER BY first_name");
$stmt->execute();
$employees = $stmt->fetchAll();

// Get current week's schedules
$weekStart = isset($_GET['week']) ? $_GET['week'] : date('Y-m-d', strtotime('monday this week'));
$weekEnd = date('Y-m-d', strtotime($weekStart . ' +6 days'));

$stmt = $pdo->prepare("
    SELECT ss.*, u.first_name, u.last_name, u.department
    FROM shift_schedules ss
    JOIN users u ON ss.employee_id = u.employee_id
    WHERE ss.date BETWEEN ? AND ?
    ORDER BY ss.date ASC, u.first_name ASC
");
$stmt->execute([$weekStart, $weekEnd]);
$weekSchedules = $stmt->fetchAll();

// Create week grid
$weekDays = [];
for ($i = 0; $i < 7; $i++) {
    $date = date('Y-m-d', strtotime($weekStart . ' +' . $i . ' days'));
    $weekDays[$date] = [
        'date' => $date,
        'day_name' => date('l', strtotime($date)),
        'short_date' => date('M j', strtotime($date)),
        'schedules' => []
    ];
}

// Group schedules by date
foreach ($weekSchedules as $schedule) {
    if (isset($weekDays[$schedule['date']])) {
        $weekDays[$schedule['date']]['schedules'][] = $schedule;
    }
}

// Navigation dates
$prevWeek = date('Y-m-d', strtotime($weekStart . ' -7 days'));
$nextWeek = date('Y-m-d', strtotime($weekStart . ' +7 days'));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Schedules - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        .schedule-card {
            transition: all 0.3s ease;
            border: 1px solid #e9ecef !important;
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        .schedule-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            border-color: #007bff !important;
        }
        .employee-avatar {
            flex-shrink: 0;
            position: relative;
        }
        .employee-avatar::after {
            content: '';
            position: absolute;
            bottom: -2px;
            right: -2px;
            width: 8px;
            height: 8px;
            background: #28a745;
            border: 2px solid white;
            border-radius: 50%;
        }
        .schedule-details {
            background: rgba(255,255,255,0.8);
            border-radius: 8px;
            padding: 10px;
            margin-top: 10px;
            border: 1px solid rgba(0,0,0,0.05);
        }
        .day-card {
            min-height: 400px;
            transition: all 0.2s ease;
        }
        .day-card:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .time-badge {
            font-weight: 600;
            letter-spacing: 0.5px;
            border-radius: 6px;
            padding: 4px 8px;
        }
        .employee-name {
            font-weight: 600;
            color: #2c3e50;
            text-decoration: none;
        }
        .department-badge {
            font-size: 0.65rem;
            font-weight: 500;
            letter-spacing: 0.3px;
            border-radius: 12px;
            padding: 2px 8px;
        }
        .schedule-header {
            border-bottom: 1px solid rgba(0,0,0,0.1);
            padding-bottom: 8px;
            margin-bottom: 8px;
        }
        .work-summary {
            background: linear-gradient(45deg, #f8f9fa, #e9ecef);
            border-radius: 6px;
            padding: 6px;
            font-size: 0.75rem;
            border: 1px solid rgba(0,0,0,0.05);
        }
        .week-navigation {
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .summary-card {
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            border-radius: 12px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.08);
            transition: all 0.2s ease;
        }
        .summary-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 20px rgba(0,0,0,0.12);
        }
        .day-header-today {
            background: linear-gradient(135deg, #007bff 0%, #0056b3 100%) !important;
            color: white !important;
        }
        .today-indicator {
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.7; }
            100% { opacity: 1; }
        }
        .shift-timeline {
            position: relative;
            padding-left: 15px;
        }
        .shift-timeline::before {
            content: '';
            position: absolute;
            left: 6px;
            top: 0;
            bottom: 0;
            width: 2px;
            background: linear-gradient(to bottom, #28a745, #dc3545);
            border-radius: 1px;
        }
        .no-schedules-placeholder {
            min-height: 200px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 8px;
            border: 2px dashed #dee2e6;
        }
    </style>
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
                        <a class="nav-link active" href="schedules.php">
                            <i class="fas fa-calendar me-1"></i>Schedules
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="approvals.php">
                            <i class="fas fa-check-circle me-1"></i>Approvals
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="reports.php">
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
        
        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-calendar me-2"></i>Schedule Management</h2>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createScheduleModal">
                <i class="fas fa-plus me-2"></i>Create Schedule
            </button>
        </div>

        <!-- Week Navigation -->
        <div class="card week-navigation mb-4">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="mb-1">
                            <i class="fas fa-calendar-week me-2 text-primary"></i>
                            Week of <?php echo date('M j', strtotime($weekStart)); ?> - <?php echo date('M j, Y', strtotime($weekEnd)); ?>
                        </h5>
                        <small class="text-muted">
                            <?php 
                            $currentWeek = date('Y-m-d', strtotime('monday this week'));
                            if ($weekStart === $currentWeek) {
                                echo '<i class="fas fa-circle text-success me-1"></i>Current Week';
                            } elseif ($weekStart < $currentWeek) {
                                echo '<i class="fas fa-arrow-left text-info me-1"></i>Past Week';
                            } else {
                                echo '<i class="fas fa-arrow-right text-warning me-1"></i>Future Week';
                            }
                            ?>
                        </small>
                    </div>
                    <div class="btn-group" role="group">
                        <a href="?week=<?php echo $prevWeek; ?>" class="btn btn-outline-primary btn-sm">
                            <i class="fas fa-chevron-left"></i> Previous
                        </a>
                        <a href="?week=<?php echo date('Y-m-d', strtotime('monday this week')); ?>" class="btn btn-primary btn-sm">
                            <i class="fas fa-home me-1"></i>Current Week
                        </a>
                        <a href="?week=<?php echo $nextWeek; ?>" class="btn btn-outline-primary btn-sm">
                            Next <i class="fas fa-chevron-right"></i>
                        </a>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="row">
                    <?php foreach ($weekDays as $day): ?>
                        <div class="col-lg mb-3">
                            <div class="card day-card <?php echo $day['date'] === date('Y-m-d') ? 'border-primary' : 'border-light'; ?>">
                                <div class="card-header text-center <?php echo $day['date'] === date('Y-m-d') ? 'day-header-today' : 'bg-light'; ?>">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div class="flex-grow-1">
                                            <strong style="font-size: 0.9rem;"><?php echo $day['day_name']; ?></strong><br>
                                            <small><?php echo $day['short_date']; ?></small>
                                        </div>
                                        <?php if ($day['date'] === date('Y-m-d')): ?>
                                            <div class="today-indicator">
                                                <span class="badge bg-light text-primary" style="font-size: 0.6rem;">
                                                    <i class="fas fa-star me-1"></i>TODAY
                                                </span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="mt-2">
                                        <small class="text-muted">
                                            <?php echo count($day['schedules']); ?> 
                                            <?php echo count($day['schedules']) === 1 ? 'schedule' : 'schedules'; ?>
                                        </small>
                                    </div>
                                </div>
                                <div class="card-body p-2" style="font-size: 0.85rem;">
                                    <?php if (!empty($day['schedules'])): ?>
                                        <?php 
                                        // Sort schedules by shift start time
                                        usort($day['schedules'], function($a, $b) {
                                            return strtotime($a['shift_start']) - strtotime($b['shift_start']);
                                        });
                                        ?>
                                        <?php foreach ($day['schedules'] as $index => $schedule): ?>
                                            <div class="border rounded p-2 mb-2 schedule-card" style="background: linear-gradient(45deg, #f8f9fa 0%, #e9ecef 100%);">
                                                <!-- Employee Header -->
                                                <div class="d-flex justify-content-between align-items-center mb-2">
                                                    <div class="d-flex align-items-center">
                                                        <div class="employee-avatar me-2">
                                                            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; font-size: 0.7rem; font-weight: bold;">
                                                                <?php echo strtoupper(substr($schedule['first_name'], 0, 1) . substr($schedule['last_name'], 0, 1)); ?>
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <div class="fw-bold" style="font-size: 0.8rem; line-height: 1.1;">
                                                                <?php echo $schedule['first_name'] . ' ' . $schedule['last_name']; ?>
                                                            </div>
                                                            <span class="badge bg-<?php 
                                                                $deptColors = [
                                                                    'Sales' => 'primary',
                                                                    'Kitchen' => 'warning',
                                                                    'Maintenance' => 'info',
                                                                    'Security' => 'dark',
                                                                    'Management' => 'success'
                                                                ];
                                                                echo $deptColors[$schedule['department']] ?? 'secondary';
                                                            ?>" style="font-size: 0.65rem;">
                                                                <?php echo $schedule['department']; ?>
                                                            </span>
                                                        </div>
                                                    </div>
                                                    <div class="dropdown">
                                                        <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" style="padding: 2px 6px;">
                                                            <i class="fas fa-ellipsis-v" style="font-size: 0.7rem;"></i>
                                                        </button>
                                                        <ul class="dropdown-menu dropdown-menu-end">
                                                            <li>
                                                                <a class="dropdown-item" href="#" onclick="editSchedule(<?php echo htmlspecialchars(json_encode($schedule)); ?>)">
                                                                    <i class="fas fa-edit me-2"></i>Edit
                                                                </a>
                                                            </li>
                                                            <li>
                                                                <a class="dropdown-item text-danger" href="#" onclick="deleteSchedule(<?php echo $schedule['id']; ?>)">
                                                                    <i class="fas fa-trash me-2"></i>Delete
                                                                </a>
                                                            </li>
                                                        </ul>
                                                    </div>
                                                </div>
                                                
                                                <!-- Schedule Details -->
                                                <div class="schedule-details">
                                                    <div class="row g-1 text-center">
                                                        <div class="col-4">
                                                            <div class="p-1 rounded" style="background-color: rgba(25, 135, 84, 0.1);">
                                                                <i class="fas fa-sign-in-alt text-success" style="font-size: 0.7rem;"></i>
                                                                <div style="font-size: 0.7rem; font-weight: bold; color: #198754;">
                                                                    <?php echo formatTime($schedule['shift_start']); ?>
                                                                </div>
                                                                <small class="text-muted" style="font-size: 0.6rem;">Start</small>
                                                            </div>
                                                        </div>
                                                        <div class="col-4">
                                                            <div class="p-1 rounded" style="background-color: rgba(220, 53, 69, 0.1);">
                                                                <i class="fas fa-sign-out-alt text-danger" style="font-size: 0.7rem;"></i>
                                                                <div style="font-size: 0.7rem; font-weight: bold; color: #dc3545;">
                                                                    <?php echo formatTime($schedule['shift_end']); ?>
                                                                </div>
                                                                <small class="text-muted" style="font-size: 0.6rem;">End</small>
                                                            </div>
                                                        </div>
                                                        <div class="col-4">
                                                            <div class="p-1 rounded" style="background-color: rgba(13, 202, 240, 0.1);">
                                                                <i class="fas fa-coffee text-info" style="font-size: 0.7rem;"></i>
                                                                <div style="font-size: 0.7rem; font-weight: bold; color: #0dcaf0;">
                                                                    <?php echo $schedule['break_duration']; ?>m
                                                                </div>
                                                                <small class="text-muted" style="font-size: 0.6rem;">Break</small>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    
                                                    <!-- Work Hours Summary -->
                                                    <div class="mt-2 text-center">
                                                        <small class="text-muted">
                                                            <?php 
                                                            $totalHours = calculateHours($schedule['shift_start'], $schedule['shift_end']);
                                                            $workHours = $totalHours - ($schedule['break_duration'] / 60);
                                                            ?>
                                                            <i class="fas fa-clock me-1"></i><?php echo number_format($workHours, 1); ?>h work
                                                        </small>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <div class="text-center text-muted mt-4">
                                            <i class="fas fa-calendar-times"></i><br>
                                            <small>No schedules</small>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Schedule Summary -->
        <div class="row">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0"><i class="fas fa-chart-bar me-2"></i>Week Summary</h6>
                    </div>
                    <div class="card-body">
                        <?php
                        $totalSchedules = count($weekSchedules);
                        $totalHours = 0;
                        $employeesScheduled = [];
                        
                        foreach ($weekSchedules as $schedule) {
                            $hours = calculateHours($schedule['shift_start'], $schedule['shift_end']);
                            $breakHours = $schedule['break_duration'] / 60;
                            $totalHours += ($hours - $breakHours);
                            $employeesScheduled[$schedule['employee_id']] = true;
                        }
                        ?>
                        <div class="row text-center">
                            <div class="col-4">
                                <h4 class="text-primary"><?php echo $totalSchedules; ?></h4>
                                <small class="text-muted">Total Shifts</small>
                            </div>
                            <div class="col-4">
                                <h4 class="text-success"><?php echo count($employeesScheduled); ?></h4>
                                <small class="text-muted">Employees</small>
                            </div>
                            <div class="col-4">
                                <h4 class="text-info"><?php echo number_format($totalHours, 1); ?></h4>
                                <small class="text-muted">Total Hours</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0"><i class="fas fa-users me-2"></i>Department Coverage</h6>
                    </div>
                    <div class="card-body">
                        <?php
                        $departments = [];
                        foreach ($weekSchedules as $schedule) {
                            $dept = $schedule['department'];
                            if (!isset($departments[$dept])) {
                                $departments[$dept] = 0;
                            }
                            $departments[$dept]++;
                        }
                        ?>
                        <?php if (!empty($departments)): ?>
                            <?php foreach ($departments as $dept => $count): ?>
                                <div class="d-flex justify-content-between mb-2">
                                    <span><?php echo $dept; ?></span>
                                    <span class="badge bg-secondary"><?php echo $count; ?> shifts</span>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="text-muted text-center">No schedules for this week</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Create Schedule Modal -->
    <div class="modal fade" id="createScheduleModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-calendar-plus me-2"></i>Create Schedule</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="create_schedule">
                        
                        <div class="mb-3">
                            <label for="employee_id" class="form-label">Employee</label>
                            <select class="form-control" name="employee_id" required>
                                <option value="">Select Employee</option>
                                <?php 
                                // Group employees by department for better organization
                                $employeesByDept = [];
                                foreach ($employees as $employee) {
                                    $employeesByDept[$employee['department']][] = $employee;
                                }
                                
                                foreach ($employeesByDept as $dept => $deptEmployees): ?>
                                    <optgroup label="<?php echo $dept; ?> Department">
                                        <?php foreach ($deptEmployees as $employee): ?>
                                            <option value="<?php echo $employee['employee_id']; ?>">
                                                <?php echo $employee['first_name'] . ' ' . $employee['last_name']; ?> (<?php echo $employee['employee_id']; ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </optgroup>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="date" class="form-label">Date</label>
                            <input type="date" class="form-control" name="date" required>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="shift_start" class="form-label">Shift Start</label>
                                <input type="time" class="form-control" name="shift_start" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="shift_end" class="form-label">Shift End</label>
                                <input type="time" class="form-control" name="shift_end" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="break_duration" class="form-label">Break Duration (minutes)</label>
                            <select class="form-control" name="break_duration" required>
                                <option value="15">15 minutes</option>
                                <option value="30" selected>30 minutes</option>
                                <option value="45">45 minutes</option>
                                <option value="60">60 minutes</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Create Schedule</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Schedule Modal -->
    <div class="modal fade" id="editScheduleModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-calendar-edit me-2"></i>Edit Schedule</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="update_schedule">
                        <input type="hidden" name="schedule_id" id="edit_schedule_id">
                        
                        <div class="mb-3">
                            <label class="form-label">Employee</label>
                            <input type="text" class="form-control" id="edit_employee_name" readonly>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Date</label>
                            <input type="text" class="form-control" id="edit_date" readonly>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="edit_shift_start" class="form-label">Shift Start</label>
                                <input type="time" class="form-control" name="shift_start" id="edit_shift_start" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_shift_end" class="form-label">Shift End</label>
                                <input type="time" class="form-control" name="shift_end" id="edit_shift_end" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="edit_break_duration" class="form-label">Break Duration (minutes)</label>
                            <select class="form-control" name="break_duration" id="edit_break_duration" required>
                                <option value="15">15 minutes</option>
                                <option value="30">30 minutes</option>
                                <option value="45">45 minutes</option>
                                <option value="60">60 minutes</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Schedule</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/app.js"></script>
    
    <script>
        function editSchedule(schedule) {
            document.getElementById('edit_schedule_id').value = schedule.id;
            document.getElementById('edit_employee_name').value = schedule.first_name + ' ' + schedule.last_name;
            document.getElementById('edit_date').value = new Date(schedule.date).toLocaleDateString();
            document.getElementById('edit_shift_start').value = schedule.shift_start;
            document.getElementById('edit_shift_end').value = schedule.shift_end;
            document.getElementById('edit_break_duration').value = schedule.break_duration;
            
            new bootstrap.Modal(document.getElementById('editScheduleModal')).show();
        }
        
        function deleteSchedule(scheduleId) {
            if (confirm('Are you sure you want to delete this schedule?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete_schedule">
                    <input type="hidden" name="schedule_id" value="${scheduleId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>
</body>
</html>
