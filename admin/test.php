<?php
    session_start();
    include '../config.php';

    // Check database connection
    if ($conn) {
        echo "<h2 style='color: green;'>✓ Database Connection: SUCCESS</h2>";
        
        // Check if payment table exists
        $result = mysqli_query($conn, "SHOW TABLES LIKE 'payment'");
        if (mysqli_num_rows($result) > 0) {
            echo "<h2 style='color: green;'>✓ Payment Table: EXISTS</h2>";
            
            // Show table structure
            $structure = mysqli_query($conn, "DESCRIBE payment");
            echo "<h3>Payment Table Columns:</h3>";
            echo "<ul>";
            while ($row = mysqli_fetch_assoc($structure)) {
                echo "<li>" . htmlspecialchars($row['Field']) . " (" . htmlspecialchars($row['Type']) . ")</li>";
            }
            echo "</ul>";
        } else {
            echo "<h2 style='color: red;'>✗ Payment Table: NOT FOUND</h2>";
        }
    } else {
        echo "<h2 style='color: red;'>✗ Database Connection: FAILED</h2>";
        echo "<p>Error: " . mysqli_connect_error() . "</p>";
    }

    // Check if folders exist
    echo "<h3>Folder Check:</h3>";
    echo "<ul>";
    echo "<li>/admin/checkout - " . (is_dir('./checkout') ? "<span style='color:green;'>EXISTS</span>" : "<span style='color:red;'>MISSING</span>") . "</li>";
    echo "<li>/logs - " . (is_dir('../logs') ? "<span style='color:green;'>EXISTS</span>" : "<span style='color:red;'>MISSING</span>") . "</li>";
    echo "</ul>";

    // Check if files exist
    echo "<h3>File Check:</h3>";
    echo "<ul>";
    echo "<li>checkout.php - " . (file_exists('./checkout/checkout.php') ? "<span style='color:green;'>EXISTS</span>" : "<span style='color:red;'>MISSING</span>") . "</li>";
    echo "<li>payment_process.php - " . (file_exists('./checkout/payment_process.php') ? "<span style='color:green;'>EXISTS</span>" : "<span style='color:red;'>MISSING</span>") . "</li>";
    echo "<li>payment_confirmation.php - " . (file_exists('./checkout/payment_confirmation.php') ? "<span style='color:green;'>EXISTS</span>" : "<span style='color:red;'>MISSING</span>") . "</li>";
    echo "<li>payment_gateway.php - " . (file_exists('./checkout/payment_gateway.php') ? "<span style='color:green;'>EXISTS</span>" : "<span style='color:red;'>MISSING</span>") . "</li>";
    echo "<li>checkout.css - " . (file_exists('./checkout/checkout.css') ? "<span style='color:green;'>EXISTS</span>" : "<span style='color:red;'>MISSING</span>") . "</li>";
    echo "</ul>";
?>