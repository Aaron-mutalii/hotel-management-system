<?php
session_start();
include '../config.php';

// ── Auth guard ─────────────────────────────────────────────────────────────────
// FIX: Original checked $_SESSION['usermail'] but login sets $_SESSION['admin']
// or $_SESSION['adminmail']. Accept any valid admin session key.
$is_admin = false;
if (!empty($_SESSION['usermail']))  $is_admin = true;
if (!empty($_SESSION['admin']))     $is_admin = true;
if (!empty($_SESSION['adminmail'])) $is_admin = true;
if (!empty($_SESSION['staff']))     $is_admin = true;

if (!$is_admin) {
    header("location: ../index.php");
    exit();
}

// ── Auto-create housekeeping table if it doesn't exist ────────────────────────
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS `housekeeping` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `room_number` VARCHAR(50) NOT NULL,
    `task_type` VARCHAR(50) NOT NULL,
    `assigned_to` VARCHAR(50) NOT NULL,
    `priority` VARCHAR(20) NOT NULL DEFAULT 'Normal',
    `notes` TEXT,
    `task_date` DATE NOT NULL,
    `status` VARCHAR(30) NOT NULL DEFAULT 'Pending',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// ── Handle Add Task ────────────────────────────────────────────────────────────
if (isset($_POST['add_task'])) {
    $room_number = mysqli_real_escape_string($conn, $_POST['room_number']);
    $task_type   = mysqli_real_escape_string($conn, $_POST['task_type']);
    $assigned_to = mysqli_real_escape_string($conn, $_POST['assigned_to']);
    $priority    = mysqli_real_escape_string($conn, $_POST['priority']);
    $notes       = mysqli_real_escape_string($conn, $_POST['notes']);
    $task_date   = mysqli_real_escape_string($conn, $_POST['task_date']);

    $sql = "INSERT INTO housekeeping (room_number,task_type,assigned_to,priority,notes,task_date,status)
            VALUES ('$room_number','$task_type','$assigned_to','$priority','$notes','$task_date','Pending')";

    if (mysqli_query($conn, $sql)) {
        $success_msg = "Task assigned successfully!";
    } else {
        $error_msg = "Error: " . mysqli_error($conn);
    }
}

// ── Handle Status Update ───────────────────────────────────────────────────────
if (isset($_POST['update_status'])) {
    $task_id    = (int)$_POST['task_id'];
    $new_status = mysqli_real_escape_string($conn, $_POST['new_status']);
    mysqli_query($conn, "UPDATE housekeeping SET status='$new_status' WHERE id=$task_id");
    $success_msg = "Status updated!";
}

