-- =====================================================================
-- Day 36 - CRUD demo schema: just the courses table + seed rows.
-- (Day 35 has the full 5-table schema; this folder is standalone.)
-- Import: mysql -u demo -p webdesign_demo < database.sql
-- All data is DUMMY demo data.
-- =====================================================================

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS courses (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title         VARCHAR(150)                 NOT NULL,
    summary       TEXT                             NULL,
    duration_days SMALLINT UNSIGNED           NOT NULL DEFAULT 30,
    fee           DECIMAL(10, 2)              NOT NULL DEFAULT 0.00,
    mode          ENUM('offline','online','hybrid') NOT NULL DEFAULT 'offline',
    is_published  TINYINT(1)                  NOT NULL DEFAULT 1,
    created_at    DATETIME                    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME                    NOT NULL DEFAULT CURRENT_TIMESTAMP
                                              ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_courses_created (created_at DESC)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO courses (title, summary, duration_days, fee, mode) VALUES
('Web Design Professional', 'HTML, CSS, Bootstrap, JavaScript and WordPress.', 50, 15000.00, 'offline'),
('Graphic Design Basics',   'Layout, colour and typography fundamentals.',     30, 10000.00, 'online'),
('WordPress Development',   'Themes, plugins and custom post types.',          40, 12000.00, 'hybrid');
