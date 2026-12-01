-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 28, 2026 at 03:44 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `la_saas3_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `cache`
--

CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` bigint(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cache`
--

INSERT INTO `cache` (`key`, `value`, `expiration`) VALUES
('larasaas-cache-5c785c036466adea360111aa28563bfd556b5fba', 'i:1;', 1795874808),
('larasaas-cache-5c785c036466adea360111aa28563bfd556b5fba:timer', 'i:1795874808;', 1795874808),
('larasaas-cache-saas_platform_config:platform:global:auth:captcha_enabled', 'b:1;', 1795878172),
('larasaas-cache-saas_platform_config:platform:global:auth:login_method', 's:10:\"mobile_otp\";', 1795878172),
('larasaas-cache-saas_platform_config:platform:global:auth:public_registration', 'b:1;', 1795878171),
('larasaas-cache-saas_platform_config:platform:global:general:site_name', 's:26:\"پلتفرم جامع SaaS\";', 1795878172),
('larasaas-cache-saas_platform_config:platform:global:operating_mode:tenancy_mode', 'N;', 1795880036),
('larasaas-cache-saas_platform_config:platform:global:security:password_min', 'i:10;', 1795878172),
('larasaas-cache-saas_platform_config:platform:global:security:session_lifetime', 'i:120;', 1795878172),
('larasaas-cache-sazeh_reg_otp_cd:89808d907195caf9afe26fc01b5d77ee3f584ab22a607a22f0038d039991b7da', 'i:1795874791;', 1795874791),
('larasaas-cache-sazeh_reg_otp_ip:12ca17b49af2289436f303e0166030a21e525d266e209267433801a8fd4071a0', 'i:1;', 1795875332),
('larasaas-cache-sazeh_reg_otp:89808d907195caf9afe26fc01b5d77ee3f584ab22a607a22f0038d039991b7da', 'a:4:{s:6:\"mobile\";s:11:\"09031792724\";s:9:\"code_hash\";s:60:\"$2y$12$lj9QMEwpHypqvp/XJdJ38uesjzYNU27k7AbZzRubITQdU4rBMvz02\";s:8:\"attempts\";i:0;s:10:\"expires_at\";i:1795875031;}', 1795875031);

-- --------------------------------------------------------

--
-- Table structure for table `cache_locks`
--

CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` bigint(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `core_audit_logs`
--

CREATE TABLE `core_audit_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `workspace_id` bigint(20) UNSIGNED DEFAULT NULL,
  `actor_id` bigint(20) UNSIGNED DEFAULT NULL,
  `action` varchar(80) NOT NULL,
  `subject_type` varchar(120) DEFAULT NULL,
  `subject_id` bigint(20) UNSIGNED DEFAULT NULL,
  `meta` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`meta`)),
  `ip` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `core_audit_logs`
--

INSERT INTO `core_audit_logs` (`id`, `workspace_id`, `actor_id`, `action`, `subject_type`, `subject_id`, `meta`, `ip`, `user_agent`, `created_at`) VALUES
(1, 1, NULL, 'workspace.created', 'Sazeh\\Core\\Models\\Workspace', 1, '{\"owner_id\":1}', '127.0.0.1', 'Symfony', '2026-11-20 01:12:29'),
(2, NULL, NULL, 'login.failed', NULL, NULL, '{\"identifier\":\"admin\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 01:13:19'),
(3, NULL, NULL, 'login.failed', NULL, NULL, '{\"identifier\":\"admin\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 01:13:32'),
(4, NULL, NULL, 'login.failed', NULL, NULL, '{\"identifier\":\"admin\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 01:14:01'),
(5, NULL, 1, 'login.success', 'App\\Models\\User', 1, '{\"method\":\"password\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 01:15:29'),
(6, 1, 1, 'context.entered', NULL, NULL, '{\"context\":\"ws:1\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 01:15:34'),
(7, 1, 1, 'member.added', 'App\\Models\\User', 2, '{\"role\":\"manager\",\"existing_identity\":false}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 01:16:34'),
(8, NULL, 1, 'context.entered', NULL, NULL, '{\"context\":\"platform\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 01:17:07'),
(9, NULL, 1, 'role.created', 'Sazeh\\Core\\Models\\Role', 6, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 01:18:47'),
(10, NULL, 1, 'logout', 'App\\Models\\User', 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 01:54:57'),
(11, 2, 4, 'workspace.created', 'Sazeh\\Core\\Models\\Workspace', 2, '{\"owner_id\":4}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 02:43:35'),
(12, NULL, 4, 'identity.registered', 'App\\Models\\User', 4, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 02:43:36'),
(13, NULL, 4, 'login.success', 'App\\Models\\User', 4, '{\"method\":\"register\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 02:43:36'),
(14, 2, 4, 'member.added', 'App\\Models\\User', 5, '{\"role\":\"member\",\"existing_identity\":false}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 02:45:55'),
(15, NULL, 4, 'logout', 'App\\Models\\User', 4, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 02:46:29'),
(16, NULL, 1, 'login.success', 'App\\Models\\User', 1, '{\"method\":\"password\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 02:47:33'),
(17, NULL, 1, 'context.entered', NULL, NULL, '{\"context\":\"platform\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 02:47:36'),
(18, NULL, 1, 'menu.created', 'Sazeh\\Core\\Models\\MenuItem', 15, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 02:47:47'),
(19, NULL, 1, 'menu.updated', 'Sazeh\\Core\\Models\\MenuItem', 15, '{\"title\":\"\\u062e\\u0631\\u06cc\\u062f \\u0648 \\u062a\\u0645\\u062f\\u06cc\\u062f \\u067e\\u0646\\u0644\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 02:48:52'),
(20, NULL, 1, 'logout', 'App\\Models\\User', 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 02:49:15'),
(21, NULL, 4, 'login.success', 'App\\Models\\User', 4, '{\"method\":\"password\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 02:49:30'),
(22, NULL, 4, 'logout', 'App\\Models\\User', 4, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 02:50:14'),
(23, NULL, 5, 'login.success', 'App\\Models\\User', 5, '{\"method\":\"password\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 02:50:43'),
(24, NULL, 5, 'logout', 'App\\Models\\User', 5, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 02:53:33'),
(25, NULL, NULL, 'login.failed', NULL, NULL, '{\"identifier\":\"09112288399\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 02:53:47'),
(26, NULL, 1, 'login.success', 'App\\Models\\User', 1, '{\"method\":\"password\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 02:54:11'),
(27, NULL, 1, 'context.entered', NULL, NULL, '{\"context\":\"platform\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 02:54:13'),
(28, NULL, 1, 'context.entered', NULL, NULL, '{\"context\":\"platform\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 02:54:26'),
(29, NULL, 1, 'role.matrix_saved', NULL, NULL, '{\"panel\":\"workspace\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 02:55:24'),
(30, NULL, 1, 'logout', 'App\\Models\\User', 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 02:55:28'),
(31, NULL, 5, 'login.success', 'App\\Models\\User', 5, '{\"method\":\"password\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 02:55:53'),
(32, NULL, 1, 'login.success', 'App\\Models\\User', 1, '{\"method\":\"password\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 04:20:13'),
(33, NULL, 1, 'context.entered', NULL, NULL, '{\"context\":\"platform\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 04:20:18'),
(34, NULL, 1, 'panel.created', 'App\\Modules\\Panels\\Models\\Panel', 1, '{\"code\":\"[redacted]\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 04:22:33'),
(35, NULL, 1, 'logout', 'App\\Models\\User', 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 04:22:46'),
(36, NULL, 4, 'login.success', 'App\\Models\\User', 4, '{\"method\":\"password\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 04:23:04'),
(37, NULL, NULL, 'login.failed', NULL, NULL, '{\"identifier\":\"admin\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 16:25:25'),
(38, NULL, NULL, 'login.failed', NULL, NULL, '{\"identifier\":\"admin\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 16:25:36'),
(39, NULL, 1, 'login.success', 'App\\Models\\User', 1, '{\"method\":\"password\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 16:25:57'),
(40, NULL, 1, 'context.entered', NULL, NULL, '{\"context\":\"platform\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 16:25:59'),
(41, 1, 1, 'context.entered', NULL, NULL, '{\"context\":\"ws:1\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 16:27:02'),
(42, NULL, 1, 'context.entered', NULL, NULL, '{\"context\":\"platform\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 16:27:14'),
(43, NULL, 1, 'menu.created', 'Sazeh\\Core\\Models\\MenuItem', 17, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 16:28:48'),
(44, NULL, 1, 'menu.toggled', 'Sazeh\\Core\\Models\\MenuItem', 18, '{\"active\":true}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 16:34:01'),
(45, NULL, 1, 'menu.toggled', 'Sazeh\\Core\\Models\\MenuItem', 18, '{\"active\":false}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 16:34:08'),
(46, NULL, 1, 'menu.access', 'Sazeh\\Core\\Models\\MenuItem', 19, '{\"permission\":\"page.workspace.orders\",\"grant\":[5],\"revoke\":[]}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 16:40:13'),
(47, NULL, 1, 'menu.updated', 'Sazeh\\Core\\Models\\MenuItem', 19, '{\"title\":\"Orders\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 16:40:13'),
(48, NULL, 1, 'logout', 'App\\Models\\User', 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 16:41:03'),
(49, NULL, 4, 'login.success', 'App\\Models\\User', 4, '{\"method\":\"password\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 16:41:19'),
(50, NULL, 4, 'logout', 'App\\Models\\User', 4, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 16:42:22'),
(51, NULL, 1, 'login.success', 'App\\Models\\User', 1, '{\"method\":\"password\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 16:42:46'),
(52, NULL, 1, 'context.entered', NULL, NULL, '{\"context\":\"platform\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 16:42:48'),
(53, NULL, 1, 'logout', 'App\\Models\\User', 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 19:28:09'),
(54, NULL, 1, 'login.success', 'App\\Models\\User', 1, '{\"method\":\"password\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 19:28:22'),
(55, NULL, 1, 'context.entered', NULL, NULL, '{\"context\":\"platform\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 19:28:25'),
(56, NULL, NULL, 'login.failed', NULL, NULL, '{\"identifier\":\"09112288399\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-21 11:12:56'),
(57, NULL, 1, 'login.success', 'App\\Models\\User', 1, '{\"method\":\"password\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-21 11:13:10'),
(58, NULL, 1, 'context.entered', NULL, NULL, '{\"context\":\"platform\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-21 11:13:13'),
(59, NULL, 1, 'logout', 'App\\Models\\User', 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-21 11:26:22'),
(60, NULL, 1, 'login.success', 'App\\Models\\User', 1, '{\"method\":\"password\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-21 11:26:36'),
(61, NULL, 1, 'context.entered', NULL, NULL, '{\"context\":\"platform\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-21 11:26:39'),
(62, NULL, 1, 'login.success', 'App\\Models\\User', 1, '{\"method\":\"password\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-22 11:12:40'),
(63, NULL, 1, 'context.entered', NULL, NULL, '{\"context\":\"platform\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-22 11:12:43'),
(64, NULL, 1, 'login.success', 'App\\Models\\User', 1, '{\"method\":\"password\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-23 02:07:01'),
(65, NULL, 1, 'context.entered', NULL, NULL, '{\"context\":\"platform\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-23 02:07:05'),
(66, NULL, 1, 'login.success', 'App\\Models\\User', 1, '{\"method\":\"password\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-23 09:09:33'),
(67, NULL, 1, 'context.entered', NULL, NULL, '{\"context\":\"platform\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-23 09:09:37'),
(68, NULL, 1, 'login.success', 'App\\Models\\User', 1, '{\"method\":\"password\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-23 13:31:17'),
(69, NULL, 1, 'login.success', 'App\\Models\\User', 1, '{\"method\":\"password\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-23 13:31:38'),
(70, NULL, 1, 'context.entered', NULL, NULL, '{\"context\":\"platform\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-23 13:31:41'),
(71, NULL, 1, 'logout', 'App\\Models\\User', 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-23 14:42:10'),
(72, NULL, 1, 'login.success', 'App\\Models\\User', 1, '{\"method\":\"password\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-23 14:42:24'),
(73, NULL, 1, 'context.entered', NULL, NULL, '{\"context\":\"platform\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-23 14:42:53'),
(74, NULL, 1, 'menu.updated', 'Sazeh\\Core\\Models\\MenuItem', 21, '{\"title\":\"\\u062a\\u0646\\u0638\\u06cc\\u0645\\u0627\\u062a \\u067e\\u0644\\u062a\\u0641\\u0631\\u0645\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-23 15:09:15'),
(75, NULL, 1, 'menu.updated', 'Sazeh\\Core\\Models\\MenuItem', 21, '{\"title\":\"\\u062a\\u0646\\u0638\\u06cc\\u0645\\u0627\\u062a \\u067e\\u0644\\u062a\\u0641\\u0631\\u0645\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-23 15:11:11'),
(76, NULL, 1, 'menu.updated', 'Sazeh\\Core\\Models\\MenuItem', 21, '{\"title\":\"\\u062a\\u0646\\u0638\\u06cc\\u0645\\u0627\\u062a \\u067e\\u0644\\u062a\\u0641\\u0631\\u0645\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-23 15:11:34'),
(77, NULL, 1, 'menu.updated', 'Sazeh\\Core\\Models\\MenuItem', 21, '{\"title\":\"\\u062a\\u0646\\u0638\\u06cc\\u0645\\u0627\\u062a \\u067e\\u0644\\u062a\\u0641\\u0631\\u0645\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-23 15:14:03'),
(78, NULL, 1, 'menu.updated', 'Sazeh\\Core\\Models\\MenuItem', 21, '{\"title\":\"\\u062a\\u0646\\u0638\\u06cc\\u0645\\u0627\\u062a \\u067e\\u0644\\u062a\\u0641\\u0631\\u0645\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-23 15:14:46'),
(79, NULL, 1, 'login.success', 'App\\Models\\User', 1, '{\"method\":\"password\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-24 03:03:28'),
(80, NULL, 1, 'context.entered', NULL, NULL, '{\"context\":\"platform\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-24 03:03:30'),
(81, NULL, 1, 'context.entered', NULL, NULL, '{\"context\":\"platform\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-24 03:03:52'),
(82, NULL, 1, 'logout', 'App\\Models\\User', 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-24 04:06:15'),
(83, NULL, 1, 'login.success', 'App\\Models\\User', 1, '{\"method\":\"password\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-24 04:06:32'),
(84, NULL, 1, 'context.entered', NULL, NULL, '{\"context\":\"platform\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-24 04:06:34'),
(85, NULL, 1, 'logout', 'App\\Models\\User', 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-24 04:15:12'),
(86, NULL, 1, 'login.success', 'App\\Models\\User', 1, '{\"method\":\"password\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-24 04:15:26'),
(87, NULL, 1, 'context.entered', NULL, NULL, '{\"context\":\"platform\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-24 04:15:28'),
(88, NULL, 1, 'menu.updated', 'Sazeh\\Core\\Models\\MenuItem', 21, '{\"title\":\"\\u062a\\u0646\\u0638\\u06cc\\u0645\\u0627\\u062a \\u067e\\u0644\\u062a\\u0641\\u0631\\u0645\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-24 04:29:34'),
(89, NULL, 1, 'menu.updated', 'Sazeh\\Core\\Models\\MenuItem', 21, '{\"title\":\"\\u062a\\u0646\\u0638\\u06cc\\u0645\\u0627\\u062a \\u067e\\u0644\\u062a\\u0641\\u0631\\u0645\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-24 04:31:00'),
(90, NULL, 1, 'logout', 'App\\Models\\User', 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-24 04:40:09'),
(91, NULL, NULL, 'login.failed', NULL, NULL, '{\"identifier\":\"09112288399\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-24 04:40:25'),
(92, NULL, 1, 'login.success', 'App\\Models\\User', 1, '{\"method\":\"password\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-24 04:40:36'),
(93, NULL, 1, 'context.entered', NULL, NULL, '{\"context\":\"platform\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-24 04:40:39'),
(94, NULL, 1, 'logout', 'App\\Models\\User', 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-24 06:02:49'),
(95, NULL, 1, 'login.success', 'App\\Models\\User', 1, '{\"method\":\"password\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-24 06:03:10'),
(96, NULL, 1, 'context.entered', NULL, NULL, '{\"context\":\"platform\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-24 06:03:14'),
(97, NULL, 1, 'logout', 'App\\Models\\User', 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-24 06:28:29'),
(98, NULL, 1, 'login.success', 'App\\Models\\User', 1, '{\"method\":\"password\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-24 06:28:41'),
(99, NULL, 1, 'context.entered', NULL, NULL, '{\"context\":\"platform\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-24 06:28:43'),
(100, NULL, 1, 'login.success', 'App\\Models\\User', 1, '{\"method\":\"password\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-24 09:21:12'),
(101, NULL, 1, 'context.entered', NULL, NULL, '{\"context\":\"platform\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-24 09:21:15'),
(102, NULL, 1, 'logout', 'App\\Models\\User', 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-24 12:26:32'),
(103, NULL, NULL, 'login.failed', NULL, NULL, '{\"identifier\":\"09112288399\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-24 12:27:17'),
(104, NULL, 1, 'login.success', 'App\\Models\\User', 1, '{\"method\":\"password\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-24 12:27:28'),
(105, NULL, 1, 'context.entered', NULL, NULL, '{\"context\":\"platform\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-24 12:27:31'),
(106, NULL, 1, 'logout', 'App\\Models\\User', 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-24 12:37:54'),
(107, NULL, 1, 'login.success', 'App\\Models\\User', 1, '{\"method\":\"password\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-24 12:38:08'),
(108, NULL, 1, 'context.entered', NULL, NULL, '{\"context\":\"platform\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-24 12:38:10'),
(109, NULL, 1, 'logout', 'App\\Models\\User', 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-24 12:38:54'),
(110, NULL, 1, 'login.success', 'App\\Models\\User', 1, '{\"method\":\"password\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:160.0) Gecko/20100101 Firefox/160.0', '2026-11-25 01:20:39'),
(111, NULL, 1, 'context.entered', NULL, NULL, '{\"context\":\"platform\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:160.0) Gecko/20100101 Firefox/160.0', '2026-11-25 01:20:44'),
(112, NULL, 1, 'role.created', 'Sazeh\\Core\\Models\\Role', 8, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:160.0) Gecko/20100101 Firefox/160.0', '2026-11-25 01:46:47'),
(113, NULL, 1, 'role.matrix_saved', NULL, NULL, '{\"panel\":\"platform\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:160.0) Gecko/20100101 Firefox/160.0', '2026-11-25 01:47:21'),
(114, NULL, 1, 'role.created', 'Sazeh\\Core\\Models\\Role', 9, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:160.0) Gecko/20100101 Firefox/160.0', '2026-11-25 01:47:31'),
(115, NULL, 1, 'role.created', 'Sazeh\\Core\\Models\\Role', 10, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:160.0) Gecko/20100101 Firefox/160.0', '2026-11-25 01:47:38'),
(116, NULL, 1, 'role.created', 'Sazeh\\Core\\Models\\Role', 11, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:160.0) Gecko/20100101 Firefox/160.0', '2026-11-25 01:47:44'),
(117, NULL, 1, 'role.created', 'Sazeh\\Core\\Models\\Role', 12, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:160.0) Gecko/20100101 Firefox/160.0', '2026-11-25 01:47:49'),
(118, NULL, 1, 'role.created', 'Sazeh\\Core\\Models\\Role', 13, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:160.0) Gecko/20100101 Firefox/160.0', '2026-11-25 01:47:54'),
(119, NULL, 1, 'role.deleted', NULL, NULL, '{\"key\":\"ydtdt-uq3k\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:160.0) Gecko/20100101 Firefox/160.0', '2026-11-25 01:48:07'),
(120, NULL, 1, 'role.deleted', NULL, NULL, '{\"key\":\"atra-4yyc\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:160.0) Gecko/20100101 Firefox/160.0', '2026-11-25 01:48:13'),
(121, NULL, 1, 'role.deleted', NULL, NULL, '{\"key\":\"tnn-dizy\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:160.0) Gecko/20100101 Firefox/160.0', '2026-11-25 01:48:19'),
(122, NULL, 1, 'role.deleted', NULL, NULL, '{\"key\":\"mtt-snox\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:160.0) Gecko/20100101 Firefox/160.0', '2026-11-25 01:48:24'),
(123, NULL, 1, 'role.deleted', NULL, NULL, '{\"key\":\"mdd-v6gq\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:160.0) Gecko/20100101 Firefox/160.0', '2026-11-25 01:48:29'),
(124, NULL, 1, 'role.deleted', NULL, NULL, '{\"key\":\"mdyr-sayt-f11j\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:160.0) Gecko/20100101 Firefox/160.0', '2026-11-25 01:48:33'),
(125, NULL, 1, 'login.success', 'App\\Models\\User', 1, '{\"method\":\"password\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-25 12:12:43'),
(126, NULL, 1, 'context.entered', NULL, NULL, '{\"context\":\"platform\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-25 12:12:46'),
(127, NULL, 1, 'logout', 'App\\Models\\User', 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-25 12:36:44'),
(128, NULL, 1, 'login.success', 'App\\Models\\User', 1, '{\"method\":\"password\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-25 12:37:00'),
(129, NULL, 1, 'context.entered', NULL, NULL, '{\"context\":\"platform\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-25 12:37:03'),
(130, NULL, 1, 'login.success', 'App\\Models\\User', 1, '{\"method\":\"password\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 00:30:25'),
(131, NULL, 1, 'context.entered', NULL, NULL, '{\"context\":\"platform\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 00:30:28'),
(132, NULL, 1, 'logout', 'App\\Models\\User', 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 01:15:46'),
(133, NULL, 1, 'login.success', 'App\\Models\\User', 1, '{\"method\":\"password\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 01:16:09'),
(134, NULL, 1, 'context.entered', NULL, NULL, '{\"context\":\"platform\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 01:16:12'),
(135, NULL, 1, 'logout', 'App\\Models\\User', 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 02:26:42'),
(136, NULL, 4, 'login.success', 'App\\Models\\User', 4, '{\"method\":\"password\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 02:26:59'),
(137, NULL, 4, 'panel.subscription.paid', 'App\\Modules\\Panels\\Models\\PanelOrder', 3, '{\"workspace_id\":2,\"core_plan_id\":1,\"order_type\":\"renew\",\"ref_id\":\"REF-99417409\",\"total_amount\":11000000}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 02:48:47'),
(138, NULL, 4, 'panel.subscription.paid', 'App\\Modules\\Panels\\Models\\PanelOrder', 4, '{\"workspace_id\":2,\"core_plan_id\":1,\"order_type\":\"renew\",\"ref_id\":\"REF-18122481\",\"total_amount\":11000000}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 02:49:04'),
(139, NULL, 4, 'logout', 'App\\Models\\User', 4, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 03:21:59'),
(140, NULL, 1, 'login.success', 'App\\Models\\User', 1, '{\"method\":\"password\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 03:22:17'),
(141, NULL, 1, 'context.entered', NULL, NULL, '{\"context\":\"platform\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 03:22:20'),
(142, NULL, 1, 'panel.updated', 'App\\Modules\\Panels\\Models\\Panel', 1, '{\"fields\":[\"title\",\"price_monthly\",\"price_yearly\",\"users_unlimited\",\"max_users\"],\"core_plan_id\":1}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 03:25:45'),
(143, NULL, 1, 'panel.created', 'App\\Modules\\Panels\\Models\\Panel', 2, '{\"code\":\"[redacted]\",\"core_plan_id\":2}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 03:41:44'),
(144, NULL, 1, 'panel.updated', 'App\\Modules\\Panels\\Models\\Panel', 1, '{\"fields\":[\"addon_features\"],\"core_plan_id\":1}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 03:42:26'),
(145, NULL, 1, 'logout', 'App\\Models\\User', 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 03:42:34'),
(146, NULL, 4, 'login.success', 'App\\Models\\User', 4, '{\"method\":\"password\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 03:42:49'),
(147, NULL, 4, 'panel.subscription.paid', 'App\\Modules\\Panels\\Models\\PanelOrder', 5, '{\"workspace_id\":2,\"core_plan_id\":1,\"order_type\":\"renew\",\"ref_id\":\"REF-41463123\",\"total_amount\":1100000}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 03:44:12'),
(148, NULL, 4, 'logout', 'App\\Models\\User', 4, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 04:39:08'),
(149, NULL, 1, 'login.success', 'App\\Models\\User', 1, '{\"method\":\"password\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 04:39:31'),
(150, NULL, 1, 'context.entered', NULL, NULL, '{\"context\":\"platform\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 04:39:33'),
(151, NULL, 1, 'panel.created', 'App\\Modules\\Panels\\Models\\Panel', 3, '{\"code\":\"[redacted]\",\"core_plan_id\":3}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 05:12:46'),
(152, NULL, 1, 'panel.updated', 'App\\Modules\\Panels\\Models\\Panel', 1, '{\"fields\":[\"price_yearly\",\"max_users\",\"month_discounts\",\"sort\"],\"core_plan_id\":1}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 06:21:25'),
(153, NULL, 1, 'logout', 'App\\Models\\User', 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 06:45:58'),
(154, NULL, 4, 'login.success', 'App\\Models\\User', 4, '{\"method\":\"password\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 06:46:18'),
(155, NULL, 4, 'panel.subscription.paid', 'App\\Modules\\Panels\\Models\\PanelOrder', 6, '{\"workspace_id\":2,\"core_plan_id\":1,\"order_type\":\"renew\",\"ref_id\":\"REF-71184297\",\"total_amount\":11748000,\"base_users\":1,\"extra_users_count\":0,\"effective_max_users\":1,\"users_unlimited\":false}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 06:47:51'),
(156, 2, 4, 'panel.buyer_profile.updated', 'App\\Models\\User', 4, '{\"user_id\":4}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 06:48:12'),
(157, NULL, 4, 'logout', 'App\\Models\\User', 4, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 07:00:14'),
(158, NULL, 1, 'login.success', 'App\\Models\\User', 1, '{\"method\":\"password\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 07:00:28'),
(159, NULL, 1, 'context.entered', NULL, NULL, '{\"context\":\"platform\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 07:00:30'),
(160, NULL, 1, 'panel.toggled', 'App\\Modules\\Panels\\Models\\Panel', 1, '{\"active\":false,\"active_subscribers\":2}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 07:03:37'),
(161, NULL, 1, 'panel.toggled', 'App\\Modules\\Panels\\Models\\Panel', 1, '{\"active\":true,\"active_subscribers\":2}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 07:03:46'),
(162, NULL, 1, 'panel.toggled', 'App\\Modules\\Panels\\Models\\Panel', 1, '{\"active\":false,\"active_subscribers\":2}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 07:03:50'),
(163, NULL, 1, 'panel.toggled', 'App\\Modules\\Panels\\Models\\Panel', 1, '{\"active\":true,\"active_subscribers\":2}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 07:04:02'),
(164, NULL, 1, 'panel.toggled', 'App\\Modules\\Panels\\Models\\Panel', 1, '{\"active\":false,\"active_subscribers\":2}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 07:04:18'),
(165, NULL, 1, 'panel.toggled', 'App\\Modules\\Panels\\Models\\Panel', 1, '{\"active\":true,\"active_subscribers\":2}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 07:04:28'),
(166, NULL, 1, 'login.success', 'App\\Models\\User', 1, '{\"method\":\"password\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:161.0) Gecko/20100101 Firefox/161.0', '2026-11-27 08:03:12'),
(167, 1, 1, 'context.entered', NULL, NULL, '{\"context\":\"ws:1\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:161.0) Gecko/20100101 Firefox/161.0', '2026-11-27 08:03:23'),
(168, NULL, 1, 'logout', 'App\\Models\\User', 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:161.0) Gecko/20100101 Firefox/161.0', '2026-11-27 08:04:07'),
(169, NULL, 1, 'logout', 'App\\Models\\User', 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 09:05:57'),
(170, NULL, NULL, 'login.failed', NULL, NULL, '{\"identifier\":\"09112288399\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 09:06:12'),
(171, NULL, 1, 'login.success', 'App\\Models\\User', 1, '{\"method\":\"password\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 09:06:23'),
(172, NULL, 1, 'context.entered', NULL, NULL, '{\"context\":\"platform\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 09:06:26'),
(173, NULL, 1, 'login.success', 'App\\Models\\User', 1, '{\"method\":\"password\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 02:00:24'),
(174, NULL, 1, 'context.entered', NULL, NULL, '{\"context\":\"platform\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 02:00:27'),
(175, NULL, NULL, 'otp.requested', NULL, NULL, '{\"mobile\":\"09112288399\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 04:21:03'),
(176, NULL, 1, 'login.success', 'App\\Models\\User', 1, '{\"method\":\"password\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 05:31:52'),
(177, NULL, 1, 'context.entered', NULL, NULL, '{\"context\":\"platform\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 05:31:55'),
(178, NULL, 1, 'menu.updated', 'Sazeh\\Core\\Models\\MenuItem', 23, '{\"title\":\"\\u0635\\u0641\\u062d\\u0647 \\u0627\\u0631\\u062a\\u0628\\u0627\\u0637 \\u0645\\u0627\\u0644\\u06a9\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 05:37:43'),
(179, NULL, 1, 'logout', 'App\\Models\\User', 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 05:53:24'),
(180, NULL, 4, 'login.success', 'App\\Models\\User', 4, '{\"method\":\"password\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 05:54:04'),
(181, NULL, 4, 'logout', 'App\\Models\\User', 4, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 06:17:31'),
(182, NULL, 1, 'login.success', 'App\\Models\\User', 1, '{\"method\":\"password\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 06:17:51'),
(183, NULL, 1, 'context.entered', NULL, NULL, '{\"context\":\"platform\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 06:17:54'),
(184, NULL, 1, 'logout', 'App\\Models\\User', 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 06:39:33'),
(185, NULL, 4, 'login.success', 'App\\Models\\User', 4, '{\"method\":\"password\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 06:39:47'),
(186, NULL, 4, 'logout', 'App\\Models\\User', 4, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 06:42:10'),
(187, NULL, 1, 'login.success', 'App\\Models\\User', 1, '{\"method\":\"password\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 06:42:26'),
(188, NULL, 1, 'context.entered', NULL, NULL, '{\"context\":\"platform\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 06:42:29'),
(189, NULL, 1, 'logout', 'App\\Models\\User', 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 06:48:24'),
(190, NULL, 1, 'login.success', 'App\\Models\\User', 1, '{\"method\":\"password\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 07:08:44'),
(191, NULL, 1, 'context.entered', NULL, NULL, '{\"context\":\"platform\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 07:08:46'),
(192, NULL, 1, 'logout', 'App\\Models\\User', 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 08:37:52'),
(193, NULL, 1, 'login.success', 'App\\Models\\User', 1, '{\"method\":\"password\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 09:04:47'),
(194, NULL, 1, 'context.entered', NULL, NULL, '{\"context\":\"platform\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 09:04:54'),
(195, NULL, 1, 'context.entered', NULL, NULL, '{\"context\":\"platform\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 09:12:35'),
(196, NULL, 1, 'logout', 'App\\Models\\User', 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 09:17:58'),
(197, NULL, 1, 'login.success', 'App\\Models\\User', 1, '{\"method\":\"password\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 09:19:55'),
(198, NULL, 1, 'context.entered', NULL, NULL, '{\"context\":\"platform\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 09:19:57'),
(199, NULL, 1, 'logout', 'App\\Models\\User', 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 09:20:56'),
(200, NULL, 1, 'login.success', 'App\\Models\\User', 1, '{\"method\":\"password\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 09:31:21'),
(201, NULL, 1, 'context.entered', NULL, NULL, '{\"context\":\"platform\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 09:31:23'),
(202, NULL, 1, 'logout', 'App\\Models\\User', 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 09:33:55'),
(203, NULL, 1, 'login.success', 'App\\Models\\User', 1, '{\"method\":\"password\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 09:36:39'),
(204, NULL, 1, 'context.entered', NULL, NULL, '{\"context\":\"platform\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 09:36:41'),
(205, NULL, 1, 'logout', 'App\\Models\\User', 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 09:37:42'),
(206, NULL, 1, 'login.success', 'App\\Models\\User', 1, '{\"method\":\"password\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 10:16:05'),
(207, NULL, 1, 'context.entered', NULL, NULL, '{\"context\":\"platform\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 10:16:08'),
(208, NULL, 1, 'logout', 'App\\Models\\User', 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 10:17:55'),
(209, NULL, 1, 'login.success', 'App\\Models\\User', 1, '{\"method\":\"password\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 10:19:02'),
(210, NULL, 1, 'context.entered', NULL, NULL, '{\"context\":\"platform\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 10:19:05'),
(211, NULL, 1, 'logout', 'App\\Models\\User', 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 10:19:50');

-- --------------------------------------------------------

--
-- Table structure for table `core_contact_items`
--

CREATE TABLE `core_contact_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `contact_page_id` bigint(20) UNSIGNED NOT NULL,
  `kind` enum('phone','messenger') NOT NULL DEFAULT 'messenger',
  `platform_key` varchar(32) NOT NULL DEFAULT 'bale',
  `label` varchar(140) NOT NULL,
  `phone` varchar(40) DEFAULT NULL,
  `extension` varchar(24) DEFAULT NULL,
  `url` varchar(500) DEFAULT NULL,
  `logo_url` varchar(500) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `core_contact_items`
--

INSERT INTO `core_contact_items` (`id`, `contact_page_id`, `kind`, `platform_key`, `label`, `phone`, `extension`, `url`, `logo_url`, `is_active`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 1, 'phone', 'phone', 'دفتر مرکزی و پشتیبانی', '021-88990011', '101', NULL, NULL, 1, 1, '2026-11-28 05:30:06', '2026-11-28 05:30:06'),
(2, 1, 'messenger', 'bale', 'پشتیبانی در پیام‌رسان بله', NULL, NULL, 'https://ble.ir/sazeh_support', NULL, 1, 2, '2026-11-28 05:30:06', '2026-11-28 05:30:06'),
(3, 2, 'phone', 'phone', 'واحد فروش', '021-3732020', '101', NULL, NULL, 1, 1, '2026-11-28 06:08:47', '2026-11-28 06:08:47'),
(4, 2, 'messenger', 'bale', 'بله ما', NULL, NULL, 'http://ble/test01', '', 1, 2, '2026-11-28 06:09:28', '2026-11-28 06:09:28');

-- --------------------------------------------------------

--
-- Table structure for table `core_contact_pages`
--

CREATE TABLE `core_contact_pages` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `scope` enum('platform','workspace') NOT NULL DEFAULT 'platform',
  `workspace_id` bigint(20) UNSIGNED DEFAULT NULL,
  `title` varchar(180) NOT NULL,
  `subtitle` varchar(400) DEFAULT NULL,
  `address` varchar(400) DEFAULT NULL,
  `working_hours` varchar(200) DEFAULT NULL,
  `is_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `core_contact_pages`
--

INSERT INTO `core_contact_pages` (`id`, `scope`, `workspace_id`, `title`, `subtitle`, `address`, `working_hours`, `is_enabled`, `created_at`, `updated_at`) VALUES
(1, 'platform', NULL, 'ارتباط با پشتیبانی و مالک پلتفرم', 'تماس مستقیم با واحد فروش، پشتیبانی و پیام‌رسان بله', NULL, 'شنبه تا چهارشنبه ۹ تا ۱۸', 1, '2026-11-28 05:30:06', '2026-11-28 05:30:06'),
(2, 'workspace', 1, 'ارتباط با مجموعه ما', 'راه‌های تماس مستقیم، شماره داخلی و پیام‌رسان‌های پاسخگو', '', '09112288399', 1, '2026-11-28 05:57:14', '2026-11-28 06:08:10');

-- --------------------------------------------------------

--
-- Table structure for table `core_html_pages`
--

CREATE TABLE `core_html_pages` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `panel` varchar(20) NOT NULL,
  `original_name` varchar(255) DEFAULT NULL,
  `content` longtext NOT NULL,
  `size` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `updated_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `core_memberships`
--

CREATE TABLE `core_memberships` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `workspace_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `role_id` bigint(20) UNSIGNED NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `invited_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `core_memberships`
--

INSERT INTO `core_memberships` (`id`, `workspace_id`, `user_id`, `role_id`, `status`, `invited_by`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 1, 1, 3, 'active', NULL, '2026-11-20 01:12:29', '2026-11-20 01:12:29', NULL),
(2, 1, 2, 4, 'active', 1, '2026-11-20 01:16:34', '2026-11-20 01:16:34', NULL),
(3, 2, 4, 3, 'active', 4, '2026-11-20 02:43:35', '2026-11-20 02:43:35', NULL),
(4, 2, 5, 5, 'active', 4, '2026-11-20 02:45:55', '2026-11-20 02:45:55', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `core_menu_items`
--

CREATE TABLE `core_menu_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `panel` varchar(20) NOT NULL,
  `key` varchar(100) DEFAULT NULL,
  `parent_id` bigint(20) UNSIGNED DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `icon` varchar(30) NOT NULL DEFAULT 'file',
  `type` varchar(20) NOT NULL DEFAULT 'page',
  `route` varchar(255) DEFAULT NULL,
  `url` varchar(500) DEFAULT NULL,
  `html_page_id` bigint(20) UNSIGNED DEFAULT NULL,
  `permission` varchar(100) DEFAULT NULL,
  `new_tab` tinyint(1) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `is_system` tinyint(1) NOT NULL DEFAULT 0,
  `sort` int(11) NOT NULL DEFAULT 0,
  `module` varchar(60) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `core_menu_items`
--

INSERT INTO `core_menu_items` (`id`, `panel`, `key`, `parent_id`, `title`, `icon`, `type`, `route`, `url`, `html_page_id`, `permission`, `new_tab`, `is_active`, `is_system`, `sort`, `module`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 'platform', 'p.dashboard', NULL, 'داشبورد', 'home', 'page', 'sazeh.platform.dashboard', NULL, NULL, NULL, 0, 1, 1, 1, 'core', '2026-11-20 01:08:10', '2026-11-20 01:08:10', NULL),
(2, 'platform', 'p.workspaces', NULL, 'فضاهای کاری', 'folder', 'page', 'sazeh.platform.workspaces', NULL, NULL, NULL, 0, 1, 0, 50, 'core', '2026-11-20 01:08:10', '2026-11-20 01:08:10', NULL),
(3, 'platform', 'p.system', NULL, 'تنظیمات سیستم', 'gear', 'group', NULL, NULL, NULL, NULL, 0, 1, 0, 90, 'core', '2026-11-20 01:08:10', '2026-11-20 01:08:10', NULL),
(4, 'platform', 'p.menus', 3, 'مدیریت منوها', 'menu', 'page', 'sazeh.platform.menus', NULL, NULL, NULL, 0, 1, 1, 1, 'core', '2026-11-20 01:08:10', '2026-11-20 01:08:10', NULL),
(5, 'platform', 'p.roles', 3, 'نقش‌ها و دسترسی‌ها', 'key', 'page', 'sazeh.platform.roles', NULL, NULL, NULL, 0, 1, 1, 2, 'core', '2026-11-20 01:08:10', '2026-11-20 01:08:10', NULL),
(6, 'platform', 'p.users', 3, 'کاربران تیم', 'users', 'page', 'sazeh.platform.users', NULL, NULL, NULL, 0, 1, 1, 3, 'core', '2026-11-20 01:08:10', '2026-11-20 01:08:10', NULL),
(7, 'platform', 'p.audit', 3, 'لاگ امنیتی', 'shield', 'page', 'sazeh.platform.audit', NULL, NULL, NULL, 0, 1, 0, 4, 'core', '2026-11-20 01:08:10', '2026-11-20 01:08:10', NULL),
(8, 'platform', 'p.account', NULL, 'امنیت حساب', 'lock', 'page', 'sazeh.account.security', NULL, NULL, NULL, 0, 1, 1, 99, 'core', '2026-11-20 01:08:10', '2026-11-20 01:08:10', NULL),
(9, 'workspace', 'w.dashboard', NULL, 'داشبورد', 'home', 'page', 'sazeh.workspace.dashboard', NULL, NULL, NULL, 0, 1, 1, 1, 'core', '2026-11-20 01:08:10', '2026-11-20 01:08:10', NULL),
(10, 'workspace', 'w.members', NULL, 'کاربران', 'users', 'page', 'sazeh.workspace.members', NULL, NULL, NULL, 0, 1, 0, 50, 'core', '2026-11-20 01:08:10', '2026-11-20 01:08:10', NULL),
(11, 'workspace', 'w.account', NULL, 'امنیت حساب', 'lock', 'page', 'sazeh.account.security', NULL, NULL, NULL, 0, 1, 1, 99, 'core', '2026-11-20 01:08:10', '2026-11-20 01:08:10', NULL),
(12, 'platform', 'p.profile', NULL, 'پروفایل من', 'users', 'page', 'profile.edit', NULL, NULL, NULL, 0, 1, 0, 98, 'profile', '2026-11-20 02:39:15', '2026-11-20 02:39:15', NULL),
(13, 'workspace', 'w.profile', NULL, 'پروفایل من', 'users', 'page', 'profile.edit', NULL, NULL, NULL, 0, 1, 0, 98, 'profile', '2026-11-20 02:39:15', '2026-11-20 02:39:15', NULL),
(14, 'workspace', 'file.workspace.test-page', NULL, 'Test', 'file', 'page', 'sazeh.page.workspace.test-page', NULL, NULL, NULL, 0, 0, 0, 60, 'pages', '2026-11-20 02:39:15', '2026-11-20 02:39:15', NULL),
(15, 'workspace', 'w.panels.subscribe', NULL, 'خرید و تمدید پنل', 'box', 'page', 'panels.subscribe.index', NULL, NULL, 'panels.subscribe', 0, 1, 0, 100, 'panels', '2026-11-20 02:47:47', '2026-11-27 02:24:33', NULL),
(16, 'platform', 'p.panels', NULL, 'تعریف پنل', 'grid', 'page', 'panels.index', NULL, NULL, NULL, 0, 1, 0, 40, 'panels', '2026-11-20 04:18:25', '2026-11-20 04:18:25', NULL),
(17, 'workspace', NULL, NULL, 'آیتم جدید', 'file', 'page', NULL, NULL, NULL, NULL, 0, 0, 0, 101, NULL, '2026-11-20 16:28:48', '2026-11-20 16:28:48', NULL),
(18, 'workspace', 'file.workspace.welcome', NULL, 'خوش آمدید', 'home', 'page', 'sazeh.page.workspace.welcome', NULL, NULL, NULL, 0, 0, 0, 2, 'pages', '2026-11-20 16:31:41', '2026-11-20 16:34:08', NULL),
(19, 'workspace', 'file.workspace.orders', NULL, 'Orders', 'list', 'page', 'sazeh.page.workspace.orders', NULL, NULL, NULL, 0, 1, 0, 60, 'pages', '2026-11-20 16:32:27', '2026-11-20 16:40:12', NULL),
(20, 'platform', 'p.settings', NULL, 'تنظیمات سایت', 'gear', 'page', 'site-settings.index', NULL, NULL, NULL, 0, 1, 0, 90, 'site-settings', '2026-11-20 19:26:48', '2026-11-23 02:04:16', '2026-11-23 02:04:16'),
(21, 'platform', 'p.platform-config', 3, 'تنظیمات پلتفرم', 'gear', 'page', 'admin.platform-config.index', NULL, NULL, NULL, 0, 1, 0, 5, 'platform-settings', '2026-11-23 02:05:07', '2026-11-24 04:31:00', NULL),
(22, 'platform', 'p.platform-audit', 3, 'نمای کلی و ممیزی پروژه', 'shield', 'url', NULL, '/admin/platform-config/overview', NULL, NULL, 0, 1, 0, 6, NULL, '2026-11-27 01:03:14', '2026-11-27 01:14:43', NULL),
(23, 'platform', 'p.contact', NULL, 'صفحه ارتباط مالک', 'phone', 'page', 'contact.platform.manage', NULL, NULL, NULL, 0, 1, 0, 65, 'contact', '2026-11-28 05:30:06', '2026-11-28 05:46:59', NULL),
(24, 'workspace', 'w.contact', NULL, 'صفحه ارتباط ما', 'phone', 'page', 'contact.workspace.manage', NULL, NULL, NULL, 0, 1, 0, 70, 'contact', '2026-11-28 05:30:06', '2026-11-28 05:46:59', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `core_menu_item_role`
--

CREATE TABLE `core_menu_item_role` (
  `menu_item_id` bigint(20) UNSIGNED NOT NULL,
  `role_id` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `core_menu_item_role`
--

INSERT INTO `core_menu_item_role` (`menu_item_id`, `role_id`) VALUES
(15, 3),
(15, 4),
(22, 1),
(23, 1),
(24, 3),
(24, 4);

-- --------------------------------------------------------

--
-- Table structure for table `core_otp_codes`
--

CREATE TABLE `core_otp_codes` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `target` varchar(40) NOT NULL,
  `purpose` varchar(20) NOT NULL DEFAULT 'login',
  `code_hash` varchar(255) NOT NULL,
  `attempts` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `expires_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `consumed_at` timestamp NULL DEFAULT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `core_otp_codes`
--

INSERT INTO `core_otp_codes` (`id`, `target`, `purpose`, `code_hash`, `attempts`, `expires_at`, `consumed_at`, `ip`, `created_at`) VALUES
(1, '09112288399', 'login', '$2y$12$6LIbCPX2RwLSBabJil2QWeAXgS2oHCX7XlCAeJNjMJOhFselD4yD2', 0, '2026-11-28 04:23:03', NULL, '127.0.0.1', '2026-11-28 04:21:03');

-- --------------------------------------------------------

--
-- Table structure for table `core_password_reset_otps`
--

CREATE TABLE `core_password_reset_otps` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `channel` enum('mobile','email') NOT NULL DEFAULT 'mobile',
  `identifier` varchar(190) NOT NULL,
  `code_hash` varchar(255) NOT NULL,
  `token_hash` varchar(255) DEFAULT NULL,
  `attempts` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `expires_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `core_payout_requests`
--

CREATE TABLE `core_payout_requests` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `public_account_id` bigint(20) UNSIGNED NOT NULL,
  `amount_minor` bigint(20) UNSIGNED NOT NULL,
  `iban` varchar(34) NOT NULL,
  `status` enum('pending','paid','rejected') NOT NULL DEFAULT 'pending',
  `tracking_code` varchar(64) DEFAULT NULL,
  `admin_note` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `core_permissions`
--

CREATE TABLE `core_permissions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `key` varchar(100) NOT NULL,
  `panel` varchar(20) NOT NULL,
  `label` varchar(255) NOT NULL,
  `module` varchar(60) DEFAULT NULL,
  `feature` varchar(60) DEFAULT NULL,
  `is_write` tinyint(1) NOT NULL DEFAULT 0,
  `orphaned_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `core_permissions`
--

INSERT INTO `core_permissions` (`id`, `key`, `panel`, `label`, `module`, `feature`, `is_write`, `orphaned_at`, `created_at`, `updated_at`) VALUES
(1, 'menus.manage', 'platform', 'مدیریت منوها', 'core', NULL, 1, NULL, '2026-11-20 01:08:09', '2026-11-20 01:08:09'),
(2, 'roles.manage', 'platform', 'مدیریت نقش‌ها و مجوزها', 'core', NULL, 1, NULL, '2026-11-20 01:08:09', '2026-11-20 01:08:09'),
(3, 'users.manage', 'platform', 'مدیریت کاربران تیم پلتفرم', 'core', NULL, 1, NULL, '2026-11-20 01:08:09', '2026-11-20 01:08:09'),
(4, 'workspaces.manage', 'platform', 'مدیریت فضاهای کاری / خریداران', 'core', NULL, 1, NULL, '2026-11-20 01:08:10', '2026-11-20 01:08:10'),
(5, 'audit.view', 'platform', 'مشاهدهٔ لاگ امنیتی', 'core', NULL, 0, NULL, '2026-11-20 01:08:10', '2026-11-20 01:08:10'),
(6, 'members.view', 'workspace', 'مشاهدهٔ کاربران فضا', 'core', 'members', 0, NULL, '2026-11-20 01:08:10', '2026-11-20 01:08:10'),
(7, 'members.manage', 'workspace', 'افزودن و مدیریت کاربران فضا', 'core', 'members', 1, NULL, '2026-11-20 01:08:10', '2026-11-20 01:08:10'),
(8, 'billing.view', 'workspace', 'اشتراک و پرداخت', 'core', NULL, 0, NULL, '2026-11-20 01:08:10', '2026-11-20 01:08:10'),
(9, 'panels.view', 'platform', 'مشاهدهٔ پنل‌ها', 'panels', NULL, 0, NULL, '2026-11-20 04:18:25', '2026-11-20 04:18:25'),
(10, 'panels.manage', 'platform', 'تعریف و ویرایش پنل', 'panels', NULL, 1, NULL, '2026-11-20 04:18:25', '2026-11-20 04:18:25'),
(11, 'page.workspace.orders', 'workspace', 'صفحهٔ «Orders»', 'pages', NULL, 0, NULL, '2026-11-20 16:32:26', '2026-11-20 16:32:26'),
(12, 'settings.view', 'platform', 'مشاهدهٔ تنظیمات سایت', 'site-settings', NULL, 0, '2026-11-21 11:57:05', '2026-11-20 19:26:48', '2026-11-21 11:57:05'),
(13, 'settings.manage', 'platform', 'ویرایش تنظیمات سایت', 'site-settings', NULL, 1, '2026-11-21 11:57:05', '2026-11-20 19:26:48', '2026-11-21 11:57:05'),
(14, 'platform-config.view', 'platform', 'مشاهده تنظیمات پلتفرم', 'platform-settings', NULL, 0, NULL, '2026-11-23 02:05:06', '2026-11-23 02:05:06'),
(15, 'platform-config.manage', 'platform', 'مدیریت تنظیمات پلتفرم', 'platform-settings', NULL, 1, NULL, '2026-11-23 02:05:06', '2026-11-23 02:05:06'),
(16, 'platform-config.manage-registration', 'platform', 'مدیریت سیاست ثبت‌نام', 'platform-settings', NULL, 1, NULL, '2026-11-23 02:05:06', '2026-11-23 02:05:06'),
(17, 'platform-config.audit', 'platform', 'مشاهده لاگ تغییرات تنظیمات', 'platform-settings', NULL, 0, NULL, '2026-11-23 02:05:06', '2026-11-23 02:05:06'),
(18, 'panels.subscribe', 'workspace', 'مشاهده، خرید و تمدید پنل', 'panels', NULL, 1, NULL, '2026-11-27 02:24:33', '2026-11-27 02:24:33');

-- --------------------------------------------------------

--
-- Table structure for table `core_plans`
--

CREATE TABLE `core_plans` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `key` varchar(60) NOT NULL,
  `title` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `core_plans`
--

INSERT INTO `core_plans` (`id`, `key`, `title`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'pro', 'املاک بهرام', 1, '2026-11-27 00:42:05', '2026-11-27 07:04:28'),
(2, 'pro1', 'سرویس خودرو', 1, '2026-11-27 03:41:43', '2026-11-27 03:41:43'),
(3, 'tamyrgah', 'تعمیرگاه', 1, '2026-11-27 05:12:45', '2026-11-27 05:12:45');

-- --------------------------------------------------------

--
-- Table structure for table `core_plan_features`
--

CREATE TABLE `core_plan_features` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `plan_id` bigint(20) UNSIGNED NOT NULL,
  `feature` varchar(60) NOT NULL,
  `enabled` tinyint(1) NOT NULL DEFAULT 1,
  `limit_value` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `is_unlimited` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `core_plan_features`
--

INSERT INTO `core_plan_features` (`id`, `plan_id`, `feature`, `enabled`, `limit_value`, `is_unlimited`) VALUES
(1, 1, 'max_users', 1, 0, 0),
(2, 1, 'max_sites', 1, 5, 0),
(3, 1, 'max_domains', 1, 5, 0),
(4, 1, 'storage_mb', 1, 10240, 0),
(5, 2, 'max_users', 1, 1, 0),
(6, 3, 'max_users', 1, 1, 0);

-- --------------------------------------------------------

--
-- Table structure for table `core_plugin_manifests`
--

CREATE TABLE `core_plugin_manifests` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `plugin_key` varchar(64) NOT NULL,
  `composer_package` varchar(140) NOT NULL,
  `version` varchar(32) NOT NULL DEFAULT '1.0.0',
  `lifecycle` varchar(32) NOT NULL DEFAULT 'discovered',
  `supported_modes` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`supported_modes`)),
  `home_route` varchar(120) DEFAULT NULL,
  `extension_manifest` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`extension_manifest`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `core_public_accounts`
--

CREATE TABLE `core_public_accounts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `full_name` varchar(140) NOT NULL,
  `mobile` varchar(20) NOT NULL,
  `actor_type` varchar(32) NOT NULL DEFAULT 'customer',
  `referral_code` varchar(24) NOT NULL,
  `referred_by_code` varchar(24) DEFAULT NULL,
  `otp_verified` tinyint(1) NOT NULL DEFAULT 0,
  `otp_verified_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `core_roles`
--

CREATE TABLE `core_roles` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `panel` varchar(20) NOT NULL,
  `workspace_id` bigint(20) UNSIGNED DEFAULT NULL,
  `scope_key` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `key` varchar(60) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `grants_all` tinyint(1) NOT NULL DEFAULT 0,
  `is_system` tinyint(1) NOT NULL DEFAULT 0,
  `start_route` varchar(255) DEFAULT NULL,
  `module` varchar(60) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `core_roles`
--

INSERT INTO `core_roles` (`id`, `panel`, `workspace_id`, `scope_key`, `key`, `title`, `description`, `grants_all`, `is_system`, `start_route`, `module`, `created_at`, `updated_at`) VALUES
(1, 'platform', NULL, 0, 'admin', 'مالک سایت', NULL, 1, 1, 'sazeh.platform.dashboard', 'core', '2026-11-20 01:08:10', '2026-11-20 01:08:10'),
(2, 'platform', NULL, 0, 'staff', 'کارمند پلتفرم', NULL, 0, 0, 'sazeh.platform.dashboard', 'core', '2026-11-20 01:08:10', '2026-11-20 01:08:10'),
(3, 'workspace', NULL, 0, 'subscriber', 'خریدار اشتراک', NULL, 1, 1, 'sazeh.workspace.dashboard', 'core', '2026-11-20 01:08:10', '2026-11-20 01:08:10'),
(4, 'workspace', NULL, 0, 'manager', 'مدیر خریدار اشتراک', NULL, 0, 0, 'sazeh.workspace.dashboard', 'core', '2026-11-20 01:08:10', '2026-11-20 01:08:10'),
(5, 'workspace', NULL, 0, 'member', 'کاربر خریدار اشتراک', NULL, 0, 0, 'sazeh.account.security', 'core', '2026-11-20 01:08:10', '2026-11-20 02:55:24'),
(6, 'workspace', NULL, 0, 'hsabdar-qijw', 'حسابدار خریدار اشتراک', NULL, 0, 0, NULL, NULL, '2026-11-20 01:18:47', '2026-11-20 01:18:47');

-- --------------------------------------------------------

--
-- Table structure for table `core_role_permission`
--

CREATE TABLE `core_role_permission` (
  `role_id` bigint(20) UNSIGNED NOT NULL,
  `permission_id` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `core_role_permission`
--

INSERT INTO `core_role_permission` (`role_id`, `permission_id`) VALUES
(3, 18),
(4, 6),
(4, 7),
(4, 8),
(4, 18),
(5, 7),
(5, 11);

-- --------------------------------------------------------

--
-- Table structure for table `core_settings`
--

CREATE TABLE `core_settings` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `scope` varchar(40) NOT NULL DEFAULT 'platform',
  `key` varchar(100) NOT NULL,
  `value` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`value`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `core_wallets`
--

CREATE TABLE `core_wallets` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `public_account_id` bigint(20) UNSIGNED NOT NULL,
  `available_minor` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `pending_minor` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `core_wallet_transactions`
--

CREATE TABLE `core_wallet_transactions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `wallet_id` bigint(20) UNSIGNED NOT NULL,
  `public_account_id` bigint(20) UNSIGNED NOT NULL,
  `kind` varchar(48) NOT NULL,
  `direction` enum('credit','debit') NOT NULL,
  `amount_minor` bigint(20) UNSIGNED NOT NULL,
  `status` enum('released','pending') NOT NULL DEFAULT 'released',
  `reference_code` varchar(64) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `core_workspaces`
--

CREATE TABLE `core_workspaces` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `uuid` char(36) NOT NULL,
  `name` varchar(255) NOT NULL,
  `slug` varchar(60) NOT NULL,
  `owner_id` bigint(20) UNSIGNED DEFAULT NULL,
  `plan_id` bigint(20) UNSIGNED DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `settings` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`settings`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `core_workspaces`
--

INSERT INTO `core_workspaces` (`id`, `uuid`, `name`, `slug`, `owner_id`, `plan_id`, `status`, `settings`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 'fd6d3744-9174-4659-a03e-c9d979e32bbf', 'LaraSaaS', 'main', 1, 1, 'active', NULL, '2026-11-20 01:12:29', '2026-11-20 01:12:29', NULL),
(2, 'd83dfddf-5533-4022-a0e0-0dd8cff8d28e', 'طراح', 'trah-vovwy', 4, 1, 'active', NULL, '2026-11-20 02:43:35', '2026-11-27 06:47:51', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `jobs`
--

CREATE TABLE `jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) UNSIGNED NOT NULL,
  `reserved_at` int(10) UNSIGNED DEFAULT NULL,
  `available_at` int(10) UNSIGNED NOT NULL,
  `created_at` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `migrations`
--

CREATE TABLE `migrations` (
  `id` int(10) UNSIGNED NOT NULL,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '0001_01_01_000000_create_users_table', 1),
(2, '2026_01_01_000001_create_sazeh_core_tables', 1),
(3, '2026_11_20_043252_create_sessions_table', 1),
(4, '2026_11_20_043300_create_cache_table', 1),
(5, '2026_11_20_043308_create_jobs_table', 1),
(6, '2026_11_20_100000_add_profile_fields_to_users_table', 2),
(7, '2026_11_20_120000_create_panel_definitions_table', 3),
(8, '2026_01_02_000001_create_core_html_pages_table', 4),
(17, '2026_01_01_000004_create_platform_rbac_and_billing_tables', 5),
(18, '2026_01_01_000001_create_platform_settings_table', 6),
(19, '2026_01_01_000002_create_registration_field_policies_table', 6),
(20, '2026_01_01_000003_create_setting_audit_logs_table', 6),
(21, '2026_11_25_000010_unify_plans_core_plan_id', 7),
(22, '2026_11_26_000011_add_platform_audit_menu_item', 8),
(23, '2026_11_26_000012_fix_platform_audit_menu_item_url', 9),
(24, '2026_11_27_000013_create_panel_orders_and_workspace_menu', 10),
(25, '2026_11_27_000014_create_payment_gateways_table', 11),
(26, '2026_11_27_000015_add_addon_features_to_panels_and_orders', 12),
(27, '2026_11_27_000016_add_multi_month_discounts_to_panels_and_orders', 13),
(28, '2026_11_27_000017_clean_legacy_panel_discount_fields', 14),
(29, '2026_11_27_000018_add_user_capacity_sync_to_panels', 15),
(30, '2026_11_27_000019_create_core_wallets_referrals_and_operating_mode', 16),
(31, '2026_11_28_000020_create_contact_channels_tables', 17),
(32, '2026_11_28_000021_fix_contact_menu_items_and_roles', 18),
(33, '2026_11_28_000022_register_contact_module_pages_menu', 19),
(34, '2026_11_28_000023_create_password_reset_otps_table', 20);

-- --------------------------------------------------------

--
-- Table structure for table `panel_definitions`
--

CREATE TABLE `panel_definitions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `core_plan_id` bigint(20) UNSIGNED DEFAULT NULL,
  `title` varchar(100) NOT NULL,
  `code` varchar(40) NOT NULL,
  `description` text DEFAULT NULL,
  `price_monthly` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `price_yearly` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `users_unlimited` tinyint(1) NOT NULL DEFAULT 0,
  `max_users` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `features` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`features`)),
  `addon_features` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`addon_features`)),
  `month_discounts` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`month_discounts`)),
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort` int(11) NOT NULL DEFAULT 0,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `updated_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `panel_definitions`
--

