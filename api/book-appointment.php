<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

// Check if user is logged in as patient
$currentUser = $auth->getCurrentUser();
if (!$currentUser || $currentUser['type'] !== 'user' || $currentUser['role'] !== 'patient') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$patient_id = $currentUser['id'];
$doctor_id = (int)($_POST['doctor_id'] ?? 0);
$date = $_POST['appointment_date'] ?? '';
$time = $_POST['appointment_time'] ?? '';
$symptoms = sanitize($_POST['symptoms'] ?? '');

if (!$doctor_id || !$date || !$time) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

$result = bookAppointment($conn, $patient_id, $doctor_id, $date, $time, $symptoms);
if ($result) {
    echo json_encode(['success' => true, 'appointment_number' => $result]);
} else {
    echo json_encode(['success' => false, 'message' => 'Slot not available']);
}
?>