<?php
include '../config.php';
session_start();

if (!isset($_SESSION['usermail'])) {
    header("Location: ../index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // ── Read form fields (exact names from reservation.php) ───────────
    $Name     = trim($_POST['Name']     ?? 'Guest');
    $Email    = trim($_POST['Email']    ?? $_SESSION['usermail']);
    $Country  = trim($_POST['Country']  ?? '');
    $Phone    = trim($_POST['Phone']    ?? '');
    $RoomType = trim($_POST['RoomType'] ?? 'Standard Room');
    $Meal     = trim($_POST['Meal']     ?? '');
    $Bed      = trim($_POST['Bed']      ?? '');
    $cin      = trim($_POST['cin']      ?? '');
    $cout     = trim($_POST['cout']     ?? '');
    $NoofRoom = 1;

    // ── Calculate nights ──────────────────────────────────────────────
    $nodays = 1;
    if (!empty($cin) && !empty($cout)) {
        $d1   = new DateTime($cin);
        $d2   = new DateTime($cout);
        $diff = $d1->diff($d2)->days;
        $nodays = ($diff > 0) ? $diff : 1;
    }

    // ── Room price per night ──────────────────────────────────────────
    $room_prices = [
        'Superior Room' => 3500,
        'Deluxe Room'   => 4500,
        'Single Room'   => 2500,
        'Guest House'   => 6000,
    ];
    $price_per_night = $room_prices[$RoomType] ?? 2500;

    // ── Meal price per night ──────────────────────────────────────────
    $meal_prices = [
        'Room only'   => 0,
        'Breakfast'   => 500,
        'Half Board'  => 1200,
        'Full Board'  => 2000,
    ];
    $meal_cost = ($meal_prices[$Meal] ?? 0) * $nodays;

    $roomtotal  = $price_per_night * $nodays;
    $mealtotal  = $meal_cost;
    $totalprice = $roomtotal + $mealtotal;
    $amount_paid = $totalprice;

    // ── Insert using exact column names from roombook table ───────────
    $sql = "INSERT INTO roombook 
                (Name, Email, Country, Phone, RoomType, Bed, Meal, NoofRoom, cin, cout, nodays, roomtotal, mealtotal, totalprice, amount_paid, stat) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Not Confirm')";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        die("Prepare failed: " . $conn->error);
    }

    $stmt->bind_param(
        "ssssssssssiiddd",
        $Name,
        $Email,
        $Country,
        $Phone,
        $RoomType,
        $Bed,
        $Meal,
        $NoofRoom,
        $cin,
        $cout,
        $nodays,
        $roomtotal,
        $mealtotal,
        $totalprice,
        $amount_paid
    );

    if ($stmt->execute()) {
        $booking_id = $conn->insert_id;
        header("Location: checkout.php?booking_id=" . $booking_id);
        exit();
    } else {
        die("Booking failed: " . $stmt->error);
    }
}
?>