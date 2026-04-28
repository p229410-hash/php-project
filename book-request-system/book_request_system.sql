-- Book Request Management System
-- Import this file into phpMyAdmin or run: mysql -u root -p < book_request_system.sql

CREATE DATABASE IF NOT EXISTS book_request_system
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE book_request_system;

-- -----------------------------------------------
-- Users table (regular site users)
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    username   VARCHAR(80)  NOT NULL UNIQUE,
    email      VARCHAR(150) NOT NULL UNIQUE,
    password   VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -----------------------------------------------
-- Admins table (regular admins + super admin)
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS admins (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(80)  NOT NULL UNIQUE,
    password      VARCHAR(255) NOT NULL,
    is_superadmin TINYINT(1) DEFAULT 0,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -----------------------------------------------
-- Books table (cached from Google Books API)
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS books (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    title      VARCHAR(300) NOT NULL,
    author     VARCHAR(300) DEFAULT 'Unknown',
    category   VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_book (title(200), category)
) ENGINE=InnoDB;

-- -----------------------------------------------
-- Book requests table
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS book_requests (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    book_title VARCHAR(300) NOT NULL,
    category   VARCHAR(100) NOT NULL,
    status     ENUM('pending','in_progress','completed') DEFAULT 'pending',
    notified   TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------
-- API call log (rate limiting: 5 per user per 24h)
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS api_calls (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    user_id   INT NOT NULL,
    called_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------
-- Seed: Super Admin
-- Username: superadmin | Password: superadmin123
-- -----------------------------------------------
INSERT INTO admins (username, password, is_superadmin) VALUES
(
    'superadmin',
    '$2y$10$C1QF46uwBeXOHPjbXGKToO/3uDhsiaZgUZ3IjxC8V.WTANSaxSTdy',
    1
);

-- -----------------------------------------------
-- Seed: Regular Admin
-- Username: admin | Password: admin123
-- -----------------------------------------------
INSERT INTO admins (username, password, is_superadmin) VALUES
(
    'admin',
    '$2y$10$C0J8TFrwiQt1rSaVPNEw0OuDpiR7NlhSQAJFpKy4jbRlk8v6HqqES',
    0
);

-- NOTE: PHP's password_verify() accepts both $2y$ and $2b$ prefixes.
-- superadmin password : superadmin123
-- admin password      : admin123
-- You can regenerate with: echo password_hash('yourpassword', PASSWORD_DEFAULT);
