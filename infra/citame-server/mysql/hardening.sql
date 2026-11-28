-- CitaMe - base de datos y usuarios con permisos minimos (hallazgo H5)
-- El original usaba root sin contrasena. Ahora:
--   citame_app       -> usado por la aplicacion: solo leer y escribir datos
--   citame_migrator  -> usado solo durante el despliegue: crear y alterar tablas
-- Ambos solo pueden conectarse desde localhost.

CREATE DATABASE IF NOT EXISTS citame CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE USER IF NOT EXISTS 'citame_app'@'localhost' IDENTIFIED BY '__DB_APP_PASSWORD__';
ALTER USER 'citame_app'@'localhost' IDENTIFIED BY '__DB_APP_PASSWORD__';
GRANT SELECT, INSERT, UPDATE, DELETE ON citame.* TO 'citame_app'@'localhost';

CREATE USER IF NOT EXISTS 'citame_migrator'@'localhost' IDENTIFIED BY '__DB_MIGRATOR_PASSWORD__';
ALTER USER 'citame_migrator'@'localhost' IDENTIFIED BY '__DB_MIGRATOR_PASSWORD__';
GRANT ALL PRIVILEGES ON citame.* TO 'citame_migrator'@'localhost';

-- Con skip_name_resolve, una conexion TCP a 127.0.0.1 no coincide con 'localhost'.
-- La app usa DB_HOST=localhost (socket), pero se crean tambien estas cuentas para
-- herramientas que conecten por TCP local.
CREATE USER IF NOT EXISTS 'citame_app'@'127.0.0.1' IDENTIFIED BY '__DB_APP_PASSWORD__';
ALTER USER 'citame_app'@'127.0.0.1' IDENTIFIED BY '__DB_APP_PASSWORD__';
GRANT SELECT, INSERT, UPDATE, DELETE ON citame.* TO 'citame_app'@'127.0.0.1';
CREATE USER IF NOT EXISTS 'citame_migrator'@'127.0.0.1' IDENTIFIED BY '__DB_MIGRATOR_PASSWORD__';
ALTER USER 'citame_migrator'@'127.0.0.1' IDENTIFIED BY '__DB_MIGRATOR_PASSWORD__';
GRANT ALL PRIVILEGES ON citame.* TO 'citame_migrator'@'127.0.0.1';

-- Limpieza equivalente a mysql_secure_installation
DELETE FROM mysql.user WHERE User = '';
DELETE FROM mysql.user WHERE User = 'root' AND Host NOT IN ('localhost', '127.0.0.1', '::1');
DROP DATABASE IF EXISTS test;

FLUSH PRIVILEGES;
