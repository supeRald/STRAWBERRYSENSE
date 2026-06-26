<?php
/**
 * SMART STRAWBERRYSENSE - Entry Point
 * Redirects to login (or dashboard if already authenticated).
 */
require_once __DIR__ . '/php_backend/includes/auth.php';
start_secure_session();

if (isset($_SESSION['user_id'])) {
    header('Location: frontend/pages/dashboard.php');
} else {
    header('Location: frontend/pages/login.php');
}
exit;
