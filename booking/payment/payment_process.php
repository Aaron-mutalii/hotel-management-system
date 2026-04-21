<?php
/**
 * booking/payment/payment_process.php
 */
include '../../config.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../checkout.php");
    exit();
}

$booking_id = intval($_POST['booking_id'] ?? 0);
$amount     = floatval($_POST['amount']     ?? 0);
$phone      = preg_replace('/\D/', '', trim($_POST['mpesaPhone'] ?? ''));

// 1. Simulate the Checkout Request ID
$fake_checkout_id = 'SIM-' . strtoupper(substr(md5(uniqid()), 0, 12));

// 2. Update database so the system knows an ID exists for this booking
$sql  = "UPDATE roombook SET checkout_request_id = ? WHERE id = ?";
$stmt = $conn->prepare($sql);
if ($stmt) {
    $stmt->bind_param("si", $fake_checkout_id, $booking_id);
    $stmt->execute();
}

// 3. Pass ALL variables to the confirmation page via URL
header("Location: payment_confirmation.php?booking_id=$booking_id&amount=$amount&phone=$phone&checkout_req=$fake_checkout_id");
exit();