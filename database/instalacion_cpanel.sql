-- Alternativa manual: importar una vez en una base vacia ya seleccionada.
-- DevShark: esquema inicial MySQL 8+ / MariaDB 10.4+. Importar en una base nueva.
-- No elimina bases ni tablas. No se ejecuta automáticamente.


SET NAMES utf8mb4;
SET time_zone = '+00:00';
CREATE TABLE academic_units (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, code VARCHAR(30) NOT NULL UNIQUE, name VARCHAR(180) NOT NULL
) ENGINE=InnoDB;
CREATE TABLE user_types (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, code VARCHAR(30) NOT NULL UNIQUE, name VARCHAR(100) NOT NULL
) ENGINE=InnoDB;
CREATE TABLE academic_periods (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(60) NOT NULL UNIQUE,
 starts_on DATE NOT NULL, ends_on DATE NOT NULL,
 status ENUM('PREPARADO','VIGENTE','CERRADO') NOT NULL DEFAULT 'PREPARADO',
 current_slot TINYINT GENERATED ALWAYS AS (CASE WHEN status = 'VIGENTE' THEN 1 ELSE NULL END) STORED,
 UNIQUE KEY uq_current_period (current_slot), CHECK (ends_on >= starts_on)
) ENGINE=InnoDB;
CREATE TABLE roles (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, code VARCHAR(30) NOT NULL UNIQUE
) ENGINE=InnoDB;
CREATE TABLE permissions (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, code VARCHAR(80) NOT NULL UNIQUE
) ENGINE=InnoDB;
CREATE TABLE role_permissions (
 role_id BIGINT UNSIGNED NOT NULL, permission_id BIGINT UNSIGNED NOT NULL,
 PRIMARY KEY (role_id, permission_id), FOREIGN KEY (role_id) REFERENCES roles(id), FOREIGN KEY (permission_id) REFERENCES permissions(id)
) ENGINE=InnoDB;
CREATE TABLE institutional_roster (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, unit_id BIGINT UNSIGNED NOT NULL, type_id BIGINT UNSIGNED NOT NULL,
 period_id BIGINT UNSIGNED NOT NULL, institutional_id VARCHAR(50) NOT NULL, full_name VARCHAR(180) NOT NULL,
 institutional_email VARCHAR(254) NULL, eligible BOOLEAN NOT NULL DEFAULT TRUE,
 created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
 UNIQUE KEY uq_roster_identity (unit_id,type_id,institutional_id,period_id),
 FOREIGN KEY (unit_id) REFERENCES academic_units(id), FOREIGN KEY (type_id) REFERENCES user_types(id),
 FOREIGN KEY (period_id) REFERENCES academic_periods(id)
) ENGINE=InnoDB;
CREATE TABLE users (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, roster_id BIGINT UNSIGNED NULL,
 type_id BIGINT UNSIGNED NOT NULL, role_id BIGINT UNSIGNED NOT NULL,
 full_name VARCHAR(180) NOT NULL, login_id VARCHAR(80) NOT NULL UNIQUE, email VARCHAR(254) NULL,
 email_verified_at DATETIME(6) NULL, password_hash VARCHAR(255) NOT NULL,
 status ENUM('ACTIVE','SUSPENDED','REJECTED','INACTIVE') NOT NULL DEFAULT 'ACTIVE',
 created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
 updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
 FOREIGN KEY (roster_id) REFERENCES institutional_roster(id), FOREIGN KEY (type_id) REFERENCES user_types(id),
 FOREIGN KEY (role_id) REFERENCES roles(id), KEY idx_users_status (status)
) ENGINE=InnoDB;
CREATE TABLE devices (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL,
 push_token_encrypted TEXT NULL, active BOOLEAN NOT NULL DEFAULT TRUE,
 updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
 FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;
CREATE TABLE auth_sessions (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL,
 channel ENUM('WEB','ANDROID') NOT NULL, token_hash BINARY(32) NOT NULL UNIQUE, device_id BIGINT UNSIGNED NULL,
 expires_at DATETIME(6) NOT NULL, revoked_at DATETIME(6) NULL,
 FOREIGN KEY (user_id) REFERENCES users(id), FOREIGN KEY (device_id) REFERENCES devices(id)
) ENGINE=InnoDB;
CREATE TABLE password_reset_requests (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL,
 secret_hash BINARY(32) NOT NULL UNIQUE, expires_at DATETIME(6) NOT NULL,
 attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0, used_at DATETIME(6) NULL,
 FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;
CREATE TABLE motorcycles (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, plate VARCHAR(20) NOT NULL UNIQUE,
 brand VARCHAR(80) NOT NULL, model VARCHAR(80) NOT NULL, color VARCHAR(50) NOT NULL,
 status ENUM('PENDING','APPROVED','REJECTED','SUSPENDED','INACTIVE') NOT NULL DEFAULT 'PENDING',
 status_reason VARCHAR(500) NULL, created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
 updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
 KEY idx_motorcycle_status (status)
) ENGINE=InnoDB;
CREATE TABLE user_motorcycles (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL,
 motorcycle_id BIGINT UNSIGNED NOT NULL, active BOOLEAN NOT NULL DEFAULT TRUE,
 started_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6), ended_at DATETIME(6) NULL,
 current_motorcycle BIGINT UNSIGNED GENERATED ALWAYS AS (CASE WHEN active = 1 THEN motorcycle_id ELSE NULL END) STORED,
 UNIQUE KEY uq_current_owner (current_motorcycle), UNIQUE KEY uq_association_motorcycle (id,motorcycle_id),
 KEY idx_user_active (user_id,active), FOREIGN KEY (user_id) REFERENCES users(id),
 FOREIGN KEY (motorcycle_id) REFERENCES motorcycles(id),
 CHECK ((active = 1 AND ended_at IS NULL) OR (active = 0 AND ended_at IS NOT NULL AND ended_at >= started_at))
) ENGINE=InnoDB;
CREATE TABLE qr_credentials (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL, period_id BIGINT UNSIGNED NOT NULL,
 identifier_hash BINARY(32) NOT NULL UNIQUE, status ENUM('VIGENTE','VENCIDA','REVOCADA') NOT NULL,
 issued_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6), expires_at DATETIME(6) NOT NULL, revoked_at DATETIME(6) NULL,
 UNIQUE KEY uq_qr_owner (id,user_id), FOREIGN KEY (user_id) REFERENCES users(id),
 FOREIGN KEY (period_id) REFERENCES academic_periods(id), CHECK (expires_at > issued_at)
) ENGINE=InnoDB;
CREATE TABLE current_qr (
 user_id BIGINT UNSIGNED PRIMARY KEY, qr_id BIGINT UNSIGNED NOT NULL UNIQUE,
 FOREIGN KEY (user_id) REFERENCES users(id), FOREIGN KEY (qr_id,user_id) REFERENCES qr_credentials(id,user_id)
) ENGINE=InnoDB;
CREATE TABLE access_points (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, unit_id BIGINT UNSIGNED NOT NULL, name VARCHAR(100) NOT NULL UNIQUE,
 allow_entry BOOLEAN NOT NULL DEFAULT TRUE, allow_exit BOOLEAN NOT NULL DEFAULT TRUE, active BOOLEAN NOT NULL DEFAULT TRUE,
 FOREIGN KEY (unit_id) REFERENCES academic_units(id)
) ENGINE=InnoDB;
CREATE TABLE access_sessions (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, association_id BIGINT UNSIGNED NOT NULL, motorcycle_id BIGINT UNSIGNED NOT NULL,
 entry_qr_id BIGINT UNSIGNED NOT NULL, entry_point_id BIGINT UNSIGNED NOT NULL, entry_guard_id BIGINT UNSIGNED NOT NULL,
 entered_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
 exit_qr_id BIGINT UNSIGNED NULL, exit_point_id BIGINT UNSIGNED NULL, exit_guard_id BIGINT UNSIGNED NULL, exited_at DATETIME(6) NULL,
 status ENUM('OPEN','CLOSED') NOT NULL DEFAULT 'OPEN',
 UNIQUE KEY uq_session_motorcycle (id,motorcycle_id),
 FOREIGN KEY (association_id,motorcycle_id) REFERENCES user_motorcycles(id,motorcycle_id),
 FOREIGN KEY (entry_qr_id) REFERENCES qr_credentials(id), FOREIGN KEY (exit_qr_id) REFERENCES qr_credentials(id),
 FOREIGN KEY (entry_point_id) REFERENCES access_points(id), FOREIGN KEY (exit_point_id) REFERENCES access_points(id),
 FOREIGN KEY (entry_guard_id) REFERENCES users(id), FOREIGN KEY (exit_guard_id) REFERENCES users(id),
 KEY idx_session_history (association_id,entered_at),
 KEY idx_entry_point_date (entry_point_id,entered_at), KEY idx_exit_point_date (exit_point_id,exited_at),
 CHECK ((status = 'OPEN' AND exited_at IS NULL AND exit_qr_id IS NULL AND exit_point_id IS NULL AND exit_guard_id IS NULL)
 OR (status = 'CLOSED' AND exited_at IS NOT NULL AND exited_at >= entered_at
 AND exit_qr_id IS NOT NULL AND exit_point_id IS NOT NULL AND exit_guard_id IS NOT NULL))
) ENGINE=InnoDB;
CREATE TABLE open_accesses (
 motorcycle_id BIGINT UNSIGNED PRIMARY KEY, session_id BIGINT UNSIGNED NOT NULL UNIQUE,
 FOREIGN KEY (session_id,motorcycle_id) REFERENCES access_sessions(id,motorcycle_id)
) ENGINE=InnoDB;
CREATE TABLE access_scans (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, scan_token_hash BINARY(32) NOT NULL UNIQUE,
 guard_id BIGINT UNSIGNED NOT NULL, point_id BIGINT UNSIGNED NOT NULL, qr_id BIGINT UNSIGNED NOT NULL,
 association_id BIGINT UNSIGNED NULL, expected_action ENUM('ENTRY','EXIT') NULL, expected_session_id BIGINT UNSIGNED NULL,
 expires_at DATETIME(6) NOT NULL, status ENUM('VALIDATED','SELECTED','CONSUMED','DENIED','EXPIRED') NOT NULL DEFAULT 'VALIDATED',
 consumed_at DATETIME(6) NULL, FOREIGN KEY (guard_id) REFERENCES users(id),
 FOREIGN KEY (point_id) REFERENCES access_points(id), FOREIGN KEY (qr_id) REFERENCES qr_credentials(id),
 FOREIGN KEY (association_id) REFERENCES user_motorcycles(id), FOREIGN KEY (expected_session_id) REFERENCES access_sessions(id),
 KEY idx_scan_expiry (expires_at)
) ENGINE=InnoDB;
CREATE TABLE idempotency_keys (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, actor_id BIGINT UNSIGNED NOT NULL, request_key VARCHAR(80) NOT NULL,
 operation VARCHAR(40) NOT NULL, request_hash BINARY(32) NOT NULL, session_id BIGINT UNSIGNED NULL,
 result_code VARCHAR(40) NOT NULL, created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
 UNIQUE KEY uq_idempotency (actor_id,operation,request_key), FOREIGN KEY (actor_id) REFERENCES users(id),
 FOREIGN KEY (session_id) REFERENCES access_sessions(id)
) ENGINE=InnoDB;
CREATE TABLE incidents (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, session_id BIGINT UNSIGNED NULL, user_id BIGINT UNSIGNED NULL,
 motorcycle_id BIGINT UNSIGNED NULL, point_id BIGINT UNSIGNED NULL, reported_by BIGINT UNSIGNED NULL,
 incident_type VARCHAR(60) NOT NULL, severity ENUM('INFO','WARNING','CRITICAL') NOT NULL,
 description TEXT NOT NULL, status ENUM('OPEN','IN_REVIEW','RESOLVED') NOT NULL DEFAULT 'OPEN',
 created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
 resolved_by BIGINT UNSIGNED NULL, resolved_at DATETIME(6) NULL, resolution TEXT NULL,
 FOREIGN KEY (session_id) REFERENCES access_sessions(id), FOREIGN KEY (user_id) REFERENCES users(id),
 FOREIGN KEY (motorcycle_id) REFERENCES motorcycles(id), FOREIGN KEY (point_id) REFERENCES access_points(id),
 FOREIGN KEY (reported_by) REFERENCES users(id), FOREIGN KEY (resolved_by) REFERENCES users(id),
 KEY idx_incident_status_date (status,created_at)
) ENGINE=InnoDB;
CREATE TABLE evidence_files (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NULL, motorcycle_id BIGINT UNSIGNED NULL,
 session_id BIGINT UNSIGNED NULL, incident_id BIGINT UNSIGNED NULL, evidence_type VARCHAR(40) NOT NULL,
 private_key VARCHAR(255) NOT NULL UNIQUE, mime VARCHAR(100) NOT NULL, bytes BIGINT UNSIGNED NOT NULL,
 sha256 BINARY(32) NOT NULL, uploaded_by BIGINT UNSIGNED NOT NULL,
 created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
 FOREIGN KEY (user_id) REFERENCES users(id), FOREIGN KEY (motorcycle_id) REFERENCES motorcycles(id),
 FOREIGN KEY (session_id) REFERENCES access_sessions(id), FOREIGN KEY (incident_id) REFERENCES incidents(id),
 FOREIGN KEY (uploaded_by) REFERENCES users(id),
 CHECK ((user_id IS NOT NULL)+(motorcycle_id IS NOT NULL)+(session_id IS NOT NULL)+(incident_id IS NOT NULL) = 1)
) ENGINE=InnoDB;
CREATE TABLE notifications (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, recipient_id BIGINT UNSIGNED NOT NULL, incident_id BIGINT UNSIGNED NULL,
 event_key VARCHAR(100) NOT NULL, event_type VARCHAR(40) NOT NULL, channel ENUM('PANEL','PUSH') NOT NULL,
 status ENUM('PENDING','SENT','FAILED','READ') NOT NULL DEFAULT 'PENDING', attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
 next_attempt_at DATETIME(6) NULL, created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
 sent_at DATETIME(6) NULL, read_at DATETIME(6) NULL,
 UNIQUE KEY uq_notification_event (event_key,recipient_id,channel), KEY idx_notification_queue (status,next_attempt_at),
 FOREIGN KEY (recipient_id) REFERENCES users(id), FOREIGN KEY (incident_id) REFERENCES incidents(id)
) ENGINE=InnoDB;
CREATE TABLE audit_logs (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, actor_id BIGINT UNSIGNED NULL, operation VARCHAR(60) NOT NULL,
 object_ref VARCHAR(120) NOT NULL, origin VARCHAR(80) NOT NULL, result VARCHAR(60) NOT NULL,
 occurred_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6), metadata LONGTEXT NULL,
 KEY idx_audit_actor_date (actor_id,occurred_at), KEY idx_audit_object_date (object_ref,occurred_at),
 FOREIGN KEY (actor_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- Ejecutar una vez tras schema.sql. Sin personas, cuentas ni contraseñas.

INSERT INTO academic_units (id,code,name) VALUES (1,'ESCOM','Escuela Superior de Cómputo');
INSERT INTO user_types (id,code,name) VALUES
 (1,'ESTUDIANTE','Estudiante'),(2,'PROFESOR','Profesor'),(3,'TRABAJADOR','Trabajador'),
 (4,'STAFF','Personal de seguridad y administración');
INSERT INTO roles (id,code) VALUES (1,'SUPERADMINISTRADOR'),(2,'GUARDIA'),(3,'PROPIETARIO');
INSERT INTO permissions (id,code) VALUES
 (1,'admin.read'),(2,'users.manage'),(3,'motorcycles.manage'),(4,'reports.export'),
 (5,'incidents.resolve'),(6,'audit.read'),(7,'configuration.manage'),(8,'access.confirm'),(9,'owner.self');
INSERT INTO role_permissions (role_id,permission_id) VALUES
 (1,1),(1,2),(1,3),(1,4),(1,5),(1,6),(1,7),(2,8),(3,9);
INSERT INTO access_points (id,unit_id,name) VALUES (1,1,'Eje Central'),(2,1,'Avenida Wilfrido Massieu');
-- Configurar las fechas reales del periodo por separado.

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

-- DevShark 1.3: ejecutar UNA VEZ en la base existente, después de 001.
-- Conserva las cuentas, documentos, motos e historial.
ALTER TABLE users
 ADD COLUMN institutional_id VARCHAR(50) NULL,
 ADD COLUMN owner_review_status ENUM('PENDING','APPROVED','REJECTED') NOT NULL DEFAULT 'PENDING',
 ADD COLUMN owner_review_reason VARCHAR(500) NULL,
 ADD COLUMN owner_reviewed_by BIGINT UNSIGNED NULL,
 ADD COLUMN owner_reviewed_at DATETIME(6) NULL,
 ADD KEY idx_owner_review (role_id,owner_review_status),
 ADD CONSTRAINT fk_owner_reviewer FOREIGN KEY (owner_reviewed_by) REFERENCES users(id);

UPDATE users u JOIN roles r ON r.id=u.role_id
 LEFT JOIN institutional_roster p ON p.id=u.roster_id
 SET u.institutional_id=p.institutional_id
 WHERE r.code='PROPIETARIO';

-- Las cuentas existentes también requieren aprobación explícita del administrador.
UPDATE email_verification_requests SET used_at=UTC_TIMESTAMP(6) WHERE used_at IS NULL;
UPDATE auth_sessions s JOIN users u ON u.id=s.user_id JOIN roles r ON r.id=u.role_id
 SET s.revoked_at=UTC_TIMESTAMP(6) WHERE r.code='PROPIETARIO' AND s.revoked_at IS NULL;
INSERT INTO schema_migrations (version) VALUES ('002_manual_owner_approval');
