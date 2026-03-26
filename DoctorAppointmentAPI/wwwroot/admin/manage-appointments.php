<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

$currentUser = $auth->getCurrentUser();
if (!$currentUser || $currentUser['type'] !== 'user' || $currentUser['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

// Handle status update
if (isset($_POST['update_status'])) {
    $apt_id = (int)$_POST['appointment_id'];
    $status = $_POST['status'];
    $sql = "UPDATE appointments SET status = $1 WHERE appointment_id = $2";
    executeQuery($conn, $sql, [$status, $apt_id]);
    header('Location: manage-appointments.php');
    exit;
}

// Fetch all appointments with doctor and patient names
$sql = "SELECT a.*, 
               d.full_name as doctor_name, d.specialization,
               u.full_name as patient_name, u.phone as patient_phone
        FROM appointments a
        JOIN doctors d ON a.doctor_id = d.doctor_id
        JOIN users u ON a.patient_id = u.user_id
        ORDER BY a.appointment_date DESC, a.appointment_time DESC";
$appointments = fetchAll($conn, $sql);
?>
<?php
$page_title = 'Manage Appointments';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<div class="dashboard-header-title" style="margin-bottom: 2rem;">
    <h1 style="font-size: 2.5rem;"><i class="fas fa-calendar-check text-gradient"></i> Manage Appointments</h1>
</div>

        <div class="table-wrapper">
            <div style="overflow-x: auto;">
                <table class="modern-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Appt. No.</th>
                            <th>Patient</th>
                            <th>Doctor</th>
                            <th>Date & Time</th>
                            <th>Status & Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($appointments as $apt): ?>
                        <tr>
                            <td>#<?php echo $apt['appointment_id']; ?></td>
                            <td><strong><?php echo $apt['appointment_number']; ?></strong></td>
                            <td>
                                <div><?php echo htmlspecialchars($apt['patient_name']); ?></div>
                                <small class="text-muted"><?php echo $apt['patient_phone']; ?></small>
                            </td>
                            <td>
                                <div>Dr. <?php echo htmlspecialchars($apt['doctor_name']); ?></div>
                                <span class="badge badge-completed" style="font-size: 0.7rem;"><?php echo $apt['specialization']; ?></span>
                            </td>
                            <td>
                                <div><i class="fas fa-calendar-day text-muted"></i> <?php echo date('d M Y', strtotime($apt['appointment_date'])); ?></div>
                                <div><i class="fas fa-clock text-muted"></i> <?php echo date('h:i A', strtotime($apt['appointment_time'])); ?></div>
                            </td>
                            <td>
                                <form method="POST" style="display:inline; display: flex; align-items: center; gap: 0.5rem;">
                                    <input type="hidden" name="appointment_id" value="<?php echo $apt['appointment_id']; ?>">
                                    <input type="hidden" name="update_status" value="1">
                                    <select name="status" class="form-control" style="padding: 0.4rem; font-size: 0.85rem; width: auto;" onchange="this.form.submit()">
                                        <option value="pending" <?php echo $apt['status']=='pending'?'selected':''; ?>>Pending</option>
                                        <option value="confirmed" <?php echo $apt['status']=='confirmed'?'selected':''; ?>>Confirmed</option>
                                        <option value="completed" <?php echo $apt['status']=='completed'?'selected':''; ?>>Completed</option>
                                        <option value="cancelled" <?php echo $apt['status']=='cancelled'?'selected':''; ?>>Cancelled</option>
                                    </select>
                                    <span class="badge badge-<?php echo $apt['status']; ?>">
                                        <?php echo ucfirst($apt['status']); ?>
                                    </span>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

<?php require_once '../includes/footer.php'; ?>