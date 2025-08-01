<?php
require_once '../config/config.php';
requireLogin();

$pdo = getDBConnection();
$employeeId = $_SESSION['employee_id'];

// Handle time tracking and absence request actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $today = date('Y-m-d');
    $currentTime = date('H:i:s');
    
    try {
        if ($action === 'request_absence') {
            // Handle absence request
            $absenceDate = $_POST['absence_date'] ?? '';
            $absenceType = $_POST['absence_type'] ?? '';
            $reason = $_POST['reason'] ?? '';
            
            // Validate inputs
            if (empty($absenceDate) || empty($absenceType)) {
                showAlert('Please fill in all required fields.', 'danger');
            } elseif (strtotime($absenceDate) < strtotime($today)) {
                showAlert('Cannot request absence for past dates.', 'danger');
            } else {
                // Check if absence already exists for this date
                $stmt = $pdo->prepare("SELECT id FROM absences WHERE employee_id = ? AND absence_date = ?");
                $stmt->execute([$employeeId, $absenceDate]);
                
                if ($stmt->fetch()) {
                    showAlert('Absence request already exists for this date.', 'warning');
                } else {
                    // Insert absence request
                    $stmt = $pdo->prepare("
                        INSERT INTO absences (employee_id, absence_date, absence_type, reason, status) 
                        VALUES (?, ?, ?, ?, 'pending')
                    ");
                    $stmt->execute([$employeeId, $absenceDate, $absenceType, $reason]);
                    showAlert('Absence request submitted successfully! Awaiting manager approval.', 'success');
                }
            }
            
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit();
        }
        
        // Get or create today's record
        $stmt = $pdo->prepare("SELECT * FROM time_records WHERE employee_id = ? AND date = ?");
        $stmt->execute([$employeeId, $today]);
        $todayRecord = $stmt->fetch();
        
        if (!$todayRecord) {
            $stmt = $pdo->prepare("INSERT INTO time_records (employee_id, date) VALUES (?, ?)");
            $stmt->execute([$employeeId, $today]);
            
            $stmt = $pdo->prepare("SELECT * FROM time_records WHERE employee_id = ? AND date = ?");
            $stmt->execute([$employeeId, $today]);
            $todayRecord = $stmt->fetch();
        }
        
        switch ($action) {
            case 'time_in':
                if (!$todayRecord['time_in']) {
                    $stmt = $pdo->prepare("UPDATE time_records SET time_in = ? WHERE id = ?");
                    $stmt->execute([$currentTime, $todayRecord['id']]);
                    showAlert('Successfully clocked in!', 'success');
                } else {
                    showAlert('You have already clocked in today.', 'warning');
                }
                break;
                
            case 'time_out':
                if ($todayRecord['time_in'] && !$todayRecord['time_out']) {
                    $totalHours = calculateHours($todayRecord['time_in'], $currentTime);
                    $breakTime = 0;
                    if ($todayRecord['break_start'] && $todayRecord['break_end']) {
                        $breakTime = calculateHours($todayRecord['break_start'], $todayRecord['break_end']);
                    }
                    $totalHours -= $breakTime;
                    
                    // Calculate overtime (over 8 hours)
                    $overtimeHours = max(0, $totalHours - 8);
                    
                    $stmt = $pdo->prepare("UPDATE time_records SET time_out = ?, total_hours = ?, overtime_hours = ? WHERE id = ?");
                    $stmt->execute([$currentTime, $totalHours, $overtimeHours, $todayRecord['id']]);
                    showAlert('Successfully clocked out!', 'success');
                } else {
                    showAlert('You need to clock in first or you have already clocked out.', 'warning');
                }
                break;
                
            case 'break_start':
                if ($todayRecord['time_in'] && !$todayRecord['break_start']) {
                    $stmt = $pdo->prepare("UPDATE time_records SET break_start = ? WHERE id = ?");
                    $stmt->execute([$currentTime, $todayRecord['id']]);
                    showAlert('Break started!', 'info');
                } else {
                    showAlert('You need to clock in first or break already started.', 'warning');
                }
                break;
                
            case 'break_end':
                if ($todayRecord['break_start'] && !$todayRecord['break_end']) {
                    $stmt = $pdo->prepare("UPDATE time_records SET break_end = ? WHERE id = ?");
                    $stmt->execute([$currentTime, $todayRecord['id']]);
                    showAlert('Break ended!', 'info');
                } else {
                    showAlert('You need to start break first or break already ended.', 'warning');
                }
                break;
        }
        
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit();
        
    } catch (PDOException $e) {
        showAlert('Database error. Please try again.', 'danger');
    }
}

