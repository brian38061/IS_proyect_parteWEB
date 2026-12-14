-- Ejecutar una vez tras schema.sql. Sin personas, cuentas ni contraseñas.
USE devshark;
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
