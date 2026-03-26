<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once 'includes/config.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

// Featured doctors (limit 6)
$sql = "SELECT d.*, 
               COALESCE(AVG(r.rating), 0) as avg_rating,
               COUNT(DISTINCT r.review_id) as total_reviews
        FROM doctors d
        LEFT JOIN reviews r ON d.doctor_id = r.doctor_id
        WHERE d.is_available = true
        GROUP BY d.doctor_id
        ORDER BY avg_rating DESC
        LIMIT 6";
$featured_doctors = fetchAll($conn, $sql);

$total_doctors = fetchOne($conn, "SELECT COUNT(*) as count FROM doctors WHERE is_available = true")['count'];
$total_patients = fetchOne($conn, "SELECT COUNT(*) as count FROM users WHERE role='patient'")['count'];
$total_appointments = fetchOne($conn, "SELECT COUNT(*) as count FROM appointments")['count'];

$currentUser = $auth->getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?> – Your Trusted Healthcare Partner</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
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
            --transition: all 0.3s ease;
            --gradient: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 50%, var(--secondary) 100%);
            --gradient-hover: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary) 100%);
            --bg-body: #f5f7fa;
            --card-bg: white;
            --text-dark: #2D4059;
            --text-light: #6B7A8D;
        }

        body {
            background: var(--bg-body);
            transition: background 0.3s, color 0.3s;
            padding-top: 1rem;
        }

        /* Dark mode - vibrant new palette */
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

        body.dark .stat-item,
        body.dark .doctor-card,
        body.dark .footer-section a,
        body.dark .footer {
            background: var(--card-bg);
            border-color: var(--border);
        }

        body.dark .footer {
            background: linear-gradient(135deg, #0F172A 0%, #0A0F1A 100%);
        }

        /* Theme toggle */
        .theme-toggle {
            cursor: pointer;
            background: none;
            border: none;
            font-size: 1.2rem;
            color: var(--text-dark);
            padding: 0.5rem;
            transition: transform 0.2s;
        }
        .theme-toggle:hover {
            transform: rotate(15deg);
        }

        /* Hero Section */
        .hero {
            background: var(--gradient);
            color: white;
            padding: 5rem 2rem;
            border-radius: 2rem;
            margin: 2rem 0;
            text-align: center;
            position: relative;
            overflow: hidden;
            box-shadow: var(--shadow-lg);
            animation: fadeInUp 0.8s ease;
        }
        .hero::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -30%;
            width: 200px;
            height: 200px;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
            animation: float 12s infinite linear;
        }
        .hero::after {
            content: '';
            position: absolute;
            bottom: -50%;
            left: -20%;
            width: 250px;
            height: 250px;
            background: rgba(255,255,255,0.05);
            border-radius: 50%;
            animation: float 15s infinite linear reverse;
        }
        @keyframes float {
            0% { transform: translate(0,0) rotate(0deg); }
            100% { transform: translate(30px, -30px) rotate(10deg); }
        }
        .hero h1 {
            font-size: 3.5rem;
            margin-bottom: 1rem;
            position: relative;
            text-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }
        .hero p {
            font-size: 1.3rem;
            margin-bottom: 2rem;
            opacity: 0.95;
            position: relative;
        }

        /* Reveal Animations */
        .reveal {
            opacity: 0;
            transform: translateY(30px);
            transition: all 0.8s cubic-bezier(0.5, 0, 0, 1);
        }
        .reveal.active {
            opacity: 1;
            transform: translateY(0);
        }

        /* Stats Section */
        .stats-section {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin: 3rem 0;
            text-align: center;
        }
        .stat-item {
            background: var(--card-bg);
            padding: 2rem;
            border-radius: 1.5rem;
            box-shadow: var(--shadow-sm);
            transition: all 0.4s ease;
            border-bottom: 4px solid transparent;
            cursor: default;
        }
        .stat-item:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-md);
            border-bottom-color: var(--accent);
        }
        .stat-number {
            font-size: 2.8rem;
            font-weight: 700;
            background: var(--gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            line-height: 1.2;
        }

        /* Navbar - Fixed at Top with Pill Style */
        .navbar-wrapper {
            position: sticky;
            top: 0;
            z-index: 1000;
            padding: 1rem 1rem 0 1rem;
            max-width: 1200px;
            margin: 0 auto;
        }
        .navbar {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            box-shadow: 0 4px 25px rgba(0, 0, 0, 0.08);
            padding: 0.8rem 2rem;
            border-radius: 50px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: all 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.6);
        }
        body.dark .navbar {
            background: rgba(30, 42, 54, 0.85);
            border: 1px solid rgba(255, 255, 255, 0.05);
            box-shadow: 0 4px 25px rgba(0, 0, 0, 0.3);
        }
        .logo {
            font-size: 1.6rem;
            font-weight: 800;
            background: var(--gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            text-decoration: none;
            transition: opacity 0.2s;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .logo:hover { opacity: 0.8; }
        
        .nav-links {
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }

        .nav-link-item {
            color: var(--dark);
            text-decoration: none;
            font-weight: 600;
            transition: all 0.2s;
            position: relative;
            padding: 0.5rem 0;
            font-size: 0.95rem;
        }
        body.dark .nav-link-item { color: var(--text-dark); }
        .nav-link-item:hover { color: var(--primary); }
        .nav-link-item::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 0;
            height: 3px;
            background: var(--gradient);
            transition: width 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            border-radius: 3px;
        }
        .nav-link-item:hover::after { width: 100%; }

        /* Navbar Buttons */
        .nav-btn-primary {
            background: var(--gradient);
            color: white !important;
            padding: 0.6rem 1.5rem;
            border-radius: 30px;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.95rem;
            box-shadow: 0 4px 10px rgba(79, 70, 229, 0.2);
            transition: all 0.3s;
        }
        .nav-btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(79, 70, 229, 0.3);
        }
        .nav-btn-outline {
            border: 2px solid var(--border);
            color: var(--dark);
            padding: 0.5rem 1.2rem;
            border-radius: 30px;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.95rem;
            transition: all 0.3s;
        }
        body.dark .nav-btn-outline { color: var(--text-dark); border-color: rgba(255,255,255,0.2); }
        .nav-btn-outline:hover {
            border-color: var(--primary);
            color: var(--primary);
        }

        @media (max-width: 768px) {
            .navbar-wrapper { padding: 0.5rem 0.5rem 0 0.5rem; }
            .navbar {
                flex-direction: column;
                padding: 1rem;
                border-radius: 20px;
            }
            .nav-links {
                flex-wrap: wrap;
                justify-content: center;
                gap: 1rem;
                margin-top: 1rem;
            }
        }
        .stat-label {
            color: var(--gray);
            font-size: 1.1rem;
            margin-top: 0.5rem;
            font-weight: 500;
        }

        /* Section Title */
        .section-header {
            margin: 3rem 0 1.5rem;
            position: relative;
        }
        .section-header h2 {
            font-size: 2rem;
            display: inline-block;
            position: relative;
            margin: 0;
            color: var(--text-dark);
        }
        .section-header h2:after {
            content: '';
            position: absolute;
            bottom: -12px;
            left: 0;
            width: 60px;
            height: 4px;
            background: var(--gradient);
            border-radius: 2px;
        }

        /* Doctor Cards */
        .doctor-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 2rem;
            margin: 2rem 0;
        }
        .doctor-card {
            background: var(--card-bg);
            border-radius: 1.5rem;
            overflow: hidden;
            box-shadow: var(--shadow-md);
            transition: all 0.4s cubic-bezier(0.2, 0.9, 0.4, 1.1);
            border: 1px solid var(--border);
            cursor: pointer;
        }
        .doctor-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-lg);
            border-color: var(--primary-light);
        }
        .card-image {
            position: relative;
            height: 240px;
            overflow: hidden;
        }
        .card-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.6s ease;
        }
        .doctor-card:hover .card-image img {
            transform: scale(1.05);
        }
        .availability-badge {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: var(--secondary);
            color: white;
            padding: 0.3rem 1rem;
            border-radius: 30px;
            font-size: 0.75rem;
            font-weight: 600;
            box-shadow: var(--shadow-sm);
            z-index: 2;
        }
        .card-content {
            padding: 1.5rem;
        }
        .card-content h3 {
            font-size: 1.3rem;
            margin-bottom: 0.3rem;
            color: var(--text-dark);
        }
        .specialization {
            color: var(--primary);
            font-weight: 500;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .rating {
            display: flex;
            align-items: center;
            gap: 0.2rem;
            margin-bottom: 0.5rem;
        }
        .rating i {
            color: #ffc107;
        }
        .rating span {
            color: var(--gray);
            font-size: 0.85rem;
            margin-left: 0.3rem;
        }
        .fee {
            font-weight: 700;
            color: var(--accent);
            margin-top: 0.5rem;
        }
        .card-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 1rem;
            padding-top: 0.5rem;
            border-top: 1px solid var(--border);
        }
        .card-footer span {
            color: var(--text-dark);
        }
        /* Book Now button - solid accent with glow */
        .card-footer .btn-primary {
            background: var(--accent);
            color: white;
            transition: all 0.3s;
            box-shadow: 0 4px 10px rgba(247, 159, 31, 0.3);
        }
        .card-footer .btn-primary:hover {
            background: #E67E22;
            transform: scale(1.05);
            box-shadow: 0 6px 15px rgba(247, 159, 31, 0.4);
        }
        body.dark .card-footer .btn-primary {
            background: var(--accent);
            box-shadow: 0 4px 10px rgba(249, 115, 22, 0.4);
        }
        body.dark .card-footer .btn-primary:hover {
            background: #EA580C;
        }

        /* CTA Section */
        .cta-section {
            background: var(--gradient);
            color: white;
            padding: 4rem;
            border-radius: 2rem;
            text-align: center;
            margin: 3rem 0;
            box-shadow: var(--shadow-lg);
            position: relative;
            overflow: hidden;
        }
        .cta-section::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -30%;
            width: 200px;
            height: 200px;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
            animation: float 12s infinite linear;
        }
        .cta-section h2 {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }
        .cta-section h2:after {
            background: white;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
        }
        .cta-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 2rem;
        }
        .cta-buttons .btn-primary {
            background: white;
            color: var(--primary);
            transition: all 0.3s;
        }
        .cta-buttons .btn-primary:hover {
            background: var(--accent);
            color: white;
            border-color: var(--accent);
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.2);
        }
        .cta-buttons .btn-secondary {
            background: transparent;
            color: white;
            border-color: white;
        }
        .cta-buttons .btn-secondary:hover {
            background: white;
            color: var(--primary);
            transform: translateY(-2px);
        }

        /* Footer - Modern & Attractive */
        .footer {
            background: linear-gradient(135deg, #1a2c3e 0%, #0f1a24 100%);
            color: #e0e0e0;
            padding: 3rem 0 1.5rem;
            margin-top: 4rem;
            border-radius: 2rem 2rem 0 0;
            position: relative;
            overflow: hidden;
        }
        body.dark .footer {
            background: linear-gradient(135deg, #0F172A 0%, #0A0F1A 100%);
        }
        .footer::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary), var(--secondary), var(--accent));
        }
        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 2rem;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem;
        }
        .footer-section h3 {
            color: white;
            font-size: 1.2rem;
            margin-bottom: 1.2rem;
            position: relative;
            display: inline-block;
        }
        .footer-section h3:after {
            content: '';
            position: absolute;
            bottom: -6px;
            left: 0;
            width: 35px;
            height: 2px;
            background: var(--accent);
        }
        .footer-section p {
            line-height: 1.6;
            margin-bottom: 1rem;
            font-size: 0.9rem;
        }
        .footer-section a {
            color: #ccc;
            text-decoration: none;
            display: block;
            margin-bottom: 0.6rem;
            transition: all 0.2s;
            font-size: 0.9rem;
        }
        .footer-section a:hover {
            color: var(--accent);
            transform: translateX(5px);
        }
        .social-links {
            display: flex;
            gap: 1rem;
            margin-top: 1rem;
        }
        .social-links a {
            width: 36px;
            height: 36px;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s;
            margin: 0;
        }
        .social-links a:hover {
            background: var(--accent);
            transform: translateY(-3px);
            color: white;
        }
        .footer-section .contact-info {
            list-style: none;
            padding: 0;
        }
        .footer-section .contact-info li {
            margin-bottom: 0.8rem;
            display: flex;
            align-items: center;
            gap: 0.8rem;
            font-size: 0.9rem;
        }
        .footer-section .contact-info li i {
            width: 20px;
            color: var(--accent);
        }
        .copyright {
            text-align: center;
            margin-top: 2.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid rgba(255,255,255,0.1);
            font-size: 0.85rem;
            color: #aaa;
        }

        @media (max-width: 768px) {
            .hero h1 { font-size: 2.5rem; }
            .stats-section { grid-template-columns: 1fr; }
            .doctor-grid { grid-template-columns: 1fr; }
            .footer-content {
                grid-template-columns: 1fr;
                text-align: center;
            }
            .footer-section h3:after {
                left: 50%;
                transform: translateX(-50%);
            }
            .footer-section a:hover {
                transform: none;
            }
            .social-links {
                justify-content: center;
            }
            .footer-section .contact-info li {
                justify-content: center;
            }
            .cta-buttons { flex-direction: column; }
            .cta-section h2 { font-size: 1.8rem; }
        }
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>
<body>
    <div class="navbar-wrapper reveal">
        <nav class="navbar">
            <a href="index.php" class="logo"><i class="fas fa-heartbeat"></i> <?php echo SITE_NAME; ?></a>
            <div class="nav-links">
                <?php if ($currentUser): ?>
                    <?php if ($currentUser['type'] == 'user'): ?>
                        <a href="patient/dashboard.php" class="nav-link-item"><i class="fas fa-home"></i> Dashboard</a>
                    <?php
    elseif ($currentUser['type'] == 'doctor'): ?>
                        <a href="doctor/dashboard.php" class="nav-link-item"><i class="fas fa-stethoscope"></i> Dashboard</a>
                    <?php
    endif; ?>
                    <a href="logout.php" class="nav-btn-outline"><i class="fas fa-sign-out-alt"></i> Logout</a>
                <?php
