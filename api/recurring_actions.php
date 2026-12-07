<?php
// api/recurring_actions.php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$userId = $_SESSION['user_id'];
$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action === 'toggle' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['id'] ?? 0);
    $isActive = intval($_POST['is_active'] ?? 0);

    $stmt = $db->prepare("UPDATE recurring_transactions SET is_active = ? WHERE id = ? AND user_id = ?");
    $stmt->execute([$isActive, $id, $userId]);
    setFlash('success', 'Đã cập nhật trạng thái giao dịch định kỳ.');
    header('Location: ' . url('pages/app/recurring.php'));
    exit;
}

if ($action === 'create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $type = $_POST['type'] === 'income' ? 'income' : 'expense';
    $rawAmount = str_replace(['.', ',', ' '], '', $_POST['amount'] ?? '0');
    $amount = floatval($rawAmount);
    $categoryId = intval($_POST['category_id'] ?? 1);
    $walletId = intval($_POST['wallet_id'] ?? 1);
    $nextDate = $_POST['next_date'] ?? date('Y-m-d');

    if (!empty($name) && $amount > 0) {
        $stmt = $db->prepare("INSERT INTO recurring_transactions (user_id, wallet_id, category_id, name, amount, type, next_date, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, 1)");
        $stmt->execute([$userId, $walletId, $categoryId, $name, $amount, $type, $nextDate]);
        setFlash('success', "Đã tạo giao dịch định kỳ '{$name}' thành công.");
    }

    header('Location: ' . url('pages/app/recurring.php'));
    exit;
}

if ($action === 'delete') {
    $id = intval($_POST['id'] ?? $_GET['id'] ?? 0);
    $stmt = $db->prepare("DELETE FROM recurring_transactions WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $userId]);
    setFlash('success', 'Đã xóa giao dịch định kỳ.');
    header('Location: ' . url('pages/app/recurring.php'));
    exit;
}

header('Location: ' . url('pages/app/recurring.php'));
exit;
