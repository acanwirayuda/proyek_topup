-- Database initialization for GamingHouse

CREATE DATABASE IF NOT EXISTS `gaminghouse_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `gaminghouse_db`;

-- 1. Users Table
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `fullname` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `phone` VARCHAR(20) DEFAULT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'user') DEFAULT 'user',
  `status` ENUM('active', 'inactive', 'blocked') DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Games Table
CREATE TABLE IF NOT EXISTS `games` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(100) NOT NULL UNIQUE,
  `image` VARCHAR(255) DEFAULT NULL,
  `description` TEXT DEFAULT NULL,
  `status` ENUM('active', 'inactive') DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Categories Table (e.g., Mobile, PC, Voucher)
CREATE TABLE IF NOT EXISTS `categories` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Add category_id to games table for better classification
ALTER TABLE `games` ADD COLUMN `category_id` INT DEFAULT NULL AFTER `id`;
ALTER TABLE `games` ADD CONSTRAINT `fk_games_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL;

-- 4. Products Table
CREATE TABLE IF NOT EXISTS `products` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `game_id` INT NOT NULL,
  `name` VARCHAR(100) NOT NULL, -- e.g. "86 Diamonds"
  `diamond_amount` INT NOT NULL DEFAULT 0,
  `price` DECIMAL(10,2) NOT NULL,
  `status` ENUM('active', 'inactive') DEFAULT 'active',
  FOREIGN KEY (`game_id`) REFERENCES `games`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. Transactions Table
CREATE TABLE IF NOT EXISTS `transactions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `invoice_number` VARCHAR(50) NOT NULL UNIQUE,
  `user_id` INT DEFAULT NULL, -- Nullable if guest topup
  `game_id` INT NOT NULL,
  `product_id` INT NOT NULL,
  `game_user_id` VARCHAR(100) NOT NULL,
  `server_id` VARCHAR(50) DEFAULT NULL,
  `payment_method` VARCHAR(50) DEFAULT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `status` ENUM('pending', 'paid', 'completed', 'failed', 'expired') DEFAULT 'pending',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`game_id`) REFERENCES `games`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. Payments Table
CREATE TABLE IF NOT EXISTS `payments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `transaction_id` INT NOT NULL,
  `gateway_reference` VARCHAR(100) DEFAULT NULL,
  `payment_method` VARCHAR(50) DEFAULT NULL,
  `paid_amount` DECIMAL(10,2) NOT NULL,
  `payment_status` VARCHAR(50) DEFAULT NULL,
  `paid_at` TIMESTAMP NULL DEFAULT NULL,
  FOREIGN KEY (`transaction_id`) REFERENCES `transactions`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. Promotions Table
