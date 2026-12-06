-- Container bootstrap: runs once, when the MySQL data volume is first created.
-- Mirrors db/schema.sql, plus the three starter projects.

CREATE DATABASE IF NOT EXISTS portfolio_crud
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE portfolio_crud;

CREATE TABLE IF NOT EXISTS projects (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title      VARCHAR(120) NOT NULL,
    summary    VARCHAR(400) NOT NULL,
    url        VARCHAR(255) DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_projects_created (created_at)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS messages (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name       VARCHAR(80) NOT NULL,
    email      VARCHAR(120) NOT NULL,
    body       VARCHAR(1000) NOT NULL,
    is_read    TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_messages_created (created_at),
    KEY idx_messages_unread (is_read)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

INSERT INTO projects (title, summary, url) VALUES
('Personal Website Redesign', 'Semantic HTML and responsive CSS for a personal site, rebuilt across three breakpoints.', 'https://473nel.github.io/personal-website-redesign/'),
('JavaScript Enhancements', 'Theme toggle, live clock, project filter, validated contact form and back-to-top control in one external script.', 'https://473nel.github.io/personal-website-redesign/'),
('Portfolio Manager', 'PHP and MySQL full stack CRUD application behind the same site content.', NULL);
