CREATE USER 'MES'@'localhost' IDENTIFIED WITH mysql_native_password BY 'MES';
GRANT SELECT, INSERT, UPDATE, DELETE ON secure_photos_db.* TO 'MES'@'localhost';
FLUSH PRIVILEGES;

