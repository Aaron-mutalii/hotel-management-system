<?php
/**
 * booking/payment/payment_confirmation.php
 */
include '../../config.php';
session_start();

// Retrieve data from the URL sent by payment_process.php
$booking_id = intval($_GET['booking_id'] ?? 0);
$amount     = floatval($_GET['amount']    ?? 0);
$phone      = $_GET['phone']              ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'approve') {
        $fake_receipt = "RKP" . strtoupper(substr(md5(time()), 0, 7));
        
        // Update database to CONFIRM
        $update_sql = "UPDATE roombook SET stat = 'Confirm', mpesa_receipt = ?, amount_paid = ? WHERE id = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("sdi", $fake_receipt, $amount, $booking_id);
        $update_stmt->execute();
        
        // Redirect out of the payment folder to the invoice
        header("Location: ../invoice.php?booking_id=$booking_id");
        exit();
    } else {
        header("Location: ../checkout.php?booking_id=$booking_id&status=failed");
        exit();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>M-Pesa Simulator</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-5 text-center">
    <div class="card mx-auto" style="max-width: 450px; padding: 20px;">
        <div class="spinner-border text-primary mb-3" role="status"></div>
        <h4>Waiting for Payment...</h4>
        <p>Please check phone <strong><?php echo htmlspecialchars($phone); ?></strong> for a prompt of <strong>KES <?php echo number_format($amount, 2); ?></strong>.</p>
        
        <div class="alert alert-info small">
            <strong>SIMULATOR:</strong> Click "Simulate Success" to act as if you entered your M-Pesa PIN.
        </div>

        <form method="POST">
            <button type="submit" name="action" value="approve" class="btn btn-success w-100 mb-2">Simulate Success</button>
            <button type="submit" name="action" value="decline" class="btn btn-outline-danger w-100">Simulate Failure</button>
        </form>
    </div>
</div>
</body>
</html>