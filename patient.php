<?php
include 'config.php';
include 'navbar.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'patient') {
    header("Location: login.php");
    exit();
}

if (isset($_POST['update_profile'])) {
    $name = trim(mysqli_real_escape_string($conn, $_POST['name']));
    $phone = trim(mysqli_real_escape_string($conn, $_POST['phone']));
    $errors = [];
    if (empty($name) || !preg_match("/^[a-zA-Z ]{2,50}$/", $name)) {
        $errors[] = "Name must be 2-50 letters only!";
    }
    if (empty($phone) || !preg_match("/^[0-9]{10}$/", $phone)) {
        $errors[] = "Phone must be exactly 10 digits!";
    }
    if (empty($errors)) {
        $user_id = $_SESSION['user_id'];
        mysqli_query($conn, "UPDATE users SET name='$name', phone='$phone' WHERE id='$user_id'");
        $_SESSION['name'] = $name;
        $_SESSION['message'] = "Profile updated!";
        header("Location: patient.php");
        exit();
    }
}

if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    unset($_SESSION['message']);
}

$user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id='{$_SESSION['user_id']}'"));
?>
<div class="container mt-5">
    <?php if (isset($message)) { ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
    <?php } elseif (!empty($errors)) { ?>
        <?php foreach ($errors as $error) { echo "<div class='alert alert-danger'>$error</div>"; } ?>
    <?php } ?>
    <div class="row">
        <div class="col-md-4">
            <div class="card">
                <div class="card-body">
                    <h3><i class="bi bi-person-circle"></i> Profile</h3>
                    <form method="POST" novalidate>
                        <div class="mb-3">
                            <label class="form-label">Name</label>
                            <input type="text" name="name" class="form-control" pattern="[a-zA-Z ]{2,50}" title="2-50 letters only" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Phone</label>
                            <input type="tel" name="phone" class="form-control" pattern="[0-9]{10}" title="10 digits only" value="<?php echo htmlspecialchars($user['phone']); ?>" required>
                        </div>
                        <button type="submit" name="update_profile" class="btn btn-primary"><i class="bi bi-save"></i> Update</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-md-8">
            <div class="card">
                <div class="card-body">
                    <h2><i class="bi bi-speedometer2"></i> Dashboard</h2>
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="card feature-card">
                                <h4>Upcoming</h4>
                                <p><?php echo mysqli_num_rows(mysqli_query($conn, "SELECT * FROM appointments WHERE patient_id='{$_SESSION['user_id']}' AND status='Pending'")); ?></p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card feature-card">
                                <h4>Completed</h4>
                                <p><?php echo mysqli_num_rows(mysqli_query($conn, "SELECT * FROM appointments WHERE patient_id='{$_SESSION['user_id']}' AND status='Completed'")); ?></p>
                            </div>
                        </div>
                    </div>
                    <h3>Available Doctors</h3>
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Specialty</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $query = "SELECT * FROM doctors WHERE approved='approved'";
                            $result = mysqli_query($conn, $query);
                            if (mysqli_num_rows($result) > 0) {
                                while ($doctor = mysqli_fetch_assoc($result)) {
                                    echo "<tr>";
                                    echo "<td>" . htmlspecialchars($doctor['name']) . "</td>";
                                    echo "<td>" . htmlspecialchars($doctor['specialty']) . "</td>";
                                    echo "<td><a href='book.php?doctor_id={$doctor['id']}' class='btn btn-success'><i class='bi bi-calendar-check'></i> Book</a></td>";
                                    echo "</tr>";
                                }
                            } else {
                                echo "<tr><td colspan='3' class='text-center'>No approved doctors available.</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                    <a href="history.php" class="btn btn-info"><i class="bi bi-clock-history"></i> View History</a>
                </div>
            </div>
        </div>
    </div>
</div>