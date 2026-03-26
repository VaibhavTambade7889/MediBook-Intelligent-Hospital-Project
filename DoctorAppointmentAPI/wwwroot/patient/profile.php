<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

$currentUser = $auth->getCurrentUser();
if (!$currentUser || $currentUser['type'] !== 'user' || $currentUser['role'] !== 'patient') {
    header('Location: ../login.php');
    exit;
}

$patient_id = $currentUser['id'];
$message = '';
$error = '';

// Fetch current user data
$sql = "SELECT * FROM users WHERE user_id = $1";
$user = fetchOne($conn, $sql, [$patient_id]);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = sanitize($_POST['full_name']);
    $phone = sanitize($_POST['phone']);
    $address = sanitize($_POST['address']);
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    $update_fields = [];
    $params = [];
    $update_fields[] = "full_name = $" . (count($params) + 1);
    $params[] = $full_name;
    $update_fields[] = "phone = $" . (count($params) + 1);
    $params[] = $phone;
    $update_fields[] = "address = $" . (count($params) + 1);
    $params[] = $address;

    // Password change
    if (!empty($current_password) && !empty($new_password)) {
        if (!password_verify($current_password, $user['password'])) {
            $error = "Current password is incorrect";
        }
        elseif ($new_password !== $confirm_password) {
            $error = "New passwords do not match";
        }
        elseif (strlen($new_password) < 8) {
            $error = "New password must be at least 8 characters";
        }
        else {
            $hashed = password_hash($new_password, PASSWORD_DEFAULT);
            $update_fields[] = "password = $" . (count($params) + 1);
            $params[] = $hashed;
        }
    }

    if (empty($error)) {
        $params[] = $patient_id;
        $sql = "UPDATE users SET " . implode(", ", $update_fields) . " WHERE user_id = $" . count($params);
        if (executeQuery($conn, $sql, $params)) {
            $message = "Profile updated successfully.";
            // Refresh user data
            $user = fetchOne($conn, "SELECT * FROM users WHERE user_id = $1", [$patient_id]);
            // Update session name
            $_SESSION['user_name'] = $user['full_name'];
        }
        else {
            $error = "Update failed.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .profile-container {
            max-width: 800px;
            margin: 0 auto;
        }
        .profile-card {
            background: white;
            border-radius: 1.5rem;
            overflow: hidden;
            box-shadow: var(--shadow-md);
            margin-bottom: 2rem;
        }
        .profile-header {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            padding: 2rem;
            text-align: center;
            color: white;
            position: relative;
        }
        .profile-avatar {
            width: 100px;
            height: 100px;
            background: white;
            border-radius: 50%;
            margin: 0 auto 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
        }
        .profile-avatar i {
            font-size: 4rem;
            color: var(--primary);
        }
        .profile-header h2 {
            margin-bottom: 0.3rem;
        }
        .profile-header p {
            opacity: 0.9;
        }
        .profile-body {
            padding: 2rem;
        }
        .form-section {
            margin-bottom: 2rem;
        }
        .form-section h3 {
            font-size: 1.2rem;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid var(--border);
            display: inline-block;
        }
        .form-group {
            margin-bottom: 1.2rem;
        }
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--dark);
        }
        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid var(--border);
            border-radius: 0.5rem;
            transition: all 0.3s;
        }
        .form-group input:focus,
        .form-group textarea:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 2px rgba(67,97,238,0.1);
        }
        .btn-save {
            background: var(--gradient);
            color: white;
            border: none;
            padding: 0.75rem 2rem;
            border-radius: 2rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }
        .divider {
            height: 1px;
            background: var(--border);
            margin: 2rem 0;
        }
        .info-text {
            font-size: 0.85rem;
            color: var(--gray);
            margin-top: 0.3rem;
        }
        @media (max-width: 768px) {
            .profile-body {
                padding: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <a href="../index.php" class="logo"><?php echo SITE_NAME; ?></a>
        <div class="nav-links">
            <a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
            <a href="book-appointment.php"><i class="fas fa-calendar-plus"></i> Book</a>
            <a href="my-appointments.php"><i class="fas fa-calendar-check"></i> Appointments</a>
            <a href="profile.php"><i class="fas fa-user"></i> Profile</a>
            <a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </nav>

    <div class="container profile-container">
        <div class="profile-card">
            <div class="profile-header">
                <div class="profile-avatar">
                    <i class="fas fa-user-circle"></i>
                </div>
                <h2><?php echo htmlspecialchars($user['full_name']); ?></h2>
                <p><?php echo htmlspecialchars($user['email']); ?></p>
            </div>

            <div class="profile-body">
                <?php if ($message): ?>
                    <div class="alert alert-success"><?php echo $message; ?></div>
                <?php
endif; ?>
                <?php if ($error): ?>
                    <div class="alert alert-error"><?php echo $error; ?></div>
                <?php
endif; ?>

                <form method="POST">
                    <div class="form-section">
                        <h3><i class="fas fa-user-edit"></i> Personal Information</h3>
                        <div class="form-group">
                            <label for="full_name">Full Name</label>
                            <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="email">Email Address (cannot be changed)</label>
                            <input type="email" id="email" value="<?php echo htmlspecialchars($user['email']); ?>" disabled readonly>
                            <div class="info-text">Your email is used for login and cannot be changed.</div>
                        </div>
                        <div class="form-group">
                            <label for="phone">Phone Number</label>
                            <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="address">Address</label>
                            <textarea id="address" name="address" rows="3"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                        </div>
                    </div>

                    <div class="divider"></div>

                    <div class="form-section">
                        <h3><i class="fas fa-lock"></i> Change Password</h3>
                        <div class="info-text" style="margin-bottom: 1rem;">Leave blank if you don't want to change your password.</div>
                        <div class="form-group">
                            <label for="current_password">Current Password</label>
                            <input type="password" id="current_password" name="current_password" autocomplete="off">
                        </div>
                        <div class="form-group">
                            <label for="new_password">New Password</label>
                            <input type="password" id="new_password" name="new_password" autocomplete="off">
                        </div>
                        <div class="form-group">
                            <label for="confirm_password">Confirm New Password</label>
                            <input type="password" id="confirm_password" name="confirm_password" autocomplete="off">
                        </div>
                    </div>

                    <div class="form-group">
                        <button type="submit" class="btn-save"><i class="fas fa-save"></i> Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <script src="../assets/js/main.js"></script>
</body>
</html>