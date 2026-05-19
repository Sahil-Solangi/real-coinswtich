-- CoinSwitch — MySQL schema
-- Import in phpMyAdmin or: mysql -u root -p < database/schema.sql

CREATE DATABASE IF NOT EXISTS coinswitch_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE coinswitch_db;

-- Users
CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(64) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  country VARCHAR(80) DEFAULT NULL,
  invite_code VARCHAR(32) DEFAULT NULL,
  inr_balance DECIMAL(18, 2) NOT NULL DEFAULT 0.00,
  credit_score INT NOT NULL DEFAULT 100,
  vip_level VARCHAR(16) NOT NULL DEFAULT 'VIP1',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_username (username)
) ENGINE=InnoDB;

-- Spot / crypto balances per user
CREATE TABLE IF NOT EXISTS user_balances (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  symbol VARCHAR(16) NOT NULL,
  available DECIMAL(24, 8) NOT NULL DEFAULT 0,
  lockup DECIMAL(24, 8) NOT NULL DEFAULT 0,
  freeze DECIMAL(24, 8) NOT NULL DEFAULT 0,
  color VARCHAR(16) DEFAULT '#333333',
  fiat_usd DECIMAL(18, 2) NOT NULL DEFAULT 0.00,
  UNIQUE KEY uk_user_symbol (user_id, symbol),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_user_id (user_id)
) ENGINE=InnoDB;

-- Recharge (INR) requests
CREATE TABLE IF NOT EXISTS recharge_orders (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  amount_inr DECIMAL(18, 2) NOT NULL,
  payment_method VARCHAR(64) NOT NULL DEFAULT 'Bank Card',
  status ENUM('pending', 'completed', 'rejected') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_recharge_user (user_id)
) ENGINE=InnoDB;

-- Withdrawal requests
CREATE TABLE IF NOT EXISTS withdraw_orders (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  amount_inr DECIMAL(18, 2) NOT NULL,
  currency VARCHAR(8) NOT NULL DEFAULT 'INR',
  bank_name VARCHAR(120) DEFAULT NULL,
  account_name VARCHAR(120) DEFAULT NULL,
  account_number VARCHAR(64) DEFAULT NULL,
  ifsc VARCHAR(32) DEFAULT NULL,
  status ENUM('pending', 'completed', 'rejected') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_withdraw_user (user_id)
) ENGINE=InnoDB;

-- Support chat messages
CREATE TABLE IF NOT EXISTS support_messages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  sender ENUM('user', 'agent') NOT NULL DEFAULT 'user',
  message TEXT NOT NULL,
  file_name VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_support_user (user_id)
) ENGINE=InnoDB;

-- Demo user: username = demo  |  password = password
INSERT INTO users (username, password_hash, country, inr_balance, credit_score, vip_level)
VALUES (
  'demo',
  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
  'India',
  5000.00,
  100,
  'VIP1'
) ON DUPLICATE KEY UPDATE username = username;

SET @demo_id = (SELECT id FROM users WHERE username = 'demo' LIMIT 1);

INSERT INTO user_balances (user_id, symbol, available, lockup, freeze, color, fiat_usd) VALUES
(@demo_id, 'USDT', 1250.50000000, 0, 100.00000000, '#26a17b', 1250.50),
(@demo_id, 'BTC',  0.01500000, 0, 0, '#f7931a', 1350.00),
(@demo_id, 'ETH',  0.25000000, 0, 0, '#627eea', 800.00),
(@demo_id, 'DOGE', 5000.00000000, 0, 0, '#c2a633', 450.00),
(@demo_id, 'BNB',  1.20000000, 0, 0, '#f3ba2f', 720.00),
(@demo_id, 'SOL',  8.50000000, 0, 0, '#14f195', 850.00),
(@demo_id, 'ADA',  2000.00000000, 0, 0, '#0033ad', 980.00),
(@demo_id, 'XRP',  1500.00000000, 0, 0, '#23292f', 900.00),
(@demo_id, 'BCH',  0.50000000, 0, 0, '#8dc351', 240.00)
ON DUPLICATE KEY UPDATE available = VALUES(available);
