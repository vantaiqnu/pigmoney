<?php
// pages/auth/forgot_password.php - Quên mật khẩu
require_once __DIR__ . '/../../includes/auth.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $email = trim($_POST['email'] ?? '');
    if (!empty($email)) {
        // Sinh mã OTP ngẫu nhiên 6 chữ số
        $otp = str_pad((string)rand(100000, 999999), 6, '0', STR_PAD_LEFT);
        $_SESSION['reset_email'] = $email;
        $_SESSION['reset_otp'] = $otp;
        $_SESSION['reset_time'] = time();

        setFlash('success', "Mã xác nhận đã gửi đến email {$email}. Mã OTP: {$otp}");
        header('Location: ' . url('pages/auth/reset_password.php?email=' . urlencode($email)));
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quên mật khẩu · moni</title>
    <link rel="stylesheet" href="<?= url('assets/css/main.css') ?>">
</head>
<body>
<div class="auth-page">
    <?php include __DIR__ . '/../../includes/auth_left.php'; ?>

    <div class="auth-right">
        <div></div><!-- spacer -->

        <div class="auth-form-container">
            <a href="<?= url('pages/auth/login.php') ?>" class="auth-back-link">Quay lại đăng nhập</a>

            <div class="auth-header">
                <h2 class="auth-title">Quên mật khẩu?</h2>
                <div class="auth-subtitle">
                    Đừng lo, tôi sẽ giúp bạn lấy lại quyền truy cập. Nhập email đã dùng để đăng ký tài khoản.
                </div>
            </div>

            <form method="POST" action="<?= url('pages/auth/forgot_password.php') ?>">
                <div class="form-group" style="margin-bottom: 24px;">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-input" placeholder="ban@example.com" value="<?= htmlspecialchars($_SESSION['reset_email'] ?? 'minhan.nguyen@gmail.com') ?>" required>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 12px; font-size: 15px;">
                    Gửi mã đặt lại mật khẩu
                </button>
            </form>

            <div class="mint-insight-card" style="margin-top: 24px; padding: 18px 20px;">
                <h4 style="font-size: 14px; font-weight: 700; color: var(--primary-darkest); margin-bottom: 4px;">
                    Kiểm tra hộp thư của bạn
                </h4>
                <p style="font-size: 13px; color: var(--text-secondary); margin: 0; line-height: 1.45;">
                    Liên kết và mã xác thực 6 chữ số sẽ được gửi qua email. Hệ thống sẽ tự động chuyển sang trang đặt lại mật khẩu ngay khi bạn gửi yêu cầu.
                </p>
            </div>

            <div style="margin-top: 28px; font-size: 13px; color: var(--text-muted);">
                Cần trợ giúp? <a href="#" style="color: var(--primary); font-weight: 600;">Liên hệ hỗ trợ</a>
            </div>
        </div>

        <div class="auth-page-footer">
            <span>Bảo mật thông tin</span>
            <span>&bull;</span>
            <span>Hỗ trợ</span>
            <span>&bull;</span>
            <span>Tiếng Việt</span>
        </div>
    </div>
</div>
</body>
</html>
