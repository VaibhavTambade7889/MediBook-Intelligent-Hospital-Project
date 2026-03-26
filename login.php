<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

if ($auth->isLoggedIn()) {
    $user = $auth->getCurrentUser();
    if ($user['type'] == 'user') {
        header('Location: ' . ($user['role'] == 'admin' ? 'admin/dashboard.php' : 'patient/dashboard.php'));
    } else {
        header('Location: doctor/dashboard.php');
    }
    exit;
}

$error = '';
$role = $_GET['role'] ?? 'patient';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $login_role = $_POST['role'] ?? 'patient';

    $result = $auth->login($email, $password);
    if ($result['success']) {
        $user = $auth->getCurrentUser();
        $role_mismatch = false;
        if ($login_role == 'admin' && ($user['type'] != 'user' || $user['role'] != 'admin')) {
            $error = 'Not an admin account';
            $role_mismatch = true;
        } elseif ($login_role == 'doctor' && $user['type'] != 'doctor') {
            $error = 'Not a doctor account';
            $role_mismatch = true;
        } elseif ($login_role == 'patient' && ($user['type'] != 'user' || $user['role'] != 'patient')) {
            $error = 'Not a patient account';
            $role_mismatch = true;
        }
        if ($role_mismatch) {
            $auth->logout();
        } else {
            if ($user['type'] == 'user') {
                header('Location: ' . ($user['role'] == 'admin' ? 'admin/dashboard.php' : 'patient/dashboard.php'));
            } else {
                header('Location: doctor/dashboard.php');
            }
            exit;
        }
    } else {
        $error = $result['message'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        /* Base variables (light mode) */
        :root {
            --primary: #1A5F7A;
            --primary-light: #2C7A9E;
            --primary-dark: #0E4A63;
            --secondary: #57A777;
            --accent: #F79F1F;
            --dark: #2D4059;
            --light: #F7F9FC;
            --gray: #6B7A8D;
            --border: #E1E8ED;
            --shadow-sm: 0 4px 6px rgba(0,0,0,0.05);
            --shadow-md: 0 10px 15px rgba(0,0,0,0.1);
            --shadow-lg: 0 20px 25px rgba(0,0,0,0.15);
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            --gradient: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 50%, var(--secondary) 100%);
            --bg-body: #ffffff;
            --card-bg: #f8fafc;
            --text-dark: #1e293b;
            --text-light: #64748b;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--bg-body);
            color: var(--text-dark);
            margin: 0;
            padding: 0;
            overflow-x: hidden;
            transition: background 0.3s, color 0.3s;
        }

        /* Dark mode palette */
        body.dark {
            --primary: #7C3AED;
            --primary-light: #8B5CF6;
            --primary-dark: #6D28D9;
            --secondary: #06D6A0;
            --accent: #F97316;
            --dark: #1F2937;
            --light: #111827;
            --gray: #9CA3AF;
            --border: #374151;
            --shadow-sm: 0 4px 6px rgba(0,0,0,0.2);
            --shadow-md: 0 10px 15px rgba(0,0,0,0.3);
            --shadow-lg: 0 20px 25px rgba(0,0,0,0.4);
            --bg-body: #0F172A;
            --card-bg: #1E293B;
            --text-dark: #F3F4F6;
            --text-light: #9CA3AF;
        }

        /* Split Screen Layout */
        .split-layout {
            display: flex;
            min-height: 100vh;
        }

        /* Left Side: Editorial Banner */
        .login-sidebar {
            flex: 1;
            background: var(--gradient);
            position: relative;
            display: none; /* Mobile hidden */
            flex-direction: column;
            justify-content: center;
            padding: 4rem;
            color: white;
            overflow: hidden;
            box-shadow: 10px 0 30px rgba(0,0,0,0.1);
            z-index: 10;
        }
        @media (min-width: 992px) {
            .login-sidebar { display: flex; }
        }

        /* Abstract Sidebar Shapes */
        .sidebar-shape { position: absolute; border-radius: 50%; filter: blur(80px); opacity: 0.5; animation: slowHaze 20s infinite alternate linear; }
        .shape-a { width: 500px; height: 500px; background: rgba(255, 255, 255, 0.2); top: -200px; left: -200px; }
        .shape-b { width: 400px; height: 400px; background: var(--secondary); bottom: -150px; right: -150px; opacity: 0.4; animation-delay: -10s; }

        @keyframes slowHaze {
            0% { transform: scale(1) translate(0,0); }
            100% { transform: scale(1.1) translate(30px, -30px); }
        }

        .sidebar-content {
            position: relative;
            z-index: 10;
            max-width: 550px;
        }
        .sidebar-content h1 {
            font-family: 'Outfit', sans-serif;
            font-size: clamp(2.5rem, 4vw, 3.5rem);
            font-weight: 800;
            line-height: 1.1;
            margin-bottom: 1.5rem;
        }
        .sidebar-content p {
            font-size: 1.15rem;
            opacity: 0.9;
            line-height: 1.6;
            margin-bottom: 3rem;
            max-width: 450px;
        }

        /* Floating glass badge */
        .glass-badge {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            padding: 1.2rem 1.8rem;
            border-radius: 24px;
            display: inline-flex;
            align-items: center;
            gap: 1.2rem;
            animation: float 6s ease-in-out infinite;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
        }
        .glass-badge i { font-size: 2.5rem; color: #FBBF24; }
        .glass-badge div { display: flex; flex-direction: column; }
        .glass-badge strong { font-family: 'Outfit', sans-serif; font-size: 1.3rem; font-weight: 700; }
        .glass-badge span { font-size: 0.9rem; opacity: 0.85; margin-top: 0.2rem; }

        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-12px); }
        }

        /* Right Side: Login Form Main */
        .login-main {
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            position: relative;
            background: var(--bg-body);
            padding: 2rem;
            z-index: 5;
        }

        /* Floating Theme Toggle */
        .theme-toggle-fixed {
            position: absolute;
            top: 2rem;
            right: 2rem;
            background: var(--card-bg);
            border: 1px solid var(--border);
            width: 45px;
            height: 45px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-dark);
            cursor: pointer;
            box-shadow: var(--shadow-sm);
            transition: var(--transition);
            z-index: 1000;
            font-size: 1.2rem;
        }
        .theme-toggle-fixed:hover { 
            transform: scale(1.1) rotate(15deg); 
            color: var(--primary);
            border-color: var(--primary);
            box-shadow: var(--shadow-md);
        }

        .login-container {
            width: 100%;
            max-width: 440px;
            animation: fadeInUp 0.8s cubic-bezier(0.2, 0.9, 0.4, 1.1);
        }

        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .logo { margin-bottom: 2rem; }
        .logo i {
            font-size: 2.8rem;
            background: var(--gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 0.8rem;
        }
        .logo h2 {
            font-family: 'Outfit', sans-serif;
            font-size: 2.2rem;
            color: var(--text-dark);
            margin: 0;
            font-weight: 800;
            letter-spacing: -0.5px;
        }
        .logo p {
            color: var(--text-light);
            font-size: 1rem;
            margin-top: 0.5rem;
        }

        /* Tabs */
        .tabs {
            display: flex;
            background: var(--card-bg);
            padding: 0.4rem;
            border-radius: 12px;
            margin-bottom: 2.5rem;
            border: 1px solid var(--border);
            box-shadow: inset 0 2px 4px rgba(0,0,0,0.02);
        }
        .tab {
            flex: 1;
            cursor: pointer;
            text-align: center;
            padding: 0.7rem 0;
            font-weight: 600;
            font-size: 0.95rem;
            color: var(--text-light);
            border-radius: 8px;
            transition: var(--transition);
        }
        .tab i { margin-right: 0.3rem; }
        .tab.active {
            background: var(--bg-body);
            color: var(--primary);
            box-shadow: var(--shadow-sm);
        }

        /* Floating Label Form */
        .input-group {
            margin-bottom: 1.8rem;
            position: relative;
        }
        .input-group i {
            position: absolute;
            left: 1.2rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-light);
            transition: var(--transition);
            z-index: 2;
            font-size: 1.1rem;
        }
        .input-group input {
            width: 100%;
            box-sizing: border-box;
            padding: 1.2rem 1rem 1.2rem 3rem;
            border: 2px solid var(--border);
            border-radius: 14px;
            font-size: 1rem;
            font-family: inherit;
            background: var(--card-bg);
            color: var(--text-dark);
            transition: var(--transition);
        }
        
        .input-group label {
            position: absolute;
            left: 3rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-light);
            font-size: 1rem;
            pointer-events: none;
            transition: var(--transition);
            z-index: 1;
        }
        
        /* Focus & Populated State */
        .input-group input:focus, 
        .input-group input:not(:placeholder-shown) {
            background: var(--bg-body);
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(124, 58, 237, 0.1);
            outline: none;
        }
        .input-group input:focus + label, 
        .input-group input:not(:placeholder-shown) + label {
            top: -0.6rem;
            left: 1rem;
            transform: none;
            font-size: 0.8rem;
            background: var(--bg-body);
            padding: 0 0.5rem;
            color: var(--primary);
            font-weight: 600;
            z-index: 2;
        }
        .input-group input:focus ~ i { color: var(--primary); transform: translateY(-50%) scale(1.1); }
        .input-group input:not(:placeholder-shown) ~ i { color: var(--text-dark); }

        .btn {
            width: 100%;
            padding: 1.1rem;
            background: var(--gradient);
            color: white;
            border: none;
            border-radius: 14px;
            font-size: 1.05rem;
            font-family: inherit;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.6rem;
            box-shadow: 0 4px 15px rgba(124, 58, 237, 0.3);
        }
        .btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(124, 58, 237, 0.4);
        }
        body.dark .btn { box-shadow: 0 4px 15px rgba(124, 58, 237, 0.2); }

        .alert {
            padding: 1rem 1.2rem;
            border-radius: 12px;
            margin-bottom: 2rem;
            background: #fee2e2;
            color: #991b1b;
            border-left: 4px solid #ef4444;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }
        body.dark .alert {
            background: rgba(239, 68, 68, 0.1);
            color: #f87171;
            border-left-color: #f87171;
        }

        .auth-links {
            text-align: center;
            margin-top: 2rem;
            font-size: 0.95rem;
            color: var(--text-light);
        }
        .auth-links a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
        }
        .auth-links a:hover {
            text-decoration: underline;
            color: var(--primary-dark);
        }

        /* Demo Details Collapsible */
        details.demo-info {
            margin-top: 2.5rem;
            background: var(--card-bg);
            border-radius: 12px;
            border: 1px solid var(--border);
            overflow: hidden;
            transition: var(--transition);
        }
        
        details.demo-info summary {
            padding: 1rem;
            font-size: 0.95rem;
            font-weight: 600;
            color: var(--text-light);
            cursor: pointer;
            list-style: none;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        details.demo-info summary::-webkit-details-marker { display: none; }
        details.demo-info summary:hover { background: rgba(0,0,0,0.02); }
        body.dark details.demo-info summary:hover { background: rgba(255,255,255,0.02); }
        
        .demo-info-content {
            padding: 0 1rem 1rem 1rem;
            font-size: 0.9rem;
            color: var(--text-light);
            text-align: left;
        }
        .demo-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.6rem 0;
            border-bottom: 1px solid var(--border);
        }
        .demo-item:last-child { border-bottom: none; }
        .demo-item span.role-title { font-weight: 600; color: var(--text-dark); display: flex; align-items: center; gap: 0.5rem; }
        .demo-item code {
            background: var(--bg-body);
            padding: 0.3rem 0.6rem;
            border-radius: 6px;
            border: 1px solid var(--border);
            color: var(--primary);
            font-family: inherit;
            font-weight: 500;
        }

        @media (max-width: 991px) {
            .split-layout { flex-direction: column; }
            .login-main { padding: 3rem 1.5rem; align-items: stretch; justify-content: flex-start; }
            .login-container { margin: 0 auto; margin-top: 4rem; }
        }
    </style>
