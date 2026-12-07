<?php
// pages/app/wallets.php - Quản lý ví tiền
$pageTitle = 'moni · Quản lý ví tiền';
require_once __DIR__ . '/../../includes/header.php';

$userId = $_SESSION['user_id'];

// Fetch wallets
$wallets = $db->query("SELECT * FROM wallets WHERE user_id = {$userId} ORDER BY id ASC")->fetchAll();
$totalBalance = array_sum(array_column($wallets, 'balance'));
$activeCount = count($wallets);

// Net change this month
$netChange = 16550000;
$startMonthBalance = $totalBalance - $netChange;

// Fetch transfers
$transfersStmt = $db->prepare("
    SELECT tr.*, fw.name as from_name, tw.name as to_name
    FROM transfers tr
    LEFT JOIN wallets fw ON tr.from_wallet_id = fw.id
    LEFT JOIN wallets tw ON tr.to_wallet_id = tw.id
    WHERE tr.user_id = ?
    ORDER BY tr.transfer_date DESC, tr.id DESC
");
$transfersStmt->execute([$userId]);
$transfers = $transfersStmt->fetchAll();
?>

<div class="page-title-row">
    <div>
        <h1>Quản lý ví tiền</h1>
        <div class="page-subtitle">Theo dõi số dư trên mọi tài khoản.</div>
    </div>
    <div class="page-actions">
        <button class="btn btn-outline" onclick="openModal('transferModal')">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M7 16l-4-4m0 0l4-4m-4 4h18M17 8l4 4m0 0l-4 4m4-4H3"></path>
            </svg>
            <span>Chuyển tiền</span>
        </button>
        <button class="btn btn-primary" onclick="openModal('addWalletModal')">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                <line x1="12" y1="5" x2="12" y2="19"></line>
                <line x1="5" y1="12" x2="19" y2="12"></line>
            </svg>
            <span>Thêm ví tiền</span>
        </button>
    </div>
</div>

<!-- Big Top Summary Card -->
<div class="panel-card" style="display: flex; justify-content: space-between; align-items: center; padding: 24px 32px; margin-bottom: 24px;">
    <div>
        <div style="font-size: 13px; color: var(--text-muted); font-weight: 500; margin-bottom: 6px;">
            Tổng số dư &bull; <?= $activeCount ?> ví đang hoạt động
        </div>
        <div style="font-size: 34px; font-weight: 800; color: var(--text-primary); letter-spacing: -0.5px;">
            <?= formatMoney($totalBalance) ?>
        </div>
    </div>
    <div style="display: flex; gap: 48px; text-align: right;">
        <div>
            <div style="font-size: 13px; color: var(--text-muted); margin-bottom: 6px;">Số dư đầu tháng</div>
            <div style="font-size: 20px; font-weight: 700; color: var(--text-primary);"><?= formatMoney($startMonthBalance) ?></div>
        </div>
        <div>
            <div style="font-size: 13px; color: var(--text-muted); margin-bottom: 6px;">Biến động tháng này</div>
            <div style="font-size: 20px; font-weight: 700; color: var(--income-green);">+<?= formatMoney($netChange) ?></div>
        </div>
    </div>
</div>

<!-- Wallet Cards Grid -->
<div class="card-grid-4">
    <?php foreach ($wallets as $w): 
        $themeClass = 'wallet-card-' . ($w['card_theme'] ?? 'dark');
        if ($w['name'] === 'Vietcombank') $themeClass = 'wallet-card-dark';
        elseif ($w['name'] === 'Tiền mặt') $themeClass = 'wallet-card-mint';
        elseif ($w['name'] === 'MoMo') $themeClass = 'wallet-card-pink';
        elseif ($w['name'] === 'Tiết kiệm') $themeClass = 'wallet-card-purple';
    ?>
        <div class="item-box-card <?= $themeClass ?>" style="min-height: 160px; display: flex; flex-direction: column; justify-content: space-between;">
            <div>
                <div class="card-top-row">
                    <div>
                        <h4 style="font-size: 17px; font-weight: 700;"><?= htmlspecialchars($w['name']) ?></h4>
                        <p style="font-size: 12px;"><?= htmlspecialchars($w['type_label']) ?></p>
                    </div>
                    <div class="dropdown-wrap">
                        <button type="button" class="btn-icon-more">&bull;&bull;&bull;</button>
                        <div class="dropdown-menu-list">
                            <a href="<?= url('pages/app/transactions.php?wallet=' . $w['id']) ?>">Xem lịch sử ví</a>
                            <a href="javascript:void(0)" onclick="openModal('transferModal')">Chuyển tiền</a>
                        </div>
                    </div>
                </div>

                <div style="font-size: 10px; font-weight: 700; letter-spacing: 0.6px; text-transform: uppercase; margin-top: 10px; opacity: 0.8;">
                    SỐ DƯ HIỆN TẠI
                </div>
                <div class="card-bottom-amount" style="font-size: 22px; margin-top: 2px;">
                    <?= formatMoney($w['balance']) ?>
                </div>
            </div>

            <div style="font-size: 12px; margin-top: 14px; opacity: 0.8;">
                <?= !empty($w['account_number']) ? '&bull;&bull;&bull;&bull; ' . htmlspecialchars($w['account_number']) : htmlspecialchars($w['note'] ?? '') ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<!-- 2-Column Bottom Layout: Transfers & Asset Allocation -->
<div class="two-col-grid">
    <!-- Left: Transfers -->
    <div class="panel-card">
        <div class="panel-header" style="margin-bottom: 8px;">
            <div>
                <div class="panel-title">Chuyển tiền giữa các ví</div>
                <div style="font-size: 13px; color: var(--text-muted); margin-top: 2px;">
                    Các khoản này không tính vào thu nhập hoặc chi tiêu.
                </div>
            </div>
        </div>

        <div style="margin-top: 16px;">
            <?php if (empty($transfers)): ?>
                <div style="color: var(--text-muted); text-align: center; padding: 20px;">Chưa có giao dịch chuyển tiền nào.</div>
            <?php else: ?>
                <?php foreach ($transfers as $index => $tr): ?>
                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 14px 0; <?= $index > 0 ? 'border-top: 1px solid var(--border-color);' : '' ?>">
                        <div>
                            <div style="font-weight: 600; font-size: 14px; color: var(--text-primary); margin-bottom: 2px;">
                                <?= htmlspecialchars($tr['from_name']) ?> &rarr; <?= htmlspecialchars($tr['to_name']) ?>
                            </div>
                            <div style="font-size: 12.5px; color: var(--text-muted);">
                                <?= htmlspecialchars($tr['note'] ?? 'Chuyển tiền nội bộ') ?>
                            </div>
                        </div>
                        <div style="text-align: right;">
                            <div style="font-weight: 700; font-size: 14.5px; color: var(--text-primary);">
                                <?= formatMoney($tr['amount']) ?>
                            </div>
                            <div style="font-size: 12px; color: var(--text-hint); margin-top: 2px;">
                                <?= formatDateVN($tr['transfer_date']) ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Right: Asset Allocation -->
    <div class="panel-card">
        <div class="panel-header">
            <div class="panel-title">Phân bổ tài sản</div>
        </div>

        <div style="display: flex; flex-direction: column; gap: 18px; margin-top: 8px;">
            <?php foreach ($wallets as $w): 
                $pct = $totalBalance > 0 ? round(($w['balance'] / $totalBalance) * 100, 1) : 0;
                $barColor = 'fill-green';
                if ($w['name'] === 'Tiền mặt') $barColor = 'fill-orange';
                elseif ($w['name'] === 'MoMo') $barColor = 'fill-red';
                elseif ($w['name'] === 'Tiết kiệm') $barColor = 'fill-purple';
            ?>
                <div>
                    <div style="display: flex; justify-content: space-between; font-size: 13.5px; font-weight: 600; margin-bottom: 6px;">
                        <span style="color: var(--text-secondary);"><?= htmlspecialchars($w['name']) ?></span>
                        <span style="color: var(--text-primary); font-weight: 700;"><?= number_format($pct, 1, ',', '.') ?>%</span>
                    </div>
                    <div class="progress-container" style="height: 6px; margin: 0;">
                        <div class="progress-fill <?= $barColor ?>" style="width: <?= min(100, $pct) ?>%;"></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
