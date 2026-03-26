<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

$currentUser = $auth->getCurrentUser();
if (!$currentUser || $currentUser['type'] !== 'user' || $currentUser['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

// Analytics Queries
// 1. Appointments over the last 7 days
$sql = "SELECT appointment_date, COUNT(*) as count 
        FROM appointments 
        WHERE appointment_date >= CURRENT_DATE - INTERVAL '7 days' 
        GROUP BY appointment_date 
        ORDER BY appointment_date ASC";
$appts_by_date = fetchAll($conn, $sql);
$dates = [];
$counts = [];
foreach($appts_by_date as $row) {
    $dates[] = date('M d', strtotime($row['appointment_date']));
    $counts[] = $row['count'];
}

// 2. Appointments by Status
$sql = "SELECT status, COUNT(*) as count FROM appointments GROUP BY status";
$appts_by_status = fetchAll($conn, $sql);
$statuses = [];
$status_counts = [];
foreach($appts_by_status as $row) {
    $statuses[] = ucfirst($row['status']);
    $status_counts[] = $row['count'];
}

$page_title = 'Reports & Analytics';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<div class="dashboard-header-title" style="margin-bottom: 2rem;">
    <h1 style="font-size: 2.5rem;"><i class="fas fa-chart-line text-gradient"></i> Reports & Analytics</h1>
    <p class="text-muted">Visualizing platform appointment data securely.</p>
</div>

<div style="display: grid; grid-template-columns: 2fr 1fr; gap: 2rem;">
    <!-- Line Chart Widget -->
    <div class="glass-card" style="padding: 2rem; background: white;">
        <h3 style="margin-bottom: 1rem;">Appointments (Last 7 Days)</h3>
        <canvas id="appointmentsChart" height="120"></canvas>
    </div>

    <!-- Doughnut Chart Widget -->
    <div class="glass-card" style="padding: 2rem; background: white;">
        <h3 style="margin-bottom: 1rem;">Appointments Status Breakdown</h3>
        <canvas id="statusChart" height="200"></canvas>
    </div>
</div>

<!-- Add Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Colors based on premium theme
    const primaryColor = '#4F46E5';
    const primaryLight = '#818CF8';
    
    // Setup Appointments Line Chart
    const ctxAppts = document.getElementById('appointmentsChart').getContext('2d');
    new Chart(ctxAppts, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($dates); ?>,
            datasets: [{
                label: 'Appointments',
                data: <?php echo json_encode($counts); ?>,
                borderColor: primaryColor,
                backgroundColor: 'rgba(79, 70, 229, 0.1)',
                borderWidth: 3,
                fill: true,
                tension: 0.4,
                pointBackgroundColor: primaryColor,
                pointBorderColor: '#fff',
                pointHoverBackgroundColor: '#fff',
                pointHoverBorderColor: primaryColor
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { display: false }
            },
            scales: {
                y: { beginAtZero: true, grid: { borderDash: [5, 5] } },
                x: { grid: { display: false } }
            }
        }
    });

    // Setup Status Doughnut Chart
    const ctxStatus = document.getElementById('statusChart').getContext('2d');
    new Chart(ctxStatus, {
        type: 'doughnut',
        data: {
            labels: <?php echo json_encode($statuses); ?>,
            datasets: [{
                data: <?php echo json_encode($status_counts); ?>,
                backgroundColor: [
                    '#10B981', // Confirmed/Completed - Success
                    '#F59E0B', // Pending - Warning
                    '#EF4444', // Cancelled - Danger
                    '#3B82F6'  // Others
                ],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            cutout: '75%',
            plugins: {
                legend: { position: 'bottom' }
            }
        }
    });
});
</script>

<?php require_once '../includes/footer.php'; ?>
