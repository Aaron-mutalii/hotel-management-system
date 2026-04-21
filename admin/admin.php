<?php
session_start();
include '../config.php';

// Total booked rooms
$roombooksql = "SELECT * FROM roombook";
$roombookre  = mysqli_query($conn, $roombooksql);
$roombookrow = mysqli_num_rows($roombookre);

// Staff
$staffsql = "SELECT * FROM staff";
$staffre  = mysqli_query($conn, $staffsql);
$staffrow = mysqli_num_rows($staffre);

// Rooms
$roomsql = "SELECT * FROM room";
$roomre  = mysqli_query($conn, $roomsql);
$roomrow = mysqli_num_rows($roomre);

// Room type counts
$chartroom1 = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM roombook WHERE RoomType='Superior Room'"));
$chartroom2 = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM roombook WHERE RoomType='Deluxe Room'"));
$chartroom3 = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM roombook WHERE RoomType='Guest House'"));
$chartroom4 = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM roombook WHERE RoomType='Single Room'"));

// Total revenue from roombook (confirmed payments)
$revsql = "SELECT SUM(amount_paid) as total FROM roombook WHERE stat='Confirm'";
$revre  = mysqli_query($conn, $revsql);
$revrow = mysqli_fetch_assoc($revre);
$total_revenue = $revrow['total'] ?? 0;

// Pending bookings count
$pendingsql = "SELECT COUNT(*) as cnt FROM roombook WHERE stat != 'Confirm'";
$pendingre  = mysqli_query($conn, $pendingsql);
$pendingrow = mysqli_fetch_assoc($pendingre);
$pending_count = $pendingrow['cnt'] ?? 0;

// Monthly revenue chart data from roombook
$monthly_sql = "
    SELECT 
        DATE_FORMAT(cin, '%b %Y') as month_label,
        DATE_FORMAT(cin, '%Y-%m') as month_sort,
        SUM(COALESCE(amount_paid, nodays * 2500)) as total
    FROM roombook 
    WHERE stat = 'Confirm'
    GROUP BY month_label, month_sort
    ORDER BY month_sort ASC
    LIMIT 6
";
$monthly_re  = mysqli_query($conn, $monthly_sql);
$monthly_labels = [];
$monthly_values = [];
while ($mrow = mysqli_fetch_assoc($monthly_re)) {
    $monthly_labels[] = $mrow['month_label'];
    $monthly_values[] = (float)$mrow['total'];
}

