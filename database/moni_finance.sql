-- phpMyAdmin SQL Dump
-- Database: moni_finance
-- Target: MySQL / MariaDB (XAMPP phpMyAdmin)

CREATE DATABASE IF NOT EXISTS `moni_finance` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `moni_finance`;

SET NAMES utf8mb4;
SET CHARACTER SET utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- --------------------------------------------------------
-- 1. Table structure for table `users`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(255) NOT NULL,
  `email` VARCHAR(255) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(50) DEFAULT '090 123 0386',
  `dob` VARCHAR(50) DEFAULT '12/08/1998',
  `two_factor` TINYINT(1) DEFAULT 1,
  `currency` VARCHAR(100) DEFAULT 'VND — Việt Nam đồng',
  `language` VARCHAR(50) DEFAULT 'Tiếng Việt',
  `week_start` VARCHAR(50) DEFAULT 'Thứ Hai',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `users`
INSERT INTO `users` (`id`, `name`, `email`, `password`, `phone`, `dob`, `two_factor`, `currency`, `language`, `week_start`, `created_at`) VALUES
(1, 'Nguyễn Minh An', 'minhan.nguyen@gmail.com', '$2y$10$eO0V4h/6wN7dE.Q3kR5mreV0OQ9M9Z.2uW0V3h/6wN7dE.Q3kR5mr', '090 123 0386', '12/08/1998', 1, 'VND — Việt Nam đồng', 'Tiếng Việt', 'Thứ Hai', '2026-10-01 08:00:00');

-- --------------------------------------------------------
-- 2. Table structure for table `wallets`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `wallets`;
CREATE TABLE `wallets` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `type_label` VARCHAR(255) NOT NULL,
  `balance` DECIMAL(15,2) DEFAULT 0.00,
  `account_number` VARCHAR(50) DEFAULT NULL,
  `note` VARCHAR(255) DEFAULT NULL,
  `card_theme` VARCHAR(50) DEFAULT 'dark_green',
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `wallets`
INSERT INTO `wallets` (`id`, `user_id`, `name`, `type_label`, `balance`, `account_number`, `note`, `card_theme`) VALUES
(1, 1, 'Vietcombank', 'Tài khoản ngân hàng', 35000000.00, '2468', 'Tài khoản chi tiêu chính', 'dark_green'),
(2, 1, 'Tiền mặt', 'Ví tiền mặt', 3500000.00, NULL, 'Ví sử dụng hằng ngày', 'mint'),
(3, 1, 'MoMo', 'Ví điện tử', 2000000.00, '0386', 'Ví thanh toán online', 'pink'),
(4, 1, 'Tiết kiệm', 'Quỹ dự phòng', 8000000.00, NULL, 'Dành cho tương lai', 'purple');

-- --------------------------------------------------------
-- 3. Table structure for table `categories`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `categories`;
CREATE TABLE `categories` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `type` ENUM('expense', 'income') NOT NULL,
  `code_num` VARCHAR(10) DEFAULT NULL,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `categories`
INSERT INTO `categories` (`id`, `user_id`, `name`, `type`, `code_num`) VALUES
(1, 1, 'Ăn uống', 'expense', '01'),
(2, 1, 'Mua sắm', 'expense', '02'),
(3, 1, 'Di chuyển', 'expense', '03'),
(4, 1, 'Hóa đơn', 'expense', '04'),
(5, 1, 'Giải trí', 'expense', '05'),
(6, 1, 'Sức khỏe', 'expense', '06'),
(7, 1, 'Giáo dục', 'expense', '07'),
(8, 1, 'Khác', 'expense', '08'),
(9, 1, 'Tiền lương', 'income', '01'),
(10, 1, 'Thưởng', 'income', '02'),
(11, 1, 'Đầu tư', 'income', '03');

