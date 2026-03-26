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
$appointments = getPatientAppointments($conn, $patient_id);

$upcoming = array_filter($appointments, function ($apt) {
    return in_array($apt['status'], ['pending', 'confirmed']) && strtotime($apt['appointment_date']) >= strtotime(date('Y-m-d'));
});
$past = array_filter($appointments, function ($apt) {
    return in_array($apt['status'], ['completed', 'cancelled']) || strtotime($apt['appointment_date']) < strtotime(date('Y-m-d'));
});

usort($upcoming, fn($a, $b) => strtotime($a['appointment_date'].' '.$a['appointment_time']) - strtotime($b['appointment_date'].' '.$b['appointment_time']));
usort($past, fn($a, $b) => strtotime($b['appointment_date'].' '.$b['appointment_time']) - strtotime($a['appointment_date'].' '.$a['appointment_time']));

$message = $_SESSION['message'] ?? '';
$error   = $_SESSION['error']   ?? '';
unset($_SESSION['message'], $_SESSION['error']);

$statusConfig = [
    'pending'   => ['color' => '#f59e0b', 'bg' => '#fef3c7', 'icon' => 'fa-clock',         'label' => 'Pending'],
    'confirmed' => ['color' => '#10b981', 'bg' => '#d1fae5', 'icon' => 'fa-check-circle',   'label' => 'Confirmed'],
    'completed' => ['color' => '#6366f1', 'bg' => '#ede9fe', 'icon' => 'fa-star',           'label' => 'Completed'],
    'cancelled' => ['color' => '#ef4444', 'bg' => '#fee2e2', 'icon' => 'fa-times-circle',   'label' => 'Cancelled'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Appointments - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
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
        body { font-family: 'Inter', sans-serif; background: var(--bg); color: var(--text); min-height: 100vh; }

        /* ─── Navbar ─── */
        .navbar {
            background: rgba(255,255,255,0.9);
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
        .nav-links a:hover, .nav-links a.active { color: var(--primary); }
        .nav-links a:hover::after, .nav-links a.active::after { width: 100%; }
        .btn-nav-logout {
            background: #fee2e2; color: #b91c1c;
            padding: 0.45rem 1.1rem;
            border-radius: 30px;
            font-weight: 600; font-size: 0.9rem;
            text-decoration: none;
            transition: var(--transition);
        }
        .btn-nav-logout:hover { background: #fecaca; }

        /* ─── Page Layout ─── */
        .page-wrapper { max-width: 1200px; margin: 0 auto; padding: 2.5rem 1.5rem 4rem; }

        /* ─── Hero ─── */
        .page-hero {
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
        .page-hero::before {
            content: '';
            position: absolute;
            width: 380px; height: 380px;
            background: rgba(255,255,255,0.07);
            border-radius: 50%;
            top: -170px; right: -100px;
        }
        .page-hero::after {
            content: '';
            position: absolute;
            width: 200px; height: 200px;
            background: rgba(255,255,255,0.05);
            border-radius: 50%;
            bottom: -90px; left: 8%;
        }
        .hero-content { position: relative; z-index: 2; }
        .hero-content h1 {
            font-family: 'Outfit', sans-serif;
            font-size: clamp(1.6rem, 3vw, 2.4rem);
            font-weight: 800;
            margin-bottom: 0.5rem;
        }
        .hero-content p { opacity: 0.9; font-size: 1.05rem; }
        .hero-stats {
            display: flex;
            gap: 1.5rem;
            margin-top: 1.5rem;
            flex-wrap: wrap;
        }
        .hero-stat {
            background: rgba(255,255,255,0.15);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 14px;
            padding: 0.8rem 1.4rem;
            text-align: center;
            min-width: 90px;
        }
        .hero-stat strong { display: block; font-size: 1.5rem; font-weight: 800; }
        .hero-stat span { font-size: 0.78rem; opacity: 0.85; }
        .hero-icon {
            width: 90px; height: 90px;
            background: rgba(255,255,255,0.15);
            border: 2px solid rgba(255,255,255,0.25);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            position: relative; z-index: 2;
            flex-shrink: 0;
        }

        /* ─── Alerts ─── */
        .alert {
            padding: 1rem 1.4rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.8rem;
            font-size: 0.95rem;
            animation: fadeUp 0.4s ease;
        }
        .alert-success { background: #d1fae5; color: #065f46; border-left: 4px solid #10b981; }
        .alert-error { background: #fee2e2; color: #991b1b; border-left: 4px solid #ef4444; }
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(12px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* ─── Tabs ─── */
        .tabs-bar {
            background: var(--card-bg);
            border-radius: var(--radius);
            border: 1px solid var(--border);
            padding: 0.4rem;
            display: inline-flex;
            gap: 0.3rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-sm);
        }
        .tab-btn {
            background: transparent;
            border: none;
            padding: 0.7rem 1.8rem;
            font-size: 0.95rem;
            font-weight: 600;
            color: var(--text-muted);
            cursor: pointer;
            border-radius: 10px;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-family: inherit;
        }
        .tab-btn .count {
            background: var(--border);
            border-radius: 20px;
            padding: 0.1rem 0.6rem;
            font-size: 0.8rem;
            font-weight: 700;
            transition: var(--transition);
        }
        .tab-btn.active {
            background: var(--gradient);
            color: white;
            box-shadow: 0 4px 12px rgba(26,95,122,0.25);
        }
        .tab-btn.active .count { background: rgba(255,255,255,0.25); }

        /* ─── Appointment Cards ─── */
        .appointments-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
            gap: 1.5rem;
        }
        .apt-card {
            background: var(--card-bg);
            border-radius: var(--radius);
            border: 1px solid var(--border);
            box-shadow: var(--shadow-sm);
            overflow: hidden;
            transition: var(--transition);
            animation: fadeUp 0.5s ease;
            display: flex;
            flex-direction: column;
        }
        .apt-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
            border-color: rgba(26,95,122,0.2);
        }

        /* Card Top Strip */
        .apt-card-strip {
            height: 6px;
            background: var(--gradient);
        }
        .apt-card-strip.past { background: linear-gradient(135deg, #94a3b8, #64748b); }
        .apt-card-strip.cancelled { background: linear-gradient(135deg, #f87171, #ef4444); }
        .apt-card-strip.completed { background: linear-gradient(135deg, #818cf8, #6366f1); }

        /* Card Meta Row */
        .apt-meta {
            padding: 1rem 1.4rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid var(--border);
        }
        .apt-date {
            display: flex;
            align-items: center;
            gap: 0.6rem;
        }
        .date-box {
            background: linear-gradient(135deg, rgba(26,95,122,0.08), rgba(87,167,119,0.08));
            border: 1px solid rgba(26,95,122,0.15);
            border-radius: 10px;
            padding: 0.5rem 0.9rem;
            text-align: center;
            min-width: 55px;
        }
        .date-box .day { font-size: 1.4rem; font-weight: 800; color: var(--primary); line-height: 1; }
        .date-box .month { font-size: 0.7rem; font-weight: 600; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px; }
        .apt-date-info strong { display: block; font-size: 0.9rem; color: var(--text); font-weight: 700; }
        .apt-date-info span { font-size: 0.8rem; color: var(--text-muted); }

        /* Status pill */
        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.35rem 0.9rem;
            border-radius: 20px;
            font-size: 0.78rem;
            font-weight: 700;
        }
        .status-pill i { font-size: 0.7rem; }

        /* Card Body */
        .apt-card-body { padding: 1.2rem 1.4rem; display: flex; gap: 1rem; align-items: center; flex: 1; }
        .doc-photo {
            width: 66px; height: 66px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--border);
            flex-shrink: 0;
            transition: var(--transition);
        }
        .apt-card:hover .doc-photo { border-color: var(--primary-light); }
        .doc-info { flex: 1; }
        .doc-info h3 { font-size: 1.05rem; font-weight: 700; margin-bottom: 0.25rem; }
        .doc-info .spec {
            display: inline-block;
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--primary);
            background: rgba(26,95,122,0.08);
            border-radius: 20px;
            padding: 0.15rem 0.7rem;
            margin-bottom: 0.6rem;
        }
        .doc-meta { display: flex; flex-wrap: wrap; gap: 0.6rem; }
        .doc-meta-item {
            display: flex;
            align-items: center;
            gap: 0.3rem;
            font-size: 0.82rem;
            color: var(--text-muted);
        }
        .doc-meta-item i { color: var(--primary); font-size: 0.75rem; }

        /* Symptoms snippet */
        .symptoms-snippet {
            margin: 0 1.4rem;
            padding: 0.7rem 1rem;
            background: #fafbfc;
            border-radius: 10px;
            border: 1px solid var(--border);
            font-size: 0.83rem;
            color: var(--text-muted);
            display: flex;
            align-items: flex-start;
            gap: 0.5rem;
            margin-bottom: 0;
        }
        .symptoms-snippet i { color: var(--primary); margin-top: 1px; flex-shrink: 0; }

        /* Card Footer */
        .apt-card-footer {
            padding: 1rem 1.4rem;
            border-top: 1px solid var(--border);
            display: flex;
            justify-content: flex-end;
            gap: 0.7rem;
            align-items: center;
            background: #fafbfc;
        }
        .apt-num { font-size: 0.8rem; color: var(--text-muted); margin-right: auto; }
        .apt-num strong { color: var(--text); }
        .btn-sm {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.5rem 1.2rem;
            border-radius: 10px;
            font-size: 0.85rem;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border: none;
            font-family: inherit;
            transition: var(--transition);
        }
        .btn-cancel { background: #fee2e2; color: #b91c1c; }
        .btn-cancel:hover { background: #fecaca; transform: translateY(-1px); }
        .btn-confirmed { background: #d1fae5; color: #065f46; cursor: default; }
        .btn-rebooking { background: linear-gradient(135deg, rgba(26,95,122,0.1), rgba(87,167,119,0.1)); color: var(--primary); border: 1px solid rgba(26,95,122,0.2); }
        .btn-rebooking:hover { background: var(--gradient); color: white; border-color: transparent; transform: translateY(-1px); }

        /* ─── Empty State ─── */
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            background: var(--card-bg);
            border-radius: var(--radius);
            border: 1px solid var(--border);
            box-shadow: var(--shadow-sm);
        }
        .empty-icon-wrap {
            width: 90px; height: 90px;
            background: linear-gradient(135deg, rgba(26,95,122,0.08), rgba(87,167,119,0.08));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            color: var(--primary);
            margin: 0 auto 1.5rem;
            opacity: 0.7;
        }
        .empty-state h3 { font-family: 'Outfit', sans-serif; font-size: 1.3rem; font-weight: 700; margin-bottom: 0.5rem; }
        .empty-state p { color: var(--text-muted); margin-bottom: 1.5rem; }
        .btn-book-now {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: var(--gradient);
            color: white;
            text-decoration: none;
            padding: 0.85rem 2rem;
            border-radius: 14px;
            font-weight: 700;
            transition: var(--transition);
            box-shadow: 0 4px 15px rgba(26,95,122,0.25);
        }
        .btn-book-now:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(26,95,122,0.35); }

        /* Cancel Confirm Modal */
        .modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.5);
            backdrop-filter: blur(4px);
            z-index: 9999;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }
        .modal-overlay.show { display: flex; }
        .modal-box {
            background: var(--card-bg);
            border-radius: 20px;
            padding: 2.5rem;
            max-width: 420px;
            width: 100%;
            text-align: center;
            box-shadow: var(--shadow-lg);
            animation: fadeUp 0.3s ease;
        }
        .modal-icon {
            width: 70px; height: 70px;
            background: #fee2e2;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            color: #ef4444;
            margin: 0 auto 1.2rem;
        }
        .modal-box h3 { font-family: 'Outfit', sans-serif; font-size: 1.4rem; font-weight: 800; margin-bottom: 0.5rem; }
        .modal-box p { color: var(--text-muted); margin-bottom: 1.8rem; }
        .modal-actions { display: flex; gap: 0.8rem; justify-content: center; }
        .btn-modal-cancel-yes { background: #ef4444; color: white; }
        .btn-modal-cancel-yes:hover { background: #dc2626; transform: translateY(-1px); }
        .btn-modal-no { background: var(--bg); color: var(--text-muted); border: 1px solid var(--border); }
        .btn-modal-no:hover { background: var(--border); }

        @media (max-width: 768px) {
            .appointments-grid { grid-template-columns: 1fr; }
            .page-hero { flex-direction: column; padding: 2rem; }
            .hero-stats { justify-content: center; }
            .tabs-bar { width: 100%; }
            .tab-btn { flex: 1; justify-content: center; }
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar">
        <a href="../index.php" class="logo"><i class="fas fa-heartbeat"></i> <?php echo SITE_NAME; ?></a>
        <div class="nav-links">
            <a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
            <a href="book-appointment.php"><i class="fas fa-calendar-plus"></i> Book</a>
            <a href="my-appointments.php" class="active"><i class="fas fa-calendar-check"></i> Appointments</a>
            <a href="profile.php"><i class="fas fa-user"></i> Profile</a>
            <a href="../logout.php" class="btn-nav-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </nav>

    <div class="page-wrapper">

        <!-- Hero Banner -->
        <div class="page-hero">
            <div class="hero-content">
                <h1><i class="fas fa-calendar-alt" style="margin-right:0.5rem;"></i>My Appointments</h1>
                <p>Track all your scheduled visits and manage them easily.</p>
                <div class="hero-stats">
                    <div class="hero-stat">
                        <strong><?php echo count($upcoming); ?></strong>
                        <span>Upcoming</span>
                    </div>
                    <div class="hero-stat">
                        <strong><?php echo count(array_filter($appointments, fn($a) => $a['status'] === 'completed')); ?></strong>
                        <span>Completed</span>
                    </div>
                    <div class="hero-stat">
                        <strong><?php echo count($appointments); ?></strong>
                        <span>Total</span>
                    </div>
                </div>
            </div>
            <div class="hero-icon"><i class="fas fa-stethoscope"></i></div>
        </div>

        <!-- Alerts -->
        <?php if ($message): ?>
            <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $message; ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
        <?php endif; ?>

        <!-- Tabs -->
        <div class="tabs-bar">
            <button class="tab-btn active" id="tabUpcoming" onclick="showTab('upcoming')">
                <i class="fas fa-clock"></i> Upcoming <span class="count"><?php echo count($upcoming); ?></span>
            </button>
            <button class="tab-btn" id="tabPast" onclick="showTab('past')">
                <i class="fas fa-history"></i> Past <span class="count"><?php echo count($past); ?></span>
            </button>
        </div>

        <!-- ── Upcoming Section ── -->
        <div id="upcomingSection">
            <?php if (empty($upcoming)): ?>
                <div class="empty-state">
                    <div class="empty-icon-wrap"><i class="fas fa-calendar-plus"></i></div>
                    <h3>No Upcoming Appointments</h3>
                    <p>You don't have any scheduled visits. Book one with our expert doctors now!</p>
                    <a href="book-appointment.php" class="btn-book-now"><i class="fas fa-plus"></i> Book an Appointment</a>
                </div>
            <?php else: ?>
                <div class="appointments-grid">
                    <?php foreach ($upcoming as $apt):
                        $date = new DateTime($apt['appointment_date']);
                        $time = new DateTime($apt['appointment_time']);
                        $sc   = $statusConfig[$apt['status']] ?? $statusConfig['pending'];
                        $img  = !empty($apt['doctor_image']) && $apt['doctor_image'] !== 'default-doctor.png'
                            ? '../assets/images/doctors/' . htmlspecialchars($apt['doctor_image'])
                            : 'https://ui-avatars.com/api/?name=' . urlencode($apt['doctor_name']) . '&background=1A5F7A&color=fff&size=100';
                        $stripClass = ($apt['status'] === 'cancelled') ? 'cancelled' : '';
                    ?>
                    <div class="apt-card">
                        <div class="apt-card-strip <?php echo $stripClass; ?>"></div>
                        <div class="apt-meta">
                            <div class="apt-date">
                                <div class="date-box">
                                    <div class="day"><?php echo $date->format('d'); ?></div>
                                    <div class="month"><?php echo $date->format('M'); ?></div>
                                </div>
                                <div class="apt-date-info">
                                    <strong><?php echo $date->format('l'); ?></strong>
                                    <span><?php echo $date->format('Y'); ?></span>
                                </div>
                            </div>
                            <span class="status-pill" style="background:<?php echo $sc['bg']; ?>;color:<?php echo $sc['color']; ?>;">
                                <i class="fas <?php echo $sc['icon']; ?>"></i> <?php echo $sc['label']; ?>
                            </span>
                        </div>

                        <div class="apt-card-body">
                            <img src="<?php echo $img; ?>" class="doc-photo" alt="Dr. <?php echo htmlspecialchars($apt['doctor_name']); ?>">
                            <div class="doc-info">
                                <h3>Dr. <?php echo htmlspecialchars($apt['doctor_name']); ?></h3>
                                <span class="spec"><?php echo htmlspecialchars($apt['specialization']); ?></span>
                                <div class="doc-meta">
                                    <span class="doc-meta-item"><i class="fas fa-clock"></i> <?php echo $time->format('h:i A'); ?></span>
                                </div>
                            </div>
                        </div>

                        <?php if (!empty($apt['symptoms'])): ?>
                        <div class="symptoms-snippet">
                            <i class="fas fa-notes-medical"></i>
                            <span><?php echo htmlspecialchars(substr($apt['symptoms'], 0, 60)) . (strlen($apt['symptoms']) > 60 ? '…' : ''); ?></span>
                        </div>
                        <?php endif; ?>

                        <div class="apt-card-footer">
                            <span class="apt-num">Ref: <strong>#<?php echo htmlspecialchars($apt['appointment_number']); ?></strong></span>
                            <?php if ($apt['status'] === 'pending'): ?>
                                <button class="btn-sm btn-cancel" onclick="confirmCancel(<?php echo $apt['appointment_id']; ?>)">
                                    <i class="fas fa-times"></i> Cancel
                                </button>
                            <?php elseif ($apt['status'] === 'confirmed'): ?>
                                <span class="btn-sm btn-confirmed"><i class="fas fa-check-circle"></i> Confirmed</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- ── Past Section ── -->
        <div id="pastSection" style="display:none;">
            <?php if (empty($past)): ?>
                <div class="empty-state">
                    <div class="empty-icon-wrap"><i class="fas fa-history"></i></div>
                    <h3>No Past Appointments</h3>
                    <p>Your appointment history will appear here once you've completed visits.</p>
                </div>
            <?php else: ?>
                <div class="appointments-grid">
                    <?php foreach ($past as $apt):
                        $date = new DateTime($apt['appointment_date']);
                        $time = new DateTime($apt['appointment_time']);
                        $sc   = $statusConfig[$apt['status']] ?? $statusConfig['completed'];
                        $img  = !empty($apt['doctor_image']) && $apt['doctor_image'] !== 'default-doctor.png'
                            ? '../assets/images/doctors/' . htmlspecialchars($apt['doctor_image'])
                            : 'https://ui-avatars.com/api/?name=' . urlencode($apt['doctor_name']) . '&background=1A5F7A&color=fff&size=100';
                        $stripClass = ($apt['status'] === 'cancelled') ? 'cancelled' : ($apt['status'] === 'completed' ? 'completed' : 'past');
                    ?>
                    <div class="apt-card">
                        <div class="apt-card-strip <?php echo $stripClass; ?>"></div>
                        <div class="apt-meta">
                            <div class="apt-date">
                                <div class="date-box" style="opacity:0.7;">
                                    <div class="day"><?php echo $date->format('d'); ?></div>
                                    <div class="month"><?php echo $date->format('M'); ?></div>
                                </div>
                                <div class="apt-date-info">
                                    <strong><?php echo $date->format('l'); ?></strong>
                                    <span><?php echo $date->format('Y'); ?></span>
                                </div>
                            </div>
                            <span class="status-pill" style="background:<?php echo $sc['bg']; ?>;color:<?php echo $sc['color']; ?>;">
                                <i class="fas <?php echo $sc['icon']; ?>"></i> <?php echo $sc['label']; ?>
                            </span>
                        </div>

                        <div class="apt-card-body">
                            <img src="<?php echo $img; ?>" class="doc-photo" alt="Dr. <?php echo htmlspecialchars($apt['doctor_name']); ?>" style="opacity:0.85;">
                            <div class="doc-info">
                                <h3>Dr. <?php echo htmlspecialchars($apt['doctor_name']); ?></h3>
                                <span class="spec"><?php echo htmlspecialchars($apt['specialization']); ?></span>
                                <div class="doc-meta">
                                    <span class="doc-meta-item"><i class="fas fa-clock"></i> <?php echo $time->format('h:i A'); ?></span>
                                </div>
                            </div>
                        </div>

                        <div class="apt-card-footer">
                            <span class="apt-num">Ref: <strong>#<?php echo htmlspecialchars($apt['appointment_number']); ?></strong></span>
                            <?php if ($apt['status'] === 'completed'): ?>
                                <a href="book-appointment.php?doctor_id=<?php echo $apt['doctor_id']; ?>" class="btn-sm btn-rebooking">
                                    <i class="fas fa-redo"></i> Rebook
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Cancel Modal -->
    <div class="modal-overlay" id="cancelModal">
        <div class="modal-box">
            <div class="modal-icon"><i class="fas fa-calendar-times"></i></div>
            <h3>Cancel Appointment?</h3>
            <p>Are you sure you want to cancel this appointment? This action cannot be undone.</p>
            <div class="modal-actions">
                <a href="#" id="cancelConfirmBtn" class="btn-sm btn-modal-cancel-yes"><i class="fas fa-times"></i> Yes, Cancel</a>
                <button class="btn-sm btn-modal-no" onclick="closeModal()"><i class="fas fa-arrow-left"></i> Keep It</button>
            </div>
        </div>
    </div>

    <script>
        function showTab(tab) {
            const upBtn = document.getElementById('tabUpcoming');
            const ptBtn = document.getElementById('tabPast');
            const upSec = document.getElementById('upcomingSection');
            const ptSec = document.getElementById('pastSection');
            if (tab === 'upcoming') {
                upBtn.classList.add('active');
                ptBtn.classList.remove('active');
                upSec.style.display = 'block';
                ptSec.style.display = 'none';
            } else {
                ptBtn.classList.add('active');
                upBtn.classList.remove('active');
                ptSec.style.display = 'block';
                upSec.style.display = 'none';
            }
        }

        function confirmCancel(id) {
            document.getElementById('cancelConfirmBtn').href = 'cancel-appointment.php?id=' + id;
            document.getElementById('cancelModal').classList.add('show');
        }
        function closeModal() {
            document.getElementById('cancelModal').classList.remove('show');
        }
        document.getElementById('cancelModal').addEventListener('click', function(e) {
            if (e.target === this) closeModal();
        });

        <?php if (empty($upcoming) && !empty($past)): ?>
            showTab('past');
        <?php endif; ?>
    </script>
    <script src="../assets/js/main.js"></script>
</body>
</html>