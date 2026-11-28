<?php
require_once __DIR__ . '/auth.php';
$uid = $current_user_id;

$month = $_GET['month'] ?? date('Y-m');
if (!preg_match('/^\d{4}-\d{2}$/', $month)) $month = date('Y-m');
$start = $month . '-01';
$end   = date('Y-m-t', strtotime($start));

// Fetch budgets with spent amount (subquery)
$stmt = $conn->prepare("
    SELECT b.id, b.amount, c.name AS category_name, c.id AS category_id,
           COALESCE((SELECT SUM(t.amount) FROM transactions t
                     WHERE t.user_id=b.user_id AND t.category_id=b.category_id
                       AND t.type='expense' AND t.txn_date BETWEEN ? AND ?), 0) AS spent
    FROM budgets b
    JOIN categories c ON c.id = b.category_id
    WHERE b.user_id=? AND b.month=?
    ORDER BY c.name
");
$stmt->bind_param('ssis', $start, $end, $uid, $month);
$stmt->execute();
$budgets = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Expense categories for the modal
$stmt = $conn->prepare("SELECT id, name FROM categories WHERE user_id=? AND type='expense' ORDER BY name");
$stmt->bind_param('i', $uid);
$stmt->execute();
$exp_cats = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$page_title = 'Budgets';
$active = 'budgets';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/sidebar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h4 class="mb-0">Monthly Budgets</h4>
    <div class="d-flex gap-2">
        <input type="month" class="form-control form-control-sm" value="<?= e($month) ?>"
               onchange="location.href='?month='+this.value">
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#budModal" onclick="resetBudForm()">+ Set Budget</button>
    </div>
</div>

<div class="row g-3">
    <?php if (!$budgets): ?>
        <div class="col-12"><div class="alert alert-info">No budgets set for <?= e(date('M Y', strtotime($start))) ?>. Click "Set Budget" to add one.</div></div>
    <?php else: foreach ($budgets as $b):
        $pct = $b['amount'] > 0 ? min(100, ($b['spent'] / $b['amount']) * 100) : 0;
        $cls = $pct >= 100 ? 'over' : ($pct >= 80 ? 'warn' : '');
        $remaining = $b['amount'] - $b['spent'];
    ?>
        <div class="col-md-6 col-lg-4">
            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <h6 class="mb-0"><?= e($b['category_name']) ?></h6>
                        <div>
                            <button class="btn btn-sm btn-outline-secondary py-0 px-1"
                                onclick='editBud(<?= json_encode($b, JSON_HEX_APOS|JSON_HEX_QUOT) ?>)'
                                data-bs-toggle="modal" data-bs-target="#budModal">✎</button>
                            <button class="btn btn-sm btn-outline-danger py-0 px-1"
                                onclick="deleteBud(<?= (int)$b['id'] ?>)">✕</button>
                        </div>
                    </div>
                    <div class="small text-muted mb-1">
                        Spent: <?= e(money($b['spent'])) ?> / <?= e(money($b['amount'])) ?>
                    </div>
                    <div class="budget-bar <?= e($cls) ?> mb-2"><div style="width:<?= $pct ?>%"></div></div>
                    <div class="small">
                        <?php if ($remaining >= 0): ?>
                            <span class="text-success"><?= e(money($remaining)) ?> left</span>
                        <?php else: ?>
                            <span class="text-danger"><?= e(money(-$remaining)) ?> over budget!</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; endif; ?>
</div>

<!-- Budget modal -->
<div class="modal fade" id="budModal" tabindex="-1">
    <div class="modal-dialog">
        <form id="budForm" class="modal-content" onsubmit="return saveBud(event)">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="id" id="bud_id">
            <input type="hidden" name="month" value="<?= e($month) ?>">
            <div class="modal-header">
                <h5 class="modal-title" id="budTitle">Set Budget</h5>
                <button class="btn-close" data-bs-dismiss="modal" type="button"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Expense Category</label>
                    <select name="category_id" id="bud_cat" class="form-select" required>
                        <option value="">-- Select --</option>
                        <?php foreach ($exp_cats as $c): ?>
                            <option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Monthly Limit (<?= e(CURRENCY) ?>)</label>
                    <input type="number" step="0.01" min="1" name="amount" id="bud_amount" class="form-control" required>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" data-bs-dismiss="modal" type="button">Cancel</button>
                <button class="btn btn-primary">Save</button>
            </div>
        </form>
    </div>
</div>

<script>
function resetBudForm() {
    document.getElementById('bud_id').value = '';
    document.getElementById('bud_cat').value = '';
    document.getElementById('bud_amount').value = '';
    document.getElementById('budTitle').textContent = 'Set Budget';
}
function editBud(b) {
    document.getElementById('bud_id').value = b.id;
    document.getElementById('bud_cat').value = b.category_id;
    document.getElementById('bud_amount').value = b.amount;
    document.getElementById('budTitle').textContent = 'Edit Budget';
}
async function saveBud(e) {
    e.preventDefault();
    const res = await postForm(window.BASE_URL + '/actions/budget_save.php', document.getElementById('budForm'));
    if (res.ok) { showToast(res.msg,'success'); setTimeout(()=>location.reload(), 600); }
    else showToast(res.msg, 'danger');
    return false;
}
async function deleteBud(id) {
    if (!confirm('Delete this budget?')) return;
    const fd = new FormData();
    fd.append('csrf', window.CSRF);
    fd.append('id', id);
    const r = await fetch(window.BASE_URL + '/actions/budget_delete.php', { method:'POST', body: fd });
    const res = await r.json();
    if (res.ok) { showToast(res.msg,'success'); setTimeout(()=>location.reload(), 600); }
    else showToast(res.msg, 'danger');
}
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>