INSERT INTO `panel_definitions` (`id`, `core_plan_id`, `title`, `code`, `description`, `price_monthly`, `price_yearly`, `users_unlimited`, `max_users`, `features`, `addon_features`, `month_discounts`, `is_active`, `sort`, `created_by`, `updated_by`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 1, 'املاک بهرام', 'pro', NULL, 1000000, 10680000, 0, 0, '[]', '[{\"key\":\"extra-users\",\"title\":\"\\u06a9\\u0627\\u0631\\u0628\\u0631 \\u0627\\u0636\\u0627\\u0641\\u06cc\",\"description\":\"\\u0627\\u0641\\u0632\\u0648\\u062f\\u0646 \\u0647\\u0645\\u06a9\\u0627\\u0631 \\u062c\\u062f\\u06cc\\u062f \\u0628\\u0647 \\u0641\\u0636\\u0627\\u06cc \\u06a9\\u0627\\u0631\\u06cc\",\"pricing_type\":\"quantity\",\"price_monthly\":150000,\"price_yearly\":1500000,\"max_qty\":100,\"unit_label\":\"\\u0646\\u0641\\u0631\"},{\"key\":\"api-webhooks\",\"title\":\"\\u0645\\u0627\\u0698\\u0648\\u0644 \\u0627\\u062a\\u0635\\u0627\\u0644 API \\u0648 \\u0648\\u0628\\u200c\\u0647\\u0648\\u06a9\",\"description\":\"\\u062f\\u0633\\u062a\\u0631\\u0633\\u06cc \\u06a9\\u0627\\u0645\\u0644 REST API \\u0648 \\u0648\\u0628\\u200c\\u0647\\u0648\\u06a9\\u200c\\u0647\\u0627\\u06cc \\u0622\\u0646\\u06cc\",\"pricing_type\":\"toggle\",\"price_monthly\":500000,\"price_yearly\":5000000,\"max_qty\":1,\"unit_label\":\"\\u0641\\u0639\\u0627\\u0644\\u200c\\u0633\\u0627\\u0632\\u06cc\"}]', '{\"max_months\":12,\"step_pct\":1,\"max_discount_pct\":30}', 1, 2, 1, 1, '2026-11-20 04:22:33', '2026-11-27 07:04:28', NULL),
(2, 2, 'سرویس خودرو', 'pro1', 'ثبت سرویس و نگهداری خودرو', 50000, 50000000, 0, 1, '[]', '[{\"key\":\"extra-users\",\"title\":\"\\u06a9\\u0627\\u0631\\u0628\\u0631 \\u0627\\u0636\\u0627\\u0641\\u06cc\",\"description\":\"\\u0627\\u0641\\u0632\\u0648\\u062f\\u0646 \\u0647\\u0645\\u06a9\\u0627\\u0631 \\u062c\\u062f\\u06cc\\u062f \\u0628\\u0647 \\u0641\\u0636\\u0627\\u06cc \\u06a9\\u0627\\u0631\\u06cc\",\"pricing_type\":\"quantity\",\"price_monthly\":150000,\"price_yearly\":1500000,\"max_qty\":100,\"unit_label\":\"\\u0646\\u0641\\u0631\"},{\"key\":\"extra-storage\",\"title\":\"\\u0641\\u0636\\u0627\\u06cc \\u0630\\u062e\\u06cc\\u0631\\u0647\\u200c\\u0633\\u0627\\u0632\\u06cc \\u0627\\u0636\\u0627\\u0641\\u0647 (\\u06f1\\u06f0 \\u06af\\u06cc\\u06af\\u0627\\u0628\\u0627\\u06cc\\u062a)\",\"description\":\"\\u0647\\u0631 \\u0628\\u0633\\u062a\\u0647 \\u06f1\\u06f0 \\u06af\\u06cc\\u06af\\u0627\\u0628\\u0627\\u06cc\\u062a \\u0641\\u0636\\u0627\\u06cc \\u0641\\u0627\\u06cc\\u0644\",\"pricing_type\":\"toggle\",\"price_monthly\":100000,\"price_yearly\":1000000,\"max_qty\":1,\"unit_label\":\"\\u0628\\u0633\\u062a\\u0647\"}]', NULL, 1, 2, 1, 1, '2026-11-27 03:41:43', '2026-11-27 03:41:43', NULL),
(3, 3, 'تعمیرگاه', 'tamyrgah', 'ثبت اطلاعات خودرو و مشتری و اجرت', 800000, 8544000, 0, 1, '[]', '[{\"key\":\"extra-users\",\"title\":\"\\u06a9\\u0627\\u0631\\u0628\\u0631 \\u0627\\u0636\\u0627\\u0641\\u06cc\",\"description\":\"\\u0627\\u0641\\u0632\\u0648\\u062f\\u0646 \\u0647\\u0645\\u06a9\\u0627\\u0631 \\u062c\\u062f\\u06cc\\u062f \\u0628\\u0647 \\u0641\\u0636\\u0627\\u06cc \\u06a9\\u0627\\u0631\\u06cc\",\"pricing_type\":\"quantity\",\"price_monthly\":150000,\"price_yearly\":1500000,\"max_qty\":5,\"unit_label\":\"\\u0646\\u0641\\u0631\"}]', '{\"max_months\":12,\"step_pct\":1,\"max_discount_pct\":30}', 1, 1, 1, 1, '2026-11-27 05:12:45', '2026-11-27 05:12:45', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `panel_orders`
--

CREATE TABLE `panel_orders` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `workspace_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `panel_definition_id` bigint(20) UNSIGNED NOT NULL,
  `core_plan_id` bigint(20) UNSIGNED DEFAULT NULL,
  `billing_cycle` varchar(20) NOT NULL DEFAULT 'monthly',
  `months_count` smallint(5) UNSIGNED NOT NULL DEFAULT 1,
  `month_discount_pct` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `month_discount_amount` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `order_type` varchar(20) NOT NULL DEFAULT 'purchase',
  `base_amount` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `addons_amount` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `extra_users_count` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `effective_max_users` int(10) UNSIGNED DEFAULT NULL,
  `selected_addons` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`selected_addons`)),
  `discount_amount` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `vat_amount` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `total_amount` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `currency` varchar(10) NOT NULL DEFAULT 'IRT',
  `status` varchar(24) NOT NULL DEFAULT 'pending',
  `invoice_number` varchar(64) NOT NULL,
  `gateway` varchar(40) NOT NULL DEFAULT 'sandbox',
  `starts_at` timestamp NULL DEFAULT NULL,
  `ends_at` timestamp NULL DEFAULT NULL,
  `meta` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`meta`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `panel_orders`
--

INSERT INTO `panel_orders` (`id`, `workspace_id`, `user_id`, `panel_definition_id`, `core_plan_id`, `billing_cycle`, `months_count`, `month_discount_pct`, `month_discount_amount`, `order_type`, `base_amount`, `addons_amount`, `extra_users_count`, `effective_max_users`, `selected_addons`, `discount_amount`, `vat_amount`, `total_amount`, `currency`, `status`, `invoice_number`, `gateway`, `starts_at`, `ends_at`, `meta`, `created_at`, `updated_at`) VALUES
(1, 2, 4, 1, 1, 'monthly', 1, 0, 0, 'renew', 10000000, 0, 0, NULL, NULL, 0, 1000000, 11000000, 'toman', 'pending', 'INV-2026-6B091BE7-294', 'sandbox', '2026-11-27 02:27:59', '2026-12-27 02:27:59', '[]', '2026-11-27 02:27:59', '2026-11-27 02:27:59'),
(2, 2, 4, 1, 1, 'monthly', 1, 0, 0, 'renew', 10000000, 0, 0, NULL, NULL, 0, 1000000, 11000000, 'IRT', 'failed', 'INV-2026-6B0920BA-213', 'sandbox', '2026-11-27 02:48:34', '2026-12-27 02:48:34', '[]', '2026-11-27 02:48:34', '2026-11-27 02:48:40'),
(3, 2, 4, 1, 1, 'monthly', 1, 0, 0, 'renew', 10000000, 0, 0, 3, NULL, 0, 1000000, 11000000, 'IRT', 'paid', 'INV-2026-6B0920C4-607', 'sandbox', '2026-11-27 02:48:44', '2026-12-27 02:48:44', '[]', '2026-11-27 02:48:44', '2026-11-27 02:48:47'),
(4, 2, 4, 1, 1, 'monthly', 1, 0, 0, 'renew', 10000000, 0, 0, 3, NULL, 0, 1000000, 11000000, 'IRT', 'paid', 'INV-2026-6B0920D4-555', 'sandbox', '2026-12-27 02:48:44', '2027-01-27 02:48:44', '[]', '2026-11-27 02:49:00', '2026-11-27 02:49:04'),
(5, 2, 4, 1, 1, 'monthly', 1, 0, 0, 'renew', 1000000, 0, 0, 3, '[]', 0, 100000, 1100000, 'IRT', 'paid', 'INV-2026-6B092DB4-186', 'sandbox', '2027-01-27 02:48:44', '2027-02-27 02:48:44', '{\"plan_base_amount\":1000000,\"addons_amount\":0}', '2026-11-27 03:43:56', '2026-11-27 03:44:12'),
(6, 2, 4, 1, 1, 'yearly', 12, 11, 1320000, 'renew', 12000000, 0, 0, 1, '[]', 1320000, 1068000, 11748000, 'toman', 'paid', 'INV-2026-6B0958C9-799', 'sandbox', '2027-02-27 02:48:44', '2028-02-27 02:48:44', '{\"months_count\":12,\"month_discount_pct\":11,\"month_discount_amount\":1320000,\"promo_discount_amount\":0,\"plan_base_amount\":12000000,\"addons_amount\":0,\"base_users\":1,\"extra_users_count\":0,\"effective_max_users\":1,\"users_unlimited\":false}', '2026-11-27 06:47:45', '2026-11-27 06:47:51');

-- --------------------------------------------------------

--
-- Table structure for table `panel_transactions`
--

CREATE TABLE `panel_transactions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `workspace_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `gateway` varchar(40) NOT NULL DEFAULT 'sandbox',
  `authority` varchar(120) DEFAULT NULL,
  `ref_id` varchar(120) DEFAULT NULL,
  `amount` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `status` varchar(24) NOT NULL DEFAULT 'pending',
  `raw_response` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`raw_response`)),
  `paid_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `panel_transactions`
--

INSERT INTO `panel_transactions` (`id`, `order_id`, `workspace_id`, `user_id`, `gateway`, `authority`, `ref_id`, `amount`, `status`, `raw_response`, `paid_at`, `created_at`, `updated_at`) VALUES
(1, 1, 2, 4, 'sandbox', 'SBX-A2V9TJAAOY9DP6', NULL, 11000000, 'pending', '{\"driver\":\"sandbox\",\"amount\":11000000}', NULL, '2026-11-27 02:27:59', '2026-11-27 02:27:59'),
(2, 2, 2, 4, 'sandbox', 'SBX-3POKKZZG9SPF9W', NULL, 11000000, 'failed', '{\"Status\":\"NOK\"}', NULL, '2026-11-27 02:48:34', '2026-11-27 02:48:40'),
(3, 3, 2, 4, 'sandbox', 'SBX-DP8EVWLJZZECSM', 'REF-99417409', 11000000, 'verified', '{\"Status\":\"OK\",\"authority\":\"SBX-DP8EVWLJZZECSM\",\"amount\":11000000}', '2026-11-27 02:48:47', '2026-11-27 02:48:44', '2026-11-27 02:48:47'),
(4, 4, 2, 4, 'sandbox', 'SBX-EPMXZI2P2EZD0W', 'REF-18122481', 11000000, 'verified', '{\"Status\":\"OK\",\"authority\":\"SBX-EPMXZI2P2EZD0W\",\"amount\":11000000}', '2026-11-27 02:49:04', '2026-11-27 02:49:00', '2026-11-27 02:49:04'),
(5, 5, 2, 4, 'sandbox', 'SBX-XBCW1QGPJNFJVD', 'REF-41463123', 1100000, 'verified', '{\"Status\":\"OK\",\"authority\":\"SBX-XBCW1QGPJNFJVD\",\"amount\":1100000}', '2026-11-27 03:44:12', '2026-11-27 03:43:56', '2026-11-27 03:44:12'),
(6, 6, 2, 4, 'sandbox', 'SBX-XREYB3BY3IH34F', 'REF-71184297', 11748000, 'verified', '{\"Status\":\"OK\",\"authority\":\"SBX-XREYB3BY3IH34F\",\"amount\":11748000}', '2026-11-27 06:47:50', '2026-11-27 06:47:45', '2026-11-27 06:47:50');

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payment_gateways`
--

CREATE TABLE `payment_gateways` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `driver` varchar(40) NOT NULL,
  `title` varchar(120) NOT NULL,
  `merchant_id` varchar(255) DEFAULT NULL,
  `terminal_id` varchar(255) DEFAULT NULL,
  `username` varchar(255) DEFAULT NULL,
  `api_key` text DEFAULT NULL,
  `supports_terminal` tinyint(1) NOT NULL DEFAULT 0,
  `supports_username` tinyint(1) NOT NULL DEFAULT 0,
  `supports_api_key` tinyint(1) NOT NULL DEFAULT 1,
  `is_sandbox` tinyint(1) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 0,
  `is_default` tinyint(1) NOT NULL DEFAULT 0,
  `sort_order` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `payment_gateways`
--

INSERT INTO `payment_gateways` (`id`, `driver`, `title`, `merchant_id`, `terminal_id`, `username`, `api_key`, `supports_terminal`, `supports_username`, `supports_api_key`, `is_sandbox`, `is_active`, `is_default`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 'sandbox', 'شبیه‌ساز تست داخلی (Sandbox محلی)', 'SANDBOX-LOCAL', NULL, NULL, NULL, 0, 0, 0, 1, 1, 1, 1, '2026-11-27 02:47:36', '2026-11-27 02:47:36'),
(2, 'zarinpal', 'زرین‌پال (Zarinpal)', '', NULL, NULL, NULL, 0, 0, 0, 1, 0, 0, 2, '2026-11-27 02:47:36', '2026-11-27 02:47:36'),
(3, 'sadad', 'درگاه پرداخت بانک ملی (سداد)', '', NULL, NULL, NULL, 1, 0, 1, 0, 0, 0, 3, '2026-11-27 02:47:36', '2026-11-27 02:47:36'),
(4, 'behpardakht', 'به‌پرداخت ملت (Behpardakht)', '', NULL, NULL, NULL, 1, 1, 1, 0, 0, 0, 4, '2026-11-27 02:47:36', '2026-11-27 02:47:36'),
(5, 'sep', 'پرداخت الکترونیک سامان (SEP)', '', NULL, NULL, NULL, 1, 0, 0, 0, 0, 0, 5, '2026-11-27 02:47:36', '2026-11-27 02:47:36'),
(6, 'idpay', 'آیدی‌پی (IDPay)', '', NULL, NULL, NULL, 0, 0, 1, 1, 0, 0, 6, '2026-11-27 02:47:36', '2026-11-27 02:47:36'),
(7, 'zibal', 'زیبال (Zibal)', '', NULL, NULL, NULL, 0, 0, 0, 0, 0, 0, 7, '2026-11-27 02:47:36', '2026-11-27 02:47:36'),
(8, 'nextpay', 'نکست‌پی (NextPay)', '', NULL, NULL, NULL, 0, 0, 1, 0, 0, 0, 8, '2026-11-27 02:47:36', '2026-11-27 02:47:36'),
(9, 'payping', 'پی‌پینگ (PayPing)', '', NULL, NULL, NULL, 0, 0, 1, 0, 0, 0, 9, '2026-11-27 02:47:36', '2026-11-27 02:47:36'),
(10, 'parsian', 'تجارت الکترونیک پارسیان (PEC)', '', NULL, NULL, NULL, 0, 0, 1, 0, 0, 0, 10, '2026-11-27 02:47:36', '2026-11-27 02:47:36'),
(11, 'pasargad', 'پرداخت الکترونیک پاسارگاد (PEP)', '', NULL, NULL, NULL, 1, 0, 1, 0, 0, 0, 11, '2026-11-27 02:47:36', '2026-11-27 02:47:36');

-- --------------------------------------------------------

--
-- Table structure for table `platform_settings`
--

CREATE TABLE `platform_settings` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `scope` varchar(32) NOT NULL DEFAULT 'platform',
  `scope_id` bigint(20) UNSIGNED DEFAULT NULL,
  `group_name` varchar(64) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` longtext DEFAULT NULL,
  `setting_type` varchar(24) NOT NULL DEFAULT 'string',
  `is_encrypted` tinyint(1) NOT NULL DEFAULT 0,
  `description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `platform_settings`
--

INSERT INTO `platform_settings` (`id`, `scope`, `scope_id`, `group_name`, `setting_key`, `setting_value`, `setting_type`, `is_encrypted`, `description`, `created_at`, `updated_at`) VALUES
(1, 'platform', NULL, 'general', 'site_name', 'پلتفرم جامع SaaS', 'string', 0, NULL, '2026-11-23 02:30:45', '2026-11-23 02:30:45'),
(2, 'platform', NULL, 'general', 'brand_name', 'صفر و یک', 'string', 0, NULL, '2026-11-23 02:30:45', '2026-11-28 02:01:25'),
(3, 'platform', NULL, 'general', 'default_locale', 'fa', 'string', 0, NULL, '2026-11-23 02:30:46', '2026-11-23 02:30:46'),
(4, 'platform', NULL, 'general', 'calendar_type', 'jalali', 'string', 0, NULL, '2026-11-23 02:30:46', '2026-11-23 02:30:46'),
(5, 'platform', NULL, 'general', 'timezone', 'Asia/Tehran', 'string', 0, NULL, '2026-11-23 02:30:46', '2026-11-23 02:30:46'),
(6, 'platform', NULL, 'general', 'primary_color', '#4f46e5', 'string', 0, NULL, '2026-11-23 02:30:46', '2026-11-23 02:30:46'),
(7, 'platform', NULL, 'general', 'support_email', 'lara624mm@example.com', 'string', 0, NULL, '2026-11-23 02:30:46', '2026-11-25 01:24:28'),
(8, 'platform', NULL, 'auth', 'public_registration', '1', 'boolean', 0, NULL, '2026-11-23 02:30:46', '2026-11-24 12:38:48'),
(9, 'platform', NULL, 'auth', 'login_method', 'mobile_otp', 'string', 0, NULL, '2026-11-23 02:30:46', '2026-11-23 02:44:36'),
(10, 'platform', NULL, 'auth', 'verification_method', 'mobile', 'string', 0, NULL, '2026-11-23 02:30:46', '2026-11-23 02:30:46'),
(11, 'platform', NULL, 'auth', 'captcha_enabled', '1', 'boolean', 0, NULL, '2026-11-23 02:30:46', '2026-11-23 02:30:46'),
(12, 'platform', NULL, 'auth', 'otp_ttl_seconds', '120.00', 'decimal', 0, NULL, '2026-11-23 02:30:46', '2026-11-24 12:38:48'),
(13, 'platform', NULL, 'security', 'force_2fa', '1', 'boolean', 0, NULL, '2026-11-23 02:30:46', '2026-11-23 02:30:46'),
(14, 'platform', NULL, 'security', 'password_min_length', '10', 'integer', 0, NULL, '2026-11-23 02:30:46', '2026-11-23 02:30:46'),
(15, 'platform', NULL, 'security', 'max_login_attempts', '5', 'integer', 0, NULL, '2026-11-23 02:30:46', '2026-11-23 02:30:46'),
(16, 'platform', NULL, 'security', 'lockout_minutes', '15', 'integer', 0, NULL, '2026-11-23 02:30:46', '2026-11-23 02:30:46'),
(17, 'platform', NULL, 'security', 'session_lifetime', '120', 'integer', 0, NULL, '2026-11-23 02:30:46', '2026-11-23 02:30:46'),
(18, 'platform', NULL, 'billing', 'gateway_merchant_id', 'eyJpdiI6InpjeHkxZllwY3RnV1hRSkdSM1NzZ2c9PSIsInZhbHVlIjoiYnFrYWgvL0tacFRjUUhkRGY4eTJ3QT09IiwibWFjIjoiNWU4YzA4ODQ2OWRiMzQ4ZTAwMGZkNDg4NmFhODM2NjVjZGJhYjlhOTliOTcwMzVmNzIwNzU2MTVlYjRlZGE3YyIsInRhZyI6IiJ9', 'string', 1, NULL, '2026-11-23 02:30:46', '2026-11-23 02:30:46'),
(19, 'platform', NULL, 'billing', 'gateway_sandbox', '1', 'boolean', 0, NULL, '2026-11-23 02:30:46', '2026-11-23 02:30:46'),
(20, 'platform', NULL, 'billing', 'currency', 'IRT', 'string', 0, NULL, '2026-11-23 02:30:46', '2026-11-23 02:30:46'),
(21, 'platform', NULL, 'billing', 'vat_rate', '10', 'decimal', 0, NULL, '2026-11-23 02:30:46', '2026-11-23 02:30:46'),
(22, 'platform', NULL, 'billing', 'tax_mode', 'exclusive', 'string', 0, NULL, '2026-11-23 02:30:46', '2026-11-23 02:30:46'),
(23, 'platform', NULL, 'billing', 'tax_basis', 'after_discount', 'string', 0, NULL, '2026-11-23 02:30:47', '2026-11-23 02:30:47'),
(24, 'platform', NULL, 'billing', 'invoice_prefix', 'INV-2026-', 'string', 0, NULL, '2026-11-23 02:30:47', '2026-11-23 02:30:47'),
(25, 'platform', NULL, 'discount', 'enabled', '1', 'boolean', 0, NULL, '2026-11-23 02:30:47', '2026-11-23 02:30:47'),
(26, 'platform', NULL, 'discount', 'promo_code', 'WELCOME10', 'string', 0, NULL, '2026-11-23 02:30:47', '2026-11-23 02:30:47'),
(27, 'platform', NULL, 'discount', 'discount_type', 'percentage', 'string', 0, NULL, '2026-11-23 02:30:47', '2026-11-23 02:30:47'),
(28, 'platform', NULL, 'discount', 'discount_value', '10', 'decimal', 0, NULL, '2026-11-23 02:30:47', '2026-11-23 02:30:47'),
(29, 'platform', NULL, 'discount', 'min_order_amount', '500000', 'integer', 0, NULL, '2026-11-23 02:30:47', '2026-11-23 02:30:47'),
(30, 'platform', NULL, 'discount', 'max_discount_amount', '200000', 'integer', 0, NULL, '2026-11-23 02:30:47', '2026-11-23 02:30:47'),
(31, 'platform', NULL, 'discount', 'stackable', '0', 'boolean', 0, NULL, '2026-11-23 02:30:47', '2026-11-23 02:30:47'),
(32, 'platform', NULL, 'general', 'support_phone', '09031792724', 'string', 0, NULL, '2026-11-23 02:44:36', '2026-11-25 01:24:28'),
(33, 'platform', NULL, 'general', 'default_meta', 'پلتفرم ابری مدیریت کسب‌وکار624', 'string', 0, NULL, '2026-11-23 02:44:36', '2026-11-25 01:24:28'),
(34, 'platform', NULL, 'auth', 'otp_max_attempts', '5.00', 'decimal', 0, NULL, '2026-11-23 02:44:36', '2026-11-24 12:38:48'),
(35, 'platform', NULL, 'auth', 'accept_terms', '1', 'boolean', 0, NULL, '2026-11-23 02:44:36', '2026-11-23 02:44:36'),
(36, 'platform', NULL, 'security', 'password_min', '10', 'integer', 0, NULL, '2026-11-23 02:44:36', '2026-11-23 02:44:36'),
(37, 'platform', NULL, 'security', 'admin_ip_allowlist', '', 'string', 0, NULL, '2026-11-23 02:44:36', '2026-11-23 02:44:36'),
(38, 'platform', NULL, 'tenant', 'trial_days', '14', 'integer', 0, NULL, '2026-11-23 02:44:36', '2026-11-23 02:44:36'),
(39, 'platform', NULL, 'tenant', 'grace_period_days', '7', 'integer', 0, NULL, '2026-11-23 02:44:37', '2026-11-23 02:44:37'),
(40, 'platform', NULL, 'tenant', 'readonly_on_expire', '1', 'boolean', 0, NULL, '2026-11-23 02:44:37', '2026-11-23 02:44:37'),
(41, 'platform', NULL, 'tenant', 'data_retention_days', '90', 'integer', 0, NULL, '2026-11-23 02:44:37', '2026-11-23 02:44:37'),
(42, 'platform', NULL, 'tenant', 'default_max_users', '5', 'integer', 0, NULL, '2026-11-23 02:44:37', '2026-11-23 02:44:37'),
(43, 'platform', NULL, 'tenant', 'default_max_sites', '3', 'integer', 0, NULL, '2026-11-23 02:44:37', '2026-11-23 02:44:37'),
(44, 'platform', NULL, 'tenant', 'auto_renew', '0', 'boolean', 0, NULL, '2026-11-23 02:44:37', '2026-11-23 02:44:37'),
(45, 'platform', NULL, 'maintenance', 'maintenance_mode', '0', 'boolean', 0, NULL, '2026-11-24 12:26:24', '2026-11-24 12:26:24'),
(46, 'platform', NULL, 'maintenance', 'backup_schedule', 'weekly', 'string', 0, NULL, '2026-11-24 12:26:26', '2026-11-24 12:26:26'),
(47, 'platform', NULL, 'maintenance', 'backup_retention_days', '14', 'decimal', 0, NULL, '2026-11-24 12:26:26', '2026-11-24 12:26:26'),
(48, 'platform', NULL, 'maintenance', 'queue_driver', 'database', 'string', 0, NULL, '2026-11-24 12:26:26', '2026-11-24 12:26:26'),
(49, 'platform', NULL, 'maintenance', 'job_max_tries', '3', 'decimal', 0, NULL, '2026-11-24 12:26:26', '2026-11-24 12:26:26'),
(50, 'platform', NULL, 'maintenance', 'error_tracking', '1', 'boolean', 0, NULL, '2026-11-24 12:26:26', '2026-11-24 12:26:26'),
(51, 'platform', NULL, 'maintenance', 'alert_email', 'ops@example.com', 'string', 0, NULL, '2026-11-24 12:26:26', '2026-11-24 12:26:26'),
(52, 'platform', NULL, 'auth', 'login_site_title', 'پلتفرم جامع SaaS املاک', 'string', 0, NULL, '2026-11-28 09:17:51', '2026-11-28 09:20:46'),
(53, 'platform', NULL, 'auth', 'login_logo_url', '', 'string', 0, NULL, '2026-11-28 09:17:51', '2026-11-28 09:17:51'),
(54, 'platform', NULL, 'auth', 'login_show_left_panel', '0', 'boolean', 0, NULL, '2026-11-28 09:17:51', '2026-11-28 09:33:50'),
(55, 'platform', NULL, 'auth', 'login_left_image_url', '', 'string', 0, NULL, '2026-11-28 09:17:51', '2026-11-28 09:17:51'),
(56, 'platform', NULL, 'auth', 'login_right_visual', 'shield_badge', 'string', 0, NULL, '2026-11-28 09:17:51', '2026-11-28 09:17:51'),
(57, 'platform', NULL, 'auth', 'login_right_image_url', '', 'string', 0, NULL, '2026-11-28 09:17:51', '2026-11-28 09:17:51'),
(58, 'platform', NULL, 'auth', 'login_color_theme', 'emerald', 'string', 0, NULL, '2026-11-28 09:17:51', '2026-11-28 09:33:50'),
(59, 'platform', NULL, 'auth', 'login_show_terms', '1', 'boolean', 0, NULL, '2026-11-28 09:17:51', '2026-11-28 09:17:51'),
(60, 'platform', NULL, 'auth', 'login_terms_title', 'ورود شما به معنای پذیرش شرایط فروشگاه و قوانین حریم‌خصوصی است', 'string', 0, NULL, '2026-11-28 09:17:51', '2026-11-28 09:33:50'),
(61, 'platform', NULL, 'auth', 'login_terms_text', '۱. ورود به حساب کاربری و ثبت سفارش به منزله مطالعه و پذیرش کامل قوانین و شرایط فعلی فروشگاه است.\r\n۲. حفظ محرمانگی رمز عبور، کد پیامکی (OTP) و اطلاعات حساب کاربری بر عهده کاربر است.\r\n۳. کلیه خدمات، اشتراک‌ها و سفارش‌های ثبت‌شده مطابق تعرفه و مشخصات درج‌شده در پنل ارائه می‌شوند.\r\n۴. در صورت بروز هرگونه خطا یا نیاز به پشتیبانی، تیم پاسخگویی از طریق صفحه ارتباط با ما در دسترس است.', 'string', 0, NULL, '2026-11-28 09:17:52', '2026-11-28 09:17:52');

-- --------------------------------------------------------

--
-- Table structure for table `ps_discount_campaigns`
--

CREATE TABLE `ps_discount_campaigns` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(160) NOT NULL,
  `code` varchar(64) NOT NULL,
  `type` varchar(16) NOT NULL DEFAULT 'percent',
  `value` bigint(20) UNSIGNED NOT NULL,
  `max_discount_minor` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `validity_mode` varchar(24) NOT NULL DEFAULT 'absolute',
  `starts_at` timestamp NULL DEFAULT NULL,
  `ends_at` timestamp NULL DEFAULT NULL,
  `relative_days` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `min_purchase_minor` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `total_usage_limit` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `used_count` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `per_user_limit` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `first_purchase_only` tinyint(1) NOT NULL DEFAULT 0,
  `renewal_allowed` tinyint(1) NOT NULL DEFAULT 1,
  `stackable` tinyint(1) NOT NULL DEFAULT 0,
  `eligible_plan_codes` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`eligible_plan_codes`)),
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ps_plans`
--

CREATE TABLE `ps_plans` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `core_plan_id` bigint(20) UNSIGNED DEFAULT NULL,
  `code` varchar(64) NOT NULL,
  `name` varchar(120) NOT NULL,
  `monthly_price_minor` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `annual_price_minor` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `trial_days` smallint(5) UNSIGNED NOT NULL DEFAULT 14,
  `grace_days` smallint(5) UNSIGNED NOT NULL DEFAULT 3,
  `max_users` int(10) UNSIGNED NOT NULL DEFAULT 5,
  `max_sites` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `max_domains` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `storage_quota_mb` int(10) UNSIGNED NOT NULL DEFAULT 1024,
  `modules` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`modules`)),
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ps_plans`
--

INSERT INTO `ps_plans` (`id`, `core_plan_id`, `code`, `name`, `monthly_price_minor`, `annual_price_minor`, `trial_days`, `grace_days`, `max_users`, `max_sites`, `max_domains`, `storage_quota_mb`, `modules`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 1, 'pro', 'املاک بهرام', 1000000, 10680000, 14, 7, 0, 5, 5, 10240, '[\"core\",\"profile\",\"panels\",\"platform-settings\"]', 1, '2026-11-27 00:42:05', '2026-11-27 07:04:28'),
(2, 2, 'pro1', 'سرویس خودرو', 50000, 50000000, 14, 7, 1, 5, 5, 10240, '[\"core\",\"profile\",\"panels\",\"platform-settings\"]', 1, '2026-11-27 03:41:43', '2026-11-27 03:41:43'),
(3, 3, 'tamyrgah', 'تعمیرگاه', 800000, 8544000, 14, 7, 1, 5, 5, 10240, '[\"core\",\"profile\",\"panels\",\"platform-settings\"]', 1, '2026-11-27 05:12:45', '2026-11-27 05:12:45');

-- --------------------------------------------------------

--
-- Table structure for table `registration_field_policies`
--

CREATE TABLE `registration_field_policies` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `field_key` varchar(64) NOT NULL,
  `field_label` varchar(120) NOT NULL,
  `state` varchar(24) NOT NULL DEFAULT 'optional',
  `sort_order` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `registration_field_policies`
--

INSERT INTO `registration_field_policies` (`id`, `field_key`, `field_label`, `state`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 'mobile', 'موبایل', 'required', 1, '2026-11-23 02:30:47', '2026-11-23 02:30:47'),
(2, 'email', 'ایمیل', 'hidden', 2, '2026-11-23 02:30:47', '2026-11-28 10:17:49'),
(3, 'first_name', 'نام', 'hidden', 3, '2026-11-23 02:30:47', '2026-11-28 10:17:49'),
(4, 'last_name', 'نام خانوادگی', 'hidden', 4, '2026-11-23 02:30:47', '2026-11-28 10:17:49'),
(5, 'username', 'نام کاربری', 'hidden', 5, '2026-11-23 02:30:47', '2026-11-28 10:17:49'),
(6, 'password', 'رمز عبور', 'hidden', 6, '2026-11-23 02:30:47', '2026-11-28 10:17:49'),
(7, 'password_confirmation', 'تکرار رمز عبور', 'hidden', 7, '2026-11-23 02:30:47', '2026-11-28 10:17:49'),
(8, 'company_name', 'نام شرکت', 'hidden', 8, '2026-11-23 02:30:47', '2026-11-28 10:17:49'),
(9, 'national_code', 'شناسه ملی / کد ملی', 'hidden', 9, '2026-11-23 02:30:47', '2026-11-28 10:17:49'),
(10, 'address', 'آدرس', 'hidden', 10, '2026-11-23 02:30:47', '2026-11-23 02:30:47'),
(11, 'phone', 'تلفن ثابت', 'hidden', 11, '2026-11-23 02:30:47', '2026-11-23 02:30:47');

-- --------------------------------------------------------

--
-- Table structure for table `sessions`
--

CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sessions`
--

INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES
('77epGRjB3jfDRadj7A9jvx7VERGRCyjZqOth15Ak', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'YTo1OntzOjY6Il90b2tlbiI7czo0MDoiZDlST0h1RmFNZlpLeXBEZXV1ZUFJMVZkaDYwV0dFS3o0Y1Z1cDZmdCI7czo2OiJfZmxhc2giO2E6Mjp7czozOiJuZXciO2E6MDp7fXM6Mzoib2xkIjthOjA6e319czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mjk6Imh0dHA6Ly9sb2NhbGhvc3Q6ODAwMC9jb250ZXh0IjtzOjU6InJvdXRlIjtzOjE4OiJzYXplaC5jb250ZXh0LnBpY2siO31zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aToxO3M6MTc6InBhc3N3b3JkX2hhc2hfd2ViIjtzOjY0OiI2MDFkYWM0NzZhYmY1OTNhMWE0NzM1NDdjODJkNDFiY2MyZGM0ODg3ZmNhNmY2NzRjOTI4ODkxY2JkNTdkYTgxIjt9', 1795869288),
('8tbdFGBusroRXolFmT9Zoml1Wjl0iaWy0SKGDChK', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'YTo1OntzOjY6Il90b2tlbiI7czo0MDoia0JiZGJHR1ROMmloUUVUenRHZXV2b3gwdmtabm9jcVEyUlVhY0t3RSI7czo2OiJfZmxhc2giO2E6Mjp7czozOiJuZXciO2E6MDp7fXM6Mzoib2xkIjthOjA6e319czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mjk6Imh0dHA6Ly9sb2NhbGhvc3Q6ODAwMC9jb250ZXh0IjtzOjU6InJvdXRlIjtzOjE4OiJzYXplaC5jb250ZXh0LnBpY2siO31zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aToxO3M6MTc6InBhc3N3b3JkX2hhc2hfd2ViIjtzOjY0OiI2MDFkYWM0NzZhYmY1OTNhMWE0NzM1NDdjODJkNDFiY2MyZGM0ODg3ZmNhNmY2NzRjOTI4ODkxY2JkNTdkYTgxIjt9', 1795870881),
('cUfMEyf08B9u6eSSVYOj2uaBNE6dAHRlV1IyXAvu', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'YTo2OntzOjY6Il90b2tlbiI7czo0MDoiSXNXQzg3M21hNTNtMXEycGlPVWNveEdIMXRKdnBReFNSN3prZHoxQiI7czo2OiJfZmxhc2giO2E6Mjp7czozOiJuZXciO2E6MDp7fXM6Mzoib2xkIjthOjA6e319czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mjc6Imh0dHA6Ly9sb2NhbGhvc3Q6ODAwMC9sb2dpbiI7czo1OiJyb3V0ZSI7czoxMToic2F6ZWgubG9naW4iO31zOjE4OiJzYXplaF9yZWdpc3Rlcl9vdHAiO2E6NDp7czo2OiJtb2JpbGUiO3M6MTE6IjA5MDMxNzkyNzI0IjtzOjk6ImNvZGVfaGFzaCI7czo2MDoiJDJ5JDEyJGxqOVFNRXdwSHlwcXZwL1hKZEozOHVlc2p6WU5VMjdrN0FiWnpSdWJJVFFkVTRyQk12ejAyIjtzOjg6ImF0dGVtcHRzIjtpOjA7czoxMDoiZXhwaXJlc19hdCI7aToxNzk1ODc1MDMxO31zOjI0OiJzYXplaF9sb2dpbl9jYXB0Y2hhX2hhc2giO3M6NjA6IiQyeSQxMiR3R21yUzJJMGpqOW9walh6LnlCc0pPMS9EWjE2NDU5LnlWaTV5WTBsZlphSFN2OUNoamkzZSI7czoyMjoic2F6ZWhfbG9naW5fY2FwdGNoYV9hdCI7aToxNzk1ODc2NDM3O30=', 1795876437),
('FosB4h2FOwgqbpQg38lwovrhiL7vK4dAaO72dr9h', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'YTo1OntzOjY6Il90b2tlbiI7czo0MDoiT2ZYVEJRMExYbXh3aW5OZmgyVk1nYk9GTlRYRk9xWVhXckxMTTdIOCI7czo2OiJfZmxhc2giO2E6Mjp7czozOiJuZXciO2E6MDp7fXM6Mzoib2xkIjthOjA6e319czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mjk6Imh0dHA6Ly9sb2NhbGhvc3Q6ODAwMC9jb250ZXh0IjtzOjU6InJvdXRlIjtzOjE4OiJzYXplaC5jb250ZXh0LnBpY2siO31zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aToxO3M6MTc6InBhc3N3b3JkX2hhc2hfd2ViIjtzOjY0OiI2MDFkYWM0NzZhYmY1OTNhMWE0NzM1NDdjODJkNDFiY2MyZGM0ODg3ZmNhNmY2NzRjOTI4ODkxY2JkNTdkYTgxIjt9', 1795873566),
('i3yTBrYkOdhVeMPIQgSEarsqak8j1l8JdhQ5QOUY', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'YTo1OntzOjY6Il90b2tlbiI7czo0MDoiczZVbU9kWGhldVVNZ0luRko0blRDbnp6WTdOb1JTejdWa3Y3RFA0ciI7czo2OiJfZmxhc2giO2E6Mjp7czozOiJuZXciO2E6MDp7fXM6Mzoib2xkIjthOjA6e319czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mjk6Imh0dHA6Ly9sb2NhbGhvc3Q6ODAwMC9jb250ZXh0IjtzOjU6InJvdXRlIjtzOjE4OiJzYXplaC5jb250ZXh0LnBpY2siO31zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aToxO3M6MTc6InBhc3N3b3JkX2hhc2hfd2ViIjtzOjY0OiI2MDFkYWM0NzZhYmY1OTNhMWE0NzM1NDdjODJkNDFiY2MyZGM0ODg3ZmNhNmY2NzRjOTI4ODkxY2JkNTdkYTgxIjt9', 1795870196),
('MpV2IdaaZPQvN9hY5zxW384IiM5PhGOUUtukaLX1', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'YTo1OntzOjY6Il90b2tlbiI7czo0MDoiQ2F4Z3JoTWVBSzdMUnUyMlJZMVd4YmczQ2tkazJEcDlXeFR3bGlEcCI7czo2OiJfZmxhc2giO2E6Mjp7czozOiJuZXciO2E6MDp7fXM6Mzoib2xkIjthOjA6e319czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mjk6Imh0dHA6Ly9sb2NhbGhvc3Q6ODAwMC9jb250ZXh0IjtzOjU6InJvdXRlIjtzOjE4OiJzYXplaC5jb250ZXh0LnBpY2siO31zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aToxO3M6MTc6InBhc3N3b3JkX2hhc2hfd2ViIjtzOjY0OiI2MDFkYWM0NzZhYmY1OTNhMWE0NzM1NDdjODJkNDFiY2MyZGM0ODg3ZmNhNmY2NzRjOTI4ODkxY2JkNTdkYTgxIjt9', 1795871200),
('n4fTnYqS99ALVhUDdKOfx0OZVPwAlRnfJDIiHQk9', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'YTo2OntzOjY6Il90b2tlbiI7czo0MDoiTnpEYVBOeE5BSEdtdkdINzhmR3E0d2c5bm01a3ZRQ29Qc3dhcnhNYyI7czo2OiJfZmxhc2giO2E6Mjp7czozOiJuZXciO2E6MDp7fXM6Mzoib2xkIjthOjA6e319czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mjk6Imh0dHA6Ly9sb2NhbGhvc3Q6ODAwMC9jb250ZXh0IjtzOjU6InJvdXRlIjtzOjE4OiJzYXplaC5jb250ZXh0LnBpY2siO31zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aToxO3M6MTc6InBhc3N3b3JkX2hhc2hfd2ViIjtzOjY0OiI2MDFkYWM0NzZhYmY1OTNhMWE0NzM1NDdjODJkNDFiY2MyZGM0ODg3ZmNhNmY2NzRjOTI4ODkxY2JkNTdkYTgxIjtzOjU6InNhemVoIjthOjE6e3M6NzoiY29udGV4dCI7czo4OiJwbGF0Zm9ybSI7fX0=', 1795869754),
('XwcZDXZM7EvxQiDpNCM6UbPlq8IMNYAOhfbJaUrH', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'YTo1OntzOjY6Il90b2tlbiI7czo0MDoiYTRuM0ZwY2VBQ29kdGR1MkVjU0NMM3lrNVV6SGl3YVY4NVJvcFBVTiI7czo2OiJfZmxhc2giO2E6Mjp7czozOiJuZXciO2E6MDp7fXM6Mzoib2xkIjthOjA6e319czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mjk6Imh0dHA6Ly9sb2NhbGhvc3Q6ODAwMC9jb250ZXh0IjtzOjU6InJvdXRlIjtzOjE4OiJzYXplaC5jb250ZXh0LnBpY2siO31zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aToxO3M6MTc6InBhc3N3b3JkX2hhc2hfd2ViIjtzOjY0OiI2MDFkYWM0NzZhYmY1OTNhMWE0NzM1NDdjODJkNDFiY2MyZGM0ODg3ZmNhNmY2NzRjOTI4ODkxY2JkNTdkYTgxIjt9', 1795873743);

