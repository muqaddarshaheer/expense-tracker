<?php
require_once __DIR__ . '/auth.php';
$uid = $current_user_id;

$stmt = $conn->prepare("SELECT t.txn_date, t.type, c.name AS category, t.amount, t.payment_method, t.description
                        FROM transactions t JOIN categories c ON c.id=t.category_id
                        WHERE t.user_id=? ORDER BY t.txn_date DESC");
$stmt->bind_param('i', $uid);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="transactions_' . date('Y-m-d') . '.csv"');

$out = fopen('php://output', 'w');
fputs($out, "\xEF\xBB\xBF"); // BOM for Excel UTF-8
fputcsv($out, ['Date', 'Type', 'Category', 'Amount (PKR)', 'Payment Method', 'Description']);
foreach ($rows as $r) {
    fputcsv($out, [$r['txn_date'], $r['type'], $r['category'], $r['amount'], $r['payment_method'], $r['description']]);
}
fclose($out);
exit;