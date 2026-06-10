<?php
require_once '../config/db.php';
if (isLoggedIn()) redirect('../index.php');

$error = ''; $success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name               = clean($conn, $_POST['full_name']);
    $email              = clean($conn, $_POST['email']);
    $phone              = clean($conn, $_POST['phone']);
    $citizenship_number = clean($conn, $_POST['citizenship_number']);
    $license_number     = clean($conn, $_POST['license_number']);
    $license_expiry     = clean($conn, $_POST['license_expiry']);
    $password           = md5($_POST['password']);

    // Check if email or citizenship exists
    $check = $conn->query("SELECT id FROM users WHERE email='$email' OR citizenship_number='$citizenship_number'");
    if ($check->num_rows > 0) {
        $error = 'Email or Citizenship Number already registered.';
    } else {
        // Create uploads directory if not exists
        $upload_dir = '../uploads/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        // Handle citizenship upload
        $citizenship_photo = '';
        if (isset($_FILES['citizenship_photo']) && $_FILES['citizenship_photo']['error'] === UPLOAD_ERR_OK) {
            $filename = uniqid() . '_' . basename($_FILES['citizenship_photo']['name']);
            if (move_uploaded_file($_FILES['citizenship_photo']['tmp_name'], $upload_dir . $filename)) {
                $citizenship_photo = 'uploads/' . $filename;
            }
        }

        // Handle license upload
        $license_photo = '';
        if (isset($_FILES['license_photo']) && $_FILES['license_photo']['error'] === UPLOAD_ERR_OK) {
            $filename = uniqid() . '_' . basename($_FILES['license_photo']['name']);
            if (move_uploaded_file($_FILES['license_photo']['tmp_name'], $upload_dir . $filename)) {
                $license_photo = 'uploads/' . $filename;
            }
        }

        // Insert
        $q = "INSERT INTO users (full_name, email, phone, citizenship_number, citizenship_photo, driving_license_number, driving_license_photo, license_expiry, password, role, is_verified, merit_points, demerit_points)
              VALUES ('$name', '$email', '$phone', '$citizenship_number', '$citizenship_photo', '$license_number', '$license_photo', " . ($license_expiry ? "'$license_expiry'" : "NULL") . ", '$password', 'citizen', 0, 0, 0)";
        
        if ($conn->query($q)) {
            $success = 'Account created successfully! You can now login.';
        } else {
            $error = 'Registration failed: ' . $conn->error;
        }
    }
}
require_once '../includes/header.php';
?>
<div class="container" style="max-width:600px;">
    <div class="card card-border-cyan" style="margin-top:40px;">
        <div style="text-align:center;margin-bottom:28px;">
            <div style="font-size:2.5rem;">👤</div>
            <h2 style="font-family:'Rajdhani',sans-serif;font-size:1.8rem;">Create Account</h2>
            <p style="color:var(--muted);font-size:0.9rem;">Join SadakSewa to report violations and earn merit points</p>
        </div>

        <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert-success"><?= $success ?> <a href="login.php" style="color:var(--green)">Login →</a></div><?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="full_name" placeholder="Ram Sharma" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" placeholder="you@gmail.com" required>
                </div>
                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="text" name="phone" placeholder="98XXXXXXXX" required>
                </div>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="Minimum 6 characters" minlength="6" required>
            </div>
            
            <div style="margin: 24px 0 16px; border-bottom: 1px solid var(--border); padding-bottom: 8px; color: var(--cyan); font-family: 'Rajdhani', sans-serif; font-size: 1.1rem; font-weight: 700;">
                🪪 Documents Verification
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Citizenship Number</label>
                    <input type="text" name="citizenship_number" placeholder="12-34-56" required>
                </div>
                <div class="form-group">
                    <label>Citizenship Document (Photo/PDF)</label>
                    <input type="file" name="citizenship_photo" required style="padding-top: 8px; height: auto;">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Driving License Number</label>
                    <input type="text" name="license_number" placeholder="01-02-003456" required>
                </div>
                <div class="form-group">
                    <label>Driving License Document (Photo/PDF)</label>
                    <input type="file" name="license_photo" required style="padding-top: 8px; height: auto;">
                </div>
            </div>
            
            <div class="form-group">
                <label>License Expiry Date</label>
                <input type="date" name="license_expiry" required>
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%;padding:14px; margin-top: 10px;">Register</button>
        </form>
        <p style="text-align:center;margin-top:16px;color:var(--muted);font-size:0.9rem;">
            Already have account? <a href="login.php" style="color:var(--accent)">Login</a>
        </p>
    </div>
</div>
<?php require_once '../includes/footer.php'; ?>

