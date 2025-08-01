<?php
/**
 * Comprehensive session diagnostics and fix
 */

echo "<h1>🔧 Session Diagnostics & Fix Tool</h1>";

// Force session start if needed
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

echo "<h2>📊 Current System Status</h2>";
echo "<table border='1' cellpadding='10' style='border-collapse: collapse;'>";
echo "<tr><td><strong>PHP Version</strong></td><td>" . PHP_VERSION . "</td></tr>";
echo "<tr><td><strong>Session Status</strong></td><td>" . session_status() . " (" . (session_status() === PHP_SESSION_ACTIVE ? 'ACTIVE' : 'INACTIVE') . ")</td></tr>";
echo "<tr><td><strong>Session ID</strong></td><td>" . session_id() . "</td></tr>";
echo "<tr><td><strong>Session Name</strong></td><td>" . session_name() . "</td></tr>";
echo "<tr><td><strong>Session Save Path</strong></td><td>" . session_save_path() . "</td></tr>";
echo "<tr><td><strong>Cookie Domain</strong></td><td>" . ini_get('session.cookie_domain') . "</td></tr>";
echo "<tr><td><strong>Cookie Path</strong></td><td>" . ini_get('session.cookie_path') . "</td></tr>";
echo "<tr><td><strong>Cookie Lifetime</strong></td><td>" . ini_get('session.cookie_lifetime') . " seconds</td></tr>";
echo "<tr><td><strong>Use Cookies</strong></td><td>" . (ini_get('session.use_cookies') ? 'Yes' : 'No') . "</td></tr>";
echo "<tr><td><strong>Headers Sent</strong></td><td>" . (headers_sent() ? 'Yes' : 'No') . "</td></tr>";
echo "</table>";

echo "<h2>🧪 Session Test Actions</h2>";

// Test 1: Set test session data
if (isset($_GET['test1'])) {
    $_SESSION['test_data'] = 'Session Test Data - ' . date('Y-m-d H:i:s');
    $_SESSION['test_number'] = rand(1000, 9999);
    echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px;'>";
    echo "✅ Test session data set:<br>";
    echo "Data: " . $_SESSION['test_data'] . "<br>";
    echo "Number: " . $_SESSION['test_number'] . "<br>";
    echo "Session ID: " . session_id() . "<br>";
    echo "</div>";
}

// Test 2: Check if session data persists
if (isset($_GET['test2'])) {
    echo "<div style='background: " . (isset($_SESSION['test_data']) ? '#d4edda' : '#f8d7da') . "; padding: 15px; border-radius: 5px;'>";
    if (isset($_SESSION['test_data'])) {
        echo "✅ Session data persisted successfully!<br>";
        echo "Data: " . $_SESSION['test_data'] . "<br>";
        echo "Number: " . $_SESSION['test_number'] . "<br>";
        echo "Session ID: " . session_id() . "<br>";
    } else {
        echo "❌ Session data was lost!<br>";
        echo "Session ID: " . session_id() . "<br>";
        echo "This indicates a session configuration problem.<br>";
    }
    echo "</div>";
}

// Test 3: Simulate login and redirect
if (isset($_GET['test3'])) {
    require_once 'config/config.php';
    
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND status = 'active'");
        $stmt->execute(['admin@7eleven.com']);
        $user = $stmt->fetch();
        
        if ($user) {
            // Set session variables like login does
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['employee_id'] = $user['employee_id'];
            $_SESSION['first_name'] = $user['first_name'];
            $_SESSION['last_name'] = $user['last_name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['department'] = $user['department'];
            
            echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px;'>";
            echo "✅ Login simulation completed!<br>";
            echo "User: " . $_SESSION['first_name'] . " " . $_SESSION['last_name'] . "<br>";
            echo "Role: " . $_SESSION['role'] . "<br>";
            echo "Session ID: " . session_id() . "<br>";
            echo "</div>";
        } else {
            echo "<div style='background: #f8d7da; padding: 15px; border-radius: 5px;'>";
            echo "❌ User not found in database<br>";
            echo "</div>";
        }
    } catch (Exception $e) {
        echo "<div style='background: #f8d7da; padding: 15px; border-radius: 5px;'>";
        echo "❌ Database error: " . $e->getMessage() . "<br>";
        echo "</div>";
    }
}

