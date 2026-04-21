<?php
/**
 * payment/payment_callback.php
 *
 * Receives the M-Pesa callback from Safaricom after payment.
 * This URL must be publicly accessible (not localhost).
 * Register it as your CallBackURL in payment_process.php.
 *
 * Safaricom POSTs a JSON body to this endpoint.
 */

include '../../config.php';

// Log all callbacks for debugging (optional — disable in production)
$log_file = __DIR__ . '/mpesa_callback_log.txt';
$raw      = file_get_contents('php://input');
file_put_contents($log_file, date('Y-m-d H:i:s') . "\n" . $raw . "\n\n", FILE_APPEND);

// Parse the callback JSON
$data = json_decode($raw, true);

if (!$data) {
    http_response_code(400);
    exit('Invalid JSON');
}

$result_code = $data['Body']['stkCallback']['ResultCode']          ?? -1;
$result_desc = $data['Body']['stkCallback']['ResultDescription']   ?? '';
$checkout_id = $data['Body']['stkCallback']['CheckoutRequestID']   ?? '';
$meta_items  = $data['Body']['stkCallback']['CallbackMetadata']['Item'] ?? [];

// Extract payment details from metadata
$receipt_number = '';
$amount_paid    = 0;
$phone          = '';

foreach ($meta_items as $item) {
    switch ($item['Name']) {
        case 'MpesaReceiptNumber': $receipt_number = $item['Value']; break;
        case 'Amount':             $amount_paid    = $item['Value']; break;
        case 'PhoneNumber':        $phone          = $item['Value']; break;
    }
}

if ($result_code == 0 && !empty($checkout_id)) {
    // ── Payment successful ──
    // Find the booking by checkout_request_id and mark it confirmed
    $sql  = "UPDATE roombook 
             SET stat = 'Confirm', mpesa_receipt = ?, amount_paid = ?
             WHERE checkout_request_id = ?";
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param("sds", $receipt_number, $amount_paid, $checkout_id);
        $stmt->execute();
    }
} else {
    // Payment failed or cancelled — leave status as 'Not Confirm'
    // Optionally log the failure reason:
    // file_put_contents($log_file, "FAILED: $result_desc\n", FILE_APPEND);
}

// Always respond 200 to Safaricom
http_response_code(200);
echo json_encode(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);