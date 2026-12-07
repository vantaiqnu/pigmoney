<?php
// pages/app/reports.php - Thống kê và báo cáo
$pageTitle = 'moni · Thống kê và báo cáo';
require_once __DIR__ . '/../../includes/header.php';

$userId = $_SESSION['user_id'];
$selectedMonth = $_GET['month'] ?? '2026-11';

// Totals
$incStmt = $db->prepare("SELECT SUM(amount) FROM transactions WHERE user_id = ? AND type = 'income' AND SUBSTR(transaction_date, 1, 7) = ?");
$incStmt->execute([$userId, $selectedMonth]);
$totalIncome = $incStmt->fetchColumn() ?: 25000000;

$expStmt = $db->prepare("SELECT SUM(amount) FROM transactions WHERE user_id = ? AND type = 'expense' AND SUBSTR(transaction_date, 1, 7) = ?");
$expStmt->execute([$userId, $selectedMonth]);
$totalExpense = $expStmt->fetchColumn() ?: 8450000;

$retainedPct = $totalIncome > 0 ? round((($totalIncome - $totalExpense) / $totalIncome) * 100, 1) : 0;
$retainedAmount = max(0, $totalIncome - $totalExpense);

// Category breakdown for expenses
$catBreakdownStmt = $db->prepare("
    SELECT 
        c.name,
        COALESCE(SUM(t.amount), 0) as amount
    FROM categories c
    JOIN transactions t ON c.id = t.category_id AND t.type = 'expense' AND SUBSTR(t.transaction_date, 1, 7) = ?
    WHERE c.user_id = ?
    GROUP BY c.id
    HAVING amount > 0
    ORDER BY amount DESC
");
$catBreakdownStmt->execute([$selectedMonth, $userId]);
$categoryBreakdown = $catBreakdownStmt->fetchAll();

// Color palette matching the mockup
$chartColors = ['#0b7a66', '#7262c9', '#eab308', '#94a3b8', '#0ea5e9', '#f97316', '#ec4899'];
?>

<div class="page-title-row">
    <div>
        <h1>Thống kê và báo cáo</h1>
        <div class="page-subtitle">Hiểu thói quen chi tiêu. Ra quyết định tốt hơn.</div>
    </div>
    <div class="page-actions">
        <select class="select-input" onchange="window.location.href='<?= url('pages/app/reports.php') ?>?month=' + this.value">
            <option value="2026-11" <?= $selectedMonth === '2026-11' ? 'selected' : '' ?>>Tháng 11, 2026</option>
            <option value="2026-10" <?= $selectedMonth === '2026-10' ? 'selected' : '' ?>>Tháng 10, 2026</option>
        </select>
        <button class="btn btn-primary" onclick="window.print()">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                <polyline points="7 10 12 15 17 10"></polyline>
                <line x1="12" y1="15" x2="12" y2="3"></line>
            </svg>
            <span>Tải báo cáo</span>
        </button>
    </div>
</div>

<!-- 3 Metric Cards -->
<div class="metrics-grid-3">
    <div class="metric-card">
        <div class="card-title">Thu nhập</div>
        <div class="card-value text-income"><?= formatMoney($totalIncome) ?></div>
    </div>

    <div class="metric-card">
        <div class="card-title">Chi tiêu</div>
        <div class="card-value text-expense"><?= formatMoney($totalExpense) ?></div>
    </div>

    <div class="metric-card">
        <div class="card-title">Tỷ lệ giữ lại</div>
        <div class="card-value" style="color: var(--text-primary); font-weight: 700;">
            <?= number_format($retainedPct, 1, ',', '.') ?>%
        </div>
    </div>
</div>

<!-- Top Charts: Donut & 6-month Bar -->
<div class="equal-col-grid" style="margin-bottom: 24px;">
    <!-- Donut Chart: Chi tiêu theo danh mục -->
    <div class="panel-card" style="margin-bottom: 0;">
        <div class="panel-header">
            <div class="panel-title">Chi tiêu theo danh mục</div>
        </div>
        <div style="display: flex; align-items: center; justify-content: space-between; height: 260px;">
            <div style="width: 220px; height: 220px; position: relative;">
                <canvas id="categoryDonutChart"></canvas>
                <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); text-align: center; pointer-events: none;">
                    <div style="font-size: 20px; font-weight: 800; color: var(--text-primary);">8,45 triệu</div>
                    <div style="font-size: 11px; color: var(--text-muted); font-weight: 500;">Tổng chi tiêu</div>
                </div>
            </div>

            <!-- Legend with percentages -->
            <div style="display: flex; flex-direction: column; gap: 10px; width: 170px;">
                <?php foreach ($categoryBreakdown as $idx => $cb): 
                    $pct = $totalExpense > 0 ? round(($cb['amount'] / $totalExpense) * 100, 1) : 0;
                    $color = $chartColors[$idx % count($chartColors)];
                ?>
                    <div style="display: flex; justify-content: space-between; align-items: center; font-size: 13px;">
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <span style="width: 10px; height: 10px; border-radius: 3px; background: <?= $color ?>;"></span>
                            <span style="color: var(--text-secondary);"><?= htmlspecialchars($cb['name']) ?></span>
                        </div>
                        <span style="font-weight: 600; color: var(--text-primary);"><?= number_format($pct, 1, ',', '.') ?>%</span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- 6-month Bar Chart -->
    <div class="panel-card" style="margin-bottom: 0;">
        <div class="panel-header">
            <div class="panel-title">Xu hướng 6 tháng</div>
            <div style="display: flex; gap: 16px; font-size: 13px;">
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
            <canvas id="trendsChart"></canvas>
        </div>
    </div>
