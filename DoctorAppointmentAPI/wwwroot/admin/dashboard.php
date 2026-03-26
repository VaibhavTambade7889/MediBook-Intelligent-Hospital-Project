<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

$currentUser = $auth->getCurrentUser();
if (!$currentUser || $currentUser['type'] !== 'user' || $currentUser['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

// Get counts
$total_patients = fetchOne($conn, "SELECT COUNT(*) as count FROM users WHERE role='patient'")['count'];
$total_doctors = fetchOne($conn, "SELECT COUNT(*) as count FROM doctors")['count'];
$total_appointments = fetchOne($conn, "SELECT COUNT(*) as count FROM appointments")['count'];
$revenue = fetchOne($conn, "SELECT SUM(payment_amount) as total FROM appointments WHERE status='completed'")['total'] ?? 0;

// Recent appointments
$sql = "SELECT a.*, u.full_name as patient_name, d.full_name as doctor_name
        FROM appointments a
        JOIN users u ON a.patient_id = u.user_id
        JOIN doctors d ON a.doctor_id = d.doctor_id
        ORDER BY a.created_at DESC
        LIMIT 10";
$recent_appointments = fetchAll($conn, $sql);

// Top doctors
$sql = "SELECT d.*, COUNT(a.appointment_id) as appointment_count
        FROM doctors d
        LEFT JOIN appointments a ON d.doctor_id = a.doctor_id
        GROUP BY d.doctor_id
        ORDER BY appointment_count DESC
        LIMIT 5";
$top_doctors = fetchAll($conn, $sql);
?>
<?php
$page_title = 'Admin Dashboard';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<div class="dashboard-hero admin-hero">
    <div class="hero-text">
        <h1>Admin Dashboard ✨</h1>
        <p>Welcome back, <?php echo htmlspecialchars($currentUser['name']); ?>! Here's your system overview.</p>
    </div>
    <div class="hero-icon">
        <i class="fas fa-shield-alt"></i>
    </div>
</div>

<div class="dashboard-stats-grid">
    <div class="dashboard-stat-card">
        <div class="stat-icon-wrapper stat-purple">
            <i class="fas fa-users"></i>
        </div>
        <div class="stat-details">
            <h3><?php echo $total_patients; ?></h3>
            <p>Patients</p>
        </div>
    </div>
    <div class="dashboard-stat-card">
        <div class="stat-icon-wrapper stat-green">
            <i class="fas fa-user-md"></i>
        </div>
        <div class="stat-details">
            <h3><?php echo $total_doctors; ?></h3>
            <p>Doctors</p>
        </div>
    </div>
    <div class="dashboard-stat-card">
        <div class="stat-icon-wrapper stat-orange">
            <i class="fas fa-calendar-check"></i>
        </div>
        <div class="stat-details">
            <h3><?php echo $total_appointments; ?></h3>
            <p>Appointments</p>
        </div>
    </div>
    <div class="dashboard-stat-card">
        <div class="stat-icon-wrapper stat-red">
            <i class="fas fa-dollar-sign"></i>
        </div>
        <div class="stat-details">
            <h3>$<?php echo number_format($revenue, 2); ?></h3>
            <p>Revenue</p>
        </div>
    </div>
</div>

<h2 style="margin-bottom: 1rem;">Quick Actions</h2>
<div style="display: flex; gap: 1rem; margin-bottom: 2rem;">
    <a href="manage-doctors.php" class="btn btn-secondary"><i class="fas fa-plus-circle"></i> Add Doctor</a>
    <a href="manage-appointments.php" class="btn btn-secondary"><i class="fas fa-edit"></i> Manage Appointments</a>
    <a href="reports.php" class="btn btn-secondary"><i class="fas fa-chart-bar"></i> Reports</a>
    <a href="settings.php" class="btn btn-secondary"><i class="fas fa-cog"></i> Settings</a>
</div>

        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 2rem;">
            <!-- Recent Appointments -->
            <div class="table-wrapper">
                <h2><i class="fas fa-clock text-gradient"></i> Recent Appointments</h2>
                <div style="overflow-x: auto;">
                    <table class="modern-table">
                        <thead>
                            <tr><th>ID</th><th>Patient</th><th>Doctor</th><th>Date</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_appointments as $apt): ?>
                            <tr>
                                <td>#<?php echo $apt['appointment_id']; ?></td>
                                <td><?php echo htmlspecialchars($apt['patient_name']); ?></td>
                                <td>Dr. <?php echo htmlspecialchars($apt['doctor_name']); ?></td>
                                <td><?php echo date('d M Y', strtotime($apt['appointment_date'])); ?></td>
                                <td><span class="badge badge-<?php echo $apt['status']; ?>"><?php echo ucfirst($apt['status']); ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Top Doctors -->
            <div class="table-wrapper">
                <h2><i class="fas fa-star text-gradient"></i> Top Doctors</h2>
                <div style="overflow-x: auto;">
                    <table class="modern-table">
                        <thead><tr><th>Doctor</th><th>Appts</th></tr></thead>
                        <tbody>
                            <?php foreach ($top_doctors as $doc): ?>
                            <tr>
                                <td>
                                    <strong>Dr. <?php echo htmlspecialchars($doc['full_name']); ?></strong><br>
                                    <span style="font-size: 0.85rem; color: var(--text-muted);"><?php echo $doc['specialization']; ?></span>
                                </td>
                                <td><strong><?php echo $doc['appointment_count']; ?></strong></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

<?php require_once '../includes/footer.php'; ?>