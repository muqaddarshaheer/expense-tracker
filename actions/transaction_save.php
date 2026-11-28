<?php
require_once __DIR__ . '/../auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf($_POST['csrf'] ?? '')) {
    json_out(['ok'=>false, 'msg'=>'Invalid request'], 400);
}

$id   = (int)($_POST['id'] ?? 0);
$type = $_POST['type'] ?? '';
$cat  = (int)($_POST['category_id'] ?? 0);
$amt  = (float)($_POST['amount'] ?? 0);
$date = trim($_POST['txn_date'] ?? '');
$m    = trim($_POST['payment_method'] ?? 'Cash');
$desc = trim($_POST['description'] ?? '');

$errors = [];
if (!in_array($type,['income','expense'],true)) $errors[]='Invalid type';
if ($cat<=0) $errors[]='Category required';
if ($amt<=0) $errors[]='Amount must be greater than 0';
if (!valid_date($date)) $errors[]='Invalid date';
if (mb_strlen($desc)>255) $errors[]='Description too long';

if (!$errors) {
    $stmt = $conn->prepare('SELECT type FROM categories WHERE id=? AND user_id=?');
    $stmt->bind_param('ii', $cat, $current_user_id);
    $stmt->execute();
    $c = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$c) $errors[]='Category not found';
    elseif ($c['type'] !== $type) $errors[]='Category type mismatch';
}

if ($errors) json_out(['ok'=>false, 'msg'=>implode('. ', $errors)], 422);

if ($id > 0) {
    $stmt = $conn->prepare('UPDATE transactions SET category_id=?, type=?, amount=?, description=?, payment_method=?, txn_date=? WHERE id=? AND user_id=?');
    $stmt->bind_param('isdsssii', $cat, $type, $amt, $desc, $m, $date, $id, $current_user_id);
    $stmt->execute(); $stmt->close();
    json_out(['ok'=>true, 'msg'=>'Transaction updated']);
} else {
    $stmt = $conn->prepare('INSERT INTO transactions (user_id, category_id, type, amount, description, payment_method, txn_date) VALUES (?,?,?,?,?,?,?)');
    $stmt->bind_param('iisdsss', $current_user_id, $cat, $type, $amt, $desc, $m, $date);
    $stmt->execute(); $stmt->close();
    json_out(['ok'=>true, 'msg'=>'Transaction added']);
}