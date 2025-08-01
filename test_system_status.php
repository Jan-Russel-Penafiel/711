<?php
header('Content-Type: application/json');
require_once 'config/config.php';

try {
    $pdo = getDBConnection();
    
    // Check database connection and user count
    $stmt = $pdo->query('SELECT COUNT(*) as count FROM users');
    $result = $stmt->fetch();
    $userCount = $result['count'];
    
    // Test session functionality
    if (session_status() !== PHP_SESSION_ACTIVE) {
        throw new Exception('Sessions not working');
    }
    
    echo json_encode([
        'status' => 'ok',
        'user_count' => $userCount,
        'session_id' => session_id(),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'error' => $e->getMessage()
    ]);
}
?>
