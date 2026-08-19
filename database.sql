CREATE DATABASE IF NOT EXISTS `telegram_reminder_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `telegram_reminder_db`;

-- 管理员表
CREATE TABLE IF NOT EXISTS `admins` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 系统设置表（新增：用于动态存储 Bot Token）
CREATE TABLE IF NOT EXISTS `settings` (
  `setting_key` VARCHAR(50) PRIMARY KEY,
  `setting_value` TEXT NULL,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 初始化默认设置项
INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES ('telegram_bot_token', '') ON DUPLICATE KEY UPDATE `setting_key`=`setting_key`;

-- 用户表（接收者）
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `chat_id` VARCHAR(50) NOT NULL UNIQUE,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 提醒事项表
CREATE TABLE IF NOT EXISTS `reminders` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(255) NOT NULL,
  `scheduled_time` DATETIME NOT NULL,
  `status` ENUM('pending', 'sent', 'failed', 'partially_sent') DEFAULT 'pending',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (`scheduled_time`),
  INDEX (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 提醒消息表（按顺序多条消息）[cite: 1]
CREATE TABLE IF NOT EXISTS `reminder_messages` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `reminder_id` INT NOT NULL,
  `message_text` TEXT NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 1,
  FOREIGN KEY (`reminder_id`) REFERENCES `reminders`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 提醒接收者关联表（多对多）[cite: 1]
CREATE TABLE IF NOT EXISTS `reminder_recipients` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `reminder_id` INT NOT NULL,
  `chat_id` VARCHAR(50) NOT NULL,
  FOREIGN KEY (`reminder_id`) REFERENCES `reminders`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 消息日志表[cite: 1]
CREATE TABLE IF NOT EXISTS `message_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `reminder_id` INT NOT NULL,
  `chat_id` VARCHAR(50) NOT NULL,
  `message_text` TEXT NOT NULL,
  `status` ENUM('sent', 'failed') NOT NULL,
  `sent_time` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`reminder_id`) REFERENCES `reminders`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 默认管理员账号 (用户名: admin | 密码: adminpassword123)
INSERT INTO `admins` (`username`, `password`) 
VALUES ('admin', '$2y$10$wT521/1H57C7wYj0L.X4.O/E8x.9B.B7M4Z4.Kz0I1w2r3t4y5u6i');