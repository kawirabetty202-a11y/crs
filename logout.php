<?php
/*
 * GGHS LIBRARY MANAGEMENT SYSTEM
 * Logout Page
 */

session_start();
session_destroy();
header('Location: login.php');
exit;
?>