<?php
// Database configuration
$host = "localhost";   // XAMPP default
$user = "root";        // XAMPP default MySQL user
$pass = "";            // XAMPP default has no password
$dbname = "justcars_db"; // Change to your database name

// Create connection
$conn = new mysqli($host, $user, $pass, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
