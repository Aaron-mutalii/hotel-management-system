<?php
include '../config.php';
session_start();

$booking_id = intval($_GET['booking_id'] ?? 0);
if (!$booking_id) {
    header("Location: reservation.php");
    exit();
}

$stmt = $conn->prepare("SELECT * FROM roombook WHERE id = ?");
$stmt->bind_param("i", $booking_id);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$booking) {
    die("Booking not found.");
}

// ── Map exact DB column names to display variables ────────────────────
$display_name    = !empty($booking['Name'])     ? $booking['Name']     : 'Guest';
$display_email   = !empty($booking['Email'])    ? $booking['Email']    : 'Not Provided';
$display_country = !empty($booking['Country'])  ? $booking['Country']  : 'Not Provided';
$display_phone   = !empty($booking['Phone'])    ? $booking['Phone']    : '';
$display_room    = !empty($booking['RoomType']) ? $booking['RoomType'] : 'Not Provided';
$display_meal    = !empty($booking['Meal'])     ? $booking['Meal']     : 'Not Provided';
$display_bed     = !empty($booking['Bed'])      ? $booking['Bed']      : 'Not Provided';
$display_cin     = (!empty($booking['cin'])  && $booking['cin']  !== '0000-00-00')
                   ? date('d M Y', strtotime($booking['cin']))  : 'Not Provided';
$display_cout    = (!empty($booking['cout']) && $booking['cout'] !== '0000-00-00')
                   ? date('d M Y', strtotime($booking['cout'])) : 'Not Provided';
$display_days    = !empty($booking['nodays'])      ? (int)$booking['nodays']  : 1;
$display_total   = !empty($booking['amount_paid']) ? $booking['amount_paid']  :
                   (!empty($booking['totalprice'])  ? $booking['totalprice']   : 2500);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Secure Checkout – HarunaSpace Hotel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        body { background: #f4f7f6; font-family: 'Inter', sans-serif; }
        .checkout-card {
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            border: none;
        }
        .section-title {
            font-size: .7rem;
            font-weight: 700;
            letter-spacing: .08em;
            color: #6c757d;
            text-transform: uppercase;
            margin: 1.2rem 0 .3rem;
        }
        .booking-detail {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 9px 0;
            border-bottom: 1px solid #f1f3f4;
            gap: 12px;
        }
        .booking-detail:last-of-type { border-bottom: none; }
        .label { color: #868e96; font-size: .875rem; white-space: nowrap; }
        .value { color: #2d3436; font-weight: 600; text-align: right; font-size: .9rem; }
        .total-bar {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 14px 16px;
            margin-top: 1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .pay-btn { font-weight: 600; letter-spacing: .03em; }
    </style>
</head>
<body>
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5 col-lg-4">
            <div class="card checkout-card">
                <div class="card-body p-4">

                    <h6 class="text-uppercase small fw-bold text-muted mb-3">
                        <i class="fas fa-list-ul me-2"></i>Reservation Summary
                    </h6>

                    <div class="booking-detail">
                        <span class="label">Booking Reference</span>
                        <span class="value text-success">#<?= $booking_id ?></span>
                    </div>

                    <!-- Guest Details -->
                    <p class="section-title"><i class="fas fa-user me-1"></i> Guest Details</p>

                    <div class="booking-detail">
                        <span class="label">Guest Name</span>
                        <span class="value"><?= htmlspecialchars($display_name) ?></span>
                    </div>
                    <div class="booking-detail">
                        <span class="label">Email Address</span>
                        <span class="value"><?= htmlspecialchars($display_email) ?></span>
                    </div>
                    <div class="booking-detail">
                        <span class="label">Country</span>
                        <span class="value"><?= htmlspecialchars($display_country) ?></span>
                    </div>

                    <!-- Stay Details -->
                    <p class="section-title"><i class="fas fa-bed me-1"></i> Stay Details</p>

                    <div class="booking-detail">
                        <span class="label">Room Type</span>
                        <span class="value"><?= htmlspecialchars($display_room) ?></span>
                    </div>
                    <div class="booking-detail">
                        <span class="label">Meal Plan</span>
                        <span class="value"><?= htmlspecialchars($display_meal) ?></span>
                    </div>
                    <div class="booking-detail">
                        <span class="label">Bed Type</span>
                        <span class="value"><?= htmlspecialchars($display_bed) ?></span>
                    </div>
                    <div class="booking-detail">
                        <span class="label">Check-in</span>
                        <span class="value"><?= htmlspecialchars($display_cin) ?></span>
                    </div>
                    <div class="booking-detail">
                        <span class="label">Check-out</span>
                        <span class="value"><?= htmlspecialchars($display_cout) ?></span>
                    </div>
                    <div class="booking-detail">
                        <span class="label">Duration</span>
                        <span class="value"><?= $display_days ?> night(s)</span>
                    </div>

                    <!-- Total -->
                    <div class="total-bar">
                        <span class="fw-bold">Total Amount</span>
                        <span class="fw-bold text-success fs-4">KES <?= number_format($display_total, 2) ?></span>
                    </div>

                    <!-- M-Pesa Form — path fixed: payment/ not ../payment/ -->
                    <form action="payment/payment_process.php" method="POST" class="mt-4">
                        <input type="hidden" name="booking_id" value="<?= $booking_id ?>">
                        <input type="hidden" name="amount" value="<?= $display_total ?>">

                        <label class="form-label small fw-bold">M-PESA PHONE NUMBER</label>
                        <input
                            type="text"
                            name="mpesaPhone"
                            class="form-control mb-3"
                            placeholder="07XXXXXXXX"
                            value="<?= htmlspecialchars($display_phone) ?>"
                            required
                            pattern="^(0[17][0-9]{8}|254[17][0-9]{8})$"
                            title="Enter a valid Safaricom or Airtel number"
                        >
                        <button type="submit" class="btn btn-success w-100 py-2 shadow-sm pay-btn">
                            <i class="fas fa-lock me-2"></i>Pay KES <?= number_format($display_total, 2) ?>
                        </button>
                    </form>

                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>