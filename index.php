<?php
require_once __DIR__ . '/auth.php';
$uid = $current_user_id;

/* ---------- Helper: safely run a scalar SUM query ---------- */
function scalar_sum($conn, $sql, $uid) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_row();   // store in variable first
    $val = isset($row[0]) ? $row[0] : 0;
    $stmt->close();
    return $val;
}

/* ---------- Overall totals ---------- */
$total_income  = scalar_sum($conn,
    "SELECT COALESCE(SUM(amount),0) FROM transactions WHERE user_id=? AND type='income'", $uid);
$total_expense = scalar_sum($conn,
    "SELECT COALESCE(SUM(amount),0) FROM transactions WHERE user_id=? AND type='expense'", $uid);
$balance       = $total_income - $total_expense;

/* ---------- This month totals ---------- */
$m_start = date('Y-m-01');
$m_end   = date('Y-m-t');

$stmt = $conn->prepare("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE user_id=? AND type='income' AND txn_date BETWEEN ? AND ?");
$stmt->bind_param('iss', $uid, $m_start, $m_end);
$stmt->execute();
$row = $stmt->get_result()->fetch_row();
$month_income = isset($row[0]) ? $row[0] : 0;
$stmt->close();

$stmt = $conn->prepare("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE user_id=? AND type='expense' AND txn_date BETWEEN ? AND ?");
$stmt->bind_param('iss', $uid, $m_start, $m_end);
$stmt->execute();
$row = $stmt->get_result()->fetch_row();
$month_expense = isset($row[0]) ? $row[0] : 0;
$stmt->close();

/* ---------- Top 5 spending categories this month ---------- */
$stmt = $conn->prepare("SELECT c.name, SUM(t.amount) AS total
                        FROM transactions t
                        JOIN categories c ON c.id = t.category_id
                        WHERE t.user_id=? AND t.type='expense' AND t.txn_date BETWEEN ? AND ?
                        GROUP BY c.id, c.name
                        ORDER BY total DESC
                        LIMIT 5");
$stmt->bind_param('iss', $uid, $m_start, $m_end);
$stmt->execute();
$top_cats = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

/* ---------- Budget alerts (>= 80% used) ---------- */
$current_month = date('Y-m');
$stmt = $conn->prepare("SELECT c.name, b.amount,
                               COALESCE(SUM(t.amount),0) AS spent
                        FROM budgets b
                        JOIN categories c ON c.id = b.category_id
                        LEFT JOIN transactions t
                               ON t.category_id = b.category_id
                              AND t.user_id     = b.user_id
                              AND t.type        = 'expense'
                              AND t.txn_date BETWEEN ? AND ?
                        WHERE b.user_id=? AND b.month=?
                        GROUP BY b.id, c.name, b.amount
                        HAVING spent >= (b.amount * 0.8)");
$stmt->bind_param('ssis', $m_start, $m_end, $uid, $current_month);
$stmt->execute();
$alerts = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$page_title = 'Dashboard';
$active = 'dashboard';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/sidebar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Dashboard <small class="text-muted fs-6">(<?= e(CURRENCY_CODE) ?>)</small></h4>
    <a href="transactions.php" class="btn btn-primary btn-sm">+ Add Transaction</a>
</div>

<?php if ($alerts): ?>
    <?php foreach ($alerts as $a): ?>
        <div class="alert alert-warning py-2">
            ⚠️ Budget alert: <strong><?= e($a['name']) ?></strong>
            — spent <?= e(money($a['spent'])) ?> of <?= e(money($a['amount'])) ?>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="card card-stat shadow-sm"><div class="card-body">
            <h6>Total Income</h6>
            <div class="value text-success"><?= e(money($total_income)) ?></div>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card card-stat shadow-sm"><div class="card-body">
            <h6>Total Expenses</h6>
            <div class="value text-danger"><?= e(money($total_expense)) ?></div>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card card-stat shadow-sm"><div class="card-body">
            <h6>Balance</h6>
            <div class="value <?= $balance < 0 ? 'text-danger' : 'text-primary' ?>">
                <?= e(money($balance)) ?>
            </div>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card card-stat shadow-sm"><div class="card-body">
            <h6>This Month</h6>
            <div class="small text-success">+ <?= e(money($month_income)) ?></div>
            <div class="small text-danger">- <?= e(money($month_expense)) ?></div>
        </div></div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="card shadow-sm h-100"><div class="card-body">
            <h6 class="mb-3">Last 6 Months — Income vs Expenses</h6>
            <canvas id="chart" height="120"></canvas>
        </div></div>
    </div>
    <div class="col-lg-4">
        <div class="card shadow-sm h-100"><div class="card-body">
            <h6 class="mb-3">Top Spending (This Month)</h6>
            <?php if (!$top_cats): ?>
                <p class="text-muted small">No expenses this month.</p>
            <?php else: foreach ($top_cats as $c): ?>
                <div class="d-flex justify-content-between border-bottom py-1 small">
                    <span><?= e($c['name']) ?></span>
                    <strong><?= e(money($c['total'])) ?></strong>
                </div>
            <?php endforeach; endif; ?>
        </div></div>
    </div>
</div>

<script>
fetch(window.BASE_URL + '/ajax/chart_data.php')
.then(r => r.json())
.then(data => {
    new Chart(document.getElementById('chart'), {
        type: 'bar',
        data: {
            labels: data.labels,
            datasets: [
                { label: 'Income (PKR)',  data: data.income,  backgroundColor: '#198754' },
                { label: 'Expense (PKR)', data: data.expense, backgroundColor: '#dc3545' }
            ]
        },
        options: {
            responsive: true,
            plugins: { legend: { position: 'bottom' } },
            scales: { y: { beginAtZero: true } }
        }
    });
});
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>