</head>
<body>
    
    <div class="split-layout">
        <div class="login-sidebar">
            <div class="sidebar-shape shape-a"></div>
            <div class="sidebar-shape shape-b"></div>
            
            <div class="sidebar-content">
                <h1>Healthcare<br>at your fingertips.</h1>
                <p>Join our platform to manage your appointments, connect with top specialists, and take control of your health journey.</p>
                <div class="glass-badge">
                    <i class="fas fa-star"></i>
                    <div>
                        <strong>4.9/5 Rating</strong>
                        <span>From 10,000+ Patients</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="login-main">
            <!-- Fixed theme toggle -->
            <button class="theme-toggle-fixed" id="themeToggle" aria-label="Toggle theme">
                <i class="fas fa-moon"></i>
            </button>

            <div class="login-container">
                <div class="logo">
                    <i class="fas fa-heartbeat"></i>
                    <h2>Welcome back</h2>
                    <p>Enter your details to access your account.</p>
                </div>

                <div class="tabs">
                    <div class="tab <?php echo $role == 'patient' ? 'active' : ''; ?>" onclick="setRole('patient')">
                        <i class="fas fa-user"></i> Patient
                    </div>
                    <div class="tab <?php echo $role == 'doctor' ? 'active' : ''; ?>" onclick="setRole('doctor')">
                        <i class="fas fa-user-md"></i> Doctor
                    </div>
                    <div class="tab <?php echo $role == 'admin' ? 'active' : ''; ?>" onclick="setRole('admin')">
                        <i class="fas fa-user-cog"></i> Admin
                    </div>
                </div>

                <?php if ($error): ?>
                    <div class="alert">
                        <i class="fas fa-exclamation-circle" style="font-size: 1.2rem;"></i> 
                        <span><?php echo $error; ?></span>
                    </div>
                <?php endif; ?>

                <form method="POST" id="loginForm">
                    <input type="hidden" name="role" id="selectedRole" value="<?php echo $role; ?>">
                    
                    <div class="input-group">
                        <input type="email" name="email" id="email" placeholder=" " required autocomplete="off">
                        <label for="email">Email Address</label>
                        <i class="fas fa-envelope"></i>
                    </div>
                    
                    <div class="input-group">
                        <input type="password" name="password" id="password" placeholder=" " required>
                        <label for="password">Password</label>
                        <i class="fas fa-lock"></i>
                    </div>
                    
                    <button type="submit" class="btn">
                        Sign In <i class="fas fa-arrow-right"></i>
                    </button>
                </form>

                <div class="auth-links">
                    Don't have an account? <a href="register.php">Sign up for free</a>
                </div>

                <details class="demo-info">
                    <summary><i class="fas fa-key"></i> View Demo Credentials</summary>
                    <div class="demo-info-content">
                        <div class="demo-item">
                            <span class="role-title"><i class="fas fa-user"></i> Patient</span>
                            <div><code>john@example.com</code> / <code>password123</code></div>
                        </div>
                        <div class="demo-item">
                            <span class="role-title"><i class="fas fa-user-md"></i> Doctor</span>
                            <div><code>sarah.johnson@example.com</code> / <code>password123</code></div>
                        </div>
                        <div class="demo-item">
                            <span class="role-title"><i class="fas fa-user-cog"></i> Admin</span>
                            <div><code>admin@example.com</code> / <code>admin123</code></div>
                        </div>
                    </div>
                </details>
            </div>
        </div>
    </div>

    <script>
        // Role Selection
        function setRole(role) {
            document.getElementById('selectedRole').value = role;
            document.querySelectorAll('.tab').forEach(tab => tab.classList.remove('active'));
            event.currentTarget.classList.add('active');
        }

        // Theme Switcher Initialization
        const themeToggle = document.getElementById('themeToggle');
        const currentTheme = localStorage.getItem('theme') || 'light';
        
        if (currentTheme === 'dark') {
            document.body.classList.add('dark');
            themeToggle.innerHTML = '<i class="fas fa-sun"></i>';
        }
        
        // Theme Switcher Event Listener
        themeToggle.addEventListener('click', () => {
            document.body.classList.toggle('dark');
            const isDark = document.body.classList.contains('dark');
            localStorage.setItem('theme', isDark ? 'dark' : 'light');
            
            // Add a subtle rotation animation
            themeToggle.style.transform = 'scale(0.8) rotate(-90deg)';
            setTimeout(() => {
                themeToggle.innerHTML = isDark ? '<i class="fas fa-sun"></i>' : '<i class="fas fa-moon"></i>';
                themeToggle.style.transform = '';
            }, 150);
        });
    </script>
</body>
</html>