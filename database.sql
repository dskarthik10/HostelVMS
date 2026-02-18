-- ============================================================
--  Hostel Visitor Management System - Database Setup Script
--  Run this in phpMyAdmin or MySQL CLI before starting
-- ============================================================

CREATE DATABASE IF NOT EXISTS hostel_visitors
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE hostel_visitors;

CREATE TABLE IF NOT EXISTS visitors (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    visitor_id      VARCHAR(20)  NOT NULL UNIQUE,
    parent_name     VARCHAR(120) NOT NULL,
    phone           VARCHAR(15)  NOT NULL,
    email           VARCHAR(180) NOT NULL,
    visitors_count  TINYINT UNSIGNED NOT NULL DEFAULT 1,
    student_name    VARCHAR(120) NOT NULL,
    reg_no          VARCHAR(30)  NOT NULL,
    hostel_block    CHAR(1)      NOT NULL,
    purpose         VARCHAR(255) NOT NULL,
    entry_time      DATETIME     NOT NULL,
    valid_until     DATETIME     NOT NULL,
    checkout_time   DATETIME     NULL DEFAULT NULL,
    status          ENUM('Checked In','Checked Out','Expired') NOT NULL DEFAULT 'Checked In',
    qr_path         VARCHAR(255) NULL,
    pass_path       VARCHAR(255) NULL,
    created_at      TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_status        (status),
    INDEX idx_entry_time    (entry_time),
    INDEX idx_reg_no        (reg_no),
    INDEX idx_visitor_id    (visitor_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
--  Admin users table (for future auth extension)
-- ============================================================
CREATE TABLE IF NOT EXISTS admin_users (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username     VARCHAR(60)  NOT NULL UNIQUE,
    password     VARCHAR(255) NOT NULL,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Default admin: username=admin  password=admin123 (change immediately)
INSERT INTO admin_users (username, password)
VALUES ('admin', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi')
ON DUPLICATE KEY UPDATE id=id;
