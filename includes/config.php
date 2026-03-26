<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

// Database configuration
define('DB_HOST', 'localhost');
define('DB_PORT', '5432');
define('DB_NAME', 'doctor_appointment_db_.net');
define('DB_USER', 'root');
define('DB_PASS', 'root@123'); // Change this

// Application configuration
define('SITE_NAME', 'MediBook');
define('SITE_URL', 'http://localhost/doctor-appointment-system');
define('UPLOAD_PATH', __DIR__ . '/../assets/images/');

// Create connection
$conn_string = "host=" . DB_HOST . " port=" . DB_PORT . " dbname=" . DB_NAME . 
               " user=" . DB_USER . " password=" . DB_PASS;
$conn = pg_connect($conn_string);

if (!$conn) {
    die("Database connection failed: " . pg_last_error());
}

// Helper functions
function executeQuery($conn, $sql, $params = []) {
    $result = pg_query_params($conn, $sql, $params);
    if (!$result) {
        error_log("Query error: " . pg_last_error($conn) . " SQL: " . $sql);
        return false;
    }
    return $result;
}

function fetchOne($conn, $sql, $params = []) {
    $result = executeQuery($conn, $sql, $params);
    if ($result && pg_num_rows($result) > 0) {
        return pg_fetch_assoc($result);
    }
    return null;
}

function fetchAll($conn, $sql, $params = []) {
    $result = executeQuery($conn, $sql, $params);
    if ($result) {
        return pg_fetch_all($result) ?: [];
    }
    return [];
}

function sanitize($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}
?>