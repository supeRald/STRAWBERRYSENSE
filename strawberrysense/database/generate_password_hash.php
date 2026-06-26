<?php
/**
 * STRAWBERRYSENSE - Password Hash Generator (Utility)
 * ----------------------------------------------------------------
 * Run this ONCE from command line if you ever need to regenerate
 * the demo admin password hash, or to create a new user manually:
 *
 *   php generate_password_hash.php admin123
 *
 * Copy the output into the users.password_hash column via phpMyAdmin
 * or an UPDATE statement.
 */

if ($argc < 2) {
    echo "Usage: php generate_password_hash.php <plain_password>\n";
    exit(1);
}

$plain = $argv[1];
$hash = password_hash($plain, PASSWORD_BCRYPT, ['cost' => 10]);

echo "Plain password: $plain\n";
echo "Bcrypt hash:    $hash\n";
echo "\nVerify check: " . (password_verify($plain, $hash) ? "PASS" : "FAIL") . "\n";
