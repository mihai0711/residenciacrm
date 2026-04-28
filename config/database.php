<?php
// config/database.php

// Database connection details
// Update these when moving to the shared server
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'residencia_crm');

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    // In production, we should log this instead of displaying it
    die("Database connection failed: " . $e->getMessage());
}

// Helper function to redirect
function redirect($url) {
    header("Location: $url");
    exit;
}

// Function to check if user is logged in
function requireLogin() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (!isset($_SESSION['user_id'])) {
        redirect('login.php');
    }
}

// Function to check if user is admin
function requireAdmin() {
    requireLogin();
    if ($_SESSION['user_role'] !== 'admin') {
        die("Acces interzis. Această pagină este doar pentru administratori.");
    }
}

// Generic function to generate a secure random token
function generateToken($length = 32) {
    return bin2hex(random_bytes($length));
}
?>
