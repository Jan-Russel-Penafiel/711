<?php
require_once 'config/config.php';

// Simulate a login POST request
$_POST['login'] = '1';
$_POST['email'] = 'admin@7eleven.com';
$_POST['password'] = 'password';

$email = sanitizeInput($_POST['email']);
$password = $_POST['password'];

echo "Testing login for: $email" . PHP_EOL;

try {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND status = 'active'");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password'])) {
        echo "✓ Authentication successful!" . PHP_EOL;
        
        // Set session variables
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['employee_id'] = $user['employee_id'];
        $_SESSION['first_name'] = $user['first_name'];
        $_SESSION['last_name'] = $user['last_name'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['department'] = $user['department'];
        
        echo "Session variables set:" . PHP_EOL;
        echo "- User ID: " . $_SESSION['user_id'] . PHP_EOL;
        echo "- Employee ID: " . $_SESSION['employee_id'] . PHP_EOL;
        echo "- Name: " . $_SESSION['first_name'] . " " . $_SESSION['last_name'] . PHP_EOL;
        echo "- Role: " . $_SESSION['role'] . PHP_EOL;
        
        // Test isLoggedIn function
        echo "isLoggedIn(): " . (isLoggedIn() ? 'true' : 'false') . PHP_EOL;
        
        // Determine redirect
        if ($user['role'] === 'manager') {
            echo "Would redirect to: " . BASE_URL . 'manager/dashboard.php' . PHP_EOL;
        } else {
            echo "Would redirect to: " . BASE_URL . 'employee/dashboard.php' . PHP_EOL;
        }
        
    } else {
        echo "✗ Authentication failed!" . PHP_EOL;
    }
} catch (PDOException $e) {
    echo "Database error: " . $e->getMessage() . PHP_EOL;
}
?>
