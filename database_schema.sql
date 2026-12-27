-- Personal App Database Schema

-- Users Table
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `username` varchar(100) NOT NULL UNIQUE,
  `password` varchar(255) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100),
  `mobile` varchar(20),
  `address` text,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `last_login` datetime,
  `profile_picture` varchar(255)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tasks Table
CREATE TABLE `tasks` (
  `id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `user_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `company_name` varchar(255),
  `status` enum('Open','WIP','Won','Drop','Complete') DEFAULT 'Open',
  `type` enum('Hot','Warm','Cold') DEFAULT 'Warm',
  `requirements` longtext,
  `location` varchar(255),
  `next_followup_date` date,
  `next_followup_time` time,
  `followup_count` int(11) DEFAULT 0,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  INDEX `idx_user_status` (`user_id`, `status`),
  INDEX `idx_followup_date` (`next_followup_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Task Phone Numbers
CREATE TABLE `task_phone_numbers` (
  `id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `task_id` int(11) NOT NULL,
  `phone_number` varchar(20) NOT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`task_id`) REFERENCES `tasks`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Task Email Ids
CREATE TABLE `task_email_ids` (
  `id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `task_id` int(11) NOT NULL,
  `email_id` varchar(255) NOT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`task_id`) REFERENCES `tasks`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Task Attachments
CREATE TABLE `task_attachments` (
  `id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `task_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `remarks` text,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`task_id`) REFERENCES `tasks`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Task Followup History
CREATE TABLE `task_followup_history` (
  `id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `task_id` int(11) NOT NULL,
  `followup_date` datetime NOT NULL,
  `details` longtext,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`task_id`) REFERENCES `tasks`(`id`) ON DELETE CASCADE,
  INDEX `idx_followup_date` (`followup_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- User ID & Password Module (For saving sensitive data like cards, accounts)
CREATE TABLE `user_credentials` (
  `id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `user_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `card_number` varchar(255),
  `exp_date` varchar(5),
  `cvv` varchar(4),
  `address` text,
  `mobile_number` varchar(20),
  `remarks` longtext,
  `is_encrypted` tinyint(1) DEFAULT 1,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  INDEX `idx_user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- User Credentials URLs
CREATE TABLE `credential_urls` (
  `id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `credential_id` int(11) NOT NULL,
  `url` varchar(500) NOT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`credential_id`) REFERENCES `user_credentials`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- User Credentials Attachments
CREATE TABLE `credential_attachments` (
  `id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `credential_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `remarks` text,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`credential_id`) REFERENCES `user_credentials`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Documents Table
CREATE TABLE `documents` (
  `id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `user_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `type` varchar(100),
  `number` varchar(100),
  `nominee` varchar(255),
  `address` text,
  `mobile` varchar(20),
  `remarks` longtext,
  `url` varchar(500),
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  INDEX `idx_user_id` (`user_id`),
  INDEX `idx_type` (`type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Document Attachments
CREATE TABLE `document_attachments` (
  `id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `document_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `remarks` text,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`document_id`) REFERENCES `documents`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default admin user (password: admin - MD5 hash of 'admin')
INSERT INTO `users` (`username`, `password`, `name`, `email`, `mobile`, `address`) 
VALUES ('admin', '21232f297a57a5a743894a0e4a801fc3', 'Admin User', 'admin@personal.app', '9999999999', 'Admin Office');

-- Create Views for Dashboard
CREATE VIEW `today_tasks` AS
SELECT * FROM tasks 
WHERE next_followup_date = CURDATE()
ORDER BY next_followup_time ASC;

CREATE VIEW `today_followups` AS
SELECT t.*, tfh.followup_date, tfh.details 
FROM tasks t
LEFT JOIN task_followup_history tfh ON t.id = tfh.task_id
WHERE DATE(tfh.followup_date) = CURDATE()
ORDER BY tfh.followup_date DESC;
