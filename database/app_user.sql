CREATE USER IF NOT EXISTS 'audibrew_app'@'localhost' IDENTIFIED BY 'ChangeThisPassword#2026';
GRANT SELECT, INSERT, UPDATE, DELETE ON audibrew.* TO 'audibrew_app'@'localhost';
FLUSH PRIVILEGES;
