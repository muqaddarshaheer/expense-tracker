<?php
require_once __DIR__ . '/../functions.php';
$page_title = $page_title ?? APP_NAME;

// Load user dark mode pref (only if logged in)
$user_dark = 0;
if (!empty($_SESSION['user_id'])) {
    $stmt = $conn->prepare('SELECT dark_mode FROM users WHERE id=?');
    $stmt->bind_param('i', $_SESSION['user_id']);
    $stmt->execute();
    $user_dark = (int)($stmt->get_result()->fetch_row()[0] ?? 0);
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= $user_dark ? 'dark' : 'light' ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($page_title) ?> - <?= e(APP_NAME) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="<?= e(BASE_URL) ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>

<nav class="navbar navbar-dark bg-dark d-md-none">
    <div class="container-fluid">
        <button class="navbar-toggler" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMobile">
            <span class="navbar-toggler-icon"></span>
        </button>
        <span class="navbar-brand"><?= e(APP_NAME) ?></span>
        <button class="btn btn-sm btn-outline-light" onclick="toggleDark()">🌓</button>
    </div>
</nav>

<div class="d-flex">