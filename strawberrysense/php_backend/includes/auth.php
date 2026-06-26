<?php
/**
 * STRAWBERRYSENSE
 * Session & Auth Helper
 */

function start_secure_session(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function require_login(): void {
    start_secure_session();
    if (!isset($_SESSION['user_id'])) {
		header('Location: /strawberrysense/frontend/pages/login.php');
        exit;
    }
}

function current_farm_id(): int {
    start_secure_session();
    return isset($_SESSION['farm_id']) ? (int)$_SESSION['farm_id'] : 1;
}
