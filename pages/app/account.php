<?php
// pages/app/account.php - Quản lý tài khoản
require_once __DIR__ . '/../../includes/auth.php';
requireLogin();

$userId = $_SESSION['user_id'];

// Handle update profile BEFORE any HTML output
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $dob = trim($_POST['dob'] ?? '');
    $currency = $_POST['currency'] ?? 'VND — Việt Nam đồng';
    $language = $_POST['language'] ?? 'Tiếng Việt';
    $weekStart = $_POST['week_start'] ?? 'Thứ Hai';
    $twoFactor = isset($_POST['two_factor']) ? 1 : 0;

    if (!empty($name) && !empty($email)) {
        $updateStmt = $db->prepare("
            UPDATE users 
            SET name = ?, email = ?, phone = ?, dob = ?, currency = ?, language = ?, week_start = ?, two_factor = ?
            WHERE id = ?
        ");
        $updateStmt->execute([$name, $email, $phone, $dob, $currency, $language, $weekStart, $twoFactor, $userId]);
        $_SESSION['user_name'] = $name;
        setFlash('success', 'Thông tin tài khoản đã được cập nhật thành công.');
        header('Location: ' . url('pages/app/account.php'));
        exit;
    }
}

$pageTitle = 'moni · Quản lý tài khoản';
require_once __DIR__ . '/../../includes/header.php';
$user = currentUser($db);
?>

