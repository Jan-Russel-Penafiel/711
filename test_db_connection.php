<?php
require_once 'config/config.php';

try {
    $pdo = getDBConnection();
    echo 'Database connection successful!' . PHP_EOL;
    
    // Check if users table exists and has data
    $stmt = $pdo->query('SELECT COUNT(*) as count FROM users');
    $result = $stmt->fetch();
    echo 'Users in database: ' . $result['count'] . PHP_EOL;
    
    // List existing users
    $stmt = $pdo->query('SELECT employee_id, email, role FROM users');
    while ($user = $stmt->fetch()) {
        echo 'User: ' . $user['employee_id'] . ' - ' . $user['email'] . ' (' . $user['role'] . ')' . PHP_EOL;
    }
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage() . PHP_EOL;
}
?>
