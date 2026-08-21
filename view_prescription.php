<?php
include 'config.php';
include 'navbar.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'patient') {
    header("Location: login.php");
    exit();
}

$prescription_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$query = "SELECT p.pdf_path, a.patient_id 
          FROM prescriptions p 
          JOIN appointments a ON p.appointment_id = a.id 
          WHERE p.id='$prescription_id'";
$result = mysqli_query($conn, $query);
$prescription = mysqli_fetch_assoc($result);

if ($prescription && $prescription['patient_id'] == $_SESSION['user_id'] && file_exists($prescription['pdf_path'])) {
    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="prescription.pdf"');
    readfile($prescription['pdf_path']);
    exit();
} else {
    echo "<div class='container mt-5'><div class='alert alert-danger'>Prescription not found or access denied!</div></div>";
}
?>