<form method="POST" action="<?= url('pages/app/account.php') ?>" id="accountForm">
    <div class="page-title-row">
        <div>
            <h1>Quản lý tài khoản</h1>
            <div class="page-subtitle">Quản lý thông tin cá nhân và bảo mật.</div>
        </div>
        <div class="page-actions">
            <button type="submit" class="btn btn-primary">Lưu thay đổi</button>
        </div>
    </div>

    <!-- 2-Column Settings Layout -->
    <div style="display: grid; grid-template-columns: 240px 1fr; gap: 32px;">
        <!-- Left Side Sub-Navigation -->
        <div>
            <div style="font-size: 11px; font-weight: 700; color: var(--text-muted); letter-spacing: 0.6px; text-transform: uppercase; margin-bottom: 12px;">
                CÀI ĐẶT TÀI KHOẢN
            </div>
            <div style="display: flex; flex-direction: column; gap: 4px; margin-bottom: 24px;">
                <a href="#personal" style="padding: 10px 14px; border-radius: 10px; background: #e8f5f1; color: var(--primary); font-weight: 600; font-size: 14px;">
                    Thông tin cá nhân
                </a>
                <a href="#security" style="padding: 10px 14px; border-radius: 10px; color: var(--text-secondary); font-size: 14px;">
                    Bảo mật
                </a>
                <a href="#notifications" style="padding: 10px 14px; border-radius: 10px; color: var(--text-secondary); font-size: 14px;">
                    Thông báo
                </a>
                <a href="#display" style="padding: 10px 14px; border-radius: 10px; color: var(--text-secondary); font-size: 14px;">
                    Tùy chọn hiển thị
                </a>
                <a href="#privacy" style="padding: 10px 14px; border-radius: 10px; color: var(--text-secondary); font-size: 14px;">
                    Dữ liệu & quyền riêng tư
                </a>
            </div>

            <!-- Privacy Promo Box -->
            <div class="mint-insight-card" style="padding: 20px;">
                <h4 style="font-size: 14px; font-weight: 700; color: var(--primary-darkest); margin-bottom: 6px;">
                    Dữ liệu thuộc về bạn
                </h4>
                <p style="font-size: 12.5px; color: var(--text-secondary); line-height: 1.4; margin-bottom: 12px;">
                    Bạn có thể tải bản sao dữ liệu hoặc quản lý quyền riêng tư bất cứ lúc nào.
                </p>
                <a href="<?= url('api/export_csv.php') ?>" style="font-size: 13px; font-weight: 600; color: var(--primary);">
                    Quản lý dữ liệu &rarr;
                </a>
            </div>
        </div>

        <!-- Right Content Cards -->
        <div>
            <!-- Card 1: Thông tin cá nhân -->
            <div class="panel-card" id="personal">
                <div style="margin-bottom: 20px;">
                    <h3 style="font-size: 17px; font-weight: 700; color: var(--text-primary); margin-bottom: 4px;">Thông tin cá nhân</h3>
                    <p style="font-size: 13px; color: var(--text-muted);">Quản lý thông tin để tài khoản luôn là của bạn.</p>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 18px; margin-bottom: 20px;">
                    <div class="form-group" style="margin: 0;">
                        <label class="form-label">Họ và tên</label>
                        <input type="text" name="name" class="form-input" value="<?= htmlspecialchars($user['name'] ?? 'Nguyễn Minh An') ?>" required>
                    </div>

                    <div class="form-group" style="margin: 0;">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-input" value="<?= htmlspecialchars($user['email'] ?? 'minhan.nguyen@gmail.com') ?>" required>
                    </div>

                    <div class="form-group" style="margin: 0;">
                        <label class="form-label">Số điện thoại</label>
                        <input type="text" name="phone" class="form-input" value="<?= htmlspecialchars($user['phone'] ?? '090 123 0386') ?>">
                    </div>

                    <div class="form-group" style="margin: 0;">
                        <label class="form-label">Ngày sinh</label>
                        <input type="text" name="dob" class="form-input" value="<?= htmlspecialchars($user['dob'] ?? '12/08/1998') ?>">
                    </div>
                </div>

                <div style="display: flex; justify-content: space-between; align-items: center; border-top: 1px solid var(--border-color); padding-top: 16px; font-size: 13px;">
                    <span style="color: var(--text-muted);">Tham gia từ tháng 10, 2026</span>
                    <span style="color: var(--income-green); font-weight: 600; display: flex; align-items: center; gap: 4px;">
                        ✓ Email đã xác minh
                    </span>
                </div>
            </div>

            <!-- Card 2: Bảo mật & đăng nhập -->
            <div class="panel-card" id="security">
                <div style="margin-bottom: 20px;">
                    <h3 style="font-size: 17px; font-weight: 700; color: var(--text-primary);">Bảo mật & đăng nhập</h3>
                </div>

                <div style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 20px; border-bottom: 1px solid var(--border-color);">
                    <div>
                        <div style="font-size: 14px; font-weight: 600; color: var(--text-primary); margin-bottom: 2px;">Mật khẩu</div>
                        <div style="font-size: 13px; color: var(--text-muted);">Đổi lần cuối cách đây 30 ngày</div>
                    </div>
                    <a href="<?= url('pages/auth/reset_password.php') ?>" style="font-size: 13.5px; font-weight: 600; color: var(--primary);">
                        Đổi mật khẩu
                    </a>
                </div>

                <div style="display: flex; justify-content: space-between; align-items: center; padding-top: 20px;">
                    <div>
                        <div style="font-size: 14px; font-weight: 600; color: var(--text-primary); margin-bottom: 2px;">Xác thực hai bước</div>
                        <div style="font-size: 13px; color: var(--text-muted);">Tăng bảo mật cho tài khoản của bạn</div>
                    </div>
                    <label class="switch">
                        <input type="checkbox" name="two_factor" value="1" <?= ($user['two_factor'] ?? 1) ? 'checked' : '' ?>>
                        <span class="slider"></span>
                    </label>
                </div>
            </div>

            <!-- Card 3: Tùy chọn cá nhân -->
            <div class="panel-card" id="display">
                <div style="margin-bottom: 20px;">
                    <h3 style="font-size: 17px; font-weight: 700; color: var(--text-primary);">Tùy chọn cá nhân</h3>
                </div>

                <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px;">
                    <div class="form-group" style="margin: 0;">
                        <label class="form-label">Đơn vị tiền tệ</label>
                        <select name="currency" class="form-select">
                            <option value="VND — Việt Nam đồng" <?= ($user['currency'] ?? '') === 'VND — Việt Nam đồng' ? 'selected' : '' ?>>VND — Việt Nam đồng</option>
                            <option value="USD — US Dollar">USD — US Dollar</option>
                            <option value="EUR — Euro">EUR — Euro</option>
                        </select>
                    </div>

                    <div class="form-group" style="margin: 0;">
                        <label class="form-label">Ngôn ngữ</label>
                        <select name="language" class="form-select">
                            <option value="Tiếng Việt" selected>Tiếng Việt</option>
                            <option value="English">English</option>
                        </select>
                    </div>

                    <div class="form-group" style="margin: 0;">
                        <label class="form-label">Ngày bắt đầu tuần</label>
                        <select name="week_start" class="form-select">
                            <option value="Thứ Hai" selected>Thứ Hai</option>
                            <option value="Chủ Nhật">Chủ Nhật</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