// Test 4: Check login status
if (isset($_GET['test4'])) {
    require_once 'config/config.php';
    
    echo "<div style='background: #e2e3e5; padding: 15px; border-radius: 5px;'>";
    echo "<strong>Login Status Check:</strong><br>";
    echo "isLoggedIn(): " . (isLoggedIn() ? '✅ true' : '❌ false') . "<br>";
    echo "isManager(): " . (isManager() ? '✅ true' : '❌ false') . "<br>";
    
    if (isLoggedIn()) {
        echo "User ID: " . ($_SESSION['user_id'] ?? 'not set') . "<br>";
        echo "Employee ID: " . ($_SESSION['employee_id'] ?? 'not set') . "<br>";
        echo "Name: " . ($_SESSION['first_name'] ?? 'not set') . " " . ($_SESSION['last_name'] ?? 'not set') . "<br>";
        echo "Role: " . ($_SESSION['role'] ?? 'not set') . "<br>";
        
        $dashboardUrl = isManager() ? 'manager/dashboard.php' : 'employee/dashboard.php';
        echo "<br><strong>Would redirect to:</strong> " . $dashboardUrl . "<br>";
    } else {
        echo "<br><strong>Would redirect to:</strong> auth/login.php<br>";
    }
    echo "</div>";
}

// Clear test data
if (isset($_GET['clear'])) {
    unset($_SESSION['test_data']);
    unset($_SESSION['test_number']);
    echo "<div style='background: #fff3cd; padding: 15px; border-radius: 5px;'>";
    echo "✅ Test session data cleared<br>";
    echo "</div>";
}

// Show current session data
echo "<h2>📋 Current Session Data</h2>";
if (!empty($_SESSION)) {
    echo "<pre style='background: #f8f9fa; padding: 15px; border-radius: 5px;'>";
    print_r($_SESSION);
    echo "</pre>";
} else {
    echo "<div style='background: #f8d7da; padding: 15px; border-radius: 5px;'>";
    echo "❌ Session is empty";
    echo "</div>";
}

// Action buttons
echo "<h2>🎯 Test Actions</h2>";
echo "<div style='margin: 10px 0;'>";
echo "<a href='?test1=1' style='background: #007bff; color: white; padding: 10px 15px; text-decoration: none; border-radius: 5px; margin: 5px;'>1. Set Test Data</a>";
echo "<a href='?test2=1' style='background: #28a745; color: white; padding: 10px 15px; text-decoration: none; border-radius: 5px; margin: 5px;'>2. Check Persistence</a>";
echo "<a href='?test3=1' style='background: #17a2b8; color: white; padding: 10px 15px; text-decoration: none; border-radius: 5px; margin: 5px;'>3. Simulate Login</a>";
echo "<a href='?test4=1' style='background: #ffc107; color: black; padding: 10px 15px; text-decoration: none; border-radius: 5px; margin: 5px;'>4. Check Login Status</a>";
echo "<a href='?clear=1' style='background: #dc3545; color: white; padding: 10px 15px; text-decoration: none; border-radius: 5px; margin: 5px;'>Clear Test Data</a>";
echo "<a href='?' style='background: #6c757d; color: white; padding: 10px 15px; text-decoration: none; border-radius: 5px; margin: 5px;'>Refresh</a>";
echo "</div>";

echo "<h2>🔗 Navigation</h2>";
echo "<a href='auth/login.php'>Login Page</a> | ";
echo "<a href='manager/debug_dashboard.php'>Manager Debug</a> | ";
echo "<a href='employee/debug_dashboard.php'>Employee Debug</a>";

echo "<h2>💡 Recommended Test Sequence</h2>";
echo "<ol>";
echo "<li>Click <strong>'1. Set Test Data'</strong> - This sets test session variables</li>";
echo "<li>Click <strong>'2. Check Persistence'</strong> - This checks if session data survives a page reload</li>";
echo "<li>Click <strong>'3. Simulate Login'</strong> - This simulates the actual login process</li>";
echo "<li>Click <strong>'4. Check Login Status'</strong> - This tests the login functions</li>";
echo "</ol>";

echo "<div style='background: #d1ecf1; padding: 15px; border-radius: 5px; margin-top: 20px;'>";
echo "<h3>🎯 Expected Results:</h3>";
echo "<ul>";
echo "<li>Step 1 should show test data was set</li>";
echo "<li>Step 2 should show the same test data (session persisted)</li>";
echo "<li>Step 3 should show user login simulation completed</li>";
echo "<li>Step 4 should show isLoggedIn() = true and correct role</li>";
echo "</ul>";
echo "<p><strong>If any step fails, it indicates where the session problem occurs.</strong></p>";
echo "</div>";
?>
