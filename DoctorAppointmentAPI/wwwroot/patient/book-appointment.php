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
$error = '';
$success = '';
$selected_doctor = isset($_GET['doctor_id']) ? (int)$_GET['doctor_id'] : null;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $doctor_id = (int)$_POST['doctor_id'];
    $date = $_POST['appointment_date'];
    $time = $_POST['appointment_time'];
    $symptoms = sanitize($_POST['symptoms'] ?? '');

    if (empty($doctor_id) || empty($date) || empty($time)) {
        $error = 'Please select a doctor, date, and time slot.';
    } else {
        $result = bookAppointment($conn, $patient_id, $doctor_id, $date, $time, $symptoms);
        if ($result) {
            $success = "Appointment booked successfully! Your appointment number is: <strong>#$result</strong>";
        } else {
            $error = 'That slot is already taken. Please choose another time.';
        }
    }
}

$doctors = getAllDoctors($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Appointment - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        :root {
            --primary: #1A5F7A;
            --primary-light: #2C7A9E;
            --primary-dark: #0E4A63;
            --secondary: #57A777;
            --accent: #F79F1F;
            --gradient: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 50%, var(--secondary) 100%);
            --bg: #f5f7fa;
            --card-bg: #ffffff;
            --text: #1e293b;
            --text-muted: #64748b;
            --border: #e2e8f0;
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.06);
            --shadow-md: 0 4px 16px rgba(0,0,0,0.09);
            --shadow-lg: 0 10px 30px rgba(0,0,0,0.12);
            --radius: 16px;
            --transition: all 0.3s cubic-bezier(0.4,0,0.2,1);
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
        }

        /* ─── Navbar ─── */
        .navbar {
            background: rgba(255,255,255,0.88);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border-bottom: 1px solid rgba(255,255,255,0.6);
            box-shadow: 0 2px 12px rgba(0,0,0,0.06);
            padding: 0.9rem 2.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        .logo {
            font-family: 'Outfit', sans-serif;
            font-size: 1.6rem;
            font-weight: 800;
            background: var(--gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .nav-links { display: flex; align-items: center; gap: 1.5rem; }
        .nav-links a {
            color: var(--text-muted);
            text-decoration: none;
            font-weight: 500;
            font-size: 0.95rem;
            padding: 0.4rem 0;
            transition: var(--transition);
            position: relative;
        }
        .nav-links a::after {
            content: '';
            position: absolute;
            bottom: 0; left: 0;
            width: 0; height: 2px;
            background: var(--gradient);
            transition: width 0.3s ease;
            border-radius: 2px;
        }
        .nav-links a:hover { color: var(--primary); }
        .nav-links a:hover::after { width: 100%; }
        .nav-links a.active { color: var(--primary); }
        .nav-links a.active::after { width: 100%; }
        .btn-nav-logout {
            background: #fee2e2;
            color: #b91c1c;
            padding: 0.45rem 1.1rem;
            border-radius: 30px;
            font-weight: 600;
            font-size: 0.9rem;
            text-decoration: none;
            transition: var(--transition);
        }
        .btn-nav-logout:hover { background: #fecaca; }

        /* ─── Page Layout ─── */
        .page-wrapper {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2.5rem 1.5rem 4rem;
        }

        /* ─── Hero Banner ─── */
        .booking-hero {
            background: var(--gradient);
            border-radius: 24px;
            padding: 2.5rem 3rem;
            color: white;
            margin-bottom: 2.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1.5rem;
            position: relative;
            overflow: hidden;
        }
        .booking-hero::before {
            content: '';
            position: absolute;
            width: 350px; height: 350px;
            background: rgba(255,255,255,0.08);
            border-radius: 50%;
            top: -120px; right: -80px;
        }
        .booking-hero::after {
            content: '';
            position: absolute;
            width: 200px; height: 200px;
            background: rgba(255,255,255,0.06);
            border-radius: 50%;
            bottom: -80px; left: 10%;
        }
        .hero-content { position: relative; z-index: 2; }
        .hero-content h1 {
            font-family: 'Outfit', sans-serif;
            font-size: clamp(1.6rem, 3vw, 2.5rem);
            font-weight: 800;
            margin-bottom: 0.5rem;
        }
        .hero-content p { opacity: 0.9; font-size: 1.05rem; }
        .hero-icon {
            width: 90px; height: 90px;
            background: rgba(255,255,255,0.15);
            backdrop-filter: blur(8px);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            position: relative; z-index: 2;
            flex-shrink: 0;
            border: 2px solid rgba(255,255,255,0.25);
        }

        /* ─── Steps Bar ─── */
        .steps-bar {
            display: flex;
            align-items: center;
            gap: 0;
            background: var(--card-bg);
            border-radius: var(--radius);
            padding: 1.2rem 2rem;
            box-shadow: var(--shadow-sm);
            margin-bottom: 2rem;
            border: 1px solid var(--border);
        }
        .step-item {
            flex: 1;
            display: flex;
            align-items: center;
            gap: 0.7rem;
        }
        .step-num {
            width: 36px; height: 36px;
            border-radius: 50%;
            background: #e2e8f0;
            color: var(--text-muted);
            font-weight: 700;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: var(--transition);
            flex-shrink: 0;
        }
        .step-item.active .step-num {
            background: var(--gradient);
            color: white;
            box-shadow: 0 4px 12px rgba(26, 95, 122, 0.3);
        }
        .step-item.done .step-num {
            background: var(--secondary);
            color: white;
        }
        .step-text { line-height: 1.3; }
        .step-text small { font-size: 0.75rem; color: var(--text-muted); }
        .step-text span { font-weight: 600; font-size: 0.9rem; color: var(--text); }
        .step-item.active .step-text span { color: var(--primary); }
        .step-divider { flex: 0 0 2rem; height: 2px; background: var(--border); border-radius: 2px; margin: 0 0.5rem; }
        .step-divider.done { background: var(--secondary); }

        /* ─── Main Grid ─── */
        .booking-grid {
            display: grid;
            grid-template-columns: 1fr 380px;
            gap: 2rem;
            align-items: start;
        }
        @media (max-width: 900px) {
            .booking-grid { grid-template-columns: 1fr; }
        }

        /* ─── Card ─── */
        .card {
            background: var(--card-bg);
            border-radius: var(--radius);
            border: 1px solid var(--border);
            box-shadow: var(--shadow-sm);
            overflow: hidden;
            margin-bottom: 1.5rem;
            animation: fadeUp 0.5s ease;
        }
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(16px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .card-header {
            padding: 1.3rem 1.8rem;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }
        .card-header i {
            width: 36px; height: 36px;
            background: linear-gradient(135deg, rgba(26,95,122,0.12), rgba(87,167,119,0.12));
            color: var(--primary);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
        }
        .card-header h3 {
            font-family: 'Outfit', sans-serif;
            font-weight: 700;
            font-size: 1.05rem;
        }
        .card-body { padding: 1.8rem; }

        /* ─── Doctor Cards Grid ─── */
        .doctor-cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 1rem;
        }
        .doctor-card-option {
            border: 2px solid var(--border);
            border-radius: 14px;
            padding: 1.2rem;
            cursor: pointer;
            transition: var(--transition);
            text-align: center;
            background: var(--bg);
            position: relative;
        }
        .doctor-card-option:hover {
            border-color: var(--primary-light);
            background: rgba(26,95,122,0.04);
            transform: translateY(-3px);
            box-shadow: var(--shadow-md);
        }
        .doctor-card-option.selected {
            border-color: var(--primary);
            background: rgba(26,95,122,0.07);
            box-shadow: 0 0 0 4px rgba(26,95,122,0.1);
        }
        .doctor-card-option.selected .check-badge { display: flex; }
        .check-badge {
            display: none;
            position: absolute;
            top: 0.6rem; right: 0.6rem;
            width: 22px; height: 22px;
            background: var(--primary);
            border-radius: 50%;
            color: white;
            font-size: 0.7rem;
            align-items: center;
            justify-content: center;
        }
        .doctor-avatar {
            width: 72px; height: 72px;
            border-radius: 50%;
            object-fit: cover;
            margin: 0 auto 0.8rem;
            border: 3px solid var(--border);
            display: block;
            transition: var(--transition);
        }
        .doctor-card-option.selected .doctor-avatar { border-color: var(--primary); }
        .doctor-card-option h4 {
            font-size: 0.9rem;
            font-weight: 700;
            color: var(--text);
            margin-bottom: 0.3rem;
        }
        .doctor-card-option .spec-badge {
            display: inline-block;
            background: linear-gradient(135deg, rgba(26,95,122,0.1), rgba(87,167,119,0.1));
            color: var(--primary);
            font-size: 0.72rem;
            font-weight: 600;
            padding: 0.2rem 0.6rem;
            border-radius: 20px;
            margin-bottom: 0.5rem;
        }
        .doctor-card-option .fee {
            font-size: 0.85rem;
            color: var(--text-muted);
            font-weight: 500;
        }
        .doctor-card-option .rating {
            font-size: 0.8rem;
            color: #f59e0b;
            margin-top: 0.3rem;
        }
        /* Hidden select to track value */
        #doctor_id { display: none; }

        /* ─── Date Picker ─── */
        .date-input {
            width: 100%;
            padding: 1rem 1.2rem;
            border: 2px solid var(--border);
            border-radius: 12px;
            font-size: 1.05rem;
            font-family: inherit;
            color: var(--text);
            background: var(--bg);
            transition: var(--transition);
            cursor: pointer;
        }
        .date-input:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 4px rgba(26,95,122,0.08);
            background: white;
        }

        /* ─── Time Slots ─── */
        .time-slots {
            display: flex;
            flex-wrap: wrap;
            gap: 0.6rem;
        }
        .time-slot {
            background: var(--bg);
            border: 2px solid var(--border);
            border-radius: 10px;
            padding: 0.6rem 1.1rem;
            cursor: pointer;
            transition: var(--transition);
            font-weight: 600;
            font-size: 0.9rem;
            color: var(--text-muted);
            display: flex;
            align-items: center;
            gap: 0.4rem;
        }
        .time-slot::before { content: '🕐'; font-size: 0.85rem; }
        .time-slot:hover {
            border-color: var(--primary-light);
            color: var(--primary);
            background: rgba(26,95,122,0.05);
            transform: translateY(-2px);
        }
        .time-slot.selected {
            background: var(--gradient);
            color: white;
            border-color: transparent;
            box-shadow: 0 4px 12px rgba(26,95,122,0.25);
        }
        .time-slot.selected::before { content: '✓'; }
        .slot-placeholder {
            color: var(--text-muted);
            font-size: 0.95rem;
            padding: 1.5rem;
            background: var(--bg);
            border-radius: 12px;
            text-align: center;
            width: 100%;
            border: 2px dashed var(--border);
        }
        .loading-spinner {
            display: none;
            text-align: center;
            padding: 1.5rem;
        }
        .loading-spinner i {
            font-size: 1.8rem;
            color: var(--primary);
            animation: spin 1s linear infinite;
        }
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }

        /* ─── Symptoms ─── */
        .symptoms-input {
            width: 100%;
            padding: 1rem 1.2rem;
            border: 2px solid var(--border);
            border-radius: 12px;
            font-size: 0.95rem;
            font-family: inherit;
            color: var(--text);
            background: var(--bg);
            resize: vertical;
            min-height: 110px;
            transition: var(--transition);
        }
        .symptoms-input:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 4px rgba(26,95,122,0.08);
            background: white;
        }

        /* ─── Submit Button ─── */
        .btn-book {
            width: 100%;
            padding: 1.1rem;
            background: var(--gradient);
            color: white;
            border: none;
            border-radius: 14px;
            font-size: 1.1rem;
            font-family: inherit;
            font-weight: 700;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.7rem;
            box-shadow: 0 4px 15px rgba(26, 95, 122, 0.3);
        }
        .btn-book:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(26, 95, 122, 0.4);
        }
        .btn-book:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none;
        }

        /* ─── Alerts ─── */
        .alert {
            padding: 1rem 1.4rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: flex-start;
            gap: 0.8rem;
            font-size: 0.95rem;
            animation: fadeUp 0.4s ease;
        }
        .alert-error { background: #fee2e2; color: #991b1b; border-left: 4px solid #ef4444; }
        .alert-success { background: #d1fae5; color: #065f46; border-left: 4px solid #10b981; }

        /* ─── Summary Card (right) ─── */
        .summary-card {
            background: var(--card-bg);
            border-radius: var(--radius);
            border: 1px solid var(--border);
            box-shadow: var(--shadow-sm);
            overflow: hidden;
            position: sticky;
            top: 90px;
        }
        .summary-header {
            background: var(--gradient);
            padding: 1.3rem 1.8rem;
            color: white;
        }
        .summary-header h3 {
            font-family: 'Outfit', sans-serif;
            font-weight: 700;
            font-size: 1.05rem;
        }
        .summary-body { padding: 1.5rem 1.8rem; }
        .summary-row {
            display: flex;
            align-items: flex-start;
            gap: 0.8rem;
            padding: 0.8rem 0;
            border-bottom: 1px solid var(--border);
        }
        .summary-row:last-child { border-bottom: none; }
        .summary-icon {
            width: 36px; height: 36px;
            background: linear-gradient(135deg, rgba(26,95,122,0.1), rgba(87,167,119,0.1));
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary);
            font-size: 0.9rem;
            flex-shrink: 0;
        }
        .summary-detail small { display: block; font-size: 0.75rem; color: var(--text-muted); margin-bottom: 0.1rem; }
        .summary-detail span { font-weight: 600; font-size: 0.95rem; color: var(--text); }
        .summary-empty { text-align: center; color: var(--text-muted); font-size: 0.95rem; padding: 1rem 0; }
        .summary-empty i { font-size: 2rem; display: block; margin-bottom: 0.5rem; opacity: 0.4; }

        /* ─── Selected Doctor Preview ─── */
        .selected-doctor-preview {
            display: none;
            align-items: center;
            gap: 1rem;
            background: linear-gradient(135deg, rgba(26,95,122,0.07), rgba(87,167,119,0.07));
            border: 1px solid rgba(26,95,122,0.15);
            border-radius: 12px;
            padding: 1rem 1.2rem;
            margin-bottom: 1.2rem;
        }
        .selected-doctor-preview img {
            width: 50px; height: 50px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--primary-light);
        }
        .selected-doctor-preview .info h4 { font-weight: 700; font-size: 0.95rem; }
        .selected-doctor-preview .info span { font-size: 0.82rem; color: var(--text-muted); }

        /* ─── Success State ─── */
        .success-container {
            text-align: center;
            padding: 4rem 2rem;
        }
        .success-icon-wrap {
            width: 100px; height: 100px;
            background: linear-gradient(135deg, #10b981, #34d399);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            color: white;
            margin: 0 auto 1.5rem;
            box-shadow: 0 10px 30px rgba(16,185,129,0.3);
            animation: popIn 0.5s cubic-bezier(0.34, 1.56, 0.64, 1);
        }
        @keyframes popIn {
            from { transform: scale(0); opacity: 0; }
            to { transform: scale(1); opacity: 1; }
        }
        .success-container h2 {
            font-family: 'Outfit', sans-serif;
            font-size: 2rem;
            font-weight: 800;
            margin-bottom: 0.7rem;
        }
        .success-container p { color: var(--text-muted); line-height: 1.6; margin-bottom: 2rem; }
        .success-actions { display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap; }
        .btn-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.85rem 2rem;
            border-radius: 14px;
            font-weight: 700;
            text-decoration: none;
            transition: var(--transition);
            font-size: 0.95rem;
        }
        .btn-pill-primary { background: var(--gradient); color: white; box-shadow: 0 4px 15px rgba(26,95,122,0.25); }
        .btn-pill-primary:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(26,95,122,0.35); }
        .btn-pill-outline { border: 2px solid var(--border); color: var(--text-muted); }
        .btn-pill-outline:hover { border-color: var(--primary); color: var(--primary); }
    </style>
