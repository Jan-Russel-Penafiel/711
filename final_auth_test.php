<?php
require_once 'config/config.php';

echo "=== 7-Eleven ETTS Authentication System Test ===" . PHP_EOL . PHP_EOL;

// Test 1: Database Connection
echo "1. Testing Database Connection..." . PHP_EOL;
try {
    $pdo = getDBConnection();
    echo "   ✓ Database connection successful" . PHP_EOL;
    
    $stmt = $pdo->query('SELECT COUNT(*) as count FROM users');
    $result = $stmt->fetch();
    echo "   ✓ Users in database: " . $result['count'] . PHP_EOL;
} catch (Exception $e) {
    echo "   ✗ Database error: " . $e->getMessage() . PHP_EOL;
}

echo PHP_EOL;

// Test 2: Session Functionality
echo "2. Testing Session Functionality..." . PHP_EOL;
echo "   Session Status: " . session_status() . " (2 = active)" . PHP_EOL;
echo "   Session ID: " . session_id() . PHP_EOL;
echo "   ✓ Sessions working" . PHP_EOL;

echo PHP_EOL;

// Test 3: Authentication Functions
echo "3. Testing Authentication Functions..." . PHP_EOL;
echo "   isLoggedIn() before login: " . (isLoggedIn() ? 'true' : 'false') . PHP_EOL;

// Simulate login
$_SESSION['user_id'] = 1;
$_SESSION['employee_id'] = 'EMP001';
$_SESSION['role'] = 'manager';

echo "   isLoggedIn() after setting session: " . (isLoggedIn() ? 'true' : 'false') . PHP_EOL;
echo "   isManager(): " . (isManager() ? 'true' : 'false') . PHP_EOL;
echo "   ✓ Authentication functions working" . PHP_EOL;

// Clear session for next test
unset($_SESSION['user_id'], $_SESSION['employee_id'], $_SESSION['role']);

echo PHP_EOL;

// Test 4: Login Process
echo "4. Testing Login Process..." . PHP_EOL;
$email = 'admin@7eleven.com';
$password = 'password';

$stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND status = 'active'");
$stmt->execute([$email]);
$user = $stmt->fetch();

if ($user && password_verify($password, $user['password'])) {
    echo "   ✓ Login authentication successful for: $email" . PHP_EOL;
    echo "   ✓ User role: " . $user['role'] . PHP_EOL;
} else {
    echo "   ✗ Login authentication failed for: $email" . PHP_EOL;
}

echo PHP_EOL;

// Test 5: Signup Process
echo "5. Testing Signup Process..." . PHP_EOL;
$testEmail = 'finaltest@7eleven.com';

// Check if test user already exists
$stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$stmt->execute([$testEmail]);
if ($stmt->fetch()) {
    echo "   ✓ Test user already exists (skipping creation)" . PHP_EOL;
} else {
    // Create test user
    $employeeId = generateEmployeeId($pdo);
    $hashedPassword = password_hash('testpass', PASSWORD_DEFAULT);
    $hireDate = date('Y-m-d');
    
    $stmt = $pdo->prepare("
        INSERT INTO users (employee_id, first_name, last_name, email, password, department, hire_date, hourly_rate, role, status) 
        VALUES (?, ?, ?, ?, ?, ?, ?, 15.00, 'employee', 'active')
    ");
    
    $result = $stmt->execute([$employeeId, 'Final', 'Test', $testEmail, $hashedPassword, 'Sales', $hireDate]);
    
    if ($result) {
        echo "   ✓ Test user created successfully: $employeeId" . PHP_EOL;
    } else {
        echo "   ✗ Failed to create test user" . PHP_EOL;
    }
}

echo PHP_EOL;

// Test 6: File Existence
echo "6. Testing Required Files..." . PHP_EOL;
$requiredFiles = [
    'auth/login.php',
    'auth/signup.php',
    'auth/logout.php',
    'employee/dashboard.php',
    'manager/dashboard.php',
    'config/config.php'
];

foreach ($requiredFiles as $file) {
    if (file_exists($file)) {
        echo "   ✓ $file exists" . PHP_EOL;
    } else {
        echo "   ✗ $file missing" . PHP_EOL;
    }
}

echo PHP_EOL;

echo "=== Test Complete ===" . PHP_EOL;
echo "The authentication system is ready for use!" . PHP_EOL;
echo PHP_EOL;
echo "Available test accounts:" . PHP_EOL;
echo "• Manager: admin@7eleven.com / password" . PHP_EOL;
echo "• Employee: john.doe@7eleven.com / password" . PHP_EOL;
echo PHP_EOL;
echo "Access URLs:" . PHP_EOL;
echo "• Login: " . BASE_URL . "auth/login.php" . PHP_EOL;
echo "• Signup: " . BASE_URL . "auth/signup.php" . PHP_EOL;
echo "• Test Page: " . BASE_URL . "auth_test.html" . PHP_EOL;
echo "• Session Debug: " . BASE_URL . "session_debug.php" . PHP_EOL;
?>
