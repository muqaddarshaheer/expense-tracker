<?php
require_once __DIR__ . '/../auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf($_POST['csrf'] ?? '')) {
    set_flash('danger', 'Invalid request.');
    redirect('../categories.php');
}

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) {
    set_flash('danger', 'Invalid category.');
    redirect('../categories.php');
}

// Prevent deleting if transactions use it
$stmt = $conn->prepare('SELECT COUNT(*) FROM transactions WHERE category_id=? AND user_id=?');
$stmt->bind_param('ii', $id, $current_user_id);
$stmt->execute();
$count = (int)$stmt->get_result()->fetch_row()[0];
$stmt->close();

if ($count > 0) {
    set_flash('danger', 'Cannot delete: category has transactions.');
    redirect('../categories.php');
}

$stmt = $conn->prepare('DELETE FROM categories WHERE id=? AND user_id=?');
$stmt->bind_param('ii', $id, $current_user_id);
$stmt->execute();
$stmt->close();

set_flash('success', 'Category deleted.');
redirect('../categories.php');