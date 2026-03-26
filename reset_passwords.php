<?php
require_once __DIR__ . '/includes/config.php';

$new_pwd = 'password123';
$hash = password_hash($new_pwd, PASSWORD_DEFAULT);

// Update Users
$sql1 = "UPDATE users SET password = $1";
$r1 = executeQuery($conn, $sql1, [$hash]);

// Update Doctors
$sql2 = "UPDATE doctors SET password = $1";
$r2 = executeQuery($conn, $sql2, [$hash]);

if ($r1 && $r2) {
    echo "SUCCESS: All users and doctors have had their password reset to: password123\n";
} else {
    echo "ERROR: Failed to update passwords.\n";
}
?>
