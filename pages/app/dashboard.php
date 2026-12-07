<?php
// pages/app/dashboard.php - Tổng quan tài chính
$pageTitle = 'moni · Tổng quan tài chính';
require_once __DIR__ . '/../../includes/header.php';

$userId = $_SESSION['user_id'];

// Total assets from wallets
$totalAssets = $db->query("SELECT SUM(balance) FROM wallets WHERE user_id = {$userId}")->fetchColumn() ?: 0;

// Monthly Income & Expense
$selectedMonth = $_GET['month'] ?? '2026-11';

$incStmt = $db->prepare("SELECT SUM(amount) FROM transactions WHERE user_id = ? AND type = 'income' AND SUBSTR(transaction_date, 1, 7) = ?");
$incStmt->execute([$userId, $selectedMonth]);
$monthlyIncome = $incStmt->fetchColumn() ?: 0;

$expStmt = $db->prepare("SELECT SUM(amount) FROM transactions WHERE user_id = ? AND type = 'expense' AND SUBSTR(transaction_date, 1, 7) = ?");
$expStmt->execute([$userId, $selectedMonth]);
$monthlyExpense = $expStmt->fetchColumn() ?: 0;

// Dynamic 6-Month Cashflow calculation from database
$cashflowMonths = [];
$incomeData = [];
$expenseData = [];
$baseDate = strtotime(($selectedMonth ?: date('Y-m')) . '-01');

for ($i = 5; $i >= 0; $i--) {
    $mTime = strtotime("-$i months", $baseDate);
    $mStr = date('Y-m', $mTime);
    $cashflowMonths[] = 'Th' . (int)date('m', $mTime);

    $incQ = $db->prepare("SELECT COALESCE(SUM(amount), 0) FROM transactions WHERE user_id = ? AND type = 'income' AND SUBSTR(transaction_date, 1, 7) = ?");
    $incQ->execute([$userId, $mStr]);
    $incomeData[] = round((float)$incQ->fetchColumn() / 1000000, 2);

    $expQ = $db->prepare("SELECT COALESCE(SUM(amount), 0) FROM transactions WHERE user_id = ? AND type = 'expense' AND SUBSTR(transaction_date, 1, 7) = ?");
    $expQ->execute([$userId, $mStr]);
    $expenseData[] = round((float)$expQ->fetchColumn() / 1000000, 2);
}

$chartMaxY = max(5, ceil(max(array_merge($incomeData, $expenseData, [0])) * 1.25));

