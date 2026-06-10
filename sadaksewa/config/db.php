<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
?>
// config/db.php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'sadaksewa');
define('SITE_NAME', 'SadakSewa');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die("<div style='color:red;padding:20px;font-family:sans-serif;'>
        ⚠️ Database connection failed: " . $conn->connect_error . "<br>
        Make sure XAMPP MySQL is running and you've imported sadaksewa.sql
    </div>");
}

$conn->set_charset("utf8");

// Session start (call once globally)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Helper: is user logged in?
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Helper: get current user role
function userRole() {
    return $_SESSION['role'] ?? 'guest';
}

// Helper: redirect
function redirect($url) {
    header("Location: $url");
    exit();
}

// Helper: sanitize input
function clean($conn, $input) {
    return $conn->real_escape_string(htmlspecialchars(trim($input)));
}

// Helper: send notification
function notify($conn, $user_id, $message) {
    $msg = $conn->real_escape_string($message);
    $conn->query("INSERT INTO notifications (user_id, message) VALUES ($user_id, '$msg')");
}
?>
