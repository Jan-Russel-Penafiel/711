<?php
require_once '../config/config.php';
requireManager();

$pdo = getDBConnection();

// Handle status updates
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

// Get pending time records
$stmt = $pdo->prepare("
    SELECT tr.*, u.first_name, u.last_name, u.department, u.employee_id
    FROM time_records tr
    JOIN users u ON tr.employee_id = u.employee_id
    WHERE tr.status = 'pending'
    ORDER BY tr.date DESC, tr.created_at DESC
");
$stmt->execute();
$pendingTimeRecords = $stmt->fetchAll();

// Get pending overtime records
$stmt = $pdo->prepare("
    SELECT ot.*, u.first_name, u.last_name, u.department, u.employee_id
    FROM overtime_records ot
    JOIN users u ON ot.employee_id = u.employee_id
    WHERE ot.status = 'pending'
    ORDER BY ot.date DESC
");
$stmt->execute();
$pendingOvertime = $stmt->fetchAll();

// Get pending absences
$stmt = $pdo->prepare("
    SELECT a.*, u.first_name, u.last_name, u.department, u.employee_id
    FROM absences a
    JOIN users u ON a.employee_id = u.employee_id
    WHERE a.status = 'pending'
    ORDER BY a.absence_date DESC
");
$stmt->execute();
$pendingAbsences = $stmt->fetchAll();

// Get recent approved/rejected records for reference
$stmt = $pdo->prepare("
    SELECT tr.*, u.first_name, u.last_name, u.department
    FROM time_records tr
    JOIN users u ON tr.employee_id = u.employee_id
    WHERE tr.status IN ('approved', 'rejected') AND tr.updated_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    ORDER BY tr.updated_at DESC
    LIMIT 10
");
$stmt->execute();
$recentlyProcessed = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Approvals - <?php echo APP_NAME; ?></title>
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
        
        .scan-area {
            border: 3px dashed var(--seven-eleven-orange);
            border-radius: 20px;
            padding: 25px;
            background: linear-gradient(135deg, #fff 0%, #f8f9fa 100%);
            box-shadow: 0 8px 25px rgba(255, 102, 0, 0.1);
            position: relative;
            overflow: hidden;
        }
        
        .scan-area::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--seven-eleven-orange) 0%, var(--seven-eleven-green) 100%);
        }
        
        .scan-preview {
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
        
        .scanner-title {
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
        
        .scan-result-card {
            background: linear-gradient(135deg, var(--seven-eleven-orange) 0%, var(--seven-eleven-red) 100%);
            color: white;
            border-radius: 20px;
            padding: 25px;
            box-shadow: 0 10px 30px rgba(255, 102, 0, 0.3);
            border: 3px solid white;
        }
        
        .status-card {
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
                        <a class="nav-link active" href="approvals.php">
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
        
        <!-- QR Scanner Section -->
        <div class="row mb-4">
            <div class="col-md-12">
                <div class="card scan-area">
                    <div class="card-header" style="background: linear-gradient(135deg, var(--seven-eleven-orange) 0%, var(--seven-eleven-red) 100%); color: white; border: none;">
                        <h5 class="mb-0 scanner-title" style="color: white;">
                            <i class="fas fa-qrcode me-2 qr-icon-animation"></i>7-Eleven QR Code Scanner for Employee Approvals
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="text-center">
                                    <div class="scan-preview">
                                        <div id="qr-reader" style="width: 100%; height: 300px; display: none;"></div>
                                        <div id="qr-placeholder" style="height: 300px; display: flex; align-items: center; justify-content: center;">
                                            <div class="text-center">
                                                <i class="fas fa-camera fa-4x mb-3 qr-icon-animation" style="color: var(--seven-eleven-orange);"></i>
                                                <h5 class="scanner-title">Ready to Scan</h5>
                                                <p class="text-muted">Click "Start Camera" to begin scanning QR codes</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="mt-3 text-center">
                                    <button type="button" class="btn seven-eleven-btn" id="start-camera-btn" onclick="startCamera()">
                                        <i class="fas fa-camera me-2"></i>Start Camera
                                    </button>
                                    <button type="button" class="btn btn-danger" id="stop-camera-btn" onclick="stopCamera()" style="display: none;">
                                        <i class="fas fa-stop me-2"></i>Stop Camera
                                    </button>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="scan-info">
                                    <h6 style="color: var(--seven-eleven-orange);"><i class="fas fa-info-circle me-2"></i>How to use QR Scanner:</h6>
                                    <ul class="list-unstyled">
                                        <li><i class="fas fa-check me-2" style="color: var(--seven-eleven-green);"></i>Click "Start Camera" to activate the scanner</li>
                                        <li><i class="fas fa-check me-2" style="color: var(--seven-eleven-green);"></i>Ask employee to show their QR code</li>
                                        <li><i class="fas fa-check me-2" style="color: var(--seven-eleven-green);"></i>Position the QR code within the camera frame</li>
                                        <li><i class="fas fa-check me-2" style="color: var(--seven-eleven-green);"></i>Scanner will automatically process the code</li>
                                    </ul>
                                    
                                    <div id="scan-result" style="display: none;">
                                        <div class="scan-result-card">
                                            <h6 class="mb-3"><i class="fas fa-user me-2"></i>Scanned Employee Info</h6>
                                            <p class="mb-1"><strong>Employee ID:</strong> <span id="scanned-employee-id"></span></p>
                                            <p class="mb-1"><strong>Action:</strong> <span id="scanned-action"></span></p>
                                            <p class="mb-3"><strong>Time:</strong> <span id="scanned-time"></span></p>
                                            <div class="text-center">
                                                <button type="button" class="btn seven-eleven-btn-success me-2" onclick="approveScannedAction()">
                                                    <i class="fas fa-check me-2"></i>Approve
                                                </button>
                                                <button type="button" class="btn btn-outline-light" onclick="rejectScannedAction()">
                                                    <i class="fas fa-times me-2"></i>Reject
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div id="scan-status" class="mt-3">
                                        <div class="alert alert-info">
                                            <i class="fas fa-clock me-2"></i>Ready to scan QR codes...
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Summary Cards -->
        <div class="row mb-4">
            <div class="col-md-4 mb-3">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-number"><?php echo count($pendingTimeRecords); ?></div>
                    <div class="stat-label">Pending Time Records</div>
                </div>
            </div>
            
            <div class="col-md-4 mb-3">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-plus-circle"></i>
                    </div>
                    <div class="stat-number"><?php echo count($pendingOvertime); ?></div>
                    <div class="stat-label">Pending Overtime</div>
                </div>
            </div>
            
            <div class="col-md-4 mb-3">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-user-times"></i>
                    </div>
                    <div class="stat-number"><?php echo count($pendingAbsences); ?></div>
                    <div class="stat-label">Pending Absences</div>
                </div>
            </div>
        </div>

        <!-- Pending Time Records -->
        <div class="card mb-4 status-card">
            <div class="card-header" style="background: linear-gradient(135deg, var(--seven-eleven-orange) 0%, var(--seven-eleven-red) 100%); color: white;">
                <h5 class="mb-0">
                    <i class="fas fa-clock me-2"></i>Pending Time Record Approvals
                    <?php if (!empty($pendingTimeRecords)): ?>
                        <span class="badge bg-light text-dark"><?php echo count($pendingTimeRecords); ?></span>
                    <?php endif; ?>
                </h5>
            </div>
            <div class="card-body">
                <?php if (!empty($pendingTimeRecords)): ?>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Employee</th>
                                    <th>Date</th>
                                    <th>Time In</th>
                                    <th>Break</th>
                                    <th>Time Out</th>
                                    <th>Total Hours</th>
                                    <th>Overtime</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pendingTimeRecords as $record): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo $record['first_name'] . ' ' . $record['last_name']; ?></strong><br>
                                            <small class="text-muted">
                                                <?php echo $record['employee_id']; ?> | <?php echo $record['department']; ?>
                                            </small>
                                        </td>
                                        <td><?php echo formatDate($record['date']); ?></td>
                                        <td>
                                            <?php if ($record['time_in']): ?>
                                                <span class="text-success"><?php echo formatTime($record['time_in']); ?></span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($record['break_start'] && $record['break_end']): ?>
                                                <small>
                                                    <?php echo formatTime($record['break_start']); ?> - 
                                                    <?php echo formatTime($record['break_end']); ?>
                                                </small>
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
                                        <td><strong><?php echo $record['total_hours'] ?? 0; ?> hrs</strong></td>
                                        <td>
                                            <?php if ($record['overtime_hours'] > 0): ?>
                                                <span class="text-primary"><strong><?php echo $record['overtime_hours']; ?> hrs</strong></span>
                                            <?php else: ?>
                                                <span class="text-muted">0 hrs</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <button type="button" class="btn btn-success" onclick="approveRecord(<?php echo $record['id']; ?>, 'time_record')" title="Approve">
                                                    <i class="fas fa-check"></i>
                                                </button>
                                                <button type="button" class="btn btn-danger" onclick="rejectRecord(<?php echo $record['id']; ?>, 'time_record')" title="Reject">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center text-muted py-4">
                        <i class="fas fa-check-circle fa-3x mb-3"></i>
                        <h5>No Pending Time Records</h5>
                        <p>All time records have been processed.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Pending Overtime Records -->
        <?php if (!empty($pendingOvertime)): ?>
        <div class="card mb-4 status-card">
            <div class="card-header" style="background: linear-gradient(135deg, var(--seven-eleven-green) 0%, #228B22 100%); color: white;">
                <h5 class="mb-0">
                    <i class="fas fa-plus-circle me-2"></i>Pending Overtime Approvals
                    <span class="badge bg-light text-dark"><?php echo count($pendingOvertime); ?></span>
                </h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Employee</th>
                                <th>Date</th>
                                <th>Overtime Hours</th>
                                <th>Rate Multiplier</th>
                                <th>Reason</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pendingOvertime as $ot): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo $ot['first_name'] . ' ' . $ot['last_name']; ?></strong><br>
                                        <small class="text-muted"><?php echo $ot['employee_id']; ?></small>
                                    </td>
                                    <td><?php echo formatDate($ot['date']); ?></td>
                                    <td><strong><?php echo $ot['overtime_hours']; ?> hrs</strong></td>
                                    <td><?php echo $ot['rate_multiplier']; ?>x</td>
                                    <td>
                                        <?php if ($ot['reason']): ?>
                                            <small><?php echo htmlspecialchars($ot['reason']); ?></small>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-success" onclick="approveRecord(<?php echo $ot['id']; ?>, 'overtime')">
                                                <i class="fas fa-check"></i>
                                            </button>
                                            <button type="button" class="btn btn-danger" onclick="rejectRecord(<?php echo $ot['id']; ?>, 'overtime')">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Pending Absences -->
        <?php if (!empty($pendingAbsences)): ?>
        <div class="card mb-4 status-card">
            <div class="card-header" style="background: linear-gradient(135deg, var(--seven-eleven-red) 0%, #B22222 100%); color: white;">
                <h5 class="mb-0">
                    <i class="fas fa-user-times me-2"></i>Pending Absence Approvals
                    <span class="badge bg-light text-dark"><?php echo count($pendingAbsences); ?></span>
                </h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Employee</th>
                                <th>Date</th>
                                <th>Type</th>
                                <th>Reason</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pendingAbsences as $absence): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo $absence['first_name'] . ' ' . $absence['last_name']; ?></strong><br>
                                        <small class="text-muted"><?php echo $absence['employee_id']; ?></small>
                                    </td>
                                    <td><?php echo formatDate($absence['absence_date']); ?></td>
                                    <td>
                                        <span class="badge bg-info"><?php echo ucfirst($absence['absence_type']); ?></span>
                                    </td>
                                    <td>
                                        <?php if ($absence['reason']): ?>
                                            <small><?php echo htmlspecialchars($absence['reason']); ?></small>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-success" onclick="approveRecord(<?php echo $absence['id']; ?>, 'absence')">
                                                <i class="fas fa-check"></i>
                                            </button>
                                            <button type="button" class="btn btn-danger" onclick="rejectRecord(<?php echo $absence['id']; ?>, 'absence')">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Recently Processed -->
        <?php if (!empty($recentlyProcessed)): ?>
        <div class="card status-card">
            <div class="card-header" style="background: linear-gradient(135deg, var(--seven-eleven-dark) 0%, #555 100%); color: white;">
                <h5 class="mb-0"><i class="fas fa-history me-2"></i>Recently Processed (Last 7 Days)</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Employee</th>
                                <th>Date</th>
                                <th>Hours</th>
                                <th>Status</th>
                                <th>Processed</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentlyProcessed as $record): ?>
                                <tr>
                                    <td>
                                        <?php echo $record['first_name'] . ' ' . $record['last_name']; ?><br>
                                        <small class="text-muted"><?php echo $record['department']; ?></small>
                                    </td>
                                    <td><?php echo formatDate($record['date']); ?></td>
                                    <td><?php echo $record['total_hours']; ?> hrs</td>
                                    <td>
                                        <span class="badge badge-<?php echo $record['status'] === 'approved' ? 'success' : 'danger'; ?>">
                                            <?php echo ucfirst($record['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <small class="text-muted">
                                            <?php echo date('M j, Y g:i A', strtotime($record['updated_at'])); ?>
                                        </small>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
    <script src="../assets/js/app.js"></script>
    
    <script>
        let html5QrcodeScanner;
        let scannedData = null;
        
        function startCamera() {
            // Hide placeholder and show scanner
            document.getElementById('qr-placeholder').style.display = 'none';
            document.getElementById('qr-reader').style.display = 'block';
            document.getElementById('start-camera-btn').style.display = 'none';
            document.getElementById('stop-camera-btn').style.display = 'inline-block';
            
            // Initialize scanner
            html5QrcodeScanner = new Html5Qrcode("qr-reader");
            
            // Start scanning
            html5QrcodeScanner.start(
                { facingMode: "environment" }, // Use back camera
                {
                    fps: 10,
                    qrbox: { width: 250, height: 250 }
                },
                onScanSuccess,
                onScanFailure
            ).catch(err => {
                console.error('Unable to start scanner:', err);
                updateScanStatus('error', 'Failed to start camera. Please check permissions.');
                stopCamera();
            });
            
            updateScanStatus('info', 'Camera started. Point to QR code to scan...');
        }
        
        function stopCamera() {
            if (html5QrcodeScanner) {
                html5QrcodeScanner.stop().then(() => {
                    // Reset UI
                    document.getElementById('qr-reader').style.display = 'none';
                    document.getElementById('qr-placeholder').style.display = 'flex';
                    document.getElementById('start-camera-btn').style.display = 'inline-block';
                    document.getElementById('stop-camera-btn').style.display = 'none';
                    document.getElementById('scan-result').style.display = 'none';
                    
                    updateScanStatus('secondary', 'Camera stopped. Ready to scan QR codes...');
                }).catch(err => {
                    console.error('Error stopping camera:', err);
                });
            }
        }
        
        function onScanSuccess(decodedText, decodedResult) {
            try {
                // Parse QR code data
                scannedData = JSON.parse(decodedText);
                
                // Validate QR data structure
                if (!scannedData.token || !scannedData.employee_id || !scannedData.action) {
                    throw new Error('Invalid QR code format');
                }
                
                // Check if QR is expired
                const expiresAt = new Date(scannedData.expires_at);
                const now = new Date();
                if (expiresAt <= now) {
                    throw new Error('QR code has expired');
                }
                
                // Display scanned info
                document.getElementById('scanned-employee-id').textContent = scannedData.employee_id;
                document.getElementById('scanned-action').textContent = formatAction(scannedData.action);
                document.getElementById('scanned-time').textContent = new Date().toLocaleString();
                document.getElementById('scan-result').style.display = 'block';
                
                updateScanStatus('success', `QR code scanned successfully! Employee: ${scannedData.employee_id}`);
                
                // Stop camera after successful scan
                stopCamera();
                
            } catch (error) {
                console.error('QR Scan Error:', error);
                updateScanStatus('danger', 'Invalid or expired QR code. Please try again.');
                scannedData = null;
            }
        }
        
        function onScanFailure(error) {
            // Handle scan failure silently (continuous scanning)
        }
        
        function approveScannedAction() {
            if (!scannedData) {
                alert('No QR code data available');
                return;
            }
            
            processQRAction('approve');
        }
        
        function rejectScannedAction() {
            if (!scannedData) {
                alert('No QR code data available');
                return;
            }
            
            processQRAction('reject');
        }
        
        function processQRAction(decision) {
            updateScanStatus('info', 'Processing action...');
            
            fetch('../employee/qr_handler.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=scan_qr&qr_data=${encodeURIComponent(JSON.stringify(scannedData))}&manager_id=<?php echo $_SESSION['employee_id']; ?>&decision=${decision}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    updateScanStatus('success', data.message);
                    document.getElementById('scan-result').style.display = 'none';
                    scannedData = null;
                    
                    // Refresh page after 2 seconds to show updated records
                    setTimeout(() => {
                        location.reload();
                    }, 2000);
                } else {
                    updateScanStatus('danger', data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                updateScanStatus('danger', 'Network error occurred. Please try again.');
            });
        }
        
        function updateScanStatus(type, message) {
            const statusDiv = document.getElementById('scan-status');
            statusDiv.innerHTML = `
                <div class="alert alert-${type}">
                    <i class="fas fa-${getIconForType(type)} me-2"></i>${message}
                </div>
            `;
        }
        
        function getIconForType(type) {
            const icons = {
                'success': 'check-circle',
                'danger': 'exclamation-triangle',
                'warning': 'exclamation-circle',
                'info': 'info-circle',
                'secondary': 'clock'
            };
            return icons[type] || 'info-circle';
        }
        
        function formatAction(action) {
            const actionLabels = {
                'time_in': 'Clock In',
                'time_out': 'Clock Out',
                'break_start': 'Start Break', 
                'break_end': 'End Break'
            };
            return actionLabels[action] || action;
        }
        
        // Functions for approving/rejecting records
        function approveRecord(recordId, recordType) {
            if (confirm('Are you sure you want to approve this record?')) {
                updateRecordStatus(recordId, recordType, 'approved');
            }
        }
        
        function rejectRecord(recordId, recordType) {
            const reason = prompt('Please provide a reason for rejection (optional):');
            if (reason !== null) { // User didn't cancel
                updateRecordStatus(recordId, recordType, 'rejected', reason);
            }
        }
        
        function updateRecordStatus(recordId, recordType, status, reason = '') {
            const formData = new FormData();
            formData.append('action', 'update_status');
            formData.append('record_id', recordId);
            formData.append('record_type', recordType);
            formData.append('status', status);
            formData.append('reason', reason);
            
            fetch(window.location.href, {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (response.ok) {
                    location.reload();
                } else {
                    alert('Error updating record status');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Network error occurred');
            });
        }
        
        // Clean up camera when page is unloaded
        window.addEventListener('beforeunload', function() {
            if (html5QrcodeScanner) {
                html5QrcodeScanner.stop();
            }
        });
    </script>
</body>
</html>
