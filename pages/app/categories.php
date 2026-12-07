<?php
// pages/app/categories.php - Quản lý danh mục
$pageTitle = 'moni · Quản lý danh mục';
require_once __DIR__ . '/../../includes/header.php';

$userId = $_SESSION['user_id'];
$tab = $_GET['tab'] ?? 'expense'; // expense or income
$search = trim($_GET['search'] ?? '');
$currentMonth = '2026-11';

// Counts for pill toggle
$expCount = $db->query("SELECT COUNT(*) FROM categories WHERE user_id = {$userId} AND type = 'expense'")->fetchColumn();
$incCount = $db->query("SELECT COUNT(*) FROM categories WHERE user_id = {$userId} AND type = 'income'")->fetchColumn();

// Fetch categories with transaction count and total sum for this month
$sql = "
    SELECT 
        c.*,
        COUNT(t.id) as tx_count,
        COALESCE(SUM(t.amount), 0) as total_amount
    FROM categories c
    LEFT JOIN transactions t ON c.id = t.category_id AND SUBSTR(t.transaction_date, 1, 7) = :month
    WHERE c.user_id = :uid AND c.type = :type
";
if (!empty($search)) {
    $sql .= " AND c.name LIKE :search";
}
$sql .= " GROUP BY c.id ORDER BY c.code_num ASC, c.id ASC";

$stmt = $db->prepare($sql);
$stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
$stmt->bindValue(':month', $currentMonth, PDO::PARAM_STR);
$stmt->bindValue(':type', $tab, PDO::PARAM_STR);
if (!empty($search)) {
    $stmt->bindValue(':search', '%' . $search . '%', PDO::PARAM_STR);
}
$stmt->execute();
$categories = $stmt->fetchAll();
?>

<div class="page-title-row">
    <div>
        <h1>Quản lý danh mục</h1>
        <div class="page-subtitle">Sắp xếp thu chi theo cách của bạn.</div>
    </div>
    <div class="page-actions">
        <button class="btn btn-primary" onclick="openModal('addCategoryModal')">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                <line x1="12" y1="5" x2="12" y2="19"></line>
                <line x1="5" y1="12" x2="19" y2="12"></line>
            </svg>
            <span>Thêm danh mục</span>
        </button>
    </div>
</div>

<!-- Controls: Pill Switcher & Search Bar -->
<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 16px;">
    <div class="pill-toggle">
        <a href="<?= url('pages/app/categories.php?tab=expense') ?>" class="pill-toggle-btn <?= $tab === 'expense' ? 'active' : '' ?>">
            Chi tiêu (<?= $expCount ?>)
        </a>
        <a href="<?= url('pages/app/categories.php?tab=income') ?>" class="pill-toggle-btn <?= $tab === 'income' ? 'active' : '' ?>">
            Thu nhập (<?= $incCount ?>)
        </a>
    </div>

    <form method="GET" action="<?= url('pages/app/categories.php') ?>" style="min-width: 280px;">
        <input type="hidden" name="tab" value="<?= htmlspecialchars($tab) ?>">
        <div class="search-input-wrap">
            <svg class="search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
            </svg>
            <input type="text" name="search" placeholder="Tìm kiếm danh mục..." value="<?= htmlspecialchars($search) ?>" onchange="this.form.submit()">
        </div>
    </form>
</div>

<div style="font-size: 11px; font-weight: 700; color: var(--text-muted); letter-spacing: 0.6px; text-transform: uppercase; margin-bottom: 16px;">
    DANH MỤC <?= $tab === 'expense' ? 'CHI TIÊU' : 'THU NHẬP' ?>
</div>

<!-- Category Cards Grid -->
<div class="card-grid-3">
    <?php foreach ($categories as $cat): ?>
        <div class="item-box-card">
            <div class="card-top-row">
                <div style="display: flex; gap: 12px; align-items: center;">
                    <div class="item-code-tag"><?= htmlspecialchars($cat['code_num'] ?? '01') ?></div>
                    <div class="item-name-group">
                        <h4><?= htmlspecialchars($cat['name']) ?></h4>
                        <p><?= $cat['tx_count'] ?> giao dịch</p>
                    </div>
                </div>
                <div class="dropdown-wrap">
                    <button type="button" class="btn-icon-more">&bull;&bull;&bull;</button>
                    <div class="dropdown-menu-list">
                        <a href="<?= url('pages/app/transactions.php?category=' . $cat['id']) ?>">Xem giao dịch</a>
                        <a href="javascript:void(0)" onclick="openModal('addTransactionModal'); setTransactionType('<?= $cat['type'] ?>');">Thêm khoản này</a>
                        <a href="<?= url('api/category_actions.php?action=delete&id=' . $cat['id']) ?>" class="item-danger" onclick="return confirm('Xóa danh mục này?')">Xóa danh mục</a>
                    </div>
                </div>
            </div>

            <div>
                <span class="card-period-label">Tháng này</span>
                <div class="card-bottom-amount">
                    <?= formatMoney($cat['total_amount']) ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<!-- Mint Tip Banner -->
<div class="mint-insight-card" style="margin-top: 32px; padding: 20px 24px;">
    <h4 style="font-size: 15px; font-weight: 700; color: var(--primary-darkest); margin-bottom: 4px;">
        Mọi khoản chi đều có một nơi để thuộc về.
    </h4>
    <p style="font-size: 13.5px; color: var(--text-secondary); margin: 0;">
        Tạo danh mục riêng để báo cáo phản ánh đúng thói quen và ưu tiên của bạn.
    </p>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
