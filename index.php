<?php
session_start();

// Redirect based on login status and role
if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    switch ($_SESSION['role']) {
        case 'admin':
            header('Location: admin/index.php');
            exit;
        case 'operator':
            header('Location: operator/index.php');
            exit;
        case 'passenger':
            header('Location: passenger/index.php');
            exit;
    }
}

// If not logged in, redirect to login
header('Location: auth/login.php');
exit;
?>