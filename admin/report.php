<?php
session_start();
include '../config.php';

// ── Auth guard ─────────────────────────────────────────────────────────────────
// FIX: Match the same multi-key auth used across payment.php
$is_admin = false;
if (!empty($_SESSION['usermail']))  $is_admin = true;
if (!empty($_SESSION['admin']))     $is_admin = true;
if (!empty($_SESSION['adminmail'])) $is_admin = true;
if (!empty($_SESSION['staff']))     $is_admin = true;

if (!$is_admin) {
    header("location: ../index.php");
    exit();
}

// ── Date filter ────────────────────────────────────────────────────────────────
$filter_from = $_GET['from'] ?? date('Y-m-01');
$filter_to   = $_GET['to']   ?? date('Y-m-d');
$from_esc    = mysqli_real_escape_string($conn, $filter_from);
$to_esc      = mysqli_real_escape_string($conn, $filter_to);

// ── Summary stats ──────────────────────────────────────────────────────────────
$total_bookings = mysqli_num_rows(mysqli_query($conn,
    "SELECT id FROM roombook WHERE cin BETWEEN '$from_esc' AND '$to_esc'"));

$confirmed = mysqli_num_rows(mysqli_query($conn,
    "SELECT id FROM roombook WHERE stat='Confirm' AND cin BETWEEN '$from_esc' AND '$to_esc'"));

$pending_count = mysqli_num_rows(mysqli_query($conn,
    "SELECT id FROM roombook WHERE stat!='Confirm' AND cin BETWEEN '$from_esc' AND '$to_esc'"));