-- --------------------------------------------------------

--
-- Table structure for table `setting_audit_logs`
--

CREATE TABLE `setting_audit_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `actor_id` bigint(20) UNSIGNED DEFAULT NULL,
  `actor_role` varchar(64) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `scope` varchar(32) NOT NULL DEFAULT 'platform',
  `group_name` varchar(64) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `old_value_masked` varchar(255) DEFAULT NULL,
  `new_value_masked` varchar(255) DEFAULT NULL,
  `reason` varchar(500) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `setting_audit_logs`
--

INSERT INTO `setting_audit_logs` (`id`, `actor_id`, `actor_role`, `ip_address`, `scope`, `group_name`, `setting_key`, `old_value_masked`, `new_value_masked`, `reason`, `created_at`, `updated_at`) VALUES
(1, NULL, 'super_admin', NULL, 'platform', 'general', 'site_name', 'null', 'پلتفرم جامع SaaS', 'مقداردهی اولیه با PlatformConfigSeeder', '2026-11-23 02:30:45', '2026-11-23 02:30:45'),
(2, NULL, 'super_admin', NULL, 'platform', 'general', 'brand_name', 'null', 'ابرپردازش نوین', 'مقداردهی اولیه با PlatformConfigSeeder', '2026-11-23 02:30:46', '2026-11-23 02:30:46'),
(3, NULL, 'super_admin', NULL, 'platform', 'general', 'default_locale', 'null', 'fa', 'مقداردهی اولیه با PlatformConfigSeeder', '2026-11-23 02:30:46', '2026-11-23 02:30:46'),
(4, NULL, 'super_admin', NULL, 'platform', 'general', 'calendar_type', 'null', 'jalali', 'مقداردهی اولیه با PlatformConfigSeeder', '2026-11-23 02:30:46', '2026-11-23 02:30:46'),
(5, NULL, 'super_admin', NULL, 'platform', 'general', 'timezone', 'null', 'Asia/Tehran', 'مقداردهی اولیه با PlatformConfigSeeder', '2026-11-23 02:30:46', '2026-11-23 02:30:46'),
(6, NULL, 'super_admin', NULL, 'platform', 'general', 'primary_color', 'null', '#4f46e5', 'مقداردهی اولیه با PlatformConfigSeeder', '2026-11-23 02:30:46', '2026-11-23 02:30:46'),
(7, NULL, 'super_admin', NULL, 'platform', 'general', 'support_email', 'null', 'info@example.com', 'مقداردهی اولیه با PlatformConfigSeeder', '2026-11-23 02:30:46', '2026-11-23 02:30:46'),
(8, NULL, 'super_admin', NULL, 'platform', 'auth', 'public_registration', 'null', '1', 'مقداردهی اولیه با PlatformConfigSeeder', '2026-11-23 02:30:46', '2026-11-23 02:30:46'),
(9, NULL, 'super_admin', NULL, 'platform', 'auth', 'login_method', 'null', 'mobile_password', 'مقداردهی اولیه با PlatformConfigSeeder', '2026-11-23 02:30:46', '2026-11-23 02:30:46'),
(10, NULL, 'super_admin', NULL, 'platform', 'auth', 'verification_method', 'null', 'mobile', 'مقداردهی اولیه با PlatformConfigSeeder', '2026-11-23 02:30:46', '2026-11-23 02:30:46'),
(11, NULL, 'super_admin', NULL, 'platform', 'auth', 'captcha_enabled', 'null', '1', 'مقداردهی اولیه با PlatformConfigSeeder', '2026-11-23 02:30:46', '2026-11-23 02:30:46'),
(12, NULL, 'super_admin', NULL, 'platform', 'auth', 'otp_ttl_seconds', 'null', '120', 'مقداردهی اولیه با PlatformConfigSeeder', '2026-11-23 02:30:46', '2026-11-23 02:30:46'),
(13, NULL, 'super_admin', NULL, 'platform', 'security', 'force_2fa', 'null', '1', 'مقداردهی اولیه با PlatformConfigSeeder', '2026-11-23 02:30:46', '2026-11-23 02:30:46'),
(14, NULL, 'super_admin', NULL, 'platform', 'security', 'password_min_length', 'null', '10', 'مقداردهی اولیه با PlatformConfigSeeder', '2026-11-23 02:30:46', '2026-11-23 02:30:46'),
(15, NULL, 'super_admin', NULL, 'platform', 'security', 'max_login_attempts', 'null', '5', 'مقداردهی اولیه با PlatformConfigSeeder', '2026-11-23 02:30:46', '2026-11-23 02:30:46'),
(16, NULL, 'super_admin', NULL, 'platform', 'security', 'lockout_minutes', 'null', '15', 'مقداردهی اولیه با PlatformConfigSeeder', '2026-11-23 02:30:46', '2026-11-23 02:30:46'),
(17, NULL, 'super_admin', NULL, 'platform', 'security', 'session_lifetime', 'null', '120', 'مقداردهی اولیه با PlatformConfigSeeder', '2026-11-23 02:30:46', '2026-11-23 02:30:46'),
(18, NULL, 'super_admin', NULL, 'platform', 'billing', 'gateway_merchant_id', 'null', '********', 'مقداردهی اولیه با PlatformConfigSeeder', '2026-11-23 02:30:46', '2026-11-23 02:30:46'),
(19, NULL, 'super_admin', NULL, 'platform', 'billing', 'gateway_sandbox', 'null', '1', 'مقداردهی اولیه با PlatformConfigSeeder', '2026-11-23 02:30:46', '2026-11-23 02:30:46'),
(20, NULL, 'super_admin', NULL, 'platform', 'billing', 'currency', 'null', 'IRT', 'مقداردهی اولیه با PlatformConfigSeeder', '2026-11-23 02:30:46', '2026-11-23 02:30:46'),
(21, NULL, 'super_admin', NULL, 'platform', 'billing', 'vat_rate', 'null', '10', 'مقداردهی اولیه با PlatformConfigSeeder', '2026-11-23 02:30:46', '2026-11-23 02:30:46'),
(22, NULL, 'super_admin', NULL, 'platform', 'billing', 'tax_mode', 'null', 'exclusive', 'مقداردهی اولیه با PlatformConfigSeeder', '2026-11-23 02:30:46', '2026-11-23 02:30:46'),
(23, NULL, 'super_admin', NULL, 'platform', 'billing', 'tax_basis', 'null', 'after_discount', 'مقداردهی اولیه با PlatformConfigSeeder', '2026-11-23 02:30:47', '2026-11-23 02:30:47'),
(24, NULL, 'super_admin', NULL, 'platform', 'billing', 'invoice_prefix', 'null', 'INV-2026-', 'مقداردهی اولیه با PlatformConfigSeeder', '2026-11-23 02:30:47', '2026-11-23 02:30:47'),
(25, NULL, 'super_admin', NULL, 'platform', 'discount', 'enabled', 'null', '1', 'مقداردهی اولیه با PlatformConfigSeeder', '2026-11-23 02:30:47', '2026-11-23 02:30:47'),
(26, NULL, 'super_admin', NULL, 'platform', 'discount', 'promo_code', 'null', 'WELCOME10', 'مقداردهی اولیه با PlatformConfigSeeder', '2026-11-23 02:30:47', '2026-11-23 02:30:47'),
(27, NULL, 'super_admin', NULL, 'platform', 'discount', 'discount_type', 'null', 'percentage', 'مقداردهی اولیه با PlatformConfigSeeder', '2026-11-23 02:30:47', '2026-11-23 02:30:47'),
(28, NULL, 'super_admin', NULL, 'platform', 'discount', 'discount_value', 'null', '10', 'مقداردهی اولیه با PlatformConfigSeeder', '2026-11-23 02:30:47', '2026-11-23 02:30:47'),
(29, NULL, 'super_admin', NULL, 'platform', 'discount', 'min_order_amount', 'null', '500000', 'مقداردهی اولیه با PlatformConfigSeeder', '2026-11-23 02:30:47', '2026-11-23 02:30:47'),
(30, NULL, 'super_admin', NULL, 'platform', 'discount', 'max_discount_amount', 'null', '200000', 'مقداردهی اولیه با PlatformConfigSeeder', '2026-11-23 02:30:47', '2026-11-23 02:30:47'),
(31, NULL, 'super_admin', NULL, 'platform', 'discount', 'stackable', 'null', '0', 'مقداردهی اولیه با PlatformConfigSeeder', '2026-11-23 02:30:47', '2026-11-23 02:30:47'),
(32, NULL, 'super_admin', NULL, 'platform', 'general', 'support_phone', 'null', '021-00000000', 'مقدار اولیه PlatformConfigSeeder', '2026-11-23 02:44:36', '2026-11-23 02:44:36'),
(33, NULL, 'super_admin', NULL, 'platform', 'general', 'default_meta', 'null', 'پلتفرم ابری مدیریت کسب‌وکار', 'مقدار اولیه PlatformConfigSeeder', '2026-11-23 02:44:36', '2026-11-23 02:44:36'),
(34, NULL, 'super_admin', NULL, 'platform', 'auth', 'login_method', 'mobile_password', 'mobile_otp', 'مقدار اولیه PlatformConfigSeeder', '2026-11-23 02:44:36', '2026-11-23 02:44:36'),
(35, NULL, 'super_admin', NULL, 'platform', 'auth', 'otp_max_attempts', 'null', '5', 'مقدار اولیه PlatformConfigSeeder', '2026-11-23 02:44:36', '2026-11-23 02:44:36'),
(36, NULL, 'super_admin', NULL, 'platform', 'auth', 'accept_terms', 'null', '1', 'مقدار اولیه PlatformConfigSeeder', '2026-11-23 02:44:36', '2026-11-23 02:44:36'),
(37, NULL, 'super_admin', NULL, 'platform', 'security', 'password_min', 'null', '10', 'مقدار اولیه PlatformConfigSeeder', '2026-11-23 02:44:36', '2026-11-23 02:44:36'),
(38, NULL, 'super_admin', NULL, 'platform', 'security', 'admin_ip_allowlist', 'null', '', 'مقدار اولیه PlatformConfigSeeder', '2026-11-23 02:44:36', '2026-11-23 02:44:36'),
(39, NULL, 'super_admin', NULL, 'platform', 'tenant', 'trial_days', 'null', '14', 'مقدار اولیه PlatformConfigSeeder', '2026-11-23 02:44:36', '2026-11-23 02:44:36'),
(40, NULL, 'super_admin', NULL, 'platform', 'tenant', 'grace_period_days', 'null', '7', 'مقدار اولیه PlatformConfigSeeder', '2026-11-23 02:44:37', '2026-11-23 02:44:37'),
(41, NULL, 'super_admin', NULL, 'platform', 'tenant', 'readonly_on_expire', 'null', '1', 'مقدار اولیه PlatformConfigSeeder', '2026-11-23 02:44:37', '2026-11-23 02:44:37'),
(42, NULL, 'super_admin', NULL, 'platform', 'tenant', 'data_retention_days', 'null', '90', 'مقدار اولیه PlatformConfigSeeder', '2026-11-23 02:44:37', '2026-11-23 02:44:37'),
(43, NULL, 'super_admin', NULL, 'platform', 'tenant', 'default_max_users', 'null', '5', 'مقدار اولیه PlatformConfigSeeder', '2026-11-23 02:44:37', '2026-11-23 02:44:37'),
(44, NULL, 'super_admin', NULL, 'platform', 'tenant', 'default_max_sites', 'null', '3', 'مقدار اولیه PlatformConfigSeeder', '2026-11-23 02:44:37', '2026-11-23 02:44:37'),
(45, NULL, 'super_admin', NULL, 'platform', 'tenant', 'auto_renew', 'null', '0', 'مقدار اولیه PlatformConfigSeeder', '2026-11-23 02:44:37', '2026-11-23 02:44:37'),
(47, NULL, 'super_admin', NULL, 'platform', 'auth', 'public_registration', '1', '0', NULL, '2026-11-24 12:26:14', '2026-11-24 12:26:14'),
(48, 1, 'admin', '127.0.0.1', 'platform', 'auth', 'public_registration', '1', '0', NULL, '2026-11-24 12:26:14', '2026-11-24 12:26:14'),
(49, NULL, 'super_admin', NULL, 'platform', 'maintenance', 'maintenance_mode', 'null', '0', NULL, '2026-11-24 12:26:26', '2026-11-24 12:26:26'),
(50, NULL, 'super_admin', NULL, 'platform', 'maintenance', 'backup_schedule', 'null', 'weekly', NULL, '2026-11-24 12:26:26', '2026-11-24 12:26:26'),
(51, 1, 'admin', '127.0.0.1', 'platform', 'maintenance', 'backup_schedule', 'daily', 'weekly', NULL, '2026-11-24 12:26:26', '2026-11-24 12:26:26'),
(52, NULL, 'super_admin', NULL, 'platform', 'maintenance', 'backup_retention_days', 'null', '14', NULL, '2026-11-24 12:26:26', '2026-11-24 12:26:26'),
(53, NULL, 'super_admin', NULL, 'platform', 'maintenance', 'queue_driver', 'null', 'database', NULL, '2026-11-24 12:26:26', '2026-11-24 12:26:26'),
(54, NULL, 'super_admin', NULL, 'platform', 'maintenance', 'job_max_tries', 'null', '3', NULL, '2026-11-24 12:26:26', '2026-11-24 12:26:26'),
(55, NULL, 'super_admin', NULL, 'platform', 'maintenance', 'error_tracking', 'null', '1', NULL, '2026-11-24 12:26:26', '2026-11-24 12:26:26'),
(56, NULL, 'super_admin', NULL, 'platform', 'maintenance', 'alert_email', 'null', 'ops@example.com', NULL, '2026-11-24 12:26:26', '2026-11-24 12:26:26'),
(57, NULL, 'super_admin', NULL, 'platform', 'auth', 'public_registration', '0', '1', NULL, '2026-11-24 12:38:48', '2026-11-24 12:38:48'),
(58, 1, 'admin', '127.0.0.1', 'platform', 'auth', 'public_registration', '', '1', NULL, '2026-11-24 12:38:48', '2026-11-24 12:38:48'),
(59, NULL, 'super_admin', NULL, 'platform', 'auth', 'otp_ttl_seconds', '120', '120.00', NULL, '2026-11-24 12:38:48', '2026-11-24 12:38:48'),
(60, NULL, 'super_admin', NULL, 'platform', 'auth', 'otp_max_attempts', '5', '5.00', NULL, '2026-11-24 12:38:48', '2026-11-24 12:38:48'),
(61, NULL, 'super_admin', NULL, 'platform', 'general', 'support_email', 'info@example.com', 'lara624mm@example.com', NULL, '2026-11-25 01:24:28', '2026-11-25 01:24:28'),
(62, 1, 'admin', '127.0.0.1', 'platform', 'general', 'support_email', 'info@example.com', 'lara624mm@example.com', NULL, '2026-11-25 01:24:28', '2026-11-25 01:24:28'),
(63, NULL, 'super_admin', NULL, 'platform', 'general', 'support_phone', '021-00000000', '09031792724', NULL, '2026-11-25 01:24:28', '2026-11-25 01:24:28'),
(64, 1, 'admin', '127.0.0.1', 'platform', 'general', 'support_phone', '021-00000000', '09031792724', NULL, '2026-11-25 01:24:28', '2026-11-25 01:24:28'),
(65, NULL, 'super_admin', NULL, 'platform', 'general', 'default_meta', 'پلتفرم ابری مدیریت کسب‌وکار', 'پلتفرم ابری مدیریت کسب‌وکار624', NULL, '2026-11-25 01:24:28', '2026-11-25 01:24:28'),
(66, 1, 'admin', '127.0.0.1', 'platform', 'general', 'default_meta', 'پلتفرم ابری مدیریت کسب‌وکار', 'پلتفرم ابری مدیریت کسب‌وکار624', NULL, '2026-11-25 01:24:28', '2026-11-25 01:24:28'),
(67, NULL, 'super_admin', NULL, 'platform', 'general', 'brand_name', 'ابرپردازش نوین', 'صفر و یک', NULL, '2026-11-28 02:01:25', '2026-11-28 02:01:25'),
(68, 1, 'admin', '127.0.0.1', 'platform', 'general', 'brand_name', 'ابرپردازش نوین', 'صفر و یک', NULL, '2026-11-28 02:01:25', '2026-11-28 02:01:25'),
(69, NULL, 'super_admin', NULL, 'platform', 'auth', 'login_site_title', 'null', 'پلتفرم جامع SaaS', NULL, '2026-11-28 09:17:51', '2026-11-28 09:17:51'),
(70, NULL, 'super_admin', NULL, 'platform', 'auth', 'login_logo_url', 'null', '', NULL, '2026-11-28 09:17:51', '2026-11-28 09:17:51'),
(71, NULL, 'super_admin', NULL, 'platform', 'auth', 'login_show_left_panel', 'null', '1', NULL, '2026-11-28 09:17:51', '2026-11-28 09:17:51'),
(72, NULL, 'super_admin', NULL, 'platform', 'auth', 'login_left_image_url', 'null', '', NULL, '2026-11-28 09:17:51', '2026-11-28 09:17:51'),
(73, NULL, 'super_admin', NULL, 'platform', 'auth', 'login_right_visual', 'null', 'shield_badge', NULL, '2026-11-28 09:17:51', '2026-11-28 09:17:51'),
(74, NULL, 'super_admin', NULL, 'platform', 'auth', 'login_right_image_url', 'null', '', NULL, '2026-11-28 09:17:51', '2026-11-28 09:17:51'),
(75, NULL, 'super_admin', NULL, 'platform', 'auth', 'login_color_theme', 'null', 'cobalt', NULL, '2026-11-28 09:17:51', '2026-11-28 09:17:51'),
(76, NULL, 'super_admin', NULL, 'platform', 'auth', 'login_show_terms', 'null', '1', NULL, '2026-11-28 09:17:51', '2026-11-28 09:17:51'),
(77, NULL, 'super_admin', NULL, 'platform', 'auth', 'login_terms_title', 'null', 'قوانین و شرایط استفاده از فروشگاه و پلتفرم', NULL, '2026-11-28 09:17:51', '2026-11-28 09:17:51'),
(78, NULL, 'super_admin', NULL, 'platform', 'auth', 'login_terms_text', 'null', '۱. ورود به حساب کاربری و ثبت سفارش به منزله مطالعه و پذیرش کامل قوانین و شرایط فعلی فروشگاه است.\r\n۲. حفظ محرمانگی رمز عبور، کد پیامکی (OTP) و اطلاعات حساب کاربری بر عهده کاربر است.\r\n۳. کلیه خدمات، اشتراک‌ها و سفارش‌های ثبت‌شده مطابق تعرفه و مشخصات درج‌شده', NULL, '2026-11-28 09:17:52', '2026-11-28 09:17:52'),
(79, 1, 'admin', '127.0.0.1', 'platform', 'auth', 'login_terms_text', '۱. ورود به حساب کاربری و ثبت سفارش به منزله مطالعه و پذیرش کامل قوانین و شرایط فعلی فروشگاه است.\n۲. حفظ محرمانگی رمز عبور، کد پیامکی (OTP) و اطلاعات حساب کاربری بر عهده کاربر است.\n۳. کلیه خدمات، اشتراک‌ها و سفارش‌های ثبت‌شده مطابق تعرفه و مشخصات درج‌', '۱. ورود به حساب کاربری و ثبت سفارش به منزله مطالعه و پذیرش کامل قوانین و شرایط فعلی فروشگاه است.\r\n۲. حفظ محرمانگی رمز عبور، کد پیامکی (OTP) و اطلاعات حساب کاربری بر عهده کاربر است.\r\n۳. کلیه خدمات، اشتراک‌ها و سفارش‌های ثبت‌شده مطابق تعرفه و مشخصات در', NULL, '2026-11-28 09:17:52', '2026-11-28 09:17:52'),
(80, NULL, 'super_admin', NULL, 'platform', 'auth', 'login_site_title', 'پلتفرم جامع SaaS', 'پلتفرم جامع SaaS املاک', NULL, '2026-11-28 09:20:46', '2026-11-28 09:20:46'),
(81, 1, 'admin', '127.0.0.1', 'platform', 'auth', 'login_site_title', 'پلتفرم جامع SaaS', 'پلتفرم جامع SaaS املاک', NULL, '2026-11-28 09:20:46', '2026-11-28 09:20:46'),
(82, NULL, 'super_admin', NULL, 'platform', 'auth', 'login_show_left_panel', '1', '0', NULL, '2026-11-28 09:33:50', '2026-11-28 09:33:50'),
(83, 1, 'admin', '127.0.0.1', 'platform', 'auth', 'login_show_left_panel', '1', '0', NULL, '2026-11-28 09:33:50', '2026-11-28 09:33:50'),
(84, NULL, 'super_admin', NULL, 'platform', 'auth', 'login_color_theme', 'cobalt', 'emerald', NULL, '2026-11-28 09:33:50', '2026-11-28 09:33:50'),
(85, 1, 'admin', '127.0.0.1', 'platform', 'auth', 'login_color_theme', 'cobalt', 'emerald', NULL, '2026-11-28 09:33:50', '2026-11-28 09:33:50'),
(86, NULL, 'super_admin', NULL, 'platform', 'auth', 'login_terms_title', 'قوانین و شرایط استفاده از فروشگاه و پلتفرم', 'ورود شما به معنای پذیرش شرایط فروشگاه و قوانین حریم‌خصوصی است', NULL, '2026-11-28 09:33:50', '2026-11-28 09:33:50'),
(87, 1, 'admin', '127.0.0.1', 'platform', 'auth', 'login_terms_title', 'قوانین و شرایط استفاده از فروشگاه و پلتفرم', 'ورود شما به معنای پذیرش شرایط فروشگاه و قوانین حریم‌خصوصی است', NULL, '2026-11-28 09:33:50', '2026-11-28 09:33:50'),
(88, 1, 'admin', '127.0.0.1', 'platform', 'registration', 'email.state', 'optional', 'hidden', 'به‌روزرسانی سیاست‌های ثبت‌نام', '2026-11-28 10:17:49', '2026-11-28 10:17:49'),
(89, 1, 'admin', '127.0.0.1', 'platform', 'registration', 'first_name.state', 'required', 'hidden', 'به‌روزرسانی سیاست‌های ثبت‌نام', '2026-11-28 10:17:49', '2026-11-28 10:17:49'),
(90, 1, 'admin', '127.0.0.1', 'platform', 'registration', 'last_name.state', 'required', 'hidden', 'به‌روزرسانی سیاست‌های ثبت‌نام', '2026-11-28 10:17:49', '2026-11-28 10:17:49'),
(91, 1, 'admin', '127.0.0.1', 'platform', 'registration', 'username.state', 'optional', 'hidden', 'به‌روزرسانی سیاست‌های ثبت‌نام', '2026-11-28 10:17:49', '2026-11-28 10:17:49'),
(92, 1, 'admin', '127.0.0.1', 'platform', 'registration', 'password.state', 'required', 'hidden', 'به‌روزرسانی سیاست‌های ثبت‌نام', '2026-11-28 10:17:49', '2026-11-28 10:17:49'),
(93, 1, 'admin', '127.0.0.1', 'platform', 'registration', 'password_confirmation.state', 'required', 'hidden', 'به‌روزرسانی سیاست‌های ثبت‌نام', '2026-11-28 10:17:49', '2026-11-28 10:17:49'),
(94, 1, 'admin', '127.0.0.1', 'platform', 'registration', 'company_name.state', 'optional', 'hidden', 'به‌روزرسانی سیاست‌های ثبت‌نام', '2026-11-28 10:17:49', '2026-11-28 10:17:49'),
(95, 1, 'admin', '127.0.0.1', 'platform', 'registration', 'national_code.state', 'optional', 'hidden', 'به‌روزرسانی سیاست‌های ثبت‌نام', '2026-11-28 10:17:49', '2026-11-28 10:17:49');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `mobile` varchar(20) DEFAULT NULL,
  `username` varchar(50) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `platform_role_id` bigint(20) UNSIGNED DEFAULT NULL,
  `last_login_at` timestamp NULL DEFAULT NULL,
  `last_login_ip` varchar(45) DEFAULT NULL,
  `referral_code` varchar(12) DEFAULT NULL,
  `referred_by_user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `referral_balance` decimal(15,2) NOT NULL DEFAULT 0.00,
  `referral_earned_total` decimal(15,2) NOT NULL DEFAULT 0.00,
  `mobile_verified_at` timestamp NULL DEFAULT NULL,
  `two_factor_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `two_factor_secret` text DEFAULT NULL,
  `password_changed_at` timestamp NULL DEFAULT NULL,
  `first_name` varchar(100) DEFAULT NULL,
  `last_name` varchar(100) DEFAULT NULL,
  `father_name` varchar(100) DEFAULT NULL,
  `national_code` varchar(10) DEFAULT NULL,
  `birth_date` date DEFAULT NULL,
  `gender` varchar(10) DEFAULT NULL,
  `phone` varchar(11) DEFAULT NULL,
  `country` varchar(100) DEFAULT NULL,
  `province` varchar(100) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `postal_code` varchar(10) DEFAULT NULL,
  `address` varchar(500) DEFAULT NULL,
  `bank_name` varchar(100) DEFAULT NULL,
  `account_holder` varchar(100) DEFAULT NULL,
  `account_number` text DEFAULT NULL,
  `card_number` text DEFAULT NULL,
  `sheba_number` text DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `meta` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`meta`)),
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `email_verified_at`, `password`, `remember_token`, `created_at`, `updated_at`, `mobile`, `username`, `status`, `platform_role_id`, `last_login_at`, `last_login_ip`, `referral_code`, `referred_by_user_id`, `referral_balance`, `referral_earned_total`, `mobile_verified_at`, `two_factor_enabled`, `two_factor_secret`, `password_changed_at`, `first_name`, `last_name`, `father_name`, `national_code`, `birth_date`, `gender`, `phone`, `country`, `province`, `city`, `postal_code`, `address`, `bank_name`, `account_holder`, `account_number`, `card_number`, `sheba_number`, `notes`, `meta`, `deleted_at`) VALUES
(1, 'Admin', NULL, NULL, '$2y$12$UkoWgvTN0UFZ.3X5NEtaTubXBpghM5Jtfsdn31wf/ritbi2xXniH6', 'hpQDmpLGhtFclb6qNy9ZP9vqbUazxt6solBQAPTtNyNxRWWtg9ZOkRP3ZgwL', '2026-11-20 01:12:29', '2026-11-28 10:19:02', '09112288399', NULL, 'active', 1, '2026-11-28 10:19:02', '127.0.0.1', NULL, NULL, 0.00, 0.00, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(2, 'مهرانه اکبری', NULL, NULL, '$2y$12$9tDZEnGDtBSMRWXLA6V0veoocH69K8/wADOa0SJrc8QXkF.a7MoUG', NULL, '2026-11-20 01:16:34', '2026-11-20 01:16:34', '09119487550', NULL, 'active', NULL, NULL, NULL, NULL, NULL, 0.00, 0.00, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(4, 'بهرام محمدي', 'bahram@gmail.com', NULL, '$2y$12$ZCjMIlbzFgZtEdf8oEpCoOigy4kFm99B3DoUoJH3udYjaS1XWax4.', NULL, '2026-11-20 02:43:35', '2026-11-28 06:39:47', '09119587249', NULL, 'active', NULL, '2026-11-28 06:39:47', '127.0.0.1', 'NYQWPNVV', NULL, 0.00, 0.00, NULL, 0, NULL, NULL, 'بهرام', 'محمدي', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(5, 'امیرعلی', NULL, NULL, '$2y$12$Gzb0PKs0H5zt4R.o8FmbYexuDA38TIWH0NVxakjSz5hmvwuj6PGHC', NULL, '2026-11-20 02:45:55', '2026-11-20 02:55:53', '09111118399', NULL, 'active', NULL, '2026-11-20 02:55:53', '127.0.0.1', 'R1SCMCLM', NULL, 0.00, 0.00, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(6, 'Test User', 'test@example.com', '2026-11-22 06:53:14', '$2y$12$b33.qJtyJRwULyvCLK8zsOH1Az3p/AO0sMFxOQMJWNVPL3YBDBIdK', 'XzY5yayweC', '2026-11-22 06:53:14', '2026-11-22 06:53:14', NULL, NULL, 'active', NULL, NULL, NULL, NULL, NULL, 0.00, 0.00, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `cache`
--
ALTER TABLE `cache`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_expiration_index` (`expiration`);