// Recent bookings
$recentsql = "SELECT * FROM roombook ORDER BY id DESC LIMIT 6";
$recentre  = mysqli_query($conn, $recentsql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HarunaSpace — Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { background: #f0f2f5; font-family: 'Segoe UI', sans-serif; }

        /* Sidebar */
        .sidebar {
            width: 220px;
            min-height: 100vh;
            background: #1a2236;
            position: fixed;
            top: 0; left: 0;
            display: flex;
            flex-direction: column;
            z-index: 100;
        }
        .sidebar .brand {
            padding: 22px 20px;
            color: #fff;
            font-size: 1.1rem;
            font-weight: 700;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .sidebar .brand span {
            font-size: 0.75rem;
            font-weight: 400;
            opacity: 0.6;
            display: block;
        }
        .sidebar a {
            display: flex;
            align-items: center;
            gap: 12px;
            color: rgba(255,255,255,0.7);
            text-decoration: none;
            padding: 13px 20px;
            font-size: 0.92rem;
            transition: all 0.2s;
            border-left: 3px solid transparent;
        }
        .sidebar a:hover, .sidebar a.active {
            background: rgba(255,255,255,0.08);
            color: #fff;
            border-left-color: #4ade80;
        }
        .sidebar a i { width: 18px; text-align: center; }
        .sidebar .logout-link {
            margin-top: auto;
            border-top: 1px solid rgba(255,255,255,0.1);
            color: rgba(255,100,100,0.8);
        }
        .sidebar .logout-link:hover { color: #ff6b6b; background: rgba(255,100,100,0.08); }

        /* Main */
        .main { margin-left: 220px; padding: 28px; }

        /* Top bar */
        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 28px;
        }
        .topbar h4 { font-size: 1.3rem; font-weight: 700; color: #1a2236; }
        .topbar .date-badge {
            background: #fff;
            border: 1px solid #e0e0e0;
            border-radius: 20px;
            padding: 6px 16px;
            font-size: 0.85rem;
            color: #555;
        }

        /* Stat cards */
        .stat-card {
            background: #fff;
            border-radius: 14px;
            padding: 20px;
            display: flex;
            align-items: center;
            gap: 16px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.06);
            height: 100%;
        }
        .stat-icon {
            width: 52px; height: 52px;
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.3rem;
            flex-shrink: 0;
        }
        .stat-info .value { font-size: 1.6rem; font-weight: 700; color: #1a2236; line-height: 1; }
        .stat-info .label { font-size: 0.82rem; color: #888; margin-top: 4px; }
        .stat-info .sub { font-size: 0.78rem; color: #aaa; margin-top: 2px; }

        /* Chart cards */
        .chart-card {
            background: #fff;
            border-radius: 14px;
            padding: 22px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.06);
            height: 100%;
        }
        .chart-card h6 {
            font-size: 0.95rem;
            font-weight: 600;
            color: #1a2236;
            margin-bottom: 18px;
        }

        /* Recent table */
        .recent-card {
            background: #fff;
            border-radius: 14px;
            padding: 22px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.06);
        }
        .recent-card h6 {
            font-size: 0.95rem;
            font-weight: 600;
            color: #1a2236;
            margin-bottom: 16px;
        }
        .table thead th {
            font-size: 0.78rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #888;
            border-bottom: 1px solid #f0f0f0;
            padding-bottom: 10px;
        }
        .table tbody td {
            font-size: 0.88rem;
            color: #444;
            vertical-align: middle;
            border-color: #f8f8f8;
        }
        .badge-paid   { background: #e8f5e9; color: #2e7d32; padding: 4px 12px; border-radius: 20px; font-size: 0.78rem; font-weight: 500; }
        .badge-pending { background: #fff8e1; color: #f57f17; padding: 4px 12px; border-radius: 20px; font-size: 0.78rem; font-weight: 500; }
    </style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
    <div class="brand">
        <i class="fas fa-hotel text-success"></i>
        <div>HarunaSpace <span>Admin Panel</span></div>
    </div>
    <a href="admin.php" class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
    <a href="roombook.php"><i class="fas fa-bed"></i> Room Booking</a>
    <a href="payment.php"><i class="fas fa-credit-card"></i> Payment</a>
    <a href="room.php"><i class="fas fa-door-open"></i> Rooms</a>
    <a href="staff.php"><i class="fas fa-users"></i> Staff</a>
    <a href="housekeeping.php"><i class="fas fa-broom"></i> Housekeeping</a>
    <a href="report.php"><i class="fas fa-chart-bar"></i> Reports</a>
    <a href="logout.php" class="logout-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
</div>

<!-- Main Content -->
<div class="main">

    <!-- Top Bar -->
    <div class="topbar">
        <div>
            <h4><i class="fas fa-tachometer-alt me-2 text-success"></i>Dashboard</h4>
            <small class="text-muted">Welcome back, Admin</small>
        </div>
        <div class="date-badge">
            <i class="fas fa-calendar-alt me-1"></i>
            <?= date('l, d F Y') ?>
        </div>
    </div>

    <!-- Stat Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-icon" style="background:#e8f5e9;">
                    <i class="fas fa-bed text-success"></i>
                </div>
                <div class="stat-info">
                    <div class="value"><?= $roombookrow ?>/<?= $roomrow ?></div>
                    <div class="label">Rooms Booked</div>
                    <div class="sub">of total rooms</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-icon" style="background:#e3f2fd;">
                    <i class="fas fa-users text-primary"></i>
                </div>
                <div class="stat-info">
                    <div class="value"><?= $staffrow ?></div>
                    <div class="label">Total Staff</div>
                    <div class="sub">active members</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-icon" style="background:#f3e5f5;">
                    <i class="fas fa-money-bill-wave" style="color:#9c27b0;"></i>
                </div>
                <div class="stat-info">
                    <div class="value">KES <?= number_format($total_revenue, 0) ?></div>
                    <div class="label">Total Revenue</div>
                    <div class="sub">confirmed payments</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-icon" style="background:#fff8e1;">
                    <i class="fas fa-clock" style="color:#f57f17;"></i>
                </div>
                <div class="stat-info">
                    <div class="value"><?= $pending_count ?></div>
                    <div class="label">Pending Bookings</div>
                    <div class="sub">awaiting payment</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="row g-3 mb-4">
        <!-- Doughnut Chart -->
        <div class="col-md-4">
            <div class="chart-card">
                <h6><i class="fas fa-chart-pie me-2 text-success"></i>Bookings by Room Type</h6>
                <canvas id="roomChart" height="220"></canvas>
            </div>
        </div>
        <!-- Bar Chart -->
        <div class="col-md-8">
            <div class="chart-card">
                <h6><i class="fas fa-chart-bar me-2 text-primary"></i>Monthly Revenue (KES)</h6>
                <canvas id="revenueChart" height="100"></canvas>
            </div>
        </div>
    </div>

    <!-- Recent Bookings -->
    <div class="recent-card">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="mb-0"><i class="fas fa-list me-2 text-success"></i>Recent Bookings</h6>
            <a href="roombook.php" class="btn btn-sm btn-outline-success">View All</a>
        </div>
        <div class="table-responsive">
            <table class="table table-borderless">
                <thead>
                    <tr>
                        <th>#ID</th>
                        <th>Guest Name</th>
                        <th>Room Type</th>
                        <th>Check-in</th>
                        <th>Check-out</th>
                        <th>Amount (KES)</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($recent = mysqli_fetch_assoc($recentre)): 
                    $is_paid = ($recent['stat'] === 'Confirm');
                    $amount  = !empty($recent['amount_paid']) ? $recent['amount_paid'] : ($recent['nodays'] * 2500);
                ?>
                <tr>
                    <td><strong>#<?= $recent['id'] ?></strong></td>
                    <td><?= htmlspecialchars($recent['Name'] ?? 'N/A') ?></td>
                    <td><?= htmlspecialchars($recent['RoomType'] ?? 'N/A') ?></td>
                    <td><?= htmlspecialchars($recent['cin'] ?? '—') ?></td>
                    <td><?= htmlspecialchars($recent['cout'] ?? '—') ?></td>
                    <td><?= number_format($amount, 2) ?></td>
                    <td>
                        <?php if ($is_paid): ?>
                            <span class="badge-paid"><i class="fas fa-check-circle me-1"></i>Paid</span>
                        <?php else: ?>
                            <span class="badge-pending"><i class="fas fa-clock me-1"></i>Pending</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

</div><!-- /main -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Doughnut chart
new Chart(document.getElementById('roomChart'), {
    type: 'doughnut',
    data: {
        labels: ['Superior Room', 'Deluxe Room', 'Guest House', 'Single Room'],
        datasets: [{
            data: [<?= $chartroom1 ?>, <?= $chartroom2 ?>, <?= $chartroom3 ?>, <?= $chartroom4 ?>],
            backgroundColor: ['#4ade80','#60a5fa','#f472b6','#a78bfa'],
            borderWidth: 2,
            borderColor: '#fff'
        }]
    },
    options: {
        plugins: {
            legend: { position: 'bottom', labels: { font: { size: 12 }, padding: 16 } }
        },
        cutout: '65%'
    }
});

// Bar/Line revenue chart
new Chart(document.getElementById('revenueChart'), {
    type: 'bar',
    data: {
        labels: <?= json_encode($monthly_labels) ?>,
        datasets: [{
            label: 'Revenue (KES)',
            data: <?= json_encode($monthly_values) ?>,
            backgroundColor: 'rgba(74, 222, 128, 0.2)',
            borderColor: '#4ade80',
            borderWidth: 2,
            borderRadius: 6,
            tension: 0.4
        }]
    },
    options: {
        plugins: { legend: { display: false } },
        scales: {
            y: {
                beginAtZero: true,
                grid: { color: '#f0f0f0' },
                ticks: { callback: v => 'KES ' + v.toLocaleString() }
            },
            x: { grid: { display: false } }
        }
    }
});
</script>
</body>
</html>