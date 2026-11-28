<?php
require_once __DIR__ . '/../auth.php';
$id = (int)($_GET['id'] ?? 0);
$stmt = $conn->prepare('SELECT * FROM transactions WHERE id=? AND user_id=?');
$stmt->bind_param('ii', $id, $current_user_id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$row) json_out(['ok'=>false, 'msg'=>'Not found'], 404);
json_out(['ok'=>true, 'data'=>$row]);