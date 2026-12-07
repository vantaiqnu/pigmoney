<?php
// pages/app/budgets.php - Quản lý ngân sách
$pageTitle = 'moni · Quản lý ngân sách';
require_once __DIR__ . '/../../includes/header.php';

$userId = $_SESSION['user_id'];
$selectedMonth = $_GET['month'] ?? '2026-11';

// Fetch budgets with actual spent amounts for the selected month
$stmt = $db->prepare("
    SELECT 
        b.*,
        c.name as category_name,
        COALESCE(SUM(t.amount), 0) as spent_amount
    FROM budgets b
    LEFT JOIN categories c ON b.category_id = c.id
    LEFT JOIN transactions t ON b.category_id = t.category_id 
        AND t.user_id = b.user_id 
        AND t.type = 'expense'
        AND SUBSTR(t.transaction_date, 1, 7) = ?
    WHERE b.user_id = ?
    GROUP BY b.id
    ORDER BY b.id ASC
");
$stmt->execute([$selectedMonth, $userId]);
$budgets = $stmt->fetchAll();

// Overall budget metrics
$totalBudgetLimit = array_sum(array_column($budgets, 'amount_limit')) ?: 15000000;
$totalSpent = array_sum(array_column($budgets, 'spent_amount')) ?: 8450000;
$totalRemaining = max(0, $totalBudgetLimit - $totalSpent);
$overallPct = $totalBudgetLimit > 0 ? round(($totalSpent / $totalBudgetLimit) * 100, 1) : 0;

$warningCount = 0;
$warningBudget = null;
foreach ($budgets as $b) {
    $pct = $b['amount_limit'] > 0 ? ($b['spent_amount'] / $b['amount_limit']) * 100 : 0;
    if ($pct >= 85) {
        $warningCount++;
        if (!$warningBudget) $warningBudget = $b;
    }
}
?>

<div class="page-title-row">
    <div>
        <h1>Quản lý ngân sách</h1>
        <div class="page-subtitle">Lên kế hoạch chi tiêu, giữ trọn mục tiêu.</div>
    </div>
    <div class="page-actions">
        <select class="select-input" onchange="window.location.href='<?= url('pages/app/budgets.php') ?>?month=' + this.value">
            <option value="2026-11" <?= $selectedMonth === '2026-11' ? 'selected' : '' ?>>Tháng 11, 2026</option>
            <option value="2026-12" <?= $selectedMonth === '2026-12' ? 'selected' : '' ?>>Tháng 12, 2026</option>
        </select>
        <button class="btn btn-primary" onclick="openModal('addBudgetModal')">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                <line x1="12" y1="5" x2="12" y2="19"></line>
                <line x1="5" y1="12" x2="19" y2="12"></line>
            </svg>
            <span>Tạo ngân sách</span>
        </button>
    </div>
</div>

<!-- Large Dark Top Banner Card -->
<div class="metric-card card-dark" style="padding: 28px 36px; margin-bottom: 32px;">
    <div style="display: flex; justify-content: space-between; align-items: flex-start;">
        <div style="flex: 1; max-width: 520px;">
            <div style="font-size: 13px; color: rgba(255,255,255,0.7); margin-bottom: 6px;">Đã dùng trong tháng</div>
            <div style="font-size: 32px; font-weight: 800; color: #ffffff; letter-spacing: -0.5px; margin-bottom: 12px;">
                <?= formatMoney($totalSpent) ?> <span style="font-size: 18px; font-weight: 500; opacity: 0.75;">/ <?= formatMoney($totalBudgetLimit) ?></span>
            </div>

            <div class="progress-container" style="background: rgba(255,255,255,0.2); height: 8px; margin: 12px 0 8px 0;">
                <div class="progress-fill" style="background: #5eead4; width: <?= min(100, $overallPct) ?>%;"></div>
            </div>

            <div style="font-size: 12.5px; color: rgba(255,255,255,0.8); font-weight: 600;">
                <?= number_format($overallPct, 1, ',', '.') ?>% ngân sách
            </div>
        </div>

        <div style="text-align: right;">
            <div style="font-size: 13px; color: rgba(255,255,255,0.7); margin-bottom: 6px;">Còn lại</div>
            <div style="font-size: 32px; font-weight: 800; color: #ffffff; letter-spacing: -0.5px; margin-bottom: 6px;">
                <?= formatMoney($totalRemaining) ?>
            </div>
            <div style="font-size: 13px; color: rgba(255,255,255,0.8);">
                Chi tiêu có kế hoạch, an tâm cả tháng.
            </div>
        </div>
    </div>
</div>

<!-- Category Budgets Grid -->
<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px;">
    <h3 style="font-size: 18px; font-weight: 700; color: var(--text-primary);">Ngân sách theo danh mục</h3>
    <div style="font-size: 13px; color: var(--text-muted);">
        <?= count($budgets) ?> ngân sách &bull; <?= $warningCount ?> cần chú ý
    </div>
</div>

<div class="card-grid-3">
    <?php foreach ($budgets as $b): 
        $pct = $b['amount_limit'] > 0 ? round(($b['spent_amount'] / $b['amount_limit']) * 100) : 0;
        $rem = max(0, $b['amount_limit'] - $b['spent_amount']);
        $isWarning = ($pct >= 85);
        $barClass = $isWarning ? 'fill-orange' : 'fill-green';
    ?>
        <div class="item-box-card" style="padding: 24px;">
            <div class="card-top-row" style="margin-bottom: 12px;">
                <h4 style="font-size: 17px; font-weight: 700; color: var(--text-primary);">
                    <?= htmlspecialchars($b['name']) ?>
                </h4>
                <div class="dropdown-wrap">
                    <button type="button" class="btn-icon-more">&bull;&bull;&bull;</button>
                    <div class="dropdown-menu-list">
                        <a href="<?= url('pages/app/transactions.php?category=' . $b['category_id']) ?>">Xem chi tiêu</a>
                        <a href="<?= url('api/budget_actions.php?action=delete&id=' . $b['id']) ?>" class="item-danger" onclick="return confirm('Bạn có chắc muốn xóa ngân sách này?')">Xóa ngân sách</a>
                    </div>
                </div>
            </div>

            <div style="font-size: 22px; font-weight: 800; color: var(--text-primary); margin-bottom: 4px;">
                <?= formatMoney($b['spent_amount']) ?>
            </div>
            <div style="display: flex; justify-content: space-between; font-size: 12.5px; color: var(--text-muted); margin-bottom: 8px;">
                <span>trên <?= formatMoney($b['amount_limit']) ?></span>
                <span style="font-weight: 700; color: <?= $isWarning ? 'var(--warning-orange)' : 'var(--income-green)' ?>;"><?= $pct ?>%</span>
            </div>

            <div class="progress-container" style="margin: 6px 0 14px 0;">
                <div class="progress-fill <?= $barClass ?>" style="width: <?= min(100, $pct) ?>%;"></div>
            </div>

            <div style="font-size: 13px; font-weight: 600; color: <?= $isWarning ? '#b45309' : 'var(--primary)' ?>;">
                <?= $isWarning ? 'Sắp chạm hạn mức' : 'Còn ' . formatMoney($rem) ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<!-- Warning Alert Banner if any budget > 85% -->
<?php if ($warningBudget): 
    $warnRem = max(0, $warningBudget['amount_limit'] - $warningBudget['spent_amount']);
    $warnPct = round(($warningBudget['spent_amount'] / $warningBudget['amount_limit']) * 100);
?>
<div class="alert-warning-banner">
    <h4><?= htmlspecialchars($warningBudget['name']) ?> đã dùng <?= $warnPct ?>% ngân sách</h4>
    <p>Bạn còn <?= formatMoney($warnRem) ?>. Hãy cân nhắc trước lần mua tiếp theo.</p>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
