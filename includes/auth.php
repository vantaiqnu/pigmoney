<?php
// includes/auth.php - Xử lý phiên đăng nhập, định tuyến URL và các hàm tiện ích

if (!headers_sent()) {
    header('Content-Type: text/html; charset=utf-8');
}
mb_internal_encoding('UTF-8');

// Tự động nhận diện đường dẫn gốc (hỗ trợ cả XAMPP htdocs lẫn php -S)
$docRoot = !empty($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'])) : '';
$appRoot = str_replace('\\', '/', realpath(__DIR__ . '/..'));
$baseUrl = '';
if ($docRoot && $appRoot && stripos($appRoot, $docRoot) === 0) {
    $baseUrl = substr($appRoot, strlen($docRoot));
}
define('APP_BASE', rtrim($baseUrl, '/'));

function url(string $path = ''): string {
    $path = ltrim($path, '/');
    return (APP_BASE === '' ? '' : APP_BASE) . '/' . $path;
}

// Lưu session độc lập trong thư mục database/sessions
$sessionDir = __DIR__ . '/../database/sessions';
if (!file_exists($sessionDir)) {
    mkdir($sessionDir, 0777, true);
}
if (session_status() === PHP_SESSION_NONE) {
    session_save_path($sessionDir);
    session_start();
}

require_once __DIR__ . '/../config/database.php';

function isLoggedIn(): bool {
    return isset($_SESSION['user_id']);
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: ' . url('pages/auth/login.php'));
        exit;
    }
}

function currentUser(PDO $db): ?array {
    if (!isLoggedIn()) {
        return null;
    }
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch() ?: null;
}

function formatMoney(float|int $amount, bool $showSign = false, string $type = ''): string {
    $formatted = number_format(abs($amount), 0, ',', '.') . ' đ';
    if ($showSign) {
        if ($amount > 0 || $type === 'income') {
            return '+' . $formatted;
        } elseif ($amount < 0 || $type === 'expense') {
            return '-' . $formatted;
        }
    }
    return $formatted;
}

function formatDateVN(string $dateStr): string {
    if (empty($dateStr)) return '';
    $ts = strtotime($dateStr);
    return date('d/m/Y', $ts);
}

function getHeaderDateVN(): string {
    $days = [
        'Sunday' => 'Chủ Nhật',
        'Monday' => 'Thứ Hai',
        'Tuesday' => 'Thứ Ba',
        'Wednesday' => 'Thứ Tư',
        'Thursday' => 'Thứ Năm',
        'Friday' => 'Thứ Sáu',
        'Saturday' => 'Thứ Bảy'
    ];
    $dayName = $days[date('l')] ?? 'Thứ Sáu';
    return $dayName . ', ' . date('d \t\h\á\n\g m, Y');
}

function setFlash(string $type, string $message): void {
    $_SESSION['flash'] = [
        'type' => $type, // success, error, warning
        'message' => $message
    ];
}

function getFlash(): ?array {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}