CREATE TABLE IF NOT EXISTS `promotions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(150) NOT NULL,
  `discount` DECIMAL(5,2) NOT NULL DEFAULT 0.00, -- percentage
  `start_date` DATE NOT NULL,
  `end_date` DATE NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 8. Banners Table
CREATE TABLE IF NOT EXISTS `banners` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(150) NOT NULL,
  `image` VARCHAR(255) NOT NULL,
  `link` VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 9. Settings Table
CREATE TABLE IF NOT EXISTS `settings` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `site_name` VARCHAR(100) NOT NULL DEFAULT 'GamingHouse',
  `logo` VARCHAR(255) DEFAULT NULL,
  `favicon` VARCHAR(255) DEFAULT NULL,
  `midtrans_client_key` VARCHAR(255) DEFAULT NULL,
  `midtrans_server_key` VARCHAR(255) DEFAULT NULL,
  `midtrans_is_production` TINYINT(1) DEFAULT 0 -- 0: Sandbox, 1: Production
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed Settings
INSERT INTO `settings` (`id`, `site_name`, `midtrans_client_key`, `midtrans_server_key`, `midtrans_is_production`) 
VALUES (1, 'GamingHouse', 'SB-Mid-client-dummykey', 'SB-Mid-server-dummykey', 0)
ON DUPLICATE KEY UPDATE `site_name` = 'GamingHouse';

-- Seed Users (default admin: admin@gaminghouse.com / password: admin123, user: user@gaminghouse.com / password: user123)
-- Using PHP password_hash for safety. Here are dummy pre-generated hashes for bcrypt of 'admin123' and 'user123'
INSERT INTO `users` (`fullname`, `email`, `phone`, `password`, `role`, `status`) VALUES
('Administrator', 'admin@gaminghouse.com', '08123456789', '$2y$10$C82oQ/E2TvhP/BebP6kWe.f8c2b5Vepc69B8f5.D3w7tq9zS7Q90G', 'admin', 'active'),
('Gamer User', 'user@gaminghouse.com', '08987654321', '$2y$10$wT0XkO07r2XJ2Y5B0.uWXeTfFw6Fm.4Qf2g6Xy2u7qA.9n1Bf3KqG', 'user', 'active')
ON DUPLICATE KEY UPDATE `fullname` = `fullname`;

-- Seed Categories
INSERT INTO `categories` (`id`, `name`) VALUES
(1, 'Mobile Games'),
(2, 'PC Games'),
(3, 'Console Games'),
(4, 'Vouchers')
ON DUPLICATE KEY UPDATE `name` = `name`;

-- Seed Games
INSERT INTO `games` (`id`, `category_id`, `name`, `slug`, `image`, `description`, `status`) VALUES
(1, 1, 'Mobile Legends', 'mobile-legends', 'mlbb.png', 'Top Up MLBB Diamond termurah, aman, dan instan langsung masuk ke ID Game kamu.', 'active'),
(2, 1, 'Free Fire', 'free-fire', 'ff.png', 'Top Up Free Fire Diamond resmi dan murah hanya dalam hitungan detik.', 'active'),
(3, 1, 'PUBG Mobile', 'pubg-mobile', 'pubgm.png', 'Top Up UC PUBG Mobile langsung ke akun game dengan harga bersaing.', 'active'),
(4, 2, 'Valorant', 'valorant', 'valorant.png', 'Beli Valorant Points cepat, aman, dan otomatis masuk.', 'active'),
(5, 1, 'Honor of Kings', 'honor-of-kings', 'hok.png', 'Top Up Tokens Honor of Kings instan 24 jam dengan harga promo terbaik.', 'active'),
(6, 1, 'Call of Duty Mobile', 'call-of-duty-mobile', 'codm.png', 'Beli CP CODM murah, aman, dan otomatis masuk ke akun Anda.', 'active'),
(7, 2, 'Genshin Impact', 'genshin-impact', 'genshin.png', 'Top Up Genesis Crystal Genshin Impact murah via UID resmi.', 'active'),
(8, 2, 'Honkai Star Rail', 'honkai-star-rail', 'hsr.png', 'Beli Oneiric Shards Honkai Star Rail aman dan legal 100%.', 'active')
ON DUPLICATE KEY UPDATE `name` = `name`;

-- Seed Products
INSERT INTO `products` (`game_id`, `name`, `diamond_amount`, `price`, `status`) VALUES
-- Mobile Legends
(1, '3 Diamonds', 3, 1500.00, 'active'),
(1, '12 Diamonds', 12, 4000.00, 'active'),
(1, '50 Diamonds', 50, 16000.00, 'active'),
(1, '86 Diamonds', 86, 22000.00, 'active'),
(1, '172 Diamonds', 172, 43500.00, 'active'),
(1, '257 Diamonds', 257, 65000.00, 'active'),
(1, '706 Diamonds', 706, 175000.00, 'active'),
-- Free Fire
(2, '5 Diamonds', 5, 1000.00, 'active'),
(2, '12 Diamonds', 12, 2000.00, 'active'),
(2, '50 Diamonds', 50, 8000.00, 'active'),
(2, '70 Diamonds', 70, 10000.00, 'active'),
(2, '140 Diamonds', 140, 20000.00, 'active'),
(2, '355 Diamonds', 355, 50000.00, 'active'),
-- PUBG Mobile
(3, '60 UC', 60, 15000.00, 'active'),
(3, '325 UC', 325, 75000.00, 'active'),
(3, '660 UC', 660, 150000.00, 'active'),
-- Valorant
(4, '125 Points', 125, 15000.00, 'active'),
(4, '475 Points', 475, 50000.00, 'active'),
(4, '1000 Points', 1000, 100000.00, 'active'),
-- Honor of Kings
(5, '8 Tokens', 8, 2000.00, 'active'),
(5, '80 Tokens', 80, 17000.00, 'active'),
(5, '240 Tokens', 240, 52000.00, 'active'),
-- Call of Duty Mobile
(6, '31 CP', 31, 5000.00, 'active'),
(6, '62 CP', 62, 10000.00, 'active'),
(6, '127 CP', 127, 20000.00, 'active'),
-- Genshin Impact
(7, '60 Crystals', 60, 16000.00, 'active'),
(7, '300 Crystals', 300, 79000.00, 'active'),
-- Honkai Star Rail
(8, '60 Shards', 60, 16000.00, 'active'),
(8, '300 Shards', 300, 79000.00, 'active')
ON DUPLICATE KEY UPDATE `price` = `price`;
