<?php
// Configuration File for Hima's E-commerce

// 1. Database Configuration (Adjust for your XAMPP setup if needed)
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root'); // Default XAMPP username
define('DB_PASSWORD', '');     // Default XAMPP password
define('DB_NAME', 'hima_ecommerce');

// 2. Admin Credentials (Used for initial login setup in admin_login.php)
define('ADMIN_EMAIL', 'admin@himacreations.com');

// 3. Connect to MySQL database
$conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

// 4. Start session and user management
session_start();

/**
 * Checks if the current user is logged in as an Admin.
 * @return bool
 */
function isAdmin() {
    return isset($_SESSION['user_id']) && isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

/**
 * Redirects user if they are not logged in as Admin.
 */
function requireAdmin() {
    if (!isAdmin()) {
        header("Location: admin_login.php");
        exit;
    }
}

/**
 * Utility function for formatting currency.
 * @param float $amount
 * @return string
 */
function formatCurrency($amount) {
    return '₹' . number_format($amount, 2);
}
?>