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

// Check CSRF and Handle Profile Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = "Security validation failed. Please try again.";
    } else {
        $full_name = sanitize($_POST['full_name']);
        $phone = sanitize($_POST['phone']);
        $specialization = sanitize($_POST['specialization']);
        
        $sql = "UPDATE doctors SET full_name = $1, phone = $2, specialization = $3 WHERE doctor_id = $4";
        if (executeQuery($conn, $sql, [$full_name, $phone, $specialization, $doctor_id])) {
            $message = "Profile updated securely.";
            // Update session cache
            $_SESSION['user_name'] = "Dr. " . $full_name;
            $currentUser['name'] = $full_name;
            $currentUser['phone'] = $phone;
            $currentUser['specialization'] = $specialization;
        } else {
            $error = "Failed to update profile.";
        }
    }
}

// Fetch Latest Details
$sql = "SELECT * FROM doctors WHERE doctor_id = $1";
$doctor = fetchOne($conn, $sql, [$doctor_id]);

$page_title = 'My Profile';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<div class="dashboard-header-title" style="margin-bottom: 2rem;">
    <h1 style="font-size: 2.5rem;"><i class="fas fa-user-md text-gradient"></i> My Professional Profile</h1>
    <p class="text-muted">Manage your public information and contact details.</p>
</div>

<?php if ($message): ?>
    <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $message; ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-error"><i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?></div>
<?php endif; ?>

<div class="form-section glass-card" style="max-width: 600px;">
    <h2>Update Information</h2>
    
    <form method="POST">
        <!-- Secure CSRF Token -->
        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
        <input type="hidden" name="update_profile" value="1">
        
        <div class="form-group">
            <label>Email Address (Cannot be changed)</label>
            <input type="email" class="form-control" value="<?php echo htmlspecialchars($doctor['email']); ?>" disabled>
        </div>

        <div class="form-group">
            <label>Full Name</label>
            <input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars($doctor['full_name']); ?>" required>
        </div>

        <div class="form-group">
            <label>Specialization</label>
            <input type="text" name="specialization" class="form-control" value="<?php echo htmlspecialchars($doctor['specialization']); ?>" required>
        </div>

        <div class="form-group">
            <label>Phone Number</label>
            <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($doctor['phone'] ?? ''); ?>">
        </div>
        
        <hr style="border-top: 1px solid var(--border); margin: 2rem 0;">
        
        <button type="submit" class="btn btn-primary">
            <i class="fas fa-save"></i> Save Changes
        </button>
    </form>
</div>

<?php require_once '../includes/footer.php'; ?>