--
-- Indexes for table `cache_locks`
--
ALTER TABLE `cache_locks`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_locks_expiration_index` (`expiration`);

--
-- Indexes for table `core_audit_logs`
--
ALTER TABLE `core_audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `core_audit_logs_workspace_id_created_at_index` (`workspace_id`,`created_at`),
  ADD KEY `core_audit_logs_actor_id_created_at_index` (`actor_id`,`created_at`),
  ADD KEY `core_audit_logs_action_created_at_index` (`action`,`created_at`);

--
-- Indexes for table `core_contact_items`
--
ALTER TABLE `core_contact_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `core_contact_items_contact_page_id_foreign` (`contact_page_id`);

--
-- Indexes for table `core_contact_pages`
--
ALTER TABLE `core_contact_pages`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `core_contact_pages_scope_workspace_id_unique` (`scope`,`workspace_id`),
  ADD KEY `core_contact_pages_workspace_id_index` (`workspace_id`);

--
-- Indexes for table `core_html_pages`
--
ALTER TABLE `core_html_pages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `core_html_pages_updated_by_foreign` (`updated_by`);

--
-- Indexes for table `core_memberships`
--
ALTER TABLE `core_memberships`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `core_memberships_workspace_id_user_id_unique` (`workspace_id`,`user_id`),
  ADD KEY `core_memberships_role_id_foreign` (`role_id`),
  ADD KEY `core_memberships_invited_by_foreign` (`invited_by`),
  ADD KEY `core_memberships_user_id_status_index` (`user_id`,`status`);

