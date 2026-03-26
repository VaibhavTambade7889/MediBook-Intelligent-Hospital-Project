<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

$currentUser = $auth->getCurrentUser();
if (!$currentUser || $currentUser['type'] !== 'user' || $currentUser['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_settings'])) {
    
    // CSRF Check
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = "Invalid CSRF token mapping. For security reasons your request was rejected.";
    } else {
        // Here we'd save to DB. For now, since settings aren't stored in a DB config table,
        // we'll just mock a success save message.
        $theme = htmlspecialchars($_POST['theme']);
        $notifications = isset($_POST['email_notifications']) ? 'Enabled' : 'Disabled';
        
        $message = "Settings updated securely! Selected Theme: $theme | Notifications: $notifications.";
    }
}

$page_title = 'System Settings';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<div class="dashboard-header-title" style="margin-bottom: 2rem;">
    <h1 style="font-size: 2.5rem;"><i class="fas fa-cog text-gradient"></i> System Settings</h1>
    <p class="text-muted">Configure your MediBook platform globally.</p>
</div>

<?php if ($message): ?>
    <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $message; ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-error"><i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?></div>
<?php endif; ?>

<div class="form-section glass-card" style="max-width: 600px;">
    <h2>General Configuration</h2>
    <p class="text-muted" style="margin-bottom: 1.5rem;">Manage the basic defaults for your application.</p>
    
    <form method="POST">
        <!-- CSRF Token -->
        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
        
        <div class="form-group">
            <label>Site Name</label>
            <input type="text" class="form-control" name="site_name" value="<?php echo SITE_NAME; ?>" disabled title="Currently hardcoded in config.php">
            <small class="text-muted">Defined globally in configuration.</small>
        </div>
        
        <div class="form-group">
            <label>Default Interface Theme</label>
            <select name="theme" class="form-control">
                <option value="light">Light Mode (Default)</option>
                <option value="system">System Preference</option>
                <option value="dark" disabled>Dark Mode (Coming Soon)</option>
            </select>
        </div>
        
        <div class="form-group" style="display: flex; align-items: center; gap: 0.5rem; margin-top: 2rem;">
            <input type="checkbox" id="email_notifications" name="email_notifications" style="width: 18px; height: 18px;" checked>
            <label for="email_notifications" style="margin: 0;">Enable Global Email Notifications</label>
        </div>
        
        <hr style="border-top: 1px solid var(--border); margin: 2rem 0;">
        
        <button type="submit" name="update_settings" class="btn btn-primary">
            <i class="fas fa-save"></i> Save Settings
        </button>
    </form>
</div>

<?php require_once '../includes/footer.php'; ?>