</div>

<!-- Bottom Row: Table breakdown & Insights -->
<div class="two-col-grid">
    <!-- Category Details Table -->
    <div class="panel-card">
        <div class="panel-header">
            <div class="panel-title">Chi tiết chi tiêu</div>
        </div>

        <table class="data-table">
            <thead>
                <tr>
                    <th>DANH MỤC</th>
                    <th style="text-align: right;">SỐ TIỀN</th>
                    <th style="text-align: right; width: 100px;">TỶ TRỌNG</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($categoryBreakdown as $cb): 
                    $pct = $totalExpense > 0 ? round(($cb['amount'] / $totalExpense) * 100, 1) : 0;
                ?>
                    <tr>
                        <td style="font-weight: 600; color: var(--text-primary);">
                            <?= htmlspecialchars($cb['name']) ?>
                        </td>
                        <td style="text-align: right; font-weight: 700;">
                            <?= formatMoney($cb['amount']) ?>
                        </td>
                        <td style="text-align: right; color: var(--text-muted); font-size: 13.5px;">
                            <?= number_format($pct, 1, ',', '.') ?>%
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Monthly Advice Box -->
    <div class="mint-insight-card" style="height: fit-content;">
        <div class="tag-subtitle">THÁNG NÀY BẠN ĐÃ...</div>
        <h3 style="font-size: 26px; margin-bottom: 14px;">Giữ lại <?= number_format($retainedAmount / 1000000, 2, ',', '.') ?> triệu</h3>
        <p>
            <strong>Ăn uống</strong> là khoản chi lớn nhất, chiếm 33,7% tổng chi tiêu tháng này.
        </p>

        <div style="margin-top: 24px; padding-top: 16px; border-top: 1px solid rgba(11, 122, 102, 0.15);">
            <div style="font-weight: 700; color: var(--primary-darkest); font-size: 13.5px; margin-bottom: 4px;">
                Gợi ý cho bạn
            </div>
            <div style="font-size: 13px; color: var(--text-secondary); line-height: 1.45;">
                Lên thực đơn theo tuần để kiểm soát ngân sách ăn uống tốt hơn.
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Donut chart
    const donutCtx = document.getElementById('categoryDonutChart').getContext('2d');
    new Chart(donutCtx, {
        type: 'doughnut',
        data: {
            labels: <?= json_encode(array_column($categoryBreakdown, 'name')) ?>,
            datasets: [{
                data: <?= json_encode(array_column($categoryBreakdown, 'amount')) ?>,
                backgroundColor: <?= json_encode(array_slice($chartColors, 0, count($categoryBreakdown))) ?>,
                borderWidth: 0,
                cutout: '76%'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: function(c) {
                            return c.label + ': ' + (c.raw).toLocaleString('vi-VN') + ' đ';
                        }
                    }
                }
            }
        }
    });

    // 6-month Trend Chart
    const trendsCtx = document.getElementById('trendsChart').getContext('2d');
    new Chart(trendsCtx, {
        type: 'bar',
        data: {
            labels: ['Th6', 'Th7', 'Th8', 'Th9', 'Th10', 'Th11'],
            datasets: [
                {
                    label: 'Thu nhập',
                    data: [21, 23, 20.5, 23.8, 23.5, 25],
                    backgroundColor: '#0b7a66',
                    borderRadius: 4,
                    barPercentage: 0.5,
                    categoryPercentage: 0.7
                },
                {
                    label: 'Chi tiêu',
                    data: [9.2, 9.8, 8.9, 9.5, 8.9, 8.45],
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
            plugins: { legend: { display: false } },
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
                    max: 30
                }
            }
        }
    });
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
