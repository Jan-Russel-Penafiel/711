<?php
require_once '../config/config.php';
requireLogin();

$pdo = getDBConnection();
$employeeId = $_SESSION['employee_id'];

// Get upcoming schedules (next 30 days)
$stmt = $pdo->prepare("
    SELECT ss.*, u.first_name, u.last_name 
    FROM shift_schedules ss
    JOIN users u ON ss.created_by = u.employee_id
    WHERE ss.employee_id = ? AND ss.date >= CURDATE()
    ORDER BY ss.date ASC
    LIMIT 30
");
$stmt->execute([$employeeId]);
$upcomingSchedules = $stmt->fetchAll();

// Get this week's schedule
$weekStart = date('Y-m-d', strtotime('monday this week'));
$weekEnd = date('Y-m-d', strtotime('sunday this week'));

$stmt = $pdo->prepare("
    SELECT * FROM shift_schedules 
    WHERE employee_id = ? AND date BETWEEN ? AND ?
    ORDER BY date ASC
");
$stmt->execute([$employeeId, $weekStart, $weekEnd]);
$weekSchedule = $stmt->fetchAll();

// Create a week array for easy display
$weekDays = [];
for ($i = 0; $i < 7; $i++) {
    $date = date('Y-m-d', strtotime('monday this week +' . $i . ' days'));
    $dayName = date('l', strtotime($date));
    $weekDays[$date] = [
        'date' => $date,
        'day' => $dayName,
        'short_date' => date('M j', strtotime($date)),
        'schedule' => null
    ];
}

// Fill in the schedules
foreach ($weekSchedule as $schedule) {
    if (isset($weekDays[$schedule['date']])) {
        $weekDays[$schedule['date']]['schedule'] = $schedule;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Schedule - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg">
        <div class="container">
            <a class="navbar-brand" href="#">
                <img src="../assets/images/711.jpg" alt="7-Eleven" width="40" height="30" class="logo">
                ETTS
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
                        <a class="nav-link" href="time-records.php">
                            <i class="fas fa-clock me-1"></i>Time Records
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="schedule.php">
                            <i class="fas fa-calendar me-1"></i>Schedule
                        </a>
                    </li>
                </ul>
                
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user me-1"></i><?php echo $_SESSION['first_name']; ?>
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
        
        <!-- Week View -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-calendar-week me-2"></i>
                    This Week's Schedule (<?php echo date('M j', strtotime($weekStart)); ?> - <?php echo date('M j, Y', strtotime($weekEnd)); ?>)
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <?php foreach ($weekDays as $day): ?>
                        <div class="col-md-3 col-lg mb-3">
                            <div class="card <?php echo $day['date'] === date('Y-m-d') ? 'border-primary' : ''; ?>">
                                <div class="card-header text-center <?php echo $day['date'] === date('Y-m-d') ? 'bg-primary text-white' : 'bg-light'; ?>">
                                    <strong><?php echo substr($day['day'], 0, 3); ?></strong><br>
                                    <small><?php echo $day['short_date']; ?></small>
                                </div>
                                <div class="card-body p-2">
                                    <?php if ($day['schedule']): ?>
                                        <div class="text-center">
                                            <div class="text-success mb-1">
                                                <i class="fas fa-clock me-1"></i>
                                                <small><strong><?php echo formatTime($day['schedule']['shift_start']); ?></strong></small>
                                            </div>
                                            <div class="text-muted mb-1">
                                                <small>to</small>
                                            </div>
                                            <div class="text-danger">
                                                <i class="fas fa-clock me-1"></i>
                                                <small><strong><?php echo formatTime($day['schedule']['shift_end']); ?></strong></small>
                                            </div>
                                            <hr class="my-2">
                                            <div class="text-info">
                                                <i class="fas fa-coffee me-1"></i>
                                                <small><?php echo $day['schedule']['break_duration']; ?> min break</small>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <div class="text-center text-muted">
                                            <i class="fas fa-times-circle"></i>
                                            <small>Off Day</small>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Upcoming Schedules -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-calendar-alt me-2"></i>Upcoming Schedules</h5>
            </div>
            <div class="card-body">
                <?php if (!empty($upcomingSchedules)): ?>
                    <!-- Desktop Table View (hidden on mobile) -->
                    <div class="d-none d-lg-block">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Day</th>
                                        <th>Shift Start</th>
                                        <th>Shift End</th>
                                        <th>Break Duration</th>
                                        <th>Total Hours</th>
                                        <th>Scheduled By</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($upcomingSchedules as $schedule): ?>
                                        <tr <?php echo $schedule['date'] === date('Y-m-d') ? 'class="table-primary"' : ''; ?>>
                                            <td>
                                                <?php echo formatDate($schedule['date']); ?>
                                                <?php if ($schedule['date'] === date('Y-m-d')): ?>
                                                    <span class="badge badge-primary ms-2">Today</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo date('l', strtotime($schedule['date'])); ?></td>
                                            <td>
                                                <span class="text-success">
                                                    <i class="fas fa-sign-in-alt me-1"></i>
                                                    <?php echo formatTime($schedule['shift_start']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="text-danger">
                                                    <i class="fas fa-sign-out-alt me-1"></i>
                                                    <?php echo formatTime($schedule['shift_end']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="text-info">
                                                    <i class="fas fa-coffee me-1"></i>
                                                    <?php echo $schedule['break_duration']; ?> minutes
                                                </span>
                                            </td>
                                            <td>
                                                <strong>
                                                    <?php 
                                                    $totalHours = calculateHours($schedule['shift_start'], $schedule['shift_end']);
                                                    $breakHours = $schedule['break_duration'] / 60;
                                                    $workHours = $totalHours - $breakHours;
                                                    echo number_format($workHours, 1);
                                                    ?> hours
                                                </strong>
                                            </td>
                                            <td>
                                                <small class="text-muted">
                                                    <?php echo $schedule['first_name'] . ' ' . $schedule['last_name']; ?>
                                                </small>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Mobile Card View (visible on mobile and tablet) -->
                    <div class="d-lg-none">
                        <?php foreach ($upcomingSchedules as $schedule): ?>
                            <div class="card mb-3 border-0 shadow-sm <?php echo $schedule['date'] === date('Y-m-d') ? 'border-primary' : ''; ?>">
                                <div class="card-body">
                                    <div class="row align-items-center mb-2">
                                        <div class="col">
                                            <h6 class="card-title mb-0 text-primary">
                                                <i class="fas fa-calendar-day me-2"></i>
                                                <?php echo formatDate($schedule['date']); ?>
                                            </h6>
                                            <small class="text-muted"><?php echo date('l', strtotime($schedule['date'])); ?></small>
                                        </div>
                                        <div class="col-auto">
                                            <?php if ($schedule['date'] === date('Y-m-d')): ?>
                                                <span class="badge badge-primary">Today</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    
                                    <div class="row text-center mb-3">
                                        <div class="col-6">
                                            <div class="p-3 bg-success bg-opacity-10 rounded">
                                                <i class="fas fa-sign-in-alt text-success fa-lg"></i>
                                                <div class="fw-bold text-success mt-1">
                                                    <?php echo formatTime($schedule['shift_start']); ?>
                                                </div>
                                                <small class="text-muted">Shift Start</small>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="p-3 bg-danger bg-opacity-10 rounded">
                                                <i class="fas fa-sign-out-alt text-danger fa-lg"></i>
                                                <div class="fw-bold text-danger mt-1">
                                                    <?php echo formatTime($schedule['shift_end']); ?>
                                                </div>
                                                <small class="text-muted">Shift End</small>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row text-center">
                                        <div class="col-4">
                                            <div class="p-2 bg-info bg-opacity-10 rounded">
                                                <i class="fas fa-coffee text-info"></i>
                                                <div class="fw-bold text-info small">
                                                    <?php echo $schedule['break_duration']; ?> min
                                                </div>
                                                <small class="text-muted">Break</small>
                                            </div>
                                        </div>
                                        <div class="col-4">
                                            <div class="p-2 bg-primary bg-opacity-10 rounded">
                                                <i class="fas fa-clock text-primary"></i>
                                                <div class="fw-bold text-primary small">
                                                    <?php 
                                                    $totalHours = calculateHours($schedule['shift_start'], $schedule['shift_end']);
                                                    $breakHours = $schedule['break_duration'] / 60;
                                                    $workHours = $totalHours - $breakHours;
                                                    echo number_format($workHours, 1);
                                                    ?>h
                                                </div>
                                                <small class="text-muted">Total</small>
                                            </div>
                                        </div>
                                        <div class="col-4">
                                            <div class="p-2 bg-secondary bg-opacity-10 rounded">
                                                <i class="fas fa-user-tie text-secondary"></i>
                                                <div class="fw-bold text-secondary small">
                                                    <?php echo substr($schedule['first_name'], 0, 1) . substr($schedule['last_name'], 0, 1); ?>
                                                </div>
                                                <small class="text-muted">Manager</small>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="mt-2 text-center">
                                        <small class="text-muted">
                                            Scheduled by <?php echo $schedule['first_name'] . ' ' . $schedule['last_name']; ?>
                                        </small>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center text-muted py-5">
                        <i class="fas fa-calendar-times fa-3x mb-3"></i>
                        <h5>No Upcoming Schedules</h5>
                        <p>Your manager hasn't assigned any schedules yet.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Schedule Summary -->
        <div class="row mt-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0"><i class="fas fa-chart-pie me-2"></i>This Week Summary</h6>
                    </div>
                    <div class="card-body">
                        <?php
                        $weekWorkDays = count(array_filter($weekSchedule));
                        $weekTotalHours = 0;
                        foreach ($weekSchedule as $schedule) {
                            $hours = calculateHours($schedule['shift_start'], $schedule['shift_end']);
                            $breakHours = $schedule['break_duration'] / 60;
                            $weekTotalHours += ($hours - $breakHours);
                        }
                        ?>
                        <div class="row text-center">
                            <div class="col-6">
                                <h4 class="text-primary"><?php echo $weekWorkDays; ?></h4>
                                <small class="text-muted">Work Days</small>
                            </div>
                            <div class="col-6">
                                <h4 class="text-success"><?php echo number_format($weekTotalHours, 1); ?></h4>
                                <small class="text-muted">Total Hours</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0"><i class="fas fa-info-circle me-2"></i>Schedule Information</h6>
                    </div>
                    <div class="card-body">
                        <ul class="list-unstyled mb-0">
                            <li class="mb-2">
                                <i class="fas fa-user-tie text-primary me-2"></i>
                                <strong>Employee:</strong> <?php echo $_SESSION['first_name'] . ' ' . $_SESSION['last_name']; ?>
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-id-badge text-info me-2"></i>
                                <strong>Employee ID:</strong> <?php echo $_SESSION['employee_id']; ?>
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-building text-warning me-2"></i>
                                <strong>Department:</strong> <?php echo $_SESSION['department']; ?>
                            </li>
                            <li>
                                <i class="fas fa-calendar text-success me-2"></i>
                                <strong>Total Scheduled Days:</strong> <?php echo count($upcomingSchedules); ?>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/app.js"></script>
</body>
</html>
