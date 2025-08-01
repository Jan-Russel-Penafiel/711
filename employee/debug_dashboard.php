<?php
/**
 * Debug version of employee dashboard to check what's happening
 */

echo "<h2>Employee Dashboard Debug</h2>";

// Step 1: Include config
require_once '../config/config.php';
echo "✓ Config loaded<br>";

// Step 2: Check session
echo "<h3>Session Status:</h3>";
echo "Session ID: " . session_id() . "<br>";
echo "Session Status: " . session_status() . "<br>";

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

// Step 4: Test requireLogin function
echo "<h3>Access Control Test:</h3>";
if (!isLoggedIn()) {
    echo "❌ Not logged in - would redirect to: " . BASE_URL . "auth/login.php<br>";
} else {
    echo "✅ Access granted - Employee dashboard can load<br>";
}

echo "<br><h3>Quick Actions:</h3>";
echo "<a href='../auth/login.php'>Login Page</a> | ";
echo "<a href='../debug_session.php'>Full Session Debug</a> | ";
echo "<a href='dashboard.php'>Real Employee Dashboard</a>";
?>
