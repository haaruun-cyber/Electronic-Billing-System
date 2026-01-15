<?php
/**
 * Logout Page
 * Handles user logout
 */

require_once 'config/session.php';

// Destroy session
session_destroy();

// Redirect to login page
header('Location: login.php');
exit();
?>
