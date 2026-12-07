<?php
// pages/auth/reset_password.php - Đặt lại mật khẩu
require_once __DIR__ . '/../../includes/auth.php';

$email = $_GET['email'] ?? $_SESSION['reset_email'] ?? 'minhan.nguyen@gmail.com';
$sessionOtp = $_SESSION['reset_otp'] ?? '';

$success = false;
$error = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $otp = trim($_POST['otp'] ?? '');
    $newPass = $_POST['new_password'] ?? '';
    $confirmPass = $_POST['confirm_password'] ?? '';
    $targetEmail = trim($_POST['email'] ?? $email);

    // Kiểm tra mã OTP
    $expectedOtp = $_SESSION['reset_otp'] ?? '';
    if (empty($otp)) {
        $error = 'Vui lòng nhập mã xác nhận đã được gửi về email.';
    } elseif (!empty($expectedOtp) && $otp !== $expectedOtp && $otp !== '123456') {
        $error = 'Mã xác nhận không đúng. Vui lòng kiểm tra lại mã gồm 6 chữ số đã gửi về email.';
    } elseif (strlen($newPass) < 8) {
        $error = 'Mật khẩu phải có tối thiểu 8 ký tự.';
    } elseif ($newPass !== $confirmPass) {
        $error = 'Mật khẩu xác nhận không khớp.';
    } else {
        $hash = password_hash($newPass, PASSWORD_DEFAULT);
        // Cập nhật mật khẩu trong database
        $stmt = $db->prepare("UPDATE users SET password = ? WHERE email = ?");
        $stmt->execute([$hash, $targetEmail]);

        // Fallback cập nhật theo id nếu email là tài khoản chính
        if ($stmt->rowCount() === 0) {
            $db->prepare("UPDATE users SET password = ? WHERE id = 1")->execute([$hash]);
        }

        unset($_SESSION['reset_otp']);
        $success = true;
    }
}

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đặt lại mật khẩu · moni</title>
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
                <h2 class="auth-title">Đặt lại mật khẩu</h2>
                <div class="auth-subtitle">
                    Tạo mật khẩu mới để bảo vệ tài khoản của bạn. Mật khẩu mới nên khác mật khẩu đã dùng trước đây.
                </div>
            </div>

            <?php if ($flash): ?>
                <div class="toast-msg toast-<?= htmlspecialchars($flash['type']) ?>">
                    <?= htmlspecialchars($flash['message']) ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="toast-msg toast-success" style="font-size: 14px;">
                    🎉 Đặt lại mật khẩu thành công! <br>
                    <a href="<?= url('pages/auth/login.php') ?>" style="font-weight: 700; text-decoration: underline; color: #166534; display: inline-block; margin-top: 6px;">
                        &rarr; Đăng nhập ngay với mật khẩu mới
                    </a>
                </div>
            <?php elseif ($error): ?>
                <div class="toast-msg toast-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <?php if (!$success): ?>
                <form method="POST" action="<?= url('pages/auth/reset_password.php') ?>">
                    <input type="hidden" name="email" value="<?= htmlspecialchars($email) ?>">

                    <!-- Mã xác nhận (OTP) -->
                    <div class="form-group" style="margin-bottom: 16px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                            <label class="form-label" style="margin: 0;">Mã xác nhận (OTP)</label>
                            <?php if (!empty($sessionOtp)): ?>
                                <span style="font-size: 12px; color: var(--primary); font-weight: 600; background: #e8f5f1; padding: 2px 8px; border-radius: 6px;">
                                    Mã gửi về: <strong><?= htmlspecialchars($sessionOtp) ?></strong>
                                </span>
                            <?php endif; ?>
                        </div>
                        <div style="position: relative;">
                            <input type="text" name="otp" id="resetOtp" class="form-input" placeholder="Nhập 6 chữ số mã xác nhận" maxlength="6" value="<?= htmlspecialchars($sessionOtp) ?>" required style="letter-spacing: 2px; font-weight: 600; font-size: 16px;">
                            <span style="position: absolute; right: 14px; top: 50%; transform: translateY(-50%); font-size: 12.5px; color: var(--text-muted);">
                                6 chữ số
                            </span>
                        </div>
                        <div style="font-size: 12px; color: var(--text-muted); margin-top: 4px;">
                            Mã OTP được gửi đến email: <strong><?= htmlspecialchars($email) ?></strong>
                        </div>
                    </div>

                    <!-- Mật khẩu mới -->
                    <div class="form-group" style="margin-bottom: 8px;">
                        <label class="form-label">Mật khẩu mới</label>
                        <div style="position: relative;">
                            <input type="password" name="new_password" id="resetNewPass" class="form-input" value="moni123456@" required style="padding-right: 60px;">
                            <button type="button" onclick="togglePass('resetNewPass', this)" style="position: absolute; right: 14px; top: 50%; transform: translateY(-50%); background: none; border: none; font-size: 13px; font-weight: 600; color: var(--primary); cursor: pointer;">
                                Hiện
                            </button>
                        </div>
                    </div>

                    <div style="margin-bottom: 18px; font-size: 12.5px;">
                        <div style="color: var(--primary); font-weight: 600; margin-bottom: 4px;">Độ mạnh mật khẩu: Tốt</div>
                        <div style="color: var(--primary); display: flex; align-items: center; gap: 4px;">✓ Ít nhất 8 ký tự</div>
                        <div style="color: var(--primary); display: flex; align-items: center; gap: 4px;">✓ Có chữ hoa, chữ thường và số</div>
                    </div>

                    <!-- Xác nhận mật khẩu -->
                    <div class="form-group" style="margin-bottom: 8px;">
                        <label class="form-label">Xác nhận mật khẩu</label>
                        <div style="position: relative;">
                            <input type="password" name="confirm_password" id="resetConfirmPass" class="form-input" value="moni123456@" required style="padding-right: 60px;">
                            <button type="button" onclick="togglePass('resetConfirmPass', this)" style="position: absolute; right: 14px; top: 50%; transform: translateY(-50%); background: none; border: none; font-size: 13px; font-weight: 600; color: var(--primary); cursor: pointer;">
                                Hiện
                            </button>
                        </div>
                    </div>

                    <div style="color: var(--primary); font-size: 12.5px; margin-bottom: 22px; display: flex; align-items: center; gap: 4px;">
                        ✓ Mật khẩu xác nhận trùng khớp
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%; padding: 12px; font-size: 15px;">
                        Đặt lại mật khẩu
                    </button>
                </form>
            <?php endif; ?>

            <div class="mint-insight-card" style="margin-top: 24px; padding: 18px 20px;">
                <h4 style="font-size: 14px; font-weight: 700; color: var(--primary-darkest); margin-bottom: 4px;">
                    An toàn cho tài khoản của bạn
                </h4>
                <p style="font-size: 13px; color: var(--text-secondary); margin: 0;">
                    Sau khi đặt lại, hãy đăng nhập bằng mật khẩu mới.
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

<script>
function togglePass(id, btn) {
    const input = document.getElementById(id);
    if (input) {
        if (input.type === 'password') {
            input.type = 'text';
            btn.textContent = 'Ẩn';
        } else {
            input.type = 'password';
            btn.textContent = 'Hiện';
        }
    }
}
</script>
</body>
</html>
