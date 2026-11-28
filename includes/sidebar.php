<?php $active = $active ?? ''; ?>
<aside class="sidebar bg-dark text-white d-none d-md-flex flex-column p-3" style="width:230px; min-height:100vh;">
    <h5 class="mb-4"><?= e(APP_NAME) ?></h5>
    <div class="small text-muted mb-3">Currency: <?= e(CURRENCY_CODE) ?></div>
    <ul class="nav nav-pills flex-column mb-auto">
        <li class="nav-item"><a href="<?= e(BASE_URL) ?>/index.php" class="nav-link text-white <?= $active==='dashboard'?'active':'' ?>">📊 Dashboard</a></li>
        <li class="nav-item"><a href="<?= e(BASE_URL) ?>/transactions.php" class="nav-link text-white <?= $active==='transactions'?'active':'' ?>">💸 Transactions</a></li>
        <li class="nav-item"><a href="<?= e(BASE_URL) ?>/categories.php" class="nav-link text-white <?= $active==='categories'?'active':'' ?>">🏷️ Categories</a></li>
        <li class="nav-item"><a href="<?= e(BASE_URL) ?>/budgets.php" class="nav-link text-white <?= $active==='budgets'?'active':'' ?>">🎯 Budgets</a></li>
        <li class="nav-item"><a href="<?= e(BASE_URL) ?>/reports.php" class="nav-link text-white <?= $active==='reports'?'active':'' ?>">📈 Reports</a></li>
    </ul>
    <hr>
    <button class="btn btn-sm btn-outline-light mb-2" onclick="toggleDark()">🌓 Dark Mode</button>
    <div class="small">Signed in as <strong><?= e($current_user_name) ?></strong></div>
    <a href="<?= e(BASE_URL) ?>/logout.php" class="btn btn-sm btn-outline-light mt-2">Logout</a>
</aside>

<div class="offcanvas offcanvas-start bg-dark text-white" id="sidebarMobile">
    <div class="offcanvas-header">
        <h5 class="offcanvas-title"><?= e(APP_NAME) ?></h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body">
        <ul class="nav nav-pills flex-column mb-auto">
            <li class="nav-item"><a href="<?= e(BASE_URL) ?>/index.php" class="nav-link text-white">📊 Dashboard</a></li>
            <li class="nav-item"><a href="<?= e(BASE_URL) ?>/transactions.php" class="nav-link text-white">💸 Transactions</a></li>
            <li class="nav-item"><a href="<?= e(BASE_URL) ?>/categories.php" class="nav-link text-white">🏷️ Categories</a></li>
            <li class="nav-item"><a href="<?= e(BASE_URL) ?>/budgets.php" class="nav-link text-white">🎯 Budgets</a></li>
            <li class="nav-item"><a href="<?= e(BASE_URL) ?>/reports.php" class="nav-link text-white">📈 Reports</a></li>
        </ul>
        <hr>
        <button class="btn btn-sm btn-outline-light w-100 mb-2" onclick="toggleDark()">🌓 Dark Mode</button>
        <a href="<?= e(BASE_URL) ?>/logout.php" class="btn btn-sm btn-outline-light w-100">Logout</a>
    </div>
</div>

<main class="flex-grow-1 p-3 p-md-4" style="min-height:100vh;">
<?php if ($f = get_flash()): ?>
    <div class="alert alert-<?= e($f['type']) ?> alert-dismissible fade show">
        <?= e($f['msg']) ?>
        <button class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>