<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QR System Installation - <?php echo defined('APP_NAME') ? APP_NAME : '7-Eleven ETTS'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0"><i class="fas fa-qrcode me-2"></i>QR System Installation</h4>
                    </div>
                    <div class="card-body">
                        <?php
                        require_once '../config/config.php';
                        
                        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                            try {
                                $pdo = getDBConnection();
                                
                                // Execute QR system updates
                                $sql = file_get_contents('qr_updates.sql');
                                $statements = explode(';', $sql);
                                
                                $executed = 0;
                                foreach ($statements as $statement) {
                                    $statement = trim($statement);
                                    if (!empty($statement)) {
                                        try {
                                            $pdo->exec($statement);
                                            $executed++;
                                        } catch (PDOException $e) {
                                            // Skip if table/column already exists
                                            if (strpos($e->getMessage(), 'already exists') === false && 
                                                strpos($e->getMessage(), 'Duplicate column') === false) {
                                                throw $e;
                                            }
                                        }
                                    }
                                }
                                
                                echo '<div class="alert alert-success">';
                                echo '<h5><i class="fas fa-check-circle me-2"></i>Installation Successful!</h5>';
                                echo '<p>QR Code system has been successfully installed.</p>';
                                echo '<ul>';
                                echo '<li>Database tables created/updated</li>';
                                echo '<li>QR approval system enabled</li>';
                                echo '<li>Manager QR scanner available</li>';
                                echo '<li>Employee QR code generation ready</li>';
                                echo '</ul>';
                                echo '<p class="mb-0"><strong>Next steps:</strong></p>';
                                echo '<ol>';
                                echo '<li>Delete this installation file for security</li>';
                                echo '<li>Employees can now generate QR codes from their dashboard</li>';
                                echo '<li>Managers can scan QR codes from the QR Scanner page</li>';
                                echo '</ol>';
                                echo '</div>';
                                
                                echo '<div class="text-center">';
                                echo '<a href="../employee/dashboard.php" class="btn btn-primary me-2"><i class="fas fa-user me-2"></i>Employee Dashboard</a>';
                                echo '<a href="../manager/qr-scanner.php" class="btn btn-success"><i class="fas fa-qrcode me-2"></i>Manager QR Scanner</a>';
                                echo '</div>';
                                
                            } catch (Exception $e) {
                                echo '<div class="alert alert-danger">';
                                echo '<h5><i class="fas fa-exclamation-triangle me-2"></i>Installation Failed</h5>';
                                echo '<p>Error: ' . htmlspecialchars($e->getMessage()) . '</p>';
                                echo '</div>';
                            }
                        } else {
                        ?>
                        
                        <div class="mb-4">
                            <h5><i class="fas fa-info-circle me-2 text-info"></i>About QR Code System</h5>
                            <p>This installation will upgrade your time tracking system to use QR codes for manager approval.</p>
                            
                            <h6>Features:</h6>
                            <ul>
                                <li><strong>Employee QR Generation:</strong> Employees can generate QR codes for clock in/out and breaks</li>
                                <li><strong>Manager QR Scanner:</strong> Managers can scan QR codes using their camera to approve actions</li>
                                <li><strong>Real-time Approval:</strong> Instant approval process with automatic time recording</li>
                                <li><strong>Secure Tokens:</strong> QR codes expire after 5 minutes for security</li>
                                <li><strong>Audit Trail:</strong> All QR scans are logged with manager and timestamp</li>
                            </ul>
                            
                            <h6>Changes:</h6>
                            <ul>
                                <li>New database table: <code>qr_approvals</code></li>
                                <li>Enhanced time_records table with QR approval fields</li>
                                <li>Employee dashboard now shows QR generation buttons</li>
                                <li>Manager gets new QR Scanner page</li>
                            </ul>
                        </div>
                        
                        <div class="alert alert-warning">
                            <h6><i class="fas fa-exclamation-triangle me-2"></i>Requirements:</h6>
                            <ul class="mb-0">
                                <li>Camera access for QR scanning (manager devices)</li>
                                <li>Modern web browser with JavaScript enabled</li>
                                <li>HTTPS recommended for camera access (especially on mobile)</li>
                            </ul>
                        </div>
                        
                        <form method="POST">
                            <div class="text-center">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fas fa-download me-2"></i>Install QR Code System
                                </button>
                            </div>
                        </form>
                        
                        <?php } ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
