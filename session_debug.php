<?php
require_once 'config/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Session Debug - 7-Eleven ETTS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-10">
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h4 class="mb-0"><i class="fas fa-bug me-2"></i>Session Debug Information</h4>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h5><i class="fas fa-cog me-2"></i>Session Configuration</h5>
                                <table class="table table-sm">
                                    <tr>
                                        <td><strong>Session Status:</strong></td>
                                        <td>
                                            <?php 
                                            $status = session_status();
                                            if ($status === PHP_SESSION_ACTIVE) {
                                                echo '<span class="badge bg-success">Active</span>';
                                            } elseif ($status === PHP_SESSION_NONE) {
                                                echo '<span class="badge bg-warning">None</span>';
                                            } else {
                                                echo '<span class="badge bg-danger">Disabled</span>';
                                            }
                                            ?>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><strong>Session ID:</strong></td>
                                        <td><code><?php echo session_id(); ?></code></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Save Path:</strong></td>
                                        <td><code><?php echo session_save_path(); ?></code></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Cookie Lifetime:</strong></td>
                                        <td><?php echo ini_get('session.cookie_lifetime'); ?> seconds</td>
                                    </tr>
                                    <tr>
                                        <td><strong>GC Max Lifetime:</strong></td>
                                        <td><?php echo ini_get('session.gc_maxlifetime'); ?> seconds</td>
                                    </tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <h5><i class="fas fa-user me-2"></i>Authentication Status</h5>
                                <table class="table table-sm">
                                    <tr>
                                        <td><strong>Logged In:</strong></td>
                                        <td>
                                            <?php if (isLoggedIn()): ?>
                                                <span class="badge bg-success">Yes</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">No</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><strong>Is Manager:</strong></td>
                                        <td>
                                            <?php if (isManager()): ?>
                                                <span class="badge bg-primary">Yes</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">No</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php if (isLoggedIn()): ?>
                                    <tr>
                                        <td><strong>User ID:</strong></td>
                                        <td><?php echo $_SESSION['user_id'] ?? 'Not set'; ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Employee ID:</strong></td>
                                        <td><?php echo $_SESSION['employee_id'] ?? 'Not set'; ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Name:</strong></td>
                                        <td><?php echo ($_SESSION['first_name'] ?? '') . ' ' . ($_SESSION['last_name'] ?? ''); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Role:</strong></td>
                                        <td><?php echo $_SESSION['role'] ?? 'Not set'; ?></td>
                                    </tr>
                                    <?php endif; ?>
                                </table>
                            </div>
                        </div>
                        
                        <hr>
                        
                        <div class="row">
                            <div class="col-12">
                                <h5><i class="fas fa-database me-2"></i>Session Data</h5>
                                <?php if (!empty($_SESSION)): ?>
                                    <pre class="bg-light p-3 rounded"><code><?php print_r($_SESSION); ?></code></pre>
                                <?php else: ?>
                                    <div class="alert alert-info">
                                        <i class="fas fa-info-circle me-2"></i>No session data found
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="row mt-3">
                            <div class="col-12">
                                <h5><i class="fas fa-tools me-2"></i>Actions</h5>
                                <div class="btn-group" role="group">
                                    <a href="auth/login.php" class="btn btn-primary">
                                        <i class="fas fa-sign-in-alt me-2"></i>Login
                                    </a>
                                    <?php if (isLoggedIn()): ?>
                                        <a href="auth/logout.php" class="btn btn-danger">
                                            <i class="fas fa-sign-out-alt me-2"></i>Logout
                                        </a>
                                        <?php if (isManager()): ?>
                                            <a href="manager/dashboard.php" class="btn btn-info">
                                                <i class="fas fa-tachometer-alt me-2"></i>Manager Dashboard
                                            </a>
                                        <?php else: ?>
                                            <a href="employee/dashboard.php" class="btn btn-success">
                                                <i class="fas fa-user me-2"></i>Employee Dashboard
                                            </a>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                    <button onclick="location.reload()" class="btn btn-secondary">
                                        <i class="fas fa-refresh me-2"></i>Refresh
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
