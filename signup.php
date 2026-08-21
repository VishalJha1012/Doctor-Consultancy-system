<?php
include 'config.php';
include 'navbar.php';

if (isset($_POST['signup'])) {
    $name = trim(mysqli_real_escape_string($conn, $_POST['name']));
    $email = trim(mysqli_real_escape_string($conn, $_POST['email']));
    $password = trim($_POST['password']);
    $phone = trim(mysqli_real_escape_string($conn, $_POST['phone']));
    $role = 'patient';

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
    if (empty($phone) || !preg_match("/^[0-9]{10}$/", $phone)) {
        $errors[] = "Phone must be exactly 10 digits!";
    }

    if (empty($errors)) {
        $check_query = "SELECT * FROM users WHERE email='$email'";
        if (mysqli_num_rows(mysqli_query($conn, $check_query)) > 0) {
            $errors[] = "Email already exists!";
        } else {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $query = "INSERT INTO users (name, email, password, phone, role) VALUES ('$name', '$email', '$password_hash', '$phone', '$role')";
            if (mysqli_query($conn, $query)) {
                echo "<div class='alert alert-success mt-3'>Registration successful! <a href='login.php'>Login here</a>.</div>";
            } else {
                $errors[] = "Registration failed!";
            }
        }
    }
    if (!empty($errors)) {
        foreach ($errors as $error) {
            echo "<div class='alert alert-danger mt-3'>$error</div>";
        }
    }
}
?>
<div class="container mt-5">
    <div class="card">
        <div class="card-body">
            <h2><i class="bi bi-person-plus"></i> Sign Up as Patient</h2>
            <form method="POST" novalidate>
                <div class="mb-3">
                    <label class="form-label">Name</label>
                    <input type="text" name="name" class="form-control" pattern="[a-zA-Z ]{2,50}" title="2-50 letters only" value="<?php echo htmlspecialchars($name ?? ''); ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($email ?? ''); ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" minlength="6" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Phone</label>
                    <input type="tel" name="phone" class="form-control" pattern="[0-9]{10}" title="10 digits only" value="<?php echo htmlspecialchars($phone ?? ''); ?>" required>
                </div>
                <button type="submit" name="signup" class="btn btn-primary"><i class="bi bi-check-circle"></i> Sign Up</button>
            </form>
            <p class="mt-3">Already have an account? <a href="login.php">Login here</a>.</p>
            <p class="mt-3">Are you a doctor? Contact admin to register.</p>
        </div>
    </div>
</div>