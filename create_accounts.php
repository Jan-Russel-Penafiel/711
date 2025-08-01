<?php
// Script to create new manager and employee accounts
require_once 'config/config.php';

$success = [];
$errors = [];

try {
    $pdo = getDBConnection();
    
    // New Manager Account
    $managerData = [
        'first_name' => 'Sarah',
        'last_name' => 'Johnson',
        'email' => 'sarah.johnson@7eleven.com',
        'password' => 'password123',
        'role' => 'manager',
        'department' => 'Operations',
        'hourly_rate' => 28.00
    ];
    
    // New Employee Account
    $employeeData = [
        'first_name' => 'Mike',
        'last_name' => 'Rodriguez',
        'email' => 'mike.rodriguez@7eleven.com',
        'password' => 'password123',
        'role' => 'employee',
        'department' => 'Sales',
        'hourly_rate' => 16.50
    ];
    
    $accounts = [
        'Manager' => $managerData,
        'Employee' => $employeeData
    ];
    
    foreach ($accounts as $type => $data) {
        // Check if email already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$data['email']]);
        
        if ($stmt->fetch()) {
            $errors[] = "$type account with email {$data['email']} already exists.";
            continue;
        }
        
        // Generate employee ID
        $employeeId = generateEmployeeId($pdo);
        $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);
        $hireDate = date('Y-m-d');
        
        // Insert new user
        $stmt = $pdo->prepare("
            INSERT INTO users (employee_id, first_name, last_name, email, password, department, hire_date, hourly_rate, role, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')
        ");
        
        $result = $stmt->execute([
            $employeeId,
            $data['first_name'],
            $data['last_name'],
            $data['email'],
            $hashedPassword,
            $data['department'],
            $hireDate,
            $data['hourly_rate'],
            $data['role']
        ]);
        
        if ($result) {
            $success[] = "$type account created successfully:
                - Employee ID: $employeeId
                - Name: {$data['first_name']} {$data['last_name']}
                - Email: {$data['email']}
                - Password: {$data['password']}
                - Role: {$data['role']}
                - Department: {$data['department']}
                - Hourly Rate: $" . number_format($data['hourly_rate'], 2);
        } else {
            $errors[] = "Failed to create $type account.";
        }
    }
    
} catch (PDOException $e) {
    $errors[] = 'Database error: ' . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create New Accounts - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .container {
            padding: 50px 15px;
        }
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        .card-header {
            background: linear-gradient(45deg, #ff6b35, #f7931e);
            color: white;
            border-radius: 15px 15px 0 0 !important;
            text-align: center;
            padding: 20px;
        }
        .btn-primary {
            background: linear-gradient(45deg, #667eea, #764ba2);
            border: none;
            border-radius: 25px;
            padding: 10px 30px;
        }
        .alert {
            border-radius: 10px;
            border: none;
        }
        .success-item {
            background: #f8f9fa;
            border-left: 4px solid #28a745;
            padding: 15px;
            margin: 10px 0;
            border-radius: 5px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h2 class="mb-0">
                            <i class="fas fa-user-plus me-2"></i>
                            Account Creation Results
                        </h2>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($success)): ?>
                            <div class="alert alert-success">
                                <h5><i class="fas fa-check-circle me-2"></i>Successfully Created Accounts:</h5>
                                <?php foreach ($success as $message): ?>
                                    <div class="success-item">
                                        <pre style="margin: 0; white-space: pre-wrap; font-family: inherit;"><?php echo htmlspecialchars($message); ?></pre>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($errors)): ?>
                            <div class="alert alert-danger">
                                <h5><i class="fas fa-exclamation-triangle me-2"></i>Errors:</h5>
                                <ul class="mb-0">
                                    <?php foreach ($errors as $error): ?>
                                        <li><?php echo htmlspecialchars($error); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                        
                        <div class="text-center mt-4">
                            <a href="auth/login.php" class="btn btn-primary">
                                <i class="fas fa-sign-in-alt me-2"></i>Go to Login Page
                            </a>
                            <a href="index.php" class="btn btn-secondary ms-2">
                                <i class="fas fa-home me-2"></i>Go to Home
                            </a>
                        </div>
                        
                        <?php if (!empty($success)): ?>
                            <div class="mt-4">
                                <div class="alert alert-info">
                                    <h6><i class="fas fa-info-circle me-2"></i>Login Instructions:</h6>
                                    <p class="mb-2">You can now use these credentials to log in:</p>
                                    <ul class="mb-0">
                                        <li><strong>Manager:</strong> sarah.johnson@7eleven.com / password123</li>
                                        <li><strong>Employee:</strong> mike.rodriguez@7eleven.com / password123</li>
                                    </ul>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
