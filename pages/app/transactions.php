<?php
// pages/app/transactions.php - Quản lý giao dịch
$pageTitle = 'moni · Quản lý giao dịch';
require_once __DIR__ . '/../../includes/header.php';

$userId = $_SESSION['user_id'];

// Filter parameters
$search = trim($_GET['search'] ?? '');
$monthFilter = $_GET['month'] ?? '2026-11';
$categoryFilter = intval($_GET['category'] ?? 0);
$walletFilter = intval($_GET['wallet'] ?? 0);
$tab = $_GET['tab'] ?? 'all'; // all, income, expense
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 7;

// Metric calculations
$sumStmt = $db->prepare("
    SELECT 
        SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) as total_income,
        SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) as total_expense
    FROM transactions 
    WHERE user_id = ? AND SUBSTR(transaction_date, 1, 7) = ?
");
$sumStmt->execute([$userId, $monthFilter]);
$sums = $sumStmt->fetch();
$totalIncome = $sums['total_income'] ?: 0;
$totalExpense = $sums['total_expense'] ?: 0;
$netDiff = $totalIncome - $totalExpense;

// Count queries for tabs
$countsStmt = $db->prepare("
    SELECT 
        COUNT(*) as count_all,
        SUM(CASE WHEN type = 'income' THEN 1 ELSE 0 END) as count_income,
        SUM(CASE WHEN type = 'expense' THEN 1 ELSE 0 END) as count_expense
    FROM transactions 
    WHERE user_id = ? AND SUBSTR(transaction_date, 1, 7) = ?
");
$countsStmt->execute([$userId, $monthFilter]);
$counts = $countsStmt->fetch();
$countAll = $counts['count_all'] ?: 0;
$countIncome = $counts['count_income'] ?: 0;
$countExpense = $counts['count_expense'] ?: 0;

// Build filtered query
$whereSql = "WHERE t.user_id = :uid AND SUBSTR(t.transaction_date, 1, 7) = :month";
$params = [
    ':uid' => $userId,
    ':month' => $monthFilter
];

if (!empty($search)) {
    $whereSql .= " AND t.description LIKE :search";
    $params[':search'] = '%' . $search . '%';
}
if ($categoryFilter > 0) {
    $whereSql .= " AND t.category_id = :cat";
    $params[':cat'] = $categoryFilter;
}
if ($walletFilter > 0) {
    $whereSql .= " AND t.wallet_id = :wal";
    $params[':wal'] = $walletFilter;
}
if ($tab === 'income') {
    $whereSql .= " AND t.type = 'income'";
} elseif ($tab === 'expense') {
    $whereSql .= " AND t.type = 'expense'";
}

// Total filtered count
$countFilterStmt = $db->prepare("SELECT COUNT(*) FROM transactions t {$whereSql}");
$countFilterStmt->execute($params);
$totalFiltered = $countFilterStmt->fetchColumn();

$totalPages = max(1, ceil($totalFiltered / $perPage));
$offset = ($page - 1) * $perPage;

// Fetch page items
$txListStmt = $db->prepare("
    SELECT t.*, c.name as category_name, w.name as wallet_name
    FROM transactions t
    LEFT JOIN categories c ON t.category_id = c.id
    LEFT JOIN wallets w ON t.wallet_id = w.id
    {$whereSql}
    ORDER BY t.transaction_date DESC, t.id DESC
    LIMIT :limit OFFSET :offset
");
foreach ($params as $k => $v) {
    $txListStmt->bindValue($k, $v);
}
$txListStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$txListStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$txListStmt->execute();
$transactions = $txListStmt->fetchAll();

// Categories and Wallets for dropdown filter
$filterCats = $db->query("SELECT * FROM categories WHERE user_id = {$userId} ORDER BY name ASC")->fetchAll();
$filterWallets = $db->query("SELECT * FROM wallets WHERE user_id = {$userId} ORDER BY name ASC")->fetchAll();
?>

<div class="page-title-row">
    <div>
        <h1>Quản lý giao dịch</h1>
        <div class="page-subtitle">Tất cả thu chi, rõ ràng trong một nơi.</div>
    </div>
    <div class="page-actions">
        <a href="<?= url('api/export_csv.php') ?>" class="btn btn-outline">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                <polyline points="7 10 12 15 17 10"></polyline>
                <line x1="12" y1="15" x2="12" y2="3"></line>
            </svg>
            <span>Xuất dữ liệu</span>
        </a>
        <button class="btn btn-primary" onclick="openModal('addTransactionModal')">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                <line x1="12" y1="5" x2="12" y2="19"></line>
                <line x1="5" y1="12" x2="19" y2="12"></line>
            </svg>
            <span>Thêm giao dịch</span>
        </button>
    </div>
</div>

<!-- 3 Metric Cards -->
<div class="metrics-grid-3">
    <div class="metric-card">
        <div class="card-title">Tổng thu</div>
        <div class="card-value text-income"><?= formatMoney($totalIncome) ?></div>
    </div>

    <div class="metric-card">
        <div class="card-title">Tổng chi</div>
        <div class="card-value text-expense"><?= formatMoney($totalExpense) ?></div>
    </div>

    <div class="metric-card">
        <div class="card-title">Chênh lệch</div>
        <div class="card-value" style="color: var(--text-primary); font-weight: 700;">
            <?= ($netDiff >= 0 ? '+' : '-') . formatMoney(abs($netDiff)) ?>
        </div>
    </div>
</div>

<!-- Main Table Panel -->
<div class="panel-card" style="padding: 24px 28px;">
    <!-- Filters Row -->
    <form method="GET" action="<?= url('pages/app/transactions.php') ?>" class="filters-row" style="margin-bottom: 24px;">
        <input type="hidden" name="tab" value="<?= htmlspecialchars($tab) ?>">
        <div class="search-input-wrap">
            <svg class="search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
            </svg>
            <input type="text" name="search" placeholder="Tìm nội dung giao dịch..." value="<?= htmlspecialchars($search) ?>">
        </div>

        <select name="month" class="select-input" onchange="this.form.submit()">
            <option value="2026-11" <?= $monthFilter === '2026-11' ? 'selected' : '' ?>>Tháng 11, 2026</option>
            <option value="2026-10" <?= $monthFilter === '2026-10' ? 'selected' : '' ?>>Tháng 10, 2026</option>
            <option value="2026-09" <?= $monthFilter === '2026-09' ? 'selected' : '' ?>>Tháng 09, 2026</option>
        </select>

        <select name="category" class="select-input" onchange="this.form.submit()">
            <option value="0">Tất cả danh mục</option>
            <?php foreach ($filterCats as $cat): ?>
                <option value="<?= $cat['id'] ?>" <?= $categoryFilter == $cat['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($cat['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select name="wallet" class="select-input" onchange="this.form.submit()">
            <option value="0">Tất cả ví</option>
            <?php foreach ($filterWallets as $w): ?>
                <option value="<?= $w['id'] ?>" <?= $walletFilter == $w['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($w['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit" class="btn btn-outline" style="padding: 8px 16px;">Bộ lọc</button>
        <?php if (!empty($search) || $categoryFilter > 0 || $walletFilter > 0): ?>
            <a href="<?= url('pages/app/transactions.php') ?>?month=<?= urlencode($monthFilter) ?>&tab=<?= urlencode($tab) ?>" class="btn btn-light" style="padding: 8px 14px;">Xóa lọc</a>
        <?php endif; ?>
    </form>

    <!-- Underline Tabs -->
    <div class="filter-tabs-row">
        <div class="underline-tabs">
            <a href="<?= url('pages/app/transactions.php') ?>?month=<?= urlencode($monthFilter) ?>&tab=all" class="underline-tab <?= $tab === 'all' ? 'active' : '' ?>">
                Tất cả (<?= $countAll ?>)
            </a>
            <a href="<?= url('pages/app/transactions.php') ?>?month=<?= urlencode($monthFilter) ?>&tab=income" class="underline-tab <?= $tab === 'income' ? 'active' : '' ?>">
                Thu nhập (<?= $countIncome ?>)
            </a>
            <a href="<?= url('pages/app/transactions.php') ?>?month=<?= urlencode($monthFilter) ?>&tab=expense" class="underline-tab <?= $tab === 'expense' ? 'active' : '' ?>">
                Chi tiêu (<?= $countExpense ?>)
            </a>
        </div>
    </div>

    <!-- Data Table -->
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 130px;">Ngày</th>
                    <th>Nội dung giao dịch</th>
                    <th style="width: 140px;">Danh mục</th>
                    <th style="width: 160px;">Ví tiền</th>
                    <th style="width: 160px; text-align: right;">Số tiền</th>
                    <th style="width: 60px; text-align: center;">Sửa</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($transactions)): ?>
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 40px; color: var(--text-muted);">
                            Không tìm thấy giao dịch nào phù hợp với bộ lọc.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($transactions as $tx): ?>
                        <tr>
                            <td style="color: var(--text-muted); font-size: 13.5px;">
                                <?= formatDateVN($tx['transaction_date']) ?>
                            </td>
                            <td style="font-weight: 600; color: var(--text-primary);">
                                <?= htmlspecialchars($tx['description']) ?>
                            </td>
                            <td>
                                <span class="tag-badge <?= $tx['type'] === 'income' ? 'badge-income' : '' ?>">
                                    <?= htmlspecialchars($tx['category_name'] ?? 'Khác') ?>
                                </span>
                            </td>
                            <td style="color: var(--text-secondary); font-size: 13.5px;">
                                <?= htmlspecialchars($tx['wallet_name'] ?? 'Mặc định') ?>
                            </td>
                            <td style="text-align: right; font-weight: 700; font-size: 14.5px;" class="<?= $tx['type'] === 'income' ? 'text-income' : 'text-expense' ?>">
                                <?= formatMoney($tx['amount'], true, $tx['type']) ?>
                            </td>
                            <td style="text-align: center;">
                                <div class="dropdown-wrap">
                                    <button type="button" class="btn-icon-more">&bull;&bull;&bull;</button>
                                    <div class="dropdown-menu-list">
                                        <a href="javascript:void(0)" onclick='openEditTransactionModal(<?= json_encode([
                                            "id" => $tx["id"],
                                            "type" => $tx["type"],
                                            "amount" => (float)$tx["amount"],
                                            "category_id" => $tx["category_id"],
                                            "wallet_id" => $tx["wallet_id"],
                                            "transaction_date" => $tx["transaction_date"],
                                            "description" => $tx["description"]
                                        ], JSON_UNESCAPED_UNICODE) ?>)'>
                                            Chỉnh sửa
                                        </a>
                                        <a href="<?= url('api/transaction_actions.php?action=delete&id=' . $tx['id']) ?>" class="item-danger" onclick="return confirm('Bạn có chắc chắn muốn xóa giao dịch này?')">
                                            Xóa giao dịch
                                        </a>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div class="table-pagination">
        <div>
            Hiển thị <?= min($totalFiltered, ($offset + 1)) ?>–<?= min($totalFiltered, $offset + count($transactions)) ?> trong <?= $totalFiltered ?> giao dịch
        </div>
        <div class="pagination-controls">
            <?php $txPageBase = url('pages/app/transactions.php'); ?>
            <?php if ($page > 1): ?>
                <a href="<?= $txPageBase ?>?page=<?= $page - 1 ?>&month=<?= urlencode($monthFilter) ?>&tab=<?= urlencode($tab) ?>&search=<?= urlencode($search) ?>&category=<?= $categoryFilter ?>&wallet=<?= $walletFilter ?>" class="pagination-btn">&lsaquo;</a>
            <?php else: ?>
                <button class="pagination-btn" disabled style="opacity: 0.3; cursor: default;">&lsaquo;</button>
            <?php endif; ?>

            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                <a href="<?= $txPageBase ?>?page=<?= $p ?>&month=<?= urlencode($monthFilter) ?>&tab=<?= urlencode($tab) ?>&search=<?= urlencode($search) ?>&category=<?= $categoryFilter ?>&wallet=<?= $walletFilter ?>" class="pagination-btn <?= $p === $page ? 'active' : '' ?>">
                    <?= $p ?>
                </a>
            <?php endfor; ?>

            <?php if ($page < $totalPages): ?>
                <a href="<?= $txPageBase ?>?page=<?= $page + 1 ?>&month=<?= urlencode($monthFilter) ?>&tab=<?= urlencode($tab) ?>&search=<?= urlencode($search) ?>&category=<?= $categoryFilter ?>&wallet=<?= $walletFilter ?>" class="pagination-btn">&rsaquo;</a>
            <?php else: ?>
                <button class="pagination-btn" disabled style="opacity: 0.3; cursor: default;">&rsaquo;</button>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
