<?php
include 'config.php';
include 'navbar.php';

if (isset($_POST['login'])) {
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];
    $role = $_POST['role']; // Get selected role from dropdown

    $query = "SELECT * FROM users WHERE email='$email'";
    $result = mysqli_query($conn, $query);
    $user = mysqli_fetch_assoc($result);

    if ($user && password_verify($password, $user['password']) && $user['role'] == $role) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['name'] = $user['name'];
        header("Location: " . ($user['role'] == 'patient' ? 'patient.php' : ($user['role'] == 'doctor' ? 'doctor.php' : 'admin.php')));
        exit();
    } else {
        echo "<div class='alert alert-danger mt-3'>Invalid email, password, or role!</div>";
    }
}
?>
<div class="container mt-5">
    <div class="card">
        <div class="card-body">
            <h2><i class="bi bi-box-arrow-in-right"></i> Login</h2>
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Login As</label>
                    <select name="role" class="form-select" required>
                        <option value="" disabled selected>Select your role</option>
                        <option value="patient">Patient</option>
                        <option value="doctor">Doctor</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <button type="submit" name="login" class="btn btn-primary"><i class="bi bi-box-arrow-in-right"></i> Login</button>
            </form>
            <p class="mt-3">Don't have an account? <a href="signup.php">Sign up here</a>.</p>
        </div>
    </div>
</div>