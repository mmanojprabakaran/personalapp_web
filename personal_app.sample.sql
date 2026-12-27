-- Sanitized sample dump for local setup.
-- Personal records, phone numbers, emails, and card details have been replaced.

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

CREATE TABLE `credential_attachments` (
  `id` int(11) NOT NULL,
  `credential_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `remarks` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `credential_attachments` (`id`, `credential_id`, `name`, `file_path`, `remarks`, `created_at`) VALUES
(1, 1, 'Sample Front', 'credentials/sample-card-front.jpg', 'Sample attachment', '2026-03-20 10:15:28'),
(2, 1, 'Sample Back', 'credentials/sample-card-back.jpg', 'Sample attachment', '2026-03-20 10:15:28');

CREATE TABLE `credential_phone_numbers` (
  `id` int(11) NOT NULL,
  `credential_id` int(11) NOT NULL,
  `phone_number` varchar(20) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `credential_phone_numbers` (`id`, `credential_id`, `phone_number`, `created_at`) VALUES
(1, 1, '9000000001', '2026-03-20 10:15:28'),
(2, 1, '9000000002', '2026-03-20 10:15:28');

CREATE TABLE `credential_urls` (
  `id` int(11) NOT NULL,
  `credential_id` int(11) NOT NULL,
  `url` varchar(500) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `credential_urls` (`id`, `credential_id`, `url`, `created_at`) VALUES
(1, 1, 'http://localhost/personal_app', '2026-03-20 10:15:28'),
(2, 1, 'https://example.com/card', '2026-03-20 10:15:28');

CREATE TABLE `documents` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `type` varchar(100) DEFAULT NULL,
  `number` varchar(100) DEFAULT NULL,
  `nominee` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `mobile` varchar(20) DEFAULT NULL,
  `remarks` longtext DEFAULT NULL,
  `url` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `documents` (`id`, `user_id`, `name`, `type`, `number`, `nominee`, `address`, `mobile`, `remarks`, `url`, `created_at`, `updated_at`) VALUES
(1, 1, 'Sample License', 'License', 'DOC-0001', 'Sample Nominee', 'Sample City', '9000000001', '', NULL, '2026-03-20 10:24:20', '2026-03-20 10:24:20');

CREATE TABLE `document_attachments` (
  `id` int(11) NOT NULL,
  `document_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `remarks` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `document_attachments` (`id`, `document_id`, `name`, `file_path`, `remarks`, `created_at`) VALUES
(1, 1, 'License Front', 'documents/sample-license-front.jpg', '', '2026-03-20 10:25:22'),
(2, 1, 'License Back', 'documents/sample-license-back.jpg', '', '2026-03-20 10:25:22');

CREATE TABLE `document_phone_numbers` (
  `id` int(11) NOT NULL,
  `document_id` int(11) NOT NULL,
  `phone_number` varchar(20) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `document_phone_numbers` (`id`, `document_id`, `phone_number`, `created_at`) VALUES
(1, 1, '9000000001', '2026-03-20 10:25:22'),
(2, 1, '9000000002', '2026-03-20 10:25:22');

CREATE TABLE `document_urls` (
  `id` int(11) NOT NULL,
  `document_id` int(11) NOT NULL,
  `url` varchar(500) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `document_urls` (`id`, `document_id`, `url`, `created_at`) VALUES
(1, 1, 'http://localhost/personal_app', '2026-03-20 10:25:22'),
(2, 1, 'https://example.com/document', '2026-03-20 10:25:22');

CREATE TABLE `tasks` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `company_name` varchar(255) DEFAULT NULL,
  `status` enum('Open','WIP','Won','Drop','Complete') DEFAULT 'Open',
  `type` enum('Hot','Warm','Cold') DEFAULT 'Warm',
  `requirements` longtext DEFAULT NULL,
  `location` varchar(255) DEFAULT NULL,
  `next_followup_date` date DEFAULT NULL,
  `next_followup_time` time DEFAULT NULL,
  `followup_count` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tasks` (`id`, `user_id`, `name`, `company_name`, `status`, `type`, `requirements`, `location`, `next_followup_date`, `next_followup_time`, `followup_count`, `created_at`, `updated_at`) VALUES
(1, 1, 'Sample Renewal', 'Sample Company', 'Open', 'Hot', '', 'Sample City', '2026-03-20', '16:00:00', 1, '2026-03-20 10:09:57', '2026-04-02 10:17:42');

CREATE TABLE `task_attachments` (
  `id` int(11) NOT NULL,
  `task_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `remarks` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `task_attachments` (`id`, `task_id`, `name`, `file_path`, `remarks`, `created_at`) VALUES
(1, 1, 'Sample Proposal', 'tasks/sample-proposal.jpg', '', '2026-03-20 10:09:57');

CREATE TABLE `task_email_ids` (
  `id` int(11) NOT NULL,
  `task_id` int(11) NOT NULL,
  `email_id` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `task_email_ids` (`id`, `task_id`, `email_id`, `created_at`) VALUES
(1, 1, 'user@example.com', '2026-03-20 10:09:57'),
(2, 1, 'contact@example.com', '2026-03-20 10:09:57');

CREATE TABLE `task_followup_history` (
  `id` int(11) NOT NULL,
  `task_id` int(11) NOT NULL,
  `followup_date` datetime NOT NULL,
  `details` longtext DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `task_followup_history` (`id`, `task_id`, `followup_date`, `details`, `created_at`) VALUES
(1, 1, '2026-03-21 09:45:00', 'Sample follow-up', '2026-03-20 10:13:05');

CREATE TABLE `task_phone_numbers` (
  `id` int(11) NOT NULL,
  `task_id` int(11) NOT NULL,
  `phone_number` varchar(20) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `task_phone_numbers` (`id`, `task_id`, `phone_number`, `created_at`) VALUES
(1, 1, '9000000001', '2026-03-20 10:09:57'),
(2, 1, '9000000002', '2026-03-20 10:09:57');

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `mobile` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `last_login` datetime DEFAULT NULL,
  `profile_picture` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` (`id`, `username`, `password`, `name`, `email`, `mobile`, `address`, `created_at`, `updated_at`, `last_login`, `profile_picture`) VALUES
(1, 'admin', '21232f297a57a5a743894a0e4a801fc3', 'Admin User', 'admin@example.com', '9000000000', 'Sample Office', '2026-03-17 10:50:12', '2026-04-02 10:17:42', NULL, NULL);

CREATE TABLE `user_credentials` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `card_number` varchar(255) DEFAULT NULL,
  `exp_date` varchar(5) DEFAULT NULL,
  `cvv` varchar(4) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `mobile_number` varchar(20) DEFAULT NULL,
  `remarks` longtext DEFAULT NULL,
  `is_encrypted` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `user_credentials` (`id`, `user_id`, `name`, `card_number`, `exp_date`, `cvv`, `address`, `mobile_number`, `remarks`, `is_encrypted`, `created_at`, `updated_at`) VALUES
(1, 1, 'Sample Card', '4111 1111 1111 1111', '12/30', '123', 'Sample City', '9000000001', '', 0, '2026-03-20 10:15:28', '2026-03-20 10:15:28');

ALTER TABLE `credential_attachments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `credential_id` (`credential_id`);

ALTER TABLE `credential_phone_numbers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `credential_id` (`credential_id`);

ALTER TABLE `credential_urls`
  ADD PRIMARY KEY (`id`),
  ADD KEY `credential_id` (`credential_id`);

ALTER TABLE `documents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_type` (`type`);

ALTER TABLE `document_attachments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `document_id` (`document_id`);

ALTER TABLE `document_phone_numbers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `document_id` (`document_id`);

ALTER TABLE `document_urls`
  ADD PRIMARY KEY (`id`),
  ADD KEY `document_id` (`document_id`);

ALTER TABLE `tasks`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_status` (`user_id`,`status`),
  ADD KEY `idx_followup_date` (`next_followup_date`);

ALTER TABLE `task_attachments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `task_id` (`task_id`);

ALTER TABLE `task_email_ids`
  ADD PRIMARY KEY (`id`),
  ADD KEY `task_id` (`task_id`);

ALTER TABLE `task_followup_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `task_id` (`task_id`),
  ADD KEY `idx_followup_date` (`followup_date`);

ALTER TABLE `task_phone_numbers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `task_id` (`task_id`);

ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

ALTER TABLE `user_credentials`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`);

ALTER TABLE `credential_attachments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

ALTER TABLE `credential_phone_numbers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

ALTER TABLE `credential_urls`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

ALTER TABLE `documents`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

ALTER TABLE `document_attachments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

ALTER TABLE `document_phone_numbers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

ALTER TABLE `document_urls`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

ALTER TABLE `tasks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

ALTER TABLE `task_attachments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

ALTER TABLE `task_email_ids`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

ALTER TABLE `task_followup_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

ALTER TABLE `task_phone_numbers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

ALTER TABLE `user_credentials`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

ALTER TABLE `credential_attachments`
  ADD CONSTRAINT `credential_attachments_ibfk_1` FOREIGN KEY (`credential_id`) REFERENCES `user_credentials` (`id`) ON DELETE CASCADE;

ALTER TABLE `credential_urls`
  ADD CONSTRAINT `credential_urls_ibfk_1` FOREIGN KEY (`credential_id`) REFERENCES `user_credentials` (`id`) ON DELETE CASCADE;

ALTER TABLE `documents`
  ADD CONSTRAINT `documents_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

ALTER TABLE `document_attachments`
  ADD CONSTRAINT `document_attachments_ibfk_1` FOREIGN KEY (`document_id`) REFERENCES `documents` (`id`) ON DELETE CASCADE;

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
