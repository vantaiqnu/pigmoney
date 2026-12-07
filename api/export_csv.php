<?php
// api/export_csv.php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$userId = $_SESSION['user_id'];

$stmt = $db->prepare("
    SELECT t.transaction_date, t.description, c.name as category_name, w.name as wallet_name, t.type, t.amount
    FROM transactions t
    LEFT JOIN categories c ON t.category_id = c.id
    LEFT JOIN wallets w ON t.wallet_id = w.id
    WHERE t.user_id = ?
    ORDER BY t.transaction_date DESC, t.id DESC
");
$stmt->execute([$userId]);
$rows = $stmt->fetchAll();

$filename = 'giao_dich_moni_' . date('Y_m_d_His') . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

// Add UTF-8 BOM so Excel opens with proper diacritics
echo "\xEF\xBB\xBF";

$output = fopen('php://output', 'w');
fputcsv($output, ['Ngày', 'Nội dung giao dịch', 'Danh mục', 'Ví tiền', 'Loại giao dịch', 'Số tiền (VND)']);

foreach ($rows as $r) {
    fputcsv($output, [
        formatDateVN($r['transaction_date']),
        $r['description'],
        $r['category_name'],
        $r['wallet_name'],
        $r['type'] === 'income' ? 'Thu nhập' : 'Chi tiêu',
        ($r['type'] === 'income' ? '+' : '-') . number_format($r['amount'], 0, ',', '.')
    ]);
}

fclose($output);
exit;
