<?php
require_once __DIR__ . '/../auth.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf($_POST['csrf'] ?? '')) {
    json_out(['ok'=>false,'msg'=>'Invalid request'], 400);
}
$id = (int)($_POST['id'] ?? 0);
if ($id<=0) json_out(['ok'=>false,'msg'=>'Invalid id'], 422);

$stmt = $conn->prepare('DELETE FROM transactions WHERE id=? AND user_id=?');
$stmt->bind_param('ii', $id, $current_user_id);
$stmt->execute(); $stmt->close();
json_out(['ok'=>true,'msg'=>'Transaction deleted']);