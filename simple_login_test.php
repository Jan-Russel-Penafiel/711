<?php
/**
 * Simple login test to verify the exact issue
 */

// Start session first
session_start();

// Include config after session is started
require_once 'config/config.php';

echo "<!DOCTYPE html><html><head><title>Login Test</title></head><body>";
echo "<h2>🔍 Simple Login Test</h2>";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['test_login'])) {
    $email = $_POST['email'];
    $password = $_POST['password'];
    
    echo "<h3>Login Process:</h3>";
    
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND status = 'active'");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            echo "✅ User authenticated successfully<br>";
            echo "Session ID before setting variables: " . session_id() . "<br>";
            
            // Set session variables
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['employee_id'] = $user['employee_id'];
            $_SESSION['first_name'] = $user['first_name'];
            $_SESSION['last_name'] = $user['last_name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['department'] = $user['department'];
            
            echo "✅ Session variables set<br>";
            echo "Session ID after setting variables: " . session_id() . "<br>";
            
            // Test login functions immediately
            echo "isLoggedIn(): " . (isLoggedIn() ? '✅ true' : '❌ false') . "<br>";
            echo "isManager(): " . (isManager() ? '✅ true' : '❌ false') . "<br>";
            
            // Show redirect URL
            $redirectUrl = $user['role'] === 'manager' ? 'manager/dashboard.php' : 'employee/dashboard.php';
            echo "<br><strong>Would redirect to:</strong> $redirectUrl<br>";
            
            echo "<br><a href='$redirectUrl' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to Dashboard</a>";
            echo " <a href='manager/debug_dashboard.php' style='background: #17a2b8; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin-left: 10px;'>Debug Dashboard</a>";
            
        } else {
            echo "❌ Invalid credentials<br>";
        }
    } catch (Exception $e) {
        echo "❌ Error: " . $e->getMessage() . "<br>";
    }
    
    echo "<hr>";
}

echo "<h3>Session Status:</h3>";
echo "Session ID: " . session_id() . "<br>";
echo "Session Status: " . session_status() . " (" . (session_status() === PHP_SESSION_ACTIVE ? 'ACTIVE' : 'INACTIVE') . ")<br>";

if (!empty($_SESSION)) {
    echo "<h4>Current Session Data:</h4><pre>";
    print_r($_SESSION);
    echo "</pre>";
} else {
    echo "Session is empty<br>";
}

echo "<h3>Quick Login Test:</h3>";
echo "<form method='POST'>";
echo "<table>";
echo "<tr><td>Email:</td><td><input type='email' name='email' value='admin@7eleven.com' required></td></tr>";
echo "<tr><td>Password:</td><td><input type='password' name='password' value='password' required></td></tr>";
echo "<tr><td colspan='2'><button type='submit' name='test_login' style='background: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 5px;'>Test Login</button></td></tr>";
echo "</table>";
echo "</form>";

echo "<br><h3>Navigation:</h3>";
echo "<a href='auth/login.php'>Real Login Page</a> | ";
echo "<a href='session_diagnostics.php'>Session Diagnostics</a> | ";
echo "<a href='manager/debug_dashboard.php'>Manager Debug</a>";

echo "</body></html>";
?>
