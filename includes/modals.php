<?php
// includes/modals.php
if (!isset($db)) {
    require_once __DIR__ . '/../config/database.php';
}

$mUserId = $_SESSION['user_id'] ?? 1;

// Fetch wallets for modal selects
$mWallets = $db->query("SELECT * FROM wallets WHERE user_id = {$mUserId} ORDER BY id ASC")->fetchAll();

// Fetch categories for modal selects
$mExpenseCats = $db->query("SELECT * FROM categories WHERE user_id = {$mUserId} AND type = 'expense' ORDER BY code_num ASC")->fetchAll();
$mIncomeCats = $db->query("SELECT * FROM categories WHERE user_id = {$mUserId} AND type = 'income' ORDER BY code_num ASC")->fetchAll();
$allCategories = array_merge($mExpenseCats, $mIncomeCats);
?>

<!-- 1. Modal Thêm giao dịch (12 · Thêm khoản chi & 13 · Thêm khoản thu) -->
<div class="modal-overlay" id="addTransactionModal">
    <div class="modal-content">
        <div class="modal-header">
            <div>
                <h3>Thêm giao dịch</h3>
                <p>Ghi lại một khoản nhỏ, hiểu thêm dòng tiền.</p>
            </div>
            <button type="button" class="modal-close-btn" onclick="closeModal('addTransactionModal')">Đóng</button>
        </div>

        <form action="<?= url('api/transaction_actions.php') ?>" method="POST">
            <input type="hidden" name="action" value="create">
            <input type="hidden" name="type" id="txTypeInput" value="expense">

            <div class="modal-body">
                <!-- Segmented Tab Toggle -->
                <div class="segmented-switch">
                    <button type="button" class="segmented-btn active" id="txTypeExpenseBtn" onclick="setTransactionType('expense')">Chi tiêu</button>
                    <button type="button" class="segmented-btn" id="txTypeIncomeBtn" onclick="setTransactionType('income')">Thu nhập</button>
                </div>

                <!-- Số tiền input -->
                <label class="form-label">Số tiền</label>
                <div class="amount-input-box expense-mode" id="txAmountBox">
                    <input type="text" name="amount" id="txAmountInput" placeholder="0" required autofocus>
                    <span class="currency-unit">đ</span>
                </div>

                <!-- Danh mục -->
                <div class="form-group">
                    <label class="form-label">Danh mục</label>
                    <select name="category_id" id="txCategorySelect" class="form-select" required>
                        <?php foreach ($allCategories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" data-type="<?= $cat['type'] ?>" <?= $cat['type'] === 'income' ? 'hidden' : '' ?>>
                                <?= htmlspecialchars($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Ví tiền -->
                <div class="form-group">
                    <label class="form-label">Ví tiền</label>
                    <select name="wallet_id" class="form-select" required>
                        <?php foreach ($mWallets as $w): ?>
                            <option value="<?= $w['id'] ?>"><?= htmlspecialchars($w['name']) ?> (<?= formatMoney($w['balance']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Ngày giao dịch -->
                <div class="form-group">
                    <label class="form-label">Ngày giao dịch</label>
                    <input type="date" name="transaction_date" class="form-input" value="<?= date('Y-m-d') ?>" required>
                </div>

                <!-- Ghi chú -->
                <div class="form-group">
                    <label class="form-label">Ghi chú</label>
                    <textarea name="description" class="form-textarea" rows="2" placeholder="Nhập ghi chú cho khoản chi/thu..."></textarea>
                </div>

                <div style="font-size: 12px; color: var(--text-muted); margin-top: 8px;">
                    Thông tin chỉ hiển thị trong tài khoản của bạn.
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" onclick="closeModal('addTransactionModal')">Hủy</button>
                    <button type="submit" class="btn btn-primary" id="txSubmitBtn">Lưu khoản chi</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- 2. Modal Tạo ngân sách mới (14 · Thiết lập ngân sách) -->
<div class="modal-overlay" id="addBudgetModal">
    <div class="modal-content">
        <div class="modal-header">
            <div>
                <h3>Tạo ngân sách mới</h3>
                <p>Chủ động chi tiêu cho những điều quan trọng.</p>
            </div>
            <button type="button" class="modal-close-btn" onclick="closeModal('addBudgetModal')">Đóng</button>
        </div>

        <form action="<?= url('api/budget_actions.php') ?>" method="POST">
            <input type="hidden" name="action" value="create">

            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Tên ngân sách</label>
                    <input type="text" name="name" class="form-input" placeholder="Ví dụ: Ăn uống tháng 12" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Danh mục</label>
                    <select name="category_id" class="form-select" required>
                        <?php foreach ($mExpenseCats as $cat): ?>
                            <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Hạn mức chi tiêu</label>
                    <input type="text" name="amount_limit" id="budgetLimitInput" class="form-input" placeholder="Ví dụ: 4.000.000" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Thời gian</label>
                    <select name="month_year" class="form-select">
                        <option value="2026-11">Tháng 11, 2026</option>
                        <option value="2026-12" selected>Tháng 12, 2026</option>
                        <option value="2027-01">Tháng 01, 2027</option>
                    </select>
                </div>

                <div style="background: #eaf4ef; border-radius: 10px; padding: 12px 16px; margin: 16px 0; font-size: 13px;">
                    <strong style="color: var(--primary);">✓ Nhắc khi đạt 80% hạn mức</strong>
                    <div style="color: var(--text-secondary); margin-top: 2px;">Bạn sẽ nhận thông báo khi chi tiêu sắp vượt ngân sách đã đề ra.</div>
                </div>

                <label style="display: flex; align-items: center; gap: 8px; font-size: 13.5px; cursor: pointer; color: var(--text-primary); margin-bottom: 16px;">
                    <input type="checkbox" name="repeat_monthly" value="1" checked style="accent-color: var(--primary); width: 16px; height: 16px;">
                    <span><strong>Lặp lại ngân sách mỗi tháng</strong> <br><small style="color: var(--text-muted)">Có thể chỉnh sửa hoặc dừng bất cứ lúc nào.</small></span>
                </label>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" onclick="closeModal('addBudgetModal')">Hủy</button>
                    <button type="submit" class="btn btn-primary">Lưu ngân sách</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- 3. Modal Chuyển tiền giữa các ví (Ví tiền screen) -->
<div class="modal-overlay" id="transferModal">
    <div class="modal-content">
        <div class="modal-header">
            <div>
                <h3>Chuyển tiền giữa các ví</h3>
                <p>Các khoản này không tính vào thu nhập hoặc chi tiêu.</p>
            </div>
            <button type="button" class="modal-close-btn" onclick="closeModal('transferModal')">Đóng</button>
        </div>

        <form action="<?= url('api/wallet_actions.php') ?>" method="POST">
            <input type="hidden" name="action" value="transfer">

            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Từ ví</label>
                    <select name="from_wallet_id" class="form-select" required>
                        <?php foreach ($mWallets as $w): ?>
                            <option value="<?= $w['id'] ?>"><?= htmlspecialchars($w['name']) ?> (<?= formatMoney($w['balance']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Đến ví</label>
                    <select name="to_wallet_id" class="form-select" required>
                        <?php foreach ($mWallets as $w): ?>
                            <option value="<?= $w['id'] ?>" <?= $w['name'] === 'Tiền mặt' ? 'selected' : '' ?>><?= htmlspecialchars($w['name']) ?> (<?= formatMoney($w['balance']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Số tiền chuyển</label>
                    <input type="text" name="amount" id="transferAmountInput" class="form-input" placeholder="Ví dụ: 1.000.000" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Ngày chuyển</label>
                    <input type="date" name="transfer_date" class="form-input" value="<?= date('Y-m-d') ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Ghi chú</label>
                    <input type="text" name="note" class="form-input" placeholder="Ví dụ: Rút tiền mặt chi tiêu">
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" onclick="closeModal('transferModal')">Hủy</button>
                    <button type="submit" class="btn btn-primary">Xác nhận chuyển</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- 4. Modal Thêm ví tiền mới -->
<div class="modal-overlay" id="addWalletModal">
    <div class="modal-content">
        <div class="modal-header">
            <div>
                <h3>Thêm ví tiền mới</h3>
                <p>Theo dõi số dư tài khoản ngân hàng hoặc ví điện tử.</p>
            </div>
            <button type="button" class="modal-close-btn" onclick="closeModal('addWalletModal')">Đóng</button>
        </div>

        <form action="<?= url('api/wallet_actions.php') ?>" method="POST">
            <input type="hidden" name="action" value="create">

            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Tên ví / Tài khoản</label>
                    <input type="text" name="name" class="form-input" placeholder="Ví dụ: Techcombank, Tiền mặt..." required>
                </div>

                <div class="form-group">
                    <label class="form-label">Loại ví</label>
                    <select name="type_label" class="form-select">
                        <option value="Tài khoản ngân hàng">Tài khoản ngân hàng</option>
                        <option value="Ví tiền mặt">Ví tiền mặt</option>
                        <option value="Ví điện tử">Ví điện tử</option>
                        <option value="Quỹ dự phòng">Quỹ dự phòng / Tiết kiệm</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Số dư khởi tạo</label>
                    <input type="text" name="balance" class="form-input" placeholder="0" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Màu sắc thẻ</label>
                    <select name="card_theme" class="form-select">
                        <option value="dark_green">Xanh đậm (Vietcombank)</option>
                        <option value="mint">Bạc hà nhẹ (Tiền mặt)</option>
                        <option value="pink">Hồng phấn (MoMo)</option>
                        <option value="purple">Tím oải hương (Tiết kiệm)</option>
                    </select>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" onclick="closeModal('addWalletModal')">Hủy</button>
                    <button type="submit" class="btn btn-primary">Tạo ví</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- 5. Modal Tạo giao dịch định kỳ (Giao dịch định kỳ screen) -->
<div class="modal-overlay" id="addRecurringModal">
    <div class="modal-content">
        <div class="modal-header">
            <div>
                <h3>Tạo giao dịch định kỳ</h3>
                <p>Không bỏ lỡ những khoản thu chi quen thuộc.</p>
            </div>
            <button type="button" class="modal-close-btn" onclick="closeModal('addRecurringModal')">Đóng</button>
        </div>

        <form action="<?= url('api/recurring_actions.php') ?>" method="POST">
            <input type="hidden" name="action" value="create">

            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Tên khoản giao dịch</label>
                    <input type="text" name="name" class="form-input" placeholder="Ví dụ: Tiền thuê nhà, Tiền điện..." required>
                </div>

                <div class="form-group">
                    <label class="form-label">Loại giao dịch</label>
                    <select name="type" class="form-select">
                        <option value="expense">Khoản chi</option>
                        <option value="income">Khoản thu</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Số tiền</label>
                    <input type="text" name="amount" class="form-input" placeholder="Ví dụ: 5.000.000" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Danh mục</label>
                    <select name="category_id" class="form-select">
                        <?php foreach ($allCategories as $cat): ?>
                            <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?> (<?= $cat['type'] === 'expense' ? 'Chi' : 'Thu' ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Ví thanh toán</label>
                    <select name="wallet_id" class="form-select">
                        <?php foreach ($mWallets as $w): ?>
                            <option value="<?= $w['id'] ?>"><?= htmlspecialchars($w['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Ngày đến hạn tiếp theo</label>
                    <input type="date" name="next_date" class="form-input" value="<?= date('Y-m-d', strtotime('+7 days')) ?>" required>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" onclick="closeModal('addRecurringModal')">Hủy</button>
                    <button type="submit" class="btn btn-primary">Lưu giao dịch</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- 6. Modal Đăng xuất (15 · Bong bóng đăng xuất) -->
<div class="modal-overlay" id="logoutModal">
    <div class="modal-content" style="max-width: 400px; text-align: left;">
        <div style="padding: 28px 28px 24px 28px;">
            <h3 style="font-size: 20px; font-weight: 700; color: var(--text-primary); margin-bottom: 8px;">Đăng xuất khỏi moni?</h3>
            <p style="font-size: 14px; color: var(--text-muted); margin-bottom: 24px;">Bạn chắc chắn muốn đăng xuất.</p>

            <div style="display: flex; gap: 12px; justify-content: flex-end;">
                <button type="button" class="btn btn-outline" style="flex: 1;" onclick="closeModal('logoutModal')">Hủy</button>
                <a href="<?= url('pages/auth/logout.php') ?>" class="btn btn-danger" style="flex: 1; text-align: center; text-decoration: none;">Đăng xuất</a>
            </div>
        </div>
    </div>
</div>

<!-- 7. Modal Chỉnh sửa giao dịch -->
<div class="modal-overlay" id="editTransactionModal">
    <div class="modal-content">
        <div class="modal-header">
            <div>
                <h3>Chỉnh sửa giao dịch</h3>
                <p>Cập nhật lại số tiền, danh mục hoặc ví thanh toán.</p>
            </div>
            <button type="button" class="modal-close-btn" onclick="closeModal('editTransactionModal')">Đóng</button>
        </div>

        <form action="<?= url('api/transaction_actions.php') ?>" method="POST">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" id="editTxId" value="">
            <input type="hidden" name="type" id="editTxTypeInput" value="expense">

            <div class="modal-body">
                <!-- Segmented Tab Toggle -->
                <div class="segmented-switch">
                    <button type="button" class="segmented-btn active" id="editTxTypeExpenseBtn" onclick="setEditTransactionType('expense')">Chi tiêu</button>
                    <button type="button" class="segmented-btn" id="editTxTypeIncomeBtn" onclick="setEditTransactionType('income')">Thu nhập</button>
                </div>

                <!-- Số tiền input -->
                <label class="form-label">Số tiền</label>
                <div class="amount-input-box expense-mode" id="editTxAmountBox">
                    <input type="text" name="amount" id="editTxAmountInput" placeholder="0" required>
                    <span class="currency-unit">đ</span>
                </div>

                <!-- Danh mục -->
                <div class="form-group">
                    <label class="form-label">Danh mục</label>
                    <select name="category_id" id="editTxCategorySelect" class="form-select" required>
                        <?php foreach ($allCategories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" data-type="<?= $cat['type'] ?>">
                                <?= htmlspecialchars($cat['name']) ?> (<?= $cat['type'] === 'expense' ? 'Chi' : 'Thu' ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Ví tiền -->
                <div class="form-group">
                    <label class="form-label">Ví tiền</label>
                    <select name="wallet_id" id="editTxWalletSelect" class="form-select" required>
                        <?php foreach ($mWallets as $w): ?>
                            <option value="<?= $w['id'] ?>"><?= htmlspecialchars($w['name']) ?> (<?= formatMoney($w['balance']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Ngày giao dịch -->
                <div class="form-group">
                    <label class="form-label">Ngày giao dịch</label>
                    <input type="date" name="transaction_date" id="editTxDateInput" class="form-input" required>
                </div>

                <!-- Ghi chú -->
                <div class="form-group">
                    <label class="form-label">Ghi chú</label>
                    <textarea name="description" id="editTxDescInput" class="form-textarea" rows="2" placeholder="Nhập ghi chú..."></textarea>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" onclick="closeModal('editTransactionModal')">Hủy</button>
                    <button type="submit" class="btn btn-primary">Lưu thay đổi</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- 8. Modal Thêm danh mục mới -->
<div class="modal-overlay" id="addCategoryModal">
    <div class="modal-content" style="max-width: 440px;">
        <div class="modal-header">
            <div>
                <h3>Thêm danh mục mới</h3>
                <p>Tạo danh mục riêng để phân loại chi tiêu và thu nhập.</p>
            </div>
            <button type="button" class="modal-close-btn" onclick="closeModal('addCategoryModal')">Đóng</button>
        </div>

        <form action="<?= url('api/category_actions.php') ?>" method="POST">
            <input type="hidden" name="action" value="create">

            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Tên danh mục</label>
                    <input type="text" name="name" class="form-input" placeholder="Ví dụ: Du lịch, Thú cưng, Học tập..." required>
                </div>

                <div class="form-group">
                    <label class="form-label">Loại danh mục</label>
                    <select name="type" class="form-select">
                        <option value="expense" selected>Chi tiêu (Khoản tiền bỏ ra)</option>
                        <option value="income">Thu nhập (Khoản tiền kiếm được)</option>
                    </select>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" onclick="closeModal('addCategoryModal')">Hủy</button>
                    <button type="submit" class="btn btn-primary">Tạo danh mục</button>
                </div>
            </div>
        </form>
    </div>
</div>
