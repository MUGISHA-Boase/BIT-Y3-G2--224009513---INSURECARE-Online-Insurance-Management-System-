-- Back up the database first. Run after the policy lifecycle migration, once.
CREATE TABLE IF NOT EXISTS audit_logs (
    audit_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    actor_user_id INT NULL,
    actor_role VARCHAR(20) NOT NULL,
    action VARCHAR(80) NOT NULL,
    entity_type VARCHAR(80) NOT NULL,
    entity_id VARCHAR(64) NULL,
    details JSON NULL,
    ip_address VARCHAR(45) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_audit_logs_created (created_at),
    KEY idx_audit_logs_entity (entity_type, entity_id, created_at),
    KEY idx_audit_logs_actor (actor_user_id, created_at),
    CONSTRAINT fk_audit_logs_actor FOREIGN KEY (actor_user_id)
        REFERENCES users(user_id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS claim_settlements (
    settlement_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    claim_id INT NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    payment_date DATE NOT NULL,
    method VARCHAR(50) NOT NULL,
    reference VARCHAR(100) NULL,
    recorded_by INT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_claim_settlements_claim_date (claim_id, payment_date, settlement_id),
    KEY idx_claim_settlements_recorder (recorded_by),
    CONSTRAINT fk_claim_settlements_claim FOREIGN KEY (claim_id)
        REFERENCES claims(claim_id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_claim_settlements_recorder FOREIGN KEY (recorded_by)
        REFERENCES users(user_id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_claim_settlements_amount CHECK (amount > 0),
    CONSTRAINT chk_claim_settlements_method
        CHECK (method IN ('Cash','Mobile Money','Bank Transfer','Card'))
) ENGINE=InnoDB;

ALTER TABLE clients
    DROP INDEX email,
    DROP COLUMN email;
