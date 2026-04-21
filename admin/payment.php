<?php
include '../config.php';
session_start();

$is_admin = false;
if (isset($_SESSION['usermail']) && strtolower($_SESSION['usermail']) === strtolower('Admin@gmail.com')) $is_admin = true;
if (isset($_SESSION['admin']) && !empty($_SESSION['admin'])) $is_admin = true;
if (isset($_SESSION['staff']) && !empty($_SESSION['staff'])) $is_admin = true;
if (isset($_SESSION['adminmail']) && !empty($_SESSION['adminmail'])) $is_admin = true;

if (!$is_admin) {
    header("Location: ../index.php");
    exit();
}

// Fetch all bookings using procedural mysqli (matches config.php)
$result = mysqli_query($conn, "
    SELECT 
        rb.id,
        rb.Name,
        rb.RoomType,
        rb.Bed,
        rb.nodays,
        rb.cin,
        rb.cout,
        rb.stat,
        rb.mpesa_receipt,
        COALESCE(rb.totalprice, (rb.nodays * 2500)) AS amount_paid
    FROM roombook rb
    ORDER BY rb.id DESC
");

$payments = [];
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $payments[] = $row;
    }
}

$total_paid    = array_sum(array_column(array_filter($payments, fn($r) => $r['stat'] === 'Confirm'), 'amount_paid'));
$count_paid    = count(array_filter($payments, fn($r) => $r['stat'] === 'Confirm'));
$count_pending = count(array_filter($payments, fn($r) => $r['stat'] !== 'Confirm'));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Management - HarunaSpace Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        body { background: #f4f7f6; }
        .sidebar {
            width: 220px;
            min-height: 100vh;
            background: #1a2236;
            position: fixed;
            top: 0; left: 0;
            display: flex;
            flex-direction: column;
            padding-top: 20px;
            z-index: 100;
        }
        .sidebar .brand {
            color: #fff;
            font-size: 1.1rem;
            font-weight: 700;
            padding: 0 20px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .sidebar a {
            display: flex;
            align-items: center;
            gap: 10px;
            color: rgba(255,255,255,0.75);
            text-decoration: none;
            padding: 13px 20px;
            font-size: 0.95rem;
            transition: background 0.2s;
        }
        .sidebar a:hover, .sidebar a.active {
            background: rgba(255,255,255,0.1);
            color: #fff;
        }
        .main-content {
            margin-left: 220px;
            padding: 30px;
            min-height: 100vh;
        }
        .stat-card {
            border-radius: 12px;
            padding: 20px 25px;
            color: white;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .stat-card .value { font-size: 1.8rem; font-weight: 700; }
        .stat-card .label { font-size: 0.85rem; opacity: 0.85; }
        .table-card {
            background: white;
            border-radius: 14px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            overflow: hidden;
        }
        .guest-name { font-weight: 600; color: #1a2236; }
        .room-badge {
            background: #e8f5e9;
            color: #2e7d32;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 0.82rem;
            font-weight: 500;
        }
    </style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
    <div class="brand"><i class="fas fa-hotel me-2"></i>HarunaSpace</div>
    <a href="admin.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
    <a href="roombook.php"><i class="fas fa-bed"></i> Room Booking</a>
    <a href="payment.php" class="active"><i class="fas fa-credit-card"></i> Payment</a>
    <a href="room.php"><i class="fas fa-door-open"></i> Rooms</a>
    <a href="staff.php"><i class="fas fa-users"></i> Staff</a>
    <a href="housekeeping.php"><i class="fas fa-broom"></i> Housekeeping</a>
    <a href="report.php"><i class="fas fa-chart-bar"></i> Reports</a>
    <a href="logout.php" class="logout-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
</div>

<!-- Main Content -->
<div class="main-content">

    <!-- Header -->
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h3 class="fw-bold mb-0">
                <i class="fas fa-credit-card me-2 text-success"></i>Payment Management
            </h3>
            <small class="text-muted">HarunaSpace Hotel — All booking payments</small>
        </div>
        <a href="admin.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-1"></i> Back to Dashboard
        </a>
    </div>

    <!-- Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="stat-card bg-success">
                <div class="value">KES <?= number_format($total_paid, 2) ?></div>
                <div class="label"><i class="fas fa-check-circle me-1"></i> Total Revenue Collected</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card bg-primary">
                <div class="value"><?= $count_paid ?></div>
                <div class="label"><i class="fas fa-receipt me-1"></i> Confirmed Payments</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card bg-warning">
                <div class="value"><?= $count_pending ?></div>
                <div class="label"><i class="fas fa-clock me-1"></i> Pending Payments</div>
            </div>
        </div>
    </div>

    <!-- Table -->
    <div class="table-card">
        <div class="p-3 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <button class="btn btn-sm btn-success me-1 filter-btn active" data-filter="all">All</button>
                <button class="btn btn-sm btn-outline-success me-1 filter-btn" data-filter="Confirm">Paid</button>
                <button class="btn btn-sm btn-outline-warning filter-btn" data-filter="pending">Pending</button>
            </div>
            <input type="text" id="searchInput" class="form-control form-control-sm w-auto"
                   placeholder="🔍 Search guest or receipt...">
        </div>

        <div class="table-responsive">
            <table class="table table-hover mb-0" id="paymentsTable">
                <thead class="table-dark">
                    <tr>
                        <th>#ID</th>
                        <th>Guest Name</th>
                        <th>Room</th>
                        <th>Check-in</th>
                        <th>Check-out</th>
                        <th>Nights</th>
                        <th>Amount (KES)</th>
                        <th>M-Pesa Receipt</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($payments)): ?>
                    <tr>
                        <td colspan="10" class="text-center text-muted py-4">
                            <i class="fas fa-inbox fa-2x mb-2 d-block"></i> No payment records found.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($payments as $row):
                        $is_paid  = ($row['stat'] === 'Confirm');
                        $status   = $is_paid ? 'Paid' : 'Pending';
                        $badge    = $is_paid ? 'bg-success' : 'bg-warning text-dark';
                        $receipt  = !empty($row['mpesa_receipt']) ? $row['mpesa_receipt'] : '—';
                        $name     = !empty($row['Name']) ? $row['Name'] : 'N/A';
                        $room     = !empty($row['RoomType']) ? $row['RoomType'] : 'N/A';
                        $bed      = !empty($row['Bed']) ? $row['Bed'] : '';
                    ?>
                    <tr class="payment-row" data-status="<?= $is_paid ? 'Confirm' : 'pending' ?>">
                        <td><strong>#<?= $row['id'] ?></strong></td>
                        <td>
                            <span class="guest-name">
                                <i class="fas fa-user-circle me-1 text-secondary"></i>
                                <?= htmlspecialchars($name) ?>
                            </span>
                        </td>
                        <td>
                            <span class="room-badge">
                                <?= htmlspecialchars($room) ?>
                                <?= $bed ? '(' . htmlspecialchars($bed) . ')' : '' ?>
                            </span>
                        </td>
                        <td><?= htmlspecialchars($row['cin']) ?></td>
                        <td><?= htmlspecialchars($row['cout']) ?></td>
                        <td><?= (int)$row['nodays'] ?></td>
                        <td><strong>KES <?= number_format($row['amount_paid'], 2) ?></strong></td>
                        <td>
                            <?php if ($receipt !== '—'): ?>
                                <span class="badge bg-light text-dark border"><?= htmlspecialchars($receipt) ?></span>
                            <?php else: ?>
                                <span class="text-muted">—</span>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge <?= $badge ?>"><?= $status ?></span></td>
                        <td>
                            <a href="../booking/invoice.php?booking_id=<?= $row['id'] ?>"
                               class="btn btn-sm btn-outline-primary" title="View Invoice">
                                <i class="fas fa-file-invoice"></i>
                            </a>
                            <?php if (!$is_paid): ?>
                            <a href="paymentdelete.php?id=<?= $row['id'] ?>"
                               class="btn btn-sm btn-outline-danger"
                               onclick="return confirm('Delete booking #<?= $row['id'] ?>?')"
                               title="Delete">
                                <i class="fas fa-trash"></i>
                            </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div><!-- /main-content -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.querySelectorAll('.filter-btn').forEach(btn => {
    btn.addEventListener('click', function () {
        document.querySelectorAll('.filter-btn').forEach(b => {
            b.classList.remove('active', 'btn-success', 'btn-warning');
            b.classList.add(b.dataset.filter === 'pending' ? 'btn-outline-warning' : 'btn-outline-success');
        });
        this.classList.add('active');
        if (this.dataset.filter === 'pending') this.classList.replace('btn-outline-warning','btn-warning');
        else this.classList.replace('btn-outline-success','btn-success');

        const filter = this.dataset.filter;
        document.querySelectorAll('.payment-row').forEach(row => {
            row.style.display =
                (filter === 'all' || row.dataset.status === filter) ? '' : 'none';
        });
    });
});

document.getElementById('searchInput').addEventListener('input', function () {
    const q = this.value.toLowerCase();
    document.querySelectorAll('.payment-row').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
});
</script>
</body>
</html>