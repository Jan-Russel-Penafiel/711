<?php
require_once 'config/config.php';

echo "BASE_URL: " . BASE_URL . PHP_EOL;

// Test redirect URLs
$managerUrl = BASE_URL . 'manager/dashboard.php';
$employeeUrl = BASE_URL . 'employee/dashboard.php';

echo "Manager dashboard URL: $managerUrl" . PHP_EOL;
echo "Employee dashboard URL: $employeeUrl" . PHP_EOL;

// Check if dashboard files exist
$managerFile = __DIR__ . '/manager/dashboard.php';
$employeeFile = __DIR__ . '/employee/dashboard.php';

echo "Manager dashboard exists: " . (file_exists($managerFile) ? 'yes' : 'no') . PHP_EOL;
echo "Employee dashboard exists: " . (file_exists($employeeFile) ? 'yes' : 'no') . PHP_EOL;
?>
