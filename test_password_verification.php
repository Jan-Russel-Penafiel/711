<?php
require_once 'config/config.php';

try {
    $pdo = getDBConnection();
    
    // Test password verification for existing users
    $testCredentials = [
        ['admin@7eleven.com', 'password'],
        ['john.doe@7eleven.com', 'password']
    ];
    
    foreach ($testCredentials as $creds) {
        $email = $creds[0];
        $password = $creds[1];
        
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND status = 'active'");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user) {
            echo "User found: $email" . PHP_EOL;
            echo "Stored hash: " . substr($user['password'], 0, 20) . "..." . PHP_EOL;
            
            if (password_verify($password, $user['password'])) {
                echo "✓ Password verification successful for $email" . PHP_EOL;
            } else {
                echo "✗ Password verification failed for $email" . PHP_EOL;
                // Test if it's a plain text password (old systems)
                if ($password === $user['password']) {
                    echo "  - Password is stored as plain text!" . PHP_EOL;
                }
            }
        } else {
            echo "✗ User not found: $email" . PHP_EOL;
        }
        echo "---" . PHP_EOL;
    }
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage() . PHP_EOL;
}
?>