// Recent transactions (last 3)
$recentStmt = $db->prepare("
    SELECT t.*, c.name as category_name, w.name as wallet_name
    FROM transactions t
    LEFT JOIN categories c ON t.category_id = c.id
    LEFT JOIN wallets w ON t.wallet_id = w.id
    WHERE t.user_id = ?
    ORDER BY t.transaction_date DESC, t.id DESC
    LIMIT 3
");
$recentStmt->execute([$userId]);
$recentTransactions = $recentStmt->fetchAll();

// Total transactions count
$totalTxCount = $db->query("SELECT COUNT(*) FROM transactions WHERE user_id = {$userId}")->fetchColumn() ?: 0;

// Budget summary
$totalBudgetLimit = $db->query("SELECT SUM(amount_limit) FROM budgets WHERE user_id = {$userId}")->fetchColumn() ?: 15000000;
$budgetRemaining = max(0, $totalBudgetLimit - $monthlyExpense);
$savingsRate = $monthlyIncome > 0 ? round((($monthlyIncome - $monthlyExpense) / $monthlyIncome) * 100) : 0;
?>

<?php if ($totalTxCount == 0): ?>
    <div style="background: #eaf4ef; border: 1px solid #cce5d9; border-radius: var(--radius-md); padding: 16px 20px; margin-bottom: 24px; display: flex; justify-content: space-between; align-items: center; flex-wrap: gap: 12px;">
        <div>
            <h4 style="color: var(--primary-darkest); font-size: 15px; font-weight: 700; margin-bottom: 2px;">
                👋 Chào mừng bạn đến với moni!
            </h4>
            <p style="color: var(--text-secondary); font-size: 13.5px; margin: 0;">
                Tài khoản mới của bạn đã sẵn sàng. Hãy thêm giao dịch đầu tiên hoặc nhấn "Nạp dữ liệu mẫu" để xem demo đầy đủ.
            </p>
        </div>
        <div style="display: flex; gap: 8px;">
            <a href="<?= url('api/demo_seed.php') ?>" class="btn btn-primary" style="font-size: 13px; padding: 8px 16px;">
                ⚡ Nạp dữ liệu mẫu
            </a>
        </div>
    </div>
<?php endif; ?>

<div class="page-title-row">
    <div>
        <h1>Tổng quan tài chính</h1>
        <div class="page-subtitle">Chủ động hôm nay, vững vàng ngày mai.</div>
    </div>
    <div class="page-actions">
        <select class="select-input" onchange="window.location.href='<?= url('pages/app/dashboard.php') ?>?month=' + this.value">
            <option value="2026-11" <?= $selectedMonth === '2026-11' ? 'selected' : '' ?>>Tháng 11, 2026</option>
            <option value="2026-10" <?= $selectedMonth === '2026-10' ? 'selected' : '' ?>>Tháng 10, 2026</option>
            <option value="2026-09" <?= $selectedMonth === '2026-09' ? 'selected' : '' ?>>Tháng 09, 2026</option>
        </select>
        <button class="btn btn-primary" onclick="openModal('addTransactionModal')">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                <line x1="12" y1="5" x2="12" y2="19"></line>
                <line x1="5" y1="12" x2="19" y2="12"></line>
            </svg>
            <span>Thêm giao dịch</span>
        </button>
    </div>
</div>

<!-- 3 Main Metric Cards -->
<div class="metrics-grid-3">
    <div class="metric-card card-dark">
        <div class="card-title">Tổng tài sản</div>
        <div class="card-value"><?= formatMoney($totalAssets) ?></div>
        <div class="card-trend trend-up">
            <span>↗</span> +12,8% so với tháng trước
        </div>
    </div>

    <div class="metric-card">
        <div class="card-title">Thu nhập tháng này</div>
        <div class="card-value text-income"><?= formatMoney($monthlyIncome) ?></div>
        <div class="card-trend trend-up">
            <span>↗</span> +8,7% so với tháng trước
        </div>
    </div>

    <div class="metric-card">
        <div class="card-title">Chi tiêu tháng này</div>
        <div class="card-value text-expense"><?= formatMoney($monthlyExpense) ?></div>
        <div class="card-trend trend-down">
            <span>↘</span> -5,2% so với tháng trước
        </div>
    </div>
</div>

<!-- 2-Column Content Section -->
<div class="two-col-grid">
    <!-- Left Column: Chart & Recent Transactions -->
    <div>
        <!-- 6 Month Cashflow Chart -->
        <div class="panel-card">
            <div class="panel-header">
                <div class="panel-title">Dòng tiền 6 tháng</div>
                <div style="display: flex; gap: 16px; font-size: 13px; font-weight: 500;">
                    <div style="display: flex; align-items: center; gap: 6px;">
                        <span style="width: 10px; height: 10px; border-radius: 50%; background: #0b7a66;"></span>
                        <span style="color: var(--text-muted);">Thu nhập</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 6px;">
                        <span style="width: 10px; height: 10px; border-radius: 50%; background: #7262c9;"></span>
                        <span style="color: var(--text-muted);">Chi tiêu</span>
                    </div>
                </div>
            </div>
            <div style="height: 240px; position: relative;">
                <canvas id="cashflowChart"></canvas>
            </div>
        </div>

        <!-- Recent Transactions -->
        <div class="panel-card">
            <div class="panel-header">
                <div class="panel-title">Giao dịch gần đây</div>
                <a href="<?= url('pages/app/transactions.php') ?>" class="panel-action-link">
                    Xem tất cả &rarr;
                </a>
            </div>

            <div style="display: flex; flex-direction: column;">
                <?php if (empty($recentTransactions)): ?>
                    <div style="text-align: center; padding: 28px 16px; color: var(--text-muted);">
                        <p style="margin-bottom: 12px; font-size: 14px;">Chưa có giao dịch nào được ghi nhận.</p>
                        <button class="btn btn-primary" onclick="openModal('addTransactionModal')" style="font-size: 13px; padding: 7px 16px;">
                            + Thêm giao dịch đầu tiên
                        </button>
                    </div>
                <?php else: ?>
                    <?php foreach ($recentTransactions as $index => $t): ?>
                        <div style="display: flex; justify-content: space-between; align-items: center; padding: 14px 0; <?= $index > 0 ? 'border-top: 1px solid var(--border-color);' : '' ?>">
                            <div>
                                <div style="font-weight: 600; font-size: 14.5px; color: var(--text-primary); margin-bottom: 3px;">
                                    <?= htmlspecialchars($t['description']) ?>
                                </div>
                                <div style="font-size: 12.5px; color: var(--text-muted);">
                                    <?= htmlspecialchars($t['category_name'] ?? 'Chưa phân loại') ?> &bull; <?= htmlspecialchars($t['wallet_name'] ?? '') ?>
                                </div>
                            </div>
                            <div style="text-align: right;">
                                <div style="font-weight: 700; font-size: 15px;" class="<?= $t['type'] === 'income' ? 'text-income' : 'text-expense' ?>">
                                    <?= formatMoney($t['amount'], true, $t['type']) ?>
                                </div>
                                <div style="font-size: 12px; color: var(--text-hint); margin-top: 2px;">
                                    <?= $t['transaction_date'] === date('Y-m-d') ? 'Hôm nay' : formatDateVN($t['transaction_date']) ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Right Column: Budget & Financial Insight -->
    <div>
        <!-- Budget Widget -->
        <div class="panel-card">
            <div class="panel-header" style="margin-bottom: 12px;">
                <div class="panel-title">Ngân sách tháng</div>
            </div>

            <div style="font-size: 15px; font-weight: 700; color: var(--text-primary); margin-bottom: 18px;">
                <?= formatMoney($monthlyExpense) ?> / <?= formatMoney($totalBudgetLimit) ?>
            </div>

            <!-- Ăn uống budget bar -->
            <div style="margin-bottom: 18px;">
                <div style="display: flex; justify-content: space-between; font-size: 13.5px; font-weight: 600; margin-bottom: 6px;">
                    <span>Ăn uống</span>
                    <span style="color: var(--text-muted); font-weight: 500;">2,85 / 4 triệu</span>
                </div>
                <div class="progress-container">
                    <div class="progress-fill fill-green" style="width: 71%;"></div>
                </div>
            </div>

            <!-- Mua sắm budget bar -->
            <div style="margin-bottom: 24px;">
                <div style="display: flex; justify-content: space-between; font-size: 13.5px; font-weight: 600; margin-bottom: 6px;">
                    <span>Mua sắm</span>
                    <span style="color: var(--text-muted); font-weight: 500;">1,80 / 2 triệu</span>
                </div>
                <div class="progress-container">
                    <div class="progress-fill fill-orange" style="width: 90%;"></div>
                </div>
            </div>

            <a href="<?= url('pages/app/budgets.php') ?>" class="panel-action-link" style="font-size: 13.5px;">
                Xem tất cả ngân sách &rarr;
            </a>
        </div>

        <!-- Financial Insight (Mint Box) -->
        <div class="mint-insight-card">
            <div class="tag-subtitle">GÓC NHÌN TÀI CHÍNH</div>
            <h3>Bạn đang làm rất tốt!</h3>
            <p>
                Chi tiêu giảm 5,2% so với tháng trước. Bạn còn <strong><?= formatMoney($budgetRemaining) ?></strong> trong ngân sách.
            </p>
            <div class="big-stat-row">
                <div class="big-stat-number"><?= $savingsRate ?>%</div>
                <div class="big-stat-label">thu nhập được giữ lại trong tháng này</div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('cashflowChart').getContext('2d');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: <?= json_encode($cashflowMonths) ?>,
            datasets: [
                {
                    label: 'Thu nhập',
                    data: <?= json_encode($incomeData) ?>,
                    backgroundColor: '#0b7a66',
                    borderRadius: 4,
                    barPercentage: 0.5,
                    categoryPercentage: 0.7
                },
                {
                    label: 'Chi tiêu',
                    data: <?= json_encode($expenseData) ?>,
                    backgroundColor: '#7262c9',
                    borderRadius: 4,
                    barPercentage: 0.5,
                    categoryPercentage: 0.7
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: function(c) {
                            return c.dataset.label + ': ' + c.raw + ' triệu đ';
                        }
                    }
                }
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { color: '#8c94a0', font: { family: 'Plus Jakarta Sans', size: 12 } }
                },
                y: {
                    border: { dash: [4, 4] },
                    grid: { color: '#f1f4f6' },
                    ticks: {
                        color: '#8c94a0',
                        font: { family: 'Plus Jakarta Sans', size: 12 },
                        callback: function(v) { return v + ' tr'; }
                    },
                    min: 0,
                    max: <?= $chartMaxY ?>
                }
            }
        }
    });
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
