<?php
include '../config.php';
session_start();

// ── Admin Auth Check (matches payment.php) ────────────────────────────────────
$is_admin = false;

if (isset($_SESSION['usermail']) && strtolower($_SESSION['usermail']) === strtolower('Admin@gmail.com')) {
    $is_admin = true;
}
if (isset($_SESSION['admin'])     && !empty($_SESSION['admin']))     $is_admin = true;
if (isset($_SESSION['staff'])     && !empty($_SESSION['staff']))     $is_admin = true;
if (isset($_SESSION['adminmail']) && !empty($_SESSION['adminmail'])) $is_admin = true;

if (!$is_admin) {
    header("Location: ../index.php");
    exit();
}
// ─────────────────────────────────────────────────────────────────────────────

$id = intval($_GET['id'] ?? 0);

if ($id > 0) {
    // Only delete bookings that are still pending (not confirmed/paid)
    $stmt = $conn->prepare("DELETE FROM roombook WHERE id = ? AND stat != 'Confirm'");
    $stmt->bind_param("i", $id);
    $stmt->execute();
}

// Redirect back to payment management
header("Location: payment.php");
exit();
?>