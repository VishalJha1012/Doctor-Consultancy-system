<?php
// Start output buffering for the entire page
ob_start();

// Include files with buffering to capture any output
ob_start();
include 'config.php';
ob_end_clean(); // Discard any output from config.php

ob_start();
include 'navbar.php';
$navbar_content = ob_get_clean(); // Capture navbar output without sending it yet

require 'fpdf/fpdf.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'patient') {
    header("Location: login.php");
    exit();
}

if (isset($_GET['cancel'])) {
    $appt_id = (int)$_GET['cancel'];
    mysqli_query($conn, "DELETE FROM appointments WHERE id='$appt_id' AND patient_id='{$_SESSION['user_id']}' AND status='Pending'");
    $_SESSION['message'] = "Appointment cancelled!";
    header("Location: history.php");
    exit();
}

if (isset($_GET['download'])) {
    $prescription_id = (int)$_GET['download'];
    $prescription = mysqli_fetch_assoc(mysqli_query($conn, "SELECT p.*, a.date, u.name AS patient_name, d.name AS doctor_name 
                                                            FROM prescriptions p 
                                                            JOIN appointments a ON p.appointment_id = a.id 
                                                            JOIN users u ON a.patient_id = u.id 
                                                            JOIN doctors d ON a.doctor_id = d.id 
                                                            WHERE p.id='$prescription_id' AND a.patient_id='{$_SESSION['user_id']}'"));
    if ($prescription) {
        $pdf = new FPDF();
        $pdf->AddPage();
        $pdf->SetFont('Arial', 'B', 16);
        $pdf->Cell(0, 10, 'Prescription', 0, 1, 'C');
        $pdf->Ln(10);
        $pdf->SetFont('Arial', '', 12);
        $pdf->Cell(0, 10, "Patient: " . preg_replace('/[^A-Za-z0-9\s]/', '', $prescription['patient_name']), 0, 1);
        $pdf->Cell(0, 10, "Doctor: " . preg_replace('/[^A-Za-z0-9\s]/', '', $prescription['doctor_name']), 0, 1);
        $pdf->Cell(0, 10, "Date: " . preg_replace('/[^0-9-\s]/', '', $prescription['date']), 0, 1);
        $pdf->Ln(10);
        $pdf->Cell(0, 10, "Medicine: " . preg_replace('/[^A-Za-z0-9\s]/', '', $prescription['medicine']), 0, 1);
        $pdf->Cell(0, 10, "Instructions: " . preg_replace('/[^A-Za-z0-9\s]/', '', $prescription['instructions']), 0, 1);

        // Stream the PDF
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="prescription_' . $prescription_id . '.pdf"');
        header('Cache-Control: no-cache, no-store, must-revalidate');
        header('Pragma: no-cache');
        header('Expires: 0');
        $pdf->Output('D', 'prescription_' . $prescription_id . '.pdf');
        exit();
    } else {
        $_SESSION['message'] = "Invalid prescription!";
    }
}

$message = isset($_SESSION['message']) ? $_SESSION['message'] : '';
unset($_SESSION['message']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Appointment History</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php echo $navbar_content; ?>
    <div class="container mt-5">
        <?php if (!empty($message)) { ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
        <?php } ?>
        <div class="card">
            <div class="card-body">
                <h2><i class="bi bi-clock-history"></i> Appointment History</h2>
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>Doctor</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Prescription</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $patient_id = $_SESSION['user_id'];
                        $query = "SELECT a.*, d.name AS doctor_name, p.id AS prescription_id 
                                  FROM appointments a 
                                  JOIN doctors d ON a.doctor_id = d.id 
                                  LEFT JOIN prescriptions p ON a.id = p.appointment_id 
                                  WHERE a.patient_id='$patient_id'";
                        $result = mysqli_query($conn, $query);
                        if (mysqli_num_rows($result) > 0) {
                            while ($appt = mysqli_fetch_assoc($result)) {
                                echo "<tr>";
                                echo "<td>" . htmlspecialchars($appt['doctor_name']) . "</td>";
                                echo "<td>" . htmlspecialchars($appt['date']) . "</td>";
                                echo "<td>" . htmlspecialchars($appt['status']) . "</td>";
                                echo "<td>";
                                if ($appt['prescription_id'] && $appt['status'] == 'Completed') {
                                    echo "<a href='history.php?download={$appt['prescription_id']}' class='btn btn-info btn-sm'><i class='bi bi-download'></i> Download</a>";
                                } else {
                                    echo "None";
                                }
                                echo "</td>";
                                echo "<td>";
                                if ($appt['status'] == 'Pending') {
                                    echo "<a href='history.php?cancel={$appt['id']}' class='btn btn-danger btn-sm' onclick='return confirm(\"Cancel this appointment?\")'><i class='bi bi-x-circle'></i> Cancel</a>";
                                }
                                echo "</td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='5' class='text-center'>No appointments found.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
                <a href="patient.php" class="btn btn-primary"><i class="bi bi-arrow-left"></i> Back to Dashboard</a>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php ob_end_flush(); // Flush the output buffer ?>