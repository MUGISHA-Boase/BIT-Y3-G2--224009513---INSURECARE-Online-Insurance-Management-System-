CREATE DATABASE IF NOT EXISTS insurance_system CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE insurance_system;

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(100) NOT NULL,
  `email` varchar(120) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` varchar(50) NOT NULL,
  `account_status` enum('active','inactive','suspended','blocked') NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `email` (`email`),
  CONSTRAINT `chk_users_role` CHECK (`role` IN ('admin','client'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `audit_logs` (
  `audit_id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `actor_user_id` int(11) DEFAULT NULL,
  `actor_role` varchar(20) NOT NULL,
  `action` varchar(80) NOT NULL,
  `entity_type` varchar(80) NOT NULL,
  `entity_id` varchar(64) DEFAULT NULL,
  `details` JSON DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`audit_id`),
  KEY `idx_audit_logs_created` (`created_at`),
  KEY `idx_audit_logs_entity` (`entity_type`, `entity_id`, `created_at`),
  KEY `idx_audit_logs_actor` (`actor_user_id`, `created_at`),
  CONSTRAINT `fk_audit_logs_actor` FOREIGN KEY (`actor_user_id`)
    REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `login_rate_limits` (
  `bucket_type` enum('account_ip','ip') NOT NULL,
  `identifier_hash` char(64) NOT NULL,
  `attempt_count` smallint(5) unsigned NOT NULL,
  `window_started_at` datetime NOT NULL,
  `locked_until` datetime DEFAULT NULL,
  PRIMARY KEY (`bucket_type`, `identifier_hash`),
  KEY `idx_login_rate_limits_expiry` (`window_started_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `clients` (
  `client_id` int(11) NOT NULL AUTO_INCREMENT,
  `full_name` varchar(100) NOT NULL,
  `national_id` varchar(50) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `user_id` int(11) NOT NULL,
  PRIMARY KEY (`client_id`),
  UNIQUE KEY `user_id` (`user_id`),
  UNIQUE KEY `national_id` (`national_id`),
  CONSTRAINT `fk_clients_users` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `admin_profiles` (
  `user_id` int(11) NOT NULL,
  `national_id` varchar(50) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `national_id` (`national_id`),
  CONSTRAINT `fk_admin_profiles_users` FOREIGN KEY (`user_id`)
    REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `notifications` (
  `notification_id` int(11) NOT NULL AUTO_INCREMENT,
  `recipient_user_id` int(11) NOT NULL,
  `event_type` varchar(40) NOT NULL,
  `title` varchar(120) NOT NULL,
  `message` varchar(500) NOT NULL,
  `link` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `read_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`notification_id`),
  KEY `idx_notifications_recipient_read_created` (`recipient_user_id`,`read_at`,`created_at`),
  CONSTRAINT `fk_notifications_recipient` FOREIGN KEY (`recipient_user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `insurance_products` (
  `product_id` int(11) NOT NULL AUTO_INCREMENT,
  `product_name` varchar(100) NOT NULL,
  `description` text NOT NULL,
  `coverage_limit` decimal(14,2) NOT NULL,
  `base_premium` decimal(12,2) NOT NULL,
  `duration_months` smallint(5) unsigned NOT NULL DEFAULT 12,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`product_id`),
  UNIQUE KEY `uq_insurance_products_name` (`product_name`),
  CONSTRAINT `chk_products_coverage` CHECK (`coverage_limit` > 0),
  CONSTRAINT `chk_products_premium` CHECK (`base_premium` > 0),
  CONSTRAINT `chk_products_duration` CHECK (`duration_months` BETWEEN 1 AND 120)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `policies` (
  `policy_id` int(11) NOT NULL AUTO_INCREMENT,
  `client_id` int(11) NOT NULL,
  `product_id` int(11) DEFAULT NULL,
  `policy_number` varchar(30) NOT NULL,
  `policy_type` varchar(100) NOT NULL,
  `premium` decimal(12,2) NOT NULL,
  `coverage_amount` decimal(14,2) DEFAULT NULL,
  `duration_months` smallint(5) unsigned NOT NULL DEFAULT 12,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `status` varchar(50) NOT NULL,
  `requested_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `activated_at` datetime DEFAULT NULL,
  `current_renewal_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`policy_id`),
  UNIQUE KEY `uq_policies_number` (`policy_number`),
  KEY `fk_policies_clients` (`client_id`),
  KEY `fk_policies_product` (`product_id`),
  KEY `fk_policies_approved_by` (`approved_by`),
  KEY `fk_policies_current_renewal` (`current_renewal_id`),
  CONSTRAINT `fk_policies_clients` FOREIGN KEY (`client_id`) REFERENCES `clients` (`client_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_policies_product` FOREIGN KEY (`product_id`) REFERENCES `insurance_products` (`product_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_policies_approved_by` FOREIGN KEY (`approved_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chk_policies_premium` CHECK (`premium` > 0),
  CONSTRAINT `chk_policies_coverage` CHECK (`coverage_amount` IS NULL OR `coverage_amount` > 0),
  CONSTRAINT `chk_policies_dates` CHECK (
    (`start_date` IS NULL AND `end_date` IS NULL) OR
    (`start_date` IS NOT NULL AND `end_date` IS NOT NULL AND `end_date` >= `start_date`)
  ),
  CONSTRAINT `chk_policies_status` CHECK (`status` IN ('pending','payment_pending','active','expired','cancelled','suspended'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `policy_renewals` (
  `renewal_id` int(11) NOT NULL AUTO_INCREMENT,
  `policy_id` int(11) NOT NULL,
  `requested_by` int(11) NOT NULL,
  `product_id` int(11) DEFAULT NULL,
  `product_name` varchar(100) NOT NULL,
  `renewal_premium` decimal(12,2) NOT NULL,
  `coverage_amount` decimal(14,2) NOT NULL,
  `duration_months` smallint(5) unsigned NOT NULL,
  `previous_start_date` date NOT NULL,
  `previous_end_date` date NOT NULL,
  `new_start_date` date DEFAULT NULL,
  `new_end_date` date DEFAULT NULL,
  `status` enum('pending','payment_pending','active','rejected') NOT NULL DEFAULT 'pending',
  `reviewed_by` int(11) DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `activated_at` datetime DEFAULT NULL,
  `applied_at` datetime DEFAULT NULL,
  `rejection_reason` varchar(500) DEFAULT NULL,
  `requested_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`renewal_id`),
  KEY `idx_policy_renewals_policy_status` (`policy_id`, `status`),
  KEY `idx_policy_renewals_due` (`status`, `new_start_date`, `applied_at`),
  CONSTRAINT `fk_policy_renewals_policy` FOREIGN KEY (`policy_id`) REFERENCES `policies` (`policy_id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_policy_renewals_requester` FOREIGN KEY (`requested_by`) REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_policy_renewals_product` FOREIGN KEY (`product_id`) REFERENCES `insurance_products` (`product_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_policy_renewals_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chk_policy_renewals_premium` CHECK (`renewal_premium` > 0),
  CONSTRAINT `chk_policy_renewals_coverage` CHECK (`coverage_amount` > 0),
  CONSTRAINT `chk_policy_renewals_duration` CHECK (`duration_months` BETWEEN 1 AND 120),
  CONSTRAINT `chk_policy_renewals_dates` CHECK (`new_start_date` IS NULL OR `new_end_date` IS NULL OR `new_end_date` >= `new_start_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `policies`
  ADD CONSTRAINT `fk_policies_current_renewal`
  FOREIGN KEY (`current_renewal_id`) REFERENCES `policy_renewals` (`renewal_id`)
  ON DELETE SET NULL ON UPDATE CASCADE;

CREATE TABLE `policy_expiration_notices` (
  `policy_id` int(11) NOT NULL,
  `expiration_date` date NOT NULL,
  `days_before` tinyint(3) unsigned NOT NULL,
  `sent_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`policy_id`, `expiration_date`, `days_before`),
  CONSTRAINT `fk_policy_expiration_notices_policy` FOREIGN KEY (`policy_id`)
    REFERENCES `policies` (`policy_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `chk_policy_expiration_notice_days` CHECK (`days_before` IN (7, 30))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `claims` (
  `claim_id` int(11) NOT NULL AUTO_INCREMENT,
  `policy_id` int(11) NOT NULL,
  `claim_date` date NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `description` text NOT NULL,
  `status` varchar(50) NOT NULL,
  `rejection_reason` text DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `approved_amount` decimal(12,2) DEFAULT NULL,
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `decision_at` datetime DEFAULT NULL,
  `closed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`claim_id`),
  KEY `fk_claims_policies` (`policy_id`),
  KEY `fk_claims_users` (`approved_by`),
  CONSTRAINT `fk_claims_policies` FOREIGN KEY (`policy_id`) REFERENCES `policies` (`policy_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_claims_users` FOREIGN KEY (`approved_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chk_claims_amount` CHECK (`amount` > 0),
  CONSTRAINT `chk_claims_approved_amount` CHECK (`approved_amount` IS NULL OR (`approved_amount` > 0 AND `approved_amount` <= `amount`)),
  CONSTRAINT `chk_claims_status` CHECK (`status` IN ('pending','under_review','approved','rejected'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `claim_documents` (
  `document_id` int(11) NOT NULL AUTO_INCREMENT,
  `claim_id` int(11) NOT NULL,
  `uploaded_by` int(11) DEFAULT NULL,
  `original_name` varchar(255) NOT NULL,
  `stored_name` varchar(80) NOT NULL,
  `mime_type` varchar(100) NOT NULL,
  `file_size` int(10) unsigned NOT NULL,
  `uploaded_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`document_id`),
  UNIQUE KEY `stored_name` (`stored_name`),
  KEY `fk_claim_documents_claim` (`claim_id`),
  KEY `fk_claim_documents_user` (`uploaded_by`),
  CONSTRAINT `fk_claim_documents_claim` FOREIGN KEY (`claim_id`) REFERENCES `claims` (`claim_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_claim_documents_user` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `claim_settlements` (
  `settlement_id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `claim_id` int(11) NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `payment_date` date NOT NULL,
  `method` varchar(50) NOT NULL,
  `reference` varchar(100) DEFAULT NULL,
  `recorded_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`settlement_id`),
  KEY `idx_claim_settlements_claim_date` (`claim_id`, `payment_date`, `settlement_id`),
  KEY `idx_claim_settlements_recorder` (`recorded_by`),
  CONSTRAINT `fk_claim_settlements_claim` FOREIGN KEY (`claim_id`)
    REFERENCES `claims` (`claim_id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_claim_settlements_recorder` FOREIGN KEY (`recorded_by`)
    REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chk_claim_settlements_amount` CHECK (`amount` > 0),
  CONSTRAINT `chk_claim_settlements_method` CHECK (`method` IN ('Cash','Mobile Money','Bank Transfer','Card'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `payment_plans` (
  `plan_id` int(11) NOT NULL AUTO_INCREMENT,
  `policy_id` int(11) NOT NULL,
  `renewal_id` int(11) DEFAULT NULL,
  `total_amount` decimal(12,2) NOT NULL,
  `installment_count` tinyint(3) unsigned NOT NULL,
  `start_date` date NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`plan_id`),
  KEY `idx_payment_plans_policy` (`policy_id`),
  UNIQUE KEY `uq_payment_plans_renewal` (`renewal_id`),
  CONSTRAINT `fk_payment_plans_policy` FOREIGN KEY (`policy_id`) REFERENCES `policies` (`policy_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_payment_plans_renewal` FOREIGN KEY (`renewal_id`) REFERENCES `policy_renewals` (`renewal_id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chk_payment_plan_total` CHECK (`total_amount` > 0),
  CONSTRAINT `chk_payment_plan_installments` CHECK (`installment_count` BETWEEN 1 AND 4)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `payments` (
  `payment_id` int(11) NOT NULL AUTO_INCREMENT,
  `policy_id` int(11) NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `payment_date` date NOT NULL,
  `method` varchar(50) NOT NULL,
  `status` varchar(50) NOT NULL DEFAULT 'pending',
  `reference` varchar(100) DEFAULT NULL,
  `plan_id` int(11) DEFAULT NULL,
  `installment_number` tinyint(3) unsigned DEFAULT NULL,
  `installments_total` tinyint(3) unsigned DEFAULT NULL,
  `due_date` date DEFAULT NULL,
  `payment_details` varchar(500) DEFAULT NULL,
  `proof_stored_name` varchar(40) DEFAULT NULL,
  `proof_original_name` varchar(255) DEFAULT NULL,
  `proof_mime_type` varchar(100) DEFAULT NULL,
  `reviewed_by` int(11) DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `rejection_reason` varchar(500) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`payment_id`),
  UNIQUE KEY `uq_payments_plan_installment` (`plan_id`,`installment_number`),
  KEY `fk_payments_policies` (`policy_id`),
  KEY `fk_payments_reviewer` (`reviewed_by`),
  CONSTRAINT `fk_payments_plan` FOREIGN KEY (`plan_id`) REFERENCES `payment_plans` (`plan_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_payments_policies` FOREIGN KEY (`policy_id`) REFERENCES `policies` (`policy_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_payments_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chk_payments_amount` CHECK (`amount` > 0),
  CONSTRAINT `chk_payments_status` CHECK (`status` IN ('pending','paid','rejected')),
  CONSTRAINT `chk_payments_installment` CHECK (`installment_number` IS NULL OR (`installment_number` BETWEEN 1 AND 4)),
  CONSTRAINT `chk_payments_installments_total` CHECK (`installments_total` IS NULL OR (`installments_total` BETWEEN 1 AND 4))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

