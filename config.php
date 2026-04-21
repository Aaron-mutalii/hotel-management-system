<?php
// ── Database Configuration ────────────────────────────────────────────────────
$server   = "localhost";
$username = "blueharunahotel_user";
$password = "password";
$database = "blueharunahotel";

// FIX 1: Removed mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT)
// That setting throws fatal exceptions on every query warning, which crashes
// all procedural mysqli_query() calls across the project.

// FIX 2: Switched from OOP (new mysqli()) to procedural mysqli_connect()
// because every file in this project uses procedural style:
// mysqli_query($conn,...), mysqli_real_escape_string($conn,...), etc.
// Mixing OOP connection with procedural calls causes type errors in PHP 8.

$conn = mysqli_connect($server, $username, $password, $database);

// Check connection
if (!$conn) {
    die("<div style='font-family:sans-serif;padding:20px;color:#721c24;
                    background-color:#f8d7da;border:1px solid #f5c6cb;border-radius:5px;'>
            <strong style='font-size:1.1rem;'>Database Connection Error</strong><br>
            <p style='margin-top:10px;'>
                Please ensure your XAMPP MySQL service is running and the database
                <strong>" . htmlspecialchars($database) . "</strong> exists.
            </p>
            <small>Technical Details: " . htmlspecialchars(mysqli_connect_error()) . "</small>
         </div>");
}

// Set charset to UTF-8
mysqli_set_charset($conn, "utf8mb4");
?>