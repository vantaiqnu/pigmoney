<?php
// pages/auth/register.php - Đăng ký
require_once __DIR__ . '/../../includes/auth.php';

if (isLoggedIn()) {
    header('Location: ' . url('pages/app/dashboard.php'));
    exit;
}

$error = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $terms = isset($_POST['terms']);

    if (empty($name) || empty($email) || empty($password)) {
        $error = 'Vui lòng điền đầy đủ các trường thông tin.';
    } elseif (!$terms) {
        $error = 'Vui lòng đồng ý với Điều khoản & Chính sách bảo mật.';
    } else {
        // Check if email already exists
        $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = 'Email này đã được sử dụng.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $insStmt = $db->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
            $insStmt->execute([$name, $email, $hash]);
            $newUserId = $db->lastInsertId();

            // Khởi tạo sẵn bộ ví tiền tiêu chuẩn cho người dùng mới
            $walletStmt = $db->prepare("INSERT INTO wallets (user_id, name, type_label, balance, card_theme) VALUES (?, ?, ?, ?, ?)");
            $walletStmt->execute([$newUserId, 'Tiền mặt', 'Ví tiền mặt', 0, 'mint']);
            $walletStmt->execute([$newUserId, 'Vietcombank', 'Tài khoản ngân hàng', 0, 'dark_green']);
            $walletStmt->execute([$newUserId, 'MoMo', 'Ví điện tử', 0, 'pink']);

            // Khởi tạo danh mục thu/chi chuẩn mực
            $defaultCategories = [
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
            foreach ($defaultCategories as $cat) {
                $catStmt->execute([$newUserId, $cat[0], $cat[1], $cat[2]]);
            }

            // Tạo ngân sách khởi điểm mẫu
            $catIdFood = $db->query("SELECT id FROM categories WHERE user_id = {$newUserId} AND name = 'Ăn uống'")->fetchColumn();
            if ($catIdFood) {
                $db->prepare("INSERT INTO budgets (user_id, category_id, name, amount_limit, month_year, notify_80, repeat_monthly) VALUES (?, ?, 'Ăn uống', 3000000, ?, 1, 1)")
                   ->execute([$newUserId, $catIdFood, date('Y-m')]);
            }

            $_SESSION['user_id'] = $newUserId;
            $_SESSION['user_name'] = $name;
            setFlash('success', "Chào mừng {$name}! Tài khoản của bạn đã được thiết lập sẵn sàng sử dụng.");
            header('Location: ' . url('pages/app/dashboard.php'));
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng ký · moni</title>
    <link rel="stylesheet" href="<?= url('assets/css/main.css') ?>">
</head>
<body>
<div class="auth-page">
    <?php include __DIR__ . '/../../includes/auth_left.php'; ?>

    <div class="auth-right">
        <div></div><!-- spacer -->

        <div class="auth-form-container">
            <div class="auth-header">
                <h2 class="auth-title">Bắt đầu hành trình mới</h2>
                <div class="auth-subtitle">Tạo tài khoản miễn phí để quản lý thu chi.</div>
            </div>

            <?php if ($error): ?>
                <div class="toast-msg toast-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="<?= url('pages/auth/register.php') ?>">
                <div class="form-group" style="margin-bottom: 18px;">
                    <label class="form-label">Họ và tên</label>
                    <input type="text" name="name" class="form-input" placeholder="Nhập họ và tên" required>
                </div>

                <div class="form-group" style="margin-bottom: 18px;">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-input" placeholder="ban@example.com" required>
                </div>

                <div class="form-group" style="margin-bottom: 6px;">
                    <label class="form-label">Mật khẩu</label>
                    <div style="position: relative;">
                        <input type="password" name="password" id="regPassword" class="form-input" placeholder="Tối thiểu 8 ký tự" required style="padding-right: 40px;">
                        <button type="button" onclick="togglePassVisibility('regPassword')" style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; color: var(--text-muted);">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </button>
                    </div>
                </div>
                <div style="font-size: 12px; color: var(--text-hint); margin-bottom: 18px;">
                    Ít nhất 1 chữ hoa, 1 số và 1 ký tự đặc biệt.
                </div>

                <label style="display: flex; align-items: flex-start; gap: 8px; margin-bottom: 24px; font-size: 13px; cursor: pointer; color: var(--text-secondary);">
                    <input type="checkbox" name="terms" value="1" checked style="accent-color: var(--primary); width: 16px; height: 16px; margin-top: 2px;">
                    <span>Tôi đồng ý với <a href="#" style="color: var(--primary); text-decoration: underline;">Điều khoản</a> & <a href="#" style="color: var(--primary); text-decoration: underline;">Chính sách bảo mật</a>.</span>
                </label>

                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 12px; font-size: 15px;">
                    Tạo tài khoản
                </button>

                <div class="auth-divider">hoặc tiếp tục với</div>

                <button type="button" class="google-auth-btn" onclick="alert('Đăng ký Google: Tính năng demo!')">
                    <svg width="18" height="18" viewBox="0 0 24 24">
                        <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                        <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                        <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
                        <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
                    </svg>
                    <span>Google</span>
                </button>

                <div class="auth-footer-note">
                    Đã có tài khoản? <a href="<?= url('pages/auth/login.php') ?>">Đăng nhập</a>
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
