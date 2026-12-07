<?php
// includes/sidebar.php
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<aside class="sidebar">
    <a href="<?= url('pages/app/dashboard.php') ?>" class="sidebar-logo">
        <div class="logo-icon">m</div>
        <div class="logo-text">moni</div>
    </a>

    <div class="sidebar-section-title">TÀI CHÍNH CÁ NHÂN</div>

    <ul class="sidebar-menu">
        <li>
            <a href="<?= url('pages/app/dashboard.php') ?>" class="<?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">
                <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="3" width="7" height="7" rx="1.5"></rect>
                    <rect x="14" y="3" width="7" height="7" rx="1.5"></rect>
                    <rect x="14" y="14" width="7" height="7" rx="1.5"></rect>
                    <rect x="3" y="14" width="7" height="7" rx="1.5"></rect>
                </svg>
                <span>Tổng quan</span>
            </a>
        </li>
        <li>
            <a href="<?= url('pages/app/transactions.php') ?>" class="<?= $currentPage === 'transactions.php' ? 'active' : '' ?>">
                <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M7 16l-4-4m0 0l4-4m-4 4h18M17 8l4 4m0 0l-4 4m4-4H3"></path>
                </svg>
                <span>Giao dịch</span>
            </a>
        </li>
        <li>
            <a href="<?= url('pages/app/categories.php') ?>" class="<?= $currentPage === 'categories.php' ? 'active' : '' ?>">
                <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="3" width="7" height="7" rx="1"></rect>
                    <rect x="14" y="3" width="7" height="7" rx="1"></rect>
                    <rect x="14" y="14" width="7" height="7" rx="1"></rect>
                    <rect x="3" y="14" width="7" height="7" rx="1"></rect>
                </svg>
                <span>Danh mục</span>
            </a>
        </li>
        <li>
            <a href="<?= url('pages/app/wallets.php') ?>" class="<?= $currentPage === 'wallets.php' ? 'active' : '' ?>">
                <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a8 8 0 0 1-8 8H6a2 2 0 0 1-2-2V7"></path>
                    <circle cx="18" cy="14" r="1"></circle>
                </svg>
                <span>Ví tiền</span>
            </a>
        </li>
        <li>
            <a href="<?= url('pages/app/budgets.php') ?>" class="<?= $currentPage === 'budgets.php' ? 'active' : '' ?>">
                <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M21.21 15.89A10 10 0 1 1 8 2.83"></path>
                    <path d="M22 12A10 10 0 0 0 12 2v10z"></path>
                </svg>
                <span>Ngân sách</span>
            </a>
        </li>
        <li>
            <a href="<?= url('pages/app/reports.php') ?>" class="<?= $currentPage === 'reports.php' ? 'active' : '' ?>">
                <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="18" y1="20" x2="18" y2="10"></line>
                    <line x1="12" y1="20" x2="12" y2="4"></line>
                    <line x1="6" y1="20" x2="6" y2="14"></line>
                </svg>
                <span>Thống kê & báo cáo</span>
            </a>
        </li>
        <li>
            <a href="<?= url('pages/app/recurring.php') ?>" class="<?= $currentPage === 'recurring.php' ? 'active' : '' ?>">
                <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M21.5 2v6h-6M2.5 22v-6h6M2 11.5a10 10 0 0 1 18.8-4.3M22 12.5a10 10 0 0 1-18.8 4.2"></path>
                </svg>
                <span>Giao dịch định kỳ</span>
            </a>
        </li>
        <li>
            <a href="<?= url('pages/app/account.php') ?>" class="<?= $currentPage === 'account.php' ? 'active' : '' ?>">
                <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                    <circle cx="12" cy="7" r="4"></circle>
                </svg>
                <span>Tài khoản</span>
            </a>
        </li>
    </ul>

    <div class="sidebar-bottom">
        <div class="sidebar-promo-card">
            <h4>Một chút mỗi ngày</h4>
            <p>Ghi chép hôm nay, an tâm ngày mai.</p>
        </div>

        <div class="sidebar-footer-links">
            <a href="javascript:void(0)" onclick="alert('Trung tâm hỗ trợ moni: Hỗ trợ trực tuyến 24/7 qua email support@moni.app')">Trợ giúp & hỗ trợ</a>
            <a href="javascript:void(0)" onclick="openModal('logoutModal')">
                Đăng xuất
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M7 17l9.2-9.2M17 17V7H7"></path>
                </svg>
            </a>
        </div>
    </div>
</aside>
