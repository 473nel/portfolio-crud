-- Portfolio Manager database export
-- Generated: 2026-12-06 19:02:44 UTC
-- Source: mysql-5008a98-igloo0773-8a86.a.aivencloud.com
-- Import: mysql -u USER -p DATABASE < sql/portfolio_crud.sql

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `messages`;
CREATE TABLE `messages` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `body` varchar(1000) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_messages_created` (`created_at`),
  KEY `idx_messages_unread` (`is_read`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `projects`;
CREATE TABLE `projects` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `summary` varchar(400) COLLATE utf8mb4_unicode_ci NOT NULL,
  `url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_projects_created` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `projects` (`id`, `title`, `summary`, `url`, `created_at`, `updated_at`) VALUES ('1', 'Personal Website Redesign', 'Semantic HTML and responsive CSS for a personal site, rebuilt across three breakpoints.', 'https://473nel.github.io/personal-website-redesign/', '2026-12-06 17:58:11', '2026-12-06 17:58:11');
INSERT INTO `projects` (`id`, `title`, `summary`, `url`, `created_at`, `updated_at`) VALUES ('2', 'JavaScript Enhancements', 'Theme toggle, live clock, project filter, validated contact form and back-to-top control in one external script.', 'https://473nel.github.io/personal-website-redesign/', '2026-12-06 17:58:11', '2026-12-06 17:58:11');
INSERT INTO `projects` (`id`, `title`, `summary`, `url`, `created_at`, `updated_at`) VALUES ('3', 'Portfolio Manager', 'PHP and MySQL full stack CRUD application behind the same site content.', NULL, '2026-12-06 17:58:11', '2026-12-06 17:58:11');

SET FOREIGN_KEY_CHECKS = 1;
