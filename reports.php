<?php
require_once __DIR__ . '/auth.php';
$uid = $current_user_id;

// Month selector (default current)
$month = $_GET['month'] ?? date('Y-m');
if (!preg_match('/^\d{4}-\d{2}$/', $month)) $month = date('Y-m');
$start = $month . '-01';
$end   = date('Y-m-t', strtotime($start));

// Summary
$stmt = $conn->prepare("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE user_id=? AND type='income' AND txn_date BETWEEN ? AND ?");
$stmt->bind_param('iss', $uid, $start, $end);
$stmt->execute(); $inc = $stmt->get_result()->fetch_row()[0]; $stmt->close();

$stmt = $conn->prepare("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE user_id=? AND type='expense' AND txn_date BETWEEN ? AND ?");
$stmt->bind_param('iss', $uid, $start, $end);
$stmt->execute(); $exp = $stmt->get_result()->fetch_row()[0]; $stmt->close();

$bal = $inc - $exp;

// Category-wise expenses
$stmt = $conn->prepare("SELECT c.name, SUM(t.amount) AS total
                        FROM transactions t
                        JOIN categories c ON c.id=t.category_id
                        WHERE t.user_id=? AND t.type='expense' AND t.txn_date BETWEEN ? AND ?
                        GROUP BY c.id, c.name
                        ORDER BY total DESC");
$stmt->bind_param('iss', $uid, $start, $end);
$stmt->execute();
$cat_rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$page_title = 'Reports';
$active = 'reports';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/sidebar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h4 class="mb-0">Reports</h4>
    <form method="get" class="d-flex gap-2">
        <input type="month" name="month" value="<?= e($month) ?>" class="form-control form-control-sm">
        <button class="btn btn-sm btn-primary">View</button>
    </form>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4"><div class="card card-stat shadow-sm"><div class="card-body">
        <h6>Income (<?= e(date('M Y', strtotime($start))) ?>)</h6>
        <div class="value text-success"><?= e(money($inc)) ?></div>
    </div></div></div>
    <div class="col-md-4"><div class="card card-stat shadow-sm"><div class="card-body">
        <h6>Expenses</h6>
        <div class="value text-danger"><?= e(money($exp)) ?></div>
    </div></div></div>
    <div class="col-md-4"><div class="card card-stat shadow-sm"><div class="card-body">
        <h6>Balance</h6>
        <div class="value <?= $bal < 0 ? 'text-danger' : 'text-primary' ?>"><?= e(money($bal)) ?></div>
    </div></div></div>
</div>

<div class="row g-3">
    <div class="col-md-6">
        <div class="card shadow-sm">
            <div class="card-header bg-white"><strong>Category-wise Expenses</strong></div>
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead class="table-light"><tr><th>Category</th><th class="text-end">Total</th></tr></thead>
                    <tbody>
                        <?php if (!$cat_rows): ?>
                            <tr><td colspan="2" class="text-center text-muted py-3">No expenses this month.</td></tr>
                        <?php else: foreach ($cat_rows as $r): ?>
                            <tr>
                                <td><?= e($r['name']) ?></td>
                                <td class="text-end"><?= e(money($r['total'])) ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card shadow-sm">
            <div class="card-body">
                <h6 class="mb-3">Expense Breakdown</h6>
                <?php if (!$cat_rows): ?>
                    <p class="text-muted">No data to display.</p>
                <?php else: ?>
                    <canvas id="pieChart" height="180"></canvas>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php if ($cat_rows): ?>
<script>
const pieLabels = <?= json_encode(array_column($cat_rows, 'name')) ?>;
const pieData   = <?= json_encode(array_map(fn($r) => (float)$r['total'], $cat_rows)) ?>;
new Chart(document.getElementById('pieChart'), {
    type: 'doughnut',
    data: {
        labels: pieLabels,
        datasets: [{
            data: pieData,
            backgroundColor: ['#0d6efd','#198754','#dc3545','#ffc107','#6f42c1','#fd7e14','#20c997','#6c757d','#d63384','#0dcaf0']
        }]
    },
    options: { plugins: { legend: { position: 'bottom' } } }
});
</script>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>