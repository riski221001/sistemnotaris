<?php
// =========================
// CONFIG.PHP (SECURE)
// =========================

// SESSION START
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

define('DEV_MODE', true); // false di production

require_once __DIR__ . '/helpers/error_handler.php';

// =========================
// DATABASE CONNECTION (PDO)
// =========================

$host = "localhost";
$dbname = "sistenotaris"; // ganti jika perlu
$username = "root";   // ganti jika perlu
$password = "";       // ganti jika perlu


try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, // error mode
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,         // anti SQL Injection
        ]
    );
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}


// =========================
// ANTI XSS HELPER
// =========================
function e($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}


// =========================
// CSRF TOKEN FUNCTIONS
// =========================

function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_check() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!isset($_POST['csrf_token']) || 
            $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
            die("CSRF validation failed!");
        }
    }
}


// =========================
// LOGIN CHECK HELPERS
// =========================

function require_login() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: /notaris/index.php");
        exit;
    }
}

function require_admin() {
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
        header("Location: /notaris/index.php");
        exit;
    }
}

function require_user() {
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'karyawan') {
        header("Location: /notaris/index.php");
        exit;
    }
}

?>
