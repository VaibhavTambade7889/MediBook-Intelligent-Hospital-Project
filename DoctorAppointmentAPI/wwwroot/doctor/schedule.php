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
$message = '';
$error = '';

// Handle schedule update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Delete existing schedule for this doctor
    $sql = "DELETE FROM doctor_schedule WHERE doctor_id = $1";
    executeQuery($conn, $sql, [$doctor_id]);

    // Insert new schedule
    $days = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'];
    foreach ($days as $index => $day) {
        if (isset($_POST[$day . '_enabled']) && $_POST[$day . '_enabled'] == '1') {
            $start = $_POST[$day . '_start'] ?? '09:00';
            $end = $_POST[$day . '_end'] ?? '17:00';
            $break_start = $_POST[$day . '_break_start'] ?? null;
            $break_end = $_POST[$day . '_break_end'] ?? null;
            $sql = "INSERT INTO doctor_schedule (doctor_id, day_of_week, start_time, end_time, break_start, break_end, is_available) 
                    VALUES ($1, $2, $3, $4, $5, $6, true)";
            executeQuery($conn, $sql, [$doctor_id, $index, $start, $end, $break_start, $break_end]);
        }
    }
    $message = "Schedule updated successfully.";
}

// Fetch current schedule
$sql = "SELECT * FROM doctor_schedule WHERE doctor_id = $1 ORDER BY day_of_week";
$schedule = fetchAll($conn, $sql, [$doctor_id]);
$schedule_by_day = [];
foreach ($schedule as $row) {
    $schedule_by_day[$row['day_of_week']] = $row;
}
?>
<?php
$page_title = 'My Working Schedule';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<div class="dashboard-header-title" style="margin-bottom: 2rem;">
    <h1 style="font-size: 2.5rem;"><i class="fas fa-calendar-alt text-gradient"></i> My Working Schedule</h1>
    <p class="text-muted">Define your availability. Patients will only be able to book during enabled time slots.</p>
</div>

        <?php if ($message): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $message; ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-error"><i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?></div><?php endif; ?>

        <form method="POST">
            <div style="display: flex; flex-direction: column; gap: 1rem; margin-bottom: 2rem;">
            <?php
            $days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
            foreach ($days as $index => $day):
                $row = $schedule_by_day[$index] ?? null;
                $enabled = !is_null($row);
                $start = $enabled ? substr($row['start_time'], 0, 5) : '09:00';
                $end = $enabled ? substr($row['end_time'], 0, 5) : '17:00';
                $break_start = $enabled && $row['break_start'] ? substr($row['break_start'], 0, 5) : '';
                $break_end = $enabled && $row['break_end'] ? substr($row['break_end'], 0, 5) : '';
            ?>
                <div class="glass-card" style="padding: 1.5rem; display: flex; align-items: center; gap: 2rem; flex-wrap: wrap;">
                    <div style="min-width: 150px;">
                        <label style="font-weight: 700; font-size: 1.1rem; display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                            <input type="checkbox" name="<?php echo strtolower($day); ?>_enabled" value="1" <?php echo $enabled ? 'checked' : ''; ?> style="width: 20px; height: 20px;">
                            <?php echo $day; ?>
                        </label>
                    </div>
                    
                    <div style="display: flex; align-items: center; gap: 1rem; flex-wrap: wrap; flex: 1;">
                        <span class="text-muted" style="font-weight: 600;">Working Hours:</span>
                        <input type="time" name="<?php echo strtolower($day); ?>_start" value="<?php echo $start; ?>" class="form-control" style="width: auto;">
                        <span class="text-muted">to</span>
                        <input type="time" name="<?php echo strtolower($day); ?>_end" value="<?php echo $end; ?>" class="form-control" style="width: auto;">
                        
                        <span class="text-muted" style="font-weight: 600; margin-left: 2rem;">Break / Lunch:</span>
                        <input type="time" name="<?php echo strtolower($day); ?>_break_start" value="<?php echo $break_start; ?>" class="form-control" style="width: auto;">
                        <span class="text-muted">-</span>
                        <input type="time" name="<?php echo strtolower($day); ?>_break_end" value="<?php echo $break_end; ?>" class="form-control" style="width: auto;">
                    </div>
                </div>
            <?php endforeach; ?>
            </div>
            
            <button type="submit" class="btn btn-primary" style="padding: 1rem 2rem; font-size: 1.1rem;"><i class="fas fa-save"></i> Save Schedule</button>
        </form>

<?php require_once '../includes/footer.php'; ?>