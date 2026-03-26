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

// Counts
$upcoming_count = count(getPatientAppointments($conn, $patient_id, 'pending')) + count(getPatientAppointments($conn, $patient_id, 'confirmed'));
$completed_count = count(getPatientAppointments($conn, $patient_id, 'completed'));
$sql = "SELECT SUM(payment_amount) as total FROM appointments WHERE patient_id = $1 AND status = 'completed'";
$row = fetchOne($conn, $sql, [$patient_id]);
$total_spent = $row['total'] ?? 0;

// Upcoming appointments (next 3)
$sql = "SELECT a.*, d.full_name as doctor_name, d.specialization, d.profile_image as doctor_image
        FROM appointments a
        JOIN doctors d ON a.doctor_id = d.doctor_id
        WHERE a.patient_id = $1 AND a.appointment_date >= CURRENT_DATE
        ORDER BY a.appointment_date ASC, a.appointment_time ASC
        LIMIT 3";
$upcoming = fetchAll($conn, $sql, [$patient_id]);

// Recommended doctors (based on rating)
$sql = "SELECT d.*, COALESCE(AVG(r.rating), 0) as avg_rating
        FROM doctors d
        LEFT JOIN reviews r ON d.doctor_id = r.doctor_id
        WHERE d.is_available = true
        GROUP BY d.doctor_id
        ORDER BY avg_rating DESC
        LIMIT 4";
$recommended = fetchAll($conn, $sql);

