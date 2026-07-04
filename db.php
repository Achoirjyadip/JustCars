<?php
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "justcars";

$conn = mysqli_connect($host, $user, $pass, $dbname);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}
echo "Database connected successfully!";
?>
