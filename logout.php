<?php
// Load configuration and start session
include_once 'config.php'; 

// Unset all session variables
$_SESSION = array();

// Destroy the session
session_destroy();

// Redirect to the home page or login page
header("Location: index.php");
exit;
?>