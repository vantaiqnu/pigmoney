<?php
// index.php - Điểm vào chính của ứng dụng moni
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    header('Location: ' . url('pages/app/dashboard.php'));
} else {
    header('Location: ' . url('pages/auth/login.php'));
}
exit;
