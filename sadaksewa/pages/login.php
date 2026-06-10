<?php
require_once '../config/db.php';
if (isLoggedIn()) redirect('../index.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login_id = clean($conn, $_POST['login_id']);
    $password = md5($_POST['password']); // Matches database seeds

    $res = $conn->query("SELECT * FROM users WHERE (email='$login_id' OR citizenship_number='$login_id') AND password='$password'");
    $user = $res->fetch_assoc();

    if ($user) {
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['role']      = $user['role'];
        redirect('../pages/dashboard.php');
    } else {
        $error = 'Invalid credentials or password.';
    }
}
require_once '../includes/header.php';
?>
<div class="container" style="max-width:480px;">
    <div class="card card-border-cyan" style="margin-top:40px;">
        <div style="text-align:center;margin-bottom:28px;">
            <div style="font-size:2.5rem;">🚦</div>
            <h2 style="font-family:'Rajdhani',sans-serif;font-size:1.8rem;">Login to SadakSewa</h2>
            <p style="color:var(--muted);font-size:0.9rem;">Access your dashboard, report violations, earn merits</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Email or Citizenship Number</label>
                <input type="text" name="login_id" placeholder="you@example.com or 12-34-56" required>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="••••••••" required>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;padding:14px;">Login</button>
        </form>

        <p style="text-align:center;margin-top:20px;color:var(--muted);font-size:0.9rem;">
            No account? <a href="register.php" style="color:var(--accent)">Register here</a>
        </p>

        <!-- Sample credentials for demo -->
        <div style="margin-top:24px;padding:16px;background:var(--surface2);border-radius:8px;font-size:0.82rem;color:var(--muted);">
            <strong style="color:var(--accent)">Demo Credentials:</strong><br>
            Admin: admin@sadaksewa.np / admin123<br>
            Police: police@sadaksewa.np / police123<br>
            Citizen: ram@gmail.com / citizen123 (or Citizenship: 12-34-56)
        </div>
    </div>
</div>
<?php require_once '../includes/footer.php'; ?>

