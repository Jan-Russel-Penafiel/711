<?php
/**
 * Debug script to check session and login flow
 */
require_once 'config/config.php';

echo "<h3>Session Debug Information</h3>";
echo "<pre>";

echo "=== SESSION STATUS ===\n";
echo "Session ID: " . session_id() . "\n";
echo "Session Status: " . session_status() . "\n";
echo "Session Started: " . (session_status() === PHP_SESSION_ACTIVE ? 'Yes' : 'No') . "\n";

echo "\n=== SESSION DATA ===\n";
if (!empty($_SESSION)) {
    foreach ($_SESSION as $key => $value) {
        echo "$key: $value\n";
    }
} else {
    echo "Session is empty\n";
}

echo "\n=== LOGIN CHECK FUNCTIONS ===\n";
echo "isLoggedIn(): " . (isLoggedIn() ? 'true' : 'false') . "\n";
echo "isManager(): " . (isManager() ? 'true' : 'false') . "\n";

echo "\n=== REQUIRED SESSION VARIABLES ===\n";
$requiredVars = ['user_id', 'employee_id'];
foreach ($requiredVars as $var) {
    $value = $_SESSION[$var] ?? 'NOT SET';
    $status = isset($_SESSION[$var]) ? '✓' : '✗';
    echo "$status $var: $value\n";
}

echo "\n=== DATABASE CHECK ===\n";
try {
    $pdo = getDBConnection();
    echo "✓ Database connection successful\n";
    
    if (isset($_SESSION['user_id'])) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
        
        if ($user) {
            echo "✓ User found in database\n";
            echo "  - Name: " . $user['first_name'] . " " . $user['last_name'] . "\n";
            echo "  - Email: " . $user['email'] . "\n";
            echo "  - Role: " . $user['role'] . "\n";
            echo "  - Status: " . $user['status'] . "\n";
        } else {
            echo "✗ User not found in database\n";
        }
    } else {
        echo "⚠ No user_id in session to check\n";
    }
} catch (Exception $e) {
    echo "✗ Database error: " . $e->getMessage() . "\n";
}

echo "\n=== CONSTANTS ===\n";
echo "BASE_URL: " . BASE_URL . "\n";

echo "\n=== REDIRECT URLS ===\n";
echo "Manager Dashboard: " . BASE_URL . "manager/dashboard.php\n";
echo "Employee Dashboard: " . BASE_URL . "employee/dashboard.php\n";
echo "Login Page: " . BASE_URL . "auth/login.php\n";

echo "</pre>";

echo "<h3>Quick Actions</h3>";
echo "<a href='auth/login.php' class='btn btn-primary'>Go to Login</a> ";
echo "<a href='manager/dashboard.php' class='btn btn-info'>Manager Dashboard</a> ";
echo "<a href='employee/dashboard.php' class='btn btn-success'>Employee Dashboard</a> ";
echo "<a href='auth/logout.php' class='btn btn-danger'>Logout</a>";

echo "<style>
body { font-family: Arial, sans-serif; margin: 20px; }
pre { background: #f5f5f5; padding: 15px; border-radius: 5px; }
.btn { display: inline-block; padding: 8px 16px; margin: 5px; text-decoration: none; border-radius: 4px; color: white; }
.btn-primary { background: #007bff; }
.btn-info { background: #17a2b8; }
.btn-success { background: #28a745; }
.btn-danger { background: #dc3545; }
</style>";
?>
