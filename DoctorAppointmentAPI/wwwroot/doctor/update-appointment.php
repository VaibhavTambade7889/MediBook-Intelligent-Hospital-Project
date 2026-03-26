<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
$currentUser = $auth->getCurrentUser();
if (!$currentUser || $currentUser['type'] !== 'doctor') { header('Location: login.php'); exit; }
$id = (int)$_GET['id'];
$status = $_GET['status'];
$sql = "UPDATE appointments SET status = $1 WHERE appointment_id = $2 AND doctor_id = $3";
executeQuery($conn, $sql, [$status, $id, $currentUser['id']]);
header('Location: appointments.php');
exit;