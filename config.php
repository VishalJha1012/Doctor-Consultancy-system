<?php
$host = "localhost";
$user = "root";
$pass = ""; // Default XAMPP password is empty
$db = "doctor_db";

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}
?>