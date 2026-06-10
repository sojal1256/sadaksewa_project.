<!-- includes/header.php -->
<?php
$current_page = basename($_SERVER['PHP_SELF']);
$base_path = ($current_page === 'index.php') ? '' : '../';

// Fetch current user merits if logged in
$user_merits = 0;
$user_name = '';
if (isLoggedIn() && isset($conn)) {
    $uid = $_SESSION['user_id'];
    $user_q = $conn->query("SELECT full_name, merit_points FROM users WHERE id=$uid");
    if ($user_q && $user_q->num_rows > 0) {
        $u_data = $user_q->fetch_assoc();
        $user_merits = $u_data['merit_points'];
        $parts = explode(' ', $u_data['full_name']);
        $user_name = htmlspecialchars($parts[0]);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= SITE_NAME ?> - Smart Traffic Portal</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Rajdhani:wght@400;500;600;700&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= $base_path ?>assets/css/style.css">
</head>
<body>

<nav class="navbar">
    <div class="nav-stripe"></div>
    <div class="nav-inner">
        <a href="<?= $base_path ?>index.php" class="logo">
            <span class="logo-icon">🇳🇵</span>
            <span class="logo-text">Sadak<strong class="text-cyan">Sewa</strong></span>
        </a>
        <ul class="nav-links">
            <li><a href="<?= $base_path ?>index.php" class="<?= $current_page=='index.php'?'active':'' ?>">Home</a></li>
            <li><a href="<?= $base_path ?>pages/search.php" class="<?= $current_page=='search.php'?'active':'' ?>">Search</a></li>
            <li><a href="<?= $base_path ?>pages/leaderboard.php" class="<?= $current_page=='leaderboard.php'?'active':'' ?>">🏆 Leaderboard</a></li>
            <?php if(isLoggedIn()): ?>
                <li><span class="nav-merits-pill">⭐ <span class="merits-yellow"><?= $user_merits ?> Merits</span> <span class="merits-user"><?= $user_name ?></span></span></li>
                <?php if(userRole() === 'admin' || userRole() === 'police'): ?>
                    <li><a href="<?= $base_path ?>pages/admin.php" class="btn-admin-nav">Admin</a></li>
                <?php endif; ?>
                <li><a href="<?= $base_path ?>pages/logout.php" class="nav-logout">Logout</a></li>
            <?php else: ?>
                <li><a href="<?= $base_path ?>pages/login.php" class="<?= $current_page=='login.php'?'active':'' ?>">Login</a></li>
                <li><a href="<?= $base_path ?>pages/register.php" class="btn-register-nav">Register</a></li>
            <?php endif; ?>
        </ul>
    </div>
</nav>

<main class="main-content">

