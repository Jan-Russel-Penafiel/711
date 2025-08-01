<?php
require_once '../config/config.php';
requireManager();

$pdo = getDBConnection();

// Handle employee management actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add_employee') {
        $firstName = sanitizeInput($_POST['first_name']);
        $lastName = sanitizeInput($_POST['last_name']);
        $email = sanitizeInput($_POST['email']);
        $department = sanitizeInput($_POST['department']);
        $hourlyRate = floatval($_POST['hourly_rate']);
        $password = password_hash('password123', PASSWORD_DEFAULT); // Default password
        
        try {
            // Check if email exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            
            if ($stmt->fetch()) {
                showAlert('Email address already exists.', 'danger');
            } else {
                $employeeId = generateEmployeeId($pdo);
                $stmt = $pdo->prepare("
                    INSERT INTO users (employee_id, first_name, last_name, email, password, department, hire_date, hourly_rate) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$employeeId, $firstName, $lastName, $email, $password, $department, date('Y-m-d'), $hourlyRate]);
                showAlert('Employee added successfully! Default password: password123', 'success');
            }
        } catch (PDOException $e) {
            showAlert('Error adding employee.', 'danger');
        }
        
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit();
    }
    
    if ($action === 'update_employee') {
        $userId = (int)$_POST['user_id'];
        $firstName = sanitizeInput($_POST['first_name']);
        $lastName = sanitizeInput($_POST['last_name']);
        $email = sanitizeInput($_POST['email']);
        $department = sanitizeInput($_POST['department']);
        $hourlyRate = floatval($_POST['hourly_rate']);
        $status = $_POST['status'];
        
        try {
            $stmt = $pdo->prepare("
                UPDATE users 
                SET first_name = ?, last_name = ?, email = ?, department = ?, hourly_rate = ?, status = ?
                WHERE id = ? AND role = 'employee'
            ");
            $stmt->execute([$firstName, $lastName, $email, $department, $hourlyRate, $status, $userId]);
            showAlert('Employee updated successfully!', 'success');
        } catch (PDOException $e) {
            showAlert('Error updating employee.', 'danger');
        }
        
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit();
    }
}

// Get all employees
$stmt = $pdo->prepare("
    SELECT u.*, 
           (SELECT COUNT(*) FROM time_records tr WHERE tr.employee_id = u.employee_id AND tr.date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)) as records_count,
           (SELECT SUM(total_hours) FROM time_records tr WHERE tr.employee_id = u.employee_id AND tr.date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) AND tr.status = 'approved') as month_hours
    FROM users u 
    WHERE u.role = 'employee' 
    ORDER BY u.status ASC, u.first_name ASC
");
$stmt->execute();
$employees = $stmt->fetchAll();

