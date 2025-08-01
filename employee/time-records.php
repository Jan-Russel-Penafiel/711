<?php
require_once '../config/config.php';
requireLogin();

$pdo = getDBConnection();
$employeeId = $_SESSION['employee_id'];

// Get time records with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$recordsPerPage = 15;
$offset = ($page - 1) * $recordsPerPage;

// Get total records count
$stmt = $pdo->prepare("SELECT COUNT(*) FROM time_records WHERE employee_id = ?");
$stmt->execute([$employeeId]);
$totalRecords = $stmt->fetchColumn();
$totalPages = ceil($totalRecords / $recordsPerPage);

// Get time records
$stmt = $pdo->prepare("
    SELECT * FROM time_records 
    WHERE employee_id = ? 
    ORDER BY date DESC 
    LIMIT " . (int)$recordsPerPage . " OFFSET " . (int)$offset . "
");
$stmt->execute([$employeeId]);
$timeRecords = $stmt->fetchAll();

// Get monthly summary
$currentMonth = date('Y-m');
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_days,
        SUM(total_hours) as total_hours,
        SUM(overtime_hours) as total_overtime,
        SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_days
    FROM time_records 
    WHERE employee_id = ? AND date LIKE ?
");
$stmt->execute([$employeeId, $currentMonth . '%']);
$monthlySummary = $stmt->fetch();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Time Records - <?php echo APP_NAME; ?></title>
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
                        <a class="nav-link active" href="time-records.php">
                            <i class="fas fa-clock me-1"></i>Time Records
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="schedule.php">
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
        
        <!-- Monthly Summary -->
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-calendar-day"></i>
                    </div>
                    <div class="stat-number"><?php echo $monthlySummary['total_days'] ?? 0; ?></div>
                    <div class="stat-label">Days This Month</div>
                </div>
            </div>
            
            <div class="col-md-3 mb-3">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($monthlySummary['total_hours'] ?? 0, 1); ?></div>
                    <div class="stat-label">Total Hours</div>
                </div>
            </div>
            
            <div class="col-md-3 mb-3">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-plus-circle"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($monthlySummary['total_overtime'] ?? 0, 1); ?></div>
                    <div class="stat-label">Overtime Hours</div>
                </div>
            </div>
            
            <div class="col-md-3 mb-3">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-number"><?php echo $monthlySummary['approved_days'] ?? 0; ?></div>
                    <div class="stat-label">Approved Days</div>
                </div>
            </div>
        </div>

        <!-- Time Records Cards -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-clock me-2"></i>Daily Time Records (DTR)</h5>
            </div>
            <div class="card-body">
                <!-- Desktop Table View (hidden on mobile) -->
                <div class="d-none d-lg-block">
                    <div class="table-responsive">
                        <table class="table table-striped" id="timeRecordsTable">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Time In</th>
                                    <th>Break Start</th>
                                    <th>Break End</th>
                                    <th>Time Out</th>
                                    <th>Total Hours</th>
                                    <th>Overtime</th>
                                    <th>Status</th>
                                    <th>Notes</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($timeRecords as $record): ?>
                                    <tr>
                                        <td><?php echo formatDate($record['date']); ?></td>
                                        <td>
                                            <?php if ($record['time_in']): ?>
                                                <span class="text-success"><?php echo formatTime($record['time_in']); ?></span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($record['break_start']): ?>
                                                <span class="text-warning"><?php echo formatTime($record['break_start']); ?></span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($record['break_end']): ?>
                                                <span class="text-info"><?php echo formatTime($record['break_end']); ?></span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($record['time_out']): ?>
                                                <span class="text-danger"><?php echo formatTime($record['time_out']); ?></span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <strong><?php echo $record['total_hours'] ?? 0; ?> hrs</strong>
                                        </td>
                                        <td>
                                            <?php if ($record['overtime_hours'] > 0): ?>
                                                <span class="text-primary"><strong><?php echo $record['overtime_hours']; ?> hrs</strong></span>
                                            <?php else: ?>
                                                <span class="text-muted">0 hrs</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge badge-<?php echo $record['status'] === 'approved' ? 'success' : ($record['status'] === 'rejected' ? 'danger' : 'warning'); ?>">
                                                <?php echo ucfirst($record['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($record['notes']): ?>
                                                <small class="text-muted"><?php echo htmlspecialchars($record['notes']); ?></small>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                
                                <?php if (empty($timeRecords)): ?>
                                    <tr>
                                        <td colspan="9" class="text-center text-muted">
                                            <i class="fas fa-clock fa-2x mb-2"></i>
                                            <p>No time records found</p>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Mobile Card View (visible on mobile and tablet) -->
                <div class="d-lg-none">
                    <?php if (!empty($timeRecords)): ?>
                        <?php foreach ($timeRecords as $record): ?>
                            <div class="card mb-3 border-0 shadow-sm">
                                <div class="card-body">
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
                                    
                                    <div class="row text-center mb-3">
                                        <div class="col-6">
                                            <div class="p-2 bg-light rounded">
                                                <i class="fas fa-sign-in-alt text-success"></i>
                                                <div class="fw-bold text-success">
                                                    <?php echo $record['time_in'] ? formatTime($record['time_in']) : '-'; ?>
                                                </div>
                                                <small class="text-muted">Time In</small>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="p-2 bg-light rounded">
                                                <i class="fas fa-sign-out-alt text-danger"></i>
                                                <div class="fw-bold text-danger">
                                                    <?php echo $record['time_out'] ? formatTime($record['time_out']) : '-'; ?>
                                                </div>
                                                <small class="text-muted">Time Out</small>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row text-center mb-3">
                                        <div class="col-6">
                                            <div class="p-2 bg-light rounded">
                                                <i class="fas fa-coffee text-warning"></i>
                                                <div class="fw-bold text-warning">
                                                    <?php echo $record['break_start'] ? formatTime($record['break_start']) : '-'; ?>
                                                </div>
                                                <small class="text-muted">Break Start</small>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="p-2 bg-light rounded">
                                                <i class="fas fa-play text-info"></i>
                                                <div class="fw-bold text-info">
                                                    <?php echo $record['break_end'] ? formatTime($record['break_end']) : '-'; ?>
                                                </div>
                                                <small class="text-muted">Break End</small>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row text-center">
                                        <div class="col-6">
                                            <div class="p-2 bg-primary bg-opacity-10 rounded">
                                                <i class="fas fa-clock text-primary"></i>
                                                <div class="fw-bold text-primary">
                                                    <?php echo $record['total_hours'] ?? 0; ?> hrs
                                                </div>
                                                <small class="text-muted">Total Hours</small>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="p-2 bg-warning bg-opacity-10 rounded">
                                                <i class="fas fa-plus-circle text-warning"></i>
                                                <div class="fw-bold text-warning">
                                                    <?php echo $record['overtime_hours'] ?? 0; ?> hrs
                                                </div>
                                                <small class="text-muted">Overtime</small>
                                            </div>
                                        </div>
                                    </div>

                                    <?php if ($record['notes']): ?>
                                        <hr>
                                        <div class="text-center">
                                            <small class="text-muted">
                                                <i class="fas fa-sticky-note me-1"></i>
                                                <?php echo htmlspecialchars($record['notes']); ?>
                                            </small>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-center text-muted py-5">
                            <i class="fas fa-clock fa-3x mb-3"></i>
                            <h5>No Time Records Found</h5>
                            <p>Start tracking your time to see records here.</p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                    <nav aria-label="Time records pagination" class="mt-4">
                        <ul class="pagination justify-content-center">
                            <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $page - 1; ?>">Previous</a>
                            </li>
                            
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                                </li>
                            <?php endfor; ?>
                            
                            <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $page + 1; ?>">Next</a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
            </div>
        </div>

        <!-- DTR Summary -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-chart-bar me-2"></i>DTR Summary</h5>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-md-4">
                                <h3 class="text-primary"><?php echo number_format($monthlySummary['total_hours'] ?? 0, 1); ?></h3>
                                <p class="text-muted">Total Work Hours</p>
                            </div>
                            <div class="col-md-4">
                                <h3 class="text-warning"><?php echo number_format($monthlySummary['total_overtime'] ?? 0, 1); ?></h3>
                                <p class="text-muted">Overtime Hours</p>
                            </div>
                            <div class="col-md-4">
                                <h3 class="text-success"><?php echo $monthlySummary['approved_days'] ?? 0; ?></h3>
                                <p class="text-muted">Approved Days</p>
                            </div>
                        </div>
                        
                        <hr>
                        
                        <div class="row text-center">
                            <div class="col-md-6">
                                <p><strong>Current Month:</strong> <?php echo date('F Y'); ?></p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Employee ID:</strong> <?php echo $_SESSION['employee_id']; ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/app.js"></script>
</body>
</html>
