-- ============================================================
--  Run this in phpMyAdmin > Import  OR  paste in SQL tab
-- ============================================================

CREATE DATABASE IF NOT EXISTS pen_test
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pen_test;

CREATE TABLE IF NOT EXISTS users (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    username   VARCHAR(60)  NOT NULL UNIQUE,
    email      VARCHAR(120) NOT NULL UNIQUE,
    role       ENUM('user','admin') NOT NULL DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS passwords (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    user_id       INT NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    updated_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS login_attempts (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    ip_address   VARCHAR(45) NOT NULL,
    attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_ip   (ip_address),
    INDEX idx_time (attempted_at)
);

-- Default admin  (password = Admin@1234)
INSERT IGNORE INTO users (username, email, role)
  VALUES ('admin', 'admin@pentest.local', 'admin');

INSERT IGNORE INTO passwords (user_id, password_hash)
  SELECT id, '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'
  FROM users WHERE username = 'admin';