--
-- Indexes for table `core_menu_items`
--
ALTER TABLE `core_menu_items`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `core_menu_items_panel_key_unique` (`panel`,`key`),
  ADD KEY `core_menu_items_parent_id_foreign` (`parent_id`),
  ADD KEY `core_menu_items_panel_parent_id_sort_index` (`panel`,`parent_id`,`sort`),
  ADD KEY `core_menu_items_html_page_id_foreign` (`html_page_id`);

--
-- Indexes for table `core_menu_item_role`
--
ALTER TABLE `core_menu_item_role`
  ADD PRIMARY KEY (`menu_item_id`,`role_id`),
  ADD KEY `core_menu_item_role_role_id_foreign` (`role_id`);

--
-- Indexes for table `core_otp_codes`
--
ALTER TABLE `core_otp_codes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `core_otp_codes_target_purpose_index` (`target`,`purpose`);

--
-- Indexes for table `core_password_reset_otps`
--
ALTER TABLE `core_password_reset_otps`
  ADD PRIMARY KEY (`id`),
  ADD KEY `core_password_reset_otps_user_id_index` (`user_id`),
  ADD KEY `core_password_reset_otps_identifier_index` (`identifier`);

--
-- Indexes for table `core_payout_requests`
--
ALTER TABLE `core_payout_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `core_payout_requests_public_account_id_foreign` (`public_account_id`);

