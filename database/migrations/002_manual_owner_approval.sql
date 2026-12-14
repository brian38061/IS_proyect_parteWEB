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
