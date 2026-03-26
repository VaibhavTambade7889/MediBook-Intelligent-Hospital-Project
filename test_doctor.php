<?php
require_once 'includes/config.php';

$email = 'sarah.johnson@example.com'; // Replace with the email you're using
$password = 'password123'; // The password you're typing

$sql = "SELECT * FROM doctors WHERE email = $1";
$result = pg_query_params($conn, $sql, [$email]);
$doctor = pg_fetch_assoc($result);

if ($doctor) {
    echo "✅ Doctor found: " . $doctor['full_name'] . "<br>";
    if (password_verify($password, $doctor['password'])) {
        echo "✅ Password is correct!";
    } else {
        echo "❌ Password is incorrect.";
    }
} else {
    echo "❌ No doctor found with email: $email";
}
?>