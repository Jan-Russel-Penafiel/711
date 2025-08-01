<?php
require_once 'config/config.php';

// Redirect to login if not logged in
if (!isLoggedIn()) {
    header('Location: auth/login.php');
    exit();
}

// Redirect based on role
if (isManager()) {
    header('Location: manager/dashboard.php');
} else {
    header('Location: employee/dashboard.php');
}
exit();
?>
