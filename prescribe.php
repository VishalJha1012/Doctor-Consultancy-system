<?php
include 'config.php';
include 'navbar.php';
require 'fpdf/fpdf.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'doctor') {
    header("Location: login.php");
    exit();
}

$appointment_id = isset($_GET['appointment_id']) ? (int)$_GET['appointment_id'] : 0;
$appt_query = "SELECT a.*, u.name AS patient_name, d.name AS doctor_name 
               FROM appointments a 
               JOIN users u ON a.patient_id = u.id 
               JOIN doctors d ON a.doctor_id = d.id 
               WHERE a.id='$appointment_id'";
$appt_result = mysqli_query($conn, $appt_query);
if (mysqli_num_rows($appt_result) == 0) {
    die("Invalid appointment!");
}
$appt = mysqli_fetch_assoc($appt_result);

if (isset($_POST['prescribe'])) {
    $medicine = mysqli_real_escape_string($conn, $_POST['medicine']);
    $instructions = mysqli_real_escape_string($conn, $_POST['instructions']);

    $query = "INSERT INTO prescriptions (appointment_id, medicine, instructions) 
              VALUES ('$appointment_id', '$medicine', '$instructions')";
    if (mysqli_query($conn, $query)) {
        $prescription_id = mysqli_insert_id($conn);

        // Optional: Generate and stream PDF for doctor preview (commented out for now)
        /*
        $pdf = new FPDF();
        $pdf->AddPage();
        $pdf->SetFont('Arial', 'B', 16);
        $pdf->Cell(0, 10, 'Prescription', 0, 1, 'C');
        $pdf->Ln(10);
        $pdf->SetFont('Arial', '', 12);
        $pdf->Cell(0, 10, "Patient: " . htmlspecialchars($appt['patient_name']), 0, 1);
        $pdf->Cell(0, 10, "Doctor: " . htmlspecialchars($appt['doctor_name']), 0, 1);
        $pdf->Cell(0, 10, "Date: " . date('Y-m-d'), 0, 1);
        $pdf->Ln(10);
        $pdf->Cell(0, 10, "Medicine: " . htmlspecialchars($medicine), 0, 1);
        $pdf->Cell(0, 10, "Instructions: " . htmlspecialchars($instructions), 0, 1);
        $pdf->Output('I', 'prescription_preview.pdf'); // 'I' for inline preview
        */

        // Update appointment status to Completed
        mysqli_query($conn, "UPDATE appointments SET status='Completed' WHERE id='$appointment_id'");

        $_SESSION['message'] = "Prescription saved! Patient can download it from history.";
        header("Location: doctor.php");
        exit();
    } else {
        echo "<div class='alert alert-danger mt-3'>Failed to save prescription!</div>";
    }
}
?>
<div class="container mt-5">
    <div class="card">
        <div class="card-body">
            <h2><i class="bi bi-prescription"></i> Write Prescription for <?php echo htmlspecialchars($appt['patient_name']); ?></h2>
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Medicine</label>
                    <input type="text" name="medicine" class="form-control" placeholder="e.g., Paracetamol" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Instructions</label>
                    <textarea name="instructions" class="form-control" placeholder="e.g., Take 1 tablet daily" required></textarea>
                </div>
                <button type="submit" name="prescribe" class="btn btn-primary"><i class="bi bi-save"></i> Save</button>
                <a href="doctor.php" class="btn btn-secondary"><i class="bi bi-x-circle"></i> Cancel</a>
            </form>
        </div>
    </div>
</div>