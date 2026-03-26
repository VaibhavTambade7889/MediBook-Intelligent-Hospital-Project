<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

$currentUser = $auth->getCurrentUser();
if (!$currentUser || $currentUser['type'] !== 'user' || $currentUser['role'] !== 'patient') {
    header('Location: ../login.php');
    exit;
}

$appointment_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($appointment_id) {
    $cancelled = cancelAppointment($conn, $appointment_id, $currentUser['id'], 'patient');
    if ($cancelled) {
        $_SESSION['message'] = 'Appointment cancelled successfully.';
    }
    else {
        $_SESSION['error'] = 'Unable to cancel appointment.';
    }
}
header('Location: my-appointments.php');
exit;
?>