// ── Handle Delete ──────────────────────────────────────────────────────────────
if (isset($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    mysqli_query($conn, "DELETE FROM housekeeping WHERE id=$del_id");
    header("Location: housekeeping.php?msg=deleted");
    exit();
}

// ── Filter ─────────────────────────────────────────────────────────────────────
$filter = $_GET['status'] ?? 'All';
$where  = ($filter !== 'All') ? "WHERE status='" . mysqli_real_escape_string($conn, $filter) . "'" : "";

// ── Fetch Data ─────────────────────────────────────────────────────────────────
$tasks   = mysqli_query($conn, "SELECT * FROM housekeeping $where ORDER BY task_date DESC");
$total   = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM housekeeping"));
$pending = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM housekeeping WHERE status='Pending'"));
$inprog  = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM housekeeping WHERE status='In Progress'"));
$done    = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM housekeeping WHERE status='Completed'"));

// ── FIX: Fetch staff list – column is 'name' and 'work' (confirmed from staff.php) ──
// Pre-fetch here so the modal form always has fresh data
$stafflist = mysqli_query($conn, "SELECT name, work FROM staff ORDER BY name ASC");
$staff_rows = [];
if ($stafflist) {
    while ($s = mysqli_fetch_assoc($stafflist)) {
        $staff_rows[] = $s;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Housekeeping – HarunaSpace Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script src="https://unpkg.com/sweetalert/dist/sweetalert.min.js"></script>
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

        .topbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 28px; flex-wrap: wrap; gap: 12px; }
        .topbar h4 { font-size: 1.3rem; font-weight: 700; color: #1a2236; }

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
        .stat-info .value { font-size: 1.6rem; font-weight: 700; color: #1a2236; line-height: 1; }
        .stat-info .label { font-size: 0.82rem; color: #888; margin-top: 4px; }

        .table-card { background: #fff; border-radius: 14px; box-shadow: 0 2px 12px rgba(0,0,0,0.06); overflow: hidden; }
        .table-card-header {
            padding: 18px 22px; border-bottom: 1px solid #f0f0f0;
            display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;
        }
        .table-card-header h6 { font-weight: 700; color: #1a2236; margin: 0; font-size: 0.95rem; }

        .table thead th {
            font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.05em;
            color: #888; border-bottom: 1px solid #f0f0f0; background: #fafafa;
        }
        .table tbody td { font-size: 0.88rem; color: #444; vertical-align: middle; border-color: #f8f8f8; }

        .badge-pending    { background:#fff3cd; color:#856404; padding:4px 12px; border-radius:20px; font-size:0.78rem; font-weight:600; }
        .badge-inprogress { background:#cce5ff; color:#004085; padding:4px 12px; border-radius:20px; font-size:0.78rem; font-weight:600; }
        .badge-completed  { background:#d4edda; color:#155724; padding:4px 12px; border-radius:20px; font-size:0.78rem; font-weight:600; }
        .priority-high   { color:#dc3545; font-weight:600; font-size:0.82rem; }
        .priority-normal { color:#0d6efd; font-weight:600; font-size:0.82rem; }
        .priority-low    { color:#6c757d; font-weight:600; font-size:0.82rem; }

        .filter-tabs { display: flex; gap: 6px; flex-wrap: wrap; }
        .filter-tab {
            padding: 5px 14px; border-radius: 20px; font-size: 0.8rem; font-weight: 600;
            text-decoration: none; border: 1.5px solid #e2e8f0; color: #4a5568; transition: all 0.2s;
        }
        .filter-tab:hover, .filter-tab.active { background: #1a2236; color: #fff; border-color: #1a2236; }
        .alert-ok { background:#d4edda; color:#155724; border-radius:8px; padding:10px 18px; font-size:0.88rem; margin-bottom:18px; }
        .alert-err { background:#f8d7da; color:#721c24; border-radius:8px; padding:10px 18px; font-size:0.88rem; margin-bottom:18px; }
    </style>
</head>
<body>

<!-- SIDEBAR -->
<!-- FIX: All sidebar links updated to match actual filenames in the project -->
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
    <a href="housekeeping.php" class="active"><i class="fas fa-broom"></i> Housekeeping</a>
    <a href="report.php"><i class="fas fa-chart-bar"></i> Reports</a>
    <!-- FIX: logout.php is in the same admin folder, not ../logout.php -->
    <a href="logout.php" class="logout-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
</div>

<!-- MAIN -->
<div class="main">

    <div class="topbar">
        <div>
            <h4><i class="fas fa-broom me-2 text-success"></i>Housekeeping</h4>
            <small class="text-muted"><?= date('l, d F Y') ?></small>
        </div>
        <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#addTaskModal">
            <i class="fas fa-plus me-1"></i> Assign Task
        </button>
    </div>

    <?php if (isset($_GET['msg']) && $_GET['msg'] === 'deleted'): ?>
        <div class="alert-ok"><i class="fas fa-trash me-2"></i>Task deleted.</div>
    <?php endif; ?>
    <?php if (isset($error_msg)): ?>
        <div class="alert-err"><i class="fas fa-exclamation-triangle me-2"></i><?= htmlspecialchars($error_msg) ?></div>
    <?php endif; ?>

    <!-- Stat Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-icon" style="background:#e8f5e9;"><i class="fas fa-list-check text-success"></i></div>
                <div class="stat-info"><div class="value"><?= $total ?></div><div class="label">Total Tasks</div></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-icon" style="background:#fff8e1;"><i class="fas fa-clock" style="color:#f57f17"></i></div>
                <div class="stat-info"><div class="value"><?= $pending ?></div><div class="label">Pending</div></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-icon" style="background:#e3f2fd;"><i class="fas fa-spinner text-primary"></i></div>
                <div class="stat-info"><div class="value"><?= $inprog ?></div><div class="label">In Progress</div></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-icon" style="background:#e8f5e9;"><i class="fas fa-circle-check text-success"></i></div>
                <div class="stat-info"><div class="value"><?= $done ?></div><div class="label">Completed</div></div>
            </div>
        </div>
    </div>

    <!-- Table -->
    <div class="table-card">
        <div class="table-card-header">
            <h6><i class="fas fa-table me-2 text-success"></i>Housekeeping Tasks</h6>
            <div class="filter-tabs">
                <?php foreach (['All','Pending','In Progress','Completed'] as $tab): ?>
                    <a href="?status=<?= urlencode($tab) ?>"
                       class="filter-tab <?= ($filter === $tab) ? 'active' : '' ?>"><?= $tab ?></a>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="table-responsive p-2">
            <table class="table table-borderless">
                <thead>
                    <tr>
                        <th>#ID</th><th>Room</th><th>Task</th><th>Assigned To</th>
                        <th>Priority</th><th>Date</th><th>Notes</th><th>Status</th><th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($tasks && mysqli_num_rows($tasks) > 0):
                    while ($row = mysqli_fetch_assoc($tasks)): ?>
                    <tr>
                        <td><strong>#<?= $row['id'] ?></strong></td>
                        <td><?= htmlspecialchars($row['room_number']) ?></td>
                        <td><?= htmlspecialchars($row['task_type']) ?></td>
                        <td><?= htmlspecialchars($row['assigned_to']) ?></td>
                        <td>
                            <?php
                                $pc = 'priority-normal';
                                if ($row['priority']==='High') $pc='priority-high';
                                if ($row['priority']==='Low')  $pc='priority-low';
                            ?>
                            <span class="<?= $pc ?>"><?= $row['priority'] ?></span>
                        </td>
                        <td><?= date('d M Y', strtotime($row['task_date'])) ?></td>
                        <td style="max-width:130px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"
                            title="<?= htmlspecialchars($row['notes']) ?>">
                            <?= htmlspecialchars($row['notes'] ?: '—') ?>
                        </td>
                        <td>
                            <?php
                                $bc = 'badge-pending';
                                if ($row['status']==='In Progress') $bc='badge-inprogress';
                                if ($row['status']==='Completed')   $bc='badge-completed';
                            ?>
                            <span class="<?= $bc ?>"><?= $row['status'] ?></span>
                        </td>
                        <td>
                            <form method="POST" class="d-inline">
                                <input type="hidden" name="task_id" value="<?= $row['id'] ?>">
                                <input type="hidden" name="update_status" value="1">
                                <select name="new_status" class="form-select form-select-sm d-inline-block"
                                        style="width:120px;font-size:0.78rem" onchange="this.form.submit()">
                                    <option value="Pending"     <?= $row['status']==='Pending'?'selected':'' ?>>Pending</option>
                                    <option value="In Progress" <?= $row['status']==='In Progress'?'selected':'' ?>>In Progress</option>
                                    <option value="Completed"   <?= $row['status']==='Completed'?'selected':'' ?>>Completed</option>
                                </select>
                            </form>
                            <a href="?delete=<?= $row['id'] ?>"
                               onclick="return confirm('Delete this task?')"
                               class="btn btn-danger btn-sm ms-1">
                                <i class="fas fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endwhile;
                else: ?>
                    <tr>
                        <td colspan="9" class="text-center py-5 text-muted">
                            <i class="fas fa-broom fa-2x d-block mb-2 opacity-25"></i>
                            No tasks found. <a href="#" data-bs-toggle="modal" data-bs-target="#addTaskModal">Assign one now</a>
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ADD TASK MODAL -->
<div class="modal fade" id="addTaskModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content" style="border-radius:14px">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">
                    <i class="fas fa-plus-circle me-2 text-success"></i>Assign Housekeeping Task
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Room Number / Name</label>
                            <input type="text" name="room_number" class="form-control"
                                   placeholder="e.g. Room 101 or Deluxe Room" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Task Type</label>
                            <select name="task_type" class="form-select" required>
                                <option value="">-- Select Task --</option>
                                <option>Room Cleaning</option>
                                <option>Bed Making</option>
                                <option>Laundry</option>
                                <option>Towel Replacement</option>
                                <option>Deep Cleaning</option>
                                <option>Bathroom Sanitation</option>
                                <option>Restocking Supplies</option>
                                <option>Inspection</option>
                                <option>Other</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Assign To (Staff)</label>
                            <select name="assigned_to" class="form-select" required>
                                <option value="">-- Select Staff --</option>
                                <?php foreach ($staff_rows as $s): ?>
                                <option value="<?= htmlspecialchars($s['name']) ?>">
                                    <?= htmlspecialchars($s['name']) ?> (<?= htmlspecialchars($s['work']) ?>)
                                </option>
                                <?php endforeach; ?>
                                <?php if (empty($staff_rows)): ?>
                                <option disabled>No staff found – add staff first</option>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Priority</label>
                            <select name="priority" class="form-select">
                                <option value="Normal">Normal</option>
                                <option value="High">High</option>
                                <option value="Low">Low</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Task Date</label>
                            <input type="date" name="task_date" class="form-control"
                                   value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Notes (optional)</label>
                            <textarea name="notes" class="form-control" rows="2"
                                      placeholder="Any special instructions..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_task" class="btn btn-success btn-sm">
                        <i class="fas fa-check me-1"></i> Assign Task
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<?php if (isset($success_msg)): ?>
<script>swal({title: "<?= addslashes($success_msg) ?>", icon: "success"});</script>
<?php endif; ?>
</body>
</html>