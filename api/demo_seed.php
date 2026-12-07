<?php
// api/demo_seed.php - Nạp dữ liệu mẫu cho người dùng mới phục vụ chấm bài / thuyết trình
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$userId = $_SESSION['user_id'];

try {
    $db->beginTransaction();

    // 1. Wallets
    $db->prepare("DELETE FROM wallets WHERE user_id = ?")->execute([$userId]);
    $wallets = [
        ['Vietcombank', 'Tài khoản ngân hàng', 35000000, '2468', 'Tài khoản chi tiêu chính', 'dark_green'],
        ['Tiền mặt', 'Ví tiền mặt', 3500000, '', 'Ví sử dụng hằng ngày', 'mint'],
        ['MoMo', 'Ví điện tử', 2000000, '0386', 'Ví thanh toán online', 'pink'],
        ['Tiết kiệm', 'Quỹ dự phòng', 8000000, '', 'Dành cho tương lai', 'purple'],
    ];
    $walletStmt = $db->prepare("INSERT INTO wallets (user_id, name, type_label, balance, account_number, note, card_theme) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $walletIds = [];
    foreach ($wallets as $w) {
        $walletStmt->execute([$userId, $w[0], $w[1], $w[2], $w[3], $w[4], $w[5]]);
        $walletIds[$w[0]] = $db->lastInsertId();
    }

    // 2. Categories
    $db->prepare("DELETE FROM categories WHERE user_id = ?")->execute([$userId]);
    $categories = [
        ['Ăn uống', 'expense', '01'],
        ['Mua sắm', 'expense', '02'],
        ['Di chuyển', 'expense', '03'],
        ['Hóa đơn', 'expense', '04'],
        ['Giải trí', 'expense', '05'],
        ['Sức khỏe', 'expense', '06'],
        ['Giáo dục', 'expense', '07'],
        ['Khác', 'expense', '08'],
        ['Tiền lương', 'income', '01'],
        ['Thưởng', 'income', '02'],
        ['Đầu tư', 'income', '03']
    ];
    $catStmt = $db->prepare("INSERT INTO categories (user_id, name, type, code_num) VALUES (?, ?, ?, ?)");
    $catIds = [];
    foreach ($categories as $c) {
        $catStmt->execute([$userId, $c[0], $c[1], $c[2]]);
        $catIds[$c[0]] = $db->lastInsertId();
    }

    // 3. Transactions
    $db->prepare("DELETE FROM transactions WHERE user_id = ?")->execute([$userId]);
    $transactions = [
        ['Ăn trưa cùng đồng nghiệp', 'expense', 85000, 'Ăn uống', 'Tiền mặt', '2026-11-06'],
        ['Cà phê sáng', 'expense', 45000, 'Ăn uống', 'MoMo', '2026-11-06'],
        ['Lương tháng 11', 'income', 25000000, 'Tiền lương', 'Vietcombank', '2026-11-05'],
        ['Mua sắm tại Uniqlo', 'expense', 650000, 'Mua sắm', 'Vietcombank', '2026-11-04'],
        ['Đi chợ cuối tuần', 'expense', 420000, 'Ăn uống', 'Tiền mặt', '2026-11-03'],
        ['Thanh toán tiền điện', 'expense', 520000, 'Hóa đơn', 'Vietcombank', '2026-11-02'],
        ['Đổ xăng', 'expense', 70000, 'Di chuyển', 'Tiền mặt', '2026-11-01'],
        ['Vé xem phim CGV', 'expense', 230000, 'Giải trí', 'MoMo', '2026-11-02'],
        ['Gói Netflix', 'expense', 260000, 'Giải trí', 'Vietcombank', '2026-11-03'],
        ['Spotify Premium', 'expense', 90000, 'Giải trí', 'MoMo', '2026-11-04'],
        ['Hóa đơn Internet Viettel', 'expense', 300000, 'Hóa đơn', 'Vietcombank', '2026-11-01'],
        ['Hóa đơn nước', 'expense', 150000, 'Hóa đơn', 'Vietcombank', '2026-11-02'],
        ['Hóa đơn dịch vụ chung cư', 'expense', 550000, 'Hóa đơn', 'Vietcombank', '2026-11-03'],
        ['Mua giày mới', 'expense', 1150000, 'Mua sắm', 'Vietcombank', '2026-11-02'],
        ['Ăn tối bạn bè', 'expense', 650000, 'Ăn uống', 'Tiền mặt', '2026-11-01'],
        ['Bữa sáng phở', 'expense', 65000, 'Ăn uống', 'Tiền mặt', '2026-11-02'],
        ['Bữa tối bún bò', 'expense', 75000, 'Ăn uống', 'Tiền mặt', '2026-11-03'],
        ['Đặt đồ ăn trưa Baemin', 'expense', 120000, 'Ăn uống', 'MoMo', '2026-11-04'],
        ['Bữa tối lẩu Haidilao', 'expense', 900000, 'Ăn uống', 'Vietcombank', '2026-11-05'],
        ['Trà sữa Phúc Long', 'expense', 85000, 'Ăn uống', 'MoMo', '2026-11-05'],
        ['Cà phê Highlands', 'expense', 55000, 'Ăn uống', 'Tiền mặt', '2026-11-06'],
        ['Gửi xe tháng', 'expense', 150000, 'Di chuyển', 'Tiền mặt', '2026-11-01'],
        ['Bảo dưỡng xe máy', 'expense', 480000, 'Di chuyển', 'Vietcombank', '2026-11-03'],
        ['Sửa vòi nước bồn rửa', 'expense', 1000000, 'Khác', 'Vietcombank', '2026-11-02']
    ];
    $txStmt = $db->prepare("INSERT INTO transactions (user_id, wallet_id, category_id, type, amount, description, transaction_date) VALUES (?, ?, ?, ?, ?, ?, ?)");
    foreach ($transactions as $t) {
        $wId = $walletIds[$t[4]] ?? reset($walletIds);
        $cId = $catIds[$t[3]] ?? reset($catIds);
        $txStmt->execute([$userId, $wId, $cId, $t[1], $t[2], $t[0], $t[5]]);
    }

    // 4. Budgets
    $db->prepare("DELETE FROM budgets WHERE user_id = ?")->execute([$userId]);
    $budgets = [
        ['Ăn uống', 'Ăn uống', 4000000, '2026-11'],
        ['Mua sắm', 'Mua sắm', 2000000, '2026-11'],
        ['Di chuyển', 'Di chuyển', 1500000, '2026-11'],
        ['Hóa đơn', 'Hóa đơn', 2000000, '2026-11'],
        ['Giải trí', 'Giải trí', 1500000, '2026-11'],
        ['Khác', 'Khác', 4000000, '2026-11']
    ];
    $bgStmt = $db->prepare("INSERT INTO budgets (user_id, category_id, name, amount_limit, month_year, notify_80, repeat_monthly) VALUES (?, ?, ?, ?, ?, 1, 1)");
    foreach ($budgets as $b) {
        if (isset($catIds[$b[0]])) {
            $bgStmt->execute([$userId, $catIds[$b[0]], $b[1], $b[2], $b[3]]);
        }
    }

    // 5. Recurring
    $db->prepare("DELETE FROM recurring_transactions WHERE user_id = ?")->execute([$userId]);
    $recurring = [
        ['Tiền thuê nhà', 5000000, 'expense', 'Khác', 'Vietcombank', 'Hằng tháng', '2026-11-10', 1],
        ['Internet FPT', 220000, 'expense', 'Hóa đơn', 'Vietcombank', 'Hằng tháng', '2026-11-12', 1],
        ['Spotify Premium', 59000, 'expense', 'Giải trí', 'MoMo', 'Hằng tháng', '2026-11-15', 1],
        ['Tiền điện', 780000, 'expense', 'Hóa đơn', 'Vietcombank', 'Hằng tháng', '2026-11-20', 1],
        ['Lương tháng', 25000000, 'income', 'Tiền lương', 'Vietcombank', 'Hằng tháng', '2026-12-05', 1],
        ['Thẻ tập gym', 400000, 'expense', 'Sức khỏe', 'MoMo', 'Hằng tháng', '2026-11-30', 0]
    ];
    $rcStmt = $db->prepare("INSERT INTO recurring_transactions (user_id, name, amount, type, category_id, wallet_id, frequency, next_date, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    foreach ($recurring as $rc) {
        if (isset($catIds[$rc[3]]) && isset($walletIds[$rc[4]])) {
            $rcStmt->execute([$userId, $rc[0], $rc[1], $rc[2], $catIds[$rc[3]], $walletIds[$rc[4]], $rc[5], $rc[6], $rc[7]]);
        }
    }

    $db->commit();
    setFlash('success', 'Đã nạp thành công bộ dữ liệu mẫu đầy đủ để trải nghiệm và báo cáo.');
} catch (Exception $e) {
    $db->rollBack();
    setFlash('error', 'Lỗi nạp dữ liệu mẫu: ' . $e->getMessage());
}

header('Location: ' . url('pages/app/dashboard.php'));
exit;
