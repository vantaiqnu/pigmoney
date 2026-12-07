<?php
// config/database.php - Kết nối MySQL (phpMyAdmin) và tự động dự phòng SQLite

$dbHost = '127.0.0.1';
$dbPort = '3306';
$dbName = 'moni_finance';
$dbUser = 'root';
$dbPass = '';

$db = null;

// 1. Thử kết nối MySQL/MariaDB (mặc định cho XAMPP / phpMyAdmin)
try {
    $dsn = "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4";
    $db = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
    ]);
    $db->exec("SET NAMES utf8mb4");
} catch (PDOException $e) {
    // Nếu database chưa tồn tại trong MySQL, tự động tạo và nạp file SQL
    try {
        $rootDsn = "mysql:host={$dbHost};port={$dbPort};charset=utf8mb4";
        $rootPdo = new PDO($rootDsn, $dbUser, $dbPass, [
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
        ]);
        $rootPdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

        $dsn = "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4";
        $db = new PDO($dsn, $dbUser, $dbPass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
        ]);
        $db->exec("SET NAMES utf8mb4");

        $sqlFile = __DIR__ . '/../database/moni_finance.sql';
        if (file_exists($sqlFile)) {
            $sqlContent = file_get_contents($sqlFile);
            $db->exec($sqlContent);
        }
    } catch (PDOException $e2) {
        // 2. Dự phòng bằng SQLite nếu máy không chạy MySQL
        $dbPath = __DIR__ . '/../database/finance.sqlite';
        $dataDir = dirname($dbPath);
        if (!file_exists($dataDir)) {
            mkdir($dataDir, 0777, true);
        }
        $db = new PDO("sqlite:" . $dbPath);
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $db->exec("PRAGMA encoding = 'UTF-8';");
    }
}
