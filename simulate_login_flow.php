<?php
/**
 * Simulate exact login flow with session handling
 */

require_once 'config/config.php';

echo "<h2>🔍 Login Flow Simulation</h2>";

// Step 1: Start fresh
if (isset($_GET['restart'])) {
    session_destroy();
    session_start();
    echo "✅ Session restarted<br>";
}

echo "<h3>Current Session Status:</h3>";
echo "Session ID: " . session_id() . "<br>";
echo "Session Active: " . (session_status() === PHP_SESSION_ACTIVE ? 'Yes' : 'No') . "<br>";

if (!empty($_SESSION)) {
    echo "Current Session Data:<br><pre>";
    print_r($_SESSION);
    echo "</pre>";
} else {
    echo "Session is empty<br>";
}

// Step 2: Simulate login process
if (isset($_GET['login'])) {
    echo "<hr><h3>🚀 Simulating Login Process</h3>";
    
    // Get user data (simulate database lookup)
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND status = 'active'");
        $stmt->execute(['admin@7eleven.com']);
        $user = $stmt->fetch();
        
        if ($user) {
            echo "✅ User found: " . $user['first_name'] . " " . $user['last_name'] . "<br>";
            
            // Set session variables exactly like login.php
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['employee_id'] = $user['employee_id'];
            $_SESSION['first_name'] = $user['first_name'];
            $_SESSION['last_name'] = $user['last_name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['department'] = $user['department'];
            
            echo "✅ Session variables set<br>";
            echo "User ID: " . $_SESSION['user_id'] . "<br>";
            echo "Role: " . $_SESSION['role'] . "<br>";
            echo "Session ID: " . session_id() . "<br>";
            
            // Test login functions
            echo "<br><strong>Testing login functions:</strong><br>";
            echo "isLoggedIn(): " . (isLoggedIn() ? '✅ true' : '❌ false') . "<br>";
            echo "isManager(): " . (isManager() ? '✅ true' : '❌ false') . "<br>";
            
            echo "<br><a href='?check=1'>Check Session After Redirect Simulation</a><br>";
            
        } else {
            echo "❌ User not found<br>";
        }
    } catch (Exception $e) {
        echo "❌ Database error: " . $e->getMessage() . "<br>";
    }
}

// Step 3: Check session after "redirect"
if (isset($_GET['check'])) {
    echo "<hr><h3>📋 Checking Session After Redirect</h3>";
    
    echo "Session ID: " . session_id() . "<br>";
    
    if (!empty($_SESSION)) {
        echo "✅ Session data found:<br><pre>";
        print_r($_SESSION);
        echo "</pre>";
        
        echo "isLoggedIn(): " . (isLoggedIn() ? '✅ true' : '❌ false') . "<br>";
        echo "isManager(): " . (isManager() ? '✅ true' : '❌ false') . "<br>";
        
        if (isLoggedIn()) {
            echo "<br>✅ <strong>Login flow would work correctly!</strong><br>";
            echo "User would be redirected to: ";
            if (isManager()) {
                echo BASE_URL . "manager/dashboard.php<br>";
            } else {
                echo BASE_URL . "employee/dashboard.php<br>";
            }
        } else {
            echo "<br>❌ <strong>Login flow would fail!</strong><br>";
        }
    } else {
        echo "❌ Session is empty - session was lost!<br>";
    }
}

echo "<hr><h3>🔧 Actions</h3>";
echo "<a href='?restart=1' style='background: #dc3545; color: white; padding: 8px 16px; text-decoration: none; border-radius: 4px; margin: 5px;'>Restart Session</a>";
echo "<a href='?login=1' style='background: #28a745; color: white; padding: 8px 16px; text-decoration: none; border-radius: 4px; margin: 5px;'>Simulate Login</a>";
echo "<a href='?' style='background: #007bff; color: white; padding: 8px 16px; text-decoration: none; border-radius: 4px; margin: 5px;'>Refresh Status</a>";

echo "<br><br>";
echo "<a href='test_session_persistence.php'>Session Persistence Test</a> | ";
echo "<a href='auth/login.php'>Real Login Page</a> | ";
echo "<a href='manager/debug_dashboard.php'>Manager Debug</a>";
?>