else: ?>
                    <a href="login.php" class="nav-link-item"><i class="fas fa-sign-in-alt"></i> Login</a>
                    <a href="register.php" class="nav-btn-primary"><i class="fas fa-user-plus"></i> Register</a>
                <?php
endif; ?>
                <button class="theme-toggle" id="themeToggle" aria-label="Toggle theme"><i class="fas fa-moon"></i></button>
            </div>
        </nav>
    </div>

    <div class="container">
        <!-- Hero Section -->
        <div class="hero">
            <h1>Your Health, Our Priority</h1>
            <p>Book appointments with the best doctors instantly. 100% secure and free.</p>
        </div>

        <!-- Stats Section -->
        <div class="stats-section">
            <div class="stat-item reveal">
                <div class="stat-number"><?php echo $total_doctors; ?>+</div>
                <div class="stat-label">Expert Doctors</div>
            </div>
            <div class="stat-item reveal" style="transition-delay: 0.1s;">
                <div class="stat-number"><?php echo $total_patients; ?>+</div>
                <div class="stat-label">Happy Patients</div>
            </div>
            <div class="stat-item reveal" style="transition-delay: 0.2s;">
                <div class="stat-number"><?php echo $total_appointments; ?>+</div>
                <div class="stat-label">Appointments Done</div>
            </div>
        </div>

        <!-- Featured Doctors -->
        <div class="section-header reveal">
            <h2>Our Featured Doctors</h2>
        </div>
        <?php if (empty($featured_doctors)): ?>
            <div class="alert alert-warning reveal">No doctors available at the moment.</div>
        <?php