</head>
<body>
    <nav class="navbar">
        <a href="../index.php" class="logo"><i class="fas fa-heartbeat"></i> <?php echo SITE_NAME; ?></a>
        <div class="nav-links">
            <a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
            <a href="book-appointment.php" class="active"><i class="fas fa-calendar-plus"></i> Book</a>
            <a href="my-appointments.php"><i class="fas fa-calendar-check"></i> Appointments</a>
            <a href="profile.php"><i class="fas fa-user"></i> Profile</a>
            <a href="../logout.php" class="btn-nav-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </nav>

    <div class="page-wrapper">

        <?php if ($success): ?>
        <!-- ─── Success Screen ─── -->
        <div class="success-container">
            <div class="success-icon-wrap"><i class="fas fa-check"></i></div>
            <h2>Appointment Confirmed! 🎉</h2>
            <p><?php echo $success; ?><br>
            We'll see you soon. Make sure to arrive 10 minutes early.</p>
            <div class="success-actions">
                <a href="my-appointments.php" class="btn-pill btn-pill-primary"><i class="fas fa-calendar-check"></i> View My Appointments</a>
                <a href="book-appointment.php" class="btn-pill btn-pill-outline"><i class="fas fa-plus"></i> Book Another</a>
            </div>
        </div>

        <?php else: ?>
        <!-- ─── Hero Banner ─── -->
        <div class="booking-hero">
            <div class="hero-content">
                <h1><i class="fas fa-calendar-plus" style="margin-right:0.5rem;"></i>Book an Appointment</h1>
                <p>Choose your doctor, pick a date and time — we'll handle the rest.</p>
            </div>
            <div class="hero-icon"><i class="fas fa-stethoscope"></i></div>
        </div>

        <!-- ─── Steps Bar ─── -->
        <div class="steps-bar">
            <div class="step-item active" id="stepItem1">
                <div class="step-num">1</div>
                <div class="step-text">
                    <small>Step 1</small>
                    <span>Choose Doctor</span>
                </div>
            </div>
            <div class="step-divider" id="stepDiv1"></div>
            <div class="step-item" id="stepItem2">
                <div class="step-num">2</div>
                <div class="step-text">
                    <small>Step 2</small>
                    <span>Pick Date & Time</span>
                </div>
            </div>
            <div class="step-divider" id="stepDiv2"></div>
            <div class="step-item" id="stepItem3">
                <div class="step-num">3</div>
                <div class="step-text">
                    <small>Step 3</small>
                    <span>Confirm</span>
                </div>
            </div>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error"><i class="fas fa-exclamation-circle" style="font-size:1.2rem;flex-shrink:0;"></i><span><?php echo $error; ?></span></div>
        <?php endif; ?>

        <!-- ─── Main Grid ─── -->
        <div class="booking-grid">
            <!-- LEFT: Form -->
            <div>
                <form method="POST" id="bookingForm">
                    <!-- Doctor Selection -->
                    <div class="card">
                        <div class="card-header">
                            <i class="fas fa-user-md"></i>
                            <h3>Select Your Doctor</h3>
                        </div>
                        <div class="card-body">
                            <select name="doctor_id" id="doctor_id" required>
                                <option value="">-- Choose a doctor --</option>
                                <?php foreach ($doctors as $doc): ?>
                                <option value="<?php echo $doc['doctor_id']; ?>" <?php echo $selected_doctor == $doc['doctor_id'] ? 'selected' : ''; ?>>
                                    <?php echo $doc['full_name']; ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="doctor-cards-grid" id="doctorCardsGrid">
                                <?php foreach ($doctors as $doc): 
                                    $img = !empty($doc['profile_image']) && $doc['profile_image'] !== 'default-doctor.png'
                                        ? '../assets/images/doctors/' . htmlspecialchars($doc['profile_image'])
                                        : 'https://ui-avatars.com/api/?name=' . urlencode($doc['full_name']) . '&background=1A5F7A&color=fff&size=100';
                                    $stars = str_repeat('★', round($doc['rating'] ?? 4)) . str_repeat('☆', 5 - round($doc['rating'] ?? 4));
                                ?>
                                <div class="doctor-card-option <?php echo $selected_doctor == $doc['doctor_id'] ? 'selected' : ''; ?>"
                                     data-id="<?php echo $doc['doctor_id']; ?>"
                                     data-name="<?php echo htmlspecialchars($doc['full_name']); ?>"
                                     data-spec="<?php echo htmlspecialchars($doc['specialization']); ?>"
                                     data-fee="<?php echo number_format($doc['consultation_fee'], 2); ?>"
                                     data-img="<?php echo $img; ?>"
                                     data-rating="<?php echo $doc['rating'] ?? 4.5; ?>">
                                    <div class="check-badge"><i class="fas fa-check"></i></div>
                                    <img src="<?php echo $img; ?>" class="doctor-avatar" alt="Dr. <?php echo $doc['full_name']; ?>">
                                    <h4>Dr. <?php echo htmlspecialchars($doc['full_name']); ?></h4>
                                    <span class="spec-badge"><?php echo htmlspecialchars($doc['specialization']); ?></span>
                                    <div class="fee"><i class="fas fa-dollar-sign" style="font-size:0.75rem;"></i><?php echo number_format($doc['consultation_fee'], 2); ?></div>
                                    <div class="rating"><?php echo $stars; ?> <?php echo number_format($doc['rating'] ?? 4.5, 1); ?></div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Date & Time -->
                    <div class="card">
                        <div class="card-header">
                            <i class="fas fa-calendar-alt"></i>
                            <h3>Date & Time</h3>
                        </div>
                        <div class="card-body">
                            <div style="margin-bottom:1.5rem;">
                                <label style="display:block;font-weight:600;margin-bottom:0.6rem;font-size:0.9rem;color:var(--text-muted);">
                                    <i class="fas fa-calendar" style="margin-right:0.4rem;color:var(--primary);"></i>Appointment Date
                                </label>
                                <input type="date" name="appointment_date" id="appointment_date"
                                       class="date-input"
                                       min="<?php echo date('Y-m-d'); ?>" required>
                            </div>

                            <div>
                                <label style="display:block;font-weight:600;margin-bottom:0.8rem;font-size:0.9rem;color:var(--text-muted);">
                                    <i class="fas fa-clock" style="margin-right:0.4rem;color:var(--primary);"></i>Available Time Slots
                                </label>
                                <div id="timeSlotsContainer">
                                    <div class="slot-placeholder" id="slotPlaceholder">
                                        <i class="fas fa-calendar-alt" style="font-size:1.5rem;display:block;margin-bottom:0.5rem;opacity:0.4;"></i>
                                        Select a doctor and date to see available slots
                                    </div>
                                    <div class="time-slots" id="timeSlots"></div>
                                    <div class="loading-spinner" id="loadingSpinner">
                                        <i class="fas fa-spinner"></i>
                                        <p style="margin-top:0.5rem;font-size:0.9rem;color:var(--text-muted);">Loading available slots…</p>
                                    </div>
                                </div>
                                <input type="hidden" name="appointment_time" id="appointment_time" required>
                            </div>
                        </div>
                    </div>

                    <!-- Symptoms -->
                    <div class="card">
                        <div class="card-header">
                            <i class="fas fa-notes-medical"></i>
                            <h3>Symptoms / Notes <span style="font-weight:400;color:var(--text-muted);font-size:0.85rem;">(Optional)</span></h3>
                        </div>
                        <div class="card-body">
                            <textarea name="symptoms" id="symptoms" class="symptoms-input"
                                placeholder="Describe your symptoms or the reason for your visit…"></textarea>
                        </div>
                    </div>

                    <button type="submit" class="btn-book" id="submitBtn">
                        <i class="fas fa-calendar-check"></i> Confirm Appointment
                    </button>
                </form>
            </div>

            <!-- RIGHT: Summary -->
            <div>
                <div class="summary-card">
                    <div class="summary-header">
                        <h3><i class="fas fa-receipt" style="margin-right:0.5rem;"></i>Booking Summary</h3>
                    </div>
                    <div class="summary-body" id="summaryBody">
                        <div class="summary-empty">
                            <i class="fas fa-stethoscope"></i>
                            Your selection will appear here
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script>
        // ── Doctor Cards Selection ──
        const doctorCards = document.querySelectorAll('.doctor-card-option');
        const hiddenSelect = document.getElementById('doctor_id');
        const summaryBody = document.getElementById('summaryBody');

        let selectedDoctorData = null;
        let selectedDate = '';
        let selectedTime = '';

        function updateSummary() {
            if (!selectedDoctorData) {
                summaryBody.innerHTML = `<div class="summary-empty"><i class="fas fa-stethoscope"></i>Your selection will appear here</div>`;
                return;
            }
            let html = `
                <div class="summary-row">
                    <div class="summary-icon"><i class="fas fa-user-md"></i></div>
                    <div class="summary-detail">
                        <small>Doctor</small>
                        <span>Dr. ${selectedDoctorData.name}</span>
                    </div>
                </div>
                <div class="summary-row">
                    <div class="summary-icon"><i class="fas fa-stethoscope"></i></div>
                    <div class="summary-detail">
                        <small>Specialization</small>
                        <span>${selectedDoctorData.spec}</span>
                    </div>
                </div>
                <div class="summary-row">
                    <div class="summary-icon"><i class="fas fa-dollar-sign"></i></div>
                    <div class="summary-detail">
                        <small>Consultation Fee</small>
                        <span>$${selectedDoctorData.fee}</span>
                    </div>
                </div>`;
            if (selectedDate) {
                html += `<div class="summary-row">
                    <div class="summary-icon"><i class="fas fa-calendar"></i></div>
                    <div class="summary-detail">
                        <small>Date</small>
                        <span>${new Date(selectedDate + 'T00:00:00').toLocaleDateString('en-US',{weekday:'long',year:'numeric',month:'long',day:'numeric'})}</span>
                    </div>
                </div>`;
            }
            if (selectedTime) {
                html += `<div class="summary-row">
                    <div class="summary-icon"><i class="fas fa-clock"></i></div>
                    <div class="summary-detail">
                        <small>Time</small>
                        <span>${selectedTime.substring(0,5)}</span>
                    </div>
                </div>`;
            }
            summaryBody.innerHTML = html;
        }

        function updateSteps() {
            const s1 = document.getElementById('stepItem1');
            const s2 = document.getElementById('stepItem2');
            const s3 = document.getElementById('stepItem3');
            const d1 = document.getElementById('stepDiv1');
            const d2 = document.getElementById('stepDiv2');
            if (selectedDoctorData) {
                s1.classList.add('done');
                s1.querySelector('.step-num').innerHTML = '<i class="fas fa-check" style="font-size:0.8rem;"></i>';
                d1.classList.add('done');
                s2.classList.add('active');
            }
            if (selectedDate && selectedTime) {
                s2.classList.add('done');
                s2.querySelector('.step-num').innerHTML = '<i class="fas fa-check" style="font-size:0.8rem;"></i>';
                d2.classList.add('done');
                s3.classList.add('active');
            }
        }

        doctorCards.forEach(card => {
            card.addEventListener('click', function() {
                doctorCards.forEach(c => c.classList.remove('selected'));
                this.classList.add('selected');
                const id = this.dataset.id;
                hiddenSelect.value = id;
                selectedDoctorData = {
                    name: this.dataset.name,
                    spec: this.dataset.spec,
                    fee: this.dataset.fee,
                    img: this.dataset.img,
                    rating: this.dataset.rating
                };
                updateSummary();
                loadSlots();
                updateSteps();
            });
        });

        // ── Date Change ──
        document.getElementById('appointment_date').addEventListener('change', function() {
            selectedDate = this.value;
            updateSummary();
            loadSlots();
        });

        // ── Load Time Slots ──
        function loadSlots() {
            const doctorId = hiddenSelect.value;
            const date = document.getElementById('appointment_date').value;
            const placeholder = document.getElementById('slotPlaceholder');
            const slots = document.getElementById('timeSlots');
            const spinner = document.getElementById('loadingSpinner');

            if (!doctorId || !date) return;

            placeholder.style.display = 'none';
            slots.innerHTML = '';
            spinner.style.display = 'block';
            document.getElementById('appointment_time').value = '';
            selectedTime = '';
            updateSummary();

            $.ajax({
                url: '../api/get-slots.php',
                type: 'GET',
                data: { doctor_id: doctorId, date: date },
                dataType: 'json',
                success: function(data) {
                    spinner.style.display = 'none';
                    if (!data || data.length === 0) {
                        slots.innerHTML = `<div class="slot-placeholder" style="color:#ef4444;border-color:#fca5a5;background:#fee2e2;">
                            <i class="fas fa-calendar-times" style="font-size:1.5rem;display:block;margin-bottom:0.5rem;opacity:0.6;"></i>
                            No available slots for this date. Please try another day.
                        </div>`;
                    } else {
                        let html = '';
                        $.each(data, function(i, slot) {
                            const time = slot.substring(0,5);
                            html += `<div class="time-slot" data-time="${slot}">${time}</div>`;
                        });
                        slots.innerHTML = html;
                        document.querySelectorAll('.time-slot').forEach(slotEl => {
                            slotEl.addEventListener('click', function() {
                                document.querySelectorAll('.time-slot').forEach(s => s.classList.remove('selected'));
                                this.classList.add('selected');
                                const t = this.dataset.time;
                                document.getElementById('appointment_time').value = t;
                                selectedTime = t;
                                updateSummary();
                                updateSteps();
                            });
                        });
                    }
                },
                error: function() {
                    spinner.style.display = 'none';
                    slots.innerHTML = `<div class="slot-placeholder">Error loading slots. Please refresh and try again.</div>`;
                }
            });
        }

        // ── Pre-select doctor from URL ──
        <?php if ($selected_doctor): ?>
        const preCard = document.querySelector('[data-id="<?php echo $selected_doctor; ?>"]');
        if (preCard) {
            preCard.classList.add('selected');
            hiddenSelect.value = '<?php echo $selected_doctor; ?>';
            selectedDoctorData = {
                name: preCard.dataset.name,
                spec: preCard.dataset.spec,
                fee: preCard.dataset.fee,
                img: preCard.dataset.img,
                rating: preCard.dataset.rating
            };
            updateSummary();
            updateSteps();
        }
        <?php endif; ?>

        // ── Date: pre-populate today's date ──
        const dateInput = document.getElementById('appointment_date');
        if (!dateInput.value) {
            const today = new Date();
            const yyyy = today.getFullYear();
            const mm = String(today.getMonth()+1).padStart(2,'0');
            const dd = String(today.getDate()).padStart(2,'0');
            dateInput.value = `${yyyy}-${mm}-${dd}`;
            selectedDate = dateInput.value;
        }
    </script>
</body>
</html>