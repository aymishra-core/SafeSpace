-- AI Safe Space Driven Analysis Production
-- Run this once as a MySQL administrator. The application must not use the root account.
-- REPLACE_WITH_A_STRONG_PASSWORD is a placeholder, not a working password.
-- Put your own password in its place before you run this file, then set DB_PASS to that same value.
-- Privileges are SELECT, INSERT, UPDATE, and DELETE on safe_space only.

CREATE DATABASE IF NOT EXISTS safe_space CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE USER IF NOT EXISTS 'safe_space'@'127.0.0.1' IDENTIFIED BY 'REPLACE_WITH_A_STRONG_PASSWORD';
CREATE USER IF NOT EXISTS 'safe_space'@'localhost' IDENTIFIED BY 'REPLACE_WITH_A_STRONG_PASSWORD';

GRANT SELECT, INSERT, UPDATE, DELETE ON safe_space.* TO 'safe_space'@'127.0.0.1';
GRANT SELECT, INSERT, UPDATE, DELETE ON safe_space.* TO 'safe_space'@'localhost';

FLUSH PRIVILEGES;
