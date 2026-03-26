<?php
require_once __DIR__ . '/config.php';

function getAllDoctors($conn) {
    $sql = "SELECT d.*, 
            COALESCE(AVG(r.rating), 0) as avg_rating,
            COUNT(DISTINCT r.review_id) as total_reviews
            FROM doctors d
            LEFT JOIN reviews r ON d.doctor_id = r.doctor_id
            WHERE d.is_available = true
            GROUP BY d.doctor_id
            ORDER BY avg_rating DESC";
    return fetchAll($conn, $sql);
}

function getDoctorById($conn, $doctor_id) {
    $sql = "SELECT * FROM doctors WHERE doctor_id = $1";
    return fetchOne($conn, $sql, [$doctor_id]);
}

function getAvailableSlots($conn, $doctor_id, $date) {
    // Get doctor's schedule for that day
    $day_of_week = date('w', strtotime($date));
    $sql = "SELECT * FROM doctor_schedule WHERE doctor_id = $1 AND day_of_week = $2 AND is_available = true";
    $schedule = fetchOne($conn, $sql, [$doctor_id, $day_of_week]);
    if (!$schedule) return [];
    
    // Get booked appointments
    $sql = "SELECT appointment_time FROM appointments 
            WHERE doctor_id = $1 AND appointment_date = $2 AND status != 'cancelled'";
    $booked = fetchAll($conn, $sql, [$doctor_id, $date]);
    $bookedTimes = array_column($booked, 'appointment_time');
    
    // Generate slots (30 min intervals)
    $slots = [];
    $start = strtotime($schedule['start_time']);
    $end = strtotime($schedule['end_time']);
    $break_start = $schedule['break_start'] ? strtotime($schedule['break_start']) : null;
    $break_end = $schedule['break_end'] ? strtotime($schedule['break_end']) : null;
    
    for ($time = $start; $time < $end; $time += 1800) { // 30 min
        $time_str = date('H:i:s', $time);
        // Skip break
        if ($break_start && $time >= $break_start && $time < $break_end) continue;
        // Skip if booked
        if (!in_array($time_str, $bookedTimes)) {
            $slots[] = $time_str;
        }
    }
    return $slots;
}

function bookAppointment($conn, $patient_id, $doctor_id, $date, $time, $symptoms = '') {
    // Check if slot still available
    $sql = "SELECT appointment_id FROM appointments 
            WHERE doctor_id = $1 AND appointment_date = $2 AND appointment_time = $3 AND status != 'cancelled'";
    if (fetchOne($conn, $sql, [$doctor_id, $date, $time])) {
        return false;
    }
    
    // Generate appointment number
    $appointment_number = 'APT' . date('Ymd') . str_pad(rand(1, 999), 3, '0', STR_PAD_LEFT);
    
    // Get doctor's fee
    $doctor = getDoctorById($conn, $doctor_id);
    $fee = $doctor ? $doctor['consultation_fee'] : 0;
    
    $sql = "INSERT INTO appointments (appointment_number, patient_id, doctor_id, appointment_date, appointment_time, symptoms, payment_amount) 
            VALUES ($1, $2, $3, $4, $5, $6, $7)";
    $result = executeQuery($conn, $sql, [$appointment_number, $patient_id, $doctor_id, $date, $time, $symptoms, $fee]);
    
    if ($result) {
        // Create notification for doctor
        $notify_sql = "INSERT INTO notifications (doctor_id, title, message, type) 
                      VALUES ($1, 'New Appointment', 'New appointment booked for " . date('d M Y', strtotime($date)) . " at " . date('h:i A', strtotime($time)) . "', 'appointment')";
        executeQuery($conn, $notify_sql, [$doctor_id]);
        return $appointment_number;
    }
    return false;
}

function getPatientAppointments($conn, $patient_id, $status = null) {
    $sql = "SELECT a.*, d.full_name as doctor_name, d.specialization, d.profile_image as doctor_image
            FROM appointments a
            JOIN doctors d ON a.doctor_id = d.doctor_id
            WHERE a.patient_id = $1";
    if ($status) {
        $sql .= " AND a.status = '" . pg_escape_string($conn, $status) . "'";
    }
    $sql .= " ORDER BY a.appointment_date DESC, a.appointment_time DESC";
    return fetchAll($conn, $sql, [$patient_id]);
}

function getDoctorAppointments($conn, $doctor_id, $date = null) {
    $sql = "SELECT a.*, u.full_name as patient_name, u.phone, u.profile_image as patient_image
            FROM appointments a
            JOIN users u ON a.patient_id = u.user_id
            WHERE a.doctor_id = $1";
    if ($date) {
        $sql .= " AND a.appointment_date = '" . pg_escape_string($conn, $date) . "'";
    }
    $sql .= " ORDER BY a.appointment_date DESC, a.appointment_time DESC";
    return fetchAll($conn, $sql, [$doctor_id]);
}

function cancelAppointment($conn, $appointment_id, $user_id, $user_type) {
    // Verify ownership
    if ($user_type == 'patient') {
        $sql = "SELECT patient_id FROM appointments WHERE appointment_id = $1";
        $apt = fetchOne($conn, $sql, [$appointment_id]);
        if (!$apt || $apt['patient_id'] != $user_id) return false;
    } elseif ($user_type == 'doctor') {
        $sql = "SELECT doctor_id FROM appointments WHERE appointment_id = $1";
        $apt = fetchOne($conn, $sql, [$appointment_id]);
        if (!$apt || $apt['doctor_id'] != $user_id) return false;
    }
    
    $sql = "UPDATE appointments SET status = 'cancelled' WHERE appointment_id = $1";
    return executeQuery($conn, $sql, [$appointment_id]) !== false;
}
?>