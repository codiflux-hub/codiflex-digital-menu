-- =====================================================
-- UPDATE USERS TABLE SCHEMA - ADD USER_TYPE FIELD
-- =====================================================
-- Add user_type field to users table if it doesn't exist
-- user_type: 0 = Master/Admin, 1 = Shop Owner, 2 = Employee

ALTER TABLE `users` ADD COLUMN `user_type` TINYINT(1) NOT NULL DEFAULT 2 COMMENT '0=Master, 1=Owner, 2=Employee';

-- Set existing users appropriately
UPDATE `users` SET `user_type` = 0 WHERE `role` = 'admin' OR `role` = 'master';
UPDATE `users` SET `user_type` = 1 WHERE `role` = 'shop_owner';
UPDATE `users` SET `user_type` = 2 WHERE `role` = 'employee' OR `user_type` IS NULL;

-- =====================================================
-- CREATE OWNER TABLE (if not exists)
-- =====================================================
CREATE TABLE IF NOT EXISTS `owners` (
  `owner_id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL UNIQUE,
  `shop_id` INT DEFAULT NULL,
  `business_name` VARCHAR(200) DEFAULT NULL,
  `pan_number` VARCHAR(20) DEFAULT NULL,
  `gst_number` VARCHAR(20) DEFAULT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `address` TEXT DEFAULT NULL,
  `city` VARCHAR(100) DEFAULT NULL,
  `state` VARCHAR(100) DEFAULT NULL,
  `status` TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1=Active, 0=Inactive',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE,
  FOREIGN KEY (`shop_id`) REFERENCES `shops`(`shop_id`) ON DELETE SET NULL
);

-- =====================================================
-- CREATE EMPLOYEE TABLE
-- =====================================================
CREATE TABLE IF NOT EXISTS `employees` (
  `employee_id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL UNIQUE,
  `owner_id` INT DEFAULT NULL,
  `shop_id` INT DEFAULT NULL,
  `employee_name` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `email` VARCHAR(150) DEFAULT NULL,
  `designation` VARCHAR(100) DEFAULT 'Staff' COMMENT 'Manager, Chef, Waiter, etc',
  `status` TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1=Active, 0=Inactive',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE,
  FOREIGN KEY (`owner_id`) REFERENCES `owners`(`owner_id`) ON DELETE SET NULL,
  FOREIGN KEY (`shop_id`) REFERENCES `shops`(`shop_id`) ON DELETE SET NULL
);

-- =====================================================
-- SAMPLE DATA FOR NEW SYSTEM
-- =====================================================

-- Master Admin
INSERT INTO `users`(`user_id`, `owner_id`, `username`, `password_hash`, `role`, `user_type`, `status`, `created_at`) 
VALUES (1, NULL, 'master_admin', '$2y$10$7J5Q7Z3Q7Z3Q7Z3Q7Z3Q7.7Q7Z3Q7Z3Q7Z3Q7Z3Q7Z3Q7Z3Q7Z3Q', 'master', 0, 1, NOW())
ON DUPLICATE KEY UPDATE `user_type`=0;

-- Shop Owner 1
INSERT INTO `users`(`user_id`, `owner_id`, `username`, `password_hash`, `role`, `user_type`, `status`, `created_at`) 
VALUES (2, NULL, 'owner_abc', '$2y$10$7J5Q7Z3Q7Z3Q7Z3Q7Z3Q7.7Q7Z3Q7Z3Q7Z3Q7Z3Q7Z3Q7Z3Q7Z3Q', 'shop_owner', 1, 1, NOW())
ON DUPLICATE KEY UPDATE `user_type`=1;

-- Employee 1
INSERT INTO `users`(`user_id`, `owner_id`, `username`, `password_hash`, `role`, `user_type`, `status`, `created_at`) 
VALUES (6, NULL, 'employee_john', '$2y$10$7J5Q7Z3Q7Z3Q7Z3Q7Z3Q7.7Q7Z3Q7Z3Q7Z3Q7Z3Q7Z3Q7Z3Q7Z3Q', 'employee', 2, 1, NOW())
ON DUPLICATE KEY UPDATE `user_type`=2;

-- Employee 2
INSERT INTO `users`(`user_id`, `owner_id`, `username`, `password_hash`, `role`, `user_type`, `status`, `created_at`) 
VALUES (7, NULL, 'employee_sarah', '$2y$10$7J5Q7Z3Q7Z3Q7Z3Q7Z3Q7Z3Q7Z3Q7Z3Q7Z3Q7Z3Q7Z3Q7Z3Q7Z3Q', 'employee', 2, 1, NOW())
ON DUPLICATE KEY UPDATE `user_type`=2;
