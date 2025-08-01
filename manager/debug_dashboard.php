<?php
/**
 * Debug version of manager dashboard to check what's happening
 */

echo "<h2>Manager Dashboard Debug</h2>";

// Step 1: Include config
require_once '../config/config.php';
echo "✓ Config loaded<br>";

// Step 2: Check session
echo "<h3>Session Status:</h3>";
echo "Session ID: " . session_id() . "<br>";
echo "Session Status: " . session_status() . "<br>";
echo "Session Active: " . (session_status() === PHP_SESSION_ACTIVE ? 'Yes' : 'No') . "<br>";
echo "Headers Sent: " . (headers_sent() ? 'Yes' : 'No') . "<br>";

echo "<h3>Session Configuration:</h3>";
echo "Cookie Lifetime: " . ini_get('session.cookie_lifetime') . " seconds<br>";
echo "GC Max Lifetime: " . ini_get('session.gc_maxlifetime') . " seconds<br>";
echo "Save Path: " . session_save_path() . "<br>";

echo "<h3>Session Data:</h3>";
if (!empty($_SESSION)) {
    echo "<pre>";
    print_r($_SESSION);
    echo "</pre>";
} else {
    echo "❌ Session is empty!<br>";
}

// Step 3: Check login functions
echo "<h3>Login Check:</h3>";
echo "isLoggedIn(): " . (isLoggedIn() ? '✅ true' : '❌ false') . "<br>";
echo "isManager(): " . (isManager() ? '✅ true' : '❌ false') . "<br>";

// Step 4: Test requireManager function
echo "<h3>Access Control Test:</h3>";
if (!isLoggedIn()) {
    echo "❌ Not logged in - would redirect to: " . BASE_URL . "auth/login.php<br>";
} elseif (!isManager()) {
    echo "❌ Not manager - would redirect to: " . BASE_URL . "employee/dashboard.php<br>";
} else {
    echo "✅ Access granted - Manager dashboard can load<br>";
}

echo "<br><h3>Quick Actions:</h3>";
echo "<a href='../auth/login.php'>Login Page</a> | ";
echo "<a href='../debug_session.php'>Full Session Debug</a> | ";
echo "<a href='../simulate_login_flow.php'>Login Flow Test</a> | ";
echo "<a href='../test_session_persistence.php'>Session Persistence Test</a> | ";
echo "<a href='dashboard.php'>Real Manager Dashboard</a>";
?>
