<?php
// Destroy the session and return to the login page.
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';
logout();
session_start();
flash('success', 'You have been logged out successfully.');
redirect(BASE_URL . '/login.php');
