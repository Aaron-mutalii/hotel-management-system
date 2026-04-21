<?php
/**
 * booking/invoice.php - Professional Receipt with Guest Details
 */
include '../config.php';
session_start();

if (!isset($_SESSION['usermail'])) {
    header("Location: ../index.php");
    exit();
}

$booking_id = intval($_GET['booking_id'] ?? 0);

// Fetch ALL details for this specific booking from the roombook table
// We pull 'Email' from the table so it shows the Guest's email, not the logged-in user
$sql = "SELECT * FROM roombook WHERE id = ? AND stat = 'Confirm'";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $booking_id);
$stmt->execute();
$res = $stmt->get_result()->fetch_assoc();

if (!$res) {
    die("Error: Booking details not found or payment not confirmed.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Receipt - #<?php echo $booking_id; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    
    <style>
        body { background-color: #f8f9fa; }
        .ui-card { max-width: 600px; margin: 50px auto; border-radius: 15px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
        
        /* PDF STYLING - Hidden on screen, formatted for A4 PDF */
        #printable-receipt {
            display: none; 
            padding: 40px;
            background: white;
            color: #333;
            width: 750px; /* Standard width for PDF rendering */
        }
        .receipt-header { border-bottom: 3px solid #198754; padding-bottom: 20px; margin-bottom: 30px; }
        .section-title { background: #f1f1f1; padding: 8px 15px; font-weight: bold; margin-top: 25px; border-radius: 5px; }
        .data-table { width: 100%; margin-top: 10px; border-collapse: collapse; }
        .data-table td { padding: 10px; border-bottom: 1px solid #eee; }
        .label { color: #666; width: 40%; font-weight: 500; }
        .value { text-align: right; font-weight: 700; }
    </style>
</head>
<body>

<div class="container">
    <div class="card ui-card text-center p-5">
        <i class="fas fa-check-circle text-success mb-4" style="font-size: 60px;"></i>
        <h2 class="fw-bold">Payment Successful</h2>
        <p class="text-muted">Booking #<?php echo $booking_id; ?> is now confirmed.</p>
        
        <div class="alert alert-light border my-4 text-start">
            <strong>Guest:</strong> <?php echo htmlspecialchars($res['Name']); ?><br>
            <strong>Receipt:</strong> <?php echo $res['mpesa_receipt']; ?>
        </div>

        <div class="d-grid gap-2">
            <button onclick="downloadPDF()" class="btn btn-success btn-lg">
                <i class="fas fa-file-pdf me-2"></i> Download Full Receipt
            </button>
            <a href="../home.php" class="btn btn-link text-decoration-none">Back to Dashboard</a>
        </div>
    </div>
</div>

<div id="printable-receipt">
    <div class="receipt-header">
        <div style="float: left;">
            <h1 style="margin:0; color:#198754;">HARUNASPACE HOTEL</h1>
            <p style="margin:0; color:#888;">Payment Receipt & Booking Voucher</p>
        </div>
        <div style="float: right; text-align: right;">
            <h2 style="margin:0;">#<?php echo $res['id']; ?></h2>
            <p style="margin:0;">Date: <?php echo date('d M, Y'); ?></p>
        </div>
        <div style="clear: both;"></div>
    </div>

    <div class="section-title">GUEST DETAILS</div>
    <table class="data-table">
        <tr><td class="label">Guest Name</td><td class="value"><?php echo htmlspecialchars($res['Name']); ?></td></tr>
        <tr><td class="label">Guest Email</td><td class="value"><?php echo htmlspecialchars($res['Email']); ?></td></tr>
        <tr><td class="label">Phone Number</td><td class="value"><?php echo htmlspecialchars($res['Phone']); ?></td></tr>
        <tr><td class="label">Country</td><td class="value"><?php echo htmlspecialchars($res['Country']); ?></td></tr>
    </table>

    <div class="section-title">STAY DETAILS</div>
    <table class="data-table">
        <tr><td class="label">Room Type</td><td class="value"><?php echo htmlspecialchars($res['RoomType']); ?></td></tr>
        <tr><td class="label">Bedding</td><td class="value"><?php echo htmlspecialchars($res['Bed']); ?></td></tr>
        <tr><td class="label">Meal Plan</td><td class="value"><?php echo htmlspecialchars($res['Meal']); ?></td></tr>
        <tr><td class="label">Check-In</td><td class="value"><?php echo $res['cin']; ?></td></tr>
        <tr><td class="label">Check-Out</td><td class="value"><?php echo $res['cout']; ?></td></tr>
        <tr><td class="label">Total Nights</td><td class="value"><?php echo $res['nodays']; ?> Night(s)</td></tr>
    </table>

    <div class="section-title">PAYMENT INFORMATION</div>
    <table class="data-table">
        <tr><td class="label">Transaction Code</td><td class="value" style="color:#198754;"><?php echo $res['mpesa_receipt']; ?></td></tr>
        <tr><td class="label">Payment Status</td><td class="value text-success">PAID / CONFIRMED</td></tr>
        <tr style="font-size: 1.4em;">
            <td class="label" style="border:none; padding-top:20px;">Total Amount</td>
            <td class="value" style="border:none; padding-top:20px;">KES <?php echo number_format($res['amount_paid'], 2); ?></td>
        </tr>
    </table>

    <div style="margin-top: 50px; text-align: center; color: #aaa; font-size: 12px; border-top: 1px solid #eee; padding-top: 20px;">
        Thank you for choosing HarunaSpace Hotel. This is an automated receipt.<br>
        Please present this voucher at the front desk upon arrival.
    </div>
</div>

<script>
    function downloadPDF() {
        const element = document.getElementById('printable-receipt');
        
        // Show template for capture
        element.style.display = 'block';

        const options = {
            margin:       0.5,
            filename:     'HarunaSpace_Receipt_<?php echo $booking_id; ?>.pdf',
            image:        { type: 'jpeg', quality: 0.98 },
            html2canvas:  { scale: 2, useCORS: true },
            jsPDF:        { unit: 'in', format: 'letter', orientation: 'portrait' }
        };

        html2pdf().set(options).from(element).save().then(() => {
            // Hide template again
            element.style.display = 'none';
        });
    }
</script>

</body>
</html>