else: ?>
            <div class="doctor-grid">
                <?php $delay = 0;
    foreach ($featured_doctors as $doctor): ?>
                    <div class="doctor-card reveal" style="transition-delay: <?php echo $delay; ?>s;" onclick="location.href='patient/book-appointment.php?doctor_id=<?php echo $doctor['doctor_id']; ?>'">
                        <div class="card-image">
                            <img src="assets/images/doctors/<?php echo $doctor['profile_image'] ?? 'default-doctor.png'; ?>" alt="Dr. <?php echo $doctor['full_name']; ?>">
                            <span class="availability-badge"><i class="fas fa-check-circle"></i> Available</span>
                        </div>
                        <div class="card-content">
                            <h3>Dr. <?php echo htmlspecialchars($doctor['full_name']); ?></h3>
                            <div class="specialization"><i class="fas fa-stethoscope"></i> <?php echo htmlspecialchars($doctor['specialization']); ?></div>
                            <div class="rating">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star<?php echo $i <= round($doctor['avg_rating']) ? '' : '-o'; ?>"></i>
                                <?php
        endfor; ?>
                                <span>(<?php echo $doctor['total_reviews']; ?> reviews)</span>
                            </div>
                            <div class="fee">$<?php echo number_format($doctor['consultation_fee'], 2); ?></div>
                            <div class="card-footer">
                                <span><i class="fas fa-briefcase"></i> <?php echo $doctor['experience_years']; ?> years</span>
                                <span class="btn btn-primary">Book Now</span>
                            </div>
                        </div>
                    </div>
                <?php $delay += 0.1;
    endforeach; ?>
            </div>
        <?php
