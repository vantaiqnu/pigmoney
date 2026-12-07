<?php
// pages/auth/logout.php - Đăng xuất
require_once __DIR__ . '/../../includes/auth.php';

session_unset();
session_destroy();

session_start();
setFlash('success', 'Bạn đã đăng xuất thành công.');
header('Location: ' . url('pages/auth/login.php'));
exit;
