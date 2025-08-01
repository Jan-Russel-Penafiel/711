<?php
require_once '../config/config.php';
requireManager();

$pdo = getDBConnection();

// Handle record status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    if ($action === 'update_status') {
        $recordId = (int)$_POST['record_id'];
        $recordType = $_POST['record_type'];
        $status = $_POST['status'];
        $reason = $_POST['reason'] ?? '';
        
        try {
            if ($recordType === 'time_record') {
                $stmt = $pdo->prepare("UPDATE time_records SET status = ?, notes = ? WHERE id = ?");
                $stmt->execute([$status, $reason, $recordId]);
            } elseif ($recordType === 'overtime') {
                $stmt = $pdo->prepare("UPDATE overtime_records SET status = ?, approved_by = ? WHERE id = ?");
                $stmt->execute([$status, $_SESSION['employee_id'], $recordId]);
            } elseif ($recordType === 'absence') {
                $stmt = $pdo->prepare("UPDATE absences SET status = ?, approved_by = ? WHERE id = ?");
                $stmt->execute([$status, $_SESSION['employee_id'], $recordId]);
            }
            
            showAlert('Record ' . $status . ' successfully!', 'success');
        } catch (PDOException $e) {
            showAlert('Error updating record status.', 'danger');
        }
        
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit();
    }
}

// Get dashboard statistics
$stats = [];

// Total employees
$stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role = 'employee' AND status = 'active'");
$stmt->execute();
$stats['total_employees'] = $stmt->fetchColumn();

// Today's attendance
$stmt = $pdo->prepare("SELECT COUNT(*) FROM time_records WHERE date = CURDATE() AND time_in IS NOT NULL");
$stmt->execute();
$stats['todays_attendance'] = $stmt->fetchColumn();

