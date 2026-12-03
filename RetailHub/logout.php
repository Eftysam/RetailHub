<?php
/**
 * RetailHub - Secure Logout
 */
require_once __DIR__ . '/includes/init.php';

logoutUser();

// Start a clean fresh session solely to carry the logout flash notification
session_start();
session_regenerate_id(true);
setFlash('info', 'You have been signed out safely.');

redirect('index.php');
