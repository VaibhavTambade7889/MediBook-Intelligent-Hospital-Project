<?php
require_once 'includes/config.php';

$email = 'rajtambade1760@gmail.com'; // replace with the email you're using
$password = 'Rajtambade@7889'; // the password you're typing

$sql = "SELECT * FROM users WHERE email = $1 AND role='patient'";
$result = pg_query_params($conn, $sql, [$email]);
$patient = pg_fetch_assoc($result);

if ($patient) {
    echo "✅ Patient found: " . $patient['full_name'] . "<br>";
    if (password_verify($password, $patient['password'])) {
        echo "✅ Password is correct!";
    } else {
        echo "❌ Password is incorrect.";
    }
} else {
    echo "❌ No patient found with email: $email";
}
?>