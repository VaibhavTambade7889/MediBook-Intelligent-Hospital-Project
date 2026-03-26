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

// Get today's appointments
$today = date('Y-m-d');
$sql = "SELECT a.*, u.full_name as patient_name, u.phone, u.profile_image as patient_image
        FROM appointments a
        JOIN users u ON a.patient_id = u.user_id
        WHERE a.doctor_id = $1 AND a.appointment_date = $2
        ORDER BY a.appointment_time ASC";
$today_appointments = fetchAll($conn, $sql, [$doctor_id, $today]);

// Get stats
$total_patients = fetchOne($conn, "SELECT COUNT(*) as count FROM appointments WHERE doctor_id = $1", [$doctor_id])['count'];
$completed = fetchOne($conn, "SELECT COUNT(*) as count FROM appointments WHERE doctor_id = $1 AND status = 'completed'", [$doctor_id])['count'];
$upcoming = fetchOne($conn, "SELECT COUNT(*) as count FROM appointments WHERE doctor_id = $1 AND appointment_date >= CURRENT_DATE AND status != 'cancelled'", [$doctor_id])['count'];

// Get recent reviews
$sql = "SELECT r.*, u.full_name as patient_name FROM reviews r
        JOIN users u ON r.patient_id = u.user_id
        WHERE r.doctor_id = $1
        ORDER BY r.created_at DESC
        LIMIT 5";
$reviews = fetchAll($conn, $sql, [$doctor_id]);

// Average rating
$avg_rating = fetchOne($conn, "SELECT COALESCE(AVG(rating),0) as avg FROM reviews WHERE doctor_id = $1", [$doctor_id])['avg'];
?>
<?php
$page_title = 'Doctor Dashboard';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<div class="dashboard-hero doctor-hero">
    <div class="hero-text">
        <h1>Dr. <?php echo htmlspecialchars($currentUser['name']); ?> 👋</h1>
        <p><i class="fas fa-stethoscope"></i> <?php echo htmlspecialchars($currentUser['specialization']); ?> | Managing <?php echo $total_patients; ?> total patients.</p>
    </div>
    <div class="hero-icon">
        <i class="fas fa-user-md"></i>
    </div>
</div>
<div class="dashboard-stats-grid">
    <div class="dashboard-stat-card">
        <div class="stat-icon-wrapper stat-green">
            <i class="fas fa-calendar-day"></i>
        </div>
        <div class="stat-details">
            <h3><?php echo count($today_appointments); ?></h3>
            <p>Today</p>
        </div>
    </div>
    <div class="dashboard-stat-card">
        <div class="stat-icon-wrapper stat-purple">
            <i class="fas fa-clock"></i>
        </div>
        <div class="stat-details">
            <h3><?php echo $upcoming; ?></h3>
            <p>Upcoming</p>
        </div>
    </div>
    <div class="dashboard-stat-card">
        <div class="stat-icon-wrapper stat-orange">
            <i class="fas fa-check-circle"></i>
        </div>
        <div class="stat-details">
            <h3><?php echo $completed; ?></h3>
            <p>Completed</p>
        </div>
    </div>
    <div class="dashboard-stat-card">
        <div class="stat-icon-wrapper stat-red">
            <i class="fas fa-star"></i>
        </div>
        <div class="stat-details">
            <h3><?php echo number_format($avg_rating, 1); ?></h3>
            <p>Avg Rating</p>
        </div>
    </div>
</div>

        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 2rem;">
            <!-- Today's Schedule -->
            <div class="glass-card">
                <h3 style="margin-bottom: 1.5rem;"><i class="fas fa-clock text-gradient"></i> Today's Schedule (<?php echo date('d M Y'); ?>)</h3>
                <?php if (empty($today_appointments)): ?>
                    <div class="alert alert-info" style="margin: 0;"><i class="fas fa-info-circle"></i> No appointments scheduled for today. Take a breather!</div>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; gap: 1rem;">
                    <?php foreach ($today_appointments as $apt): ?>
                        <div style="display: flex; align-items: center; padding: 1.25rem; background: #EEF2F6; border-radius: var(--radius-lg); transition: var(--transition-fast);">
                            <span class="badge badge-completed" style="margin-right: 1.5rem; font-size: 1rem; padding: 0.5rem 1rem;">
                                <?php echo date('h:i A', strtotime($apt['appointment_time'])); ?>
                            </span>
                            <div style="flex:1;">
                                <strong style="font-size: 1.1rem; color: var(--text-main);"><?php echo htmlspecialchars($apt['patient_name']); ?></strong><br>
                                <small class="text-muted"><i class="fas fa-phone-alt"></i> <?php echo $apt['phone']; ?></small>
                            </div>
                            <div style="display: flex; flex-direction: column; align-items: flex-end; gap: 0.5rem;">
                                <span class="badge badge-<?php echo $apt['status']; ?>"><?php echo ucfirst($apt['status']); ?></span>
                                <?php if($apt['status'] == 'confirmed'): ?>
                                    <a href="update-appointment.php?id=<?php echo $apt['appointment_id']; ?>&status=completed" class="btn btn-success" style="padding: 0.4rem 0.8rem; font-size: 0.8rem;">Mark Completed</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Recent Reviews -->
            <div class="glass-card">
                <h3 style="margin-bottom: 1.5rem;"><i class="fas fa-star text-gradient"></i> Recent Reviews</h3>
                <?php if (empty($reviews)): ?>
                    <p class="text-muted">No reviews yet.</p>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; gap: 1rem;">
                    <?php foreach ($reviews as $rev): ?>
                        <div style="background: #EEF2F6; padding: 1.25rem; border-radius: var(--radius-lg);">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                                <strong><?php echo htmlspecialchars($rev['patient_name']); ?></strong>
                                <span>
                                    <?php for ($i=1; $i<=5; $i++): ?>
                                        <i class="fas fa-star" style="color: <?php echo $i <= $rev['rating'] ? '#F59E0B' : '#CBD5E1'; ?>; font-size: 0.85rem;"></i>
                                    <?php endfor; ?>
                                </span>
                            </div>
                            <p style="margin: 0; color: var(--text-muted); font-size: 0.95rem;"><em>"<?php echo htmlspecialchars($rev['comment']); ?>"</em></p>
                        </div>
                    <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

<?php require_once '../includes/footer.php'; ?>