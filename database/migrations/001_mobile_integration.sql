-- Ejecutar una vez sobre la base seleccionada en phpMyAdmin. Compatible con MySQL/MariaDB.
ALTER TABLE users ADD COLUMN must_change_password BOOLEAN NOT NULL DEFAULT FALSE;
ALTER TABLE users ADD COLUMN privacy_accepted_at DATETIME(6) NULL;
ALTER TABLE users ADD UNIQUE KEY uq_users_email (email);
ALTER TABLE idempotency_keys ADD COLUMN result_payload LONGTEXT NULL;
CREATE TABLE email_verification_requests (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 purpose ENUM('VERIFY','RESET') NOT NULL,
 secret_hash BINARY(32) NOT NULL,
 attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
 expires_at DATETIME(6) NOT NULL,
 used_at DATETIME(6) NULL,
 created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
 FOREIGN KEY (user_id) REFERENCES users(id),
 KEY idx_email_request (user_id,purpose,created_at)
) ENGINE=InnoDB;
CREATE TABLE api_rate_limits (
 bucket CHAR(64) PRIMARY KEY,
 attempts INT UNSIGNED NOT NULL DEFAULT 0,
 window_start DATETIME NOT NULL
) ENGINE=InnoDB;
CREATE TABLE schema_migrations (
 version VARCHAR(80) PRIMARY KEY,
 applied_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6)
) ENGINE=InnoDB;
INSERT INTO schema_migrations (version) VALUES ('001_mobile_integration');
