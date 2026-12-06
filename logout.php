<?php
/**
 * ERP System - Logout Page
 */

require_once 'inc/auth.php';

// Log the user out
logoutUser();

// Redirect to login page
header('Location: login.php');
exit;
?>
