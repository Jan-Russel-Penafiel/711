<?php
require_once 'config/config.php';

// Simulate a signup POST request
$_POST['signup'] = '1';
$_POST['first_name'] = 'Test';
$_POST['last_name'] = 'User';
$_POST['email'] = 'testuser@7eleven.com';
$_POST['password'] = 'password123';
$_POST['confirm_password'] = 'password123';
$_POST['department'] = 'Sales';

$firstName = sanitizeInput($_POST['first_name']);
$lastName = sanitizeInput($_POST['last_name']);
$email = sanitizeInput($_POST['email']);
$password = $_POST['password'];
$confirmPassword = $_POST['confirm_password'];
$department = sanitizeInput($_POST['department']);

echo "Testing signup for: $firstName $lastName ($email)" . PHP_EOL;

// Validation
if (empty($firstName) || empty($lastName) || empty($email) || empty($password) || empty($confirmPassword) || empty($department)) {
    echo "✗ Validation failed: Empty fields" . PHP_EOL;
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo "✗ Validation failed: Invalid email" . PHP_EOL;
} elseif ($password !== $confirmPassword) {
    echo "✗ Validation failed: Password mismatch" . PHP_EOL;
} elseif (strlen($password) < 6) {
    echo "✗ Validation failed: Password too short" . PHP_EOL;
} else {
    echo "✓ Validation passed" . PHP_EOL;
    
    try {
        $pdo = getDBConnection();
        
        // Check if email already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        
        if ($stmt->fetch()) {
            echo "✗ Email already exists" . PHP_EOL;
        } else {
            echo "✓ Email is available" . PHP_EOL;
            
            // Create new user
            $employeeId = generateEmployeeId($pdo);
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $hireDate = date('Y-m-d');
            
            echo "Generated Employee ID: $employeeId" . PHP_EOL;
            echo "Hashed password: " . substr($hashedPassword, 0, 20) . "..." . PHP_EOL;
            
            $stmt = $pdo->prepare("
                INSERT INTO users (employee_id, first_name, last_name, email, password, department, hire_date, hourly_rate, role, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, 15.00, 'employee', 'active')
            ");
            
            $result = $stmt->execute([$employeeId, $firstName, $lastName, $email, $hashedPassword, $department, $hireDate]);
            
            if ($result) {
                echo "✓ User created successfully!" . PHP_EOL;
                
                // Verify the user was created
                $stmt = $pdo->prepare("SELECT * FROM users WHERE employee_id = ?");
                $stmt->execute([$employeeId]);
                $newUser = $stmt->fetch();
                
                if ($newUser) {
                    echo "User details:" . PHP_EOL;
                    echo "- ID: " . $newUser['id'] . PHP_EOL;
                    echo "- Employee ID: " . $newUser['employee_id'] . PHP_EOL;
                    echo "- Name: " . $newUser['first_name'] . " " . $newUser['last_name'] . PHP_EOL;
                    echo "- Email: " . $newUser['email'] . PHP_EOL;
                    echo "- Department: " . $newUser['department'] . PHP_EOL;
                    echo "- Role: " . $newUser['role'] . PHP_EOL;
                }
            } else {
                echo "✗ Failed to create user" . PHP_EOL;
            }
        }
    } catch (PDOException $e) {
        echo "Database error: " . $e->getMessage() . PHP_EOL;
    }
}
?>