// FIX: admin.php and roombook.php both use 'totalprice' as the revenue column,
// NOT 'amount_paid'. Use totalprice with fallback to nodays*2500.
$rev_re  = mysqli_query($conn,
    "SELECT SUM(COALESCE(totalprice, nodays*2500)) as total
     FROM roombook WHERE stat='Confirm' AND cin BETWEEN '$from_esc' AND '$to_esc'");
$rev_row = mysqli_fetch_assoc($rev_re);
$total_revenue = $rev_row['total'] ?? 0;

$avg_revenue = ($confirmed > 0) ? $total_revenue / $confirmed : 0;

// ── Revenue by Room Type ───────────────────────────────────────────────────────
$roomrev_re = mysqli_query($conn,
    "SELECT RoomType,
            COUNT(*) as bookings,
            SUM(COALESCE(totalprice, nodays*2500)) as revenue
     FROM roombook
     WHERE stat='Confirm' AND cin BETWEEN '$from_esc' AND '$to_esc'
     GROUP BY RoomType ORDER BY revenue DESC");

// ── Top booked room types ──────────────────────────────────────────────────────
$toproom_re = mysqli_query($conn,
    "SELECT RoomType, COUNT(*) as cnt FROM roombook
     WHERE cin BETWEEN '$from_esc' AND '$to_esc'
     GROUP BY RoomType ORDER BY cnt DESC");

// ── Staff count ────────────────────────────────────────────────────────────────
$staff_count = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM staff"));

// ── Recent bookings (last 10 in range) ────────────────────────────────────────
$recent_re = mysqli_query($conn,
    "SELECT * FROM roombook
     WHERE cin BETWEEN '$from_esc' AND '$to_esc'
     ORDER BY id DESC LIMIT 10");

// ── Monthly revenue last 6 months (for chart) ─────────────────────────────────
$monthly_labels = [];
$monthly_values = [];
for ($i = 5; $i >= 0; $i--) {
    $m     = date('Y-m', strtotime("-$i months"));
    $label = date('M Y', strtotime("-$i months"));
    // FIX: use totalprice consistently
    $mre   = mysqli_query($conn,
        "SELECT SUM(COALESCE(totalprice, nodays*2500)) as r
         FROM roombook WHERE stat='Confirm' AND DATE_FORMAT(cin,'%Y-%m')='$m'");
    $mrow  = mysqli_fetch_assoc($mre);
    $monthly_labels[] = $label;
    $monthly_values[] = (float)($mrow['r'] ?? 0);
}

// ── Booking status breakdown (for doughnut) ────────────────────────────────────
$stat_re   = mysqli_query($conn,
    "SELECT stat, COUNT(*) as cnt FROM roombook
     WHERE cin BETWEEN '$from_esc' AND '$to_esc'
     GROUP BY stat");
$statCounts = ['Confirm' => 0, 'NotConfirm' => 0];
while ($sr = mysqli_fetch_assoc($stat_re)) {
    $statCounts[$sr['stat']] = (int)$sr['cnt'];
}

// ── Housekeeping summary (bonus: show on report) ───────────────────────────────
// FIX: housekeeping table may not exist yet, so guard with SHOW TABLES
$hk_total = $hk_pending = $hk_done = 0;
$hk_check = mysqli_query($conn, "SHOW TABLES LIKE 'housekeeping'");
if (mysqli_num_rows($hk_check) > 0) {
    $hk_total   = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM housekeeping"));
    $hk_pending = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM housekeeping WHERE status='Pending'"));
    $hk_done    = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM housekeeping WHERE status='Completed'"));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports – HarunaSpace Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { background: #f0f2f5; font-family: 'Segoe UI', sans-serif; }

        .sidebar {
            width: 220px; min-height: 100vh; background: #1a2236;
            position: fixed; top: 0; left: 0;
            display: flex; flex-direction: column; z-index: 100;
        }
        .sidebar .brand {
            padding: 22px 20px; color: #fff; font-size: 1.1rem; font-weight: 700;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            display: flex; align-items: center; gap: 10px;
        }
        .sidebar .brand span { font-size: 0.75rem; font-weight: 400; opacity: 0.6; display: block; }
        .sidebar a {
            display: flex; align-items: center; gap: 12px;
            color: rgba(255,255,255,0.7); text-decoration: none;
            padding: 13px 20px; font-size: 0.92rem; transition: all 0.2s;
            border-left: 3px solid transparent;
        }
        .sidebar a:hover, .sidebar a.active {
            background: rgba(255,255,255,0.08); color: #fff; border-left-color: #4ade80;
        }
        .sidebar a i { width: 18px; text-align: center; }
        .sidebar .logout-link { margin-top: auto; border-top: 1px solid rgba(255,255,255,0.1); color: rgba(255,100,100,0.8); }
        .sidebar .logout-link:hover { color: #ff6b6b; background: rgba(255,100,100,0.08); }

        .main { margin-left: 220px; padding: 28px; }
        .topbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 12px; }
        .topbar h4 { font-size: 1.3rem; font-weight: 700; color: #1a2236; }

        .filter-bar {
            background: #fff; border-radius: 12px; padding: 14px 20px;
            display: flex; align-items: center; gap: 12px; flex-wrap: wrap;
            box-shadow: 0 2px 12px rgba(0,0,0,0.06); margin-bottom: 24px;
        }
        .filter-bar label { font-size: 0.83rem; font-weight: 600; color: #4a5568; white-space: nowrap; }
        .filter-bar input { border-radius: 8px; font-size: 0.85rem; border: 1.5px solid #e2e8f0; padding: 6px 12px; }

        .stat-card {
            background: #fff; border-radius: 14px; padding: 20px;
            display: flex; align-items: center; gap: 16px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.06); height: 100%;
        }
        .stat-icon {
            width: 52px; height: 52px; border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.3rem; flex-shrink: 0;
        }
        .stat-info .value { font-size: 1.45rem; font-weight: 700; color: #1a2236; line-height: 1; }
        .stat-info .label { font-size: 0.82rem; color: #888; margin-top: 4px; }

        .chart-card {
            background: #fff; border-radius: 14px; padding: 22px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.06); height: 100%;
        }
        .chart-card h6 { font-size: 0.95rem; font-weight: 600; color: #1a2236; margin-bottom: 18px; }

        .table-card { background: #fff; border-radius: 14px; box-shadow: 0 2px 12px rgba(0,0,0,0.06); overflow: hidden; }
        .table-card-header {
            padding: 18px 22px; border-bottom: 1px solid #f0f0f0;
            display: flex; justify-content: space-between; align-items: center;
        }
        .table-card-header h6 { font-weight: 700; color: #1a2236; margin: 0; font-size: 0.95rem; }

        .table thead th {
            font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.05em;
            color: #888; border-bottom: 1px solid #f0f0f0; background: #fafafa;
        }
        .table tbody td { font-size: 0.88rem; color: #444; vertical-align: middle; border-color: #f8f8f8; }
        .table tbody tr:hover { background: #fafafa; }

        .badge-confirm  { background:#d4edda; color:#155724; padding:4px 12px; border-radius:20px; font-size:0.76rem; font-weight:600; }
        .badge-pending  { background:#fff3cd; color:#856404; padding:4px 12px; border-radius:20px; font-size:0.76rem; font-weight:600; }

        .room-bar { margin-bottom: 14px; }
        .room-bar .room-label { font-size: 0.83rem; font-weight: 600; color: #4a5568; display: flex; justify-content: space-between; margin-bottom: 5px; }
        .progress { height: 9px; border-radius: 10px; background: #f0f2f5; }
        .progress-bar { border-radius: 10px; }

        .summary-box { border-radius: 12px; padding: 20px; text-align: center; }
        .summary-box .big { font-size: 2rem; font-weight: 700; }
        .summary-box .lbl { font-size: 0.82rem; margin-top: 4px; }

        @media print {
            .sidebar, .filter-bar button, .no-print { display: none !important; }
            .main { margin-left: 0 !important; }
            body { background: #fff; }
        }
    </style>
</head>
<body>

<!-- SIDEBAR -->
<!-- FIX: All links corrected to match actual filenames -->
<div class="sidebar">
    <div class="brand">
        <i class="fas fa-hotel text-success"></i>
        <div>HarunaSpace <span>Admin Panel</span></div>
    </div>
    <a href="admin.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
    <a href="roombook.php"><i class="fas fa-bed"></i> Room Booking</a>
    <a href="payment.php"><i class="fas fa-credit-card"></i> Payment</a>
    <a href="room.php"><i class="fas fa-door-open"></i> Rooms</a>
    <a href="staff.php"><i class="fas fa-users"></i> Staff</a>
    <a href="housekeeping.php"><i class="fas fa-broom"></i> Housekeeping</a>
    <a href="report.php" class="active"><i class="fas fa-chart-bar"></i> Reports</a>
    <!-- FIX: logout.php lives in the same admin folder -->
    <a href="logout.php" class="logout-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
</div>

<!-- MAIN -->
<div class="main">

    <!-- Top Bar -->
    <div class="topbar">
        <div>
            <h4><i class="fas fa-chart-bar me-2 text-success"></i>Reports & Analytics</h4>
            <small class="text-muted">Generated: <?= date('l, d F Y') ?></small>
        </div>
        <button class="btn btn-success btn-sm no-print" onclick="window.print()">
            <i class="fas fa-print me-1"></i> Print Report
        </button>
    </div>

    <!-- Date Filter -->
    <form method="GET" class="filter-bar no-print">
        <label><i class="fas fa-calendar me-1"></i> From:</label>
        <input type="date" name="from" value="<?= $filter_from ?>">
        <label>To:</label>
        <input type="date" name="to" value="<?= $filter_to ?>">
        <button type="submit" class="btn btn-dark btn-sm">
            <i class="fas fa-filter me-1"></i> Filter
        </button>
        <a href="report.php" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-rotate-left me-1"></i> Reset
        </a>
    </form>

    <!-- Stat Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-icon" style="background:#e8f5e9;">
                    <i class="fas fa-money-bill-wave text-success"></i>
                </div>
                <div class="stat-info">
                    <div class="value">KES <?= number_format($total_revenue, 0) ?></div>
                    <div class="label">Total Revenue</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-icon" style="background:#e3f2fd;">
                    <i class="fas fa-calendar-check text-primary"></i>
                </div>
                <div class="stat-info">
                    <div class="value"><?= $total_bookings ?></div>
                    <div class="label">Total Bookings</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-icon" style="background:#f3e5f5;">
                    <i class="fas fa-chart-line" style="color:#9c27b0"></i>
                </div>
                <div class="stat-info">
                    <div class="value">KES <?= number_format($avg_revenue, 0) ?></div>
                    <div class="label">Avg per Booking</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-icon" style="background:#fff8e1;">
                    <i class="fas fa-users" style="color:#f57f17"></i>
                </div>
                <div class="stat-info">
                    <div class="value"><?= $staff_count ?></div>
                    <div class="label">Total Staff</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="row g-3 mb-4">
        <div class="col-md-8">
            <div class="chart-card">
                <h6><i class="fas fa-chart-bar me-2 text-success"></i>Monthly Revenue – Last 6 Months (KES)</h6>
                <canvas id="revenueChart" height="110"></canvas>
            </div>
        </div>
        <div class="col-md-4">
            <div class="chart-card">
                <h6><i class="fas fa-chart-pie me-2 text-primary"></i>Booking Status</h6>
                <canvas id="statusChart" height="200"></canvas>
            </div>
        </div>
    </div>

    <!-- Revenue by Room Type + Top Rooms -->
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="table-card">
                <div class="table-card-header">
                    <h6><i class="fas fa-door-open me-2 text-success"></i>Revenue by Room Type</h6>
                </div>
                <div class="table-responsive p-2">
                    <table class="table table-borderless">
                        <thead>
                            <tr><th>Room Type</th><th>Bookings</th><th>Revenue (KES)</th></tr>
                        </thead>
                        <tbody>
                        <?php
                        $roomRevArr = [];
                        while ($r = mysqli_fetch_assoc($roomrev_re)) $roomRevArr[] = $r;
                        if (count($roomRevArr) === 0): ?>
                            <tr><td colspan="3" class="text-center text-muted py-3">No data for selected range.</td></tr>
                        <?php else:
                            foreach ($roomRevArr as $r): ?>
                            <tr>
                                <td><?= htmlspecialchars($r['RoomType']) ?></td>
                                <td><?= $r['bookings'] ?></td>
                                <td><strong>KES <?= number_format($r['revenue'], 2) ?></strong></td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="chart-card">
                <h6><i class="fas fa-star me-2" style="color:#f57f17"></i>Most Booked Room Types</h6>
                <?php
                $colors   = ['#4ade80','#60a5fa','#f472b6','#a78bfa','#fb923c'];
                $topArr   = [];
                $maxBook  = 1;
                while ($t = mysqli_fetch_assoc($toproom_re)) {
                    $topArr[] = $t;
                    if ($t['cnt'] > $maxBook) $maxBook = $t['cnt'];
                }
                if (count($topArr) === 0): ?>
                    <p class="text-muted text-center py-3">No data for selected range.</p>
                <?php else:
                    foreach ($topArr as $i => $t):
                        $pct   = round(($t['cnt'] / $maxBook) * 100);
                        $color = $colors[$i % count($colors)];
                ?>
                <div class="room-bar">
                    <div class="room-label">
                        <span><?= htmlspecialchars($t['RoomType']) ?></span>
                        <span><?= $t['cnt'] ?> bookings</span>
                    </div>
                    <div class="progress">
                        <div class="progress-bar" style="width:<?= $pct ?>%;background:<?= $color ?>"></div>
                    </div>
                </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </div>

    <!-- Booking Status Summary -->
    <div class="chart-card mb-4">
        <h6 class="mb-3"><i class="fas fa-clipboard-list me-2 text-primary"></i>Booking Status Summary</h6>
        <div class="row g-3">
            <div class="col-md-4">
                <div class="summary-box" style="background:#d4edda">
                    <div class="big" style="color:#155724"><?= $confirmed ?></div>
                    <div class="lbl" style="color:#155724"><i class="fas fa-check-circle me-1"></i>Confirmed</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="summary-box" style="background:#fff3cd">
                    <div class="big" style="color:#856404"><?= $pending_count ?></div>
                    <div class="lbl" style="color:#856404"><i class="fas fa-clock me-1"></i>Pending / Not Confirmed</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="summary-box" style="background:#e3f2fd">
                    <div class="big" style="color:#1565c0"><?= $total_bookings ?></div>
                    <div class="lbl" style="color:#1565c0"><i class="fas fa-calendar me-1"></i>Total in Range</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Housekeeping Summary -->
    <?php if ($hk_total > 0 || mysqli_num_rows(mysqli_query($conn, "SHOW TABLES LIKE 'housekeeping'")) > 0): ?>
    <div class="chart-card mb-4">
        <h6 class="mb-3"><i class="fas fa-broom me-2 text-success"></i>Housekeeping Overview</h6>
        <div class="row g-3">
            <div class="col-md-4">
                <div class="summary-box" style="background:#e8f5e9">
                    <div class="big" style="color:#2e7d32"><?= $hk_total ?></div>
                    <div class="lbl" style="color:#2e7d32">Total Tasks</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="summary-box" style="background:#fff3cd">
                    <div class="big" style="color:#856404"><?= $hk_pending ?></div>
                    <div class="lbl" style="color:#856404">Pending Tasks</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="summary-box" style="background:#d4edda">
                    <div class="big" style="color:#155724"><?= $hk_done ?></div>
                    <div class="lbl" style="color:#155724">Completed Tasks</div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Recent Bookings Table -->
    <div class="table-card mb-4">
        <div class="table-card-header">
            <h6><i class="fas fa-list me-2 text-success"></i>Recent Bookings in Selected Period</h6>
            <small class="text-muted">Last 10 records</small>
        </div>
        <div class="table-responsive p-2">
            <table class="table table-borderless">
                <thead>
                    <tr>
                        <th>#ID</th><th>Guest</th><th>Room Type</th>
                        <th>Check-In</th><th>Check-Out</th><th>Days</th><th>Amount (KES)</th><th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($recent_re && mysqli_num_rows($recent_re) > 0):
                    while ($p = mysqli_fetch_assoc($recent_re)):
                        $is_paid = ($p['stat'] === 'Confirm');
                        // FIX: use totalprice, falling back to nodays*2500
                        $amount  = !empty($p['totalprice']) ? $p['totalprice'] : ($p['nodays'] * 2500);
                ?>
                <tr>
                    <td><strong>#<?= $p['id'] ?></strong></td>
                    <td><?= htmlspecialchars($p['Name'] ?? 'N/A') ?></td>
                    <td><?= htmlspecialchars($p['RoomType'] ?? '—') ?></td>
                    <td><?= $p['cin'] ?></td>
                    <td><?= $p['cout'] ?></td>
                    <td><?= $p['nodays'] ?></td>
                    <td><strong>KES <?= number_format($amount, 2) ?></strong></td>
                    <td>
                        <span class="<?= $is_paid ? 'badge-confirm' : 'badge-pending' ?>">
                            <?= $is_paid ? 'Confirmed' : 'Pending' ?>
                        </span>
                    </td>
                </tr>
                <?php endwhile;
                else: ?>
                    <tr>
                        <td colspan="8" class="text-center py-4 text-muted">
                            <i class="fas fa-inbox fa-2x d-block opacity-25 mb-2"></i>
                            No bookings found for this date range.
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="text-center text-muted mb-3" style="font-size:0.78rem">
        &copy; <?= date('Y') ?> HarunaSpace Hotel — Admin Reports
    </div>

</div><!-- /main -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Revenue Bar Chart
new Chart(document.getElementById('revenueChart'), {
    type: 'bar',
    data: {
        labels: <?= json_encode($monthly_labels) ?>,
        datasets: [{
            label: 'Revenue (KES)',
            data: <?= json_encode($monthly_values) ?>,
            backgroundColor: 'rgba(74,222,128,0.2)',
            borderColor: '#4ade80',
            borderWidth: 2,
            borderRadius: 6
        }]
    },
    options: {
        plugins: { legend: { display: false } },
        scales: {
            y: {
                beginAtZero: true,
                grid: { color: '#f0f0f0' },
                ticks: { callback: v => 'KES ' + v.toLocaleString(), font: { size: 11 } }
            },
            x: { grid: { display: false }, ticks: { font: { size: 11 } } }
        }
    }
});

// Status Doughnut Chart
new Chart(document.getElementById('statusChart'), {
    type: 'doughnut',
    data: {
        labels: ['Confirmed', 'Pending'],
        datasets: [{
            data: [<?= $statCounts['Confirm'] ?>, <?= $statCounts['NotConfirm'] ?>],
            backgroundColor: ['#4ade80', '#fbbf24'],
            borderWidth: 0,
            hoverOffset: 8
        }]
    },
    options: {
        cutout: '65%',
        plugins: {
            legend: {
                position: 'bottom',
                labels: { font: { size: 12 }, padding: 16, usePointStyle: true }
            }
        }
    }
});
</script>
</body>
</html>