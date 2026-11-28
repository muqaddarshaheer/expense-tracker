<?php
require_once __DIR__ . '/auth.php';
$id = (int)($_GET['id'] ?? 0);

$stmt = $conn->prepare("SELECT t.*, c.name AS category_name, u.name AS user_name
                        FROM transactions t
                        JOIN categories c ON c.id=t.category_id
                        JOIN users u ON u.id=t.user_id
                        WHERE t.id=? AND t.user_id=?");
$stmt->bind_param('ii', $id, $current_user_id);
$stmt->execute();
$t = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$t) { die('Transaction not found.'); }
?>
<!DOCTYPE html>
<html><head>
<meta charset="UTF-8">
<title>Receipt #<?= (int)$t['id'] ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>@media print { .no-print { display: none; } }</style>
</head><body class="p-4">
<div class="container" style="max-width:600px;">
    <div class="card shadow-sm">
        <div class="card-body">
            <div class="d-flex justify-content-between mb-3">
                <h4 class="mb-0"><?= e(APP_NAME) ?></h4>
                <div class="text-end small">Receipt #<?= (int)$t['id'] ?><br><?= e($t['txn_date']) ?></div>
            </div>
            <hr>
            <table class="table table-sm">
                <tr><th width="40%">Name</th><td><?= e($t['user_name']) ?></td></tr>
                <tr><th>Type</th><td><?= e(ucfirst($t['type'])) ?></td></tr>
                <tr><th>Category</th><td><?= e($t['category_name']) ?></td></tr>
                <tr><th>Payment Method</th><td><?= e($t['payment_method']) ?></td></tr>
                <tr><th>Description</th><td><?= e($t['description'] ?: '—') ?></td></tr>
                <tr><th>Amount</th><td><strong><?= e(money($t['amount'])) ?></strong></td></tr>
            </table>
            <div class="text-muted small mt-3">Generated on <?= e(date('d M Y, h:i A')) ?></div>
            <button class="btn btn-primary no-print mt-3" onclick="window.print()">🖨 Print</button>
            <a href="transactions.php" class="btn btn-secondary no-print mt-3">Back</a>
        </div>
    </div>
</div>
</body></html>