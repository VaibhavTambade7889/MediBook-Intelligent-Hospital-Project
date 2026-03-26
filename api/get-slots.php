<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isset($_GET['doctor_id']) || !isset($_GET['date'])) {
    echo json_encode([]);
    exit;
}

$doctor_id = (int)$_GET['doctor_id'];
$date = $_GET['date'];

$slots = getAvailableSlots($conn, $doctor_id, $date);
echo json_encode($slots);
?>