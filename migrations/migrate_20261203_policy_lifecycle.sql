-- Back up the database first. Run after the auth-management migration, once.
ALTER TABLE policies
    MODIFY COLUMN start_date DATE NULL,
    MODIFY COLUMN end_date DATE NULL,
    ADD COLUMN duration_months SMALLINT UNSIGNED NOT NULL DEFAULT 12 AFTER coverage_amount,
    ADD COLUMN requested_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ADD COLUMN approved_by INT NULL,
    ADD COLUMN approved_at DATETIME NULL,
    ADD COLUMN activated_at DATETIME NULL,
    ADD COLUMN current_renewal_id INT NULL,
    ADD KEY fk_policies_approved_by (approved_by),
    ADD KEY fk_policies_current_renewal (current_renewal_id),
    ADD CONSTRAINT fk_policies_approved_by FOREIGN KEY (approved_by)
        REFERENCES users(user_id) ON DELETE SET NULL ON UPDATE CASCADE;

ALTER TABLE policies
    DROP CONSTRAINT chk_policies_dates,
    DROP CONSTRAINT chk_policies_status,
    ADD CONSTRAINT chk_policies_dates
        CHECK ((start_date IS NULL AND end_date IS NULL)
            OR (start_date IS NOT NULL AND end_date IS NOT NULL AND end_date >= start_date)),
    ADD CONSTRAINT chk_policies_status
        CHECK (status IN ('pending','payment_pending','active','expired','cancelled','suspended'));

CREATE TABLE policy_renewals (
    renewal_id INT AUTO_INCREMENT PRIMARY KEY,
    policy_id INT NOT NULL,
    requested_by INT NOT NULL,
    product_id INT NULL,
    product_name VARCHAR(100) NOT NULL,
    renewal_premium DECIMAL(12,2) NOT NULL,
    coverage_amount DECIMAL(14,2) NOT NULL,
    duration_months SMALLINT UNSIGNED NOT NULL,
    previous_start_date DATE NOT NULL,
    previous_end_date DATE NOT NULL,
    new_start_date DATE NULL,
    new_end_date DATE NULL,
    status ENUM('pending','payment_pending','active','rejected') NOT NULL DEFAULT 'pending',
    reviewed_by INT NULL,
    reviewed_at DATETIME NULL,
    activated_at DATETIME NULL,
    applied_at DATETIME NULL,
    rejection_reason VARCHAR(500) NULL,
    requested_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_policy_renewals_policy_status (policy_id, status),
    KEY idx_policy_renewals_due (status, new_start_date, applied_at),
    CONSTRAINT fk_policy_renewals_policy FOREIGN KEY (policy_id)
        REFERENCES policies(policy_id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_policy_renewals_requester FOREIGN KEY (requested_by)
        REFERENCES users(user_id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_policy_renewals_product FOREIGN KEY (product_id)
        REFERENCES insurance_products(product_id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_policy_renewals_reviewer FOREIGN KEY (reviewed_by)
        REFERENCES users(user_id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT chk_policy_renewals_premium CHECK (renewal_premium > 0),
    CONSTRAINT chk_policy_renewals_coverage CHECK (coverage_amount > 0),
    CONSTRAINT chk_policy_renewals_duration CHECK (duration_months BETWEEN 1 AND 120),
    CONSTRAINT chk_policy_renewals_dates
        CHECK (new_start_date IS NULL OR new_end_date IS NULL OR new_end_date >= new_start_date)
) ENGINE=InnoDB;

CREATE TABLE policy_expiration_notices (
    policy_id INT NOT NULL,
    expiration_date DATE NOT NULL,
    days_before TINYINT UNSIGNED NOT NULL,
    sent_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (policy_id, expiration_date, days_before),
    CONSTRAINT fk_policy_expiration_notices_policy FOREIGN KEY (policy_id)
        REFERENCES policies(policy_id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT chk_policy_expiration_notice_days CHECK (days_before IN (7, 30))
) ENGINE=InnoDB;

ALTER TABLE policies
    ADD CONSTRAINT fk_policies_current_renewal FOREIGN KEY (current_renewal_id)
        REFERENCES policy_renewals(renewal_id) ON DELETE SET NULL ON UPDATE CASCADE;

ALTER TABLE payment_plans
    DROP INDEX policy_id,
    ADD COLUMN renewal_id INT NULL AFTER policy_id,
    ADD KEY idx_payment_plans_policy (policy_id),
    ADD UNIQUE KEY uq_payment_plans_renewal (renewal_id),
    ADD CONSTRAINT fk_payment_plans_renewal FOREIGN KEY (renewal_id)
        REFERENCES policy_renewals(renewal_id) ON DELETE RESTRICT ON UPDATE CASCADE;
