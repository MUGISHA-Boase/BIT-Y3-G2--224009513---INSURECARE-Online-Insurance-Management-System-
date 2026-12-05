-- Back up the database first. Run once against an existing InsureCare database.
ALTER TABLE users
    ADD COLUMN account_status ENUM('active', 'inactive', 'suspended', 'blocked')
        NOT NULL DEFAULT 'active' AFTER role;

CREATE TABLE login_rate_limits (
    bucket_type ENUM('account_ip', 'ip') NOT NULL,
    identifier_hash CHAR(64) NOT NULL,
    attempt_count SMALLINT UNSIGNED NOT NULL,
    window_started_at DATETIME NOT NULL,
    locked_until DATETIME NULL,
    PRIMARY KEY (bucket_type, identifier_hash),
    KEY idx_login_rate_limits_expiry (window_started_at)
) ENGINE=InnoDB;

CREATE TABLE admin_profiles (
    user_id INT NOT NULL PRIMARY KEY,
    national_id VARCHAR(50) NULL UNIQUE,
    phone VARCHAR(20) NULL,
    CONSTRAINT fk_admin_profiles_users FOREIGN KEY (user_id)
        REFERENCES users(user_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

INSERT INTO admin_profiles (user_id, national_id, phone)
SELECT u.user_id, c.national_id, c.phone
FROM users u
INNER JOIN clients c ON c.user_id = u.user_id
WHERE u.role = 'admin';

-- Remove legacy staff records from the customer table only when unreferenced.
DELETE c
FROM clients c
INNER JOIN users u ON u.user_id = c.user_id
LEFT JOIN policies p ON p.client_id = c.client_id
WHERE u.role = 'admin' AND p.policy_id IS NULL;
