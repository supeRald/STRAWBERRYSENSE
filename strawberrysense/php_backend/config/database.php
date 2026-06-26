<?php
/**
 * STRAWBERRYSENSE
 * Database Configuration
 * ----------------------------------------------------------------
 * XAMPP defaults: host=localhost, user=root, password=""
 * Adjust these values to match your local MySQL setup.
 */

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'strawberrysense_db');

// Flask AI Engine base URL
define('AI_ENGINE_URL', 'http://localhost:5000');

/**
 * Returns a mysqli connection. Dies with a clear error on failure
 * (visible during thesis demo/defense if MySQL service isn't running).
 */
function get_db_connection(): mysqli {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        die(json_encode([
            'success' => false,
            'error' => 'Database connection failed: ' . $conn->connect_error
        ]));
    }
    $conn->set_charset('utf8mb4');
    return $conn;
}
