<?php
require_once 'includes/config.php';

echo "<h1>Database Audit</h1>";

// Check Users table
echo "<h2>Users Table (Admin)</h2>";
$sql = "SELECT email, role, is_active, LEFT(password, 10) as hash_prefix FROM users WHERE role = 'admin'";
$admins = fetchAll($conn, $sql);
echo "<pre>" . print_r($admins, true) . "</pre>";

// Check Doctors table
echo "<h2>Doctors Table</h2>";
$sql = "SELECT email, is_available, LEFT(password, 10) as hash_prefix FROM doctors";
$doctors = fetchAll($conn, $sql);
echo "<pre>" . print_r($doctors, true) . "</pre>";

// Check Patient
echo "<h2>Users Table (Patient)</h2>";
$sql = "SELECT email, role, is_active, LEFT(password, 10) as hash_prefix FROM users WHERE role = 'patient' LIMIT 1";
$patient = fetchAll($conn, $sql);
echo "<pre>" . print_r($patient, true) . "</pre>";
?>
