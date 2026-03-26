<?php
require_once '../includes/config.php';

header('Content-Type: application/json');

if (!isset($_GET['doctor_id'])) {
    echo json_encode(['error' => 'Doctor ID required']);
    exit;
}

$doctor_id = (int)$_GET['doctor_id'];

// Get doctor's schedule
$sql = "SELECT * FROM doctor_schedule WHERE doctor_id = $1 AND is_available = true ORDER BY day_of_week, start_time";
$schedule = fetchAll($conn, $sql, [$doctor_id]);

// Get booked appointments for the next 30 days
$sql = "SELECT appointment_date, appointment_time FROM appointments 
        WHERE doctor_id = $1 AND appointment_date >= CURRENT_DATE 
        AND appointment_date <= CURRENT_DATE + interval '30 days'
        AND status != 'cancelled'";
$booked = fetchAll($conn, $sql, [$doctor_id]);

$bookedSlots = [];
foreach ($booked as $b) {
    $date = $b['appointment_date'];
    $time = substr($b['appointment_time'], 0, 5);
    if (!isset($bookedSlots[$date])) {
        $bookedSlots[$date] = [];
    }
    $bookedSlots[$date][] = $time;
}

echo json_encode([
    'schedule' => $schedule,
    'booked' => $bookedSlots
]);
?>