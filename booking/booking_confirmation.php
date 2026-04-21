<?php
include __DIR__ . '/../config.php';
session_start();

if (!isset($_SESSION['usermail'])) {
    header('Location: ../index.php');
    exit();
}

$booking_id = isset($_GET['booking_id']) ? intval($_GET['booking_id']) : 0;

if (!$booking_id) {
    header('Location: reservation.php');
    exit();
}

// Fetch booking details — OOP style (consistent with rest of codebase)
$stmt = $conn->prepare("SELECT * FROM roombook WHERE id = ?");
$stmt->bind_param("i", $booking_id);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$booking) {
    header('Location: reservation.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Confirmation - HARUNASPACE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .confirmation-card {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.2);
            max-width: 550px;
            width: 100%;
        }
        .success-icon {
            font-size: 70px;
            color: #198754;
            text-align: center;
            margin-bottom: 15px;
        }
        .details-box {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 12px;
            margin: 20px 0;
            border-left: 5px solid #0d6efd;
        }
        .detail-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 12px;
            border-bottom: 1px dashed #dee2e6;
            padding-bottom: 8px;
        }
        .detail-item:last-child { border-bottom: none; }
        .label { color: #6c757d; font-weight: 600; }
        .value { color: #212529; font-weight: 500; }
        .btn-pay { background-color: #198754; border: none; transition: transform 0.2s; }
        .btn-pay:hover { background-color: #157347; transform: scale(1.02); }
    </style>
</head>
<body>
    <div class="confirmation-card">
        <div class="success-icon">
            <i class="fas fa-check-circle"></i>
        </div>

        <h2 class="text-center fw-bold mb-1">Reservation Saved!</h2>
        <p class="text-center text-muted mb-4">Review your details before proceeding to payment.</p>

        <div class="details-box shadow-sm">
            <div class="detail-item">
                <span class="label">Booking Reference:</span>
                <span class="value text-primary fw-bold">#<?= $booking_id ?></span>
            </div>
            <div class="detail-item">
                <span class="label">Guest Name:</span>
                <span class="value"><?= htmlspecialchars($booking['Name']) ?></span>
            </div>
            <div class="detail-item">
                <span class="label">Room Type:</span>
                <span class="value"><?= htmlspecialchars($booking['RoomType']) ?></span>
            </div>
            <div class="detail-item">
                <span class="label">Check-in:</span>
                <span class="value"><?= htmlspecialchars($booking['cin']) ?></span>
            </div>
            <div class="detail-item">
                <span class="label">Check-out:</span>
                <span class="value"><?= htmlspecialchars($booking['cout']) ?></span>
            </div>
            <div class="detail-item">
                <span class="label">Stay Duration:</span>
                <span class="value"><?= (int)$booking['nodays'] ?> Night(s)</span>
            </div>
            <div class="detail-item">
                <span class="label">Meal Plan:</span>
                <span class="value"><?= htmlspecialchars($booking['Meal']) ?></span>
            </div>
            <div class="detail-item">
                <span class="label">Amount Due:</span>
                <span class="value text-success fw-bold">KES <?= number_format($booking['nodays'] * 2500, 2) ?></span>
            </div>
            <div class="detail-item">
                <span class="label">Status:</span>
                <span class="badge bg-warning text-dark">Awaiting Payment</span>
            </div>
        </div>

        <div class="alert alert-warning py-2 small border-0 text-center">
            <i class="fas fa-clock me-1"></i> Your room is held temporarily. Complete payment to secure it.
        </div>

        <div class="d-grid gap-2 mt-4">
            <a href="checkout.php?booking_id=<?= $booking_id ?>" class="btn btn-pay btn-lg text-white">
                <i class="fas fa-credit-card me-2"></i> Proceed to Secure Payment
            </a>
            <a href="../home.php" class="btn btn-outline-secondary btn-sm border-0">
                <i class="fas fa-arrow-left me-1"></i> Cancel and go back
            </a>
        </div>
    </div>
</body>
</html>