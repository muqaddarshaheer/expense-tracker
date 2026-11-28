<?php
require_once __DIR__ . '/auth.php';
$uid = $current_user_id;

$stmt = $conn->prepare("SELECT * FROM categories WHERE user_id=? ORDER BY type, name");
$stmt->bind_param('i', $uid);
$stmt->execute();
$categories = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$page_title = 'Categories';
$active = 'categories';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/sidebar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Categories</h4>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#catModal" onclick="resetCatForm()">+ Add Category</button>
</div>

<div class="row g-3">
    <?php foreach (['income' => 'Income', 'expense' => 'Expense'] as $type => $label): ?>
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header bg-white"><strong><?= e($label) ?> Categories</strong></div>
                <ul class="list-group list-group-flush">
                    <?php $has = false; foreach ($categories as $c): if ($c['type'] !== $type) continue; $has = true; ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span><?= e($c['name']) ?></span>
                            <span>
                                <button class="btn btn-sm btn-outline-secondary"
                                    onclick='editCat(<?= json_encode($c, JSON_HEX_APOS|JSON_HEX_QUOT) ?>)'
                                    data-bs-toggle="modal" data-bs-target="#catModal">Edit</button>
                                <form method="post" action="actions/category_delete.php" class="d-inline" onsubmit="return confirm('Delete this category?');">
                                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                                    <button class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            </span>
                        </li>
                    <?php endforeach; ?>
                    <?php if (!$has): ?><li class="list-group-item text-muted">No categories yet.</li><?php endif; ?>
                </ul>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<!-- Modal -->
<div class="modal fade" id="catModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" action="actions/category_save.php" class="modal-content">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="id" id="cat_id" value="">
            <div class="modal-header">
                <h5 class="modal-title" id="catModalTitle">Add Category</h5>
                <button class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Name</label>
                    <input type="text" name="name" id="cat_name" class="form-control" required maxlength="100">
                </div>
                <div class="mb-3">
                    <label class="form-label">Type</label>
                    <select name="type" id="cat_type" class="form-select" required>
                        <option value="income">Income</option>
                        <option value="expense">Expense</option>
                    </select>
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
function resetCatForm() {
    document.getElementById('cat_id').value = '';
    document.getElementById('cat_name').value = '';
    document.getElementById('cat_type').value = 'expense';
    document.getElementById('catModalTitle').textContent = 'Add Category';
}
function editCat(c) {
    document.getElementById('cat_id').value = c.id;
    document.getElementById('cat_name').value = c.name;
    document.getElementById('cat_type').value = c.type;
    document.getElementById('catModalTitle').textContent = 'Edit Category';
}
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>