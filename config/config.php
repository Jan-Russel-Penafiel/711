<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'etts_7eleven');

// Application configuration
define('BASE_URL', 'http://localhost/711/');
define('APP_NAME', '7-Eleven ETTS');

// Session configuration

// Timezone
date_default_timezone_set('Asia/Manila');

// Database connection
function getDBConnection() {
    try {
        $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $pdo;
    } catch(PDOException $e) {
        die("Database connection failed: " . $e->getMessage());
    }
}

// Session configuration
ini_set('session.cookie_lifetime', 3600); // 1 hour
ini_set('session.gc_maxlifetime', 3600);
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 0); // Set to 0 for localhost, 1 for HTTPS
ini_set('session.cookie_samesite', 'Lax');
ini_set('session.use_strict_mode', 1);

// Ensure session save path is writable
$sessionPath = session_save_path();
if (empty($sessionPath)) {
    $sessionPath = sys_get_temp_dir();
    session_save_path($sessionPath);
}

// Start session if not already started
if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    session_start();
}

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['employee_id']);
}

// Check if user is manager
function isManager() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'manager';
}

// Redirect if not logged in
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . 'auth/login.php');
        exit();
    }
}

// Redirect if not manager
function requireManager() {
    requireLogin();
    if (!isManager()) {
        header('Location: ' . BASE_URL . 'employee/dashboard.php');
        exit();
    }
}

// Sanitize input
function sanitizeInput($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

// Format time for display
function formatTime($time) {
    if ($time) {
        return date('h:i A', strtotime($time));
    }
    return '-';
}

// Format date for display
function formatDate($date) {
    if ($date) {
        return date('M d, Y', strtotime($date));
    }
    return '-';
}

// Calculate time difference in hours
function calculateHours($start, $end) {
    if ($start && $end) {
        $startTime = strtotime($start);
        $endTime = strtotime($end);
        
        // Handle overnight shifts
        if ($endTime < $startTime) {
            $endTime += 24 * 60 * 60; // Add 24 hours
        }
        
        $diff = $endTime - $startTime;
        return round($diff / 3600, 2); // Convert to hours
    }
    return 0;
}

// Generate employee ID
function generateEmployeeId($pdo) {
    $stmt = $pdo->prepare("SELECT employee_id FROM users ORDER BY id DESC LIMIT 1");
    $stmt->execute();
    $lastEmployee = $stmt->fetch();
    
    if ($lastEmployee) {
        $lastNumber = intval(substr($lastEmployee['employee_id'], 3));
        $newNumber = $lastNumber + 1;
        return 'EMP' . str_pad($newNumber, 3, '0', STR_PAD_LEFT);
    } else {
        return 'EMP001';
    }
}

// Show alert message
function showAlert($message, $type = 'info') {
    $_SESSION['alert'] = [
        'message' => $message,
        'type' => $type
    ];
}

// Display alert message
function displayAlert() {
    if (isset($_SESSION['alert'])) {
        $alert = $_SESSION['alert'];
        echo '<div class="alert alert-' . $alert['type'] . ' alert-dismissible fade show" role="alert">';
        echo $alert['message'];
        echo '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
        echo '</div>';
        unset($_SESSION['alert']);
    }
}
?>
