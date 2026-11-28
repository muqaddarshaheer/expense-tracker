<?php
require_once __DIR__ . '/../auth.php';
header('Content-Type: application/json');

$uid = $current_user_id;
$labels = $income = $expense = [];

for ($i = 5; $i >= 0; $i--) {
    $start = date('Y-m-01', strtotime("-$i months"));
    $end   = date('Y-m-t',  strtotime("-$i months"));
    $labels[] = date('M Y', strtotime($start));

    $stmt = $conn->prepare("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE user_id=? AND type='income' AND txn_date BETWEEN ? AND ?");
    $stmt->bind_param('iss', $uid, $start, $end);
    $stmt->execute();
    $income[] = (float)$stmt->get_result()->fetch_row()[0];
    $stmt->close();

    $stmt = $conn->prepare("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE user_id=? AND type='expense' AND txn_date BETWEEN ? AND ?");
    $stmt->bind_param('iss', $uid, $start, $end);
    $stmt->execute();
    $expense[] = (float)$stmt->get_result()->fetch_row()[0];
    $stmt->close();
}

echo json_encode(compact('labels','income','expense'));