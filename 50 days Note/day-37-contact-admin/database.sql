-- =====================================================================
-- Day 37 - module project schema: contacts, admissions, admins.
-- Import: mysql -u demo -p webdesign_demo < database.sql
-- ALL data below is DUMMY demo data.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+06:00';

CREATE TABLE IF NOT EXISTS contacts (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(120) NOT NULL,
    email      VARCHAR(190) NOT NULL,
    phone      VARCHAR(15)      NULL,
    message    TEXT         NOT NULL,
    is_read    TINYINT(1)   NOT NULL DEFAULT 0,
    created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_contacts_created (created_at DESC)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admissions (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(120) NOT NULL,
    email      VARCHAR(190) NOT NULL,
    phone      VARCHAR(15)  NOT NULL,
    course     VARCHAR(150) NOT NULL,
    status     ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_admissions_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admins (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(60)  NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('admin','editor') NOT NULL DEFAULT 'editor',
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_admins_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed contacts / admissions (obviously fake)
INSERT INTO contacts (name, email, phone, message, is_read) VALUES
('Demo Visitor One', 'demo1@example.com', '01XXXXXXXXX',
 'Placeholder enquiry about the web design course (demo).', 0),
('Demo Visitor Two', 'demo2@example.com', '01XXXXXXXXX',
 'Placeholder enquiry about batch timings (demo).', 1);

INSERT INTO admissions (name, email, phone, course, status) VALUES
('Demo Applicant', 'applicant@example.com', '01XXXXXXXXX', 'Web Design Professional', 'pending');

-- Demo admin: username "admin", password "demo1234"
-- Hash generated with password_hash('demo1234', PASSWORD_DEFAULT) on PHP 8.3.
-- Change this immediately in any real deployment.
INSERT INTO admins (username, password_hash, role) VALUES
('admin', '$2y$10$.11OFmWij7m0CESBBSwOmuUUtGOOzIXG1lSbAGT0VJCT1zNKu2e0u', 'admin');