// Pending approvals
$stmt = $pdo->prepare("
    SELECT 
        (SELECT COUNT(*) FROM time_records WHERE status = 'pending') +
        (SELECT COUNT(*) FROM overtime_records WHERE status = 'pending') +
        (SELECT COUNT(*) FROM absences WHERE status = 'pending') as total_pending
");
$stmt->execute();
$stats['pending_approvals'] = $stmt->fetchColumn();

// This week's total hours
$weekStart = date('Y-m-d', strtotime('monday this week'));
$stmt = $pdo->prepare("
    SELECT SUM(total_hours) FROM time_records 
    WHERE date >= ? AND status = 'approved'
");
$stmt->execute([$weekStart]);
$stats['week_hours'] = $stmt->fetchColumn() ?? 0;

// Get recent time records for approval
$stmt = $pdo->prepare("
    SELECT tr.*, u.first_name, u.last_name, u.department
    FROM time_records tr
    JOIN users u ON tr.employee_id = u.employee_id
    WHERE tr.status = 'pending'
    ORDER BY tr.date DESC, tr.created_at DESC
    LIMIT 10
");
$stmt->execute();
$pendingTimeRecords = $stmt->fetchAll();

// Get today's attendance
$stmt = $pdo->prepare("
    SELECT tr.*, u.first_name, u.last_name, u.department
    FROM time_records tr
    JOIN users u ON tr.employee_id = u.employee_id
    WHERE tr.date = CURDATE()
    ORDER BY tr.time_in DESC
");
$stmt->execute();
$todaysAttendance = $stmt->fetchAll();

// Get pending overtime records
$stmt = $pdo->prepare("
    SELECT ot.*, u.first_name, u.last_name, u.department
    FROM overtime_records ot
    JOIN users u ON ot.employee_id = u.employee_id
    WHERE ot.status = 'pending'
    ORDER BY ot.date DESC
    LIMIT 5
");
$stmt->execute();
$pendingOvertime = $stmt->fetchAll();

// Get pending absences
$stmt = $pdo->prepare("
    SELECT a.*, u.first_name, u.last_name, u.department
    FROM absences a
    JOIN users u ON a.employee_id = u.employee_id
    WHERE a.status = 'pending'
    ORDER BY a.absence_date DESC
    LIMIT 5
");
$stmt->execute();
$pendingAbsences = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manager Dashboard - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        :root {
            --seven-eleven-orange: #FF6600;
            --seven-eleven-green: #00A651;
            --seven-eleven-red: #E31837;
            --seven-eleven-dark: #1a1a1a;
        }
        
        .qr-scan-area {
            border: 3px dashed var(--seven-eleven-orange);
            border-radius: 20px;
            padding: 25px;
            background: linear-gradient(135deg, #fff 0%, #f8f9fa 100%);
            box-shadow: 0 8px 25px rgba(255, 102, 0, 0.1);
            position: relative;
            overflow: hidden;
        }
        
        .qr-scan-area::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--seven-eleven-orange) 0%, var(--seven-eleven-green) 100%);
        }
        
        .qr-scan-preview {
            background: white;
            border-radius: 15px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.1);
            border: 2px solid var(--seven-eleven-orange);
            position: relative;
            overflow: hidden;
        }
        
        #qr-reader {
            border-radius: 13px;
            overflow: hidden;
        }
        
        #qr-placeholder {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border: 2px dashed var(--seven-eleven-orange);
            border-radius: 13px;
            margin: 2px;
        }
        
        .seven-eleven-btn {
            background: linear-gradient(135deg, var(--seven-eleven-orange) 0%, var(--seven-eleven-red) 100%);
            border: none;
            color: white;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(255, 102, 0, 0.3);
        }
        
        .seven-eleven-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(255, 102, 0, 0.4);
            color: white;
        }
        
        .seven-eleven-btn-success {
            background: linear-gradient(135deg, var(--seven-eleven-green) 0%, #228B22 100%);
            box-shadow: 0 4px 15px rgba(0, 166, 81, 0.3);
        }
        
        .seven-eleven-btn-success:hover {
            box-shadow: 0 6px 20px rgba(0, 166, 81, 0.4);
        }
        
        .qr-scanner-title {
            color: var(--seven-eleven-orange);
            font-weight: 700;
            text-shadow: 0 2px 4px rgba(255, 102, 0, 0.1);
        }
        
        .qr-icon-animation {
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
        
        .qr-scan-result-card {
            background: linear-gradient(135deg, var(--seven-eleven-orange) 0%, var(--seven-eleven-red) 100%);
            color: white;
            border-radius: 20px;
            padding: 25px;
            box-shadow: 0 10px 30px rgba(255, 102, 0, 0.3);
            border: 3px solid white;
        }
        
        .qr-status-card {
            border-left: 4px solid var(--seven-eleven-orange);
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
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
                        <a class="nav-link active" href="dashboard.php">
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
                            <?php if ($stats['pending_approvals'] > 0): ?>
                                <span class="badge bg-warning text-dark"><?php echo $stats['pending_approvals']; ?></span>
                            <?php endif; ?>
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
        
        <!-- Stats Cards -->
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-number"><?php echo $stats['total_employees']; ?></div>
                    <div class="stat-label">Total Employees</div>
                </div>
            </div>
            
            <div class="col-md-3 mb-3">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-user-check"></i>
                    </div>
                    <div class="stat-number"><?php echo $stats['todays_attendance']; ?></div>
                    <div class="stat-label">Today's Attendance</div>
                </div>
            </div>
            
            <div class="col-md-3 mb-3">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($stats['week_hours'], 1); ?></div>
                    <div class="stat-label">Week Hours</div>
                </div>
            </div>
            
            <div class="col-md-3 mb-3">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-exclamation-circle"></i>
                    </div>
                    <div class="stat-number"><?php echo $stats['pending_approvals']; ?></div>
                    <div class="stat-label">Pending Approvals</div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Today's Attendance -->
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-calendar-day me-2"></i>Today's Attendance</h5>
                    </div>
                    <div class="card-body" style="max-height: 400px; overflow-y: auto;">
                        <?php if (!empty($todaysAttendance)): ?>
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Employee</th>
                                            <th>Time In</th>
                                            <th>Time Out</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($todaysAttendance as $record): ?>
                                            <tr>
                                                <td>
                                                    <strong><?php echo $record['first_name'] . ' ' . $record['last_name']; ?></strong><br>
                                                    <small class="text-muted"><?php echo $record['employee_id']; ?></small>
                                                </td>
                                                <td>
                                                    <?php if ($record['time_in']): ?>
                                                        <span class="text-success"><?php echo formatTime($record['time_in']); ?></span>
                                                    <?php else: ?>
                                                        <span class="text-muted">-</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($record['time_out']): ?>
                                                        <span class="text-danger"><?php echo formatTime($record['time_out']); ?></span>
                                                    <?php else: ?>
                                                        <span class="text-warning">Working</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <span class="badge badge-<?php echo $record['status'] === 'approved' ? 'success' : ($record['status'] === 'rejected' ? 'danger' : 'warning'); ?>">
                                                        <?php echo ucfirst($record['status']); ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center text-muted py-3">
                                <i class="fas fa-user-times fa-2x mb-2"></i>
                                <p>No attendance records for today</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Pending Approvals -->
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-clock me-2"></i>Pending Time Record Approvals
                            <?php if (!empty($pendingTimeRecords)): ?>
                                <span class="badge bg-warning text-dark"><?php echo count($pendingTimeRecords); ?></span>
                            <?php endif; ?>
                        </h5>
                    </div>
                    <div class="card-body" style="max-height: 400px; overflow-y: auto;">
                        <?php if (!empty($pendingTimeRecords)): ?>
                            <?php foreach ($pendingTimeRecords as $record): ?>
                                <div class="border rounded p-3 mb-3">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <strong><?php echo $record['first_name'] . ' ' . $record['last_name']; ?></strong>
                                            <span class="badge bg-secondary ms-2"><?php echo $record['department']; ?></span>
                                            <br>
                                            <small class="text-muted"><?php echo formatDate($record['date']); ?></small>
                                            <br>
                                            <small>
                                                In: <?php echo formatTime($record['time_in']); ?> | 
                                                Out: <?php echo formatTime($record['time_out']); ?> | 
                                                Hours: <?php echo $record['total_hours']; ?>
                                            </small>
                                        </div>
                                        <div class="btn-group-vertical btn-group-sm">
                                            <button type="button" class="btn btn-success btn-sm" onclick="approveRecord(<?php echo $record['id']; ?>, 'time_record')">
                                                <i class="fas fa-check"></i>
                                            </button>
                                            <button type="button" class="btn btn-danger btn-sm" onclick="rejectRecord(<?php echo $record['id']; ?>, 'time_record')">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            
                            <div class="text-center">
                                <a href="approvals.php" class="btn btn-primary btn-sm">
                                    View All Pending Approvals
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="text-center text-muted py-3">
                                <i class="fas fa-check-circle fa-2x mb-2"></i>
                                <p>No pending time records</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-bolt me-2"></i>Quick Actions</h5>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-md-3 mb-3">
                                <a href="schedules.php" class="btn btn-primary btn-lg w-100">
                                    <i class="fas fa-calendar-plus fa-2x mb-2"></i><br>
                                    Create Schedule
                                </a>
                            </div>
                            <div class="col-md-3 mb-3">
                                <button type="button" class="btn btn-success btn-lg w-100" data-bs-toggle="modal" data-bs-target="#qrScannerModal">
                                    <i class="fas fa-qrcode fa-2x mb-2"></i><br>
                                    QR Scanner
                                </button>
                            </div>
                            <div class="col-md-3 mb-3">
                                <a href="approvals.php" class="btn btn-warning btn-lg w-100">
                                    <i class="fas fa-clipboard-check fa-2x mb-2"></i><br>
                                    Review Approvals
                                </a>
                            </div>
                            <div class="col-md-3 mb-3">
                                <a href="reports.php" class="btn btn-info btn-lg w-100">
                                    <i class="fas fa-chart-line fa-2x mb-2"></i><br>
                                    View Reports
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- QR Scanner Modal -->
    <div class="modal fade" id="qrScannerModal" tabindex="-1" aria-labelledby="qrScannerModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header" style="background: linear-gradient(135deg, var(--seven-eleven-orange) 0%, var(--seven-eleven-red) 100%); color: white; border: none;">
                    <h5 class="modal-title qr-scanner-title" id="qrScannerModalLabel" style="color: white;">
                        <i class="fas fa-qrcode me-2 qr-icon-animation"></i>7-Eleven Employee QR Code Scanner
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <!-- Camera Section -->
                        <div class="col-md-8">
                            <div class="qr-scan-area">
                                <div class="text-center">
                                    <div class="qr-scan-preview">
                                        <div id="qr-reader" style="width: 100%; height: 300px; display: none;"></div>
                                        <div id="qr-placeholder" style="height: 300px; display: flex; align-items: center; justify-content: center;">
                                            <div class="text-center">
                                                <i class="fas fa-camera fa-4x mb-3 qr-icon-animation" style="color: var(--seven-eleven-orange);"></i>
                                                <h5 class="qr-scanner-title">Ready to Scan</h5>
                                                <p class="text-muted">Click "Start Camera" to begin scanning QR codes</p>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="mt-3">
                                        <button type="button" class="btn seven-eleven-btn me-2" id="start-camera-btn" onclick="startQRCamera()">
                                            <i class="fas fa-camera me-2"></i>Start Camera
                                        </button>
                                        <button type="button" class="btn btn-danger" id="stop-camera-btn" onclick="stopQRCamera()" style="display: none;">
                                            <i class="fas fa-stop me-2"></i>Stop Camera
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Info and Status Section -->
                        <div class="col-md-4">
                            <!-- Instructions -->
                            <div class="card mb-3 qr-status-card">
                                <div class="card-header" style="background: linear-gradient(135deg, var(--seven-eleven-green) 0%, #228B22 100%); color: white;">
                                    <h6 class="mb-0"><i class="fas fa-info-circle me-2"></i>Instructions</h6>
                                </div>
                                <div class="card-body">
                                    <ol class="small mb-0">
                                        <li><i class="fas fa-check me-2" style="color: var(--seven-eleven-green);"></i>Click "Start Camera"</li>
                                        <li><i class="fas fa-check me-2" style="color: var(--seven-eleven-green);"></i>Ask employee to show QR code</li>
                                        <li><i class="fas fa-check me-2" style="color: var(--seven-eleven-green);"></i>Position QR in camera frame</li>
                                        <li><i class="fas fa-check me-2" style="color: var(--seven-eleven-green);"></i>Review and approve/reject</li>
                                    </ol>
                                </div>
                            </div>
                            
                            <!-- Status -->
                            <div class="card qr-status-card">
                                <div class="card-header" style="background: linear-gradient(135deg, var(--seven-eleven-orange) 0%, var(--seven-eleven-red) 100%); color: white;">
                                    <h6 class="mb-0"><i class="fas fa-eye me-2"></i>Scanner Status</h6>
                                </div>
                                <div class="card-body">
                                    <div id="qr-scan-status">
                                        <div class="alert alert-info small mb-0">
                                            <i class="fas fa-clock me-2"></i>Ready to scan QR codes...
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Scanned Employee Info -->
                    <div id="employee-scan-info" style="display: none;" class="mt-4">
                        <div class="qr-scan-result-card">
                            <h6 class="mb-3"><i class="fas fa-user me-2"></i>Scanned Employee Information</h6>
                            <div class="row align-items-center">
                                <div class="col-md-8">
                                    <h5 class="mb-1">
                                        <i class="fas fa-user me-2"></i><span id="scan-employee-name"></span>
                                    </h5>
                                    <p class="mb-2">
                                        <i class="fas fa-id-badge me-2"></i>
                                        ID: <span id="scan-employee-id"></span>
                                    </p>
                                    <p class="mb-2">
                                        <i class="fas fa-clock me-2"></i>
                                        Action: <strong id="scan-employee-action"></strong>
                                    </p>
                                    <small>
                                        <i class="fas fa-calendar me-1"></i>
                                        Scanned: <span id="scan-time"></span>
                                    </small>
                                </div>
                                <div class="col-md-4 text-end">
                                    <button type="button" class="btn seven-eleven-btn-success btn-lg me-2" onclick="approveQRAction()">
                                        <i class="fas fa-check me-2"></i>Approve
                                    </button>
                                    <button type="button" class="btn btn-outline-light btn-lg" onclick="rejectQRAction()">
                                        <i class="fas fa-times me-2"></i>Reject
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
    <script src="../assets/js/app.js"></script>
    
    <script>
        let html5QrcodeScanner;
        let scannedQRData = null;
        
        function startQRCamera() {
            document.getElementById('qr-placeholder').style.display = 'none';
            document.getElementById('qr-reader').style.display = 'block';
            document.getElementById('start-camera-btn').style.display = 'none';
            document.getElementById('stop-camera-btn').style.display = 'inline-block';
            document.getElementById('employee-scan-info').style.display = 'none';
            
            html5QrcodeScanner = new Html5Qrcode("qr-reader");
            
            html5QrcodeScanner.start(
                { facingMode: "environment" },
                {
                    fps: 10,
                    qrbox: { width: 250, height: 250 }
                },
                onQRScanSuccess,
                onQRScanFailure
            ).catch(err => {
                console.error('Unable to start scanner:', err);
                updateQRScanStatus('danger', 'Failed to start camera. Please check permissions.');
                stopQRCamera();
            });
            
            updateQRScanStatus('info', 'Camera active. Point to QR code to scan...');
        }
        
        function stopQRCamera() {
            if (html5QrcodeScanner) {
                html5QrcodeScanner.stop().then(() => {
                    resetQRUI();
                }).catch(err => {
                    console.error('Error stopping camera:', err);
                });
            }
        }
        
        function resetQRUI() {
            document.getElementById('qr-reader').style.display = 'none';
            document.getElementById('qr-placeholder').style.display = 'flex';
            document.getElementById('start-camera-btn').style.display = 'inline-block';
            document.getElementById('stop-camera-btn').style.display = 'none';
            document.getElementById('employee-scan-info').style.display = 'none';
            updateQRScanStatus('info', 'Ready to scan QR codes...');
        }
        
        function onQRScanSuccess(decodedText, decodedResult) {
            try {
                scannedQRData = JSON.parse(decodedText);
                
                if (!scannedQRData.token || !scannedQRData.employee_id || !scannedQRData.action) {
                    throw new Error('Invalid QR code format');
                }
                
                const expiresAt = new Date(scannedQRData.expires_at);
                const now = new Date();
                if (expiresAt <= now) {
                    throw new Error('QR code has expired');
                }
                
                // Fetch employee info and display
                fetchQREmployeeInfo(scannedQRData.employee_id, scannedQRData.action);
                
                stopQRCamera();
                
            } catch (error) {
                console.error('QR Scan Error:', error);
                updateQRScanStatus('danger', 'Invalid or expired QR code. Please try again.');
                scannedQRData = null;
            }
        }
        
        function onQRScanFailure(error) {
            // Handle scan failure silently
        }
        
        function fetchQREmployeeInfo(employeeId, action) {
            fetch('../employee/qr_handler.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=get_employee_info&employee_id=${employeeId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    displayQREmployeeInfo(data.employee, action);
                } else {
                    updateQRScanStatus('warning', 'Employee information not found');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                updateQRScanStatus('danger', 'Error fetching employee information');
            });
        }
        
        function displayQREmployeeInfo(employee, action) {
            document.getElementById('scan-employee-name').textContent = `${employee.first_name} ${employee.last_name}`;
            document.getElementById('scan-employee-id').textContent = employee.employee_id;
            document.getElementById('scan-employee-action').textContent = formatQRAction(action);
            document.getElementById('scan-time').textContent = new Date().toLocaleString();
            document.getElementById('employee-scan-info').style.display = 'block';
            
            updateQRScanStatus('success', `QR code scanned! Employee: ${employee.first_name} ${employee.last_name}`);
        }
        
        function approveQRAction() {
            processQRAction('approve');
        }
        
        function rejectQRAction() {
            processQRAction('reject');
        }
        
        function processQRAction(decision) {
            if (!scannedQRData) {
                alert('No QR code data available');
                return;
            }
            
            updateQRScanStatus('info', 'Processing action...');
            
            fetch('../employee/qr_handler.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=scan_qr&qr_data=${encodeURIComponent(JSON.stringify(scannedQRData))}&manager_id=<?php echo $_SESSION['employee_id']; ?>&decision=${decision}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    updateQRScanStatus('success', data.message);
                    document.getElementById('employee-scan-info').style.display = 'none';
                    scannedQRData = null;
                    
                    // Refresh page after 3 seconds to update dashboard
                    setTimeout(() => {
                        location.reload();
                    }, 3000);
                } else {
                    updateQRScanStatus('danger', data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                updateQRScanStatus('danger', 'Network error occurred. Please try again.');
            });
        }
        
        function updateQRScanStatus(type, message) {
            const statusDiv = document.getElementById('qr-scan-status');
            statusDiv.innerHTML = `
                <div class="alert alert-${type} small mb-0">
                    <i class="fas fa-${getQRIconForType(type)} me-2"></i>${message}
                </div>
            `;
        }
        
        function getQRIconForType(type) {
            const icons = {
                'success': 'check-circle',
                'danger': 'exclamation-triangle',
                'warning': 'exclamation-circle',
                'info': 'info-circle'
            };
            return icons[type] || 'info-circle';
        }
        
        function formatQRAction(action) {
            const actionLabels = {
                'time_in': 'Clock In',
                'time_out': 'Clock Out',
                'break_start': 'Start Break',
                'break_end': 'End Break'
            };
            return actionLabels[action] || action;
        }
        
        // Clean up camera when modal is closed
        document.getElementById('qrScannerModal').addEventListener('hidden.bs.modal', function () {
            if (html5QrcodeScanner) {
                html5QrcodeScanner.stop().catch(err => console.error('Error stopping camera:', err));
            }
            resetQRUI();
        });
        
        // Clean up camera when page is unloaded
        window.addEventListener('beforeunload', function() {
            if (html5QrcodeScanner) {
                html5QrcodeScanner.stop();
            }
        });
    </script>
</body>
</html>
