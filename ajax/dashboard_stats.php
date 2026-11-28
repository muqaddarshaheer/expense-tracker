<?php
require_once __DIR__ . '/../auth.php';
$uid = $current_user_id;

// Save dark mode if requested
if (isset($_GET['dark'])) {
    $d = (int)$_GET['dark'] ? 1 : 0;
    $stmt = $conn->prepare('UPDATE users SET dark_mode=? WHERE id=?');
    $stmt->bind_param('ii', $d, $uid);
    $stmt->execute();
    $stmt->close();
    json_out(['ok' => true]);
}

// Stats
$stmt = $conn->prepare("SELECT
    COALESCE(SUM(CASE WHEN type='income' THEN amount END),0) AS income,
    COALESCE(SUM(CASE WHEN type='expense' THEN amount END),0) AS expense
    FROM transactions WHERE user_id=?");
$stmt->bind_param('i', $uid);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

$bal = (float)$row['income'] - (float)$row['expense'];

json_out([
    'income'  => (float)$row['income'],
    'expense' => (float)$row['expense'],
    'balance' => $bal,
    'income_fmt'  => money($row['income']),
    'expense_fmt' => money($row['expense']),
    'balance_fmt' => money($bal),
]);