// Get departments for filter
$departments = ['Sales', 'Kitchen', 'Maintenance', 'Security', 'Management'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employees - <?php echo APP_NAME; ?></title>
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
                        <a class="nav-link active" href="employees.php">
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
        
        <!-- Header with Add Button -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-users me-2"></i>Employee Management</h2>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addEmployeeModal">
                <i class="fas fa-user-plus me-2"></i>Add New Employee
            </button>
        </div>

        <!-- Employee Stats -->
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-number"><?php echo count(array_filter($employees, fn($e) => $e['status'] === 'active')); ?></div>
                    <div class="stat-label">Active Employees</div>
                </div>
            </div>
            
            <div class="col-md-3 mb-3">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-user-clock"></i>
                    </div>
                    <div class="stat-number"><?php echo count(array_filter($employees, fn($e) => $e['status'] === 'inactive')); ?></div>
                    <div class="stat-label">Inactive Employees</div>
                </div>
            </div>
            
            <div class="col-md-3 mb-3">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-building"></i>
                    </div>
                    <div class="stat-number"><?php echo count(array_unique(array_column($employees, 'department'))); ?></div>
                    <div class="stat-label">Departments</div>
                </div>
            </div>
            
            <div class="col-md-3 mb-3">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <div class="stat-number"><?php echo array_sum(array_column($employees, 'records_count')); ?></div>
                    <div class="stat-label">Total Records (30d)</div>
                </div>
            </div>
        </div>

        <!-- Employees Table -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-list me-2"></i>Employee List</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped" id="employeesTable">
                        <thead>
                            <tr>
                                <th>Employee ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Department</th>
                                <th>Hourly Rate</th>
                                <th>Hire Date</th>
                                <th>Month Hours</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($employees as $employee): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo $employee['employee_id']; ?></strong>
                                    </td>
                                    <td>
                                        <strong><?php echo $employee['first_name'] . ' ' . $employee['last_name']; ?></strong>
                                    </td>
                                    <td><?php echo $employee['email']; ?></td>
                                    <td>
                                        <span class="badge bg-secondary"><?php echo $employee['department']; ?></span>
                                    </td>
                                    <td>
                                        <strong>$<?php echo number_format($employee['hourly_rate'], 2); ?></strong>
                                    </td>
                                    <td><?php echo formatDate($employee['hire_date']); ?></td>
                                    <td>
                                        <?php if ($employee['month_hours']): ?>
                                            <span class="text-success"><strong><?php echo number_format($employee['month_hours'], 1); ?> hrs</strong></span>
                                        <?php else: ?>
                                            <span class="text-muted">0 hrs</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?php echo $employee['status'] === 'active' ? 'success' : 'warning'; ?>">
                                            <?php echo ucfirst($employee['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-outline-primary" onclick="editEmployee(<?php echo htmlspecialchars(json_encode($employee)); ?>)">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <a href="employee-details.php?id=<?php echo $employee['id']; ?>" class="btn btn-outline-info">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Employee Modal -->
    <div class="modal fade" id="addEmployeeModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-user-plus me-2"></i>Add New Employee</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add_employee">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="first_name" class="form-label">First Name</label>
                                <input type="text" class="form-control" name="first_name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="last_name" class="form-label">Last Name</label>
                                <input type="text" class="form-control" name="last_name" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" name="email" required>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="department" class="form-label">Department</label>
                                <select class="form-control" name="department" required>
                                    <option value="">Select Department</option>
                                    <?php foreach ($departments as $dept): ?>
                                        <option value="<?php echo $dept; ?>"><?php echo $dept; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="hourly_rate" class="form-label">Hourly Rate ($)</label>
                                <input type="number" class="form-control" name="hourly_rate" step="0.01" min="0" value="15.00" required>
                            </div>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            Default password will be set to "password123". Employee should change it on first login.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Employee</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Employee Modal -->
    <div class="modal fade" id="editEmployeeModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-user-edit me-2"></i>Edit Employee</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="update_employee">
                        <input type="hidden" name="user_id" id="edit_user_id">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="edit_first_name" class="form-label">First Name</label>
                                <input type="text" class="form-control" name="first_name" id="edit_first_name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_last_name" class="form-label">Last Name</label>
                                <input type="text" class="form-control" name="last_name" id="edit_last_name" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="edit_email" class="form-label">Email</label>
                            <input type="email" class="form-control" name="email" id="edit_email" required>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="edit_department" class="form-label">Department</label>
                                <select class="form-control" name="department" id="edit_department" required>
                                    <?php foreach ($departments as $dept): ?>
                                        <option value="<?php echo $dept; ?>"><?php echo $dept; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_hourly_rate" class="form-label">Hourly Rate ($)</label>
                                <input type="number" class="form-control" name="hourly_rate" id="edit_hourly_rate" step="0.01" min="0" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="edit_status" class="form-label">Status</label>
                            <select class="form-control" name="status" id="edit_status" required>
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Employee</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/app.js"></script>
    
    <script>
        function editEmployee(employee) {
            document.getElementById('edit_user_id').value = employee.id;
            document.getElementById('edit_first_name').value = employee.first_name;
            document.getElementById('edit_last_name').value = employee.last_name;
            document.getElementById('edit_email').value = employee.email;
            document.getElementById('edit_department').value = employee.department;
            document.getElementById('edit_hourly_rate').value = employee.hourly_rate;
            document.getElementById('edit_status').value = employee.status;
            
            new bootstrap.Modal(document.getElementById('editEmployeeModal')).show();
        }
    </script>
</body>
</html>