--
-- Indexes for table `core_permissions`
--
ALTER TABLE `core_permissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `core_permissions_key_unique` (`key`);

--
-- Indexes for table `core_plans`
--
ALTER TABLE `core_plans`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `core_plans_key_unique` (`key`);

--
-- Indexes for table `core_plan_features`
--
ALTER TABLE `core_plan_features`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `core_plan_features_plan_id_feature_unique` (`plan_id`,`feature`);

--
-- Indexes for table `core_plugin_manifests`
--
ALTER TABLE `core_plugin_manifests`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `core_plugin_manifests_plugin_key_unique` (`plugin_key`);

--
-- Indexes for table `core_public_accounts`
--
ALTER TABLE `core_public_accounts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `core_public_accounts_mobile_unique` (`mobile`),
  ADD UNIQUE KEY `core_public_accounts_referral_code_unique` (`referral_code`),
  ADD KEY `core_public_accounts_user_id_index` (`user_id`),
  ADD KEY `core_public_accounts_referred_by_code_index` (`referred_by_code`);

--
-- Indexes for table `core_roles`
--
ALTER TABLE `core_roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `core_roles_panel_scope_key_key_unique` (`panel`,`scope_key`,`key`),
  ADD KEY `core_roles_workspace_id_index` (`workspace_id`);

--
-- Indexes for table `core_role_permission`
--
ALTER TABLE `core_role_permission`
  ADD PRIMARY KEY (`role_id`,`permission_id`),
  ADD KEY `core_role_permission_permission_id_foreign` (`permission_id`);

--
-- Indexes for table `core_settings`
--
ALTER TABLE `core_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `core_settings_scope_key_unique` (`scope`,`key`);

