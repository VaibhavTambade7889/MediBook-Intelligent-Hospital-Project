<?php
// Determine Role
$role = '';
$user_name = '';

if ($auth->isLoggedIn()) {
    $currentUser = $auth->getCurrentUser();
    $user_name = $currentUser['name'];
    if ($currentUser['type'] == 'user') {
        $role = $currentUser['role']; // 'admin' or 'patient'
    } else {
        $role = 'doctor';
    }
}
?>

<!-- Sidebar Component -->
<aside class="sidebar" id="appSidebar">
    <div class="sidebar-header">
        <h2 class="logo text-gradient"><?php echo SITE_NAME; ?></h2>
    </div>

    <nav class="sidebar-nav">
        <?php if ($role === 'admin'): ?>
            <a href="<?php echo SITE_URL; ?>/admin/dashboard.php" class="nav-item <?php echo strpos($_SERVER['SCRIPT_NAME'], 'admin/dashboard.php') ? 'active' : ''; ?>">
                <i class="fas fa-chart-pie"></i> Dashboard
            </a>
            <a href="<?php echo SITE_URL; ?>/admin/manage-doctors.php" class="nav-item <?php echo strpos($_SERVER['SCRIPT_NAME'], 'manage-doctors.php') ? 'active' : ''; ?>">
                <i class="fas fa-user-md"></i> Doctors
            </a>
            <a href="<?php echo SITE_URL; ?>/admin/manage-appointments.php" class="nav-item <?php echo strpos($_SERVER['SCRIPT_NAME'], 'manage-appointments.php') ? 'active' : ''; ?>">
                <i class="fas fa-calendar-alt"></i> Appointments
            </a>
            <a href="<?php echo SITE_URL; ?>/admin/reports.php" class="nav-item <?php echo strpos($_SERVER['SCRIPT_NAME'], 'reports.php') ? 'active' : ''; ?>">
                <i class="fas fa-file-invoice"></i> Reports
            </a>
            <a href="<?php echo SITE_URL; ?>/admin/settings.php" class="nav-item <?php echo strpos($_SERVER['SCRIPT_NAME'], 'settings.php') ? 'active' : ''; ?>">
                <i class="fas fa-cog"></i> Settings
            </a>

        <?php elseif ($role === 'doctor'): ?>
            <a href="<?php echo SITE_URL; ?>/doctor/dashboard.php" class="nav-item <?php echo strpos($_SERVER['SCRIPT_NAME'], 'doctor/dashboard.php') ? 'active' : ''; ?>">
                <i class="fas fa-home"></i> Home
            </a>
            <a href="<?php echo SITE_URL; ?>/doctor/appointments.php" class="nav-item <?php echo strpos($_SERVER['SCRIPT_NAME'], 'appointments.php') ? 'active' : ''; ?>">
                <i class="fas fa-calendar-check"></i> My Patients
            </a>
            <a href="<?php echo SITE_URL; ?>/doctor/schedule.php" class="nav-item <?php echo strpos($_SERVER['SCRIPT_NAME'], 'schedule.php') ? 'active' : ''; ?>">
                <i class="fas fa-clock"></i> Schedule
            </a>
            <a href="<?php echo SITE_URL; ?>/doctor/profile.php" class="nav-item <?php echo strpos($_SERVER['SCRIPT_NAME'], 'profile.php') ? 'active' : ''; ?>">
                <i class="fas fa-user-md"></i> Profile
            </a>

        <?php elseif ($role === 'patient'): ?>
            <a href="<?php echo SITE_URL; ?>/patient/dashboard.php" class="nav-item <?php echo strpos($_SERVER['SCRIPT_NAME'], 'patient/dashboard.php') ? 'active' : ''; ?>">
                <i class="fas fa-home"></i> Dashboard
            </a>
            <a href="<?php echo SITE_URL; ?>/patient/book-appointment.php" class="nav-item <?php echo strpos($_SERVER['SCRIPT_NAME'], 'book-appointment.php') ? 'active' : ''; ?>">
                <i class="fas fa-calendar-plus"></i> Book
            </a>
            <a href="<?php echo SITE_URL; ?>/patient/my-appointments.php" class="nav-item <?php echo strpos($_SERVER['SCRIPT_NAME'], 'my-appointments.php') ? 'active' : ''; ?>">
                <i class="fas fa-list"></i> History
            </a>
            <a href="<?php echo SITE_URL; ?>/patient/profile.php" class="nav-item <?php echo strpos($_SERVER['SCRIPT_NAME'], 'profile.php') ? 'active' : ''; ?>">
                <i class="fas fa-user-circle"></i> Profile
            </a>
        <?php endif; ?>
    </nav>

    <div class="sidebar-footer">
        <a href="<?php echo SITE_URL; ?>/logout.php" class="btn btn-danger" style="width: 100%; border-radius: var(--radius-lg);">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </div>
</aside>

<!-- Main Workspace -->
<main class="main-content">
    <header class="dashboard-header">
        <!-- Toggle button for mobile -->
        <button id="sidebarToggle" class="btn btn-icon btn-secondary" style="display: none;">
            <i class="fas fa-bars"></i>
        </button>
        
        <!-- Breadcrumbs or Generic Title here. Left empty as page title usually goes in actual views -->
        <div></div>

        <div class="user-profile-menu">
            <div class="user-info" style="text-align: right;">
                <span class="user-name"><?php echo htmlspecialchars($user_name); ?></span>
                <span class="user-role"><?php echo htmlspecialchars($role); ?></span>
            </div>
            <!-- Default Avatar -->
            <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($user_name); ?>&background=4F46E5&color=fff" alt="Avatar">
        </div>
    </header>
