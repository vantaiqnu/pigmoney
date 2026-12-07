<?php
// api/transaction_actions.php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$userId = $_SESSION['user_id'];
$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action === 'create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $type = $_POST['type'] === 'income' ? 'income' : 'expense';
    $rawAmount = str_replace(['.', ',', ' '], '', $_POST['amount'] ?? '0');
    $amount = floatval($rawAmount);
    $categoryId = intval($_POST['category_id'] ?? 0);
    $walletId = intval($_POST['wallet_id'] ?? 0);
    $txDate = $_POST['transaction_date'] ?? date('Y-m-d');
    $description = trim($_POST['description'] ?? '');

    if ($amount <= 0 || !$categoryId || !$walletId) {
        setFlash('error', 'Vui lòng nhập đầy đủ thông tin hợp lệ.');
        header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? url('pages/app/transactions.php')));
        exit;
    }

    try {
        $db->beginTransaction();

        $stmt = $db->prepare("INSERT INTO transactions (user_id, wallet_id, category_id, type, amount, description, transaction_date) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$userId, $walletId, $categoryId, $type, $amount, $description, $txDate]);

        // Update wallet balance
        $balanceDelta = ($type === 'income') ? $amount : -$amount;
        $wStmt = $db->prepare("UPDATE wallets SET balance = balance + ? WHERE id = ? AND user_id = ?");
        $wStmt->execute([$balanceDelta, $walletId, $userId]);

        $db->commit();
        setFlash('success', 'Giao dịch đã được lưu thành công.');
    } catch (Exception $e) {
        $db->rollBack();
        setFlash('error', 'Lỗi khi lưu giao dịch: ' . $e->getMessage());
    }

    header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? url('pages/app/transactions.php')));
    exit;
}

if ($action === 'update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $txId = intval($_POST['id'] ?? 0);
    $type = $_POST['type'] === 'income' ? 'income' : 'expense';
    $rawAmount = str_replace(['.', ',', ' '], '', $_POST['amount'] ?? '0');
    $amount = floatval($rawAmount);
    $categoryId = intval($_POST['category_id'] ?? 0);
    $walletId = intval($_POST['wallet_id'] ?? 0);
    $txDate = $_POST['transaction_date'] ?? date('Y-m-d');
    $description = trim($_POST['description'] ?? '');

    if ($txId <= 0 || $amount <= 0 || !$categoryId || !$walletId) {
        setFlash('error', 'Dữ liệu cập nhật giao dịch không hợp lệ.');
        header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? url('pages/app/transactions.php')));
        exit;
    }

    try {
        $db->beginTransaction();

        $stmt = $db->prepare("SELECT * FROM transactions WHERE id = ? AND user_id = ?");
        $stmt->execute([$txId, $userId]);
        $oldTx = $stmt->fetch();

        if ($oldTx) {
            // Revert old wallet balance
            $oldRevert = ($oldTx['type'] === 'income') ? -$oldTx['amount'] : $oldTx['amount'];
            $db->prepare("UPDATE wallets SET balance = balance + ? WHERE id = ? AND user_id = ?")
               ->execute([$oldRevert, $oldTx['wallet_id'], $userId]);

            // Apply new wallet balance
            $newDelta = ($type === 'income') ? $amount : -$amount;
            $db->prepare("UPDATE wallets SET balance = balance + ? WHERE id = ? AND user_id = ?")
               ->execute([$newDelta, $walletId, $userId]);

            // Update transaction
            $updateStmt = $db->prepare("
                UPDATE transactions 
                SET wallet_id = ?, category_id = ?, type = ?, amount = ?, description = ?, transaction_date = ?
                WHERE id = ? AND user_id = ?
            ");
            $updateStmt->execute([$walletId, $categoryId, $type, $amount, $description, $txDate, $txId, $userId]);

            $db->commit();
            setFlash('success', 'Giao dịch đã được cập nhật thành công.');
        } else {
            $db->rollBack();
            setFlash('error', 'Không tìm thấy giao dịch cần cập nhật.');
        }
    } catch (Exception $e) {
        $db->rollBack();
        setFlash('error', 'Lỗi khi cập nhật giao dịch: ' . $e->getMessage());
    }

    header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? url('pages/app/transactions.php')));
    exit;
}

if ($action === 'delete') {
    $txId = intval($_POST['id'] ?? $_GET['id'] ?? 0);

    try {
        $db->beginTransaction();
        $stmt = $db->prepare("SELECT * FROM transactions WHERE id = ? AND user_id = ?");
        $stmt->execute([$txId, $userId]);
        $tx = $stmt->fetch();

        if ($tx) {
            // Revert wallet balance
            $balanceRevert = ($tx['type'] === 'income') ? -$tx['amount'] : $tx['amount'];
            $wStmt = $db->prepare("UPDATE wallets SET balance = balance + ? WHERE id = ? AND user_id = ?");
            $wStmt->execute([$balanceRevert, $tx['wallet_id'], $userId]);

            // Delete transaction
            $delStmt = $db->prepare("DELETE FROM transactions WHERE id = ? AND user_id = ?");
            $delStmt->execute([$txId, $userId]);

            $db->commit();
            setFlash('success', 'Đã xóa giao dịch thành công.');
        } else {
            $db->rollBack();
            setFlash('error', 'Không tìm thấy giao dịch.');
        }
    } catch (Exception $e) {
        $db->rollBack();
        setFlash('error', 'Lỗi khi xóa giao dịch: ' . $e->getMessage());
    }

    header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? url('pages/app/transactions.php')));
    exit;
}

header('Location: ' . url('pages/app/transactions.php'));
exit;