-- --------------------------------------------------------
-- 4. Table structure for table `transactions`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `transactions`;
CREATE TABLE `transactions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `wallet_id` INT NOT NULL,
  `category_id` INT NOT NULL,
  `type` ENUM('expense', 'income') NOT NULL,
  `amount` DECIMAL(15,2) NOT NULL,
  `description` VARCHAR(255) NOT NULL,
  `transaction_date` DATE NOT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`wallet_id`) REFERENCES `wallets`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `transactions`
INSERT INTO `transactions` (`id`, `user_id`, `wallet_id`, `category_id`, `type`, `amount`, `description`, `transaction_date`) VALUES
(1, 1, 2, 1, 'expense', 85000.00, 'Ăn trưa cùng đồng nghiệp', '2026-11-06'),
(2, 1, 3, 1, 'expense', 45000.00, 'Cà phê sáng', '2026-11-06'),
(3, 1, 1, 9, 'income', 25000000.00, 'Lương tháng 11', '2026-11-05'),
(4, 1, 1, 2, 'expense', 650000.00, 'Mua sắm tại Uniqlo', '2026-11-04'),
(5, 1, 2, 1, 'expense', 420000.00, 'Đi chợ cuối tuần', '2026-11-03'),
(6, 1, 1, 4, 'expense', 520000.00, 'Thanh toán tiền điện', '2026-11-02'),
(7, 1, 2, 3, 'expense', 70000.00, 'Đổ xăng', '2026-11-01'),
(8, 1, 3, 5, 'expense', 230000.00, 'Vé xem phim CGV', '2026-11-02'),
(9, 1, 1, 5, 'expense', 260000.00, 'Gói Netflix', '2026-11-03'),
(10, 1, 3, 5, 'expense', 90000.00, 'Spotify Premium', '2026-11-04'),
(11, 1, 1, 4, 'expense', 300000.00, 'Hóa đơn Internet Viettel', '2026-11-01'),
(12, 1, 1, 4, 'expense', 150000.00, 'Hóa đơn nước', '2026-11-02'),
(13, 1, 1, 4, 'expense', 550000.00, 'Hóa đơn dịch vụ chung cư', '2026-11-03'),
(14, 1, 1, 2, 'expense', 1150000.00, 'Mua giày mới', '2026-11-02'),
(15, 1, 2, 1, 'expense', 650000.00, 'Ăn tối bạn bè', '2026-11-01'),
(16, 1, 2, 1, 'expense', 65000.00, 'Bữa sáng phở', '2026-11-02'),
(17, 1, 2, 1, 'expense', 75000.00, 'Bữa tối bún bò', '2026-11-03'),
(18, 1, 3, 1, 'expense', 120000.00, 'Đặt đồ ăn trưa Baemin', '2026-11-04'),
(19, 1, 1, 1, 'expense', 900000.00, 'Bữa tối lẩu Haidilao', '2026-11-05'),
(20, 1, 3, 1, 'expense', 85000.00, 'Trà sữa Phúc Long', '2026-11-05'),
(21, 1, 2, 1, 'expense', 55000.00, 'Cà phê Highlands', '2026-11-06'),
(22, 1, 2, 3, 'expense', 150000.00, 'Gửi xe tháng', '2026-11-01'),
(23, 1, 1, 3, 'expense', 480000.00, 'Bảo dưỡng xe máy', '2026-11-03'),
(24, 1, 1, 8, 'expense', 1000000.00, 'Sửa vòi nước bồn rửa', '2026-11-02');

-- --------------------------------------------------------
-- 5. Table structure for table `transfers`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `transfers`;
CREATE TABLE `transfers` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `from_wallet_id` INT NOT NULL,
  `to_wallet_id` INT NOT NULL,
  `amount` DECIMAL(15,2) NOT NULL,
  `note` VARCHAR(255) DEFAULT NULL,
  `transfer_date` DATE NOT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`from_wallet_id`) REFERENCES `wallets`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`to_wallet_id`) REFERENCES `wallets`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `transfers`
INSERT INTO `transfers` (`id`, `user_id`, `from_wallet_id`, `to_wallet_id`, `amount`, `note`, `transfer_date`) VALUES
(1, 1, 1, 2, 2000000.00, 'Rút tiền chi tiêu', '2026-11-04'),
(2, 1, 1, 3, 500000.00, 'Nạp ví điện tử', '2026-11-03'),
(3, 1, 1, 4, 3000000.00, 'Góp quỹ dự phòng', '2026-11-01');

-- --------------------------------------------------------
-- 6. Table structure for table `budgets`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `budgets`;
CREATE TABLE `budgets` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `category_id` INT NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `amount_limit` DECIMAL(15,2) NOT NULL,
  `month_year` VARCHAR(7) NOT NULL,
  `notify_80` TINYINT(1) DEFAULT 1,
  `repeat_monthly` TINYINT(1) DEFAULT 1,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `budgets`
INSERT INTO `budgets` (`id`, `user_id`, `category_id`, `name`, `amount_limit`, `month_year`, `notify_80`, `repeat_monthly`) VALUES
(1, 1, 1, 'Ăn uống', 4000000.00, '2026-11', 1, 1),
(2, 1, 2, 'Mua sắm', 2000000.00, '2026-11', 1, 1),
(3, 1, 3, 'Di chuyển', 1500000.00, '2026-11', 1, 1),
(4, 1, 4, 'Hóa đơn', 2000000.00, '2026-11', 1, 1),
(5, 1, 5, 'Giải trí', 1500000.00, '2026-11', 1, 1),
(6, 1, 8, 'Khác', 4000000.00, '2026-11', 1, 1);

-- --------------------------------------------------------
-- 7. Table structure for table `recurring_transactions`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `recurring_transactions`;
CREATE TABLE `recurring_transactions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `wallet_id` INT NOT NULL,
  `category_id` INT NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `amount` DECIMAL(15,2) NOT NULL,
  `type` ENUM('expense', 'income') NOT NULL,
  `frequency` VARCHAR(50) DEFAULT 'Hằng tháng',
  `next_date` DATE NOT NULL,
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`wallet_id`) REFERENCES `wallets`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `recurring_transactions`
INSERT INTO `recurring_transactions` (`id`, `user_id`, `wallet_id`, `category_id`, `name`, `amount`, `type`, `frequency`, `next_date`, `is_active`) VALUES
(1, 1, 1, 8, 'Tiền thuê nhà', 5000000.00, 'expense', 'Hằng tháng', '2026-11-10', 1),
(2, 1, 1, 4, 'Internet FPT', 220000.00, 'expense', 'Hằng tháng', '2026-11-12', 1),
(3, 1, 3, 5, 'Spotify Premium', 59000.00, 'expense', 'Hằng tháng', '2026-11-15', 1),
(4, 1, 1, 4, 'Tiền điện', 780000.00, 'expense', 'Hằng tháng', '2026-11-20', 1),
(5, 1, 1, 9, 'Lương tháng', 25000000.00, 'income', 'Hằng tháng', '2026-12-05', 1),
(6, 1, 3, 6, 'Thẻ tập gym', 400000.00, 'expense', 'Hằng tháng', '2026-11-30', 0);

SET FOREIGN_KEY_CHECKS = 1;
