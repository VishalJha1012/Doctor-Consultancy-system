<?php
include 'config.php';
include 'navbar.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}

if (isset($_POST['add_doctor'])) {
    $name = trim(mysqli_real_escape_string($conn, $_POST['name']));
    $email = trim(mysqli_real_escape_string($conn, $_POST['email']));
    $password = trim($_POST['password']);
    $specialty = trim(mysqli_real_escape_string($conn, $_POST['specialty']));
    $errors = [];
    if (empty($name) || !preg_match("/^[a-zA-Z ]{2,50}$/", $name)) {
        $errors[] = "Name must be 2-50 letters only!";
    }
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Valid email is required!";
    }
    if (empty($password) || strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters!";
    }
    if (empty($specialty) || !preg_match("/^[a-zA-Z ]{2,50}$/", $specialty)) {
        $errors[] = "Specialty must be 2-50 letters only!";
    }
    if (empty($errors) && mysqli_num_rows(mysqli_query($conn, "SELECT * FROM users WHERE email='$email'")) == 0) {
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        mysqli_query($conn, "INSERT INTO users (name, email, password, role) VALUES ('$name', '$email', '$password_hash', 'doctor')");
        $user_id = mysqli_insert_id($conn);
        mysqli_query($conn, "INSERT INTO doctors (user_id, name, specialty) VALUES ('$user_id', '$name', '$specialty')");
        $_SESSION['message'] = "Doctor added!";
    } elseif (empty($errors)) {
        $errors[] = "Email already exists!";
    }
    if (!empty($errors)) {
        $_SESSION['message'] = implode("<br>", $errors);
    }
    header("Location: admin.php");
    exit();
}

if (isset($_GET['approve'])) {
    $doctor_id = (int)$_GET['approve'];
    mysqli_query($conn, "UPDATE doctors SET approved='approved' WHERE id='$doctor_id'");
    $_SESSION['message'] = "Doctor approved!";
    header("Location: admin.php");
    exit();
}

if (isset($_GET['reject'])) {
    $doctor_id = (int)$_GET['reject'];
    $user_id = mysqli_fetch_assoc(mysqli_query($conn, "SELECT user_id FROM doctors WHERE id='$doctor_id'"))['user_id'];
    mysqli_query($conn, "DELETE FROM doctors WHERE id='$doctor_id'");
    mysqli_query($conn, "DELETE FROM users WHERE id='$user_id'");
    $_SESSION['message'] = "Doctor rejected!";
    header("Location: admin.php");
    exit();
}

// User-Doctor Consultation Report
$user_report = [];
$result = mysqli_query($conn, "SELECT u.name AS patient_name, COUNT(DISTINCT a.doctor_id) AS doctor_count, 
                              GROUP_CONCAT(DISTINCT d.name SEPARATOR ', ') AS doctor_names, 
                              COUNT(a.id) AS consult_count 
                              FROM users u 
                              LEFT JOIN appointments a ON u.id = a.patient_id 
                              LEFT JOIN doctors d ON a.doctor_id = d.id 
                              WHERE u.role = 'patient' 
                              GROUP BY u.id, u.name");
while ($row = mysqli_fetch_assoc($result)) {
    $user_report[] = $row;
}

// Doctor Time-Based Report
$doctor_report = [];
$result = mysqli_query($conn, "SELECT d.name AS doctor_name, 
                              COUNT(CASE WHEN DATE(a.date) = CURDATE() THEN 1 END) AS today,
                              COUNT(CASE WHEN DATE(a.date) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) THEN 1 END) AS last_week,
                              COUNT(CASE WHEN DATE(a.date) >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) THEN 1 END) AS last_month
                              FROM doctors d 
                              LEFT JOIN appointments a ON d.id = a.doctor_id 
                              WHERE d.approved = 'approved' 
                              GROUP BY d.id, d.name");
while ($row = mysqli_fetch_assoc($result)) {
    $doctor_report[] = $row;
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
                    <h3><i class="bi bi-bar-chart"></i> Reports</h3>
                    <p><strong>Patients:</strong> <?php echo mysqli_num_rows(mysqli_query($conn, "SELECT * FROM users WHERE role='patient'")); ?></p>
                    <p><strong>Doctors:</strong> <?php echo mysqli_num_rows(mysqli_query($conn, "SELECT * FROM doctors WHERE approved='approved'")); ?></p>
                    <p><strong>Appointments:</strong> <?php echo mysqli_num_rows(mysqli_query($conn, "SELECT * FROM appointments")); ?></p>
                </div>
            </div>
            <div class="card mt-4">
                <div class="card-body">
                    <h3><i class="bi bi-person-plus"></i> Add Doctor</h3>
                    <form method="POST" novalidate>
                        <div class="mb-3">
                            <label class="form-label">Name</label>
                            <input type="text" name="name" class="form-control" pattern="[a-zA-Z ]{2,50}" title="2-50 letters only" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" name="password" class="form-control" minlength="6" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Specialty</label>
                            <input type="text" name="specialty" class="form-control" pattern="[a-zA-Z ]{2,50}" title="2-50 letters only" required>
                        </div>
                        <button type="submit" name="add_doctor" class="btn btn-primary"><i class="bi bi-plus-circle"></i> Add</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-md-8">
            <div class="card">
                <div class="card-body">
                    <h2><i class="bi bi-gear"></i> Doctor Approvals</h2>
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Specialty</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $query = "SELECT * FROM doctors";
                            $result = mysqli_query($conn, $query);
                            if (mysqli_num_rows($result) > 0) {
                                while ($doctor = mysqli_fetch_assoc($result)) {
                                    echo "<tr>";
                                    echo "<td>" . htmlspecialchars($doctor['name']) . "</td>";
                                    echo "<td>" . htmlspecialchars($doctor['specialty']) . "</td>";
                                    echo "<td>" . htmlspecialchars($doctor['approved']) . "</td>";
                                    echo "<td>";
                                    if ($doctor['approved'] == 'pending') {
                                        echo "<a href='admin.php?approve={$doctor['id']}' class='btn btn-success btn-sm'><i class='bi bi-check-circle'></i> Approve</a> ";
                                        echo "<a href='admin.php?reject={$doctor['id']}' class='btn btn-danger btn-sm'><i class='bi bi-x-circle'></i> Reject</a>";
                                    }
                                    echo "</td>";
                                    echo "</tr>";
                                }
                            } else {
                                echo "<tr><td colspan='4' class='text-center'>No doctors pending.</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card mt-4">
                <div class="card-body">
                    <h3><i class="bi bi-file-text"></i> User Consultation Report</h3>
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Patient</th>
                                <th>Doctors Consulted</th>
                                <th>Count</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($user_report as $report) { ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($report['patient_name']); ?></td>
                                    <td><?php echo htmlspecialchars($report['doctor_names'] ?: 'None'); ?></td>
                                    <td><?php echo htmlspecialchars($report['consult_count'] ?: 0); ?></td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card mt-4">
                <div class="card-body">
                    <h3><i class="bi bi-clock"></i> Doctor Time-Based Report</h3>
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Doctor</th>
                                <th>Today</th>
                                <th>Last Week</th>
                                <th>Last Month</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($doctor_report as $report) { ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($report['doctor_name']); ?></td>
                                    <td><?php echo htmlspecialchars($report['today'] ?: 0); ?></td>
                                    <td><?php echo htmlspecialchars($report['last_week'] ?: 0); ?></td>
                                    <td><?php echo htmlspecialchars($report['last_month'] ?: 0); ?></td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>