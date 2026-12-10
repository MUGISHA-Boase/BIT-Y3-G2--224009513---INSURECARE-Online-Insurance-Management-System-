-- Back up the database first. Run once against the current InsureCare database.
CREATE TABLE insurance_products (
    product_id INT AUTO_INCREMENT PRIMARY KEY,
    product_name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT NOT NULL,
    coverage_limit DECIMAL(14,2) NOT NULL,
    base_premium DECIMAL(12,2) NOT NULL,
    duration_months SMALLINT UNSIGNED NOT NULL DEFAULT 12,
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_products_coverage CHECK (coverage_limit > 0),
    CONSTRAINT chk_products_premium CHECK (base_premium > 0),
    CONSTRAINT chk_products_duration CHECK (duration_months BETWEEN 1 AND 120)
) ENGINE=InnoDB;

INSERT INTO insurance_products
    (product_name, description, coverage_limit, base_premium, duration_months)
VALUES
    ('Motor Insurance', 'Protection for specified vehicle-related risks.', 50000000, 45000, 12),
    ('Health Insurance', 'Support for eligible healthcare and hospital expenses.', 25000000, 35000, 12),
    ('Life Insurance', 'Financial protection for your family for a 12-month term.', 100000000, 50000, 12),
    ('Property Insurance', 'Protection for insured property against covered risks.', 75000000, 60000, 12),
    ('Travel Insurance', 'Protection for eligible incidents during a trip.', 10000000, 20000, 3),
    ('Business Insurance', 'Coverage options for specified business risks.', 150000000, 80000, 12),
    ('Personal Accident Insurance', 'Financial support for specified accidental injuries.', 30000000, 30000, 12),
    ('Fire Insurance', 'Protection against specified fire-related property losses.', 100000000, 80000, 12);

ALTER TABLE policies
    ADD COLUMN product_id INT NULL AFTER client_id,
    ADD COLUMN policy_number VARCHAR(30) NULL AFTER product_id,
    ADD COLUMN coverage_amount DECIMAL(14,2) NULL AFTER premium,
    ADD CONSTRAINT fk_policies_product
        FOREIGN KEY (product_id) REFERENCES insurance_products(product_id)
        ON DELETE SET NULL ON UPDATE CASCADE;

UPDATE policies p
LEFT JOIN insurance_products ip ON ip.product_name = p.policy_type
SET p.product_id = ip.product_id,
    p.coverage_amount = CASE
        WHEN ip.product_id IS NULL THEN NULL
        ELSE ip.coverage_limit
    END,
    p.policy_number = CONCAT('POL-', YEAR(p.start_date), '-', LPAD(p.policy_id, 6, '0'));

ALTER TABLE policies
    MODIFY COLUMN policy_number VARCHAR(30) NOT NULL,
    ADD UNIQUE KEY uq_policies_number (policy_number),
    ADD CONSTRAINT chk_policies_premium CHECK (premium > 0),
    ADD CONSTRAINT chk_policies_coverage CHECK (coverage_amount IS NULL OR coverage_amount > 0),
    ADD CONSTRAINT chk_policies_dates CHECK (end_date >= start_date),
    ADD CONSTRAINT chk_policies_status CHECK (status IN ('pending','active','expired','cancelled','suspended'));

ALTER TABLE users
    ADD CONSTRAINT chk_users_role CHECK (role IN ('admin','client'));

ALTER TABLE claims
    ADD COLUMN approved_amount DECIMAL(12,2) NULL AFTER approved_by,
    ADD COLUMN submitted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER approved_amount,
    ADD COLUMN decision_at DATETIME NULL AFTER submitted_at,
    ADD COLUMN closed_at DATETIME NULL AFTER decision_at,
    ADD CONSTRAINT chk_claims_amount CHECK (amount > 0),
    ADD CONSTRAINT chk_claims_approved_amount CHECK (
        approved_amount IS NULL OR (approved_amount > 0 AND approved_amount <= amount)
    ),
    ADD CONSTRAINT chk_claims_status CHECK (status IN ('pending','under_review','approved','rejected'));

UPDATE claims
SET approved_amount = amount,
    decision_at = COALESCE(decision_at, CURRENT_TIMESTAMP)
WHERE status = 'approved';

UPDATE claims
SET decision_at = COALESCE(decision_at, CURRENT_TIMESTAMP)
WHERE status = 'rejected';

ALTER TABLE payment_plans
    ADD CONSTRAINT chk_payment_plan_total CHECK (total_amount > 0),
    ADD CONSTRAINT chk_payment_plan_installments CHECK (installment_count BETWEEN 1 AND 4);

ALTER TABLE payments
    ADD CONSTRAINT chk_payments_amount CHECK (amount > 0),
    ADD CONSTRAINT chk_payments_status CHECK (status IN ('pending','paid','rejected')),
    ADD CONSTRAINT chk_payments_installment CHECK (installment_number IS NULL OR installment_number BETWEEN 1 AND 4),
    ADD CONSTRAINT chk_payments_installments_total CHECK (installments_total IS NULL OR installments_total BETWEEN 1 AND 4);
