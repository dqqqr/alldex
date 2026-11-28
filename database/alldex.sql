-- Alldex - Database Structure Export
-- Compatible with MySQL 8 / MariaDB 10.4+ (XAMPP)
--
-- Database: `alldex`
--
-- Demo accounts (password / PIN):
--   admin@alldex.id   Admin@1234   (admin)
--   teller@alldex.id  Teller@1234  (teller)
--   budi.santoso@gmail.com  Nasabah@123  PIN 482915 (customer)
--   siti.rahma@gmail.com    Nasabah@123  PIN 730264 (customer)

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+07:00";

/*!40101 SET NAMES utf8mb4 */;

CREATE DATABASE IF NOT EXISTS `alldex` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `alldex`;

DROP TABLE IF EXISTS `audit_logs`;
DROP TABLE IF EXISTS `password_resets`;
DROP TABLE IF EXISTS `loans`;
DROP TABLE IF EXISTS `beneficiaries`;
DROP TABLE IF EXISTS `transactions`;
DROP TABLE IF EXISTS `accounts`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `users`;

-- --------------------------------------------------------

--
-- Table structure for table `users`
-- role   : admin, teller, customer (guest = visitor that is not logged in)
-- status : active, locked (blocked by admin), inactive (deleted / soft delete)
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `full_name` varchar(100) NOT NULL,
  `email_address` varchar(256) NOT NULL,
  `phone_number` varchar(20) NOT NULL,
  `address` varchar(255) DEFAULT NULL,
  `password` varchar(256) NOT NULL,
  `pin_hash` varchar(256) DEFAULT NULL,
  `role` enum('admin','teller','customer') NOT NULL DEFAULT 'customer',
  `status` enum('active','locked','inactive') NOT NULL DEFAULT 'active',
  `profile_photo_path` varchar(256) DEFAULT NULL,
  `failed_login_attempts` int(11) NOT NULL DEFAULT 0,
  `locked_until` datetime DEFAULT NULL,
  `failed_pin_attempts` int(11) NOT NULL DEFAULT 0,
  `pin_locked_until` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email_address`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `products` (savings products, managed by admin)
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `description` varchar(500) NOT NULL,
  `interest_rate` decimal(5,2) NOT NULL DEFAULT 0.00,
  `min_balance` decimal(15,2) NOT NULL DEFAULT 0.00,
  `monthly_fee` decimal(15,2) NOT NULL DEFAULT 0.00,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_products_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `accounts` (bank accounts / rekening)
-- Balance uses DECIMAL so there is no floating point rounding error.
--

CREATE TABLE `accounts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `account_number` char(10) NOT NULL,
  `user_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `balance` decimal(15,2) NOT NULL DEFAULT 0.00,
  `status` enum('active','frozen','closed') NOT NULL DEFAULT 'active',
  `opened_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `closed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_accounts_number` (`account_number`),
  KEY `idx_accounts_user` (`user_id`),
  KEY `idx_accounts_product` (`product_id`),
  CONSTRAINT `fk_accounts_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_accounts_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  CONSTRAINT `fk_accounts_opened_by` FOREIGN KEY (`opened_by`) REFERENCES `users` (`id`),
  CONSTRAINT `chk_accounts_balance` CHECK (`balance` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `transactions`
-- Insert and view only. Financial records are never updated or deleted.
--

CREATE TABLE `transactions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `reference_no` varchar(20) NOT NULL,
  `type` enum('transfer','deposit','withdrawal','loan_disbursement') NOT NULL,
  `from_account_id` int(11) DEFAULT NULL,
  `to_account_id` int(11) DEFAULT NULL,
  `amount` decimal(15,2) NOT NULL,
  `description` varchar(100) DEFAULT NULL,
  `performed_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_transactions_reference` (`reference_no`),
  KEY `idx_transactions_from` (`from_account_id`),
  KEY `idx_transactions_to` (`to_account_id`),
  CONSTRAINT `fk_transactions_from` FOREIGN KEY (`from_account_id`) REFERENCES `accounts` (`id`),
  CONSTRAINT `fk_transactions_to` FOREIGN KEY (`to_account_id`) REFERENCES `accounts` (`id`),
  CONSTRAINT `fk_transactions_user` FOREIGN KEY (`performed_by`) REFERENCES `users` (`id`),
  CONSTRAINT `chk_transactions_amount` CHECK (`amount` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `beneficiaries` (saved transfer recipients)
--

CREATE TABLE `beneficiaries` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `account_id` int(11) NOT NULL,
  `nickname` varchar(50) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_beneficiaries_user_account` (`user_id`,`account_id`),
  KEY `idx_beneficiaries_account` (`account_id`),
  CONSTRAINT `fk_beneficiaries_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_beneficiaries_account` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `loans` (loan applications)
--

CREATE TABLE `loans` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `account_id` int(11) NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `tenor_months` int(11) NOT NULL,
  `purpose` varchar(255) NOT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `reviewed_by` int(11) DEFAULT NULL,
  `review_note` varchar(255) DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_loans_user` (`user_id`),
  KEY `idx_loans_account` (`account_id`),
  CONSTRAINT `fk_loans_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_loans_account` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`),
  CONSTRAINT `fk_loans_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
-- Only the SHA-256 hash of the token is stored, never the token itself.
--

CREATE TABLE `password_resets` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `token_hash` char(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `request_ip` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_password_resets_token` (`token_hash`),
  KEY `idx_password_resets_user` (`user_id`),
  CONSTRAINT `fk_password_resets_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(50) NOT NULL,
  `details` varchar(255) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_audit_logs_user` (`user_id`),
  KEY `idx_audit_logs_action` (`action`),
  CONSTRAINT `fk_audit_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Seed data
--

INSERT INTO `users` (`id`, `full_name`, `email_address`, `phone_number`, `address`, `password`, `pin_hash`, `role`, `status`) VALUES
(1, 'Admin Alldex', 'admin@alldex.id', '081200000001', 'Jl. K.H. Syahdan No. 9, Jakarta Barat', '$2y$10$OJj.1qaJHj4RxiwoU/7iuePu4xN0WhmHqWEUSp.N0nIpOSJMcP4ES', NULL, 'admin', 'active'),
(2, 'Rina Teller', 'teller@alldex.id', '081200000002', 'Jl. Kemanggisan Ilir No. 3, Jakarta Barat', '$2y$10$icdUNCWQoLwYPj0tR0o3q.paOhbxr/miJOnc71vZwoCLA9AebdyI2', NULL, 'teller', 'active'),
(3, 'Budi Santoso', 'budi.santoso@gmail.com', '081234567890', 'Jl. Anggrek No. 12, Jakarta Barat', '$2y$10$7BJeiABK43yGi/IMK0SmBOu8DprpGBRtFWwRO6k950gCNQl6/CMrm', '$2y$10$tmrjc4JJIK9bWmJiIDxRqu4BW8aWJinhP0NCa5RwhqARulPRQKXF6', 'customer', 'active'),
(4, 'Siti Rahma', 'siti.rahma@gmail.com', '085711223344', 'Jl. Palmerah Utara No. 5, Jakarta Barat', '$2y$10$7BJeiABK43yGi/IMK0SmBOu8DprpGBRtFWwRO6k950gCNQl6/CMrm', '$2y$10$pj33zPqSarFX6dEoN6Sm..eBKUsD7nnOcqfWU.TMjnyBSajf8TDZW', 'customer', 'active');

INSERT INTO `products` (`id`, `name`, `description`, `interest_rate`, `min_balance`, `monthly_fee`, `is_active`) VALUES
(1, 'Tabungan Reguler', 'Everyday savings account with free transfers between Alldex accounts.', 0.50, 50000.00, 5000.00, 1),
(2, 'Tabungan Pelajar', 'Savings account for students with a low minimum balance and no monthly fee.', 0.25, 10000.00, 0.00, 1),
(3, 'Tabungan Bisnis', 'Higher interest savings account for small business owners.', 1.25, 500000.00, 15000.00, 1);

INSERT INTO `accounts` (`id`, `account_number`, `user_id`, `product_id`, `balance`, `status`, `opened_by`) VALUES
(1, '8810000001', 3, 1, 5000000.00, 'active', 2),
(2, '8810000002', 3, 3, 10000000.00, 'active', 2),
(3, '8810000003', 4, 2, 2500000.00, 'active', 2);

INSERT INTO `transactions` (`id`, `reference_no`, `type`, `from_account_id`, `to_account_id`, `amount`, `description`, `performed_by`) VALUES
(1, 'TRX000000SEED0001', 'deposit', NULL, 1, 5500000.00, 'Initial cash deposit', 2),
(2, 'TRX000000SEED0002', 'deposit', NULL, 2, 10000000.00, 'Initial cash deposit', 2),
(3, 'TRX000000SEED0003', 'deposit', NULL, 3, 2000000.00, 'Initial cash deposit', 2),
(4, 'TRX000000SEED0004', 'transfer', 1, 3, 500000.00, 'Uang kos bulan ini', 3);

INSERT INTO `beneficiaries` (`id`, `user_id`, `account_id`, `nickname`) VALUES
(1, 3, 3, 'Siti (adik)');

INSERT INTO `loans` (`id`, `user_id`, `account_id`, `amount`, `tenor_months`, `purpose`, `status`) VALUES
(1, 3, 1, 15000000.00, 12, 'Home renovation for the kitchen and roof', 'pending');

COMMIT;
