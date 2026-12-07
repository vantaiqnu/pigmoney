<?php
// includes/header.php
require_once __DIR__ . '/auth.php';
requireLogin();

$user = currentUser($db);
$userName = $user ? $user['name'] : 'Minh An';
$displayDate = getHeaderDateVN();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'moni · Quản lý tài chính cá nhân' ?></title>
    <link rel="stylesheet" href="<?= url('assets/css/main.css') ?>">
    <!-- Chart.js for data visualization -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        window.APP_BASE = <?= json_encode(APP_BASE) ?>;
    </script>
</head>
<body>
<div class="app-container">
    <?php include __DIR__ . '/sidebar.php'; ?>

    <main class="main-content">
        <header class="top-header">
            <div class="context-name">Không gian cá nhân</div>
            <div class="user-info">
                <div class="date-display"><?= $displayDate ?></div>
                <a href="<?= url('pages/app/account.php') ?>" class="user-greeting">Xin chào, <?= htmlspecialchars($userName) ?></a>
            </div>
        </header>

        <div class="page-wrapper">
            <?php
            $flash = getFlash();
            if ($flash):
            ?>
                <div class="toast-msg toast-<?= htmlspecialchars($flash['type']) ?>">
                    <?= htmlspecialchars($flash['message']) ?>
                </div>
            <?php endif; ?>
