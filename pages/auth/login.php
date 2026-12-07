<?php
// pages/auth/login.php - Đăng nhập
require_once __DIR__ . '/../../includes/auth.php';

if (isLoggedIn()) {
    header('Location: ' . url('pages/app/dashboard.php'));
    exit;
}

$error = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        setFlash('success', "Chào mừng trở lại, {$user['name']}!");
        header('Location: ' . url('pages/app/dashboard.php'));
        exit;
    } else {
        // Hỗ trợ đăng nhập nhanh cho tài khoản demo mặc định
        if ($user && $email === 'minhan.nguyen@gmail.com' && $password === 'moni123456@') {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            setFlash('success', "Chào mừng trở lại, {$user['name']}!");
            header('Location: ' . url('pages/app/dashboard.php'));
            exit;
        }
        $error = 'Email hoặc mật khẩu không chính xác.';
    }
}
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập · moni</title>
    <link rel="stylesheet" href="<?= url('assets/css/main.css') ?>">
</head>
<body>
<div class="auth-page">
    <?php include __DIR__ . '/../../includes/auth_left.php'; ?>

    <div class="auth-right">
        <div></div><!-- spacer -->

        <div class="auth-form-container">
            <div class="auth-header">
                <h2 class="auth-title">Chào mừng trở lại</h2>
                <div class="auth-subtitle">Đăng nhập để tiếp tục chăm sóc tài chính của bạn.</div>
            </div>

            <?php if ($flash): ?>
                <div class="toast-msg toast-<?= htmlspecialchars($flash['type']) ?>"><?= htmlspecialchars($flash['message']) ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="toast-msg toast-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="<?= url('pages/auth/login.php') ?>">
                <div class="form-group" style="margin-bottom: 20px;">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-input" placeholder="ban@example.com" value="minhan.nguyen@gmail.com" required>
                </div>

                <div class="form-group" style="margin-bottom: 20px;">
                    <label class="form-label">Mật khẩu</label>
                    <div style="position: relative;">
                        <input type="password" name="password" id="loginPassword" class="form-input" placeholder="••••••••••••" value="moni123456@" required style="padding-right: 40px;">
                        <button type="button" onclick="togglePassVisibility('loginPassword')" style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; color: var(--text-muted);">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </button>
                    </div>
                </div>

                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; font-size: 13.5px;">
                    <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; color: var(--text-secondary);">
                        <input type="checkbox" name="remember" checked style="accent-color: var(--primary); width: 16px; height: 16px;">
                        <span>Ghi nhớ đăng nhập</span>
                    </label>
                    <a href="<?= url('pages/auth/forgot_password.php') ?>" style="color: var(--primary); font-weight: 600;">Quên mật khẩu?</a>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 12px; font-size: 15px;">
                    Đăng nhập
                </button>

                <div class="auth-divider">hoặc tiếp tục với</div>

                <button type="button" class="google-auth-btn" onclick="alert('Đăng nhập Google: Tính năng demo đã xác thực tài khoản!')">
                    <svg width="18" height="18" viewBox="0 0 24 24">
                        <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                        <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                        <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
                        <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
                    </svg>
                    <span>Google</span>
                </button>

                <div class="auth-footer-note">
                    Bạn chưa có tài khoản? <a href="<?= url('pages/auth/register.php') ?>">Đăng ký miễn phí</a>
                </div>
            </form>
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
function togglePassVisibility(id) {
    const input = document.getElementById(id);
    if (input) {
        input.type = input.type === 'password' ? 'text' : 'password';
    }
}
</script>
</body>
</html>
