<?php
require_once 'config/config.php';

echo "Session Status: " . session_status() . PHP_EOL;
echo "Session ID: " . session_id() . PHP_EOL;
echo "Session Save Path: " . session_save_path() . PHP_EOL;

// Test session variables
$_SESSION['test_var'] = 'test_value';
echo "Test session variable set" . PHP_EOL;

// Test isLoggedIn function
echo "isLoggedIn() before login: " . (isLoggedIn() ? 'true' : 'false') . PHP_EOL;

// Simulate login
$_SESSION['user_id'] = 1;
$_SESSION['employee_id'] = 'EMP001';
$_SESSION['role'] = 'manager';

echo "isLoggedIn() after login: " . (isLoggedIn() ? 'true' : 'false') . PHP_EOL;
echo "isManager(): " . (isManager() ? 'true' : 'false') . PHP_EOL;

// Test session write
session_write_close();
session_start();

echo "After session restart:" . PHP_EOL;
echo "- user_id: " . ($_SESSION['user_id'] ?? 'not set') . PHP_EOL;
echo "- employee_id: " . ($_SESSION['employee_id'] ?? 'not set') . PHP_EOL;
echo "- test_var: " . ($_SESSION['test_var'] ?? 'not set') . PHP_EOL;
?>
