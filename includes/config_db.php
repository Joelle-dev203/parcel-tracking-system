<?php
// config/db.php

$host = "localhost";
$user = "root";     // Change to your database username
$pass = "root";         // Change to your database password
$dbname = "parcel_tracking_sys";

$conn = new mysqli($host, $user, $pass, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}
?>