// Get today's record
$stmt = $pdo->prepare("SELECT * FROM time_records WHERE employee_id = ? AND date = ?");
$stmt->execute([$employeeId, date('Y-m-d')]);
$todayRecord = $stmt->fetch();

// Get recent time records
$stmt = $pdo->prepare("
    SELECT * FROM time_records 
    WHERE employee_id = ? 
    ORDER BY date DESC 
    LIMIT 7
");
$stmt->execute([$employeeId]);
$recentRecords = $stmt->fetchAll();

// Get today's schedule
$stmt = $pdo->prepare("
    SELECT * FROM shift_schedules 
    WHERE employee_id = ? AND date = ?
");
$stmt->execute([$employeeId, date('Y-m-d')]);
$todaySchedule = $stmt->fetch();

// Get this week's total hours
$weekStart = date('Y-m-d', strtotime('monday this week'));
$stmt = $pdo->prepare("
    SELECT SUM(total_hours) as week_hours, SUM(overtime_hours) as week_overtime
    FROM time_records 
    WHERE employee_id = ? AND date >= ? AND status = 'approved'
");
$stmt->execute([$employeeId, $weekStart]);
$weekStats = $stmt->fetch();

// Get recent absence requests
$stmt = $pdo->prepare("
    SELECT * FROM absences 
    WHERE employee_id = ? 
    ORDER BY absence_date DESC, created_at DESC 
    LIMIT 10
");
$stmt->execute([$employeeId]);
$recentAbsences = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Dashboard - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        .absence-request-card {
            border-left: 4px solid #FF6600;
            box-shadow: 0 4px 15px rgba(255, 102, 0, 0.1);
        }
        
        .absence-type-badge {
            font-size: 0.8rem;
            padding: 0.3rem 0.6rem;
        }
        
        .absence-modal .modal-header {
            background: linear-gradient(135deg, #FF6600 0%, #E31837 100%);
            color: white;
        }
        
        .absence-modal .btn-primary {
            background: linear-gradient(135deg, #FF6600 0%, #E31837 100%);
            border: none;
            transition: all 0.3s ease;
        }
        
        .absence-modal .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(255, 102, 0, 0.4);
        }
    </style>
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
                        <a class="nav-link active" href="dashboard.php">
                            <i class="fas fa-tachometer-alt me-1"></i>Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="time-records.php">
                            <i class="fas fa-clock me-1"></i>Time Records
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="schedule.php">
                            <i class="fas fa-calendar me-1"></i>Schedule
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#" onclick="showAbsenceModal()">
                            <i class="fas fa-user-times me-1"></i>Request Absence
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
        
        <!-- Time Clock Section -->
        <div class="row mb-4">
            <div class="col-md-8 mx-auto">
                <div class="time-clock">
                    <div class="current-time" id="current-time"></div>
                    <div class="current-date" id="current-date"></div>
                    
                    <div class="clock-buttons">
                        <?php if (!$todayRecord || !$todayRecord['time_in']): ?>
                            <button type="button" class="clock-btn" onclick="generateQR('time_in')">
                                <i class="fas fa-qrcode me-2"></i>Generate Clock In QR
                            </button>
                        <?php elseif (!$todayRecord['time_out']): ?>
                            <?php if (!$todayRecord['break_start']): ?>
                                <button type="button" class="clock-btn" onclick="generateQR('break_start')">
                                    <i class="fas fa-qrcode me-2"></i>Generate Break Start QR
                                </button>
                            <?php elseif (!$todayRecord['break_end']): ?>
                                <button type="button" class="clock-btn" onclick="generateQR('break_end')">
                                    <i class="fas fa-qrcode me-2"></i>Generate Break End QR
                                </button>
                            <?php endif; ?>
                            
                            <button type="button" class="clock-btn" onclick="generateQR('time_out')">
                                <i class="fas fa-qrcode me-2"></i>Generate Clock Out QR
                            </button>
                        <?php else: ?>
                            <div class="text-white">
                                <i class="fas fa-check-circle me-2"></i>
                                You have completed your shift for today!
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($weekStats['week_hours'] ?? 0, 1); ?></div>
                    <div class="stat-label">Hours This Week</div>
                </div>
            </div>
            
            <div class="col-md-3 mb-3">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-plus-circle"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($weekStats['week_overtime'] ?? 0, 1); ?></div>
                    <div class="stat-label">Overtime Hours</div>
                </div>
            </div>
            
            <div class="col-md-3 mb-3">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <div class="stat-number"><?php echo count($recentRecords); ?></div>
                    <div class="stat-label">Days Worked</div>
                </div>
            </div>
            
            <div class="col-md-3 mb-3">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-user-check"></i>
                    </div>
                    <div class="stat-number">
                        <?php 
                        $approvedCount = array_filter($recentRecords, function($r) { return $r['status'] === 'approved'; });
                        echo count($approvedCount);
                        ?>
                    </div>
                    <div class="stat-label">Approved Records</div>
                </div>
            </div>
        </div>

        <!-- Today's Info -->
        <div class="row">
            <!-- Today's Schedule -->
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-calendar me-2"></i>Today's Schedule</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($todaySchedule): ?>
                            <div class="row">
                                <div class="col-6">
                                    <strong>Shift Start:</strong><br>
                                    <span class="text-primary"><?php echo formatTime($todaySchedule['shift_start']); ?></span>
                                </div>
                                <div class="col-6">
                                    <strong>Shift End:</strong><br>
                                    <span class="text-primary"><?php echo formatTime($todaySchedule['shift_end']); ?></span>
                                </div>
                            </div>
                            <hr>
                            <small class="text-muted">
                                Break Duration: <?php echo $todaySchedule['break_duration']; ?> minutes
                            </small>
                        <?php else: ?>
                            <div class="text-center text-muted">
                                <i class="fas fa-calendar-times fa-2x mb-2"></i>
                                <p>No schedule assigned for today</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Today's Record -->
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-clock me-2"></i>Today's Record</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($todayRecord): ?>
                            <div class="row">
                                <div class="col-6">
                                    <strong>Time In:</strong><br>
                                    <span class="text-success"><?php echo formatTime($todayRecord['time_in']); ?></span>
                                </div>
                                <div class="col-6">
                                    <strong>Time Out:</strong><br>
                                    <span class="text-danger"><?php echo formatTime($todayRecord['time_out']); ?></span>
                                </div>
                            </div>
                            <hr>
                            <div class="row">
                                <div class="col-6">
                                    <strong>Total Hours:</strong><br>
                                    <span class="text-info"><?php echo $todayRecord['total_hours'] ?? 0; ?> hrs</span>
                                </div>
                                <div class="col-6">
                                    <strong>Status:</strong><br>
                                    <span class="badge badge-<?php echo $todayRecord['status'] === 'approved' ? 'success' : ($todayRecord['status'] === 'rejected' ? 'danger' : 'warning'); ?>">
                                        <?php echo ucfirst($todayRecord['status']); ?>
                                    </span>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="text-center text-muted">
                                <i class="fas fa-clock fa-2x mb-2"></i>
                                <p>No time record for today</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Absence Requests -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card absence-request-card">
                    <div class="card-header d-flex justify-content-between align-items-center" style="background: linear-gradient(135deg, #FF6600 0%, #E31837 100%); color: white;">
                        <h5 class="mb-0"><i class="fas fa-user-times me-2"></i>Recent Absence Requests</h5>
                        <button type="button" class="btn btn-sm btn-outline-light" onclick="showAbsenceModal()">
                            <i class="fas fa-plus me-1"></i>Request Absence
                        </button>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($recentAbsences)): ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Type</th>
                                            <th>Reason</th>
                                            <th>Status</th>
                                            <th>Requested</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recentAbsences as $absence): ?>
                                            <tr>
                                                <td><?php echo formatDate($absence['absence_date']); ?></td>
                                                <td>
                                                    <span class="badge absence-type-badge bg-info"><?php echo ucfirst($absence['absence_type']); ?></span>
                                                </td>
                                                <td>
                                                    <?php if ($absence['reason']): ?>
                                                        <small><?php echo htmlspecialchars($absence['reason']); ?></small>
                                                    <?php else: ?>
                                                        <span class="text-muted">-</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <span class="badge badge-<?php 
                                                        echo $absence['status'] === 'approved' ? 'success' : 
                                                            ($absence['status'] === 'rejected' ? 'danger' : 'warning'); 
                                                    ?>">
                                                        <?php echo ucfirst($absence['status']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <small class="text-muted">
                                                        <?php echo date('M j, Y g:i A', strtotime($absence['created_at'])); ?>
                                                    </small>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center text-muted py-4">
                                <i class="fas fa-calendar-times fa-3x mb-3"></i>
                                <h6>No Absence Requests</h6>
                                <p class="mb-3">You haven't requested any absences yet.</p>
                                <button type="button" class="btn btn-primary" onclick="showAbsenceModal()">
                                    <i class="fas fa-plus me-2"></i>Request Absence
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Records -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-history me-2"></i>Recent Time Records</h5>
                    </div>
                    <div class="card-body">
                        <!-- Desktop Table View (hidden on mobile) -->
                        <div class="d-none d-lg-block">
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Time In</th>
                                            <th>Time Out</th>
                                            <th>Total Hours</th>
                                            <th>Overtime</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recentRecords as $record): ?>
                                            <tr>
                                                <td><?php echo formatDate($record['date']); ?></td>
                                                <td><?php echo formatTime($record['time_in']); ?></td>
                                                <td><?php echo formatTime($record['time_out']); ?></td>
                                                <td><?php echo $record['total_hours'] ?? 0; ?> hrs</td>
                                                <td><?php echo $record['overtime_hours'] ?? 0; ?> hrs</td>
                                                <td>
                                                    <span class="badge badge-<?php echo $record['status'] === 'approved' ? 'success' : ($record['status'] === 'rejected' ? 'danger' : 'warning'); ?>">
                                                        <?php echo ucfirst($record['status']); ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                        
                                        <?php if (empty($recentRecords)): ?>
                                            <tr>
                                                <td colspan="6" class="text-center text-muted">No time records found</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Mobile Card View (visible on mobile and tablet) -->
                        <div class="d-lg-none">
                            <?php if (!empty($recentRecords)): ?>
                                <?php foreach ($recentRecords as $record): ?>
                                    <div class="card mb-3 border-0 shadow-sm">
                                        <div class="card-body p-3">
                                            <div class="row align-items-center mb-2">
                                                <div class="col">
                                                    <h6 class="card-title mb-0 text-primary">
                                                        <i class="fas fa-calendar-day me-2"></i>
                                                        <?php echo formatDate($record['date']); ?>
                                                    </h6>
                                                </div>
                                                <div class="col-auto">
                                                    <span class="badge badge-<?php echo $record['status'] === 'approved' ? 'success' : ($record['status'] === 'rejected' ? 'danger' : 'warning'); ?>">
                                                        <?php echo ucfirst($record['status']); ?>
                                                    </span>
                                                </div>
                                            </div>
                                            
                                            <div class="row text-center">
                                                <div class="col-3">
                                                    <div class="p-2 bg-light rounded">
                                                        <i class="fas fa-sign-in-alt text-success"></i>
                                                        <div class="fw-bold text-success small">
                                                            <?php echo formatTime($record['time_in']); ?>
                                                        </div>
                                                        <small class="text-muted">In</small>
                                                    </div>
                                                </div>
                                                <div class="col-3">
                                                    <div class="p-2 bg-light rounded">
                                                        <i class="fas fa-sign-out-alt text-danger"></i>
                                                        <div class="fw-bold text-danger small">
                                                            <?php echo formatTime($record['time_out']); ?>
                                                        </div>
                                                        <small class="text-muted">Out</small>
                                                    </div>
                                                </div>
                                                <div class="col-3">
                                                    <div class="p-2 bg-primary bg-opacity-10 rounded">
                                                        <i class="fas fa-clock text-primary"></i>
                                                        <div class="fw-bold text-primary small">
                                                            <?php echo $record['total_hours'] ?? 0; ?>h
                                                        </div>
                                                        <small class="text-muted">Total</small>
                                                    </div>
                                                </div>
                                                <div class="col-3">
                                                    <div class="p-2 bg-warning bg-opacity-10 rounded">
                                                        <i class="fas fa-plus-circle text-warning"></i>
                                                        <div class="fw-bold text-warning small">
                                                            <?php echo $record['overtime_hours'] ?? 0; ?>h
                                                        </div>
                                                        <small class="text-muted">OT</small>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="text-center text-muted py-4">
                                    <i class="fas fa-clock fa-2x mb-3"></i>
                                    <h6>No Time Records Found</h6>
                                    <p class="mb-0">Start tracking your time to see records here.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- QR Code Modal -->
    <div class="modal fade" id="qrModal" tabindex="-1" aria-labelledby="qrModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="qrModalLabel">
                        <i class="fas fa-qrcode me-2"></i>QR Code for Manager Approval
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center">
                    <div id="qrCodeContainer">
                        <div class="spinner-border text-primary mb-3" role="status">
                            <span class="visually-hidden">Generating QR Code...</span>
                        </div>
                        <p>Generating QR Code...</p>
                    </div>
                    
                    <div id="qrCodeDisplay" style="display: none;">
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            Show this QR code to your manager for approval
                        </div>
                        
                        <div id="qrcode" class="mb-3"></div>
                        
                        <div class="row">
                            <div class="col-6">
                                <strong>Employee:</strong><br>
                                <span id="qrEmployeeName"><?php echo $_SESSION['first_name'] . ' ' . $_SESSION['last_name']; ?></span>
                            </div>
                            <div class="col-6">
                                <strong>Action:</strong><br>
                                <span id="qrAction" class="text-primary"></span>
                            </div>
                        </div>
                        
                        <div class="mt-3">
                            <small class="text-muted">
                                <i class="fas fa-clock me-1"></i>
                                Expires: <span id="qrExpiry"></span>
                            </small>
                        </div>
                        
                        <div class="mt-3">
                            <div id="qrCountdown" class="alert alert-warning">
                                <i class="fas fa-hourglass-half me-2"></i>
                                Time remaining: <span id="countdown">5:00</span>
                            </div>
                        </div>
                    </div>
                    
                    <div id="qrError" style="display: none;">
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <span id="qrErrorMessage">Failed to generate QR code. Please try again.</span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" onclick="refreshQR()" id="refreshQRBtn" style="display: none;">
                        <i class="fas fa-sync-alt me-2"></i>Regenerate QR
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Absence Request Modal -->
    <div class="modal fade absence-modal" id="absenceModal" tabindex="-1" aria-labelledby="absenceModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="absenceModalLabel">
                        <i class="fas fa-user-times me-2"></i>Request Absence
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            Submit an absence request for manager approval. You can only request absences for future dates.
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="absence_date" class="form-label">Absence Date <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="absence_date" name="absence_date" 
                                       min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="absence_type" class="form-label">Absence Type <span class="text-danger">*</span></label>
                                <select class="form-select" id="absence_type" name="absence_type" required>
                                    <option value="">Select Type</option>
                                    <option value="sick">Sick Leave</option>
                                    <option value="vacation">Vacation</option>
                                    <option value="personal">Personal</option>
                                    <option value="emergency">Emergency</option>
                                    <option value="unpaid">Unpaid Leave</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="reason" class="form-label">Reason</label>
                            <textarea class="form-control" id="reason" name="reason" rows="3" 
                                      placeholder="Please provide a reason for your absence request..."></textarea>
                            <div class="form-text">Optional: Provide additional details about your absence.</div>
                        </div>
                        
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <strong>Note:</strong> Your absence request will be sent to your manager for approval. 
                            You will be notified once it's processed.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="action" value="request_absence" class="btn btn-primary">
                            <i class="fas fa-paper-plane me-2"></i>Submit Request
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/app.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/qrcode@1.5.3/build/qrcode.min.js"></script>
    
    <script>
        let qrModal;
        let absenceModal;
        let countdownTimer;
        let currentAction = '';
        
        // Wait for all scripts to load
        document.addEventListener('DOMContentLoaded', function() {
            qrModal = new bootstrap.Modal(document.getElementById('qrModal'));
            absenceModal = new bootstrap.Modal(document.getElementById('absenceModal'));
            
            // Check if QRCode library is loaded
            if (typeof QRCode === 'undefined') {
                console.error('QRCode library not loaded, loading fallback...');
                // Load QRCode library as fallback
                const script = document.createElement('script');
                script.src = 'https://cdnjs.cloudflare.com/ajax/libs/qrious/4.0.2/qrious.min.js';
                script.onload = function() {
                    console.log('Fallback QR library loaded');
                };
                document.head.appendChild(script);
            }
        });
        
        function generateQR(action) {
            currentAction = action;
            const actionLabels = {
                'time_in': 'Clock In',
                'time_out': 'Clock Out', 
                'break_start': 'Start Break',
                'break_end': 'End Break'
            };
            
            // Show modal and reset state
            qrModal.show();
            document.getElementById('qrCodeContainer').style.display = 'block';
            document.getElementById('qrCodeDisplay').style.display = 'none';
            document.getElementById('qrError').style.display = 'none';
            document.getElementById('refreshQRBtn').style.display = 'none';
            
            // Clear any existing countdown
            if (countdownTimer) {
                clearInterval(countdownTimer);
            }
            
            // Generate QR code
            fetch('qr_handler.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=generate_qr&employee_id=<?php echo $_SESSION['employee_id']; ?>&time_action=${action}`
            })
            .then(response => {
                console.log('Response status:', response.status);
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                return response.text();
            })
            .then(text => {
                console.log('Raw response:', text);
                try {
                    const data = JSON.parse(text);
                    console.log('Parsed data:', data);
                    return data;
                } catch (e) {
                    console.error('JSON parse error:', e);
                    throw new Error('Invalid JSON response: ' + text);
                }
            })
            .then(data => {
                console.log('QR Response:', data);
                if (data.success) {
                    // Update modal content
                    document.getElementById('qrAction').textContent = actionLabels[action];
                    document.getElementById('qrExpiry').textContent = new Date(data.expires_at).toLocaleString();
                    
                    // Generate QR code with fallback
                    generateQRCode(data.qr_data);
                } else {
                    showQRError(data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showQRError('Network error occurred: ' + error.message);
            });
        }
        
        function generateQRCode(qrData) {
            const qrContainer = document.getElementById('qrcode');
            qrContainer.innerHTML = '';
            
            // Try primary QRCode library
            if (typeof QRCode !== 'undefined') {
                try {
                    QRCode.toCanvas(qrContainer, qrData, {
                        width: 256,
                        margin: 2,
                        color: {
                            dark: '#000000',
                            light: '#FFFFFF'
                        }
                    }, function (error) {
                        if (error) {
                            console.error('QRCode generation error:', error);
                            generateQRCodeFallback(qrData);
                        } else {
                            showQRSuccess();
                        }
                    });
                } catch (error) {
                    console.error('QRCode library error:', error);
                    generateQRCodeFallback(qrData);
                }
            } else {
                // Use fallback method
                generateQRCodeFallback(qrData);
            }
        }
        
        function generateQRCodeFallback(qrData) {
            const qrContainer = document.getElementById('qrcode');
            
            // Try QRious library if available
            if (typeof QRious !== 'undefined') {
                try {
                    const canvas = document.createElement('canvas');
                    const qr = new QRious({
                        element: canvas,
                        value: qrData,
                        size: 256,
                        background: 'white',
                        foreground: 'black'
                    });
                    qrContainer.appendChild(canvas);
                    showQRSuccess();
                    return;
                } catch (error) {
                    console.error('QRious library error:', error);
                }
            }
            
            // Final fallback: Use Google Charts API
            const qrSize = 256;
            const qrUrl = `https://api.qrserver.com/v1/create-qr-code/?size=${qrSize}x${qrSize}&data=${encodeURIComponent(qrData)}`;
            
            const img = document.createElement('img');
            img.src = qrUrl;
            img.alt = 'QR Code';
            img.style.width = qrSize + 'px';
            img.style.height = qrSize + 'px';
            img.onload = function() {
                showQRSuccess();
            };
            img.onerror = function() {
                showQRError('Failed to generate QR code. Please try again.');
            };
            
            qrContainer.appendChild(img);
        }
        
        function showQRSuccess() {
            // Show QR display
            document.getElementById('qrCodeContainer').style.display = 'none';
            document.getElementById('qrCodeDisplay').style.display = 'block';
            document.getElementById('refreshQRBtn').style.display = 'inline-block';
            
            // Start countdown
            startCountdown(300); // 5 minutes
        }
        
        function showQRError(message) {
            document.getElementById('qrCodeContainer').style.display = 'none';
            document.getElementById('qrCodeDisplay').style.display = 'none';
            document.getElementById('qrErrorMessage').textContent = message;
            document.getElementById('qrError').style.display = 'block';
            document.getElementById('refreshQRBtn').style.display = 'inline-block';
        }
        
        function refreshQR() {
            if (currentAction) {
                generateQR(currentAction);
            }
        }
        
        function startCountdown(seconds) {
            let remaining = seconds;
            const countdownElement = document.getElementById('countdown');
            
            countdownTimer = setInterval(() => {
                const minutes = Math.floor(remaining / 60);
                const secs = remaining % 60;
                countdownElement.textContent = `${minutes}:${secs.toString().padStart(2, '0')}`;
                
                if (remaining <= 0) {
                    clearInterval(countdownTimer);
                    showQRError('QR code has expired. Please generate a new one.');
                }
                
                remaining--;
            }, 1000);
        }
        
        // Show absence request modal
        function showAbsenceModal() {
            absenceModal.show();
            
            // Reset form
            document.getElementById('absence_date').value = '';
            document.getElementById('absence_type').value = '';
            document.getElementById('reason').value = '';
            
            // Set minimum date to tomorrow
            const tomorrow = new Date();
            tomorrow.setDate(tomorrow.getDate() + 1);
            document.getElementById('absence_date').min = tomorrow.toISOString().split('T')[0];
        }
        
        // Clean up timer when modal is closed
        document.getElementById('qrModal').addEventListener('hidden.bs.modal', function () {
            if (countdownTimer) {
                clearInterval(countdownTimer);
            }
        });
    </script>
</body>
</html>