endif; ?>

        <!-- Call to Action -->
        <?php if (!$currentUser): ?>
        <div class="cta-section reveal">
            <h2>Ready to take control of your health?</h2>
            <p>Join thousands of satisfied patients. Register now and book your first appointment.</p>
            <div class="cta-buttons">
                <a href="register.php" class="btn btn-primary">Register as Patient</a>
                <a href="login.php" class="btn btn-secondary">Login</a>
            </div>
        </div>
        <?php
endif; ?>
    </div>

    <footer class="footer">
        <div class="footer-content">
            <div class="footer-section">
                <h3><?php echo SITE_NAME; ?></h3>
                <p>Your trusted healthcare partner. Book appointments with top doctors easily.</p>
                <div class="social-links">
                    <a href="#"><i class="fab fa-facebook-f"></i></a>
                    <a href="#"><i class="fab fa-twitter"></i></a>
                    <a href="#"><i class="fab fa-instagram"></i></a>
                    <a href="#"><i class="fab fa-linkedin-in"></i></a>
                </div>
            </div>
            <div class="footer-section">
                <h3>Quick Links</h3>
                <a href="index.php">Home</a>
                <a href="#">About Us</a>
                <a href="#">Contact</a>
                <a href="#">FAQs</a>
                <a href="#">Privacy Policy</a>
            </div>
            <div class="footer-section">
                <h3>For Patients</h3>
                <a href="login.php">Login</a>
                <a href="register.php">Register</a>
                <a href="#">Find a Doctor</a>
                <a href="#">Book Appointment</a>
            </div>
            <div class="footer-section">
                <h3>Contact Info</h3>
                <ul class="contact-info">
                    <li><i class="fas fa-map-marker-alt"></i> 123 Health St, Medical City</li>
                    <li><i class="fas fa-phone"></i> +1 234 567 890</li>
                    <li><i class="fas fa-envelope"></i> support@medicare.com</li>
                    <li><i class="fas fa-clock"></i> Mon-Fri: 9am – 6pm</li>
                </ul>
            </div>
        </div>
        <div class="copyright">
            &copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. All rights reserved.
        </div>
    </footer>

    <script>
        // Scroll Reveal Animation
        function reveal() {
            var reveals = document.querySelectorAll(".reveal");
            for (var i = 0; i < reveals.length; i++) {
                var windowHeight = window.innerHeight;
                var elementTop = reveals[i].getBoundingClientRect().top;
                var elementVisible = 50;
                if (elementTop < windowHeight - elementVisible) {
                    reveals[i].classList.add("active");
                }
            }
        }
        window.addEventListener("scroll", reveal);
        reveal(); // Trigger on load

        // Theme switcher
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
            themeToggle.innerHTML = isDark ? '<i class="fas fa-sun"></i>' : '<i class="fas fa-moon"></i>';
        });
    </script>
</body>
</html>