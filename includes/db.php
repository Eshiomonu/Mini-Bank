<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'Wonderful1@gg');
define('DB_NAME', 'minibank');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

// Session start
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Helper functions
function sanitize($conn, $data) {
    return htmlspecialchars(strip_tags($conn->real_escape_string(trim($data))));
}

function generateAccountNumber() {
    return '10' . str_pad(rand(0, 99999999), 8, '0', STR_PAD_LEFT);
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']);
}

function redirectIfNotLoggedIn() {
    if (!isLoggedIn()) {
        header("Location: /login.php");
        exit();
    }
}

function redirectIfNotAdmin() {
    if (!isAdminLoggedIn()) {
        header("Location: /admin/login.php");
        exit();
    }
}

function formatCurrency($amount) {
    return '$' . number_format($amount, 2);
}
