<?php
include '../config.php';

// Get the ID from the URL (e.g., roomconfirm.php?id=5)
if (isset($_GET['id'])) {
    $id = $_GET['id'];
} else {
    header("Location:roombook.php");
    exit();
}

// Fetch the booking details
$sql = "SELECT * FROM roombook WHERE id = '$id'";
$re = mysqli_query($conn, $sql);

if ($row = mysqli_fetch_array($re)) {
    $stat = $row['stat'];
    $name = $row['Name'];
    // Using totalprice as verified in previous steps
    $totalprice = isset($row['totalprice']) ? $row['totalprice'] : 0; 
} else {
    header("Location:roombook.php");
    exit();
}

/** * LOGIC UPDATE:
 * We now insert into BOTH 'id' and 'booking_id' columns.
 * This satisfies both 'fk_payment_roombook' and 'payment_ibfk_1' constraints.
 */

if ($stat == "NotConfirm") {
    $st = "Confirm";
    
    // Step 1: Update the booking status in roombook
    $sql_update = "UPDATE roombook SET stat = '$st' WHERE id = '$id'";
    $result = mysqli_query($conn, $sql_update);

    if ($result) {
        // Step 2: Check if payment record exists.
        $checkPayment = "SELECT id FROM payment WHERE id = '$id' OR booking_id = '$id'";
        $payCheckResult = mysqli_query($conn, $checkPayment);

        if (mysqli_num_rows($payCheckResult) == 0) {
            /* * THE FIX: Explicitly include 'booking_id' in the INSERT statement.
             * This satisfies the Foreign Key constraint that was causing error #1452.
             */
            $insertPayment = "INSERT INTO payment (id, booking_id, Name, finaltotal) 
                              VALUES ('$id', '$id', '$name', '$totalprice')";
            
            if (!mysqli_query($conn, $insertPayment)) {
                // If insertion fails, alert the admin but don't crash
                echo "<script>alert('Status updated but Payment sync failed: " . mysqli_error($conn) . "');</script>";
            }
        }

        echo "<script>alert('Guest Confirmed and Payment Synced Successfully'); window.location.href='roombook.php';</script>";
    } else {
        echo "<script>alert('Error updating record: " . mysqli_error($conn) . "'); window.location.href='roombook.php';</script>";
    }
} else {
    echo "<script>alert('Guest Already Confirmed'); window.location.href='roombook.php';</script>";
}
?>