--
-- Indexes for table `core_wallets`
--
ALTER TABLE `core_wallets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `core_wallets_public_account_id_unique` (`public_account_id`);

--
-- Indexes for table `core_wallet_transactions`
--
ALTER TABLE `core_wallet_transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `core_wallet_transactions_wallet_id_foreign` (`wallet_id`),
  ADD KEY `core_wallet_transactions_public_account_id_index` (`public_account_id`),
  ADD KEY `core_wallet_transactions_reference_code_index` (`reference_code`);

--
-- Indexes for table `core_workspaces`
--
ALTER TABLE `core_workspaces`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `core_workspaces_uuid_unique` (`uuid`),
  ADD UNIQUE KEY `core_workspaces_slug_unique` (`slug`),
  ADD KEY `core_workspaces_owner_id_foreign` (`owner_id`),
  ADD KEY `core_workspaces_plan_id_foreign` (`plan_id`);

--
-- Indexes for table `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `jobs_queue_index` (`queue`);

--
-- Indexes for table `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `panel_definitions`
--
ALTER TABLE `panel_definitions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `panel_definitions_code_unique` (`code`),
  ADD KEY `panel_definitions_created_by_foreign` (`created_by`),
  ADD KEY `panel_definitions_updated_by_foreign` (`updated_by`),
  ADD KEY `panel_definitions_is_active_sort_index` (`is_active`,`sort`),
  ADD KEY `panel_definitions_core_plan_idx` (`core_plan_id`);

--
-- Indexes for table `panel_orders`
--
ALTER TABLE `panel_orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `panel_orders_invoice_number_unique` (`invoice_number`),
  ADD KEY `panel_orders_workspace_id_index` (`workspace_id`),
  ADD KEY `panel_orders_user_id_index` (`user_id`),
  ADD KEY `panel_orders_panel_definition_id_index` (`panel_definition_id`),
  ADD KEY `panel_orders_core_plan_id_index` (`core_plan_id`),
  ADD KEY `panel_orders_status_index` (`status`);

--
-- Indexes for table `panel_transactions`
--
ALTER TABLE `panel_transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `panel_transactions_order_id_foreign` (`order_id`),
  ADD KEY `panel_transactions_workspace_id_index` (`workspace_id`),
  ADD KEY `panel_transactions_user_id_index` (`user_id`),
  ADD KEY `panel_transactions_authority_index` (`authority`),
  ADD KEY `panel_transactions_ref_id_index` (`ref_id`),
  ADD KEY `panel_transactions_status_index` (`status`);

--
-- Indexes for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`email`);

--
-- Indexes for table `payment_gateways`
--
ALTER TABLE `payment_gateways`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `payment_gateways_driver_unique` (`driver`);

--
-- Indexes for table `platform_settings`
--
ALTER TABLE `platform_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `platform_settings_unique_scope_key` (`scope`,`scope_id`,`group_name`,`setting_key`),
  ADD KEY `platform_settings_group_scope_idx` (`group_name`,`scope`);

--
-- Indexes for table `ps_discount_campaigns`
--
ALTER TABLE `ps_discount_campaigns`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ps_discount_campaigns_code_unique` (`code`);

--
-- Indexes for table `ps_plans`
--
ALTER TABLE `ps_plans`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ps_plans_code_unique` (`code`),
  ADD UNIQUE KEY `ps_plans_core_plan_unique` (`core_plan_id`);

--
-- Indexes for table `registration_field_policies`
--
ALTER TABLE `registration_field_policies`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `registration_field_policies_field_key_unique` (`field_key`);

--
-- Indexes for table `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sessions_user_id_index` (`user_id`),
  ADD KEY `sessions_last_activity_index` (`last_activity`);

--
-- Indexes for table `setting_audit_logs`
--
ALTER TABLE `setting_audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `audit_logs_group_created_idx` (`group_name`,`created_at`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_email_unique` (`email`),
  ADD UNIQUE KEY `users_mobile_unique` (`mobile`),
  ADD UNIQUE KEY `users_username_unique` (`username`),
  ADD UNIQUE KEY `users_referral_code_unique` (`referral_code`),
  ADD UNIQUE KEY `users_national_code_unique` (`national_code`),
  ADD KEY `users_platform_role_id_foreign` (`platform_role_id`),
  ADD KEY `users_referred_by_user_id_foreign` (`referred_by_user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `core_audit_logs`
--
ALTER TABLE `core_audit_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=212;

--
-- AUTO_INCREMENT for table `core_contact_items`
--
ALTER TABLE `core_contact_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `core_contact_pages`
--
ALTER TABLE `core_contact_pages`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `core_html_pages`
--
ALTER TABLE `core_html_pages`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `core_memberships`
--
ALTER TABLE `core_memberships`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `core_menu_items`
--
ALTER TABLE `core_menu_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `core_otp_codes`
--
ALTER TABLE `core_otp_codes`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `core_password_reset_otps`
--
ALTER TABLE `core_password_reset_otps`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `core_payout_requests`
--
ALTER TABLE `core_payout_requests`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `core_permissions`
--
ALTER TABLE `core_permissions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `core_plans`
--
ALTER TABLE `core_plans`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `core_plan_features`
--
ALTER TABLE `core_plan_features`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `core_plugin_manifests`
--
ALTER TABLE `core_plugin_manifests`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `core_public_accounts`
--
ALTER TABLE `core_public_accounts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `core_roles`
--
ALTER TABLE `core_roles`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `core_settings`
--
ALTER TABLE `core_settings`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `core_wallets`
--
ALTER TABLE `core_wallets`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `core_wallet_transactions`
--
ALTER TABLE `core_wallet_transactions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `core_workspaces`
--
ALTER TABLE `core_workspaces`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT for table `panel_definitions`
--
ALTER TABLE `panel_definitions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `panel_orders`
--
ALTER TABLE `panel_orders`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `panel_transactions`
--
ALTER TABLE `panel_transactions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `payment_gateways`
--
ALTER TABLE `payment_gateways`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `platform_settings`
--
ALTER TABLE `platform_settings`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=62;

--
-- AUTO_INCREMENT for table `ps_discount_campaigns`
--
ALTER TABLE `ps_discount_campaigns`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ps_plans`
--
ALTER TABLE `ps_plans`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `registration_field_policies`
--
ALTER TABLE `registration_field_policies`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `setting_audit_logs`
--
ALTER TABLE `setting_audit_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=96;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `core_contact_items`
--
ALTER TABLE `core_contact_items`
  ADD CONSTRAINT `core_contact_items_contact_page_id_foreign` FOREIGN KEY (`contact_page_id`) REFERENCES `core_contact_pages` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `core_html_pages`
--
ALTER TABLE `core_html_pages`
  ADD CONSTRAINT `core_html_pages_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `core_memberships`
--
ALTER TABLE `core_memberships`
  ADD CONSTRAINT `core_memberships_invited_by_foreign` FOREIGN KEY (`invited_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `core_memberships_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `core_roles` (`id`),
  ADD CONSTRAINT `core_memberships_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `core_memberships_workspace_id_foreign` FOREIGN KEY (`workspace_id`) REFERENCES `core_workspaces` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `core_menu_items`
--
ALTER TABLE `core_menu_items`
  ADD CONSTRAINT `core_menu_items_html_page_id_foreign` FOREIGN KEY (`html_page_id`) REFERENCES `core_html_pages` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `core_menu_items_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `core_menu_items` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `core_menu_item_role`
--
ALTER TABLE `core_menu_item_role`
  ADD CONSTRAINT `core_menu_item_role_menu_item_id_foreign` FOREIGN KEY (`menu_item_id`) REFERENCES `core_menu_items` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `core_menu_item_role_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `core_roles` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `core_payout_requests`
--
ALTER TABLE `core_payout_requests`
  ADD CONSTRAINT `core_payout_requests_public_account_id_foreign` FOREIGN KEY (`public_account_id`) REFERENCES `core_public_accounts` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `core_plan_features`
--
ALTER TABLE `core_plan_features`
  ADD CONSTRAINT `core_plan_features_plan_id_foreign` FOREIGN KEY (`plan_id`) REFERENCES `core_plans` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `core_role_permission`
--
ALTER TABLE `core_role_permission`
  ADD CONSTRAINT `core_role_permission_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `core_permissions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `core_role_permission_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `core_roles` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `core_wallets`
--
ALTER TABLE `core_wallets`
  ADD CONSTRAINT `core_wallets_public_account_id_foreign` FOREIGN KEY (`public_account_id`) REFERENCES `core_public_accounts` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `core_wallet_transactions`
--
ALTER TABLE `core_wallet_transactions`
  ADD CONSTRAINT `core_wallet_transactions_wallet_id_foreign` FOREIGN KEY (`wallet_id`) REFERENCES `core_wallets` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `core_workspaces`
--
ALTER TABLE `core_workspaces`
  ADD CONSTRAINT `core_workspaces_owner_id_foreign` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `core_workspaces_plan_id_foreign` FOREIGN KEY (`plan_id`) REFERENCES `core_plans` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `panel_definitions`
--
ALTER TABLE `panel_definitions`
  ADD CONSTRAINT `panel_definitions_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `panel_definitions_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `panel_transactions`
--
ALTER TABLE `panel_transactions`
  ADD CONSTRAINT `panel_transactions_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `panel_orders` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_platform_role_id_foreign` FOREIGN KEY (`platform_role_id`) REFERENCES `core_roles` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `users_referred_by_user_id_foreign` FOREIGN KEY (`referred_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
