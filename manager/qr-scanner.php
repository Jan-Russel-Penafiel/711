<?php
require_once '../config/config.php';
requireManager();

$pdo = getDBConnection();

// Get recent QR scans for reference
$stmt = $pdo->prepare("
    SELECT qa.*, u.first_name, u.last_name, u.department,
           m.first_name as manager_first_name, m.last_name as manager_last_name
    FROM qr_approvals qa
    JOIN users u ON qa.employee_id = u.employee_id
    LEFT JOIN users m ON qa.manager_id = m.employee_id
    WHERE qa.used_at >= DATE_SUB(NOW(), INTERVAL 1 DAY)
    ORDER BY qa.used_at DESC
    LIMIT 20
");
$stmt->execute();
$recentScans = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QR Scanner - <?php echo APP_NAME; ?></title>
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
        
        .employee-card {
            background: linear-gradient(135deg, var(--seven-eleven-orange) 0%, var(--seven-eleven-red) 100%);
            color: white;
            border-radius: 20px;
            padding: 25px;
            box-shadow: 0 10px 30px rgba(255, 102, 0, 0.3);
            border: 3px solid white;
        }
        
        .action-badge {
            font-size: 1.2em;
            padding: 12px 25px;
            border-radius: 30px;
            font-weight: 600;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }
        
        .scan-history {
            max-height: 450px;
            overflow-y: auto;
            scrollbar-width: thin;
            scrollbar-color: var(--seven-eleven-orange) #f1f1f1;
        }
        
        .scan-history::-webkit-scrollbar {
            width: 6px;
        }
        
        .scan-history::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 3px;
        }
        
        .scan-history::-webkit-scrollbar-thumb {
            background: var(--seven-eleven-orange);
            border-radius: 3px;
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
        
        .status-card {
            border-left: 4px solid var(--seven-eleven-orange);
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }
        
        .scan-item {
            border-left: 3px solid var(--seven-eleven-orange);
            transition: all 0.3s ease;
        }
        
        .scan-item:hover {
            background: #f8f9fa;
            border-left-color: var(--seven-eleven-green);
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
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg">
        <div class="container">
            <a class="navbar-brand" href="#">
                <img src="../assets/images/711.jpg" alt="7-Eleven" width="40" height="30" class="logo">
                QR Scanner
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
                        <a class="nav-link active" href="qr-scanner.php">
                            <i class="fas fa-qrcode me-1"></i>QR Scanner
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
        <div class="row">
            <div class="col-lg-8 mb-4">
                <div class="card scan-area">
                    <div class="card-body">
                        <div class="text-center mb-4">
                            <h4 class="scanner-title">
                                <i class="fas fa-qrcode me-2 qr-icon-animation"></i>7-Eleven QR Code Scanner
                            </h4>
                            <p class="text-muted">Scan employee QR codes to approve time tracking actions</p>
                        </div>
                        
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
                        
                        <div class="text-center mt-4">
                            <button type="button" class="btn btn-lg me-3 seven-eleven-btn" id="start-camera-btn" onclick="startCamera()">
                                <i class="fas fa-camera me-2"></i>Start Camera
                            </button>
                            <button type="button" class="btn btn-danger btn-lg" id="stop-camera-btn" onclick="stopCamera()" style="display: none;">
                                <i class="fas fa-stop me-2"></i>Stop Camera
                            </button>
                        </div>
                        
                        <!-- Scanned Employee Info -->
                        <div id="employee-info" style="display: none;" class="mt-4">
                            <div class="employee-card">
                                <div class="row align-items-center">
                                    <div class="col-md-8">
                                        <h5 class="mb-1">
                                            <i class="fas fa-user me-2"></i>
                                            <span id="employee-name"></span>
                                        </h5>
                                        <p class="mb-2">
                                            <i class="fas fa-id-badge me-2"></i>
                                            ID: <span id="employee-id"></span>
                                        </p>
                                        <div class="d-flex align-items-center">
                                            <span class="action-badge bg-white text-dark me-3">
                                                <i class="fas fa-clock me-1"></i>
                                                <span id="employee-action"></span>
                                            </span>
                                            <small>
                                                <i class="fas fa-calendar me-1"></i>
                                                <span id="scan-time"></span>
                                            </small>
                                        </div>
                                    </div>
                                    <div class="col-md-4 text-end">
                                        <button type="button" class="btn btn-lg me-2 seven-eleven-btn-success" onclick="approveAction()">
                                            <i class="fas fa-check me-2"></i>Approve
                                        </button>
                                        <button type="button" class="btn btn-outline-light btn-lg" onclick="rejectAction()">
                                            <i class="fas fa-times me-2"></i>Reject
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Status and History -->
            <div class="col-lg-4">
                <!-- Status Card -->
                <div class="card mb-4 status-card">
                    <div class="card-header" style="background: linear-gradient(135deg, var(--seven-eleven-orange) 0%, var(--seven-eleven-red) 100%); color: white;">
                        <h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>Scanner Status</h5>
                    </div>
                    <div class="card-body">
                        <div id="scan-status">
                            <div class="alert alert-info">
                                <i class="fas fa-clock me-2"></i>Ready to scan QR codes...
                            </div>
                        </div>
                        
                        <div class="border-top pt-3">
                            <h6 style="color: var(--seven-eleven-orange);"><i class="fas fa-lightbulb me-2"></i>Instructions:</h6>
                            <ol class="small">
                                <li>Click "Start Camera" to activate scanner</li>
                                <li>Ask employee to show their QR code</li>
                                <li>Position QR code in camera frame</li>
                                <li>Review employee info and approve/reject</li>
                            </ol>
                        </div>
                    </div>
                </div>
                
                <!-- Recent Scans -->
                <div class="card status-card">
                    <div class="card-header" style="background: linear-gradient(135deg, var(--seven-eleven-green) 0%, #228B22 100%); color: white;">
                        <h5 class="mb-0"><i class="fas fa-history me-2"></i>Recent Scans (24h)</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="scan-history">
                            <?php if (!empty($recentScans)): ?>
                                <?php foreach ($recentScans as $scan): ?>
                                    <div class="p-3 border-bottom scan-item">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div>
                                                <h6 class="mb-1" style="color: var(--seven-eleven-orange);"><?php echo $scan['first_name'] . ' ' . $scan['last_name']; ?></h6>
                                                <small class="text-muted"><?php echo $scan['employee_id']; ?></small>
                                                <div class="mt-1">
                                                    <span class="badge" style="background: var(--seven-eleven-orange);"><?php echo ucfirst(str_replace('_', ' ', $scan['record_type'])); ?></span>
                                                </div>
                                            </div>
                                            <div class="text-end">
                                                <small class="text-muted">
                                                    <?php echo date('M j, g:i A', strtotime($scan['used_at'])); ?>
                                                </small>
                                                <br>
                                                <small style="color: var(--seven-eleven-green);">
                                                    by <?php echo $scan['manager_first_name']; ?>
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="p-4 text-center text-muted">
                                    <i class="fas fa-clock fa-2x mb-2" style="color: var(--seven-eleven-orange);"></i>
                                    <p>No recent scans</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
    <script src="../assets/js/app.js"></script>
    
    <script>
        let html5QrcodeScanner;
        let scannedData = null;
        
        function startCamera() {
            document.getElementById('qr-placeholder').style.display = 'none';
            document.getElementById('qr-reader').style.display = 'block';
            document.getElementById('start-camera-btn').style.display = 'none';
            document.getElementById('stop-camera-btn').style.display = 'inline-block';
            document.getElementById('employee-info').style.display = 'none';
            
            html5QrcodeScanner = new Html5Qrcode("qr-reader");
            
            html5QrcodeScanner.start(
                { facingMode: "environment" },
                {
                    fps: 10,
                    qrbox: { width: 250, height: 250 }
                },
                onScanSuccess,
                onScanFailure
            ).catch(err => {
                console.error('Unable to start scanner:', err);
                updateScanStatus('danger', 'Failed to start camera. Please check permissions.');
                stopCamera();
            });
            
            updateScanStatus('info', 'Camera active. Point to QR code to scan...');
        }
        
        function stopCamera() {
            if (html5QrcodeScanner) {
                html5QrcodeScanner.stop().then(() => {
                    resetUI();
                }).catch(err => {
                    console.error('Error stopping camera:', err);
                });
            }
        }
        
        function resetUI() {
            document.getElementById('qr-reader').style.display = 'none';
            document.getElementById('qr-placeholder').style.display = 'flex';
            document.getElementById('start-camera-btn').style.display = 'inline-block';
            document.getElementById('stop-camera-btn').style.display = 'none';
            document.getElementById('employee-info').style.display = 'none';
            updateScanStatus('info', 'Ready to scan QR codes...');
        }
        
        function onScanSuccess(decodedText, decodedResult) {
            try {
                scannedData = JSON.parse(decodedText);
                
                if (!scannedData.token || !scannedData.employee_id || !scannedData.action) {
                    throw new Error('Invalid QR code format');
                }
                
                const expiresAt = new Date(scannedData.expires_at);
                const now = new Date();
                if (expiresAt <= now) {
                    throw new Error('QR code has expired');
                }
                
                // Fetch employee info and display
                fetchEmployeeInfo(scannedData.employee_id, scannedData.action);
                
                stopCamera();
                
            } catch (error) {
                console.error('QR Scan Error:', error);
                updateScanStatus('danger', 'Invalid or expired QR code. Please try again.');
                scannedData = null;
            }
        }
        
        function onScanFailure(error) {
            // Handle scan failure silently
        }
        
        function fetchEmployeeInfo(employeeId, action) {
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
                    displayEmployeeInfo(data.employee, action);
                } else {
                    updateScanStatus('warning', 'Employee information not found');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                updateScanStatus('danger', 'Error fetching employee information');
            });
        }
        
        function displayEmployeeInfo(employee, action) {
            document.getElementById('employee-name').textContent = `${employee.first_name} ${employee.last_name}`;
            document.getElementById('employee-id').textContent = employee.employee_id;
            document.getElementById('employee-action').textContent = formatAction(action);
            document.getElementById('scan-time').textContent = new Date().toLocaleString();
            document.getElementById('employee-info').style.display = 'block';
            
            updateScanStatus('success', `QR code scanned! Employee: ${employee.first_name} ${employee.last_name}`);
        }
        
        function approveAction() {
            processAction('approve');
        }
        
        function rejectAction() {
            processAction('reject');
        }
        
        function processAction(decision) {
            if (!scannedData) {
                alert('No QR code data available');
                return;
            }
            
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
                    document.getElementById('employee-info').style.display = 'none';
                    scannedData = null;
                    
                    // Refresh page after 3 seconds to update history
                    setTimeout(() => {
                        location.reload();
                    }, 3000);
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
                'info': 'info-circle'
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
        
        window.addEventListener('beforeunload', function() {
            if (html5QrcodeScanner) {
                html5QrcodeScanner.stop();
            }
        });
    </script>
</body>
</html>
