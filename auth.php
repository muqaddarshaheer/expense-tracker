<?php
// auth.php - guard pages that need login
require_once __DIR__ . '/functions.php';

if (empty($_SESSION['user_id'])) {
    redirect('login.php');
}

$current_user_id = (int)$_SESSION['user_id'];
$current_user_name = $_SESSION['user_name'] ?? 'User';