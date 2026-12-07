<?php
// api/wallet_actions.php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$userId = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';

if ($action === 'transfer' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $fromWalletId = intval($_POST['from_wallet_id'] ?? 0);
    $toWalletId = intval($_POST['to_wallet_id'] ?? 0);
    $rawAmount = str_replace(['.', ',', ' '], '', $_POST['amount'] ?? '0');
    $amount = floatval($rawAmount);
    $note = trim($_POST['note'] ?? '');
    $transferDate = $_POST['transfer_date'] ?? date('Y-m-d');

    if ($fromWalletId === $toWalletId || $amount <= 0 || !$fromWalletId || !$toWalletId) {
        setFlash('error', 'Thông tin chuyển tiền không hợp lệ hoặc cùng ví.');
        header('Location: ' . url('pages/app/wallets.php'));
        exit;
    }

    try {
        $db->beginTransaction();

        // Check balance of from wallet
        $checkStmt = $db->prepare("SELECT balance FROM wallets WHERE id = ? AND user_id = ?");
        $checkStmt->execute([$fromWalletId, $userId]);
        $fromBalance = $checkStmt->fetchColumn();

        if ($fromBalance < $amount) {
            $db->rollBack();
            setFlash('error', 'Số dư ví gửi không đủ để chuyển.');
            header('Location: ' . url('pages/app/wallets.php'));
            exit;
        }

        // Deduct from sender
        $deductStmt = $db->prepare("UPDATE wallets SET balance = balance - ? WHERE id = ? AND user_id = ?");
        $deductStmt->execute([$amount, $fromWalletId, $userId]);

        // Add to recipient
        $addStmt = $db->prepare("UPDATE wallets SET balance = balance + ? WHERE id = ? AND user_id = ?");
        $addStmt->execute([$amount, $toWalletId, $userId]);

        // Record transfer
        $logStmt = $db->prepare("INSERT INTO transfers (user_id, from_wallet_id, to_wallet_id, amount, note, transfer_date) VALUES (?, ?, ?, ?, ?, ?)");
        $logStmt->execute([$userId, $fromWalletId, $toWalletId, $amount, $note, $transferDate]);

        $db->commit();
        setFlash('success', 'Chuyển tiền giữa các ví thành công.');
    } catch (Exception $e) {
        $db->rollBack();
        setFlash('error', 'Lỗi khi chuyển tiền: ' . $e->getMessage());
    }

    header('Location: ' . url('pages/app/wallets.php'));
    exit;
}

if ($action === 'create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $typeLabel = trim($_POST['type_label'] ?? 'Tài khoản ngân hàng');
    $rawBalance = str_replace(['.', ',', ' '], '', $_POST['balance'] ?? '0');
    $balance = floatval($rawBalance);
    $cardTheme = $_POST['card_theme'] ?? 'dark_green';

    if (!empty($name)) {
        $stmt = $db->prepare("INSERT INTO wallets (user_id, name, type_label, balance, card_theme) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$userId, $name, $typeLabel, $balance, $cardTheme]);
        setFlash('success', "Đã tạo ví '{$name}' thành công.");
    }

    header('Location: ' . url('pages/app/wallets.php'));
    exit;
}

header('Location: ' . url('pages/app/wallets.php'));
exit;
