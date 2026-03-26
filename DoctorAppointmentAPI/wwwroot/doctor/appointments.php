<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

$currentUser = $auth->getCurrentUser();
if (!$currentUser || $currentUser['type'] !== 'doctor') {
    header('Location: login.php');
    exit;
}

$doctor_id = $currentUser['id'];
$appointments = getDoctorAppointments($conn, $doctor_id);

// Group by date
$grouped = [];
foreach ($appointments as $apt) {
    $date = $apt['appointment_date'];
    if (!isset($grouped[$date])) {
        $grouped[$date] = [];
    }
    $grouped[$date][] = $apt;
}
ksort($grouped); // sort by date ascending
?>
<?php
$page_title = 'My Patients / Appointments';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<div class="dashboard-header-title" style="margin-bottom: 2rem;">
    <h1 style="font-size: 2.5rem;"><i class="fas fa-calendar-check text-gradient"></i> My Patients' Appointments</h1>
    <p class="text-muted">Manage your bookings and mark them as completed.</p>
</div>

        <?php if (empty($appointments)): ?>
            <div class="alert alert-info"><i class="fas fa-info-circle"></i> No appointments booked yet.</div>
        <?php else: ?>
            <?php foreach ($grouped as $date => $dayApps): ?>
                <div style="margin-bottom: 3rem; animation: fadeInUp 0.6s ease;">
                    <div style="display: inline-flex; align-items: center; gap: 0.5rem; background: linear-gradient(135deg, var(--primary), var(--primary-light)); color: white; padding: 0.5rem 1.5rem; border-radius: var(--radius-pill); font-weight: 600; margin-bottom: 1.5rem; margin-top: 1rem; box-shadow: var(--shadow-md);">
                        <i class="fas fa-calendar-day"></i> <?php echo date('l, d M Y', strtotime($date)); ?>
                    </div>
                    
                    <div class="table-wrapper" style="padding: 0;">
                        <table class="modern-table">
                            <thead>
                                <tr>
                                    <th>Time</th>
                                    <th>Patient</th>
                                    <th>Phone</th>
                                    <th>Symptoms</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($dayApps as $apt): ?>
                                <tr>
                                    <td><strong><?php echo date('h:i A', strtotime($apt['appointment_time'])); ?></strong></td>
                                    <td><?php echo htmlspecialchars($apt['patient_name']); ?></td>
                                    <td><?php echo $apt['phone']; ?></td>
                                    <td><span style="display: inline-block; max-width: 200px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="<?php echo htmlspecialchars($apt['symptoms']); ?>"><?php echo htmlspecialchars($apt['symptoms'] ?: '—'); ?></span></td>
                                    <td>
                                        <span class="badge badge-<?php echo $apt['status']; ?>">
                                            <?php echo ucfirst($apt['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div style="display: flex; gap: 0.5rem;">
                                        <?php if ($apt['status'] == 'pending'): ?>
                                            <a href="update-appointment.php?id=<?php echo $apt['appointment_id']; ?>&status=confirmed" class="btn btn-success" style="padding: 0.4rem 0.8rem; font-size: 0.85rem;"><i class="fas fa-check"></i> Confirm</a>
                                            <a href="update-appointment.php?id=<?php echo $apt['appointment_id']; ?>&status=cancelled" class="btn btn-secondary" style="padding: 0.4rem 0.8rem; font-size: 0.85rem;" onclick="return confirm('Cancel this appointment?')">Cancel</a>
                                        <?php elseif ($apt['status'] == 'confirmed'): ?>
                                            <a href="update-appointment.php?id=<?php echo $apt['appointment_id']; ?>&status=completed" class="btn btn-primary" style="padding: 0.4rem 0.8rem; font-size: 0.85rem;"><i class="fas fa-check-double"></i> Mark Completed</a>
                                        <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

<?php require_once '../includes/footer.php'; ?>