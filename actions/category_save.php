<?php
require_once __DIR__ . '/../auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf($_POST['csrf'] ?? '')) {
    set_flash('danger', 'Invalid request.');
    redirect('../categories.php');
}

$id   = (int)($_POST['id'] ?? 0);
$name = trim($_POST['name'] ?? '');
$type = $_POST['type'] ?? '';

if ($name === '' || !in_array($type, ['income','expense'], true)) {
    set_flash('danger', 'Invalid category data.');
    redirect('../categories.php');
}

if ($id > 0) {
    // ensure ownership
    $stmt = $conn->prepare('SELECT id FROM categories WHERE id=? AND user_id=?');
    $stmt->bind_param('ii', $id, $current_user_id);
    $stmt->execute();
    if (!$stmt->get_result()->fetch_assoc()) {
        $stmt->close();
        set_flash('danger', 'Category not found.');
        redirect('../categories.php');
    }
    $stmt->close();

    $stmt = $conn->prepare('UPDATE categories SET name=?, type=? WHERE id=? AND user_id=?');
    $stmt->bind_param('ssii', $name, $type, $id, $current_user_id);
    $stmt->execute();
    $stmt->close();
    set_flash('success', 'Category updated.');
} else {
    $stmt = $conn->prepare('INSERT INTO categories (user_id, name, type) VALUES (?, ?, ?)');
    $stmt->bind_param('iss', $current_user_id, $name, $type);
    $stmt->execute();
    $stmt->close();
    set_flash('success', 'Category added.');
}

redirect('../categories.php');