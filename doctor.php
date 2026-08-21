<?php
include 'config.php';
include 'navbar.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'doctor') {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$doctor = mysqli_fetch_assoc(mysqli_query($conn, "SELECT id FROM doctors WHERE user_id='$user_id'"));
$doctor_id = $doctor['id'];

if (isset($_GET['approve'])) {
    $appt_id = (int)$_GET['approve'];
    mysqli_query($conn, "UPDATE appointments SET status='Approved' WHERE id='$appt_id' AND doctor_id='$doctor_id'");
    $_SESSION['message'] = "Appointment approved!";
    header("Location: doctor.php");
    exit();
}

if (isset($_GET['reject'])) {
    $appt_id = (int)$_GET['reject'];
    mysqli_query($conn, "UPDATE appointments SET status='Rejected' WHERE id='$appt_id' AND doctor_id='$doctor_id'");
    $_SESSION['message'] = "Appointment rejected!";
    header("Location: doctor.php");
    exit();
}
?>
<div class="container mt-5">
    <?php if (isset($_SESSION['message'])) { ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['message']); unset($_SESSION['message']); ?></div>
    <?php } ?>
    <div class="row">
        <div class="col-md-4">
            <div class="card">
                <div class="card-body">
                    <h3><i class="bi bi-bar-chart"></i> Stats</h3>
                    <p><strong>Pending:</strong> <?php echo mysqli_num_rows(mysqli_query($conn, "SELECT * FROM appointments WHERE doctor_id='$doctor_id' AND status='Pending'")); ?></p>
                    <p><strong>Completed:</strong> <?php echo mysqli_num_rows(mysqli_query($conn, "SELECT * FROM appointments WHERE doctor_id='$doctor_id' AND status='Completed'")); ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-8">
            <div class="card">
                <div class="card-body">
                    <h2><i class="bi bi-speedometer2"></i> Dashboard</h2>
                    <h3>Appointments</h3>
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Patient</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $query = "SELECT a.*, u.name AS patient_name FROM appointments a JOIN users u ON a.patient_id = u.id WHERE a.doctor_id='$doctor_id'";
                            $result = mysqli_query($conn, $query);
                            if (mysqli_num_rows($result) > 0) {
                                while ($appt = mysqli_fetch_assoc($result)) {
                                    echo "<tr>";
                                    echo "<td>" . htmlspecialchars($appt['patient_name']) . "</td>";
                                    echo "<td>" . htmlspecialchars($appt['date']) . "</td>";
                                    echo "<td>" . htmlspecialchars($appt['status']) . "</td>";
                                    echo "<td>";
                                    if ($appt['status'] == 'Pending') {
                                        echo "<a href='doctor.php?approve={$appt['id']}' class='btn btn-success btn-sm'><i class='bi bi-check-circle'></i> Approve</a> ";
                                        echo "<a href='doctor.php?reject={$appt['id']}' class='btn btn-danger btn-sm'><i class='bi bi-x-circle'></i> Reject</a>";
                                    }
                                    if ($appt['status'] == 'Approved') {
                                        echo "<a href='prescribe.php?appointment_id={$appt['id']}' class='btn btn-primary btn-sm'><i class='bi bi-prescription'></i> Prescribe</a>";
                                    }
                                    echo "</td>";
                                    echo "</tr>";
                                }
                            } else {
                                echo "<tr><td colspan='4' class='text-center'>No appointments.</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>