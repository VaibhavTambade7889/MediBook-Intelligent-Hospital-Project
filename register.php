<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

if ($auth->isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    $errors = [];
    if (empty($full_name)) $errors[] = 'Full name is required';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email required';
    if (empty($phone)) $errors[] = 'Phone number required';
    if (strlen($password) < 8) $errors[] = 'Password must be at least 8 characters';
    if ($password !== $confirm) $errors[] = 'Passwords do not match';

    if (empty($errors)) {
        $result = $auth->register([
            'full_name' => $full_name,
            'email' => $email,
            'phone' => $phone,
            'address' => $address,
            'password' => $password
        ]);
        if ($result['success']) {
            $success = $result['message'];
        } else {
            $error = $result['message'];
        }
    } else {
        $error = implode('<br>', $errors);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;500;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #1A5F7A;
            --primary-light: #2C7A9E;
            --primary-dark: #0E4A63;
            --secondary: #57A777;
            --accent: #F79F1F;
            --gray: #6B7A8D;
            --border: #E1E8ED;
            --shadow-sm: 0 4px 6px rgba(0,0,0,0.05);
            --shadow-md: 0 10px 15px rgba(0,0,0,0.1);
            --shadow-lg: 0 20px 40px rgba(0,0,0,0.12);
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            --gradient: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 50%, var(--secondary) 100%);
            --bg-body: #ffffff;
            --card-bg: #f8fafc;
            --text-dark: #1e293b;
            --text-light: #64748b;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--bg-body);
            color: var(--text-dark);
            overflow-x: hidden;
            transition: background 0.3s, color 0.3s;
        }

        body.dark {
            --primary: #7C3AED;
            --primary-light: #8B5CF6;
            --primary-dark: #6D28D9;
            --secondary: #06D6A0;
            --accent: #F97316;
            --gray: #9CA3AF;
            --border: #374151;
            --shadow-sm: 0 4px 6px rgba(0,0,0,0.2);
            --shadow-md: 0 10px 15px rgba(0,0,0,0.3);
            --shadow-lg: 0 20px 40px rgba(0,0,0,0.4);
            --bg-body: #0F172A;
            --card-bg: #1E293B;
            --text-dark: #F3F4F6;
            --text-light: #9CA3AF;
        }

        /* Split Layout */
        .split-layout {
            display: flex;
            min-height: 100vh;
        }

        /* Left Sidebar */
        .register-sidebar {
            flex: 0 0 420px;
            background: var(--gradient);
            position: sticky;
            top: 0;
            height: 100vh;
            display: none;
            flex-direction: column;
            justify-content: space-between;
            padding: 3.5rem 3rem;
            color: white;
            overflow: hidden;
        }
        @media (min-width: 992px) { .register-sidebar { display: flex; } }

        /* Sidebar Decorations */
        .sidebar-blob {
            position: absolute;
            border-radius: 50%;
            filter: blur(80px);
            opacity: 0.35;
            animation: blobDrift 25s infinite alternate ease-in-out;
        }
        .blob-1 { width: 450px; height: 450px; background: rgba(255,255,255,0.3); top: -200px; left: -150px; }
        .blob-2 { width: 350px; height: 350px; background: var(--secondary); bottom: -100px; right: -150px; animation-delay: -12s; }
        @keyframes blobDrift {
            0% { transform: scale(1) translate(0, 0); }
            100% { transform: scale(1.15) translate(40px, -40px); }
        }

        .sidebar-top { position: relative; z-index: 10; }
        .sidebar-logo {
            font-family: 'Outfit', sans-serif;
            font-size: 1.6rem;
            font-weight: 800;
            display: flex;
            align-items: center;
            gap: 0.6rem;
            margin-bottom: 2.5rem;
            opacity: 0.95;
        }
        .sidebar-headline {
            font-family: 'Outfit', sans-serif;
            font-size: clamp(2rem, 3vw, 2.8rem);
            font-weight: 800;
            line-height: 1.2;
            margin-bottom: 1rem;
        }
        .sidebar-sub {
            font-size: 1.05rem;
            opacity: 0.88;
            line-height: 1.65;
            max-width: 340px;
        }

        /* Feature Items */
        .features-list {
            position: relative;
            z-index: 10;
            display: flex;
            flex-direction: column;
            gap: 0.9rem;
        }
        .feature-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            background: rgba(255,255,255,0.12);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 14px;
            padding: 0.9rem 1.2rem;
            transition: var(--transition);
        }
        .feature-item:hover { background: rgba(255,255,255,0.18); transform: translateX(4px); }
        .feature-icon {
            width: 42px;
            height: 42px;
            background: rgba(255,255,255,0.2);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            flex-shrink: 0;
        }
        .feature-text strong { display: block; font-weight: 600; font-size: 0.95rem; }
        .feature-text span { font-size: 0.82rem; opacity: 0.8; }

        /* Right Form Area */
        .register-main {
            flex: 1;
            background: var(--bg-body);
            display: flex;
            justify-content: center;
            align-items: flex-start;
            padding: 3rem 2rem;
            position: relative;
            overflow-y: auto;
        }

        /* Theme Toggle */
        .theme-toggle-fixed {
            position: fixed;
            top: 1.5rem;
            right: 1.5rem;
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

        .register-container {
            width: 100%;
            max-width: 520px;
            padding-top: 1rem;
            animation: fadeInUp 0.7s cubic-bezier(0.2, 0.9, 0.4, 1.1);
        }
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(28px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .form-header { margin-bottom: 2.5rem; }
        .form-header .header-icon {
            font-size: 2.5rem;
            background: var(--gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 0.8rem;
        }
        .form-header h2 {
            font-family: 'Outfit', sans-serif;
            font-size: 2rem;
            font-weight: 800;
            color: var(--text-dark);
            letter-spacing: -0.5px;
            margin-bottom: 0.4rem;
        }
        .form-header p { color: var(--text-light); font-size: 1rem; }

        /* Step Progress */
        .form-steps {
            display: flex;
            align-items: center;
            gap: 0;
            margin-bottom: 2.5rem;
        }
        .step {
            display: flex;
            align-items: center;
            gap: 0.6rem;
        }
        .step-dot {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: var(--card-bg);
            border: 2px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
            font-weight: 700;
            color: var(--text-light);
            transition: var(--transition);
        }
        .step.active .step-dot {
            background: var(--gradient);
            border-color: transparent;
            color: white;
        }
        .step.done .step-dot {
            background: var(--secondary);
            border-color: transparent;
            color: white;
        }
        .step-label { font-size: 0.85rem; font-weight: 600; color: var(--text-light); }
        .step.active .step-label { color: var(--primary); }
        .step-line { flex: 1; height: 2px; background: var(--border); margin: 0 0.5rem; transition: var(--transition); }
        .step-line.done { background: var(--secondary); }

        /* Section Dividers */
        .section-divider {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin: 1.8rem 0;
            color: var(--text-light);
            font-size: 0.85rem;
            font-weight: 500;
        }
        .section-divider::before, .section-divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: var(--border);
        }

        /* Floating Label Input Groups */
        .input-group {
            margin-bottom: 1.6rem;
            position: relative;
        }
        .input-group i.field-icon {
            position: absolute;
            left: 1.1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-light);
            transition: var(--transition);
            z-index: 2;
            font-size: 1rem;
        }
        .input-group.textarea-group i.field-icon { top: 1.3rem; transform: none; }

        .input-group input,
        .input-group textarea {
            width: 100%;
            padding: 1.15rem 1rem 1.15rem 2.9rem;
            border: 2px solid var(--border);
            border-radius: 14px;
            font-size: 1rem;
            font-family: inherit;
            background: var(--card-bg);
            color: var(--text-dark);
            transition: var(--transition);
        }
        .input-group textarea {
            resize: none;
            min-height: 90px;
            padding-top: 1rem;
        }
        .input-group label {
            position: absolute;
            left: 2.9rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-light);
            font-size: 1rem;
            pointer-events: none;
            transition: var(--transition);
            z-index: 1;
            background: transparent;
        }
        .input-group.textarea-group label { top: 1.2rem; transform: none; }

        .input-group input:focus,
        .input-group input:not(:placeholder-shown),
        .input-group textarea:focus,
        .input-group textarea:not(:placeholder-shown) {
            border-color: var(--primary);
            outline: none;
            background: var(--bg-body);
            box-shadow: 0 0 0 4px rgba(124, 58, 237, 0.08);
        }
        .input-group input:focus + label,
        .input-group input:not(:placeholder-shown) + label,
        .input-group textarea:focus + label,
        .input-group textarea:not(:placeholder-shown) + label {
            top: -0.6rem;
            left: 1rem;
            transform: none;
            font-size: 0.78rem;
            background: var(--bg-body);
            padding: 0 0.4rem;
            color: var(--primary);
            font-weight: 600;
            z-index: 3;
        }
        .input-group.textarea-group input:focus + label,
        .input-group.textarea-group textarea:focus + label,
        .input-group.textarea-group textarea:not(:placeholder-shown) + label {
            top: -0.6rem;
        }
        .input-group input:focus ~ i.field-icon,
        .input-group textarea:focus ~ i.field-icon { color: var(--primary); }
        .input-group input:not(:placeholder-shown) ~ i.field-icon,
        .input-group textarea:not(:placeholder-shown) ~ i.field-icon { color: var(--text-dark); }

        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }

        /* Password Strength */
        .strength-meter { margin-top: 0.5rem; }
        .strength-bars { display: flex; gap: 4px; margin-bottom: 0.3rem; }
        .bar { flex: 1; height: 4px; background: var(--border); border-radius: 2px; transition: background 0.3s; }
        .strength-label { font-size: 0.78rem; color: var(--text-light); height: 1rem; }

        /* Submit Button */
        .btn-submit {
            width: 100%;
            padding: 1.1rem;
            background: var(--gradient);
            color: white;
            border: none;
            border-radius: 14px;
            font-size: 1.05rem;
            font-family: inherit;
            font-weight: 700;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.7rem;
            box-shadow: 0 4px 15px rgba(124, 58, 237, 0.3);
            margin-top: 0.5rem;
        }
        .btn-submit:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(124, 58, 237, 0.4);
        }

        /* Alerts */
        .alert {
            padding: 1rem 1.2rem;
            border-radius: 12px;
            margin-bottom: 2rem;
            font-size: 0.95rem;
            display: flex;
            align-items: flex-start;
            gap: 0.8rem;
        }
        .alert-error { background: #fee2e2; color: #991b1b; border-left: 4px solid #ef4444; }
        .alert-success { background: #d1fae5; color: #065f46; border-left: 4px solid #10b981; }
        body.dark .alert-error { background: rgba(239, 68, 68, 0.12); color: #f87171; border-left-color: #f87171; }
        body.dark .alert-success { background: rgba(16, 185, 129, 0.12); color: #6ee7b7; border-left-color: #6ee7b7; }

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
        }
        .auth-links a:hover { text-decoration: underline; }

        .terms-note {
            text-align: center;
            font-size: 0.82rem;
            color: var(--text-light);
            margin-top: 1.2rem;
            line-height: 1.5;
        }

        /* Success state card */
        .success-card {
            text-align: center;
            padding: 3rem 2rem;
        }
        .success-icon {
            width: 90px;
            height: 90px;
            background: linear-gradient(135deg, #10b981, #34d399);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            color: white;
            margin: 0 auto 1.5rem;
            box-shadow: 0 10px 30px rgba(16, 185, 129, 0.3);
            animation: successPop 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
        }
        @keyframes successPop {
            from { transform: scale(0); opacity: 0; }
            to { transform: scale(1); opacity: 1; }
        }
        .success-card h3 {
            font-family: 'Outfit', sans-serif;
            font-size: 1.8rem;
            font-weight: 800;
            margin-bottom: 0.8rem;
            color: var(--text-dark);
        }
        .success-card p { color: var(--text-light); margin-bottom: 2rem; line-height: 1.6; }
        .btn-login {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: var(--gradient);
            color: white;
            text-decoration: none;
            padding: 0.9rem 2.5rem;
            border-radius: 14px;
            font-weight: 700;
            transition: var(--transition);
            box-shadow: 0 4px 15px rgba(124, 58, 237, 0.3);
        }
        .btn-login:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(124, 58, 237, 0.4); }

        @media (max-width: 991px) {
            .split-layout { flex-direction: column; }
            .register-main { padding: 5rem 1.5rem 2.5rem; }
            .register-container { margin: 0 auto; }
        }
        @media (max-width: 600px) {
            .form-row { grid-template-columns: 1fr; gap: 0; }
        }
    </style>
</head>
<body>
    <div class="split-layout">
        <!-- Left Sidebar -->
        <div class="register-sidebar">
            <div class="sidebar-blob blob-1"></div>
            <div class="sidebar-blob blob-2"></div>

            <div class="sidebar-top">
                <div class="sidebar-logo">
                    <i class="fas fa-heartbeat"></i> <?php echo SITE_NAME; ?>
                </div>
                <div class="sidebar-headline">Start your health journey today.</div>
                <p class="sidebar-sub">Join thousands of patients managing their healthcare appointments effortlessly — for free.</p>
            </div>

            <div class="features-list">
                <div class="feature-item">
                    <div class="feature-icon"><i class="fas fa-calendar-check"></i></div>
                    <div class="feature-text">
                        <strong>Easy Appointments</strong>
                        <span>Book in seconds, anytime you need.</span>
                    </div>
                </div>
                <div class="feature-item">
                    <div class="feature-icon"><i class="fas fa-user-md"></i></div>
                    <div class="feature-text">
                        <strong>Top Doctors</strong>
                        <span>Access verified medical professionals.</span>
                    </div>
                </div>
                <div class="feature-item">
                    <div class="feature-icon"><i class="fas fa-shield-alt"></i></div>
                    <div class="feature-text">
                        <strong>Secure & Private</strong>
                        <span>Your data is always encrypted and safe.</span>
                    </div>
                </div>
                <div class="feature-item">
                    <div class="feature-icon"><i class="fas fa-bell"></i></div>
                    <div class="feature-text">
                        <strong>Smart Reminders</strong>
                        <span>Never miss an appointment again.</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Form Area -->
        <div class="register-main">
            <button class="theme-toggle-fixed" id="themeToggle" aria-label="Toggle theme">
                <i class="fas fa-moon"></i>
            </button>

            <div class="register-container">
                <?php if ($success): ?>
                    <div class="success-card">
                        <div class="success-icon"><i class="fas fa-check"></i></div>
                        <h3>Account Created!</h3>
                        <p>Welcome to <?php echo SITE_NAME; ?>! Your account has been set up successfully. You can now login and start booking appointments.</p>
                        <a href="login.php" class="btn-login"><i class="fas fa-sign-in-alt"></i> Go to Login</a>
                    </div>
                <?php else: ?>
                    <div class="form-header">
                        <div class="header-icon"><i class="fas fa-user-circle"></i></div>
                        <h2>Create Account</h2>
                        <p>Fill in your details to get started — it only takes a minute.</p>
                    </div>

                    <?php if ($error): ?>
                        <div class="alert alert-error">
                            <i class="fas fa-exclamation-circle" style="margin-top: 2px; flex-shrink:0;"></i>
                            <span><?php echo $error; ?></span>
                        </div>
                    <?php endif; ?>

                    <form method="POST" id="registerForm">

                        <div class="section-divider">Personal Information</div>

                        <div class="form-row">
                            <div class="input-group">
                                <input type="text" name="full_name" id="full_name" placeholder=" " value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>" required>
                                <label for="full_name">Full Name</label>
                                <i class="fas fa-user field-icon"></i>
                            </div>
                            <div class="input-group">
                                <input type="tel" name="phone" id="phone" placeholder=" " value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>" required>
                                <label for="phone">Phone Number</label>
                                <i class="fas fa-phone field-icon"></i>
                            </div>
                        </div>

                        <div class="input-group">
                            <input type="email" name="email" id="email" placeholder=" " value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                            <label for="email">Email Address</label>
                            <i class="fas fa-envelope field-icon"></i>
                        </div>

                        <div class="input-group textarea-group">
                            <textarea name="address" id="address" placeholder=" " rows="3"><?php echo htmlspecialchars($_POST['address'] ?? ''); ?></textarea>
                            <label for="address">Home Address (optional)</label>
                            <i class="fas fa-map-marker-alt field-icon"></i>
                        </div>

                        <div class="section-divider">Set Password</div>

                        <div class="form-row">
                            <div class="input-group">
                                <input type="password" name="password" id="password" placeholder=" " required>
                                <label for="password">Password</label>
                                <i class="fas fa-lock field-icon"></i>
                            </div>
                            <div class="input-group">
                                <input type="password" name="confirm_password" id="confirm_password" placeholder=" " required>
                                <label for="confirm_password">Confirm Password</label>
                                <i class="fas fa-check-circle field-icon"></i>
                            </div>
                        </div>

                        <div class="strength-meter">
                            <div class="strength-bars">
                                <div class="bar" id="bar1"></div>
                                <div class="bar" id="bar2"></div>
                                <div class="bar" id="bar3"></div>
                                <div class="bar" id="bar4"></div>
                            </div>
                            <div class="strength-label" id="strengthLabel"></div>
                        </div>

                        <button type="submit" class="btn-submit">
                            <i class="fas fa-user-plus"></i> Create My Account
                        </button>
                    </form>

                    <div class="auth-links">
                        Already have an account? <a href="login.php">Sign in</a>
                    </div>
                    <div class="terms-note">
                        By registering, you agree to our Terms of Service and Privacy Policy.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        // Password Strength Meter
        const passwordInput = document.getElementById('password');
        const bars = [document.getElementById('bar1'), document.getElementById('bar2'), document.getElementById('bar3'), document.getElementById('bar4')];
        const strengthLabel = document.getElementById('strengthLabel');
        const colors = ['#ef4444', '#f59e0b', '#10b981', '#6366f1'];
        const labels = ['Weak', 'Fair', 'Good', 'Strong'];

        if (passwordInput) {
            passwordInput.addEventListener('input', function() {
                const val = this.value;
                let strength = 0;
                if (val.length >= 8) strength++;
                if (/[A-Z]/.test(val)) strength++;
                if (/[0-9]/.test(val)) strength++;
                if (/[^A-Za-z0-9]/.test(val)) strength++;

                bars.forEach((bar, i) => {
                    bar.style.background = i < strength ? colors[strength - 1] : 'var(--border)';
                });
                strengthLabel.textContent = val.length > 0 ? labels[strength - 1] || '' : '';
                strengthLabel.style.color = strength > 0 ? colors[strength - 1] : 'var(--text-light)';
            });
        }

        // Theme Switcher
        const themeToggle = document.getElementById('themeToggle');
        const currentTheme = localStorage.getItem('theme') || 'light';

        if (currentTheme === 'dark') {
            document.body.classList.add('dark');
            themeToggle.innerHTML = '<i class="fas fa-sun"></i>';
        }

        themeToggle.addEventListener('click', () => {
            document.body.classList.toggle('dark');
            const isDark = document.body.classList.contains('dark');
            localStorage.setItem('theme', isDark ? 'dark' : 'light');
            themeToggle.style.transform = 'scale(0.8) rotate(-90deg)';
            setTimeout(() => {
                themeToggle.innerHTML = isDark ? '<i class="fas fa-sun"></i>' : '<i class="fas fa-moon"></i>';
                themeToggle.style.transform = '';
            }, 150);
        });
    </script>
</body>
</html>