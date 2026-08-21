<?php
include 'config.php';
include 'navbar.php';
require 'phpmailer/src/PHPMailer.php';
require 'phpmailer/src/SMTP.php';
require 'phpmailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'patient') {
    header("Location: login.php");
    exit();
}

$doctor_id = isset($_GET['doctor_id']) ? (int)$_GET['doctor_id'] : 0;
$patient_id = $_SESSION['user_id'];

$doctor_query = "SELECT * FROM doctors WHERE id='$doctor_id'";
$doctor_result = mysqli_query($conn, $doctor_query);
if (mysqli_num_rows($doctor_result) == 0) {
    die("Invalid doctor selected!");
}
$doctor = mysqli_fetch_assoc($doctor_result);

if (isset($_POST['book'])) {
    $date = mysqli_real_escape_string($conn, $_POST['date']);

    if (empty($date) || !preg_match("/^\d{4}-\d{2}-\d{2}$/", $date)) {
        echo "<div class='alert alert-danger mt-3'>Please enter a valid date (YYYY-MM-DD).</div>";
    } else {
        $query = "INSERT INTO appointments (patient_id, doctor_id, date, status) 
                  VALUES ('$patient_id', '$doctor_id', '$date', 'Pending')";
        if (mysqli_query($conn, $query)) {
            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com';
                $mail->SMTPAuth = true;
                $mail->Username = 'doctorconsultancy71@gmail.com'; // Replace with your Gmail
                $mail->Password = 'yhgd twuv sbty txdf';   // Replace with your App Password
                $mail->SMTPSecure = 'tls';
                $mail->Port = 587;

                $patient_query = "SELECT name, email FROM users WHERE id='$patient_id'";
                $patient = mysqli_fetch_assoc(mysqli_query($conn, $patient_query));

                $mail->setFrom('doctorconsultancy71@gmail.com', 'Doctor Consultation');
                $mail->addAddress($patient['email'], $patient['name']);
                $mail->Subject = 'Appointment Confirmation';
                $mail->Body = "Dear {$patient['name']},\nYour appointment with {$doctor['name']} ({$doctor['specialty']}) on $date is confirmed!\nThank you for booking.";
                $mail->send();

                $_SESSION['message'] = "Appointment booked! Confirmation email sent.";
                header("Location: patient.php");
                exit();
            } catch (Exception $e) {
                echo "<div class='alert alert-danger mt-3'>Appointment booked, but email failed: {$mail->ErrorInfo}</div>";
            }
        } else {
            echo "<div class='alert alert-danger mt-3'>Booking failed!</div>";
        }
    }
}
?>
<div class="container mt-5">
    <div class="card">
        <div class="card-body">
            <h2><i class="bi bi-calendar-check"></i> Book Appointment with <?php echo htmlspecialchars($doctor['name']); ?></h2>
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Appointment Date (YYYY-MM-DD)</label>
                    <input type="text" name="date" class="form-control" placeholder="e.g., 2025-04-15" required>
                </div>
                <button type="submit" name="book" class="btn btn-primary"><i class="bi bi-check-circle"></i> Book</button>
                <a href="patient.php" class="btn btn-secondary"><i class="bi bi-x-circle"></i> Cancel</a>
            </form>
        </div>
    </div>
</div>