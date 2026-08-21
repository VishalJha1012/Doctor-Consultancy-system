<?php
include 'navbar.php';
?>
<div class="container-fluid mt-5">
    <div class="hero-section">
        <h1>Online Doctor Consultation</h1>
        <p class="lead">Your Health, Our Priority – Connect with Doctors Anytime!</p>
        <?php if (!isset($_SESSION['user_id'])) { ?>
            <a href="login.php" class="btn btn-primary m-2">Login</a>
            <a href="signup.php" class="btn btn-success m-2">Sign Up</a>
        <?php } else { ?>
            <p class="mb-3">Welcome, <?php echo htmlspecialchars($_SESSION['name']); ?>!</p>
            <a href="<?php echo $_SESSION['role'] == 'patient' ? 'patient.php' : ($_SESSION['role'] == 'doctor' ? 'doctor.php' : 'admin.php'); ?>" class="btn btn-info">Go to Dashboard</a>
        <?php } ?>
    </div>
    <div class="container">
        <h2 class="text-center mb-4">Why Choose Us?</h2>
        <div class="row">
            <div class="col-md-4">
                <div class="card feature-card">
                    <img src="img/1.jpg" alt="Expert Doctors">
                    <h4>Expert Doctors</h4>
                    <p>Consult with certified professionals from various specialties.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card feature-card">
                    <img src="img/2.jpg" alt="Easy Booking">
                    <h4>Easy Booking</h4>
                    <p>Schedule appointments with just a few clicks.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card feature-card">
                    <img src="https://images.unsplash.com/photo-1576091160399-112ba8d25d1d?auto=format&fit=crop&w=300&q=80" alt="Secure & Private">
                    <h4>Secure & Private</h4>
                    <p>Your data is safe with us, always.</p>
                </div>
            </div>
        </div>
    </div>
</div>