// Random health tip
$tips = [
    "Drink at least 8 glasses of water daily.",
    "Regular exercise can reduce stress and improve heart health.",
    "Get 7-9 hours of sleep each night.",
    "Wash your hands frequently to prevent infections.",
    "Schedule annual check-ups even when feeling healthy.",
    "Eating a balanced diet boosts your immune system.",
    "Take short breaks during work to stretch and rest your eyes."
];
$random_tip = $tips[array_rand($tips)];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Dashboard - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        /* Additional styles to match index.php – includes navbar and logo fix */
        :root {
            --primary: #1A5F7A;
            --primary-light: #2C7A9E;
            --primary-dark: #0E4A63;
            --secondary: #57A777;
            --accent: #F79F1F;
            --gradient: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 50%, var(--secondary) 100%);
        }
        
        /* Override navbar to use glassmorphic effect (same as index) */
        .navbar {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(10px);
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            padding: 1rem 2rem;
            position: sticky;
            top: 0;
            z-index: 1000;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: all 0.3s ease;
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
        .logo:hover {
            opacity: 0.8;
        }
        .nav-links a {
            color: var(--dark);
            text-decoration: none;
            font-weight: 500;
            transition: all 0.2s;
            position: relative;
        }
        .nav-links a:hover {
            color: var(--primary);
        }
        .nav-links a::after {
            content: '';
            position: absolute;
            bottom: -4px;
            left: 0;
            width: 0;
            height: 2px;
            background: var(--gradient);
            transition: width 0.3s ease;
        }
        .nav-links a:hover::after {
            width: 100%;
        }

        /* Dashboard hero */
        .dashboard-hero {
            background: var(--gradient);
            border-radius: 1.5rem;
            padding: 2rem;
            margin-bottom: 2rem;
            color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
            box-shadow: var(--shadow-md);
        }
        .hero-text h1 {
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }
        .hero-icon {
            background: white;
            border-radius: 50%;
            width: 80px;
            height: 80px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
        }
        .hero-icon i {
            font-size: 3rem;
            color: var(--primary);
        }

        /* Stats, cards, etc. remain unchanged from original */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        .stat-card {
            background: white;
            border-radius: 1rem;
            padding: 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            transition: all 0.3s ease;
            box-shadow: var(--shadow-sm);
            border: 1px solid rgba(0,0,0,0.05);
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-md);
        }
        .stat-icon {
            width: 60px;
            height: 60px;
            background: var(--gradient);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.8rem;
        }
        .stat-info h3 {
            font-size: 1.8rem;
            margin: 0;
            line-height: 1.2;
        }
        .stat-info p {
            color: var(--gray);
            margin: 0;
            font-size: 0.9rem;
        }
        .quick-actions {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            margin-bottom: 2rem;
        }
        .quick-btn {
            background: white;
            padding: 0.8rem 1.5rem;
            border-radius: 50px;
            text-decoration: none;
            color: var(--dark);
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            box-shadow: var(--shadow-sm);
            transition: all 0.3s ease;
        }
        .quick-btn i {
            font-size: 1.1rem;
        }
        .quick-btn:hover {
            background: var(--primary);
            color: white;
            transform: translateY(-2px);
        }
        .section-title {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            margin: 2rem 0 1rem;
        }
        .section-title h2 {
            font-size: 1.5rem;
            position: relative;
        }
        .section-title h2:after {
            content: '';
            position: absolute;
            bottom: -8px;
            left: 0;
            width: 50px;
            height: 3px;
            background: var(--gradient);
            border-radius: 2px;
        }
        .view-all {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s;
        }
        .view-all:hover {
            transform: translateX(3px);
        }
        .appointment-card {
            background: white;
            border-radius: 1rem;
            padding: 1rem;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            box-shadow: var(--shadow-sm);
            transition: all 0.3s ease;
            border: 1px solid rgba(0,0,0,0.05);
        }
        .appointment-card:hover {
            transform: translateX(5px);
            box-shadow: var(--shadow-md);
        }
        .doctor-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            overflow: hidden;
            flex-shrink: 0;
            background: #f0f0f0;
        }
        .doctor-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .appointment-details {
            flex: 1;
        }
        .appointment-details h4 {
            margin-bottom: 0.3rem;
        }
        .appointment-meta {
            display: flex;
            gap: 1rem;
            font-size: 0.85rem;
            color: var(--gray);
        }
        .status-badge {
            padding: 0.2rem 0.8rem;
            border-radius: 30px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .cancel-btn {
            background: var(--danger);
            color: white;
            border: none;
            padding: 0.4rem 1rem;
            border-radius: 30px;
            font-size: 0.8rem;
            cursor: pointer;
            transition: all 0.3s;
        }
        .cancel-btn:hover {
            background: #c0392b;
            transform: scale(1.05);
        }
        .doctors-scroll {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        .doctor-mini-card {
            background: white;
            border-radius: 1rem;
            overflow: hidden;
            text-align: center;
            transition: all 0.3s ease;
            cursor: pointer;
            box-shadow: var(--shadow-sm);
        }
        .doctor-mini-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-md);
        }
        .doctor-mini-card img {
            width: 100%;
            height: 150px;
            object-fit: cover;
        }
        .doctor-mini-card .card-body {
            padding: 1rem;
        }
        .doctor-mini-card h4 {
            font-size: 1rem;
            margin-bottom: 0.3rem;
        }
        .doctor-mini-card p {
            font-size: 0.85rem;
            color: var(--primary);
        }
        .rating {
            font-size: 0.8rem;
            color: #ffc107;
            margin-top: 0.3rem;
        }
        .health-tip {
            background: linear-gradient(135deg, #f6f9fc, #eef2f3);
            border-radius: 1rem;
            padding: 1.5rem;
            margin-top: 2rem;
            border-left: 4px solid var(--primary);
        }
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            .appointment-card {
                flex-direction: column;
                text-align: center;
            }
            .appointment-meta {
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <a href="../index.php" class="logo"><i class="fas fa-heartbeat"></i> <?php echo SITE_NAME; ?></a>
        <div class="nav-links">
            <a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
            <a href="book-appointment.php"><i class="fas fa-calendar-plus"></i> Book</a>
            <a href="my-appointments.php"><i class="fas fa-calendar-check"></i> Appointments</a>
            <a href="profile.php"><i class="fas fa-user"></i> Profile</a>
            <a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </nav>

    <div class="container">
        <!-- Hero Section -->
        <div class="dashboard-hero">
            <div class="hero-text">
                <h1>Welcome back, <?php echo explode(' ', $currentUser['name'])[0]; ?>! 👋</h1>
                <p>Your health is our priority. Manage your appointments here.</p>
            </div>
            <div class="hero-icon">
                <i class="fas fa-user-circle"></i>
            </div>
        </div>

        <!-- Stats Grid -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-calendar-alt"></i></div>
                <div class="stat-info">
                    <h3><?php echo $upcoming_count; ?></h3>
                    <p>Upcoming Appointments</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                <div class="stat-info">
                    <h3><?php echo $completed_count; ?></h3>
                    <p>Completed Visits</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-dollar-sign"></i></div>
                <div class="stat-info">
                    <h3>$<?php echo number_format($total_spent, 2); ?></h3>
                    <p>Total Spent</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-heartbeat"></i></div>
                <div class="stat-info">
                    <h3>24/7</h3>
                    <p>Support Available</p>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="quick-actions">
            <a href="book-appointment.php" class="quick-btn"><i class="fas fa-calendar-plus"></i> Book New Appointment</a>
            <a href="my-appointments.php" class="quick-btn"><i class="fas fa-history"></i> View History</a>
            <a href="profile.php" class="quick-btn"><i class="fas fa-user-edit"></i> Edit Profile</a>
            <a href="#" class="quick-btn"><i class="fas fa-ambulance"></i> Emergency</a>
        </div>

        <!-- Upcoming Appointments Section -->
        <div class="section-title">
            <h2><i class="fas fa-clock"></i> Upcoming Appointments</h2>
            <a href="my-appointments.php" class="view-all">View All <i class="fas fa-arrow-right"></i></a>
        </div>
        <?php if (empty($upcoming)): ?>
            <div class="alert alert-info">No upcoming appointments. <a href="book-appointment.php">Book one now!</a></div>
        <?php
else: ?>
            <?php foreach ($upcoming as $apt): ?>
                <div class="appointment-card">
                    <div class="doctor-avatar">
                        <img src="../assets/images/doctors/<?php echo $apt['doctor_image'] ?? 'default-doctor.png'; ?>" alt="Dr. <?php echo $apt['doctor_name']; ?>">
                    </div>
                    <div class="appointment-details">
                        <h4>Dr. <?php echo htmlspecialchars($apt['doctor_name']); ?></h4>
                        <div class="appointment-meta">
                            <span><i class="fas fa-calendar"></i> <?php echo date('d M Y', strtotime($apt['appointment_date'])); ?></span>
                            <span><i class="fas fa-clock"></i> <?php echo date('h:i A', strtotime($apt['appointment_time'])); ?></span>
                            <span class="status-badge status-<?php echo $apt['status']; ?>"><?php echo ucfirst($apt['status']); ?></span>
                        </div>
                        <div class="specialty"><?php echo htmlspecialchars($apt['specialization']); ?></div>
                    </div>
                    <?php if ($apt['status'] == 'pending'): ?>
                        <a href="cancel-appointment.php?id=<?php echo $apt['appointment_id']; ?>" class="cancel-btn" onclick="return confirmCancel(<?php echo $apt['appointment_id']; ?>)"><i class="fas fa-times"></i> Cancel</a>
                    <?php
        endif; ?>
                </div>
            <?php
    endforeach; ?>
        <?php
endif; ?>

        <!-- Recommended Doctors -->
        <div class="section-title">
            <h2><i class="fas fa-star"></i> Recommended Doctors</h2>
            <a href="../index.php" class="view-all">View All <i class="fas fa-arrow-right"></i></a>
        </div>
        <div class="doctors-scroll">
            <?php foreach ($recommended as $doc): ?>
                <div class="doctor-mini-card" onclick="location.href='book-appointment.php?doctor_id=<?php echo $doc['doctor_id']; ?>'">
                    <img src="../assets/images/doctors/<?php echo $doc['profile_image'] ?? 'default-doctor.png'; ?>" alt="Dr. <?php echo $doc['full_name']; ?>">
                    <div class="card-body">
                        <h4>Dr. <?php echo htmlspecialchars($doc['full_name']); ?></h4>
                        <p><?php echo $doc['specialization']; ?></p>
                        <div class="rating">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="fas fa-star<?php echo $i <= round($doc['avg_rating']) ? '' : '-o'; ?>"></i>
                            <?php
    endfor; ?>
                            <span style="color: var(--gray);">(<?php echo number_format($doc['avg_rating'], 1); ?>)</span>
                        </div>
                    </div>
                </div>
            <?php
endforeach; ?>
        </div>

        <!-- Health Tip -->
        <div class="health-tip">
            <h3><i class="fas fa-heartbeat"></i> Daily Health Tip</h3>
            <p><?php echo $random_tip; ?></p>
        </div>
    </div>

    <script>
        function confirmCancel(id) {
            return confirm('Are you sure you want to cancel this appointment?');
        }
    </script>
</body>
</html>