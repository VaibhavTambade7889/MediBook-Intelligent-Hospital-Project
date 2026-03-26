<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

// If already logged in as admin, redirect to dashboard
$currentUser = $auth->getCurrentUser();
if ($currentUser && $currentUser['type'] == 'user' && $currentUser['role'] == 'admin') {
    header('Location: dashboard.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $result = $auth->login($email, $password);
    if ($result['success']) {
        if ($result['role'] == 'admin') {
            header('Location: dashboard.php');
            exit;
        } else {
            $auth->logout();
            $error = 'Invalid admin credentials';
        }
    } else {
        $error = 'Invalid admin credentials';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body style="background: linear-gradient(135deg, #1e2b3a 0%, #2c3e50 100%);">
    <div class="login-wrapper" style="min-height: 100vh; display: flex; align-items: center; justify-content: center;">
        <div class="login-card" style="background: white; border-radius: 2rem; box-shadow: 0 20px 60px rgba(0,0,0,0.3); width: 100%; max-width: 400px; padding: 2.5rem;">
            <div style="text-align: center; margin-bottom: 2rem;">
                <i class="fas fa-user-cog" style="font-size: 3rem; color: var(--primary);"></i>
                <h1 style="font-size: 2rem; margin-top: 0.5rem;">Admin Login</h1>
                <p style="color: #666;">Access the admin panel</p>
            </div>
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            <form method="POST">
                <div class="input-group" style="position: relative; margin-bottom: 1.5rem;">
                    <i class="fas fa-envelope" style="position: absolute; left: 1rem; top: 50%; transform: translateY(-50%); color: #999;"></i>
                    <input type="email" name="email" placeholder="Admin Email" required style="width: 100%; padding: 1rem 1rem 1rem 3rem; border: 2px solid #e1e1e1; border-radius: 50px; font-size: 1rem;">
                </div>
                <div class="input-group" style="position: relative; margin-bottom: 1.5rem;">
                    <i class="fas fa-lock" style="position: absolute; left: 1rem; top: 50%; transform: translateY(-50%); color: #999;"></i>
                    <input type="password" name="password" placeholder="Password" required style="width: 100%; padding: 1rem 1rem 1rem 3rem; border: 2px solid #e1e1e1; border-radius: 50px; font-size: 1rem;">
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 1rem; border-radius: 50px;">Login as Admin</button>
                <div style="text-align: center; margin-top: 1.5rem;">
                    <a href="../index.php" style="color: var(--primary);">← Back to Home</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>