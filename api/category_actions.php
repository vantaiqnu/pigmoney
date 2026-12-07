<?php
// api/category_actions.php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$userId = $_SESSION['user_id'];
$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action === 'create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $type = ($_POST['type'] ?? '') === 'income' ? 'income' : 'expense';
    
    // Auto calculate next code_num
    $codeStmt = $db->prepare("SELECT COUNT(*) FROM categories WHERE user_id = ? AND type = ?");
    $codeStmt->execute([$userId, $type]);
    $nextNum = $codeStmt->fetchColumn() + 1;
    $codeNum = str_pad((string)$nextNum, 2, '0', STR_PAD_LEFT);

    if (!empty($name)) {
        $stmt = $db->prepare("INSERT INTO categories (user_id, name, type, code_num) VALUES (?, ?, ?, ?)");
        $stmt->execute([$userId, $name, $type, $codeNum]);
        setFlash('success', "Đã thêm danh mục '{$name}' thành công.");
    } else {
        setFlash('error', 'Vui lòng nhập tên danh mục.');
    }

    header('Location: ' . url('pages/app/categories.php?tab=' . $type));
    exit;
}

if ($action === 'delete') {
    $catId = intval($_POST['id'] ?? $_GET['id'] ?? 0);
    $stmt = $db->prepare("DELETE FROM categories WHERE id = ? AND user_id = ?");
    $stmt->execute([$catId, $userId]);
    setFlash('success', 'Đã xóa danh mục.');
    header('Location: ' . url('pages/app/categories.php'));
    exit;
}

header('Location: ' . url('pages/app/categories.php'));
exit;
