<?php
include '../../config.php';
header('Content-Type: application/json');

$booking_id = intval($_GET['booking_id'] ?? 0);
$sql = "SELECT stat, mpesa_receipt, amount_paid FROM roombook WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $booking_id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();

if ($row) {
    echo json_encode([
        'status'  => $row['stat'],
        'success' => ($row['stat'] === 'Confirm')
    ]);
}
?>