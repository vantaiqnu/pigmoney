<?php
// api/budget_actions.php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$userId = $_SESSION['user_id'];
$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action === 'create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $categoryId = intval($_POST['category_id'] ?? 0);
    $rawLimit = str_replace(['.', ',', ' '], '', $_POST['amount_limit'] ?? '0');
    $amountLimit = floatval($rawLimit);
    $monthYear = $_POST['month_year'] ?? date('Y-m');
    $repeatMonthly = isset($_POST['repeat_monthly']) ? 1 : 0;

    if (!empty($name) && $categoryId > 0 && $amountLimit > 0) {
        $stmt = $db->prepare("INSERT INTO budgets (user_id, category_id, name, amount_limit, month_year, repeat_monthly) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$userId, $categoryId, $name, $amountLimit, $monthYear, $repeatMonthly]);
        setFlash('success', "Đã tạo ngân sách '{$name}' thành công.");
    } else {
        setFlash('error', 'Vui lòng điền đúng thông tin ngân sách.');
    }

    header('Location: ' . url('pages/app/budgets.php'));
    exit;
}

if ($action === 'delete') {
    $budgetId = intval($_POST['id'] ?? $_GET['id'] ?? 0);
    $stmt = $db->prepare("DELETE FROM budgets WHERE id = ? AND user_id = ?");
    $stmt->execute([$budgetId, $userId]);
    setFlash('success', 'Đã xóa ngân sách.');
    header('Location: ' . url('pages/app/budgets.php'));
    exit;
}

header('Location: ' . url('pages/app/budgets.php'));
exit;
