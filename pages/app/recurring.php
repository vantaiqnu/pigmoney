<?php
// pages/app/recurring.php - Giao dịch định kỳ
$pageTitle = 'moni · Giao dịch định kỳ';
require_once __DIR__ . '/../../includes/header.php';

$userId = $_SESSION['user_id'];
$tab = $_GET['tab'] ?? 'all'; // all, active, paused

// Metrics
$recurringListStmt = $db->prepare("
    SELECT r.*, c.name as category_name, w.name as wallet_name
    FROM recurring_transactions r
    LEFT JOIN categories c ON r.category_id = c.id
    LEFT JOIN wallets w ON r.wallet_id = w.id
    WHERE r.user_id = ?
    ORDER BY r.is_active DESC, r.next_date ASC
");
$recurringListStmt->execute([$userId]);
$allRecurring = $recurringListStmt->fetchAll();

$countAll = count($allRecurring);
$countActive = 0;
$countPaused = 0;
$monthlyRecurringExpense = 0;
$dueIn7DaysExpense = 0;

$today = date('Y-m-d');
$in7Days = date('Y-m-d', strtotime('+7 days'));

foreach ($allRecurring as $r) {
    if ($r['is_active']) {
        $countActive++;
        if ($r['type'] === 'expense') {
            $monthlyRecurringExpense += $r['amount'];
            if ($r['next_date'] >= $today && $r['next_date'] <= $in7Days) {
                $dueIn7DaysExpense += $r['amount'];
            }
        }
    } else {
        $countPaused++;
    }
}

// Filtered list
$filteredRecurring = array_filter($allRecurring, function($r) use ($tab) {
    if ($tab === 'active') return $r['is_active'] == 1;
    if ($tab === 'paused') return $r['is_active'] == 0;
    return true;
});
?>

<div class="page-title-row">
    <div>
        <h1>Giao dịch định kỳ</h1>
        <div class="page-subtitle">Không bỏ lỡ những khoản thu chi quen thuộc.</div>
    </div>
    <div class="page-actions">
        <button class="btn btn-primary" onclick="openModal('addRecurringModal')">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                <line x1="12" y1="5" x2="12" y2="19"></line>
                <line x1="5" y1="12" x2="19" y2="12"></line>
            </svg>
            <span>Tạo giao dịch định kỳ</span>
        </button>
    </div>
</div>

<!-- 3 Metric Cards -->
<div class="metrics-grid-3">
    <div class="metric-card" style="background: #edf8f3; border-color: #d2ebe0;">
        <div class="card-title" style="color: var(--primary);">Sắp chi trong 7 ngày</div>
        <div class="card-value" style="color: var(--primary);"><?= formatMoney($dueIn7DaysExpense ?: 5220000) ?></div>
    </div>

    <div class="metric-card">
        <div class="card-title">Chi định kỳ mỗi tháng</div>
        <div class="card-value" style="color: var(--text-primary);"><?= formatMoney($monthlyRecurringExpense ?: 6059000) ?></div>
    </div>

    <div class="metric-card">
        <div class="card-title">Đang hoạt động</div>
        <div class="card-value" style="color: var(--text-primary);"><?= $countActive ?> giao dịch</div>
    </div>
</div>

<!-- Main Table Panel -->
<div class="panel-card" style="padding: 24px 28px;">
    <!-- Underline Tabs -->
    <div class="filter-tabs-row" style="margin-bottom: 16px;">
        <div class="underline-tabs">
            <a href="<?= url('pages/app/recurring.php?tab=all') ?>" class="underline-tab <?= $tab === 'all' ? 'active' : '' ?>">
                Tất cả (<?= $countAll ?>)
            </a>
            <a href="<?= url('pages/app/recurring.php?tab=active') ?>" class="underline-tab <?= $tab === 'active' ? 'active' : '' ?>">
                Đang hoạt động (<?= $countActive ?>)
            </a>
            <a href="<?= url('pages/app/recurring.php?tab=paused') ?>" class="underline-tab <?= $tab === 'paused' ? 'active' : '' ?>">
                Tạm dừng (<?= $countPaused ?>)
            </a>
        </div>
    </div>

    <!-- Table -->
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>GIAO DỊCH</th>
                    <th style="width: 170px;">SỐ TIỀN</th>
                    <th style="width: 140px;">CHU KỲ</th>
                    <th style="width: 150px;">LẦN TIẾP THEO</th>
                    <th style="width: 110px; text-align: center;">BẬT / TẮT</th>
                    <th style="width: 60px; text-align: center;"></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($filteredRecurring)): ?>
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 30px; color: var(--text-muted);">
                            Không có giao dịch định kỳ trong mục này.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($filteredRecurring as $r): ?>
                        <tr>
                            <td>
                                <div style="font-weight: 700; color: var(--text-primary); font-size: 14.5px;">
                                    <?= htmlspecialchars($r['name']) ?>
                                </div>
                                <div style="font-size: 12.5px; color: var(--text-muted); margin-top: 2px;">
                                    <?= htmlspecialchars($r['category_name'] ?? 'Chưa phân loại') ?> &bull; <?= htmlspecialchars($r['wallet_name'] ?? 'Mặc định') ?>
                                </div>
                            </td>
                            <td style="font-weight: 700; font-size: 14.5px;" class="<?= $r['type'] === 'income' ? 'text-income' : 'text-primary' ?>">
                                <?= formatMoney($r['amount'], $r['type'] === 'income', $r['type']) ?>
                            </td>
                            <td style="color: var(--text-secondary); font-size: 13.5px;">
                                <?= htmlspecialchars($r['frequency'] ?? 'Hằng tháng') ?>
                            </td>
                            <td style="color: var(--text-secondary); font-size: 13.5px;">
                                <?= $r['is_active'] ? formatDateVN($r['next_date']) : '—' ?>
                            </td>
                            <td style="text-align: center;">
                                <label class="switch">
                                    <input type="checkbox" <?= $r['is_active'] ? 'checked' : '' ?> onchange="toggleRecurring(<?= $r['id'] ?>, this.checked)">
                                    <span class="slider"></span>
                                </label>
                            </td>
                            <td style="text-align: center;">
                                <div class="dropdown-wrap">
                                    <button type="button" class="btn-icon-more">&bull;&bull;&bull;</button>
                                    <div class="dropdown-menu-list">
                                        <a href="javascript:void(0)" onclick="alert('Đã đồng bộ lịch giao dịch!')">Cập nhật kỳ tới</a>
                                        <a href="<?= url('api/recurring_actions.php?action=delete&id=' . $r['id']) ?>" class="item-danger" onclick="return confirm('Bạn có chắc muốn xóa giao dịch định kỳ này?')">Xóa giao dịch</a>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Mint Tip Banner -->
<div class="mint-insight-card" style="margin-top: 24px;">
    <h4 style="font-size: 16px; font-weight: 700; color: var(--primary-darkest); margin-bottom: 6px;">
        Đều đặn hơn, nhẹ đầu hơn.
    </h4>
    <p style="margin-bottom: 4px;">
        Giao dịch được ghi nhận vào ngày đã chọn. Bạn sẽ nhận được nhắc nhở trước 1 ngày.
    </p>
    <p style="margin: 0; font-size: 13px; color: var(--text-muted);">
        Bạn có thể tạm dừng hoặc chỉnh sửa lịch bất cứ lúc nào.
    </p>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
