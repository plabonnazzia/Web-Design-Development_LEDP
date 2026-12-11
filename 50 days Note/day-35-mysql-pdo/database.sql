-- =====================================================================
-- Day 35 - demo schema: Shikkha Coaching (fictional institution)
-- Target: MySQL 8 / MariaDB 10.4+  ·  charset utf8mb4 (Bangla-safe)
-- Import:  mysql -u demo -p webdesign_demo < database.sql
-- WARNING: every person, fee and phone number below is DUMMY demo data.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+06:00';   -- Asia/Dhaka

CREATE TABLE IF NOT EXISTS courses (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title        VARCHAR(150)              NOT NULL,
    slug         VARCHAR(160)              NOT NULL,
    summary      TEXT                          NULL,
    duration_days SMALLINT UNSIGNED        NOT NULL DEFAULT 30,
    fee          DECIMAL(10, 2)            NOT NULL DEFAULT 0.00,
    mode         ENUM('offline','online','hybrid') NOT NULL DEFAULT 'offline',
    is_published TINYINT(1)                NOT NULL DEFAULT 1,
    created_at   DATETIME                  NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_courses_slug (slug),
    KEY idx_courses_published (is_published)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS teachers (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name         VARCHAR(120)              NOT NULL,
    designation  VARCHAR(120)              NOT NULL,
    bio          TEXT                          NULL,
    photo_url    VARCHAR(255)                  NULL,
    sort_order   SMALLINT                  NOT NULL DEFAULT 0,
    created_at   DATETIME                  NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notices (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title        VARCHAR(190)              NOT NULL,
    body         TEXT                          NULL,
    published_on DATE                      NOT NULL,   -- drives the 7-day NEW badge
    is_pinned    TINYINT(1)                NOT NULL DEFAULT 0,
    created_at   DATETIME                  NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_notices_published (published_on DESC)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admissions (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name         VARCHAR(120)              NOT NULL,
    email        VARCHAR(190)              NOT NULL,
    phone        VARCHAR(15)               NOT NULL,
    course_id    INT UNSIGNED                  NULL,
    status       ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    created_at   DATETIME                  NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_admissions_status (status),
    CONSTRAINT fk_admissions_course
        FOREIGN KEY (course_id) REFERENCES courses (id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS contacts (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name         VARCHAR(120)              NOT NULL,
    email        VARCHAR(190)              NOT NULL,
    phone        VARCHAR(15)                   NULL,
    message      TEXT                      NOT NULL,
    is_read      TINYINT(1)                NOT NULL DEFAULT 0,
    created_at   DATETIME                  NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_contacts_created (created_at DESC)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- Seed data (obviously dummy)
-- =====================================================================
INSERT INTO courses (title, slug, summary, duration_days, fee, mode) VALUES
('Web Design Professional', 'web-design-professional',
 'HTML, CSS, Bootstrap, JavaScript and WordPress.', 50, 15000.00, 'offline'),
('Graphic Design Basics', 'graphic-design-basics',
 'Layout, colour and typography fundamentals.', 30, 10000.00, 'online'),
('WordPress Development', 'wordpress-development',
 'Themes, plugins and custom post types.', 40, 12000.00, 'hybrid');

INSERT INTO teachers (name, designation, bio, photo_url, sort_order) VALUES
('Tanvir Ahmed (demo)', 'Instructor, Web Technologies', 'Fictional biography for demo purposes.', NULL, 1),
('Sadia Islam (demo)', 'Instructor, Graphic Design',    'Fictional biography for demo purposes.', NULL, 2),
('Rakib Hasan (demo)', 'Instructor, PHP & WordPress',   'Fictional biography for demo purposes.', NULL, 3);

INSERT INTO notices (title, body, published_on, is_pinned) VALUES
('Exam schedule published for batch 12 (demo)', 'Placeholder notice body.', '2026-12-08', 0),
('Holiday on 16 December - lab closed (demo)',  'Placeholder notice body.', '2026-12-03', 0),
('New graphic design batch starts 1 January (demo)', 'Placeholder notice body.', '2026-11-20', 0),
('Library cards ready for collection (demo)',   'Placeholder notice body.', '2026-11-02', 0);

INSERT INTO admissions (name, email, phone, course_id, status) VALUES
('Demo Applicant One', 'demo1@example.com', '01XXXXXXXXX', 1, 'pending'),
('Demo Applicant Two', 'demo2@example.com', '01XXXXXXXXX', 2, 'approved');

INSERT INTO contacts (name, email, phone, message) VALUES
('Demo Visitor', 'demo@example.com', '01XXXXXXXXX', 'Placeholder enquiry message for layout testing.');
