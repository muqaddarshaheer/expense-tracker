<?php
require_once __DIR__ . '/../auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf($_POST['csrf'] ?? '')) {
    json_out(['ok'=>false,'msg'=>'Invalid request'], 400);
}

$id     = (int)($_POST['id'] ?? 0);
$cat    = (int)($_POST['category_id'] ?? 0);
$amount = (float)($_POST['amount'] ?? 0);
$month  = $_POST['month'] ?? '';

if (!preg_match('/^\d{4}-\d{2}$/', $month)) json_out(['ok'=>false,'msg'=>'Invalid month'], 422);
if ($cat <= 0) json_out(['ok'=>false,'msg'=>'Select category'], 422);
if ($amount <= 0) json_out(['ok'=>false,'msg'=>'Amount must be positive'], 422);

// Ensure category belongs to user and is expense type
$stmt = $conn->prepare("SELECT id FROM categories WHERE id=? AND user_id=? AND type='expense'");
$stmt->bind_param('ii', $cat, $current_user_id);
$stmt->execute();
if (!$stmt->get_result()->fetch_assoc()) { $stmt->close(); json_out(['ok'=>false,'msg'=>'Invalid category'], 422); }
$stmt->close();

if ($id > 0) {
    $stmt = $conn->prepare('UPDATE budgets SET category_id=?, amount=? WHERE id=? AND user_id=?');
    $stmt->bind_param('idii', $cat, $amount, $id, $current_user_id);
    $stmt->execute(); $stmt->close();
    json_out(['ok'=>true, 'msg'=>'Budget updated']);
} else {
    $stmt = $conn->prepare('INSERT INTO budgets (user_id, category_id, amount, month) VALUES (?,?,?,?)
                            ON DUPLICATE KEY UPDATE amount=VALUES(amount)');
    $stmt->bind_param('iids', $current_user_id, $cat, $amount, $month);
    $stmt->execute(); $stmt->close();
    json_out(['ok'=>true, 'msg'=>'Budget saved']);
}