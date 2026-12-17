-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 10, 2026 at 11:30 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.3.21

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `senyumin_defense_demo`
--

-- --------------------------------------------------------

--
-- Table structure for table `accounts`
--

CREATE TABLE `accounts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `code` varchar(30) NOT NULL,
  `name` varchar(150) NOT NULL,
  `group` varchar(30) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `accounts`
--

INSERT INTO `accounts` (`id`, `code`, `name`, `group`, `is_active`, `created_at`, `updated_at`) VALUES
(1, '1001', 'Kas', 'cash_bank', 1, '2026-11-07 03:44:27', '2026-11-07 03:44:27'),
(2, '1002', 'Bank', 'cash_bank', 1, '2026-11-07 03:44:27', '2026-11-07 03:44:27'),
(3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 1, '2026-11-07 03:44:27', '2026-11-07 03:44:27'),
(4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 1, '2026-11-07 03:44:27', '2026-11-07 03:44:27'),
(5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 1, '2026-11-07 03:44:27', '2026-11-07 03:44:27'),
(6, '5001', 'Beban Honor Trainer', 'direct_expense', 1, '2026-11-07 03:44:27', '2026-11-07 03:44:27'),
(7, '5002', 'Beban Sewa Alat', 'direct_expense', 1, '2026-11-07 03:44:27', '2026-11-07 03:44:27'),
(8, '5003', 'Beban Sewa Tempat', 'direct_expense', 1, '2026-11-07 03:44:27', '2026-11-07 03:44:27'),
(9, '5004', 'Beban Konsumsi Peserta', 'direct_expense', 1, '2026-11-07 03:44:27', '2026-11-07 03:44:27'),
(10, '5005', 'Beban Promosi Acara', 'operating_expense', 1, '2026-11-07 03:44:27', '2026-11-07 03:44:27'),
(11, '5006', 'Beban Administrasi Acara', 'operating_expense', 1, '2026-11-07 03:44:27', '2026-11-07 03:44:27'),
(12, '3001', 'Ekuitas Saldo Awal Demo', 'demo_equity', 1, '2026-11-07 07:24:45', '2026-11-07 07:24:45');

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
('laravel-cache-227038d703ca77b5bcee3d45b6a33a1d', 'i:1;', 1794281465),
('laravel-cache-227038d703ca77b5bcee3d45b6a33a1d:timer', 'i:1794281465;', 1794281465),
('laravel-cache-356a192b7913b04c54574d18c28d46e6395428ab', 'i:2;', 1794201735),
('laravel-cache-356a192b7913b04c54574d18c28d46e6395428ab:timer', 'i:1794201735;', 1794201735),
('laravel-cache-5c785c036466adea360111aa28563bfd556b5fba', 'i:2;', 1794218375),
('laravel-cache-5c785c036466adea360111aa28563bfd556b5fba:timer', 'i:1794218375;', 1794218375),
('laravel-cache-77de68daecd823babbb58edb1c8e14d7106e83bb', 'i:2;', 1794287683),
('laravel-cache-77de68daecd823babbb58edb1c8e14d7106e83bb:timer', 'i:1794287683;', 1794287683),
('laravel-cache-89122fa7e221e600481e42e5b098dd3c', 'i:2;', 1794281441),
('laravel-cache-89122fa7e221e600481e42e5b098dd3c:timer', 'i:1794281441;', 1794281441),
('laravel-cache-admin.sidang@example.test|127.0.0.1', 'i:1;', 1794238336),
('laravel-cache-admin.sidang@example.test|127.0.0.1:timer', 'i:1794238336;', 1794238336),
('laravel-cache-b072d3712ecd67d93baff305b00afa1a', 'i:1;', 1794285005),
('laravel-cache-b072d3712ecd67d93baff305b00afa1a:timer', 'i:1794285005;', 1794285005),
('laravel-cache-boost:mcp:database-schema:mysql:reservations:0:0:0:0', 'a:2:{s:6:\"engine\";s:5:\"mysql\";s:6:\"tables\";a:1:{s:12:\"reservations\";a:5:{s:7:\"columns\";a:18:{s:2:\"id\";a:1:{s:4:\"type\";s:19:\"bigint(20) unsigned\";}s:17:\"event_schedule_id\";a:1:{s:4:\"type\";s:19:\"bigint(20) unsigned\";}s:4:\"code\";a:1:{s:4:\"type\";s:11:\"varchar(40)\";}s:10:\"form_token\";a:1:{s:4:\"type\";s:8:\"char(36)\";}s:10:\"owner_hash\";a:1:{s:4:\"type\";s:8:\"char(64)\";}s:10:\"buyer_name\";a:1:{s:4:\"type\";s:12:\"varchar(150)\";}s:11:\"buyer_email\";a:1:{s:4:\"type\";s:12:\"varchar(255)\";}s:14:\"buyer_whatsapp\";a:1:{s:4:\"type\";s:11:\"varchar(20)\";}s:8:\"quantity\";a:1:{s:4:\"type\";s:16:\"int(10) unsigned\";}s:10:\"unit_price\";a:1:{s:4:\"type\";s:19:\"bigint(20) unsigned\";}s:5:\"total\";a:1:{s:4:\"type\";s:19:\"bigint(20) unsigned\";}s:6:\"status\";a:1:{s:4:\"type\";s:11:\"varchar(20)\";}s:10:\"expires_at\";a:1:{s:4:\"type\";s:8:\"datetime\";}s:10:\"created_at\";a:1:{s:4:\"type\";s:9:\"timestamp\";}s:10:\"updated_at\";a:1:{s:4:\"type\";s:9:\"timestamp\";}s:12:\"payment_hold\";a:1:{s:4:\"type\";s:10:\"tinyint(1)\";}s:7:\"paid_at\";a:1:{s:4:\"type\";s:8:\"datetime\";}s:16:\"seat_released_at\";a:1:{s:4:\"type\";s:8:\"datetime\";}}s:7:\"indexes\";a:5:{s:7:\"primary\";a:4:{s:7:\"columns\";a:1:{i:0;s:2:\"id\";}s:4:\"type\";s:5:\"btree\";s:9:\"is_unique\";b:1;s:10:\"is_primary\";b:1;}s:24:\"reservations_code_unique\";a:4:{s:7:\"columns\";a:1:{i:0;s:4:\"code\";}s:4:\"type\";s:5:\"btree\";s:9:\"is_unique\";b:1;s:10:\"is_primary\";b:0;}s:30:\"reservations_form_token_unique\";a:4:{s:7:\"columns\";a:1:{i:0;s:10:\"form_token\";}s:4:\"type\";s:5:\"btree\";s:9:\"is_unique\";b:1;s:10:\"is_primary\";b:0;}s:29:\"reservations_seat_holds_index\";a:4:{s:7:\"columns\";a:3:{i:0;s:17:\"event_schedule_id\";i:1;s:6:\"status\";i:2;s:10:\"expires_at\";}s:4:\"type\";s:5:\"btree\";s:9:\"is_unique\";b:0;s:10:\"is_primary\";b:0;}s:32:\"reservations_status_expiry_index\";a:4:{s:7:\"columns\";a:2:{i:0;s:6:\"status\";i:1;s:10:\"expires_at\";}s:4:\"type\";s:5:\"btree\";s:9:\"is_unique\";b:0;s:10:\"is_primary\";b:0;}}s:12:\"foreign_keys\";a:1:{i:0;a:7:{s:4:\"name\";s:38:\"reservations_event_schedule_id_foreign\";s:7:\"columns\";a:1:{i:0;s:17:\"event_schedule_id\";}s:14:\"foreign_schema\";s:21:\"senyumin_defense_demo\";s:13:\"foreign_table\";s:15:\"event_schedules\";s:15:\"foreign_columns\";a:1:{i:0;s:2:\"id\";}s:9:\"on_update\";s:8:\"restrict\";s:9:\"on_delete\";s:8:\"restrict\";}}s:8:\"triggers\";a:0:{}s:17:\"check_constraints\";a:0:{}}}}', 1794202927),
('laravel-cache-fc11e9bfdb177868d4b302d549c3cce0', 'i:3;', 1794123472),
('laravel-cache-fc11e9bfdb177868d4b302d549c3cce0:timer', 'i:1794123472;', 1794123472),
('laravel-cache-roster:project:v3:43cf065504b6d0a634b7989149d659d9', 'O:26:\"Laravel\\Roster\\ProjectScan\":8:{s:8:\"basePath\";s:36:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\\";s:3:\"php\";O:35:\"Laravel\\Roster\\Ecosystems\\Ecosystem\":2:{s:9:\"\0*\0byName\";a:116:{s:10:\"brick/math\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:10:\"brick/math\";s:10:\"\0*\0version\";s:5:\"1.0.0\";s:9:\"\0*\0source\";E:43:\"Laravel\\Roster\\Enums\\PackageSource:Composer\";s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:53:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\brick\\math\";}s:31:\"carbonphp/carbon-doctrine-types\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:31:\"carbonphp/carbon-doctrine-types\";s:10:\"\0*\0version\";s:5:\"3.2.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:74:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\carbonphp\\carbon-doctrine-types\";}s:23:\"dflydev/dot-access-data\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:23:\"dflydev/dot-access-data\";s:10:\"\0*\0version\";s:5:\"3.0.3\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:66:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\dflydev\\dot-access-data\";}s:18:\"doctrine/inflector\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:18:\"doctrine/inflector\";s:10:\"\0*\0version\";s:5:\"2.1.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:61:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\doctrine\\inflector\";}s:14:\"doctrine/lexer\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:14:\"doctrine/lexer\";s:10:\"\0*\0version\";s:5:\"3.0.3\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:57:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\doctrine\\lexer\";}s:29:\"dragonmantank/cron-expression\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:29:\"dragonmantank/cron-expression\";s:10:\"\0*\0version\";s:5:\"3.6.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:72:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\dragonmantank\\cron-expression\";}s:23:\"egulias/email-validator\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:23:\"egulias/email-validator\";s:10:\"\0*\0version\";s:5:\"4.0.4\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:66:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\egulias\\email-validator\";}s:18:\"fruitcake/php-cors\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:18:\"fruitcake/php-cors\";s:10:\"\0*\0version\";s:5:\"1.4.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:61:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\fruitcake\\php-cors\";}s:27:\"graham-campbell/result-type\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:27:\"graham-campbell/result-type\";s:10:\"\0*\0version\";s:5:\"1.2.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:70:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\graham-campbell\\result-type\";}s:17:\"guzzlehttp/guzzle\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:17:\"guzzlehttp/guzzle\";s:10:\"\0*\0version\";s:5:\"8.3.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:60:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\guzzlehttp\\guzzle\";}s:19:\"guzzlehttp/promises\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:19:\"guzzlehttp/promises\";s:10:\"\0*\0version\";s:5:\"3.1.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:62:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\guzzlehttp\\promises\";}s:15:\"guzzlehttp/psr7\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:15:\"guzzlehttp/psr7\";s:10:\"\0*\0version\";s:5:\"3.2.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:58:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\guzzlehttp\\psr7\";}s:23:\"guzzlehttp/uri-template\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:23:\"guzzlehttp/uri-template\";s:10:\"\0*\0version\";s:5:\"2.0.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:66:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\guzzlehttp\\uri-template\";}s:17:\"laravel/framework\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:17:\"laravel/framework\";s:10:\"\0*\0version\";s:7:\"13.40.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:1;s:13:\"\0*\0constraint\";s:6:\"^13.17\";s:7:\"\0*\0path\";s:60:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\laravel\\framework\";}s:15:\"laravel/prompts\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:15:\"laravel/prompts\";s:10:\"\0*\0version\";s:6:\"0.3.26\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:58:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\laravel\\prompts\";}s:28:\"laravel/serializable-closure\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:28:\"laravel/serializable-closure\";s:10:\"\0*\0version\";s:5:\"2.1.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:71:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\laravel\\serializable-closure\";}s:14:\"laravel/tinker\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:14:\"laravel/tinker\";s:10:\"\0*\0version\";s:5:\"3.0.2\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:1;s:13:\"\0*\0constraint\";s:4:\"^3.0\";s:7:\"\0*\0path\";s:57:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\laravel\\tinker\";}s:17:\"league/commonmark\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:17:\"league/commonmark\";s:10:\"\0*\0version\";s:6:\"2.10.7\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:60:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\league\\commonmark\";}s:13:\"league/config\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:13:\"league/config\";s:10:\"\0*\0version\";s:5:\"1.2.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:56:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\league\\config\";}s:16:\"league/flysystem\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:16:\"league/flysystem\";s:10:\"\0*\0version\";s:6:\"3.36.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:59:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\league\\flysystem\";}s:22:\"league/flysystem-local\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:22:\"league/flysystem-local\";s:10:\"\0*\0version\";s:6:\"3.35.3\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:65:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\league\\flysystem-local\";}s:26:\"league/mime-type-detection\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:26:\"league/mime-type-detection\";s:10:\"\0*\0version\";s:6:\"1.17.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:69:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\league\\mime-type-detection\";}s:10:\"league/uri\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:10:\"league/uri\";s:10:\"\0*\0version\";s:6:\"7.10.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:53:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\league\\uri\";}s:21:\"league/uri-interfaces\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:21:\"league/uri-interfaces\";s:10:\"\0*\0version\";s:6:\"7.10.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:64:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\league\\uri-interfaces\";}s:15:\"monolog/monolog\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:15:\"monolog/monolog\";s:10:\"\0*\0version\";s:6:\"3.12.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:58:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\monolog\\monolog\";}s:13:\"nesbot/carbon\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:13:\"nesbot/carbon\";s:10:\"\0*\0version\";s:6:\"3.15.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:56:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\nesbot\\carbon\";}s:12:\"nette/schema\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:12:\"nette/schema\";s:10:\"\0*\0version\";s:5:\"1.4.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:55:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\nette\\schema\";}s:11:\"nette/utils\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:11:\"nette/utils\";s:10:\"\0*\0version\";s:5:\"4.1.6\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:54:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\nette\\utils\";}s:16:\"nikic/php-parser\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:16:\"nikic/php-parser\";s:10:\"\0*\0version\";s:5:\"5.9.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:59:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\nikic\\php-parser\";}s:19:\"nunomaduro/termwind\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:19:\"nunomaduro/termwind\";s:10:\"\0*\0version\";s:5:\"2.4.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:62:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\nunomaduro\\termwind\";}s:19:\"phpoption/phpoption\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:19:\"phpoption/phpoption\";s:10:\"\0*\0version\";s:6:\"1.10.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:62:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\phpoption\\phpoption\";}s:9:\"psr/clock\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:9:\"psr/clock\";s:10:\"\0*\0version\";s:5:\"1.0.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:52:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\psr\\clock\";}s:13:\"psr/container\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:13:\"psr/container\";s:10:\"\0*\0version\";s:5:\"2.0.2\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:56:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\psr\\container\";}s:20:\"psr/event-dispatcher\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:20:\"psr/event-dispatcher\";s:10:\"\0*\0version\";s:5:\"1.0.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:63:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\psr\\event-dispatcher\";}s:15:\"psr/http-client\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:15:\"psr/http-client\";s:10:\"\0*\0version\";s:5:\"1.0.3\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:58:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\psr\\http-client\";}s:16:\"psr/http-factory\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:16:\"psr/http-factory\";s:10:\"\0*\0version\";s:5:\"1.1.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:59:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\psr\\http-factory\";}s:16:\"psr/http-message\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:16:\"psr/http-message\";s:10:\"\0*\0version\";s:3:\"2.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:59:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\psr\\http-message\";}s:7:\"psr/log\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:7:\"psr/log\";s:10:\"\0*\0version\";s:5:\"3.0.2\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:50:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\psr\\log\";}s:16:\"psr/simple-cache\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:16:\"psr/simple-cache\";s:10:\"\0*\0version\";s:5:\"3.0.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:59:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\psr\\simple-cache\";}s:9:\"psy/psysh\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:9:\"psy/psysh\";s:10:\"\0*\0version\";s:7:\"0.12.24\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:52:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\psy\\psysh\";}s:17:\"ramsey/collection\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:17:\"ramsey/collection\";s:10:\"\0*\0version\";s:5:\"2.1.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:60:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\ramsey\\collection\";}s:11:\"ramsey/uuid\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:11:\"ramsey/uuid\";s:10:\"\0*\0version\";s:5:\"4.9.4\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:54:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\ramsey\\uuid\";}s:13:\"symfony/clock\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:13:\"symfony/clock\";s:10:\"\0*\0version\";s:6:\"7.4.21\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:56:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\symfony\\clock\";}s:15:\"symfony/console\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:15:\"symfony/console\";s:10:\"\0*\0version\";s:6:\"7.4.23\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:58:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\symfony\\console\";}s:20:\"symfony/css-selector\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:20:\"symfony/css-selector\";s:10:\"\0*\0version\";s:6:\"7.4.22\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:63:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\symfony\\css-selector\";}s:29:\"symfony/deprecation-contracts\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:29:\"symfony/deprecation-contracts\";s:10:\"\0*\0version\";s:5:\"3.8.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:72:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\symfony\\deprecation-contracts\";}s:21:\"symfony/error-handler\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:21:\"symfony/error-handler\";s:10:\"\0*\0version\";s:6:\"7.4.22\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:64:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\symfony\\error-handler\";}s:24:\"symfony/event-dispatcher\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:24:\"symfony/event-dispatcher\";s:10:\"\0*\0version\";s:6:\"7.4.17\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:67:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\symfony\\event-dispatcher\";}s:34:\"symfony/event-dispatcher-contracts\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:34:\"symfony/event-dispatcher-contracts\";s:10:\"\0*\0version\";s:5:\"3.8.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:77:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\symfony\\event-dispatcher-contracts\";}s:14:\"symfony/finder\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:14:\"symfony/finder\";s:10:\"\0*\0version\";s:6:\"7.4.23\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:57:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\symfony\\finder\";}s:23:\"symfony/http-foundation\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:23:\"symfony/http-foundation\";s:10:\"\0*\0version\";s:6:\"7.4.23\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:66:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\symfony\\http-foundation\";}s:19:\"symfony/http-kernel\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:19:\"symfony/http-kernel\";s:10:\"\0*\0version\";s:6:\"7.4.23\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:62:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\symfony\\http-kernel\";}s:14:\"symfony/mailer\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:14:\"symfony/mailer\";s:10:\"\0*\0version\";s:6:\"7.4.22\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:57:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\symfony\\mailer\";}s:12:\"symfony/mime\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:12:\"symfony/mime\";s:10:\"\0*\0version\";s:6:\"7.4.22\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:55:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\symfony\\mime\";}s:22:\"symfony/polyfill-ctype\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:22:\"symfony/polyfill-ctype\";s:10:\"\0*\0version\";s:6:\"1.37.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:65:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\symfony\\polyfill-ctype\";}s:30:\"symfony/polyfill-intl-grapheme\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:30:\"symfony/polyfill-intl-grapheme\";s:10:\"\0*\0version\";s:6:\"1.43.3\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:73:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\symfony\\polyfill-intl-grapheme\";}s:25:\"symfony/polyfill-intl-idn\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:25:\"symfony/polyfill-intl-idn\";s:10:\"\0*\0version\";s:6:\"1.43.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:68:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\symfony\\polyfill-intl-idn\";}s:32:\"symfony/polyfill-intl-normalizer\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:32:\"symfony/polyfill-intl-normalizer\";s:10:\"\0*\0version\";s:6:\"1.43.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:75:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\symfony\\polyfill-intl-normalizer\";}s:25:\"symfony/polyfill-mbstring\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:25:\"symfony/polyfill-mbstring\";s:10:\"\0*\0version\";s:6:\"1.43.3\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:68:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\symfony\\polyfill-mbstring\";}s:22:\"symfony/polyfill-php80\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:22:\"symfony/polyfill-php80\";s:10:\"\0*\0version\";s:6:\"1.43.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:65:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\symfony\\polyfill-php80\";}s:22:\"symfony/polyfill-php82\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:22:\"symfony/polyfill-php82\";s:10:\"\0*\0version\";s:6:\"1.43.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:65:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\symfony\\polyfill-php82\";}s:22:\"symfony/polyfill-php83\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:22:\"symfony/polyfill-php83\";s:10:\"\0*\0version\";s:6:\"1.43.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:65:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\symfony\\polyfill-php83\";}s:22:\"symfony/polyfill-php84\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:22:\"symfony/polyfill-php84\";s:10:\"\0*\0version\";s:6:\"1.43.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:65:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\symfony\\polyfill-php84\";}s:22:\"symfony/polyfill-php85\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:22:\"symfony/polyfill-php85\";s:10:\"\0*\0version\";s:6:\"1.43.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:65:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\symfony\\polyfill-php85\";}s:22:\"symfony/polyfill-php86\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:22:\"symfony/polyfill-php86\";s:10:\"\0*\0version\";s:6:\"1.43.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:65:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\symfony\\polyfill-php86\";}s:21:\"symfony/polyfill-time\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:21:\"symfony/polyfill-time\";s:10:\"\0*\0version\";s:6:\"1.42.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:64:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\symfony\\polyfill-time\";}s:21:\"symfony/polyfill-uuid\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:21:\"symfony/polyfill-uuid\";s:10:\"\0*\0version\";s:6:\"1.43.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:64:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\symfony\\polyfill-uuid\";}s:15:\"symfony/process\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:15:\"symfony/process\";s:10:\"\0*\0version\";s:6:\"7.4.22\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:58:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\symfony\\process\";}s:15:\"symfony/routing\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:15:\"symfony/routing\";s:10:\"\0*\0version\";s:6:\"7.4.23\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:58:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\symfony\\routing\";}s:25:\"symfony/service-contracts\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:25:\"symfony/service-contracts\";s:10:\"\0*\0version\";s:5:\"3.8.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:68:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\symfony\\service-contracts\";}s:14:\"symfony/string\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:14:\"symfony/string\";s:10:\"\0*\0version\";s:6:\"7.4.22\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:57:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\symfony\\string\";}s:19:\"symfony/translation\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:19:\"symfony/translation\";s:10:\"\0*\0version\";s:6:\"7.4.23\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:62:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\symfony\\translation\";}s:29:\"symfony/translation-contracts\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:29:\"symfony/translation-contracts\";s:10:\"\0*\0version\";s:5:\"3.8.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:72:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\symfony\\translation-contracts\";}s:11:\"symfony/uid\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:11:\"symfony/uid\";s:10:\"\0*\0version\";s:6:\"7.4.21\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:54:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\symfony\\uid\";}s:18:\"symfony/var-dumper\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:18:\"symfony/var-dumper\";s:10:\"\0*\0version\";s:6:\"7.4.22\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:61:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\symfony\\var-dumper\";}s:33:\"tijsverkoyen/css-to-inline-styles\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:33:\"tijsverkoyen/css-to-inline-styles\";s:10:\"\0*\0version\";s:5:\"2.4.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:76:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\tijsverkoyen\\css-to-inline-styles\";}s:16:\"vlucas/phpdotenv\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:16:\"vlucas/phpdotenv\";s:10:\"\0*\0version\";s:5:\"5.8.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:59:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\vlucas\\phpdotenv\";}s:19:\"voku/portable-ascii\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:19:\"voku/portable-ascii\";s:10:\"\0*\0version\";s:5:\"2.1.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:62:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\voku\\portable-ascii\";}s:15:\"composer/semver\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:15:\"composer/semver\";s:10:\"\0*\0version\";s:5:\"3.6.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:58:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\composer\\semver\";}s:14:\"fakerphp/faker\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:14:\"fakerphp/faker\";s:10:\"\0*\0version\";s:6:\"1.24.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:1;s:13:\"\0*\0constraint\";s:5:\"^1.23\";s:7:\"\0*\0path\";s:57:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\fakerphp\\faker\";}s:11:\"filp/whoops\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:11:\"filp/whoops\";s:10:\"\0*\0version\";s:6:\"2.19.2\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:54:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\filp\\whoops\";}s:21:\"hamcrest/hamcrest-php\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:21:\"hamcrest/hamcrest-php\";s:10:\"\0*\0version\";s:5:\"3.0.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:64:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\hamcrest\\hamcrest-php\";}s:22:\"laravel/agent-detector\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:22:\"laravel/agent-detector\";s:10:\"\0*\0version\";s:5:\"2.0.5\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:65:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\laravel\\agent-detector\";}s:13:\"laravel/boost\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:13:\"laravel/boost\";s:10:\"\0*\0version\";s:6:\"2.10.4\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:1;s:13:\"\0*\0constraint\";s:5:\"^2.10\";s:7:\"\0*\0path\";s:56:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\laravel\\boost\";}s:11:\"laravel/mcp\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:11:\"laravel/mcp\";s:10:\"\0*\0version\";s:5:\"1.1.2\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:54:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\laravel\\mcp\";}s:12:\"laravel/pail\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:12:\"laravel/pail\";s:10:\"\0*\0version\";s:5:\"1.2.7\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:1;s:13:\"\0*\0constraint\";s:6:\"^1.2.5\";s:7:\"\0*\0path\";s:55:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\laravel\\pail\";}s:11:\"laravel/pao\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:11:\"laravel/pao\";s:10:\"\0*\0version\";s:5:\"1.1.5\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:1;s:13:\"\0*\0constraint\";s:6:\"^1.0.6\";s:7:\"\0*\0path\";s:54:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\laravel\\pao\";}s:12:\"laravel/pint\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:12:\"laravel/pint\";s:10:\"\0*\0version\";s:6:\"1.32.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:1;s:13:\"\0*\0constraint\";s:5:\"^1.27\";s:7:\"\0*\0path\";s:55:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\laravel\\pint\";}s:14:\"laravel/roster\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:14:\"laravel/roster\";s:10:\"\0*\0version\";s:5:\"1.0.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:57:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\laravel\\roster\";}s:15:\"mockery/mockery\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:15:\"mockery/mockery\";s:10:\"\0*\0version\";s:6:\"1.6.15\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:1;s:13:\"\0*\0constraint\";s:4:\"^1.6\";s:7:\"\0*\0path\";s:58:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\mockery\\mockery\";}s:17:\"myclabs/deep-copy\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:17:\"myclabs/deep-copy\";s:10:\"\0*\0version\";s:6:\"1.14.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:60:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\myclabs\\deep-copy\";}s:20:\"nunomaduro/collision\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:20:\"nunomaduro/collision\";s:10:\"\0*\0version\";s:5:\"8.9.5\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:1;s:13:\"\0*\0constraint\";s:4:\"^8.6\";s:7:\"\0*\0path\";s:63:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\nunomaduro\\collision\";}s:16:\"phar-io/manifest\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:16:\"phar-io/manifest\";s:10:\"\0*\0version\";s:5:\"2.0.4\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:59:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\phar-io\\manifest\";}s:15:\"phar-io/version\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:15:\"phar-io/version\";s:10:\"\0*\0version\";s:5:\"3.2.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:58:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\phar-io\\version\";}s:25:\"phpunit/php-code-coverage\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:25:\"phpunit/php-code-coverage\";s:10:\"\0*\0version\";s:6:\"12.5.8\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:68:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\phpunit\\php-code-coverage\";}s:25:\"phpunit/php-file-iterator\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:25:\"phpunit/php-file-iterator\";s:10:\"\0*\0version\";s:5:\"6.0.2\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:68:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\phpunit\\php-file-iterator\";}s:19:\"phpunit/php-invoker\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:19:\"phpunit/php-invoker\";s:10:\"\0*\0version\";s:5:\"6.0.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:62:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\phpunit\\php-invoker\";}s:25:\"phpunit/php-text-template\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:25:\"phpunit/php-text-template\";s:10:\"\0*\0version\";s:5:\"5.0.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:68:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\phpunit\\php-text-template\";}s:17:\"phpunit/php-timer\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:17:\"phpunit/php-timer\";s:10:\"\0*\0version\";s:5:\"8.0.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:60:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\phpunit\\php-timer\";}s:15:\"phpunit/phpunit\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:15:\"phpunit/phpunit\";s:10:\"\0*\0version\";s:7:\"12.5.43\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:1;s:13:\"\0*\0constraint\";s:8:\"^12.5.12\";s:7:\"\0*\0path\";s:58:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\phpunit\\phpunit\";}s:20:\"sebastian/cli-parser\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:20:\"sebastian/cli-parser\";s:10:\"\0*\0version\";s:5:\"4.2.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:63:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\sebastian\\cli-parser\";}s:20:\"sebastian/comparator\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:20:\"sebastian/comparator\";s:10:\"\0*\0version\";s:5:\"7.1.8\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:63:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\sebastian\\comparator\";}s:20:\"sebastian/complexity\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:20:\"sebastian/complexity\";s:10:\"\0*\0version\";s:5:\"5.0.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:63:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\sebastian\\complexity\";}s:14:\"sebastian/diff\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:14:\"sebastian/diff\";s:10:\"\0*\0version\";s:5:\"7.0.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:57:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\sebastian\\diff\";}s:21:\"sebastian/environment\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:21:\"sebastian/environment\";s:10:\"\0*\0version\";s:5:\"8.1.2\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:64:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\sebastian\\environment\";}s:18:\"sebastian/exporter\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:18:\"sebastian/exporter\";s:10:\"\0*\0version\";s:5:\"7.0.3\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:61:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\sebastian\\exporter\";}s:22:\"sebastian/global-state\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:22:\"sebastian/global-state\";s:10:\"\0*\0version\";s:5:\"8.0.3\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:65:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\sebastian\\global-state\";}s:23:\"sebastian/lines-of-code\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:23:\"sebastian/lines-of-code\";s:10:\"\0*\0version\";s:5:\"4.0.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:66:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\sebastian\\lines-of-code\";}s:27:\"sebastian/object-enumerator\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:27:\"sebastian/object-enumerator\";s:10:\"\0*\0version\";s:5:\"7.0.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:70:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\sebastian\\object-enumerator\";}s:26:\"sebastian/object-reflector\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:26:\"sebastian/object-reflector\";s:10:\"\0*\0version\";s:5:\"5.0.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:69:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\sebastian\\object-reflector\";}s:27:\"sebastian/recursion-context\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:27:\"sebastian/recursion-context\";s:10:\"\0*\0version\";s:5:\"7.0.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:70:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\sebastian\\recursion-context\";}s:14:\"sebastian/type\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:14:\"sebastian/type\";s:10:\"\0*\0version\";s:5:\"6.0.4\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:57:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\sebastian\\type\";}s:17:\"sebastian/version\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:17:\"sebastian/version\";s:10:\"\0*\0version\";s:5:\"6.0.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:60:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\sebastian\\version\";}s:28:\"staabm/side-effects-detector\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:28:\"staabm/side-effects-detector\";s:10:\"\0*\0version\";s:5:\"1.0.5\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:71:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\staabm\\side-effects-detector\";}s:12:\"symfony/yaml\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:12:\"symfony/yaml\";s:10:\"\0*\0version\";s:6:\"7.4.23\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:55:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\symfony\\yaml\";}s:17:\"theseer/tokenizer\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:17:\"theseer/tokenizer\";s:10:\"\0*\0version\";s:5:\"2.0.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:60:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\vendor\\theseer\\tokenizer\";}}s:11:\"\0*\0packages\";O:32:\"Laravel\\Roster\\PackageCollection\":2:{s:8:\"\0*\0items\";a:116:{i:0;r:5;i:1;r:13;i:2;r:21;i:3;r:29;i:4;r:37;i:5;r:45;i:6;r:53;i:7;r:61;i:8;r:69;i:9;r:77;i:10;r:85;i:11;r:93;i:12;r:101;i:13;r:109;i:14;r:117;i:15;r:125;i:16;r:133;i:17;r:141;i:18;r:149;i:19;r:157;i:20;r:165;i:21;r:173;i:22;r:181;i:23;r:189;i:24;r:197;i:25;r:205;i:26;r:213;i:27;r:221;i:28;r:229;i:29;r:237;i:30;r:245;i:31;r:253;i:32;r:261;i:33;r:269;i:34;r:277;i:35;r:285;i:36;r:293;i:37;r:301;i:38;r:309;i:39;r:317;i:40;r:325;i:41;r:333;i:42;r:341;i:43;r:349;i:44;r:357;i:45;r:365;i:46;r:373;i:47;r:381;i:48;r:389;i:49;r:397;i:50;r:405;i:51;r:413;i:52;r:421;i:53;r:429;i:54;r:437;i:55;r:445;i:56;r:453;i:57;r:461;i:58;r:469;i:59;r:477;i:60;r:485;i:61;r:493;i:62;r:501;i:63;r:509;i:64;r:517;i:65;r:525;i:66;r:533;i:67;r:541;i:68;r:549;i:69;r:557;i:70;r:565;i:71;r:573;i:72;r:581;i:73;r:589;i:74;r:597;i:75;r:605;i:76;r:613;i:77;r:621;i:78;r:629;i:79;r:637;i:80;r:645;i:81;r:653;i:82;r:661;i:83;r:669;i:84;r:677;i:85;r:685;i:86;r:693;i:87;r:701;i:88;r:709;i:89;r:717;i:90;r:725;i:91;r:733;i:92;r:741;i:93;r:749;i:94;r:757;i:95;r:765;i:96;r:773;i:97;r:781;i:98;r:789;i:99;r:797;i:100;r:805;i:101;r:813;i:102;r:821;i:103;r:829;i:104;r:837;i:105;r:845;i:106;r:853;i:107;r:861;i:108;r:869;i:109;r:877;i:110;r:885;i:111;r:893;i:112;r:901;i:113;r:909;i:114;r:917;i:115;r:925;}s:28:\"\0*\0escapeWhenCastingToString\";b:0;}}s:2:\"js\";O:37:\"Laravel\\Roster\\Ecosystems\\JsEcosystem\":3:{s:9:\"\0*\0byName\";a:6:{s:17:\"@tailwindcss/vite\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:17:\"@tailwindcss/vite\";s:10:\"\0*\0version\";s:5:\"4.0.0\";s:9:\"\0*\0source\";E:38:\"Laravel\\Roster\\Enums\\PackageSource:Npm\";s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:1;s:13:\"\0*\0constraint\";s:6:\"^4.0.0\";s:7:\"\0*\0path\";s:66:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\node_modules\\@tailwindcss\\vite\";}s:12:\"concurrently\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:12:\"concurrently\";s:10:\"\0*\0version\";s:6:\"10.0.3\";s:9:\"\0*\0source\";r:1057;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:1;s:13:\"\0*\0constraint\";s:7:\"^10.0.3\";s:7:\"\0*\0path\";s:61:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\node_modules\\concurrently\";}s:19:\"laravel-vite-plugin\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:19:\"laravel-vite-plugin\";s:10:\"\0*\0version\";s:3:\"3.1\";s:9:\"\0*\0source\";r:1057;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:1;s:13:\"\0*\0constraint\";s:4:\"^3.1\";s:7:\"\0*\0path\";s:68:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\node_modules\\laravel-vite-plugin\";}s:11:\"tailwindcss\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:11:\"tailwindcss\";s:10:\"\0*\0version\";s:5:\"4.0.0\";s:9:\"\0*\0source\";r:1057;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:1;s:13:\"\0*\0constraint\";s:6:\"^4.0.0\";s:7:\"\0*\0path\";s:60:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\node_modules\\tailwindcss\";}s:4:\"vite\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:4:\"vite\";s:10:\"\0*\0version\";s:5:\"8.0.0\";s:9:\"\0*\0source\";r:1057;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:1;s:13:\"\0*\0constraint\";s:6:\"^8.0.0\";s:7:\"\0*\0path\";s:53:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\node_modules\\vite\";}s:18:\"@laravel/multiplex\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:18:\"@laravel/multiplex\";s:10:\"\0*\0version\";s:5:\"0.4.1\";s:9:\"\0*\0source\";r:1057;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:1;s:13:\"\0*\0constraint\";s:6:\"^0.4.1\";s:7:\"\0*\0path\";s:67:\"C:\\xampp\\htdocs\\Gsenyum-socialevent\\node_modules\\@laravel\\multiplex\";}}s:11:\"\0*\0packages\";O:32:\"Laravel\\Roster\\PackageCollection\":2:{s:8:\"\0*\0items\";a:6:{i:0;r:1054;i:1;r:1062;i:2;r:1070;i:3;r:1078;i:4;r:1086;i:5;r:1094;}s:28:\"\0*\0escapeWhenCastingToString\";b:0;}s:17:\"\0*\0packageManager\";N;}s:6:\"stacks\";O:30:\"Laravel\\Roster\\Support\\EnumSet\":1:{s:8:\"\0*\0cases\";a:1:{i:0;E:32:\"Laravel\\Roster\\Enums\\Stack:Blade\";}}s:21:\"browserTestFrameworks\";O:30:\"Laravel\\Roster\\Support\\EnumSet\":1:{s:8:\"\0*\0cases\";a:0:{}}s:9:\"frontends\";O:30:\"Laravel\\Roster\\Support\\EnumSet\":1:{s:8:\"\0*\0cases\";a:0:{}}s:6:\"agents\";O:30:\"Laravel\\Roster\\Support\\EnumSet\":1:{s:8:\"\0*\0cases\";a:2:{i:0;E:37:\"Laravel\\Roster\\Enums\\Agent:ClaudeCode\";i:1;E:32:\"Laravel\\Roster\\Enums\\Agent:Codex\";}}s:7:\"editors\";O:30:\"Laravel\\Roster\\Support\\EnumSet\":1:{s:8:\"\0*\0cases\";a:0:{}}}', 1794206507),
('laravel-cache-salsa@gmail.com|127.0.0.1', 'i:3;', 1794238492),
('laravel-cache-salsa@gmail.com|127.0.0.1:timer', 'i:1794238492;', 1794238492),
('senyumin_defense_demo_5c785c036466adea360111aa28563bfd556b5fba', 'i:1;', 1794023299),
('senyumin_defense_demo_5c785c036466adea360111aa28563bfd556b5fba:timer', 'i:1794023299;', 1794023299),
('senyumin_defense_demo_89122fa7e221e600481e42e5b098dd3c', 'i:1;', 1794123225),
('senyumin_defense_demo_89122fa7e221e600481e42e5b098dd3c:timer', 'i:1794123225;', 1794123225),
('senyumin_defense_demo_fc11e9bfdb177868d4b302d549c3cce0', 'i:7;', 1794124106),
('senyumin_defense_demo_fc11e9bfdb177868d4b302d549c3cce0:timer', 'i:1794124106;', 1794124106),
('senyumin_defense_demo_hola@gmail.com|127.0.0.1', 'i:1;', 1794039751);
INSERT INTO `cache` (`key`, `value`, `expiration`) VALUES
('senyumin_defense_demo_hola@gmail.com|127.0.0.1:timer', 'i:1794039751;', 1794039751);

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
-- Table structure for table `event_categories`
--

CREATE TABLE `event_categories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `name_key` char(64) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `event_categories`
--

INSERT INTO `event_categories` (`id`, `name`, `name_key`, `created_at`, `updated_at`) VALUES
(1, 'Kuliner & Budaya', '9247c3f8d83c9caf24139b99803c8e096ab531a3f1c3fd29534b5d9cedadb192', '2026-11-09 15:04:59', '2026-11-09 15:04:59'),
(2, 'Pengembangan Diri', 'ccfe79347af950ef959c2c4e88b41f2cfd8cd41687e56d5a0e79f41318392a23', '2026-11-09 15:04:59', '2026-11-09 15:04:59'),
(3, 'Kuliner', 'a8ae5e63dceb6b8f26e7a9e5240d94be276fd6a488e292cebadef96200e047f5', '2026-11-09 15:04:59', '2026-11-09 15:04:59'),
(4, 'Seni & Lokakarya', '46a572f4a74b7d7268763c12184651c129969c568b381d42e4068c93c06d5a00', '2026-11-09 15:04:59', '2026-11-09 15:04:59'),
(5, 'Etiket & Kuliner', '1bd0974a1258ec8fa8feeef41336b388ee40ddb8a6ccfe5779df49f5cf3d0b01', '2026-11-09 15:04:59', '2026-11-09 15:04:59'),
(6, 'Kebugaran', 'e786ede319a8889f981112b90c176976d8efc0a7301bb5fecf908b84afdde4e0', '2026-11-09 15:36:01', '2026-11-09 15:36:01');

-- --------------------------------------------------------

--
-- Table structure for table `event_expenses`
--

CREATE TABLE `event_expenses` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `reference` varchar(40) NOT NULL,
  `event_schedule_id` bigint(20) UNSIGNED NOT NULL,
  `event_schedule_cost_id` bigint(20) UNSIGNED DEFAULT NULL,
  `estimate_name` varchar(150) DEFAULT NULL,
  `estimate_amount` bigint(20) UNSIGNED DEFAULT NULL,
  `description` varchar(1000) NOT NULL,
  `paid_on` date NOT NULL,
  `amount` bigint(20) UNSIGNED NOT NULL,
  `expense_account_id` bigint(20) UNSIGNED NOT NULL,
  `funding_account_id` bigint(20) UNSIGNED NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'draft',
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `posted_by` bigint(20) UNSIGNED DEFAULT NULL,
  `posted_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `event_expenses`
--

INSERT INTO `event_expenses` (`id`, `reference`, `event_schedule_id`, `event_schedule_cost_id`, `estimate_name`, `estimate_amount`, `description`, `paid_on`, `amount`, `expense_account_id`, `funding_account_id`, `status`, `created_by`, `posted_by`, `posted_at`, `created_at`, `updated_at`) VALUES
(1, 'BEB-2611-92659FC9F576ED0E', 2, NULL, NULL, NULL, 'Konsumsi peserta — fixture demo', '2026-11-06', 600000, 9, 2, 'posted', 1, 1, '2026-11-07 10:44:32', '2026-11-07 03:44:32', '2026-11-07 03:44:32'),
(2, 'BEB-2611-B38C0D72D2713B35', 2, NULL, NULL, NULL, 'Promosi acara — fixture demo', '2026-11-06', 100000, 10, 2, 'posted', 1, 1, '2026-11-07 10:44:32', '2026-11-07 03:44:32', '2026-11-07 03:44:32'),
(3, 'OCT2026-BEB-20261001-1', 3, 1, 'Honor trainer', 950000, 'OCT2026-FIXTURE — Honor trainer / 2026-10-01', '2026-10-01', 900000, 6, 2, 'posted', 1, 1, '2026-10-01 21:05:00', '2026-10-01 14:00:00', '2026-11-07 07:24:46'),
(4, 'OCT2026-BEB-20261001-2', 3, 2, 'Sewa alat', 570000, 'OCT2026-FIXTURE — Sewa alat / 2026-10-01', '2026-10-01', 540000, 7, 2, 'posted', 1, 1, '2026-10-01 21:06:00', '2026-10-01 14:01:00', '2026-11-07 07:24:46'),
(5, 'OCT2026-BEB-20261001-3', 3, 3, 'Konsumsi peserta', 380000, 'OCT2026-FIXTURE — Konsumsi peserta / 2026-10-01', '2026-10-01', 360000, 9, 2, 'posted', 1, 1, '2026-10-01 21:07:00', '2026-10-01 14:02:00', '2026-11-07 07:24:46'),
(6, 'OCT2026-BEB-20261001-4', 3, 4, 'Promosi acara', 150000, 'OCT2026-FIXTURE — Promosi acara / 2026-10-01', '2026-10-01', 120000, 10, 2, 'posted', 1, 1, '2026-10-01 21:08:00', '2026-10-01 14:03:00', '2026-11-07 07:24:46'),
(7, 'OCT2026-BEB-20261001-5', 3, 5, 'Administrasi acara', 100000, 'OCT2026-FIXTURE — Administrasi acara / 2026-10-01', '2026-10-01', 80000, 11, 2, 'posted', 1, 1, '2026-10-01 21:09:00', '2026-10-01 14:04:00', '2026-11-07 07:24:46'),
(8, 'OCT2026-BEB-20261003-1', 4, 6, 'Honor trainer', 1100000, 'OCT2026-FIXTURE — Honor trainer / 2026-10-03', '2026-10-03', 1050000, 6, 2, 'posted', 1, 1, '2026-10-03 13:05:00', '2026-10-03 06:00:00', '2026-11-07 07:24:46'),
(9, 'OCT2026-BEB-20261003-2', 4, 7, 'Sewa alat', 660000, 'OCT2026-FIXTURE — Sewa alat / 2026-10-03', '2026-10-03', 630000, 7, 2, 'posted', 1, 1, '2026-10-03 13:06:00', '2026-10-03 06:01:00', '2026-11-07 07:24:46'),
(10, 'OCT2026-BEB-20261003-3', 4, 8, 'Konsumsi peserta', 440000, 'OCT2026-FIXTURE — Konsumsi peserta / 2026-10-03', '2026-10-03', 420000, 9, 2, 'posted', 1, 1, '2026-10-03 13:07:00', '2026-10-03 06:02:00', '2026-11-07 07:24:46'),
(11, 'OCT2026-BEB-20261003-4', 4, 9, 'Promosi acara', 180000, 'OCT2026-FIXTURE — Promosi acara / 2026-10-03', '2026-10-03', 150000, 10, 2, 'posted', 1, 1, '2026-10-03 13:08:00', '2026-10-03 06:03:00', '2026-11-07 07:24:46'),
(12, 'OCT2026-BEB-20261003-5', 4, 10, 'Administrasi acara', 120000, 'OCT2026-FIXTURE — Administrasi acara / 2026-10-03', '2026-10-03', 100000, 11, 2, 'posted', 1, 1, '2026-10-03 13:09:00', '2026-10-03 06:04:00', '2026-11-07 07:24:46'),
(13, 'OCT2026-BEB-20261008-1', 5, 11, 'Honor trainer', 1250000, 'OCT2026-FIXTURE — Honor trainer / 2026-10-08', '2026-10-08', 1200000, 6, 2, 'posted', 1, 1, '2026-10-08 21:05:00', '2026-10-08 14:00:00', '2026-11-07 07:24:47'),
(14, 'OCT2026-BEB-20261008-2', 5, 12, 'Sewa alat', 750000, 'OCT2026-FIXTURE — Sewa alat / 2026-10-08', '2026-10-08', 720000, 7, 2, 'posted', 1, 1, '2026-10-08 21:06:00', '2026-10-08 14:01:00', '2026-11-07 07:24:47'),
(15, 'OCT2026-BEB-20261008-3', 5, 13, 'Konsumsi peserta', 500000, 'OCT2026-FIXTURE — Konsumsi peserta / 2026-10-08', '2026-10-08', 480000, 9, 2, 'posted', 1, 1, '2026-10-08 21:07:00', '2026-10-08 14:02:00', '2026-11-07 07:24:47'),
(16, 'OCT2026-BEB-20261008-4', 5, 14, 'Promosi acara', 210000, 'OCT2026-FIXTURE — Promosi acara / 2026-10-08', '2026-10-08', 180000, 10, 2, 'posted', 1, 1, '2026-10-08 21:08:00', '2026-10-08 14:03:00', '2026-11-07 07:24:47'),
(17, 'OCT2026-BEB-20261008-5', 5, 15, 'Administrasi acara', 140000, 'OCT2026-FIXTURE — Administrasi acara / 2026-10-08', '2026-10-08', 120000, 11, 2, 'posted', 1, 1, '2026-10-08 21:09:00', '2026-10-08 14:04:00', '2026-11-07 07:24:47'),
(18, 'OCT2026-BEB-20261010-1', 6, 16, 'Honor trainer', 1050000, 'OCT2026-FIXTURE — Honor trainer / 2026-10-10', '2026-10-10', 1000000, 6, 2, 'posted', 1, 1, '2026-10-10 13:05:00', '2026-10-10 06:00:00', '2026-11-07 07:24:48'),
(19, 'OCT2026-BEB-20261010-2', 6, 17, 'Sewa alat', 630000, 'OCT2026-FIXTURE — Sewa alat / 2026-10-10', '2026-10-10', 600000, 7, 2, 'posted', 1, 1, '2026-10-10 13:06:00', '2026-10-10 06:01:00', '2026-11-07 07:24:48'),
(20, 'OCT2026-BEB-20261010-3', 6, 18, 'Konsumsi peserta', 420000, 'OCT2026-FIXTURE — Konsumsi peserta / 2026-10-10', '2026-10-10', 400000, 9, 2, 'posted', 1, 1, '2026-10-10 13:07:00', '2026-10-10 06:02:00', '2026-11-07 07:24:48'),
(21, 'OCT2026-BEB-20261010-4', 6, 19, 'Promosi acara', 180000, 'OCT2026-FIXTURE — Promosi acara / 2026-10-10', '2026-10-10', 150000, 10, 2, 'posted', 1, 1, '2026-10-10 13:08:00', '2026-10-10 06:03:00', '2026-11-07 07:24:48'),
(22, 'OCT2026-BEB-20261010-5', 6, 20, 'Administrasi acara', 120000, 'OCT2026-FIXTURE — Administrasi acara / 2026-10-10', '2026-10-10', 100000, 11, 2, 'posted', 1, 1, '2026-10-10 13:09:00', '2026-10-10 06:04:00', '2026-11-07 07:24:48'),
(23, 'OCT2026-BEB-20261015-1', 7, 21, 'Honor trainer', 1000000, 'OCT2026-FIXTURE — Honor trainer / 2026-10-15', '2026-10-15', 950000, 6, 2, 'posted', 1, 1, '2026-10-15 21:05:00', '2026-10-15 14:00:00', '2026-11-07 07:24:48'),
(24, 'OCT2026-BEB-20261015-2', 7, 22, 'Sewa alat', 600000, 'OCT2026-FIXTURE — Sewa alat / 2026-10-15', '2026-10-15', 570000, 7, 2, 'posted', 1, 1, '2026-10-15 21:06:00', '2026-10-15 14:01:00', '2026-11-07 07:24:48'),
(25, 'OCT2026-BEB-20261015-3', 7, 23, 'Konsumsi peserta', 400000, 'OCT2026-FIXTURE — Konsumsi peserta / 2026-10-15', '2026-10-15', 380000, 9, 2, 'posted', 1, 1, '2026-10-15 21:07:00', '2026-10-15 14:02:00', '2026-11-07 07:24:48'),
(26, 'OCT2026-BEB-20261015-4', 7, 24, 'Promosi acara', 162000, 'OCT2026-FIXTURE — Promosi acara / 2026-10-15', '2026-10-15', 132000, 10, 2, 'posted', 1, 1, '2026-10-15 21:08:00', '2026-10-15 14:03:00', '2026-11-07 07:24:49'),
(27, 'OCT2026-BEB-20261015-5', 7, 25, 'Administrasi acara', 108000, 'OCT2026-FIXTURE — Administrasi acara / 2026-10-15', '2026-10-15', 88000, 11, 2, 'posted', 1, 1, '2026-10-15 21:09:00', '2026-10-15 14:04:00', '2026-11-07 07:24:49'),
(28, 'OCT2026-BEB-20261017-1', 8, 26, 'Honor trainer', 1200000, 'OCT2026-FIXTURE — Honor trainer / 2026-10-17', '2026-10-17', 1150000, 6, 2, 'posted', 1, 1, '2026-10-17 13:05:00', '2026-10-17 06:00:00', '2026-11-07 07:24:49'),
(29, 'OCT2026-BEB-20261017-2', 8, 27, 'Sewa alat', 720000, 'OCT2026-FIXTURE — Sewa alat / 2026-10-17', '2026-10-17', 690000, 7, 2, 'posted', 1, 1, '2026-10-17 13:06:00', '2026-10-17 06:01:00', '2026-11-07 07:24:49'),
(30, 'OCT2026-BEB-20261017-3', 8, 28, 'Konsumsi peserta', 480000, 'OCT2026-FIXTURE — Konsumsi peserta / 2026-10-17', '2026-10-17', 460000, 9, 2, 'posted', 1, 1, '2026-10-17 13:07:00', '2026-10-17 06:02:00', '2026-11-07 07:24:49'),
(31, 'OCT2026-BEB-20261017-4', 8, 29, 'Promosi acara', 198000, 'OCT2026-FIXTURE — Promosi acara / 2026-10-17', '2026-10-17', 168000, 10, 2, 'posted', 1, 1, '2026-10-17 13:08:00', '2026-10-17 06:03:00', '2026-11-07 07:24:49'),
(32, 'OCT2026-BEB-20261017-5', 8, 30, 'Administrasi acara', 132000, 'OCT2026-FIXTURE — Administrasi acara / 2026-10-17', '2026-10-17', 112000, 11, 2, 'posted', 1, 1, '2026-10-17 13:09:00', '2026-10-17 06:04:00', '2026-11-07 07:24:49'),
(33, 'OCT2026-BEB-20261022-1', 9, 31, 'Honor trainer', 1350000, 'OCT2026-FIXTURE — Honor trainer / 2026-10-22', '2026-10-22', 1300000, 6, 2, 'posted', 1, 1, '2026-10-22 21:05:00', '2026-10-22 14:00:00', '2026-11-07 07:24:50'),
(34, 'OCT2026-BEB-20261022-2', 9, 32, 'Sewa alat', 810000, 'OCT2026-FIXTURE — Sewa alat / 2026-10-22', '2026-10-22', 780000, 7, 2, 'posted', 1, 1, '2026-10-22 21:06:00', '2026-10-22 14:01:00', '2026-11-07 07:24:50'),
(35, 'OCT2026-BEB-20261022-3', 9, 33, 'Konsumsi peserta', 540000, 'OCT2026-FIXTURE — Konsumsi peserta / 2026-10-22', '2026-10-22', 520000, 9, 2, 'posted', 1, 1, '2026-10-22 21:07:00', '2026-10-22 14:02:00', '2026-11-07 07:24:50'),
(36, 'OCT2026-BEB-20261022-4', 9, 34, 'Promosi acara', 222000, 'OCT2026-FIXTURE — Promosi acara / 2026-10-22', '2026-10-22', 192000, 10, 2, 'posted', 1, 1, '2026-10-22 21:08:00', '2026-10-22 14:03:00', '2026-11-07 07:24:50'),
(37, 'OCT2026-BEB-20261022-5', 9, 35, 'Administrasi acara', 148000, 'OCT2026-FIXTURE — Administrasi acara / 2026-10-22', '2026-10-22', 128000, 11, 2, 'posted', 1, 1, '2026-10-22 21:09:00', '2026-10-22 14:04:00', '2026-11-07 07:24:50'),
(38, 'OCT2026-BEB-20261024-1', 10, 36, 'Honor trainer', 900000, 'OCT2026-FIXTURE — Honor trainer / 2026-10-24', '2026-10-24', 850000, 6, 2, 'posted', 1, 1, '2026-10-24 13:05:00', '2026-10-24 06:00:00', '2026-11-07 07:24:50'),
(39, 'OCT2026-BEB-20261024-2', 10, 37, 'Sewa alat', 540000, 'OCT2026-FIXTURE — Sewa alat / 2026-10-24', '2026-10-24', 510000, 7, 2, 'posted', 1, 1, '2026-10-24 13:06:00', '2026-10-24 06:01:00', '2026-11-07 07:24:50'),
(40, 'OCT2026-BEB-20261024-3', 10, 38, 'Konsumsi peserta', 360000, 'OCT2026-FIXTURE — Konsumsi peserta / 2026-10-24', '2026-10-24', 340000, 9, 2, 'posted', 1, 1, '2026-10-24 13:07:00', '2026-10-24 06:02:00', '2026-11-07 07:24:50'),
(41, 'OCT2026-BEB-20261024-4', 10, 39, 'Promosi acara', 150000, 'OCT2026-FIXTURE — Promosi acara / 2026-10-24', '2026-10-24', 120000, 10, 2, 'posted', 1, 1, '2026-10-24 13:08:00', '2026-10-24 06:03:00', '2026-11-07 07:24:50'),
(42, 'OCT2026-BEB-20261024-5', 10, 40, 'Administrasi acara', 100000, 'OCT2026-FIXTURE — Administrasi acara / 2026-10-24', '2026-10-24', 80000, 11, 2, 'posted', 1, 1, '2026-10-24 13:09:00', '2026-10-24 06:04:00', '2026-11-07 07:24:50'),
(43, 'BEB-2611-91F735F50C136097', 11, 41, 'Trainee', 4000000, 'Trainee', '2026-11-10', 4000000, 6, 1, 'posted', 3, 3, '2026-11-10 12:13:17', '2026-11-10 05:13:07', '2026-11-10 05:13:17');

-- --------------------------------------------------------

--
-- Table structure for table `event_masters`
--

CREATE TABLE `event_masters` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(200) NOT NULL,
  `category` varchar(100) NOT NULL,
  `description` text NOT NULL,
  `image` varchar(255) NOT NULL DEFAULT 'images/events/gala.jpg',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `event_category_id` bigint(20) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `event_masters`
--

INSERT INTO `event_masters` (`id`, `title`, `category`, `description`, `image`, `created_at`, `updated_at`, `event_category_id`) VALUES
(1, 'Sed molestiae praesentium soluta ut.', 'Kuliner & Budaya', 'Sint veniam aut tempora ut debitis omnis nostrum amet. Officiis pariatur sit iste consequatur. Dolorem unde itaque laboriosam voluptatibus voluptatem ex.', 'images/events/gala.jpg', '2026-11-07 03:44:30', '2026-11-07 03:44:30', 1),
(2, 'Rem ipsa eum.', 'Kuliner & Budaya', 'Voluptatem omnis omnis amet quasi. Quia qui labore excepturi dolorem excepturi facilis minima. Nulla totam mollitia qui fugit earum. Velit quis et sed minima distinctio sed nihil.', 'storage/event-masters/mdz4B3R9riUl3I8vev9mINyg4SPr3i7YSb1XydF2.jpg', '2026-11-07 03:44:30', '2026-11-09 15:53:54', 1),
(3, 'Public Speaking Workshop', 'Pengembangan Diri', 'OCT2026-FIXTURE — Lokakarya fiktif di Grand Senyum Hotel untuk latihan dan demo tugas akhir. Bukan penjualan atau pembayaran live.', 'images/events/workshop.jpg', '2026-11-07 07:24:45', '2026-11-07 07:24:45', 2),
(4, 'Coffee Brewing Class', 'Kuliner', 'OCT2026-FIXTURE — Lokakarya fiktif di Grand Senyum Hotel untuk latihan dan demo tugas akhir. Bukan penjualan atau pembayaran live.', 'images/events/dining.jpg', '2026-11-07 07:24:45', '2026-11-07 07:24:45', 3),
(5, 'Creative Flower Arrangement', 'Seni & Lokakarya', 'OCT2026-FIXTURE — Lokakarya fiktif di Grand Senyum Hotel untuk latihan dan demo tugas akhir. Bukan penjualan atau pembayaran live.', 'images/events/workshop.jpg', '2026-11-07 07:24:45', '2026-11-07 07:24:45', 4),
(6, 'Table Manners Class', 'Etiket & Kuliner', 'OCT2026-FIXTURE — Lokakarya fiktif di Grand Senyum Hotel untuk latihan dan demo tugas akhir. Bukan penjualan atau pembayaran live.', 'images/events/dining.jpg', '2026-11-07 07:24:45', '2026-11-07 07:24:45', 5),
(7, 'Pilates', 'Kebugaran', 'Acara Kebugaran yang di pimpin oleh trainee internasional', 'storage/event-masters/EEJQTDtNnx0m4J3szAz1iSVCAgUlnzvKCHyiVEE1.jpg', '2026-11-09 15:40:57', '2026-11-09 15:40:57', 6);

-- --------------------------------------------------------

--
-- Table structure for table `event_master_costs`
--

CREATE TABLE `event_master_costs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `event_master_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `amount` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `event_master_costs`
--

INSERT INTO `event_master_costs` (`id`, `event_master_id`, `name`, `amount`, `created_at`, `updated_at`) VALUES
(1, 3, 'Honor trainer', 950000, '2026-11-07 07:24:45', '2026-11-07 07:24:45'),
(2, 3, 'Sewa alat', 570000, '2026-11-07 07:24:45', '2026-11-07 07:24:45'),
(3, 3, 'Konsumsi peserta', 380000, '2026-11-07 07:24:45', '2026-11-07 07:24:45'),
(4, 3, 'Promosi acara', 150000, '2026-11-07 07:24:45', '2026-11-07 07:24:45'),
(5, 3, 'Administrasi acara', 100000, '2026-11-07 07:24:45', '2026-11-07 07:24:45'),
(6, 4, 'Honor trainer', 1100000, '2026-11-07 07:24:45', '2026-11-07 07:24:45'),
(7, 4, 'Sewa alat', 660000, '2026-11-07 07:24:45', '2026-11-07 07:24:45'),
(8, 4, 'Konsumsi peserta', 440000, '2026-11-07 07:24:45', '2026-11-07 07:24:45'),
(9, 4, 'Promosi acara', 180000, '2026-11-07 07:24:45', '2026-11-07 07:24:45'),
(10, 4, 'Administrasi acara', 120000, '2026-11-07 07:24:45', '2026-11-07 07:24:45'),
(11, 5, 'Honor trainer', 1250000, '2026-11-07 07:24:45', '2026-11-07 07:24:45'),
(12, 5, 'Sewa alat', 750000, '2026-11-07 07:24:45', '2026-11-07 07:24:45'),
(13, 5, 'Konsumsi peserta', 500000, '2026-11-07 07:24:45', '2026-11-07 07:24:45'),
(14, 5, 'Promosi acara', 210000, '2026-11-07 07:24:45', '2026-11-07 07:24:45'),
(15, 5, 'Administrasi acara', 140000, '2026-11-07 07:24:45', '2026-11-07 07:24:45'),
(16, 6, 'Honor trainer', 1050000, '2026-11-07 07:24:45', '2026-11-07 07:24:45'),
(17, 6, 'Sewa alat', 630000, '2026-11-07 07:24:45', '2026-11-07 07:24:45'),
(18, 6, 'Konsumsi peserta', 420000, '2026-11-07 07:24:45', '2026-11-07 07:24:45'),
(19, 6, 'Promosi acara', 180000, '2026-11-07 07:24:45', '2026-11-07 07:24:45'),
(20, 6, 'Administrasi acara', 120000, '2026-11-07 07:24:45', '2026-11-07 07:24:45'),
(21, 7, 'Trainee', 4000000, '2026-11-09 15:40:57', '2026-11-09 15:40:57'),
(22, 7, 'Konsumsi Peserta', 500000, '2026-11-09 15:40:57', '2026-11-09 15:40:57'),
(23, 7, 'Promosi Acara', 200000, '2026-11-09 15:40:57', '2026-11-09 15:40:57'),
(24, 7, 'Administrasi Hotel', 100000, '2026-11-09 15:40:57', '2026-11-09 15:40:57');

-- --------------------------------------------------------

--
-- Table structure for table `event_schedules`
--

CREATE TABLE `event_schedules` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `event_master_id` bigint(20) UNSIGNED NOT NULL,
  `slug` varchar(255) NOT NULL,
  `title` varchar(200) NOT NULL,
  `category` varchar(100) NOT NULL,
  `description` text NOT NULL,
  `image` varchar(255) NOT NULL,
  `date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `location` varchar(200) NOT NULL,
  `price` bigint(20) UNSIGNED NOT NULL,
  `capacity` int(10) UNSIGNED NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'draft',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `occurred_on` date DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `completed_by` bigint(20) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `event_schedules`
--

INSERT INTO `event_schedules` (`id`, `event_master_id`, `slug`, `title`, `category`, `description`, `image`, `date`, `start_time`, `end_time`, `location`, `price`, `capacity`, `status`, `created_at`, `updated_at`, `occurred_on`, `completed_at`, `completed_by`) VALUES
(1, 1, 'demo-sandbox-gala', 'Demo Reservasi Sandbox — Gala Budaya', 'Kuliner & Budaya', 'Data sintetis untuk demo reservasi tiga peserta dan pembayaran Sandbox. Tidak masuk pembukuan operasional.', 'images/events/gala.jpg', '2026-11-14', '18:00:00', '21:00:00', 'Ballroom Senyum', 100000, 30, 'published', '2026-11-07 03:44:30', '2026-11-07 03:44:30', NULL, NULL, NULL),
(2, 2, 'demo-laporan-social-event', 'Demo Laporan — Fixture Social Event', 'Kuliner & Budaya', 'Angka laporan sintetis pada database demo terpisah. Bukan transaksi Production atau hasil pembayaran Sandbox.', 'images/events/gala.jpg', '2026-11-06', '13:00:00', '15:00:00', 'Ballroom Senyum', 350000, 80, 'closed', '2026-11-07 03:44:30', '2026-11-07 03:44:32', '2026-11-06', '2026-11-07 10:44:32', 1),
(3, 3, 'demo-oktober-2026-2026-10-01', 'Public Speaking Workshop', 'Pengembangan Diri', 'OCT2026-FIXTURE — Lokakarya fiktif di Grand Senyum Hotel untuk latihan dan demo tugas akhir. Bukan penjualan atau pembayaran live.', 'images/events/workshop.jpg', '2026-10-01', '18:00:00', '20:00:00', 'Ruang Cempaka — Grand Senyum Hotel', 150000, 30, 'closed', '2026-11-07 07:24:45', '2026-11-07 07:24:46', '2026-10-01', '2026-10-01 20:30:00', 1),
(4, 4, 'demo-oktober-2026-2026-10-03', 'Coffee Brewing Class', 'Kuliner', 'OCT2026-FIXTURE — Lokakarya fiktif di Grand Senyum Hotel untuk latihan dan demo tugas akhir. Bukan penjualan atau pembayaran live.', 'images/events/dining.jpg', '2026-10-03', '09:00:00', '12:00:00', 'Senyum Coffee Lounge — Grand Senyum Hotel', 200000, 30, 'closed', '2026-11-07 07:24:46', '2026-11-07 07:24:46', '2026-10-03', '2026-10-03 12:30:00', 1),
(5, 5, 'demo-oktober-2026-2026-10-08', 'Creative Flower Arrangement', 'Seni & Lokakarya', 'OCT2026-FIXTURE — Lokakarya fiktif di Grand Senyum Hotel untuk latihan dan demo tugas akhir. Bukan penjualan atau pembayaran live.', 'images/events/workshop.jpg', '2026-10-08', '18:00:00', '20:00:00', 'Ruang Melati — Grand Senyum Hotel', 250000, 30, 'closed', '2026-11-07 07:24:46', '2026-11-07 07:24:47', '2026-10-08', '2026-10-08 20:30:00', 1),
(6, 6, 'demo-oktober-2026-2026-10-10', 'Table Manners Class', 'Etiket & Kuliner', 'OCT2026-FIXTURE — Lokakarya fiktif di Grand Senyum Hotel untuk latihan dan demo tugas akhir. Bukan penjualan atau pembayaran live.', 'images/events/dining.jpg', '2026-10-10', '09:00:00', '12:00:00', 'Restoran Senyum — Grand Senyum Hotel', 175000, 30, 'closed', '2026-11-07 07:24:47', '2026-11-07 07:24:48', '2026-10-10', '2026-10-10 12:30:00', 1),
(7, 3, 'demo-oktober-2026-2026-10-15', 'Public Speaking Workshop', 'Pengembangan Diri', 'OCT2026-FIXTURE — Lokakarya fiktif di Grand Senyum Hotel untuk latihan dan demo tugas akhir. Bukan penjualan atau pembayaran live.', 'images/events/workshop.jpg', '2026-10-15', '18:00:00', '20:00:00', 'Ruang Cempaka — Grand Senyum Hotel', 150000, 30, 'closed', '2026-11-07 07:24:48', '2026-11-07 07:24:48', '2026-10-15', '2026-10-15 20:30:00', 1),
(8, 4, 'demo-oktober-2026-2026-10-17', 'Coffee Brewing Class', 'Kuliner', 'OCT2026-FIXTURE — Lokakarya fiktif di Grand Senyum Hotel untuk latihan dan demo tugas akhir. Bukan penjualan atau pembayaran live.', 'images/events/dining.jpg', '2026-10-17', '09:00:00', '12:00:00', 'Senyum Coffee Lounge — Grand Senyum Hotel', 200000, 30, 'closed', '2026-11-07 07:24:49', '2026-11-07 07:24:49', '2026-10-17', '2026-10-17 12:30:00', 1),
(9, 5, 'demo-oktober-2026-2026-10-22', 'Creative Flower Arrangement', 'Seni & Lokakarya', 'OCT2026-FIXTURE — Lokakarya fiktif di Grand Senyum Hotel untuk latihan dan demo tugas akhir. Bukan penjualan atau pembayaran live.', 'images/events/workshop.jpg', '2026-10-22', '18:00:00', '20:00:00', 'Ruang Melati — Grand Senyum Hotel', 250000, 30, 'closed', '2026-11-07 07:24:49', '2026-11-07 07:24:50', '2026-10-22', '2026-10-22 20:30:00', 1),
(10, 6, 'demo-oktober-2026-2026-10-24', 'Table Manners Class', 'Etiket & Kuliner', 'OCT2026-FIXTURE — Lokakarya fiktif di Grand Senyum Hotel untuk latihan dan demo tugas akhir. Bukan penjualan atau pembayaran live.', 'images/events/dining.jpg', '2026-10-24', '09:00:00', '12:00:00', 'Restoran Senyum — Grand Senyum Hotel', 175000, 30, 'closed', '2026-11-07 07:24:50', '2026-11-07 07:24:50', '2026-10-24', '2026-10-24 12:30:00', 1),
(11, 7, 'pilates-6885df48-0c73-4cd3-abfa-41099502d02b', 'Pilates', 'Kebugaran', 'Acara Kebugaran yang di pimpin oleh trainee internasional', 'storage/event-masters/EEJQTDtNnx0m4J3szAz1iSVCAgUlnzvKCHyiVEE1.jpg', '2026-11-11', '10:00:00', '11:00:00', 'Ballroom grand senyum', 400000, 35, 'published', '2026-11-09 15:42:30', '2026-11-09 15:42:40', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `event_schedule_costs`
--

CREATE TABLE `event_schedule_costs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `event_schedule_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `amount` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `event_schedule_costs`
--

INSERT INTO `event_schedule_costs` (`id`, `event_schedule_id`, `name`, `amount`, `created_at`, `updated_at`) VALUES
(1, 3, 'Honor trainer', 950000, '2026-11-07 07:24:45', '2026-11-07 07:24:45'),
(2, 3, 'Sewa alat', 570000, '2026-11-07 07:24:45', '2026-11-07 07:24:45'),
(3, 3, 'Konsumsi peserta', 380000, '2026-11-07 07:24:45', '2026-11-07 07:24:45'),
(4, 3, 'Promosi acara', 150000, '2026-11-07 07:24:45', '2026-11-07 07:24:45'),
(5, 3, 'Administrasi acara', 100000, '2026-11-07 07:24:45', '2026-11-07 07:24:45'),
(6, 4, 'Honor trainer', 1100000, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(7, 4, 'Sewa alat', 660000, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(8, 4, 'Konsumsi peserta', 440000, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(9, 4, 'Promosi acara', 180000, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(10, 4, 'Administrasi acara', 120000, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(11, 5, 'Honor trainer', 1250000, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(12, 5, 'Sewa alat', 750000, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(13, 5, 'Konsumsi peserta', 500000, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(14, 5, 'Promosi acara', 210000, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(15, 5, 'Administrasi acara', 140000, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(16, 6, 'Honor trainer', 1050000, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(17, 6, 'Sewa alat', 630000, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(18, 6, 'Konsumsi peserta', 420000, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(19, 6, 'Promosi acara', 180000, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(20, 6, 'Administrasi acara', 120000, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(21, 7, 'Honor trainer', 1000000, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(22, 7, 'Sewa alat', 600000, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(23, 7, 'Konsumsi peserta', 400000, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(24, 7, 'Promosi acara', 162000, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(25, 7, 'Administrasi acara', 108000, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(26, 8, 'Honor trainer', 1200000, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(27, 8, 'Sewa alat', 720000, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(28, 8, 'Konsumsi peserta', 480000, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(29, 8, 'Promosi acara', 198000, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(30, 8, 'Administrasi acara', 132000, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(31, 9, 'Honor trainer', 1350000, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(32, 9, 'Sewa alat', 810000, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(33, 9, 'Konsumsi peserta', 540000, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(34, 9, 'Promosi acara', 222000, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(35, 9, 'Administrasi acara', 148000, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(36, 10, 'Honor trainer', 900000, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(37, 10, 'Sewa alat', 540000, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(38, 10, 'Konsumsi peserta', 360000, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(39, 10, 'Promosi acara', 150000, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(40, 10, 'Administrasi acara', 100000, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(41, 11, 'Trainee', 4000000, '2026-11-09 15:42:30', '2026-11-09 15:42:30'),
(42, 11, 'Konsumsi Peserta', 500000, '2026-11-09 15:42:30', '2026-11-09 15:42:30'),
(43, 11, 'Promosi Acara', 200000, '2026-11-09 15:42:30', '2026-11-09 15:42:30'),
(44, 11, 'Administrasi Hotel', 100000, '2026-11-09 15:42:30', '2026-11-09 15:42:30');

-- --------------------------------------------------------

--
-- Table structure for table `failed_jobs`
--

CREATE TABLE `failed_jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `uuid` varchar(255) NOT NULL,
  `connection` varchar(255) NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `jobs`
--

CREATE TABLE `jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` smallint(5) UNSIGNED NOT NULL,
  `reserved_at` int(10) UNSIGNED DEFAULT NULL,
  `available_at` int(10) UNSIGNED NOT NULL,
  `created_at` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `job_batches`
--

CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `journal_entries`
--

CREATE TABLE `journal_entries` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `reference` varchar(40) NOT NULL,
  `event_expense_id` bigint(20) UNSIGNED DEFAULT NULL,
  `event_schedule_id` bigint(20) UNSIGNED DEFAULT NULL,
  `entry_date` date NOT NULL,
  `description` varchar(1000) NOT NULL,
  `posted_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `kind` varchar(20) NOT NULL DEFAULT 'expense',
  `reservation_id` bigint(20) UNSIGNED DEFAULT NULL,
  `payment_attempt_id` bigint(20) UNSIGNED DEFAULT NULL,
  `advance_journal_id` bigint(20) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `journal_entries`
--

INSERT INTO `journal_entries` (`id`, `reference`, `event_expense_id`, `event_schedule_id`, `entry_date`, `description`, `posted_by`, `created_at`, `updated_at`, `kind`, `reservation_id`, `payment_attempt_id`, `advance_journal_id`) VALUES
(1, 'JM-20261104-960B9398B317748A', NULL, 2, '2026-11-04', 'Penerimaan uang muka — GS-2611-51B6C888596D1F0E', NULL, '2026-11-07 03:44:31', '2026-11-07 03:44:31', 'advance', 1, 1, NULL),
(2, 'JP-20261106-BE14A112E03F7A7C', NULL, 2, '2026-11-06', 'Pengakuan pendapatan Social Event — GS-2611-51B6C888596D1F0E', 1, '2026-11-07 03:44:32', '2026-11-07 03:44:32', 'revenue', 1, 1, 1),
(3, 'JB-2611-B3750400951A1B7A', 1, 2, '2026-11-06', 'Konsumsi peserta — fixture demo', 1, '2026-11-07 03:44:32', '2026-11-07 03:44:32', 'expense', NULL, NULL, NULL),
(4, 'JB-2611-0BDA45974D328728', 2, 2, '2026-11-06', 'Promosi acara — fixture demo', 1, '2026-11-07 03:44:32', '2026-11-07 03:44:32', 'expense', NULL, NULL, NULL),
(5, 'OCT2026-OPENING-BANK', NULL, NULL, '2026-09-29', 'OCT2026-FIXTURE — Saldo awal Bank Rp25.000.000; lawan Ekuitas Saldo Awal Demo. Bukan penerimaan pelanggan.', 1, '2026-09-29 01:00:00', '2026-11-07 07:24:45', 'demo_opening', NULL, NULL, NULL),
(6, 'JM-20260930-20D323B24BE04340', NULL, 3, '2026-09-30', 'Penerimaan uang muka — GS-2609-7D0FCF8123924241', NULL, '2026-11-07 07:24:45', '2026-11-07 07:24:45', 'advance', 3, 3, NULL),
(7, 'JM-20260930-BE07ED4600C3193C', NULL, 3, '2026-09-30', 'Penerimaan uang muka — GS-2609-C9C03A8DD7F20252', NULL, '2026-11-07 07:24:45', '2026-11-07 07:24:45', 'advance', 4, 4, NULL),
(8, 'JM-20260930-F2A09CC396CC4E16', NULL, 3, '2026-09-30', 'Penerimaan uang muka — GS-2609-8F8B01E447A0F2C4', NULL, '2026-11-07 07:24:45', '2026-11-07 07:24:45', 'advance', 5, 5, NULL),
(9, 'JM-20260930-FEC7D669731844D4', NULL, 3, '2026-09-30', 'Penerimaan uang muka — GS-2609-C49656DF35C8C0E3', NULL, '2026-11-07 07:24:45', '2026-11-07 07:24:45', 'advance', 6, 6, NULL),
(10, 'JM-20260930-42AD7DC6C5F05C74', NULL, 3, '2026-09-30', 'Penerimaan uang muka — GS-2609-1146CA31C6B4C3D3', NULL, '2026-11-07 07:24:45', '2026-11-07 07:24:45', 'advance', 7, 7, NULL),
(11, 'JM-20260930-3FF0AE890CBBD244', NULL, 3, '2026-09-30', 'Penerimaan uang muka — GS-2609-79B77AD39DBA767F', NULL, '2026-11-07 07:24:45', '2026-11-07 07:24:45', 'advance', 8, 8, NULL),
(12, 'JM-20260930-54328AE01F666765', NULL, 3, '2026-09-30', 'Penerimaan uang muka — GS-2609-27FB2B3FC6B542EA', NULL, '2026-11-07 07:24:45', '2026-11-07 07:24:45', 'advance', 9, 9, NULL),
(13, 'JM-20260930-E8157EECC4BD8FFE', NULL, 3, '2026-09-30', 'Penerimaan uang muka — GS-2609-626931DADDC0FD75', NULL, '2026-11-07 07:24:45', '2026-11-07 07:24:45', 'advance', 10, 10, NULL),
(14, 'JP-20261001-762FB465A2F80255', NULL, 3, '2026-10-01', 'Pengakuan pendapatan Social Event — GS-2609-7D0FCF8123924241', 1, '2026-11-07 07:24:45', '2026-11-07 07:24:45', 'revenue', 3, 3, 6),
(15, 'JP-20261001-204DAD68C40A0CED', NULL, 3, '2026-10-01', 'Pengakuan pendapatan Social Event — GS-2609-C9C03A8DD7F20252', 1, '2026-11-07 07:24:45', '2026-11-07 07:24:45', 'revenue', 4, 4, 7),
(16, 'JP-20261001-2A8D4AA7FA2CE228', NULL, 3, '2026-10-01', 'Pengakuan pendapatan Social Event — GS-2609-8F8B01E447A0F2C4', 1, '2026-11-07 07:24:46', '2026-11-07 07:24:46', 'revenue', 5, 5, 8),
(17, 'JP-20261001-3372E687D9725283', NULL, 3, '2026-10-01', 'Pengakuan pendapatan Social Event — GS-2609-C49656DF35C8C0E3', 1, '2026-11-07 07:24:46', '2026-11-07 07:24:46', 'revenue', 6, 6, 9),
(18, 'JP-20261001-8F25C771CD70FDC6', NULL, 3, '2026-10-01', 'Pengakuan pendapatan Social Event — GS-2609-1146CA31C6B4C3D3', 1, '2026-11-07 07:24:46', '2026-11-07 07:24:46', 'revenue', 7, 7, 10),
(19, 'JP-20261001-FBDA174776B21741', NULL, 3, '2026-10-01', 'Pengakuan pendapatan Social Event — GS-2609-79B77AD39DBA767F', 1, '2026-11-07 07:24:46', '2026-11-07 07:24:46', 'revenue', 8, 8, 11),
(20, 'JP-20261001-6F2879F8A191B00B', NULL, 3, '2026-10-01', 'Pengakuan pendapatan Social Event — GS-2609-27FB2B3FC6B542EA', 1, '2026-11-07 07:24:46', '2026-11-07 07:24:46', 'revenue', 9, 9, 12),
(21, 'JP-20261001-0A10A07F1E7512C2', NULL, 3, '2026-10-01', 'Pengakuan pendapatan Social Event — GS-2609-626931DADDC0FD75', 1, '2026-11-07 07:24:46', '2026-11-07 07:24:46', 'revenue', 10, 10, 13),
(22, 'JB-2611-646F3C930F81D03A', 3, 3, '2026-10-01', 'OCT2026-FIXTURE — Honor trainer / 2026-10-01', 1, '2026-11-07 07:24:46', '2026-11-07 07:24:46', 'expense', NULL, NULL, NULL),
(23, 'JB-2611-8CC41D62E446FAE2', 4, 3, '2026-10-01', 'OCT2026-FIXTURE — Sewa alat / 2026-10-01', 1, '2026-11-07 07:24:46', '2026-11-07 07:24:46', 'expense', NULL, NULL, NULL),
(24, 'JB-2611-A0058BA750F24851', 5, 3, '2026-10-01', 'OCT2026-FIXTURE — Konsumsi peserta / 2026-10-01', 1, '2026-11-07 07:24:46', '2026-11-07 07:24:46', 'expense', NULL, NULL, NULL),
(25, 'JB-2611-A429A22AB1CCA369', 6, 3, '2026-10-01', 'OCT2026-FIXTURE — Promosi acara / 2026-10-01', 1, '2026-11-07 07:24:46', '2026-11-07 07:24:46', 'expense', NULL, NULL, NULL),
(26, 'JB-2611-6DB23E1CD0E5E72B', 7, 3, '2026-10-01', 'OCT2026-FIXTURE — Administrasi acara / 2026-10-01', 1, '2026-11-07 07:24:46', '2026-11-07 07:24:46', 'expense', NULL, NULL, NULL),
(27, 'JM-20261002-E966DA289FA6C339', NULL, 4, '2026-10-02', 'Penerimaan uang muka — GS-2610-826389CA66A1B7CD', NULL, '2026-11-07 07:24:46', '2026-11-07 07:24:46', 'advance', 11, 11, NULL),
(28, 'JM-20261002-44F91492BF65D99D', NULL, 4, '2026-10-02', 'Penerimaan uang muka — GS-2610-44D289F458FA314E', NULL, '2026-11-07 07:24:46', '2026-11-07 07:24:46', 'advance', 12, 12, NULL),
(29, 'JM-20261002-0DC726738622EE8D', NULL, 4, '2026-10-02', 'Penerimaan uang muka — GS-2610-782AE9B7A40F1551', NULL, '2026-11-07 07:24:46', '2026-11-07 07:24:46', 'advance', 13, 13, NULL),
(30, 'JM-20261002-911C748329FC5113', NULL, 4, '2026-10-02', 'Penerimaan uang muka — GS-2610-347DFD70DCC0F75E', NULL, '2026-11-07 07:24:46', '2026-11-07 07:24:46', 'advance', 14, 14, NULL),
(31, 'JM-20261002-B609600893109100', NULL, 4, '2026-10-02', 'Penerimaan uang muka — GS-2610-BCC50CA8226A4515', NULL, '2026-11-07 07:24:46', '2026-11-07 07:24:46', 'advance', 15, 15, NULL),
(32, 'JM-20261002-7AEE0E0C288F21E7', NULL, 4, '2026-10-02', 'Penerimaan uang muka — GS-2610-6058087B260DD5D3', NULL, '2026-11-07 07:24:46', '2026-11-07 07:24:46', 'advance', 16, 16, NULL),
(33, 'JM-20261002-412830630E54CC31', NULL, 4, '2026-10-02', 'Penerimaan uang muka — GS-2610-E4FC89DD9973443E', NULL, '2026-11-07 07:24:46', '2026-11-07 07:24:46', 'advance', 17, 17, NULL),
(34, 'JM-20261002-B3BFDE98A5581B5D', NULL, 4, '2026-10-02', 'Penerimaan uang muka — GS-2610-9B2356B171A7A755', NULL, '2026-11-07 07:24:46', '2026-11-07 07:24:46', 'advance', 18, 18, NULL),
(35, 'JP-20261003-A270AEF929B329E1', NULL, 4, '2026-10-03', 'Pengakuan pendapatan Social Event — GS-2610-826389CA66A1B7CD', 1, '2026-11-07 07:24:46', '2026-11-07 07:24:46', 'revenue', 11, 11, 27),
(36, 'JP-20261003-FBC4F311C1FD57C5', NULL, 4, '2026-10-03', 'Pengakuan pendapatan Social Event — GS-2610-44D289F458FA314E', 1, '2026-11-07 07:24:46', '2026-11-07 07:24:46', 'revenue', 12, 12, 28),
(37, 'JP-20261003-BB695D160F2D4B69', NULL, 4, '2026-10-03', 'Pengakuan pendapatan Social Event — GS-2610-782AE9B7A40F1551', 1, '2026-11-07 07:24:46', '2026-11-07 07:24:46', 'revenue', 13, 13, 29),
(38, 'JP-20261003-266E78EFB3B3DEFD', NULL, 4, '2026-10-03', 'Pengakuan pendapatan Social Event — GS-2610-347DFD70DCC0F75E', 1, '2026-11-07 07:24:46', '2026-11-07 07:24:46', 'revenue', 14, 14, 30),
(39, 'JP-20261003-E043F5EAFC92AED7', NULL, 4, '2026-10-03', 'Pengakuan pendapatan Social Event — GS-2610-BCC50CA8226A4515', 1, '2026-11-07 07:24:46', '2026-11-07 07:24:46', 'revenue', 15, 15, 31),
(40, 'JP-20261003-315868E0DBC8598E', NULL, 4, '2026-10-03', 'Pengakuan pendapatan Social Event — GS-2610-6058087B260DD5D3', 1, '2026-11-07 07:24:46', '2026-11-07 07:24:46', 'revenue', 16, 16, 32),
(41, 'JP-20261003-D435A5127FA95D57', NULL, 4, '2026-10-03', 'Pengakuan pendapatan Social Event — GS-2610-E4FC89DD9973443E', 1, '2026-11-07 07:24:46', '2026-11-07 07:24:46', 'revenue', 17, 17, 33),
(42, 'JP-20261003-3A2459D0D77862D9', NULL, 4, '2026-10-03', 'Pengakuan pendapatan Social Event — GS-2610-9B2356B171A7A755', 1, '2026-11-07 07:24:46', '2026-11-07 07:24:46', 'revenue', 18, 18, 34),
(43, 'JB-2611-1BAE31500B085634', 8, 4, '2026-10-03', 'OCT2026-FIXTURE — Honor trainer / 2026-10-03', 1, '2026-11-07 07:24:46', '2026-11-07 07:24:46', 'expense', NULL, NULL, NULL),
(44, 'JB-2611-779B702AEB39BCCE', 9, 4, '2026-10-03', 'OCT2026-FIXTURE — Sewa alat / 2026-10-03', 1, '2026-11-07 07:24:46', '2026-11-07 07:24:46', 'expense', NULL, NULL, NULL),
(45, 'JB-2611-2805862C3034E75F', 10, 4, '2026-10-03', 'OCT2026-FIXTURE — Konsumsi peserta / 2026-10-03', 1, '2026-11-07 07:24:46', '2026-11-07 07:24:46', 'expense', NULL, NULL, NULL),
(46, 'JB-2611-0D336553A17E8E57', 11, 4, '2026-10-03', 'OCT2026-FIXTURE — Promosi acara / 2026-10-03', 1, '2026-11-07 07:24:46', '2026-11-07 07:24:46', 'expense', NULL, NULL, NULL),
(47, 'JB-2611-360E719732E8EDB6', 12, 4, '2026-10-03', 'OCT2026-FIXTURE — Administrasi acara / 2026-10-03', 1, '2026-11-07 07:24:46', '2026-11-07 07:24:46', 'expense', NULL, NULL, NULL),
(48, 'JM-20261007-94CA7271242FC8C6', NULL, 5, '2026-10-07', 'Penerimaan uang muka — GS-2610-9EA63FD4B0F39972', NULL, '2026-11-07 07:24:47', '2026-11-07 07:24:47', 'advance', 19, 19, NULL),
(49, 'JM-20261007-AFF7C7516C57D697', NULL, 5, '2026-10-07', 'Penerimaan uang muka — GS-2610-499E461B1555C693', NULL, '2026-11-07 07:24:47', '2026-11-07 07:24:47', 'advance', 20, 20, NULL),
(50, 'JM-20261007-F544F285ED067131', NULL, 5, '2026-10-07', 'Penerimaan uang muka — GS-2610-0ECF747CC6114EA8', NULL, '2026-11-07 07:24:47', '2026-11-07 07:24:47', 'advance', 21, 21, NULL),
(51, 'JM-20261007-262A43F3F0039112', NULL, 5, '2026-10-07', 'Penerimaan uang muka — GS-2610-B361CEC2B4A71D88', NULL, '2026-11-07 07:24:47', '2026-11-07 07:24:47', 'advance', 22, 22, NULL),
(52, 'JM-20261007-7B69754CBB03EACB', NULL, 5, '2026-10-07', 'Penerimaan uang muka — GS-2610-3C9E134F6CDD74B0', NULL, '2026-11-07 07:24:47', '2026-11-07 07:24:47', 'advance', 23, 23, NULL),
(53, 'JM-20261007-82F1338EAB1F9E3F', NULL, 5, '2026-10-07', 'Penerimaan uang muka — GS-2610-7D0BBB1DFD22E569', NULL, '2026-11-07 07:24:47', '2026-11-07 07:24:47', 'advance', 24, 24, NULL),
(54, 'JM-20261007-4936664F650F7B1D', NULL, 5, '2026-10-07', 'Penerimaan uang muka — GS-2610-47F1E57D69ED6EFD', NULL, '2026-11-07 07:24:47', '2026-11-07 07:24:47', 'advance', 25, 25, NULL),
(55, 'JP-20261008-F805A43CF7952B0B', NULL, 5, '2026-10-08', 'Pengakuan pendapatan Social Event — GS-2610-9EA63FD4B0F39972', 1, '2026-11-07 07:24:47', '2026-11-07 07:24:47', 'revenue', 19, 19, 48),
(56, 'JP-20261008-CC8C836A30504456', NULL, 5, '2026-10-08', 'Pengakuan pendapatan Social Event — GS-2610-499E461B1555C693', 1, '2026-11-07 07:24:47', '2026-11-07 07:24:47', 'revenue', 20, 20, 49),
(57, 'JP-20261008-C9F7FD5AD2B9D8F3', NULL, 5, '2026-10-08', 'Pengakuan pendapatan Social Event — GS-2610-0ECF747CC6114EA8', 1, '2026-11-07 07:24:47', '2026-11-07 07:24:47', 'revenue', 21, 21, 50),
(58, 'JP-20261008-EA5C150A7D1F52D7', NULL, 5, '2026-10-08', 'Pengakuan pendapatan Social Event — GS-2610-B361CEC2B4A71D88', 1, '2026-11-07 07:24:47', '2026-11-07 07:24:47', 'revenue', 22, 22, 51),
(59, 'JP-20261008-3DCDC2E31F649E9F', NULL, 5, '2026-10-08', 'Pengakuan pendapatan Social Event — GS-2610-3C9E134F6CDD74B0', 1, '2026-11-07 07:24:47', '2026-11-07 07:24:47', 'revenue', 23, 23, 52),
(60, 'JP-20261008-91B9304E5783EEA3', NULL, 5, '2026-10-08', 'Pengakuan pendapatan Social Event — GS-2610-7D0BBB1DFD22E569', 1, '2026-11-07 07:24:47', '2026-11-07 07:24:47', 'revenue', 24, 24, 53),
(61, 'JP-20261008-AF0D49FFEC901E56', NULL, 5, '2026-10-08', 'Pengakuan pendapatan Social Event — GS-2610-47F1E57D69ED6EFD', 1, '2026-11-07 07:24:47', '2026-11-07 07:24:47', 'revenue', 25, 25, 54),
(62, 'JB-2611-DBF9FC564A2A5878', 13, 5, '2026-10-08', 'OCT2026-FIXTURE — Honor trainer / 2026-10-08', 1, '2026-11-07 07:24:47', '2026-11-07 07:24:47', 'expense', NULL, NULL, NULL),
(63, 'JB-2611-B1F0A4AB178BF09A', 14, 5, '2026-10-08', 'OCT2026-FIXTURE — Sewa alat / 2026-10-08', 1, '2026-11-07 07:24:47', '2026-11-07 07:24:47', 'expense', NULL, NULL, NULL),
(64, 'JB-2611-09022D090A4DB2B9', 15, 5, '2026-10-08', 'OCT2026-FIXTURE — Konsumsi peserta / 2026-10-08', 1, '2026-11-07 07:24:47', '2026-11-07 07:24:47', 'expense', NULL, NULL, NULL),
(65, 'JB-2611-02B204F6405D14F6', 16, 5, '2026-10-08', 'OCT2026-FIXTURE — Promosi acara / 2026-10-08', 1, '2026-11-07 07:24:47', '2026-11-07 07:24:47', 'expense', NULL, NULL, NULL),
(66, 'JB-2611-96E8CEDF695BDE52', 17, 5, '2026-10-08', 'OCT2026-FIXTURE — Administrasi acara / 2026-10-08', 1, '2026-11-07 07:24:47', '2026-11-07 07:24:47', 'expense', NULL, NULL, NULL),
(67, 'JM-20261009-02C57B565A7D6B01', NULL, 6, '2026-10-09', 'Penerimaan uang muka — GS-2610-086F891D2EEE49A1', NULL, '2026-11-07 07:24:47', '2026-11-07 07:24:47', 'advance', 26, 26, NULL),
(68, 'JM-20261009-D786A6CBCAABBF9C', NULL, 6, '2026-10-09', 'Penerimaan uang muka — GS-2610-70CE2F85D183FA9C', NULL, '2026-11-07 07:24:47', '2026-11-07 07:24:47', 'advance', 27, 27, NULL),
(69, 'JM-20261009-C73F7EE7810B1F86', NULL, 6, '2026-10-09', 'Penerimaan uang muka — GS-2610-E053958BF01C8B18', NULL, '2026-11-07 07:24:47', '2026-11-07 07:24:47', 'advance', 28, 28, NULL),
(70, 'JM-20261009-DC0FAE0ABD63E225', NULL, 6, '2026-10-09', 'Penerimaan uang muka — GS-2610-B0B03E4F7A1A6F74', NULL, '2026-11-07 07:24:47', '2026-11-07 07:24:47', 'advance', 29, 29, NULL),
(71, 'JM-20261009-9380EAFD92BCB018', NULL, 6, '2026-10-09', 'Penerimaan uang muka — GS-2610-396C2580A151BB4F', NULL, '2026-11-07 07:24:47', '2026-11-07 07:24:47', 'advance', 30, 30, NULL),
(72, 'JM-20261009-143EC1BC8F4B6439', NULL, 6, '2026-10-09', 'Penerimaan uang muka — GS-2610-68072C33421D2FEE', NULL, '2026-11-07 07:24:47', '2026-11-07 07:24:47', 'advance', 31, 31, NULL),
(73, 'JM-20261009-8A1A85040FE27619', NULL, 6, '2026-10-09', 'Penerimaan uang muka — GS-2610-30FA36CED73DB5BA', NULL, '2026-11-07 07:24:47', '2026-11-07 07:24:47', 'advance', 32, 32, NULL),
(74, 'JM-20261009-EA3CB104A55CE412', NULL, 6, '2026-10-09', 'Penerimaan uang muka — GS-2610-370F0A1B1CD3A553', NULL, '2026-11-07 07:24:47', '2026-11-07 07:24:47', 'advance', 33, 33, NULL),
(75, 'JP-20261010-9F80D27E50820617', NULL, 6, '2026-10-10', 'Pengakuan pendapatan Social Event — GS-2610-086F891D2EEE49A1', 1, '2026-11-07 07:24:47', '2026-11-07 07:24:47', 'revenue', 26, 26, 67),
(76, 'JP-20261010-171F8AFCB16D2355', NULL, 6, '2026-10-10', 'Pengakuan pendapatan Social Event — GS-2610-70CE2F85D183FA9C', 1, '2026-11-07 07:24:47', '2026-11-07 07:24:47', 'revenue', 27, 27, 68),
(77, 'JP-20261010-7333F8DB529159F5', NULL, 6, '2026-10-10', 'Pengakuan pendapatan Social Event — GS-2610-E053958BF01C8B18', 1, '2026-11-07 07:24:47', '2026-11-07 07:24:47', 'revenue', 28, 28, 69),
(78, 'JP-20261010-0D8B9C0D5CF2F356', NULL, 6, '2026-10-10', 'Pengakuan pendapatan Social Event — GS-2610-B0B03E4F7A1A6F74', 1, '2026-11-07 07:24:48', '2026-11-07 07:24:48', 'revenue', 29, 29, 70),
(79, 'JP-20261010-BD9335CBAD92C970', NULL, 6, '2026-10-10', 'Pengakuan pendapatan Social Event — GS-2610-396C2580A151BB4F', 1, '2026-11-07 07:24:48', '2026-11-07 07:24:48', 'revenue', 30, 30, 71),
(80, 'JP-20261010-5BDA38545D1DECA4', NULL, 6, '2026-10-10', 'Pengakuan pendapatan Social Event — GS-2610-68072C33421D2FEE', 1, '2026-11-07 07:24:48', '2026-11-07 07:24:48', 'revenue', 31, 31, 72),
(81, 'JP-20261010-7F4E7E790CBB85FD', NULL, 6, '2026-10-10', 'Pengakuan pendapatan Social Event — GS-2610-30FA36CED73DB5BA', 1, '2026-11-07 07:24:48', '2026-11-07 07:24:48', 'revenue', 32, 32, 73),
(82, 'JP-20261010-94B827D0351EC1B2', NULL, 6, '2026-10-10', 'Pengakuan pendapatan Social Event — GS-2610-370F0A1B1CD3A553', 1, '2026-11-07 07:24:48', '2026-11-07 07:24:48', 'revenue', 33, 33, 74),
(83, 'JB-2611-BF87D537D7DDC831', 18, 6, '2026-10-10', 'OCT2026-FIXTURE — Honor trainer / 2026-10-10', 1, '2026-11-07 07:24:48', '2026-11-07 07:24:48', 'expense', NULL, NULL, NULL),
(84, 'JB-2611-1612EC97FD81F84D', 19, 6, '2026-10-10', 'OCT2026-FIXTURE — Sewa alat / 2026-10-10', 1, '2026-11-07 07:24:48', '2026-11-07 07:24:48', 'expense', NULL, NULL, NULL),
(85, 'JB-2611-45972BCF5391E5D7', 20, 6, '2026-10-10', 'OCT2026-FIXTURE — Konsumsi peserta / 2026-10-10', 1, '2026-11-07 07:24:48', '2026-11-07 07:24:48', 'expense', NULL, NULL, NULL),
(86, 'JB-2611-E06CAD837657FF01', 21, 6, '2026-10-10', 'OCT2026-FIXTURE — Promosi acara / 2026-10-10', 1, '2026-11-07 07:24:48', '2026-11-07 07:24:48', 'expense', NULL, NULL, NULL),
(87, 'JB-2611-D80F01E304AD200A', 22, 6, '2026-10-10', 'OCT2026-FIXTURE — Administrasi acara / 2026-10-10', 1, '2026-11-07 07:24:48', '2026-11-07 07:24:48', 'expense', NULL, NULL, NULL),
(88, 'JM-20261014-D89E508C590004AF', NULL, 7, '2026-10-14', 'Penerimaan uang muka — GS-2610-4A2169F6BA43F731', NULL, '2026-11-07 07:24:48', '2026-11-07 07:24:48', 'advance', 34, 34, NULL),
(89, 'JM-20261014-52DD3E44C574B8B7', NULL, 7, '2026-10-14', 'Penerimaan uang muka — GS-2610-78D6AF50A8664375', NULL, '2026-11-07 07:24:48', '2026-11-07 07:24:48', 'advance', 35, 35, NULL),
(90, 'JM-20261014-F4B8AB6C7522F47D', NULL, 7, '2026-10-14', 'Penerimaan uang muka — GS-2610-906A4B7061E1894D', NULL, '2026-11-07 07:24:48', '2026-11-07 07:24:48', 'advance', 36, 36, NULL),
(91, 'JM-20261014-34EC06979E46CFDA', NULL, 7, '2026-10-14', 'Penerimaan uang muka — GS-2610-540A892C701B6AF0', NULL, '2026-11-07 07:24:48', '2026-11-07 07:24:48', 'advance', 37, 37, NULL),
(92, 'JM-20261014-364FC9FD42B216FC', NULL, 7, '2026-10-14', 'Penerimaan uang muka — GS-2610-4D93E825F55A0A5D', NULL, '2026-11-07 07:24:48', '2026-11-07 07:24:48', 'advance', 38, 38, NULL),
(93, 'JM-20261014-5CA31448EAC2D038', NULL, 7, '2026-10-14', 'Penerimaan uang muka — GS-2610-73D30D872318687D', NULL, '2026-11-07 07:24:48', '2026-11-07 07:24:48', 'advance', 39, 39, NULL),
(94, 'JM-20261014-79E17E84AD72D375', NULL, 7, '2026-10-14', 'Penerimaan uang muka — GS-2610-B06D33E8A2F38440', NULL, '2026-11-07 07:24:48', '2026-11-07 07:24:48', 'advance', 40, 40, NULL),
(95, 'JM-20261014-2F0B0FA0DD7EFA34', NULL, 7, '2026-10-14', 'Penerimaan uang muka — GS-2610-5FB8C345DA081CD3', NULL, '2026-11-07 07:24:48', '2026-11-07 07:24:48', 'advance', 41, 41, NULL),
(96, 'JM-20261014-93C2F0FF88470C7F', NULL, 7, '2026-10-14', 'Penerimaan uang muka — GS-2610-71F7B56832D38639', NULL, '2026-11-07 07:24:48', '2026-11-07 07:24:48', 'advance', 42, 42, NULL),
(97, 'JM-20261014-573466D3E3F05B72', NULL, 7, '2026-10-14', 'Penerimaan uang muka — GS-2610-2DF62AF35AB48B2B', NULL, '2026-11-07 07:24:48', '2026-11-07 07:24:48', 'advance', 43, 43, NULL),
(98, 'JP-20261015-8CAE16B39F13D672', NULL, 7, '2026-10-15', 'Pengakuan pendapatan Social Event — GS-2610-4A2169F6BA43F731', 1, '2026-11-07 07:24:48', '2026-11-07 07:24:48', 'revenue', 34, 34, 88),
(99, 'JP-20261015-E316F6226EB22807', NULL, 7, '2026-10-15', 'Pengakuan pendapatan Social Event — GS-2610-78D6AF50A8664375', 1, '2026-11-07 07:24:48', '2026-11-07 07:24:48', 'revenue', 35, 35, 89),
(100, 'JP-20261015-508E5DE521101C76', NULL, 7, '2026-10-15', 'Pengakuan pendapatan Social Event — GS-2610-906A4B7061E1894D', 1, '2026-11-07 07:24:48', '2026-11-07 07:24:48', 'revenue', 36, 36, 90),
(101, 'JP-20261015-BEB7AD898304635C', NULL, 7, '2026-10-15', 'Pengakuan pendapatan Social Event — GS-2610-540A892C701B6AF0', 1, '2026-11-07 07:24:48', '2026-11-07 07:24:48', 'revenue', 37, 37, 91),
(102, 'JP-20261015-1011F0C786544D41', NULL, 7, '2026-10-15', 'Pengakuan pendapatan Social Event — GS-2610-4D93E825F55A0A5D', 1, '2026-11-07 07:24:48', '2026-11-07 07:24:48', 'revenue', 38, 38, 92),
(103, 'JP-20261015-BE6C2B79AF23097F', NULL, 7, '2026-10-15', 'Pengakuan pendapatan Social Event — GS-2610-73D30D872318687D', 1, '2026-11-07 07:24:48', '2026-11-07 07:24:48', 'revenue', 39, 39, 93),
(104, 'JP-20261015-42CB01FB60953FA4', NULL, 7, '2026-10-15', 'Pengakuan pendapatan Social Event — GS-2610-B06D33E8A2F38440', 1, '2026-11-07 07:24:48', '2026-11-07 07:24:48', 'revenue', 40, 40, 94),
(105, 'JP-20261015-7ADB47E1022BC8D4', NULL, 7, '2026-10-15', 'Pengakuan pendapatan Social Event — GS-2610-5FB8C345DA081CD3', 1, '2026-11-07 07:24:48', '2026-11-07 07:24:48', 'revenue', 41, 41, 95),
(106, 'JP-20261015-E7516176786D0243', NULL, 7, '2026-10-15', 'Pengakuan pendapatan Social Event — GS-2610-71F7B56832D38639', 1, '2026-11-07 07:24:48', '2026-11-07 07:24:48', 'revenue', 42, 42, 96),
(107, 'JP-20261015-0A0F6B0EE88D01F5', NULL, 7, '2026-10-15', 'Pengakuan pendapatan Social Event — GS-2610-2DF62AF35AB48B2B', 1, '2026-11-07 07:24:48', '2026-11-07 07:24:48', 'revenue', 43, 43, 97),
(108, 'JB-2611-49575FAF76D3FB47', 23, 7, '2026-10-15', 'OCT2026-FIXTURE — Honor trainer / 2026-10-15', 1, '2026-11-07 07:24:48', '2026-11-07 07:24:48', 'expense', NULL, NULL, NULL),
(109, 'JB-2611-3A178C3BEC36C489', 24, 7, '2026-10-15', 'OCT2026-FIXTURE — Sewa alat / 2026-10-15', 1, '2026-11-07 07:24:48', '2026-11-07 07:24:48', 'expense', NULL, NULL, NULL),
(110, 'JB-2611-A8A9E9FEDC8857F6', 25, 7, '2026-10-15', 'OCT2026-FIXTURE — Konsumsi peserta / 2026-10-15', 1, '2026-11-07 07:24:48', '2026-11-07 07:24:48', 'expense', NULL, NULL, NULL),
(111, 'JB-2611-321E8A4255512912', 26, 7, '2026-10-15', 'OCT2026-FIXTURE — Promosi acara / 2026-10-15', 1, '2026-11-07 07:24:49', '2026-11-07 07:24:49', 'expense', NULL, NULL, NULL),
(112, 'JB-2611-706CA1C785886A75', 27, 7, '2026-10-15', 'OCT2026-FIXTURE — Administrasi acara / 2026-10-15', 1, '2026-11-07 07:24:49', '2026-11-07 07:24:49', 'expense', NULL, NULL, NULL),
(113, 'JM-20261016-11B7F2FED66E4D8C', NULL, 8, '2026-10-16', 'Penerimaan uang muka — GS-2610-2DBBB4F20BF90C39', NULL, '2026-11-07 07:24:49', '2026-11-07 07:24:49', 'advance', 44, 44, NULL),
(114, 'JM-20261016-180020AB98653EBD', NULL, 8, '2026-10-16', 'Penerimaan uang muka — GS-2610-A2052972D4AA707C', NULL, '2026-11-07 07:24:49', '2026-11-07 07:24:49', 'advance', 45, 45, NULL),
(115, 'JM-20261016-84F1E785CAF08B9A', NULL, 8, '2026-10-16', 'Penerimaan uang muka — GS-2610-2FBC5279EF274F4E', NULL, '2026-11-07 07:24:49', '2026-11-07 07:24:49', 'advance', 46, 46, NULL),
(116, 'JM-20261016-8ABA255010A00772', NULL, 8, '2026-10-16', 'Penerimaan uang muka — GS-2610-2CED86CA36C458B3', NULL, '2026-11-07 07:24:49', '2026-11-07 07:24:49', 'advance', 47, 47, NULL),
(117, 'JM-20261016-A6967523058C682B', NULL, 8, '2026-10-16', 'Penerimaan uang muka — GS-2610-33455F58E34DDB72', NULL, '2026-11-07 07:24:49', '2026-11-07 07:24:49', 'advance', 48, 48, NULL),
(118, 'JM-20261016-B09D47EC15F8E0C4', NULL, 8, '2026-10-16', 'Penerimaan uang muka — GS-2610-F51E5B6384145E5E', NULL, '2026-11-07 07:24:49', '2026-11-07 07:24:49', 'advance', 49, 49, NULL),
(119, 'JM-20261016-74D716571540F6FB', NULL, 8, '2026-10-16', 'Penerimaan uang muka — GS-2610-B3787BE4DFFDEF1F', NULL, '2026-11-07 07:24:49', '2026-11-07 07:24:49', 'advance', 50, 50, NULL),
(120, 'JM-20261016-95E73E9E0459DB60', NULL, 8, '2026-10-16', 'Penerimaan uang muka — GS-2610-065AD69B17BF5B76', NULL, '2026-11-07 07:24:49', '2026-11-07 07:24:49', 'advance', 51, 51, NULL),
(121, 'JP-20261017-661A42FDC6E12781', NULL, 8, '2026-10-17', 'Pengakuan pendapatan Social Event — GS-2610-2DBBB4F20BF90C39', 1, '2026-11-07 07:24:49', '2026-11-07 07:24:49', 'revenue', 44, 44, 113),
(122, 'JP-20261017-CF0FD7446266F8B9', NULL, 8, '2026-10-17', 'Pengakuan pendapatan Social Event — GS-2610-A2052972D4AA707C', 1, '2026-11-07 07:24:49', '2026-11-07 07:24:49', 'revenue', 45, 45, 114),
(123, 'JP-20261017-7D9AE0201419F0B8', NULL, 8, '2026-10-17', 'Pengakuan pendapatan Social Event — GS-2610-2FBC5279EF274F4E', 1, '2026-11-07 07:24:49', '2026-11-07 07:24:49', 'revenue', 46, 46, 115),
(124, 'JP-20261017-494DC9387D545229', NULL, 8, '2026-10-17', 'Pengakuan pendapatan Social Event — GS-2610-2CED86CA36C458B3', 1, '2026-11-07 07:24:49', '2026-11-07 07:24:49', 'revenue', 47, 47, 116),
(125, 'JP-20261017-E42DF88160A5FC8C', NULL, 8, '2026-10-17', 'Pengakuan pendapatan Social Event — GS-2610-33455F58E34DDB72', 1, '2026-11-07 07:24:49', '2026-11-07 07:24:49', 'revenue', 48, 48, 117),
(126, 'JP-20261017-C20B43CFBE80C526', NULL, 8, '2026-10-17', 'Pengakuan pendapatan Social Event — GS-2610-F51E5B6384145E5E', 1, '2026-11-07 07:24:49', '2026-11-07 07:24:49', 'revenue', 49, 49, 118),
(127, 'JP-20261017-BD283C1BE60FA6EC', NULL, 8, '2026-10-17', 'Pengakuan pendapatan Social Event — GS-2610-B3787BE4DFFDEF1F', 1, '2026-11-07 07:24:49', '2026-11-07 07:24:49', 'revenue', 50, 50, 119),
(128, 'JP-20261017-12910907BF217A6B', NULL, 8, '2026-10-17', 'Pengakuan pendapatan Social Event — GS-2610-065AD69B17BF5B76', 1, '2026-11-07 07:24:49', '2026-11-07 07:24:49', 'revenue', 51, 51, 120),
(129, 'JB-2611-969C1AB568C0BF7B', 28, 8, '2026-10-17', 'OCT2026-FIXTURE — Honor trainer / 2026-10-17', 1, '2026-11-07 07:24:49', '2026-11-07 07:24:49', 'expense', NULL, NULL, NULL),
(130, 'JB-2611-39476A7B1E53FB6C', 29, 8, '2026-10-17', 'OCT2026-FIXTURE — Sewa alat / 2026-10-17', 1, '2026-11-07 07:24:49', '2026-11-07 07:24:49', 'expense', NULL, NULL, NULL),
(131, 'JB-2611-9063FE976C1F6FCC', 30, 8, '2026-10-17', 'OCT2026-FIXTURE — Konsumsi peserta / 2026-10-17', 1, '2026-11-07 07:24:49', '2026-11-07 07:24:49', 'expense', NULL, NULL, NULL),
(132, 'JB-2611-8F6EAE5AE0CB9F94', 31, 8, '2026-10-17', 'OCT2026-FIXTURE — Promosi acara / 2026-10-17', 1, '2026-11-07 07:24:49', '2026-11-07 07:24:49', 'expense', NULL, NULL, NULL),
(133, 'JB-2611-2A25198AB9F9ED43', 32, 8, '2026-10-17', 'OCT2026-FIXTURE — Administrasi acara / 2026-10-17', 1, '2026-11-07 07:24:49', '2026-11-07 07:24:49', 'expense', NULL, NULL, NULL),
(134, 'JM-20261021-819904669FE8B8B0', NULL, 9, '2026-10-21', 'Penerimaan uang muka — GS-2610-0B6E69DF21E20284', NULL, '2026-11-07 07:24:49', '2026-11-07 07:24:49', 'advance', 52, 52, NULL),
(135, 'JM-20261021-B4B6EEDC1218412D', NULL, 9, '2026-10-21', 'Penerimaan uang muka — GS-2610-1E8B008CDF4F8D33', NULL, '2026-11-07 07:24:49', '2026-11-07 07:24:49', 'advance', 53, 53, NULL),
(136, 'JM-20261021-B151E4F4B7F11249', NULL, 9, '2026-10-21', 'Penerimaan uang muka — GS-2610-B72D4CA8BD6C95F7', NULL, '2026-11-07 07:24:49', '2026-11-07 07:24:49', 'advance', 54, 54, NULL),
(137, 'JM-20261021-4C9601B86AB3F86F', NULL, 9, '2026-10-21', 'Penerimaan uang muka — GS-2610-A6EAE8A2D8A960E1', NULL, '2026-11-07 07:24:49', '2026-11-07 07:24:49', 'advance', 55, 55, NULL),
(138, 'JM-20261021-3B282A4EF6C34E2E', NULL, 9, '2026-10-21', 'Penerimaan uang muka — GS-2610-FF52BFF89F164048', NULL, '2026-11-07 07:24:49', '2026-11-07 07:24:49', 'advance', 56, 56, NULL),
(139, 'JM-20261021-891D93D620590577', NULL, 9, '2026-10-21', 'Penerimaan uang muka — GS-2610-E063E018ED2F0BE9', NULL, '2026-11-07 07:24:49', '2026-11-07 07:24:49', 'advance', 57, 57, NULL),
(140, 'JM-20261021-3E984744F10415E1', NULL, 9, '2026-10-21', 'Penerimaan uang muka — GS-2610-43925A3B24191E1A', NULL, '2026-11-07 07:24:49', '2026-11-07 07:24:49', 'advance', 58, 58, NULL),
(141, 'JM-20261021-AC06F4C1BDB5A196', NULL, 9, '2026-10-21', 'Penerimaan uang muka — GS-2610-4CC24EA67B2C9541', NULL, '2026-11-07 07:24:49', '2026-11-07 07:24:49', 'advance', 59, 59, NULL),
(142, 'JP-20261022-52C688D1B8CC937B', NULL, 9, '2026-10-22', 'Pengakuan pendapatan Social Event — GS-2610-0B6E69DF21E20284', 1, '2026-11-07 07:24:49', '2026-11-07 07:24:49', 'revenue', 52, 52, 134),
(143, 'JP-20261022-44F091F0D5D05F43', NULL, 9, '2026-10-22', 'Pengakuan pendapatan Social Event — GS-2610-1E8B008CDF4F8D33', 1, '2026-11-07 07:24:49', '2026-11-07 07:24:49', 'revenue', 53, 53, 135),
(144, 'JP-20261022-9E499FF2B8032563', NULL, 9, '2026-10-22', 'Pengakuan pendapatan Social Event — GS-2610-B72D4CA8BD6C95F7', 1, '2026-11-07 07:24:50', '2026-11-07 07:24:50', 'revenue', 54, 54, 136),
(145, 'JP-20261022-80C776EDEFC0E96A', NULL, 9, '2026-10-22', 'Pengakuan pendapatan Social Event — GS-2610-A6EAE8A2D8A960E1', 1, '2026-11-07 07:24:50', '2026-11-07 07:24:50', 'revenue', 55, 55, 137),
(146, 'JP-20261022-3453B88E525CDAFA', NULL, 9, '2026-10-22', 'Pengakuan pendapatan Social Event — GS-2610-FF52BFF89F164048', 1, '2026-11-07 07:24:50', '2026-11-07 07:24:50', 'revenue', 56, 56, 138),
(147, 'JP-20261022-282857D0A70C0AA1', NULL, 9, '2026-10-22', 'Pengakuan pendapatan Social Event — GS-2610-E063E018ED2F0BE9', 1, '2026-11-07 07:24:50', '2026-11-07 07:24:50', 'revenue', 57, 57, 139),
(148, 'JP-20261022-65365FC7942F2AB9', NULL, 9, '2026-10-22', 'Pengakuan pendapatan Social Event — GS-2610-43925A3B24191E1A', 1, '2026-11-07 07:24:50', '2026-11-07 07:24:50', 'revenue', 58, 58, 140),
(149, 'JP-20261022-29AFFB55409878D8', NULL, 9, '2026-10-22', 'Pengakuan pendapatan Social Event — GS-2610-4CC24EA67B2C9541', 1, '2026-11-07 07:24:50', '2026-11-07 07:24:50', 'revenue', 59, 59, 141),
(150, 'JB-2611-DE419D893F9D4747', 33, 9, '2026-10-22', 'OCT2026-FIXTURE — Honor trainer / 2026-10-22', 1, '2026-11-07 07:24:50', '2026-11-07 07:24:50', 'expense', NULL, NULL, NULL),
(151, 'JB-2611-2056715F69DEFAE7', 34, 9, '2026-10-22', 'OCT2026-FIXTURE — Sewa alat / 2026-10-22', 1, '2026-11-07 07:24:50', '2026-11-07 07:24:50', 'expense', NULL, NULL, NULL),
(152, 'JB-2611-072300646CDEFD65', 35, 9, '2026-10-22', 'OCT2026-FIXTURE — Konsumsi peserta / 2026-10-22', 1, '2026-11-07 07:24:50', '2026-11-07 07:24:50', 'expense', NULL, NULL, NULL),
(153, 'JB-2611-74F5D0DC3CFCE2AA', 36, 9, '2026-10-22', 'OCT2026-FIXTURE — Promosi acara / 2026-10-22', 1, '2026-11-07 07:24:50', '2026-11-07 07:24:50', 'expense', NULL, NULL, NULL),
(154, 'JB-2611-D5FE6582ACA12223', 37, 9, '2026-10-22', 'OCT2026-FIXTURE — Administrasi acara / 2026-10-22', 1, '2026-11-07 07:24:50', '2026-11-07 07:24:50', 'expense', NULL, NULL, NULL),
(155, 'JM-20261023-EA17FE4CE812A7B1', NULL, 10, '2026-10-23', 'Penerimaan uang muka — GS-2610-B9E5F5F3674F10AC', NULL, '2026-11-07 07:24:50', '2026-11-07 07:24:50', 'advance', 60, 60, NULL),
(156, 'JM-20261023-38553AA5D6CBCFD0', NULL, 10, '2026-10-23', 'Penerimaan uang muka — GS-2610-6147783AFC9D310F', NULL, '2026-11-07 07:24:50', '2026-11-07 07:24:50', 'advance', 61, 61, NULL),
(157, 'JM-20261023-EBB968B4E22A25A0', NULL, 10, '2026-10-23', 'Penerimaan uang muka — GS-2610-1C0DD753ACC66193', NULL, '2026-11-07 07:24:50', '2026-11-07 07:24:50', 'advance', 62, 62, NULL),
(158, 'JM-20261023-70CC96779D620E42', NULL, 10, '2026-10-23', 'Penerimaan uang muka — GS-2610-9B579352A20498FB', NULL, '2026-11-07 07:24:50', '2026-11-07 07:24:50', 'advance', 63, 63, NULL),
(159, 'JM-20261023-3F58340B863181B5', NULL, 10, '2026-10-23', 'Penerimaan uang muka — GS-2610-3DA0B52DBDE8740F', NULL, '2026-11-07 07:24:50', '2026-11-07 07:24:50', 'advance', 64, 64, NULL),
(160, 'JM-20261023-35D98A35DB546071', NULL, 10, '2026-10-23', 'Penerimaan uang muka — GS-2610-0A069066B98873FC', NULL, '2026-11-07 07:24:50', '2026-11-07 07:24:50', 'advance', 65, 65, NULL),
(161, 'JM-20261023-5919F21E00DE61C3', NULL, 10, '2026-10-23', 'Penerimaan uang muka — GS-2610-CC71986CB45B2A1A', NULL, '2026-11-07 07:24:50', '2026-11-07 07:24:50', 'advance', 66, 66, NULL),
(162, 'JP-20261024-E883CF1A4B321F23', NULL, 10, '2026-10-24', 'Pengakuan pendapatan Social Event — GS-2610-B9E5F5F3674F10AC', 1, '2026-11-07 07:24:50', '2026-11-07 07:24:50', 'revenue', 60, 60, 155),
(163, 'JP-20261024-0A488FB71371C9E6', NULL, 10, '2026-10-24', 'Pengakuan pendapatan Social Event — GS-2610-6147783AFC9D310F', 1, '2026-11-07 07:24:50', '2026-11-07 07:24:50', 'revenue', 61, 61, 156),
(164, 'JP-20261024-9F798D21D2A55AB2', NULL, 10, '2026-10-24', 'Pengakuan pendapatan Social Event — GS-2610-1C0DD753ACC66193', 1, '2026-11-07 07:24:50', '2026-11-07 07:24:50', 'revenue', 62, 62, 157),
(165, 'JP-20261024-E3FCB6297C6FD112', NULL, 10, '2026-10-24', 'Pengakuan pendapatan Social Event — GS-2610-9B579352A20498FB', 1, '2026-11-07 07:24:50', '2026-11-07 07:24:50', 'revenue', 63, 63, 158),
(166, 'JP-20261024-7A9680EC59E08A09', NULL, 10, '2026-10-24', 'Pengakuan pendapatan Social Event — GS-2610-3DA0B52DBDE8740F', 1, '2026-11-07 07:24:50', '2026-11-07 07:24:50', 'revenue', 64, 64, 159),
(167, 'JP-20261024-2E9240BFF64604C1', NULL, 10, '2026-10-24', 'Pengakuan pendapatan Social Event — GS-2610-0A069066B98873FC', 1, '2026-11-07 07:24:50', '2026-11-07 07:24:50', 'revenue', 65, 65, 160),
(168, 'JP-20261024-CE9E7A6CDA971209', NULL, 10, '2026-10-24', 'Pengakuan pendapatan Social Event — GS-2610-CC71986CB45B2A1A', 1, '2026-11-07 07:24:50', '2026-11-07 07:24:50', 'revenue', 66, 66, 161),
(169, 'JB-2611-E38D8EBD67816AF1', 38, 10, '2026-10-24', 'OCT2026-FIXTURE — Honor trainer / 2026-10-24', 1, '2026-11-07 07:24:50', '2026-11-07 07:24:50', 'expense', NULL, NULL, NULL),
(170, 'JB-2611-ACD1FD28B54A2BB3', 39, 10, '2026-10-24', 'OCT2026-FIXTURE — Sewa alat / 2026-10-24', 1, '2026-11-07 07:24:50', '2026-11-07 07:24:50', 'expense', NULL, NULL, NULL),
(171, 'JB-2611-F2CF90693ADFFB60', 40, 10, '2026-10-24', 'OCT2026-FIXTURE — Konsumsi peserta / 2026-10-24', 1, '2026-11-07 07:24:50', '2026-11-07 07:24:50', 'expense', NULL, NULL, NULL),
(172, 'JB-2611-94BB0182DC4C27CD', 41, 10, '2026-10-24', 'OCT2026-FIXTURE — Promosi acara / 2026-10-24', 1, '2026-11-07 07:24:50', '2026-11-07 07:24:50', 'expense', NULL, NULL, NULL),
(173, 'JB-2611-E0B371C69ED96FDA', 42, 10, '2026-10-24', 'OCT2026-FIXTURE — Administrasi acara / 2026-10-24', 1, '2026-11-07 07:24:50', '2026-11-07 07:24:50', 'expense', NULL, NULL, NULL),
(174, 'JB-2611-34CAD34E3864E8AC', 43, 11, '2026-11-10', 'Trainee', 3, '2026-11-10 05:13:17', '2026-11-10 05:13:17', 'expense', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `journal_lines`
--

CREATE TABLE `journal_lines` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `journal_entry_id` bigint(20) UNSIGNED NOT NULL,
  `position` tinyint(3) UNSIGNED NOT NULL,
  `account_id` bigint(20) UNSIGNED NOT NULL,
  `account_code` varchar(30) NOT NULL,
  `account_name` varchar(150) NOT NULL,
  `account_group` varchar(30) NOT NULL,
  `debit` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `credit` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `journal_lines`
--

INSERT INTO `journal_lines` (`id`, `journal_entry_id`, `position`, `account_id`, `account_code`, `account_name`, `account_group`, `debit`, `credit`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 1000000, 0, '2026-11-07 03:44:31', '2026-11-07 03:44:31'),
(2, 1, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 1000000, '2026-11-07 03:44:31', '2026-11-07 03:44:31'),
(3, 2, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 1000000, 0, '2026-11-07 03:44:32', '2026-11-07 03:44:32'),
(4, 2, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 1000000, '2026-11-07 03:44:32', '2026-11-07 03:44:32'),
(5, 3, 1, 9, '5004', 'Beban Konsumsi Peserta', 'direct_expense', 600000, 0, '2026-11-07 03:44:32', '2026-11-07 03:44:32'),
(6, 3, 2, 2, '1002', 'Bank', 'cash_bank', 0, 600000, '2026-11-07 03:44:32', '2026-11-07 03:44:32'),
(7, 4, 1, 10, '5005', 'Beban Promosi Acara', 'operating_expense', 100000, 0, '2026-11-07 03:44:32', '2026-11-07 03:44:32'),
(8, 4, 2, 2, '1002', 'Bank', 'cash_bank', 0, 100000, '2026-11-07 03:44:32', '2026-11-07 03:44:32'),
(9, 5, 1, 2, '1002', 'Bank', 'cash_bank', 25000000, 0, '2026-11-07 07:24:45', '2026-11-07 07:24:45'),
(10, 5, 2, 12, '3001', 'Ekuitas Saldo Awal Demo', 'demo_equity', 0, 25000000, '2026-11-07 07:24:45', '2026-11-07 07:24:45'),
(11, 6, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 150000, 0, '2026-11-07 07:24:45', '2026-11-07 07:24:45'),
(12, 6, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 150000, '2026-11-07 07:24:45', '2026-11-07 07:24:45'),
(13, 7, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 300000, 0, '2026-11-07 07:24:45', '2026-11-07 07:24:45'),
(14, 7, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 300000, '2026-11-07 07:24:45', '2026-11-07 07:24:45'),
(15, 8, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 450000, 0, '2026-11-07 07:24:45', '2026-11-07 07:24:45'),
(16, 8, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 450000, '2026-11-07 07:24:45', '2026-11-07 07:24:45'),
(17, 9, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 600000, 0, '2026-11-07 07:24:45', '2026-11-07 07:24:45'),
(18, 9, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 600000, '2026-11-07 07:24:45', '2026-11-07 07:24:45'),
(19, 10, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 150000, 0, '2026-11-07 07:24:45', '2026-11-07 07:24:45'),
(20, 10, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 150000, '2026-11-07 07:24:45', '2026-11-07 07:24:45'),
(21, 11, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 300000, 0, '2026-11-07 07:24:45', '2026-11-07 07:24:45'),
(22, 11, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 300000, '2026-11-07 07:24:45', '2026-11-07 07:24:45'),
(23, 12, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 450000, 0, '2026-11-07 07:24:45', '2026-11-07 07:24:45'),
(24, 12, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 450000, '2026-11-07 07:24:45', '2026-11-07 07:24:45'),
(25, 13, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 600000, 0, '2026-11-07 07:24:45', '2026-11-07 07:24:45'),
(26, 13, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 600000, '2026-11-07 07:24:45', '2026-11-07 07:24:45'),
(27, 14, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 150000, 0, '2026-11-07 07:24:45', '2026-11-07 07:24:45'),
(28, 14, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 150000, '2026-11-07 07:24:45', '2026-11-07 07:24:45'),
(29, 15, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 300000, 0, '2026-11-07 07:24:45', '2026-11-07 07:24:45'),
(30, 15, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 300000, '2026-11-07 07:24:45', '2026-11-07 07:24:45'),
(31, 16, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 450000, 0, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(32, 16, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 450000, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(33, 17, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 600000, 0, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(34, 17, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 600000, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(35, 18, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 150000, 0, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(36, 18, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 150000, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(37, 19, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 300000, 0, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(38, 19, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 300000, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(39, 20, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 450000, 0, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(40, 20, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 450000, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(41, 21, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 600000, 0, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(42, 21, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 600000, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(43, 22, 1, 6, '5001', 'Beban Honor Trainer', 'direct_expense', 900000, 0, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(44, 22, 2, 2, '1002', 'Bank', 'cash_bank', 0, 900000, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(45, 23, 1, 7, '5002', 'Beban Sewa Alat', 'direct_expense', 540000, 0, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(46, 23, 2, 2, '1002', 'Bank', 'cash_bank', 0, 540000, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(47, 24, 1, 9, '5004', 'Beban Konsumsi Peserta', 'direct_expense', 360000, 0, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(48, 24, 2, 2, '1002', 'Bank', 'cash_bank', 0, 360000, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(49, 25, 1, 10, '5005', 'Beban Promosi Acara', 'operating_expense', 120000, 0, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(50, 25, 2, 2, '1002', 'Bank', 'cash_bank', 0, 120000, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(51, 26, 1, 11, '5006', 'Beban Administrasi Acara', 'operating_expense', 80000, 0, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(52, 26, 2, 2, '1002', 'Bank', 'cash_bank', 0, 80000, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(53, 27, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 200000, 0, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(54, 27, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 200000, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(55, 28, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 400000, 0, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(56, 28, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 400000, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(57, 29, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 600000, 0, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(58, 29, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 600000, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(59, 30, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 800000, 0, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(60, 30, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 800000, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(61, 31, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 200000, 0, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(62, 31, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 200000, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(63, 32, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 400000, 0, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(64, 32, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 400000, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(65, 33, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 600000, 0, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(66, 33, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 600000, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(67, 34, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 400000, 0, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(68, 34, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 400000, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(69, 35, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 200000, 0, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(70, 35, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 200000, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(71, 36, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 400000, 0, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(72, 36, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 400000, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(73, 37, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 600000, 0, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(74, 37, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 600000, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(75, 38, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 800000, 0, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(76, 38, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 800000, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(77, 39, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 200000, 0, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(78, 39, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 200000, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(79, 40, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 400000, 0, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(80, 40, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 400000, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(81, 41, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 600000, 0, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(82, 41, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 600000, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(83, 42, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 400000, 0, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(84, 42, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 400000, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(85, 43, 1, 6, '5001', 'Beban Honor Trainer', 'direct_expense', 1050000, 0, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(86, 43, 2, 2, '1002', 'Bank', 'cash_bank', 0, 1050000, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(87, 44, 1, 7, '5002', 'Beban Sewa Alat', 'direct_expense', 630000, 0, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(88, 44, 2, 2, '1002', 'Bank', 'cash_bank', 0, 630000, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(89, 45, 1, 9, '5004', 'Beban Konsumsi Peserta', 'direct_expense', 420000, 0, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(90, 45, 2, 2, '1002', 'Bank', 'cash_bank', 0, 420000, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(91, 46, 1, 10, '5005', 'Beban Promosi Acara', 'operating_expense', 150000, 0, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(92, 46, 2, 2, '1002', 'Bank', 'cash_bank', 0, 150000, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(93, 47, 1, 11, '5006', 'Beban Administrasi Acara', 'operating_expense', 100000, 0, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(94, 47, 2, 2, '1002', 'Bank', 'cash_bank', 0, 100000, '2026-11-07 07:24:46', '2026-11-07 07:24:46'),
(95, 48, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 250000, 0, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(96, 48, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 250000, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(97, 49, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 500000, 0, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(98, 49, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 500000, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(99, 50, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 750000, 0, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(100, 50, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 750000, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(101, 51, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 1000000, 0, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(102, 51, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 1000000, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(103, 52, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 250000, 0, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(104, 52, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 250000, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(105, 53, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 500000, 0, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(106, 53, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 500000, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(107, 54, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 750000, 0, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(108, 54, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 750000, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(109, 55, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 250000, 0, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(110, 55, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 250000, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(111, 56, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 500000, 0, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(112, 56, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 500000, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(113, 57, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 750000, 0, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(114, 57, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 750000, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(115, 58, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 1000000, 0, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(116, 58, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 1000000, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(117, 59, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 250000, 0, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(118, 59, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 250000, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(119, 60, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 500000, 0, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(120, 60, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 500000, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(121, 61, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 750000, 0, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(122, 61, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 750000, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(123, 62, 1, 6, '5001', 'Beban Honor Trainer', 'direct_expense', 1200000, 0, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(124, 62, 2, 2, '1002', 'Bank', 'cash_bank', 0, 1200000, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(125, 63, 1, 7, '5002', 'Beban Sewa Alat', 'direct_expense', 720000, 0, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(126, 63, 2, 2, '1002', 'Bank', 'cash_bank', 0, 720000, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(127, 64, 1, 9, '5004', 'Beban Konsumsi Peserta', 'direct_expense', 480000, 0, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(128, 64, 2, 2, '1002', 'Bank', 'cash_bank', 0, 480000, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(129, 65, 1, 10, '5005', 'Beban Promosi Acara', 'operating_expense', 180000, 0, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(130, 65, 2, 2, '1002', 'Bank', 'cash_bank', 0, 180000, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(131, 66, 1, 11, '5006', 'Beban Administrasi Acara', 'operating_expense', 120000, 0, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(132, 66, 2, 2, '1002', 'Bank', 'cash_bank', 0, 120000, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(133, 67, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 175000, 0, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(134, 67, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 175000, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(135, 68, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 350000, 0, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(136, 68, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 350000, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(137, 69, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 525000, 0, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(138, 69, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 525000, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(139, 70, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 700000, 0, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(140, 70, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 700000, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(141, 71, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 175000, 0, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(142, 71, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 175000, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(143, 72, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 350000, 0, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(144, 72, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 350000, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(145, 73, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 525000, 0, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(146, 73, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 525000, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(147, 74, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 700000, 0, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(148, 74, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 700000, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(149, 75, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 175000, 0, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(150, 75, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 175000, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(151, 76, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 350000, 0, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(152, 76, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 350000, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(153, 77, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 525000, 0, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(154, 77, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 525000, '2026-11-07 07:24:47', '2026-11-07 07:24:47'),
(155, 78, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 700000, 0, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(156, 78, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 700000, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(157, 79, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 175000, 0, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(158, 79, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 175000, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(159, 80, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 350000, 0, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(160, 80, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 350000, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(161, 81, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 525000, 0, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(162, 81, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 525000, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(163, 82, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 700000, 0, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(164, 82, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 700000, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(165, 83, 1, 6, '5001', 'Beban Honor Trainer', 'direct_expense', 1000000, 0, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(166, 83, 2, 2, '1002', 'Bank', 'cash_bank', 0, 1000000, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(167, 84, 1, 7, '5002', 'Beban Sewa Alat', 'direct_expense', 600000, 0, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(168, 84, 2, 2, '1002', 'Bank', 'cash_bank', 0, 600000, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(169, 85, 1, 9, '5004', 'Beban Konsumsi Peserta', 'direct_expense', 400000, 0, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(170, 85, 2, 2, '1002', 'Bank', 'cash_bank', 0, 400000, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(171, 86, 1, 10, '5005', 'Beban Promosi Acara', 'operating_expense', 150000, 0, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(172, 86, 2, 2, '1002', 'Bank', 'cash_bank', 0, 150000, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(173, 87, 1, 11, '5006', 'Beban Administrasi Acara', 'operating_expense', 100000, 0, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(174, 87, 2, 2, '1002', 'Bank', 'cash_bank', 0, 100000, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(175, 88, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 150000, 0, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(176, 88, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 150000, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(177, 89, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 300000, 0, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(178, 89, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 300000, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(179, 90, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 450000, 0, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(180, 90, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 450000, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(181, 91, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 600000, 0, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(182, 91, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 600000, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(183, 92, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 150000, 0, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(184, 92, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 150000, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(185, 93, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 300000, 0, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(186, 93, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 300000, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(187, 94, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 450000, 0, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(188, 94, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 450000, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(189, 95, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 600000, 0, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(190, 95, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 600000, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(191, 96, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 150000, 0, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(192, 96, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 150000, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(193, 97, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 150000, 0, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(194, 97, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 150000, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(195, 98, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 150000, 0, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(196, 98, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 150000, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(197, 99, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 300000, 0, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(198, 99, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 300000, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(199, 100, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 450000, 0, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(200, 100, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 450000, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(201, 101, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 600000, 0, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(202, 101, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 600000, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(203, 102, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 150000, 0, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(204, 102, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 150000, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(205, 103, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 300000, 0, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(206, 103, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 300000, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(207, 104, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 450000, 0, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(208, 104, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 450000, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(209, 105, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 600000, 0, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(210, 105, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 600000, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(211, 106, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 150000, 0, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(212, 106, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 150000, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(213, 107, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 150000, 0, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(214, 107, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 150000, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(215, 108, 1, 6, '5001', 'Beban Honor Trainer', 'direct_expense', 950000, 0, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(216, 108, 2, 2, '1002', 'Bank', 'cash_bank', 0, 950000, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(217, 109, 1, 7, '5002', 'Beban Sewa Alat', 'direct_expense', 570000, 0, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(218, 109, 2, 2, '1002', 'Bank', 'cash_bank', 0, 570000, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(219, 110, 1, 9, '5004', 'Beban Konsumsi Peserta', 'direct_expense', 380000, 0, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(220, 110, 2, 2, '1002', 'Bank', 'cash_bank', 0, 380000, '2026-11-07 07:24:48', '2026-11-07 07:24:48'),
(221, 111, 1, 10, '5005', 'Beban Promosi Acara', 'operating_expense', 132000, 0, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(222, 111, 2, 2, '1002', 'Bank', 'cash_bank', 0, 132000, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(223, 112, 1, 11, '5006', 'Beban Administrasi Acara', 'operating_expense', 88000, 0, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(224, 112, 2, 2, '1002', 'Bank', 'cash_bank', 0, 88000, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(225, 113, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 200000, 0, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(226, 113, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 200000, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(227, 114, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 400000, 0, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(228, 114, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 400000, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(229, 115, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 600000, 0, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(230, 115, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 600000, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(231, 116, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 800000, 0, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(232, 116, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 800000, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(233, 117, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 200000, 0, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(234, 117, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 200000, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(235, 118, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 400000, 0, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(236, 118, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 400000, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(237, 119, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 600000, 0, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(238, 119, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 600000, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(239, 120, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 800000, 0, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(240, 120, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 800000, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(241, 121, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 200000, 0, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(242, 121, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 200000, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(243, 122, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 400000, 0, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(244, 122, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 400000, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(245, 123, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 600000, 0, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(246, 123, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 600000, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(247, 124, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 800000, 0, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(248, 124, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 800000, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(249, 125, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 200000, 0, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(250, 125, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 200000, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(251, 126, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 400000, 0, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(252, 126, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 400000, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(253, 127, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 600000, 0, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(254, 127, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 600000, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(255, 128, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 800000, 0, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(256, 128, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 800000, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(257, 129, 1, 6, '5001', 'Beban Honor Trainer', 'direct_expense', 1150000, 0, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(258, 129, 2, 2, '1002', 'Bank', 'cash_bank', 0, 1150000, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(259, 130, 1, 7, '5002', 'Beban Sewa Alat', 'direct_expense', 690000, 0, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(260, 130, 2, 2, '1002', 'Bank', 'cash_bank', 0, 690000, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(261, 131, 1, 9, '5004', 'Beban Konsumsi Peserta', 'direct_expense', 460000, 0, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(262, 131, 2, 2, '1002', 'Bank', 'cash_bank', 0, 460000, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(263, 132, 1, 10, '5005', 'Beban Promosi Acara', 'operating_expense', 168000, 0, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(264, 132, 2, 2, '1002', 'Bank', 'cash_bank', 0, 168000, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(265, 133, 1, 11, '5006', 'Beban Administrasi Acara', 'operating_expense', 112000, 0, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(266, 133, 2, 2, '1002', 'Bank', 'cash_bank', 0, 112000, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(267, 134, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 250000, 0, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(268, 134, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 250000, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(269, 135, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 500000, 0, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(270, 135, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 500000, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(271, 136, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 750000, 0, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(272, 136, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 750000, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(273, 137, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 1000000, 0, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(274, 137, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 1000000, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(275, 138, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 250000, 0, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(276, 138, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 250000, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(277, 139, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 500000, 0, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(278, 139, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 500000, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(279, 140, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 750000, 0, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(280, 140, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 750000, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(281, 141, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 500000, 0, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(282, 141, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 500000, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(283, 142, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 250000, 0, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(284, 142, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 250000, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(285, 143, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 500000, 0, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(286, 143, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 500000, '2026-11-07 07:24:49', '2026-11-07 07:24:49'),
(287, 144, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 750000, 0, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(288, 144, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 750000, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(289, 145, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 1000000, 0, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(290, 145, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 1000000, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(291, 146, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 250000, 0, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(292, 146, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 250000, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(293, 147, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 500000, 0, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(294, 147, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 500000, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(295, 148, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 750000, 0, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(296, 148, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 750000, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(297, 149, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 500000, 0, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(298, 149, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 500000, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(299, 150, 1, 6, '5001', 'Beban Honor Trainer', 'direct_expense', 1300000, 0, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(300, 150, 2, 2, '1002', 'Bank', 'cash_bank', 0, 1300000, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(301, 151, 1, 7, '5002', 'Beban Sewa Alat', 'direct_expense', 780000, 0, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(302, 151, 2, 2, '1002', 'Bank', 'cash_bank', 0, 780000, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(303, 152, 1, 9, '5004', 'Beban Konsumsi Peserta', 'direct_expense', 520000, 0, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(304, 152, 2, 2, '1002', 'Bank', 'cash_bank', 0, 520000, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(305, 153, 1, 10, '5005', 'Beban Promosi Acara', 'operating_expense', 192000, 0, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(306, 153, 2, 2, '1002', 'Bank', 'cash_bank', 0, 192000, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(307, 154, 1, 11, '5006', 'Beban Administrasi Acara', 'operating_expense', 128000, 0, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(308, 154, 2, 2, '1002', 'Bank', 'cash_bank', 0, 128000, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(309, 155, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 175000, 0, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(310, 155, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 175000, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(311, 156, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 350000, 0, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(312, 156, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 350000, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(313, 157, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 525000, 0, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(314, 157, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 525000, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(315, 158, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 700000, 0, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(316, 158, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 700000, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(317, 159, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 175000, 0, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(318, 159, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 175000, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(319, 160, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 350000, 0, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(320, 160, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 350000, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(321, 161, 1, 3, '1003', 'Dana dalam Penyelesaian Midtrans', 'midtrans_clearing', 525000, 0, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(322, 161, 2, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 0, 525000, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(323, 162, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 175000, 0, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(324, 162, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 175000, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(325, 163, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 350000, 0, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(326, 163, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 350000, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(327, 164, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 525000, 0, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(328, 164, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 525000, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(329, 165, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 700000, 0, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(330, 165, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 700000, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(331, 166, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 175000, 0, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(332, 166, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 175000, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(333, 167, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 350000, 0, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(334, 167, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 350000, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(335, 168, 1, 4, '2001', 'Uang Muka Pelanggan', 'customer_advance', 525000, 0, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(336, 168, 2, 5, '4001', 'Pendapatan Tiket Social Event', 'event_revenue', 0, 525000, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(337, 169, 1, 6, '5001', 'Beban Honor Trainer', 'direct_expense', 850000, 0, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(338, 169, 2, 2, '1002', 'Bank', 'cash_bank', 0, 850000, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(339, 170, 1, 7, '5002', 'Beban Sewa Alat', 'direct_expense', 510000, 0, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(340, 170, 2, 2, '1002', 'Bank', 'cash_bank', 0, 510000, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(341, 171, 1, 9, '5004', 'Beban Konsumsi Peserta', 'direct_expense', 340000, 0, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(342, 171, 2, 2, '1002', 'Bank', 'cash_bank', 0, 340000, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(343, 172, 1, 10, '5005', 'Beban Promosi Acara', 'operating_expense', 120000, 0, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(344, 172, 2, 2, '1002', 'Bank', 'cash_bank', 0, 120000, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(345, 173, 1, 11, '5006', 'Beban Administrasi Acara', 'operating_expense', 80000, 0, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(346, 173, 2, 2, '1002', 'Bank', 'cash_bank', 0, 80000, '2026-11-07 07:24:50', '2026-11-07 07:24:50'),
(347, 174, 1, 6, '5001', 'Beban Honor Trainer', 'direct_expense', 4000000, 0, '2026-11-10 05:13:17', '2026-11-10 05:13:17'),
(348, 174, 2, 1, '1001', 'Kas', 'cash_bank', 0, 4000000, '2026-11-10 05:13:17', '2026-11-10 05:13:17');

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
(2, '0001_01_01_000001_create_cache_table', 1),
(3, '0001_01_01_000002_create_jobs_table', 1),
(4, '2026_11_06_092711_add_is_admin_to_users_table', 1),
(5, '2026_11_06_171211_create_event_management_tables', 1),
(6, '2026_11_06_174613_create_reservation_tables', 1),
(7, '2026_11_06_191852_add_midtrans_payments_and_ticket_codes', 1),
(8, '2026_11_07_000855_create_expense_accounting_tables', 1),
(9, '2026_11_07_084344_add_social_event_revenue_accounting', 1),
(10, '2026_11_07_141543_allow_demo_opening_journals_without_schedule', 2),
(11, '2026_11_09_124218_create_reservation_email_and_recovery_tables', 3),
(12, '2026_11_09_212649_create_event_categories_and_link_masters', 4);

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
-- Table structure for table `payment_attempts`
--

CREATE TABLE `payment_attempts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `reservation_id` bigint(20) UNSIGNED NOT NULL,
  `order_id` varchar(50) NOT NULL,
  `amount` bigint(20) UNSIGNED NOT NULL,
  `currency` varchar(3) NOT NULL DEFAULT 'IDR',
  `status` varchar(20) NOT NULL DEFAULT 'creating',
  `snap_token` text DEFAULT NULL,
  `redirect_url` text DEFAULT NULL,
  `provider_transaction_id` varchar(100) DEFAULT NULL,
  `provider_status` varchar(40) DEFAULT NULL,
  `payment_type` varchar(40) DEFAULT NULL,
  `fraud_status` varchar(40) DEFAULT NULL,
  `problem` varchar(100) DEFAULT NULL,
  `page_expires_at` datetime NOT NULL,
  `creation_started_at` datetime NOT NULL,
  `creation_claimed_at` datetime NOT NULL,
  `verified_at` datetime DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `closed_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `environment` varchar(20) NOT NULL DEFAULT 'unknown',
  `effective_paid_at` datetime DEFAULT NULL,
  `effective_time_source` varchar(30) DEFAULT NULL,
  `advance_status` varchar(20) NOT NULL DEFAULT 'legacy',
  `advance_problem` varchar(50) DEFAULT NULL,
  `revenue_status` varchar(20) NOT NULL DEFAULT 'legacy',
  `revenue_problem` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `payment_attempts`
--

INSERT INTO `payment_attempts` (`id`, `reservation_id`, `order_id`, `amount`, `currency`, `status`, `snap_token`, `redirect_url`, `provider_transaction_id`, `provider_status`, `payment_type`, `fraud_status`, `problem`, `page_expires_at`, `creation_started_at`, `creation_claimed_at`, `verified_at`, `paid_at`, `closed_at`, `created_at`, `updated_at`, `environment`, `effective_paid_at`, `effective_time_source`, `advance_status`, `advance_problem`, `revenue_status`, `revenue_problem`) VALUES
(1, 1, 'GSH-16EAA8F2AB6C5F5272B5AF92FF99D901', 1000000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT', 'settlement', 'bank_transfer', NULL, NULL, '2026-11-07 11:13:31', '2026-11-07 10:44:31', '2026-11-07 10:44:31', '2026-11-07 10:44:31', '2026-11-04 10:00:00', NULL, '2026-11-07 03:44:31', '2026-11-07 03:44:32', 'production', '2026-11-04 10:00:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(2, 2, 'GSH-A5066F88C0662B868B9B715511E09F0F', 300000, 'IDR', 'pending', 'eyJpdiI6IlhVb2xhYUtsY1cvVktoQ2RreE81V1E9PSIsInZhbHVlIjoiMmU0ZzFOK24xS0MwOTVoV1l6TzFPSWxFYzhHeGMzRnpUU05ZR1gwVlVsMUdMeVVzaTIreWlzb1IvMjIydER6SiIsIm1hYyI6IjUyNzVjOTU4ODIyZmNlYmUyNmE3ZjdiNzFiNDM3MWU2NTM1NmRlOWNmNjI5ZGRhMTFkZjc5YjY4OTE2ZDkxNDAiLCJ0YWciOiIifQ==', 'eyJpdiI6IndRemdiQmIzNjRBTE5ka05pZjZUQnc9PSIsInZhbHVlIjoicGptMDZHRDZNUWR1OTlKeVJVMXE1OXY1WWVxbERBbXB6ZFZtd2NYaFFKTGo3Z1djMFlFT0p0blRKcWw1WVdIdG1CTDFWRUs3Vk43WURvU3VadzVGNFd2SlluRzdqK21vemZLR2UvN1ViNGhnQlpLUnIyMExQRGdoNEt5L0VnejIiLCJtYWMiOiI1MDc3MzFkMDNkNzA2Mjc4ZGU3NDZhN2I3Mjk4ZDFkOGVkZWNjM2ZkOWQ1MmUzMDQ5OTY0NGExOWM4NmVkZWFmIiwidGFnIjoiIn0=', NULL, NULL, NULL, NULL, NULL, '2026-11-07 11:16:19', '2026-11-07 10:47:19', '2026-11-07 10:47:19', NULL, NULL, NULL, '2026-11-07 03:47:19', '2026-11-07 03:47:21', 'sandbox', NULL, NULL, 'waiting_payment', NULL, 'waiting_payment', NULL),
(3, 3, 'GSH-E1D1EECF9A72983A233A4FA32249C2BA', 150000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261001-1', 'settlement', 'bank_transfer', NULL, NULL, '2026-09-30 09:39:00', '2026-09-30 09:10:00', '2026-09-30 09:10:00', '2026-09-30 09:15:00', '2026-09-30 09:15:00', NULL, '2026-09-30 02:10:00', '2026-11-07 07:24:45', 'production', '2026-09-30 09:15:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(4, 4, 'GSH-6AA18FF5077C4C68FC9A502FFB4B8088', 300000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261001-2', 'settlement', 'bank_transfer', NULL, NULL, '2026-09-30 09:49:00', '2026-09-30 09:20:00', '2026-09-30 09:20:00', '2026-09-30 09:25:00', '2026-09-30 09:25:00', NULL, '2026-09-30 02:20:00', '2026-11-07 07:24:45', 'production', '2026-09-30 09:25:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(5, 5, 'GSH-69A312D69CDF78B064CD16171F527B13', 450000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261001-3', 'settlement', 'bank_transfer', NULL, NULL, '2026-09-30 09:59:00', '2026-09-30 09:30:00', '2026-09-30 09:30:00', '2026-09-30 09:35:00', '2026-09-30 09:35:00', NULL, '2026-09-30 02:30:00', '2026-11-07 07:24:46', 'production', '2026-09-30 09:35:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(6, 6, 'GSH-52C13BE4B64674B257FB780775B4AA11', 600000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261001-4', 'settlement', 'bank_transfer', NULL, NULL, '2026-09-30 10:09:00', '2026-09-30 09:40:00', '2026-09-30 09:40:00', '2026-09-30 09:45:00', '2026-09-30 09:45:00', NULL, '2026-09-30 02:40:00', '2026-11-07 07:24:46', 'production', '2026-09-30 09:45:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(7, 7, 'GSH-2E5CCCAC0B5167E9B162A81CE971156F', 150000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261001-5', 'settlement', 'bank_transfer', NULL, NULL, '2026-09-30 10:19:00', '2026-09-30 09:50:00', '2026-09-30 09:50:00', '2026-09-30 09:55:00', '2026-09-30 09:55:00', NULL, '2026-09-30 02:50:00', '2026-11-07 07:24:46', 'production', '2026-09-30 09:55:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(8, 8, 'GSH-3962E173CBD76D1AD9C664A75A7B34B4', 300000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261001-6', 'settlement', 'bank_transfer', NULL, NULL, '2026-09-30 10:29:00', '2026-09-30 10:00:00', '2026-09-30 10:00:00', '2026-09-30 10:05:00', '2026-09-30 10:05:00', NULL, '2026-09-30 03:00:00', '2026-11-07 07:24:46', 'production', '2026-09-30 10:05:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(9, 9, 'GSH-CCF0444DCD6A673E1A2722D295379E06', 450000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261001-7', 'settlement', 'bank_transfer', NULL, NULL, '2026-09-30 10:39:00', '2026-09-30 10:10:00', '2026-09-30 10:10:00', '2026-09-30 10:15:00', '2026-09-30 10:15:00', NULL, '2026-09-30 03:10:00', '2026-11-07 07:24:46', 'production', '2026-09-30 10:15:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(10, 10, 'GSH-EB99A4EAE1F3E33606A29060495BE22B', 600000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261001-8', 'settlement', 'bank_transfer', NULL, NULL, '2026-09-30 10:49:00', '2026-09-30 10:20:00', '2026-09-30 10:20:00', '2026-09-30 10:25:00', '2026-09-30 10:25:00', NULL, '2026-09-30 03:20:00', '2026-11-07 07:24:46', 'production', '2026-09-30 10:25:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(11, 11, 'GSH-EF6E8CF8AB724FAE2D2287D36E2900F9', 200000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261003-1', 'settlement', 'bank_transfer', NULL, NULL, '2026-10-02 09:39:00', '2026-10-02 09:10:00', '2026-10-02 09:10:00', '2026-10-02 09:15:00', '2026-10-02 09:15:00', NULL, '2026-10-02 02:10:00', '2026-11-07 07:24:46', 'production', '2026-10-02 09:15:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(12, 12, 'GSH-9811010F8857F660DE54CB81501D9428', 400000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261003-2', 'settlement', 'bank_transfer', NULL, NULL, '2026-10-02 09:49:00', '2026-10-02 09:20:00', '2026-10-02 09:20:00', '2026-10-02 09:25:00', '2026-10-02 09:25:00', NULL, '2026-10-02 02:20:00', '2026-11-07 07:24:46', 'production', '2026-10-02 09:25:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(13, 13, 'GSH-28FBC0FA086D81497A229FF31AE1C13D', 600000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261003-3', 'settlement', 'bank_transfer', NULL, NULL, '2026-10-02 09:59:00', '2026-10-02 09:30:00', '2026-10-02 09:30:00', '2026-10-02 09:35:00', '2026-10-02 09:35:00', NULL, '2026-10-02 02:30:00', '2026-11-07 07:24:46', 'production', '2026-10-02 09:35:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(14, 14, 'GSH-FE29E21BED9BF228C421361E6E607DB5', 800000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261003-4', 'settlement', 'bank_transfer', NULL, NULL, '2026-10-02 10:09:00', '2026-10-02 09:40:00', '2026-10-02 09:40:00', '2026-10-02 09:45:00', '2026-10-02 09:45:00', NULL, '2026-10-02 02:40:00', '2026-11-07 07:24:46', 'production', '2026-10-02 09:45:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(15, 15, 'GSH-E139E33B76326B1F5DDE7465F608CF47', 200000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261003-5', 'settlement', 'bank_transfer', NULL, NULL, '2026-10-02 10:19:00', '2026-10-02 09:50:00', '2026-10-02 09:50:00', '2026-10-02 09:55:00', '2026-10-02 09:55:00', NULL, '2026-10-02 02:50:00', '2026-11-07 07:24:46', 'production', '2026-10-02 09:55:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(16, 16, 'GSH-BEE423315ECCAD4443B8C87049E359C4', 400000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261003-6', 'settlement', 'bank_transfer', NULL, NULL, '2026-10-02 10:29:00', '2026-10-02 10:00:00', '2026-10-02 10:00:00', '2026-10-02 10:05:00', '2026-10-02 10:05:00', NULL, '2026-10-02 03:00:00', '2026-11-07 07:24:46', 'production', '2026-10-02 10:05:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(17, 17, 'GSH-D1DB66770EB75275A7C81143351B0B2C', 600000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261003-7', 'settlement', 'bank_transfer', NULL, NULL, '2026-10-02 10:39:00', '2026-10-02 10:10:00', '2026-10-02 10:10:00', '2026-10-02 10:15:00', '2026-10-02 10:15:00', NULL, '2026-10-02 03:10:00', '2026-11-07 07:24:46', 'production', '2026-10-02 10:15:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(18, 18, 'GSH-83CDCC58BB054F40DA8BBC8C6DD8BAC6', 400000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261003-8', 'settlement', 'bank_transfer', NULL, NULL, '2026-10-02 10:49:00', '2026-10-02 10:20:00', '2026-10-02 10:20:00', '2026-10-02 10:25:00', '2026-10-02 10:25:00', NULL, '2026-10-02 03:20:00', '2026-11-07 07:24:46', 'production', '2026-10-02 10:25:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(19, 19, 'GSH-A48B5E84C56CB1B920C8D8431BFF6A85', 250000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261008-1', 'settlement', 'bank_transfer', NULL, NULL, '2026-10-07 09:39:00', '2026-10-07 09:10:00', '2026-10-07 09:10:00', '2026-10-07 09:15:00', '2026-10-07 09:15:00', NULL, '2026-10-07 02:10:00', '2026-11-07 07:24:47', 'production', '2026-10-07 09:15:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(20, 20, 'GSH-3048205356B375D411C088530B045CB0', 500000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261008-2', 'settlement', 'bank_transfer', NULL, NULL, '2026-10-07 09:49:00', '2026-10-07 09:20:00', '2026-10-07 09:20:00', '2026-10-07 09:25:00', '2026-10-07 09:25:00', NULL, '2026-10-07 02:20:00', '2026-11-07 07:24:47', 'production', '2026-10-07 09:25:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(21, 21, 'GSH-7267EDDC488E00166A03ED9B672D4AF5', 750000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261008-3', 'settlement', 'bank_transfer', NULL, NULL, '2026-10-07 09:59:00', '2026-10-07 09:30:00', '2026-10-07 09:30:00', '2026-10-07 09:35:00', '2026-10-07 09:35:00', NULL, '2026-10-07 02:30:00', '2026-11-07 07:24:47', 'production', '2026-10-07 09:35:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(22, 22, 'GSH-43956C0E4653DCED0ED2E7BB8B1FB03C', 1000000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261008-4', 'settlement', 'bank_transfer', NULL, NULL, '2026-10-07 10:09:00', '2026-10-07 09:40:00', '2026-10-07 09:40:00', '2026-10-07 09:45:00', '2026-10-07 09:45:00', NULL, '2026-10-07 02:40:00', '2026-11-07 07:24:47', 'production', '2026-10-07 09:45:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(23, 23, 'GSH-2A83C1364291BCFA1B9DC1034AE4B8EB', 250000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261008-5', 'settlement', 'bank_transfer', NULL, NULL, '2026-10-07 10:19:00', '2026-10-07 09:50:00', '2026-10-07 09:50:00', '2026-10-07 09:55:00', '2026-10-07 09:55:00', NULL, '2026-10-07 02:50:00', '2026-11-07 07:24:47', 'production', '2026-10-07 09:55:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(24, 24, 'GSH-9AC758D637032666967177B87297F7AE', 500000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261008-6', 'settlement', 'bank_transfer', NULL, NULL, '2026-10-07 10:29:00', '2026-10-07 10:00:00', '2026-10-07 10:00:00', '2026-10-07 10:05:00', '2026-10-07 10:05:00', NULL, '2026-10-07 03:00:00', '2026-11-07 07:24:47', 'production', '2026-10-07 10:05:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(25, 25, 'GSH-33B21704990D5C1B2ED587EC89A7377A', 750000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261008-7', 'settlement', 'bank_transfer', NULL, NULL, '2026-10-07 10:39:00', '2026-10-07 10:10:00', '2026-10-07 10:10:00', '2026-10-07 10:15:00', '2026-10-07 10:15:00', NULL, '2026-10-07 03:10:00', '2026-11-07 07:24:47', 'production', '2026-10-07 10:15:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(26, 26, 'GSH-4583AF004E452D886E03AA39F66325B4', 175000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261010-1', 'settlement', 'bank_transfer', NULL, NULL, '2026-10-09 09:39:00', '2026-10-09 09:10:00', '2026-10-09 09:10:00', '2026-10-09 09:15:00', '2026-10-09 09:15:00', NULL, '2026-10-09 02:10:00', '2026-11-07 07:24:47', 'production', '2026-10-09 09:15:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(27, 27, 'GSH-D4793EC9639AB502A418EDE55192D703', 350000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261010-2', 'settlement', 'bank_transfer', NULL, NULL, '2026-10-09 09:49:00', '2026-10-09 09:20:00', '2026-10-09 09:20:00', '2026-10-09 09:25:00', '2026-10-09 09:25:00', NULL, '2026-10-09 02:20:00', '2026-11-07 07:24:47', 'production', '2026-10-09 09:25:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(28, 28, 'GSH-525B15979F449FF00C2214F80AE8C8F8', 525000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261010-3', 'settlement', 'bank_transfer', NULL, NULL, '2026-10-09 09:59:00', '2026-10-09 09:30:00', '2026-10-09 09:30:00', '2026-10-09 09:35:00', '2026-10-09 09:35:00', NULL, '2026-10-09 02:30:00', '2026-11-07 07:24:47', 'production', '2026-10-09 09:35:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(29, 29, 'GSH-29E84BF386E0A1B585D31001BE3CB23E', 700000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261010-4', 'settlement', 'bank_transfer', NULL, NULL, '2026-10-09 10:09:00', '2026-10-09 09:40:00', '2026-10-09 09:40:00', '2026-10-09 09:45:00', '2026-10-09 09:45:00', NULL, '2026-10-09 02:40:00', '2026-11-07 07:24:48', 'production', '2026-10-09 09:45:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(30, 30, 'GSH-D79AA87F7D5D8972B8A2E2E0063B8A43', 175000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261010-5', 'settlement', 'bank_transfer', NULL, NULL, '2026-10-09 10:19:00', '2026-10-09 09:50:00', '2026-10-09 09:50:00', '2026-10-09 09:55:00', '2026-10-09 09:55:00', NULL, '2026-10-09 02:50:00', '2026-11-07 07:24:48', 'production', '2026-10-09 09:55:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(31, 31, 'GSH-4D9485B0991ABF055784396CB74D6DD6', 350000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261010-6', 'settlement', 'bank_transfer', NULL, NULL, '2026-10-09 10:29:00', '2026-10-09 10:00:00', '2026-10-09 10:00:00', '2026-10-09 10:05:00', '2026-10-09 10:05:00', NULL, '2026-10-09 03:00:00', '2026-11-07 07:24:48', 'production', '2026-10-09 10:05:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(32, 32, 'GSH-159657A6D8863C56C6AB917FF5DAD4A6', 525000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261010-7', 'settlement', 'bank_transfer', NULL, NULL, '2026-10-09 10:39:00', '2026-10-09 10:10:00', '2026-10-09 10:10:00', '2026-10-09 10:15:00', '2026-10-09 10:15:00', NULL, '2026-10-09 03:10:00', '2026-11-07 07:24:48', 'production', '2026-10-09 10:15:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(33, 33, 'GSH-4435F0D1FBCC4651FAF078C3572A074E', 700000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261010-8', 'settlement', 'bank_transfer', NULL, NULL, '2026-10-09 10:49:00', '2026-10-09 10:20:00', '2026-10-09 10:20:00', '2026-10-09 10:25:00', '2026-10-09 10:25:00', NULL, '2026-10-09 03:20:00', '2026-11-07 07:24:48', 'production', '2026-10-09 10:25:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(34, 34, 'GSH-CE12A9566526A05A122062ED20F2FCCC', 150000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261015-1', 'settlement', 'bank_transfer', NULL, NULL, '2026-10-14 09:39:00', '2026-10-14 09:10:00', '2026-10-14 09:10:00', '2026-10-14 09:15:00', '2026-10-14 09:15:00', NULL, '2026-10-14 02:10:00', '2026-11-07 07:24:48', 'production', '2026-10-14 09:15:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(35, 35, 'GSH-F51CBB5B7A101DFFC47DD0C40B2E10BC', 300000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261015-2', 'settlement', 'bank_transfer', NULL, NULL, '2026-10-14 09:49:00', '2026-10-14 09:20:00', '2026-10-14 09:20:00', '2026-10-14 09:25:00', '2026-10-14 09:25:00', NULL, '2026-10-14 02:20:00', '2026-11-07 07:24:48', 'production', '2026-10-14 09:25:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(36, 36, 'GSH-A2F7E1AB8EEEC4ED069CF29B4EDA1AC9', 450000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261015-3', 'settlement', 'bank_transfer', NULL, NULL, '2026-10-14 09:59:00', '2026-10-14 09:30:00', '2026-10-14 09:30:00', '2026-10-14 09:35:00', '2026-10-14 09:35:00', NULL, '2026-10-14 02:30:00', '2026-11-07 07:24:48', 'production', '2026-10-14 09:35:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(37, 37, 'GSH-99D90A8BB9D826E0C03CFF02A444F770', 600000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261015-4', 'settlement', 'bank_transfer', NULL, NULL, '2026-10-14 10:09:00', '2026-10-14 09:40:00', '2026-10-14 09:40:00', '2026-10-14 09:45:00', '2026-10-14 09:45:00', NULL, '2026-10-14 02:40:00', '2026-11-07 07:24:48', 'production', '2026-10-14 09:45:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(38, 38, 'GSH-5B03D68D372C4DF5FA2ACEF601F0BAC1', 150000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261015-5', 'settlement', 'bank_transfer', NULL, NULL, '2026-10-14 10:19:00', '2026-10-14 09:50:00', '2026-10-14 09:50:00', '2026-10-14 09:55:00', '2026-10-14 09:55:00', NULL, '2026-10-14 02:50:00', '2026-11-07 07:24:48', 'production', '2026-10-14 09:55:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(39, 39, 'GSH-F872BB71D6B918A24AA81916C1444786', 300000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261015-6', 'settlement', 'bank_transfer', NULL, NULL, '2026-10-14 10:29:00', '2026-10-14 10:00:00', '2026-10-14 10:00:00', '2026-10-14 10:05:00', '2026-10-14 10:05:00', NULL, '2026-10-14 03:00:00', '2026-11-07 07:24:48', 'production', '2026-10-14 10:05:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(40, 40, 'GSH-AE9F72733700FCA259A30C00C9B1640B', 450000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261015-7', 'settlement', 'bank_transfer', NULL, NULL, '2026-10-14 10:39:00', '2026-10-14 10:10:00', '2026-10-14 10:10:00', '2026-10-14 10:15:00', '2026-10-14 10:15:00', NULL, '2026-10-14 03:10:00', '2026-11-07 07:24:48', 'production', '2026-10-14 10:15:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(41, 41, 'GSH-C99340F3CBE86CC8A4314112F2E1E830', 600000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261015-8', 'settlement', 'bank_transfer', NULL, NULL, '2026-10-14 10:49:00', '2026-10-14 10:20:00', '2026-10-14 10:20:00', '2026-10-14 10:25:00', '2026-10-14 10:25:00', NULL, '2026-10-14 03:20:00', '2026-11-07 07:24:48', 'production', '2026-10-14 10:25:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(42, 42, 'GSH-7AD3EB145393637133B865D53AA1493C', 150000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261015-9', 'settlement', 'bank_transfer', NULL, NULL, '2026-10-14 10:59:00', '2026-10-14 10:30:00', '2026-10-14 10:30:00', '2026-10-14 10:35:00', '2026-10-14 10:35:00', NULL, '2026-10-14 03:30:00', '2026-11-07 07:24:48', 'production', '2026-10-14 10:35:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(43, 43, 'GSH-99B42605EB0FDB7D9D3661F8ABF1B88B', 150000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261015-10', 'settlement', 'bank_transfer', NULL, NULL, '2026-10-14 11:09:00', '2026-10-14 10:40:00', '2026-10-14 10:40:00', '2026-10-14 10:45:00', '2026-10-14 10:45:00', NULL, '2026-10-14 03:40:00', '2026-11-07 07:24:48', 'production', '2026-10-14 10:45:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(44, 44, 'GSH-92E8CC294E3B408CB296BD17FAB94079', 200000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261017-1', 'settlement', 'bank_transfer', NULL, NULL, '2026-10-16 09:39:00', '2026-10-16 09:10:00', '2026-10-16 09:10:00', '2026-10-16 09:15:00', '2026-10-16 09:15:00', NULL, '2026-10-16 02:10:00', '2026-11-07 07:24:49', 'production', '2026-10-16 09:15:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(45, 45, 'GSH-1149FE1E38749B0FA79BC0B98FBF21F8', 400000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261017-2', 'settlement', 'bank_transfer', NULL, NULL, '2026-10-16 09:49:00', '2026-10-16 09:20:00', '2026-10-16 09:20:00', '2026-10-16 09:25:00', '2026-10-16 09:25:00', NULL, '2026-10-16 02:20:00', '2026-11-07 07:24:49', 'production', '2026-10-16 09:25:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(46, 46, 'GSH-4E5D72DCC6092F7141165A75D2C3A466', 600000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261017-3', 'settlement', 'bank_transfer', NULL, NULL, '2026-10-16 09:59:00', '2026-10-16 09:30:00', '2026-10-16 09:30:00', '2026-10-16 09:35:00', '2026-10-16 09:35:00', NULL, '2026-10-16 02:30:00', '2026-11-07 07:24:49', 'production', '2026-10-16 09:35:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(47, 47, 'GSH-2998050EE1FDCA4C0F8D1B6BB84559A9', 800000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261017-4', 'settlement', 'bank_transfer', NULL, NULL, '2026-10-16 10:09:00', '2026-10-16 09:40:00', '2026-10-16 09:40:00', '2026-10-16 09:45:00', '2026-10-16 09:45:00', NULL, '2026-10-16 02:40:00', '2026-11-07 07:24:49', 'production', '2026-10-16 09:45:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(48, 48, 'GSH-B720404AEACFEBA8A4A5F3EB42860EBD', 200000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261017-5', 'settlement', 'bank_transfer', NULL, NULL, '2026-10-16 10:19:00', '2026-10-16 09:50:00', '2026-10-16 09:50:00', '2026-10-16 09:55:00', '2026-10-16 09:55:00', NULL, '2026-10-16 02:50:00', '2026-11-07 07:24:49', 'production', '2026-10-16 09:55:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(49, 49, 'GSH-9C80D56127346E0FE6CE14800E9AA7F5', 400000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261017-6', 'settlement', 'bank_transfer', NULL, NULL, '2026-10-16 10:29:00', '2026-10-16 10:00:00', '2026-10-16 10:00:00', '2026-10-16 10:05:00', '2026-10-16 10:05:00', NULL, '2026-10-16 03:00:00', '2026-11-07 07:24:49', 'production', '2026-10-16 10:05:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(50, 50, 'GSH-D05B5CA56CFA5442172E1C7167F39B15', 600000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261017-7', 'settlement', 'bank_transfer', NULL, NULL, '2026-10-16 10:39:00', '2026-10-16 10:10:00', '2026-10-16 10:10:00', '2026-10-16 10:15:00', '2026-10-16 10:15:00', NULL, '2026-10-16 03:10:00', '2026-11-07 07:24:49', 'production', '2026-10-16 10:15:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(51, 51, 'GSH-A53E399F2684E3769F959B79EF2AF033', 800000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261017-8', 'settlement', 'bank_transfer', NULL, NULL, '2026-10-16 10:49:00', '2026-10-16 10:20:00', '2026-10-16 10:20:00', '2026-10-16 10:25:00', '2026-10-16 10:25:00', NULL, '2026-10-16 03:20:00', '2026-11-07 07:24:49', 'production', '2026-10-16 10:25:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(52, 52, 'GSH-67678F045704DEAB72E54A1C5512A0C0', 250000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261022-1', 'settlement', 'bank_transfer', NULL, NULL, '2026-10-21 09:39:00', '2026-10-21 09:10:00', '2026-10-21 09:10:00', '2026-10-21 09:15:00', '2026-10-21 09:15:00', NULL, '2026-10-21 02:10:00', '2026-11-07 07:24:49', 'production', '2026-10-21 09:15:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(53, 53, 'GSH-5CCFCD271AB2A13F19A680EB9B3AC048', 500000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261022-2', 'settlement', 'bank_transfer', NULL, NULL, '2026-10-21 09:49:00', '2026-10-21 09:20:00', '2026-10-21 09:20:00', '2026-10-21 09:25:00', '2026-10-21 09:25:00', NULL, '2026-10-21 02:20:00', '2026-11-07 07:24:49', 'production', '2026-10-21 09:25:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(54, 54, 'GSH-9687ABC383C892010DC4723A8FD62E09', 750000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261022-3', 'settlement', 'bank_transfer', NULL, NULL, '2026-10-21 09:59:00', '2026-10-21 09:30:00', '2026-10-21 09:30:00', '2026-10-21 09:35:00', '2026-10-21 09:35:00', NULL, '2026-10-21 02:30:00', '2026-11-07 07:24:50', 'production', '2026-10-21 09:35:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(55, 55, 'GSH-29CD5C8444A0E36C97641B23A6EF1FA3', 1000000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261022-4', 'settlement', 'bank_transfer', NULL, NULL, '2026-10-21 10:09:00', '2026-10-21 09:40:00', '2026-10-21 09:40:00', '2026-10-21 09:45:00', '2026-10-21 09:45:00', NULL, '2026-10-21 02:40:00', '2026-11-07 07:24:50', 'production', '2026-10-21 09:45:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(56, 56, 'GSH-EBFA1AD421F50EB24959B50D26C9F088', 250000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261022-5', 'settlement', 'bank_transfer', NULL, NULL, '2026-10-21 10:19:00', '2026-10-21 09:50:00', '2026-10-21 09:50:00', '2026-10-21 09:55:00', '2026-10-21 09:55:00', NULL, '2026-10-21 02:50:00', '2026-11-07 07:24:50', 'production', '2026-10-21 09:55:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(57, 57, 'GSH-DAF71A1BC2B07C1A8B01CE7FE3B95A56', 500000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261022-6', 'settlement', 'bank_transfer', NULL, NULL, '2026-10-21 10:29:00', '2026-10-21 10:00:00', '2026-10-21 10:00:00', '2026-10-21 10:05:00', '2026-10-21 10:05:00', NULL, '2026-10-21 03:00:00', '2026-11-07 07:24:50', 'production', '2026-10-21 10:05:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(58, 58, 'GSH-59EA8921171E83A2791A5A1CD13F17FB', 750000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261022-7', 'settlement', 'bank_transfer', NULL, NULL, '2026-10-21 10:39:00', '2026-10-21 10:10:00', '2026-10-21 10:10:00', '2026-10-21 10:15:00', '2026-10-21 10:15:00', NULL, '2026-10-21 03:10:00', '2026-11-07 07:24:50', 'production', '2026-10-21 10:15:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(59, 59, 'GSH-F621F6307CE92731C45DA03B47601792', 500000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261022-8', 'settlement', 'bank_transfer', NULL, NULL, '2026-10-21 10:49:00', '2026-10-21 10:20:00', '2026-10-21 10:20:00', '2026-10-21 10:25:00', '2026-10-21 10:25:00', NULL, '2026-10-21 03:20:00', '2026-11-07 07:24:50', 'production', '2026-10-21 10:25:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(60, 60, 'GSH-59EA9C50646CA162F0C100AB5D809951', 175000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261024-1', 'settlement', 'bank_transfer', NULL, NULL, '2026-10-23 09:39:00', '2026-10-23 09:10:00', '2026-10-23 09:10:00', '2026-10-23 09:15:00', '2026-10-23 09:15:00', NULL, '2026-10-23 02:10:00', '2026-11-07 07:24:50', 'production', '2026-10-23 09:15:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(61, 61, 'GSH-55199C9B6342DC00517CB28535C01999', 350000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261024-2', 'settlement', 'bank_transfer', NULL, NULL, '2026-10-23 09:49:00', '2026-10-23 09:20:00', '2026-10-23 09:20:00', '2026-10-23 09:25:00', '2026-10-23 09:25:00', NULL, '2026-10-23 02:20:00', '2026-11-07 07:24:50', 'production', '2026-10-23 09:25:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(62, 62, 'GSH-2A9FD2BA7A0EDD4B9BF53F272847E9F0', 525000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261024-3', 'settlement', 'bank_transfer', NULL, NULL, '2026-10-23 09:59:00', '2026-10-23 09:30:00', '2026-10-23 09:30:00', '2026-10-23 09:35:00', '2026-10-23 09:35:00', NULL, '2026-10-23 02:30:00', '2026-11-07 07:24:50', 'production', '2026-10-23 09:35:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(63, 63, 'GSH-52D21568A09945F08C3FCD93E16D4869', 700000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261024-4', 'settlement', 'bank_transfer', NULL, NULL, '2026-10-23 10:09:00', '2026-10-23 09:40:00', '2026-10-23 09:40:00', '2026-10-23 09:45:00', '2026-10-23 09:45:00', NULL, '2026-10-23 02:40:00', '2026-11-07 07:24:50', 'production', '2026-10-23 09:45:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(64, 64, 'GSH-0518FF447C73D1174412DFB976513595', 175000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261024-5', 'settlement', 'bank_transfer', NULL, NULL, '2026-10-23 10:19:00', '2026-10-23 09:50:00', '2026-10-23 09:50:00', '2026-10-23 09:55:00', '2026-10-23 09:55:00', NULL, '2026-10-23 02:50:00', '2026-11-07 07:24:50', 'production', '2026-10-23 09:55:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(65, 65, 'GSH-942D4DFCC3BEB87577CD53B33FA033A2', 350000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261024-6', 'settlement', 'bank_transfer', NULL, NULL, '2026-10-23 10:29:00', '2026-10-23 10:00:00', '2026-10-23 10:00:00', '2026-10-23 10:05:00', '2026-10-23 10:05:00', NULL, '2026-10-23 03:00:00', '2026-11-07 07:24:50', 'production', '2026-10-23 10:05:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(66, 66, 'GSH-F543767916BA6413A57BEB915E64A4E4', 525000, 'IDR', 'success', NULL, NULL, 'FIXTURE-ONLY-NO-LIVE-PAYMENT-OCT2026-FIXTURE-20261024-7', 'settlement', 'bank_transfer', NULL, NULL, '2026-10-23 10:39:00', '2026-10-23 10:10:00', '2026-10-23 10:10:00', '2026-10-23 10:15:00', '2026-10-23 10:15:00', NULL, '2026-10-23 03:10:00', '2026-11-07 07:24:50', 'production', '2026-10-23 10:15:00', 'settlement_time', 'posted', NULL, 'posted', NULL),
(67, 67, 'GSH-2B2DE6B45BCB64A6DF24EC7825339821', 300000, 'IDR', 'success', 'eyJpdiI6IlZGcjdFUUpEc0dxcHRDcTBTMGZPa3c9PSIsInZhbHVlIjoiOHNERzhsVk85NXVTNE1ORGtBNHAzeFhKUmxTeEJFMHNCNEIxU2xIR25jVGNCaXdiUy9iYURSYUxmZXdQUGFoRCIsIm1hYyI6IjYzMmM2NTRiMGRjYmVlMTQ2YzEzOGNlNmFiMDg5MTQ5NGE2NTMyMDZhMGYzMmZkMTI1ODQ2Y2Q1NzVkZDMzNmEiLCJ0YWciOiIifQ==', 'eyJpdiI6IlBnaVUwTXlCaGpVTmdNamxEaW43ZVE9PSIsInZhbHVlIjoiTWhudytRaTJiMTNnYk93OUU1VTVLVlFNVExUb0s4UENURmNTblJFUmZ3S0VNbUtjZHcxS01lTGtQTUJZaGZTd1g0aWtRZEl4K2E2UHIxaXFFa21ZNFNKZ3lNNit3TUlWdjZnRDBTT3pyeUttUnN3LzRvVFBHRzJ3VWEzaC9uTHYiLCJtYWMiOiI3YWY1NmM5N2JhNzVjMzM4OWFjNmZhZjFiYjk5ODkxNzM4ZGYxNjE5MGVlM2RhNGQxMDY4ODM4ZmUxYjE0ZTZjIiwidGFnIjoiIn0=', '14443cd1-22a0-4251-914e-ccc66c312324', 'settlement', 'bank_transfer', 'accept', NULL, '2026-11-09 12:50:15', '2026-11-09 12:21:15', '2026-11-09 12:21:15', '2026-11-09 12:22:01', '2026-11-09 12:22:01', NULL, '2026-11-09 05:21:15', '2026-11-09 05:22:01', 'sandbox', '2026-11-09 12:21:55', 'settlement_time', 'excluded', NULL, 'excluded', NULL),
(68, 68, 'GSH-7EA7C8ACE3DF97AC0D3A697DDB0C7187', 100000, 'IDR', 'success', 'eyJpdiI6IjNzYjdteVJhclEya3A5VEtnYW5oQWc9PSIsInZhbHVlIjoiZFhHMG1WRVQwVGQydlNTMTExaDRWU2l4Ry9hTjJYaDg0V3VMYTJoQlYya2dLY3BJU2pOeTdCcERiWmZGYkYxdiIsIm1hYyI6Ijk4ZjE4YmViYzI1MmM1Y2FiZGQxYzAwOGVhZWNlYzM3NjllMWYxZGQwMGQ0ZmQ4YTc5OWJkOTJhMjlkMjBhYmYiLCJ0YWciOiIifQ==', 'eyJpdiI6IkVtOUtQazRvUmNBaWhPZ3U3ajVkeUE9PSIsInZhbHVlIjoidVd3K3RiMm5YbHQyK05URzlMMWVBZkIwOURDc0ZNN3R6dnNiVmRnc2tidlhMVFpSQktTTDc3Z0VPWERBcDVDc2M2YlkrclIzeHlRblR6WFloRXdHakZoY25jOWlKMGVJL0dTdW1PNHZRalNWK1FWYURkUUg0ZG5SU0VEOUtaOTUiLCJtYWMiOiJhMWUwNzk2ZDdlMWM5ZDc4ZDE4M2JkZTJiNjk0ZDJkMmI4ZjUxZWQ0ZTc3NjVmMWYxODdmYzUxNTZjMjk4ZGM5IiwidGFnIjoiIn0=', '017553cf-d564-49a6-8e80-ad3750fe9103', 'settlement', 'bank_transfer', 'accept', NULL, '2026-11-09 15:28:36', '2026-11-09 14:59:36', '2026-11-09 14:59:36', '2026-11-09 15:00:00', '2026-11-09 15:00:00', NULL, '2026-11-09 07:59:36', '2026-11-09 08:00:00', 'sandbox', '2026-11-09 14:59:49', 'settlement_time', 'excluded', NULL, 'excluded', NULL),
(69, 69, 'GSH-9D99F7D5F7FB1DBDB15F006AC1692C27', 100000, 'IDR', 'unknown', NULL, NULL, NULL, 'not_found', NULL, NULL, 'not_found', '2026-11-09 16:07:26', '2026-11-09 15:38:26', '2026-11-09 15:38:26', NULL, NULL, NULL, '2026-11-09 08:38:26', '2026-11-10 05:13:57', 'sandbox', NULL, NULL, 'waiting_payment', NULL, 'waiting_payment', NULL),
(70, 70, 'GSH-3C76749F51A9BD7277C9AA16F0D3AB0A', 100000, 'IDR', 'success', 'eyJpdiI6IkxSMVNUR3dKdUNKTzlGemUvd29wd2c9PSIsInZhbHVlIjoid01GMzd2dFp5SnprWERHb25SalgrVlYxWXlJSzJnRk1hc0ROZGpPVGtzbnZRWUhydmdja2R4dUhMdURBb3VJVyIsIm1hYyI6Ijk5MzJiOTYwM2FmYThjMWU4ZTFlM2MwYWVmYTU3MmU4YWE4MTBjOTI3OWM3YWI1NTlhNTUxYjM4MzhmMzVhZWMiLCJ0YWciOiIifQ==', 'eyJpdiI6IlNBZVVpTjFKRGZBV2NIWVAwbzdyL1E9PSIsInZhbHVlIjoiWDdyUjdJZVBWdGVWQzkrSUt6YVJ2U3ErazlHN3ZJdmxuVUVWb3dDNUk1TUVtdWw1dHdJTE5GOFJ2dGVlWm5CNGE2OFBOSCtPZ1J6bXRDZnNGbmtaejNaVzZwQ0VNZzFjUkx3MXQweHBYRWhQeTBQc3FxZTJtaGJTSTNhQ2loTlciLCJtYWMiOiIwNGVhODNiNzZhOGM5M2ZlMzI2MzY0MDdmMTQ0NmU0ODM4ZGFmYTJjNjdlMjA1MDVmOWRmMjJmNGU0OTIyMGZlIiwidGFnIjoiIn0=', '367d0cc8-09e8-46e8-aa87-74f268b4bebd', 'settlement', 'bank_transfer', 'accept', NULL, '2026-11-09 17:25:49', '2026-11-09 16:56:49', '2026-11-09 16:56:49', '2026-11-09 16:57:10', '2026-11-09 16:57:10', NULL, '2026-11-09 09:56:49', '2026-11-09 09:57:10', 'sandbox', '2026-11-09 16:57:04', 'settlement_time', 'excluded', NULL, 'excluded', NULL),
(71, 71, 'GSH-DC019A1619270AA4AE375C653FE5AE10', 800000, 'IDR', 'success', 'eyJpdiI6InVWN3YwaUZoWUMxN3BsMS9aWDdLYVE9PSIsInZhbHVlIjoibGo5K2R0NHpQWGw3S3ZWbHJaMHdHVTlrcTRKeGd4NnBoNzQ1RTU5dkN1M211RFZiRTRtZEEzZWFFTWd0QmNkcCIsIm1hYyI6IjliOWE5ODBhNmJiOWEzOWM5OTM4ZTA4MzNlM2FjMjk4M2JhYWFjNTdkZjU4ZWJjZDQ4NzJmYjA1MzRjMDAyOTIiLCJ0YWciOiIifQ==', 'eyJpdiI6ImFnNk1vZHhpcVJpZnVrb3pNdXhhMlE9PSIsInZhbHVlIjoiUDQyNTByaVV2eGsyZEU0ckRzd0Y3cjVkTGtwSnBGeEduSHUvTkpDZkh0Ykw0WWFVekRvZ3J6OC9RUmtUNnFXSGo4ZFdUdXJqMGYvNEZnTHJjRnArN0pzMm96YWllOVM5TlBpVVVUaVJDVFFLaVJNMm9pdSswVWxaWnRxMVZ4TmIiLCJtYWMiOiIxMmE2ODUwNzBlMzVkZjUzYWMwMzI2NjYwMTFmYTgyN2U2YTJmNGVlZTZkZmM0YzRkMDAwYTkyNjBhZTQ5NTIxIiwidGFnIjoiIn0=', 'f75e063a-746d-4cee-be80-79f172953d43', 'settlement', 'bank_transfer', 'accept', NULL, '2026-11-10 10:57:20', '2026-11-10 10:28:20', '2026-11-10 10:28:20', '2026-11-10 10:28:55', '2026-11-10 10:28:55', NULL, '2026-11-10 03:28:20', '2026-11-10 03:28:55', 'sandbox', '2026-11-10 10:28:47', 'settlement_time', 'excluded', NULL, 'excluded', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `recovery_reservations`
--

CREATE TABLE `recovery_reservations` (
  `recovery_id` bigint(20) UNSIGNED NOT NULL,
  `reservation_id` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `recovery_reservations`
--

INSERT INTO `recovery_reservations` (`recovery_id`, `reservation_id`) VALUES
(1, 68),
(2, 68),
(2, 69),
(2, 70),
(3, 68),
(3, 69),
(3, 70),
(3, 71);

-- --------------------------------------------------------

--
-- Table structure for table `reservations`
--

CREATE TABLE `reservations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `event_schedule_id` bigint(20) UNSIGNED NOT NULL,
  `code` varchar(40) NOT NULL,
  `form_token` char(36) NOT NULL,
  `owner_hash` char(64) NOT NULL,
  `buyer_name` varchar(150) NOT NULL,
  `buyer_email` varchar(255) NOT NULL,
  `buyer_whatsapp` varchar(20) NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL,
  `unit_price` bigint(20) UNSIGNED NOT NULL,
  `total` bigint(20) UNSIGNED NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `payment_hold` tinyint(1) NOT NULL DEFAULT 0,
  `paid_at` datetime DEFAULT NULL,
  `seat_released_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `reservations`
--

INSERT INTO `reservations` (`id`, `event_schedule_id`, `code`, `form_token`, `owner_hash`, `buyer_name`, `buyer_email`, `buyer_whatsapp`, `quantity`, `unit_price`, `total`, `status`, `expires_at`, `created_at`, `updated_at`, `payment_hold`, `paid_at`, `seat_released_at`) VALUES
(1, 2, 'GS-2611-51B6C888596D1F0E', '1935570d-97ba-4f8c-8442-87541af43026', '47cdf5cd69f3097c78babe724359f611a43f5fe803b7a44a5bab8b82a7abc101', 'Pembeli Fixture Laporan', 'laporan.fixture@example.test', '081234567890', 1, 1000000, 1000000, 'confirmed', '2026-11-07 11:14:30', '2026-11-07 03:44:31', '2026-11-07 03:44:31', 0, '2026-11-04 10:00:00', NULL),
(2, 1, 'GS-2611-391B19D5C8578B1A', 'f871eff5-bbfe-496c-94f3-772819b4c1f4', '093979f36eebfcdb7456bd5c98500640178e7379d83fb127e1d0049a98f6b487', 'Pembeli Demo Sidang', 'tamu.sidang@example.test', '081234567890', 3, 100000, 300000, 'pending', '2026-11-07 11:17:18', '2026-11-07 03:47:18', '2026-11-07 03:47:19', 1, NULL, NULL),
(3, 3, 'GS-2609-7D0FCF8123924241', 'e1d1eecf-9a72-483a-a33a-4fa32249c2ba', 'e1d1eecf9a72983a233a4fa32249c2bae4b72966c6206f58246c421e03e3b2f4', 'Pembeli Demo 1001 Kelompok 1', 'oktober.1001.1@example.test', '081200001234', 1, 150000, 150000, 'confirmed', '2026-09-30 09:40:00', '2026-09-30 02:10:00', '2026-11-07 07:24:45', 0, '2026-09-30 09:15:00', NULL),
(4, 3, 'GS-2609-C9C03A8DD7F20252', '6aa18ff5-077c-4c68-ac9a-502ffb4b8088', '6aa18ff5077c4c68fc9a502ffb4b8088564a5717fdd3c464b3151cb442d2edb6', 'Pembeli Demo 1001 Kelompok 2', 'oktober.1001.2@example.test', '081200001234', 2, 150000, 300000, 'confirmed', '2026-09-30 09:50:00', '2026-09-30 02:20:00', '2026-11-07 07:24:45', 0, '2026-09-30 09:25:00', NULL),
(5, 3, 'GS-2609-8F8B01E447A0F2C4', '69a312d6-9cdf-48b0-a4cd-16171f527b13', '69a312d69cdf78b064cd16171f527b1327a044adcddcbe58475ef3e287aec9a2', 'Pembeli Demo 1001 Kelompok 3', 'oktober.1001.3@example.test', '081200001234', 3, 150000, 450000, 'confirmed', '2026-09-30 10:00:00', '2026-09-30 02:30:00', '2026-11-07 07:24:45', 0, '2026-09-30 09:35:00', NULL),
(6, 3, 'GS-2609-C49656DF35C8C0E3', '52c13be4-b646-44b2-a7fb-780775b4aa11', '52c13be4b64674b257fb780775b4aa1169665e8f9405f4646949d8b112ac0954', 'Pembeli Demo 1001 Kelompok 4', 'oktober.1001.4@example.test', '081200001234', 4, 150000, 600000, 'confirmed', '2026-09-30 10:10:00', '2026-09-30 02:40:00', '2026-11-07 07:24:45', 0, '2026-09-30 09:45:00', NULL),
(7, 3, 'GS-2609-1146CA31C6B4C3D3', '2e5cccac-0b51-47e9-a162-a81ce971156f', '2e5cccac0b5167e9b162a81ce971156f82b8be252e2dd02705d4e32a6f4c97ba', 'Pembeli Demo 1001 Kelompok 5', 'oktober.1001.5@example.test', '081200001234', 1, 150000, 150000, 'confirmed', '2026-09-30 10:20:00', '2026-09-30 02:50:00', '2026-11-07 07:24:45', 0, '2026-09-30 09:55:00', NULL),
(8, 3, 'GS-2609-79B77AD39DBA767F', '3962e173-cbd7-4d1a-a9c6-64a75a7b34b4', '3962e173cbd76d1ad9c664a75a7b34b493ce41550e75cd1d03dd2da7aaeb0d70', 'Pembeli Demo 1001 Kelompok 6', 'oktober.1001.6@example.test', '081200001234', 2, 150000, 300000, 'confirmed', '2026-09-30 10:30:00', '2026-09-30 03:00:00', '2026-11-07 07:24:45', 0, '2026-09-30 10:05:00', NULL),
(9, 3, 'GS-2609-27FB2B3FC6B542EA', 'ccf0444d-cd6a-473e-aa27-22d295379e06', 'ccf0444dcd6a673e1a2722d295379e06bc6d42aa6038a84047fbfc6a92e71730', 'Pembeli Demo 1001 Kelompok 7', 'oktober.1001.7@example.test', '081200001234', 3, 150000, 450000, 'confirmed', '2026-09-30 10:40:00', '2026-09-30 03:10:00', '2026-11-07 07:24:45', 0, '2026-09-30 10:15:00', NULL),
(10, 3, 'GS-2609-626931DADDC0FD75', 'eb99a4ea-e1f3-4336-a6a2-9060495be22b', 'eb99a4eae1f3e33606a29060495be22ba05ccc860ef7f87b976bd84f86b6b8cd', 'Pembeli Demo 1001 Kelompok 8', 'oktober.1001.8@example.test', '081200001234', 4, 150000, 600000, 'confirmed', '2026-09-30 10:50:00', '2026-09-30 03:20:00', '2026-11-07 07:24:45', 0, '2026-09-30 10:25:00', NULL),
(11, 4, 'GS-2610-826389CA66A1B7CD', 'ef6e8cf8-ab72-4fae-ad22-87d36e2900f9', 'ef6e8cf8ab724fae2d2287d36e2900f93e631a22a15243502f2e62ad2f58f715', 'Pembeli Demo 1003 Kelompok 1', 'oktober.1003.1@example.test', '081200001234', 1, 200000, 200000, 'confirmed', '2026-10-02 09:40:00', '2026-10-02 02:10:00', '2026-11-07 07:24:46', 0, '2026-10-02 09:15:00', NULL),
(12, 4, 'GS-2610-44D289F458FA314E', '9811010f-8857-4660-ae54-cb81501d9428', '9811010f8857f660de54cb81501d9428264a8033c53e55943a566352d5b3971a', 'Pembeli Demo 1003 Kelompok 2', 'oktober.1003.2@example.test', '081200001234', 2, 200000, 400000, 'confirmed', '2026-10-02 09:50:00', '2026-10-02 02:20:00', '2026-11-07 07:24:46', 0, '2026-10-02 09:25:00', NULL),
(13, 4, 'GS-2610-782AE9B7A40F1551', '28fbc0fa-086d-4149-aa22-9ff31ae1c13d', '28fbc0fa086d81497a229ff31ae1c13d39a27033e0e43480a0689ed7dcd20e5e', 'Pembeli Demo 1003 Kelompok 3', 'oktober.1003.3@example.test', '081200001234', 3, 200000, 600000, 'confirmed', '2026-10-02 10:00:00', '2026-10-02 02:30:00', '2026-11-07 07:24:46', 0, '2026-10-02 09:35:00', NULL),
(14, 4, 'GS-2610-347DFD70DCC0F75E', 'fe29e21b-ed9b-4228-a421-361e6e607db5', 'fe29e21bed9bf228c421361e6e607db5ddd3ac94cf46b262808c797088ed3b13', 'Pembeli Demo 1003 Kelompok 4', 'oktober.1003.4@example.test', '081200001234', 4, 200000, 800000, 'confirmed', '2026-10-02 10:10:00', '2026-10-02 02:40:00', '2026-11-07 07:24:46', 0, '2026-10-02 09:45:00', NULL),
(15, 4, 'GS-2610-BCC50CA8226A4515', 'e139e33b-7632-4b1f-adde-7465f608cf47', 'e139e33b76326b1f5dde7465f608cf474140efad194b7135b06b26d00e171d74', 'Pembeli Demo 1003 Kelompok 5', 'oktober.1003.5@example.test', '081200001234', 1, 200000, 200000, 'confirmed', '2026-10-02 10:20:00', '2026-10-02 02:50:00', '2026-11-07 07:24:46', 0, '2026-10-02 09:55:00', NULL),
(16, 4, 'GS-2610-6058087B260DD5D3', 'bee42331-5ecc-4d44-a3b8-c87049e359c4', 'bee423315eccad4443b8c87049e359c47e72bde405483728da3928985793bc2c', 'Pembeli Demo 1003 Kelompok 6', 'oktober.1003.6@example.test', '081200001234', 2, 200000, 400000, 'confirmed', '2026-10-02 10:30:00', '2026-10-02 03:00:00', '2026-11-07 07:24:46', 0, '2026-10-02 10:05:00', NULL),
(17, 4, 'GS-2610-E4FC89DD9973443E', 'd1db6677-0eb7-4275-a7c8-1143351b0b2c', 'd1db66770eb75275a7c81143351b0b2c3a38b590e99cdbae9d6969a251dc4758', 'Pembeli Demo 1003 Kelompok 7', 'oktober.1003.7@example.test', '081200001234', 3, 200000, 600000, 'confirmed', '2026-10-02 10:40:00', '2026-10-02 03:10:00', '2026-11-07 07:24:46', 0, '2026-10-02 10:15:00', NULL),
(18, 4, 'GS-2610-9B2356B171A7A755', '83cdcc58-bb05-4f40-aa8b-bc8c6dd8bac6', '83cdcc58bb054f40da8bbc8c6dd8bac6449da85620e044d0760801e04ba9ddae', 'Pembeli Demo 1003 Kelompok 8', 'oktober.1003.8@example.test', '081200001234', 2, 200000, 400000, 'confirmed', '2026-10-02 10:50:00', '2026-10-02 03:20:00', '2026-11-07 07:24:46', 0, '2026-10-02 10:25:00', NULL),
(19, 5, 'GS-2610-9EA63FD4B0F39972', 'a48b5e84-c56c-41b9-a0c8-d8431bff6a85', 'a48b5e84c56cb1b920c8d8431bff6a8509e86c19d835db23b06982064b4585a4', 'Pembeli Demo 1008 Kelompok 1', 'oktober.1008.1@example.test', '081200001234', 1, 250000, 250000, 'confirmed', '2026-10-07 09:40:00', '2026-10-07 02:10:00', '2026-11-07 07:24:47', 0, '2026-10-07 09:15:00', NULL),
(20, 5, 'GS-2610-499E461B1555C693', '30482053-56b3-45d4-a1c0-88530b045cb0', '3048205356b375d411c088530b045cb061450fedcbae4160d0fe15fce019215f', 'Pembeli Demo 1008 Kelompok 2', 'oktober.1008.2@example.test', '081200001234', 2, 250000, 500000, 'confirmed', '2026-10-07 09:50:00', '2026-10-07 02:20:00', '2026-11-07 07:24:47', 0, '2026-10-07 09:25:00', NULL),
(21, 5, 'GS-2610-0ECF747CC6114EA8', '7267eddc-488e-4016-aa03-ed9b672d4af5', '7267eddc488e00166a03ed9b672d4af53591193cc527f2d9ea030158a044b4a3', 'Pembeli Demo 1008 Kelompok 3', 'oktober.1008.3@example.test', '081200001234', 3, 250000, 750000, 'confirmed', '2026-10-07 10:00:00', '2026-10-07 02:30:00', '2026-11-07 07:24:47', 0, '2026-10-07 09:35:00', NULL),
(22, 5, 'GS-2610-B361CEC2B4A71D88', '43956c0e-4653-4ced-aed2-e7bb8b1fb03c', '43956c0e4653dced0ed2e7bb8b1fb03c489d171efd0f3af2ec52a129b1ecb315', 'Pembeli Demo 1008 Kelompok 4', 'oktober.1008.4@example.test', '081200001234', 4, 250000, 1000000, 'confirmed', '2026-10-07 10:10:00', '2026-10-07 02:40:00', '2026-11-07 07:24:47', 0, '2026-10-07 09:45:00', NULL),
(23, 5, 'GS-2610-3C9E134F6CDD74B0', '2a83c136-4291-4cfa-ab9d-c1034ae4b8eb', '2a83c1364291bcfa1b9dc1034ae4b8ebc1ab7e0ae0b0561adbf8cacad227358b', 'Pembeli Demo 1008 Kelompok 5', 'oktober.1008.5@example.test', '081200001234', 1, 250000, 250000, 'confirmed', '2026-10-07 10:20:00', '2026-10-07 02:50:00', '2026-11-07 07:24:47', 0, '2026-10-07 09:55:00', NULL),
(24, 5, 'GS-2610-7D0BBB1DFD22E569', '9ac758d6-3703-4666-a671-77b87297f7ae', '9ac758d637032666967177b87297f7aebbb8a5c997d4b9441189ddeca308582f', 'Pembeli Demo 1008 Kelompok 6', 'oktober.1008.6@example.test', '081200001234', 2, 250000, 500000, 'confirmed', '2026-10-07 10:30:00', '2026-10-07 03:00:00', '2026-11-07 07:24:47', 0, '2026-10-07 10:05:00', NULL),
(25, 5, 'GS-2610-47F1E57D69ED6EFD', '33b21704-990d-4c1b-aed5-87ec89a7377a', '33b21704990d5c1b2ed587ec89a7377aaa5401643d623c1ca126d984a15d045f', 'Pembeli Demo 1008 Kelompok 7', 'oktober.1008.7@example.test', '081200001234', 3, 250000, 750000, 'confirmed', '2026-10-07 10:40:00', '2026-10-07 03:10:00', '2026-11-07 07:24:47', 0, '2026-10-07 10:15:00', NULL),
(26, 6, 'GS-2610-086F891D2EEE49A1', '4583af00-4e45-4d88-ae03-aa39f66325b4', '4583af004e452d886e03aa39f66325b49366c5e6e56e63da3e9661b1d2051fd8', 'Pembeli Demo 1010 Kelompok 1', 'oktober.1010.1@example.test', '081200001234', 1, 175000, 175000, 'confirmed', '2026-10-09 09:40:00', '2026-10-09 02:10:00', '2026-11-07 07:24:47', 0, '2026-10-09 09:15:00', NULL),
(27, 6, 'GS-2610-70CE2F85D183FA9C', 'd4793ec9-639a-4502-a418-ede55192d703', 'd4793ec9639ab502a418ede55192d7039702f076ad611990ec864f7e9d7c0a0a', 'Pembeli Demo 1010 Kelompok 2', 'oktober.1010.2@example.test', '081200001234', 2, 175000, 350000, 'confirmed', '2026-10-09 09:50:00', '2026-10-09 02:20:00', '2026-11-07 07:24:47', 0, '2026-10-09 09:25:00', NULL),
(28, 6, 'GS-2610-E053958BF01C8B18', '525b1597-9f44-4ff0-ac22-14f80ae8c8f8', '525b15979f449ff00c2214f80ae8c8f80ed52dc79822b8652e647d7aaad8e074', 'Pembeli Demo 1010 Kelompok 3', 'oktober.1010.3@example.test', '081200001234', 3, 175000, 525000, 'confirmed', '2026-10-09 10:00:00', '2026-10-09 02:30:00', '2026-11-07 07:24:47', 0, '2026-10-09 09:35:00', NULL),
(29, 6, 'GS-2610-B0B03E4F7A1A6F74', '29e84bf3-86e0-41b5-a5d3-1001be3cb23e', '29e84bf386e0a1b585d31001be3cb23e6b7d783a7dc1245e6f07ea83abfc7297', 'Pembeli Demo 1010 Kelompok 4', 'oktober.1010.4@example.test', '081200001234', 4, 175000, 700000, 'confirmed', '2026-10-09 10:10:00', '2026-10-09 02:40:00', '2026-11-07 07:24:47', 0, '2026-10-09 09:45:00', NULL),
(30, 6, 'GS-2610-396C2580A151BB4F', 'd79aa87f-7d5d-4972-a8a2-e2e0063b8a43', 'd79aa87f7d5d8972b8a2e2e0063b8a4346363d691b6c4adac893c7c14b0eca9d', 'Pembeli Demo 1010 Kelompok 5', 'oktober.1010.5@example.test', '081200001234', 1, 175000, 175000, 'confirmed', '2026-10-09 10:20:00', '2026-10-09 02:50:00', '2026-11-07 07:24:47', 0, '2026-10-09 09:55:00', NULL),
(31, 6, 'GS-2610-68072C33421D2FEE', '4d9485b0-991a-4f05-a784-396cb74d6dd6', '4d9485b0991abf055784396cb74d6dd62fcacaf22e9ff343951f140135f67ba0', 'Pembeli Demo 1010 Kelompok 6', 'oktober.1010.6@example.test', '081200001234', 2, 175000, 350000, 'confirmed', '2026-10-09 10:30:00', '2026-10-09 03:00:00', '2026-11-07 07:24:47', 0, '2026-10-09 10:05:00', NULL),
(32, 6, 'GS-2610-30FA36CED73DB5BA', '159657a6-d886-4c56-a6ab-917ff5dad4a6', '159657a6d8863c56c6ab917ff5dad4a6e057e65cfd8070e3677645f7de05b52b', 'Pembeli Demo 1010 Kelompok 7', 'oktober.1010.7@example.test', '081200001234', 3, 175000, 525000, 'confirmed', '2026-10-09 10:40:00', '2026-10-09 03:10:00', '2026-11-07 07:24:47', 0, '2026-10-09 10:15:00', NULL),
(33, 6, 'GS-2610-370F0A1B1CD3A553', '4435f0d1-fbcc-4651-aaf0-78c3572a074e', '4435f0d1fbcc4651faf078c3572a074e3c522d897d7c26b63db40cbf74d5c1a2', 'Pembeli Demo 1010 Kelompok 8', 'oktober.1010.8@example.test', '081200001234', 4, 175000, 700000, 'confirmed', '2026-10-09 10:50:00', '2026-10-09 03:20:00', '2026-11-07 07:24:47', 0, '2026-10-09 10:25:00', NULL),
(34, 7, 'GS-2610-4A2169F6BA43F731', 'ce12a956-6526-405a-a220-62ed20f2fccc', 'ce12a9566526a05a122062ed20f2fcccc28daf05e3efeaf5e5dbc55ae6d13bdd', 'Pembeli Demo 1015 Kelompok 1', 'oktober.1015.1@example.test', '081200001234', 1, 150000, 150000, 'confirmed', '2026-10-14 09:40:00', '2026-10-14 02:10:00', '2026-11-07 07:24:48', 0, '2026-10-14 09:15:00', NULL),
(35, 7, 'GS-2610-78D6AF50A8664375', 'f51cbb5b-7a10-4dff-a47d-d0c40b2e10bc', 'f51cbb5b7a101dffc47dd0c40b2e10bcefabcb3fdcb9d4e318f7df3829079d7b', 'Pembeli Demo 1015 Kelompok 2', 'oktober.1015.2@example.test', '081200001234', 2, 150000, 300000, 'confirmed', '2026-10-14 09:50:00', '2026-10-14 02:20:00', '2026-11-07 07:24:48', 0, '2026-10-14 09:25:00', NULL),
(36, 7, 'GS-2610-906A4B7061E1894D', 'a2f7e1ab-8eee-44ed-a69c-f29b4eda1ac9', 'a2f7e1ab8eeec4ed069cf29b4eda1ac97ac07e9da84d033a604909d0ceb96ce5', 'Pembeli Demo 1015 Kelompok 3', 'oktober.1015.3@example.test', '081200001234', 3, 150000, 450000, 'confirmed', '2026-10-14 10:00:00', '2026-10-14 02:30:00', '2026-11-07 07:24:48', 0, '2026-10-14 09:35:00', NULL),
(37, 7, 'GS-2610-540A892C701B6AF0', '99d90a8b-b9d8-46e0-a03c-ff02a444f770', '99d90a8bb9d826e0c03cff02a444f770450e7b5d94d68594b0cc661a2c8c16ba', 'Pembeli Demo 1015 Kelompok 4', 'oktober.1015.4@example.test', '081200001234', 4, 150000, 600000, 'confirmed', '2026-10-14 10:10:00', '2026-10-14 02:40:00', '2026-11-07 07:24:48', 0, '2026-10-14 09:45:00', NULL),
(38, 7, 'GS-2610-4D93E825F55A0A5D', '5b03d68d-372c-4df5-aa2a-cef601f0bac1', '5b03d68d372c4df5fa2acef601f0bac15c91e7259fbaa03945965052d3c35842', 'Pembeli Demo 1015 Kelompok 5', 'oktober.1015.5@example.test', '081200001234', 1, 150000, 150000, 'confirmed', '2026-10-14 10:20:00', '2026-10-14 02:50:00', '2026-11-07 07:24:48', 0, '2026-10-14 09:55:00', NULL),
(39, 7, 'GS-2610-73D30D872318687D', 'f872bb71-d6b9-48a2-aaa8-1916c1444786', 'f872bb71d6b918a24aa81916c1444786a0480f56f0cbb29558b48db0f5399ecf', 'Pembeli Demo 1015 Kelompok 6', 'oktober.1015.6@example.test', '081200001234', 2, 150000, 300000, 'confirmed', '2026-10-14 10:30:00', '2026-10-14 03:00:00', '2026-11-07 07:24:48', 0, '2026-10-14 10:05:00', NULL),
(40, 7, 'GS-2610-B06D33E8A2F38440', 'ae9f7273-3700-4ca2-a9a3-0c00c9b1640b', 'ae9f72733700fca259a30c00c9b1640b48b4822e7f3b6c358b847a08206a3d76', 'Pembeli Demo 1015 Kelompok 7', 'oktober.1015.7@example.test', '081200001234', 3, 150000, 450000, 'confirmed', '2026-10-14 10:40:00', '2026-10-14 03:10:00', '2026-11-07 07:24:48', 0, '2026-10-14 10:15:00', NULL),
(41, 7, 'GS-2610-5FB8C345DA081CD3', 'c99340f3-cbe8-4cc8-a431-4112f2e1e830', 'c99340f3cbe86cc8a4314112f2e1e830da4dd3087b26ca879a367cb2bc592fea', 'Pembeli Demo 1015 Kelompok 8', 'oktober.1015.8@example.test', '081200001234', 4, 150000, 600000, 'confirmed', '2026-10-14 10:50:00', '2026-10-14 03:20:00', '2026-11-07 07:24:48', 0, '2026-10-14 10:25:00', NULL),
(42, 7, 'GS-2610-71F7B56832D38639', '7ad3eb14-5393-4371-a3b8-65d53aa1493c', '7ad3eb145393637133b865d53aa1493c2416bf8a189cb641623f81ff29595422', 'Pembeli Demo 1015 Kelompok 9', 'oktober.1015.9@example.test', '081200001234', 1, 150000, 150000, 'confirmed', '2026-10-14 11:00:00', '2026-10-14 03:30:00', '2026-11-07 07:24:48', 0, '2026-10-14 10:35:00', NULL),
(43, 7, 'GS-2610-2DF62AF35AB48B2B', '99b42605-eb0f-4b7d-ad36-61f8abf1b88b', '99b42605eb0fdb7d9d3661f8abf1b88b492000ab58e3fc41d7c21e83a3d4f35f', 'Pembeli Demo 1015 Kelompok 10', 'oktober.1015.10@example.test', '081200001234', 1, 150000, 150000, 'confirmed', '2026-10-14 11:10:00', '2026-10-14 03:40:00', '2026-11-07 07:24:48', 0, '2026-10-14 10:45:00', NULL),
(44, 8, 'GS-2610-2DBBB4F20BF90C39', '92e8cc29-4e3b-408c-a296-bd17fab94079', '92e8cc294e3b408cb296bd17fab940797c10e78146db8d73fbd806616c3e91fb', 'Pembeli Demo 1017 Kelompok 1', 'oktober.1017.1@example.test', '081200001234', 1, 200000, 200000, 'confirmed', '2026-10-16 09:40:00', '2026-10-16 02:10:00', '2026-11-07 07:24:49', 0, '2026-10-16 09:15:00', NULL),
(45, 8, 'GS-2610-A2052972D4AA707C', '1149fe1e-3874-4b0f-a79b-c0b98fbf21f8', '1149fe1e38749b0fa79bc0b98fbf21f8480c05e6dff1dbf1f8c3dc3ea20c9086', 'Pembeli Demo 1017 Kelompok 2', 'oktober.1017.2@example.test', '081200001234', 2, 200000, 400000, 'confirmed', '2026-10-16 09:50:00', '2026-10-16 02:20:00', '2026-11-07 07:24:49', 0, '2026-10-16 09:25:00', NULL),
(46, 8, 'GS-2610-2FBC5279EF274F4E', '4e5d72dc-c609-4f71-a116-5a75d2c3a466', '4e5d72dcc6092f7141165a75d2c3a4668573418ac5de45d773790411bc9241dd', 'Pembeli Demo 1017 Kelompok 3', 'oktober.1017.3@example.test', '081200001234', 3, 200000, 600000, 'confirmed', '2026-10-16 10:00:00', '2026-10-16 02:30:00', '2026-11-07 07:24:49', 0, '2026-10-16 09:35:00', NULL),
(47, 8, 'GS-2610-2CED86CA36C458B3', '2998050e-e1fd-4a4c-af8d-1b6bb84559a9', '2998050ee1fdca4c0f8d1b6bb84559a9305fd67b5d4dc8483423aea02424e436', 'Pembeli Demo 1017 Kelompok 4', 'oktober.1017.4@example.test', '081200001234', 4, 200000, 800000, 'confirmed', '2026-10-16 10:10:00', '2026-10-16 02:40:00', '2026-11-07 07:24:49', 0, '2026-10-16 09:45:00', NULL),
(48, 8, 'GS-2610-33455F58E34DDB72', 'b720404a-eacf-4ba8-a4a5-f3eb42860ebd', 'b720404aeacfeba8a4a5f3eb42860ebd52a57014a7b0f5ecb008869e2232114e', 'Pembeli Demo 1017 Kelompok 5', 'oktober.1017.5@example.test', '081200001234', 1, 200000, 200000, 'confirmed', '2026-10-16 10:20:00', '2026-10-16 02:50:00', '2026-11-07 07:24:49', 0, '2026-10-16 09:55:00', NULL),
(49, 8, 'GS-2610-F51E5B6384145E5E', '9c80d561-2734-4e0f-a6ce-14800e9aa7f5', '9c80d56127346e0fe6ce14800e9aa7f51a4c2f0c08143d1821345582310ae451', 'Pembeli Demo 1017 Kelompok 6', 'oktober.1017.6@example.test', '081200001234', 2, 200000, 400000, 'confirmed', '2026-10-16 10:30:00', '2026-10-16 03:00:00', '2026-11-07 07:24:49', 0, '2026-10-16 10:05:00', NULL),
(50, 8, 'GS-2610-B3787BE4DFFDEF1F', 'd05b5ca5-6cfa-4442-a72e-1c7167f39b15', 'd05b5ca56cfa5442172e1c7167f39b1521849eae71be84e409709a4110a5d9ce', 'Pembeli Demo 1017 Kelompok 7', 'oktober.1017.7@example.test', '081200001234', 3, 200000, 600000, 'confirmed', '2026-10-16 10:40:00', '2026-10-16 03:10:00', '2026-11-07 07:24:49', 0, '2026-10-16 10:15:00', NULL),
(51, 8, 'GS-2610-065AD69B17BF5B76', 'a53e399f-2684-4376-af95-9b79ef2af033', 'a53e399f2684e3769f959b79ef2af033c99152f6220385af1ea3f4b47045c426', 'Pembeli Demo 1017 Kelompok 8', 'oktober.1017.8@example.test', '081200001234', 4, 200000, 800000, 'confirmed', '2026-10-16 10:50:00', '2026-10-16 03:20:00', '2026-11-07 07:24:49', 0, '2026-10-16 10:25:00', NULL),
(52, 9, 'GS-2610-0B6E69DF21E20284', '67678f04-5704-4eab-a2e5-4a1c5512a0c0', '67678f045704deab72e54a1c5512a0c0241969b82e507dc44f5bc6aa9280b1a3', 'Pembeli Demo 1022 Kelompok 1', 'oktober.1022.1@example.test', '081200001234', 1, 250000, 250000, 'confirmed', '2026-10-21 09:40:00', '2026-10-21 02:10:00', '2026-11-07 07:24:49', 0, '2026-10-21 09:15:00', NULL),
(53, 9, 'GS-2610-1E8B008CDF4F8D33', '5ccfcd27-1ab2-413f-a9a6-80eb9b3ac048', '5ccfcd271ab2a13f19a680eb9b3ac0486a331968593dd0d6ba8d1c5d803e53db', 'Pembeli Demo 1022 Kelompok 2', 'oktober.1022.2@example.test', '081200001234', 2, 250000, 500000, 'confirmed', '2026-10-21 09:50:00', '2026-10-21 02:20:00', '2026-11-07 07:24:49', 0, '2026-10-21 09:25:00', NULL),
(54, 9, 'GS-2610-B72D4CA8BD6C95F7', '9687abc3-83c8-4201-adc4-723a8fd62e09', '9687abc383c892010dc4723a8fd62e095c37be14951cc0e035aa8aa9de78184c', 'Pembeli Demo 1022 Kelompok 3', 'oktober.1022.3@example.test', '081200001234', 3, 250000, 750000, 'confirmed', '2026-10-21 10:00:00', '2026-10-21 02:30:00', '2026-11-07 07:24:49', 0, '2026-10-21 09:35:00', NULL),
(55, 9, 'GS-2610-A6EAE8A2D8A960E1', '29cd5c84-44a0-436c-a764-1b23a6ef1fa3', '29cd5c8444a0e36c97641b23a6ef1fa30dfdc9c39eb9668c161cb195d8b8e86c', 'Pembeli Demo 1022 Kelompok 4', 'oktober.1022.4@example.test', '081200001234', 4, 250000, 1000000, 'confirmed', '2026-10-21 10:10:00', '2026-10-21 02:40:00', '2026-11-07 07:24:49', 0, '2026-10-21 09:45:00', NULL),
(56, 9, 'GS-2610-FF52BFF89F164048', 'ebfa1ad4-21f5-4eb2-a959-b50d26c9f088', 'ebfa1ad421f50eb24959b50d26c9f08850fd7f7dca5ae61511380d14862e9133', 'Pembeli Demo 1022 Kelompok 5', 'oktober.1022.5@example.test', '081200001234', 1, 250000, 250000, 'confirmed', '2026-10-21 10:20:00', '2026-10-21 02:50:00', '2026-11-07 07:24:49', 0, '2026-10-21 09:55:00', NULL),
(57, 9, 'GS-2610-E063E018ED2F0BE9', 'daf71a1b-c2b0-4c1a-ab01-ce7fe3b95a56', 'daf71a1bc2b07c1a8b01ce7fe3b95a563fabc5bd6ced3619bf3607012c6e814f', 'Pembeli Demo 1022 Kelompok 6', 'oktober.1022.6@example.test', '081200001234', 2, 250000, 500000, 'confirmed', '2026-10-21 10:30:00', '2026-10-21 03:00:00', '2026-11-07 07:24:49', 0, '2026-10-21 10:05:00', NULL),
(58, 9, 'GS-2610-43925A3B24191E1A', '59ea8921-171e-43a2-a91a-5a1cd13f17fb', '59ea8921171e83a2791a5a1cd13f17fb3e6c185b3bae056f3eb60ec033c709b5', 'Pembeli Demo 1022 Kelompok 7', 'oktober.1022.7@example.test', '081200001234', 3, 250000, 750000, 'confirmed', '2026-10-21 10:40:00', '2026-10-21 03:10:00', '2026-11-07 07:24:49', 0, '2026-10-21 10:15:00', NULL),
(59, 9, 'GS-2610-4CC24EA67B2C9541', 'f621f630-7ce9-4731-a45d-a03b47601792', 'f621f6307ce92731c45da03b47601792ee4fe31145e2c014ff94b93513867209', 'Pembeli Demo 1022 Kelompok 8', 'oktober.1022.8@example.test', '081200001234', 2, 250000, 500000, 'confirmed', '2026-10-21 10:50:00', '2026-10-21 03:20:00', '2026-11-07 07:24:49', 0, '2026-10-21 10:25:00', NULL),
(60, 10, 'GS-2610-B9E5F5F3674F10AC', '59ea9c50-646c-4162-a0c1-00ab5d809951', '59ea9c50646ca162f0c100ab5d809951868a08dd362b8b9b662eba4545328cd1', 'Pembeli Demo 1024 Kelompok 1', 'oktober.1024.1@example.test', '081200001234', 1, 175000, 175000, 'confirmed', '2026-10-23 09:40:00', '2026-10-23 02:10:00', '2026-11-07 07:24:50', 0, '2026-10-23 09:15:00', NULL),
(61, 10, 'GS-2610-6147783AFC9D310F', '55199c9b-6342-4c00-a17c-b28535c01999', '55199c9b6342dc00517cb28535c01999ed995c8e16ab10aabf8c2c04c485a39a', 'Pembeli Demo 1024 Kelompok 2', 'oktober.1024.2@example.test', '081200001234', 2, 175000, 350000, 'confirmed', '2026-10-23 09:50:00', '2026-10-23 02:20:00', '2026-11-07 07:24:50', 0, '2026-10-23 09:25:00', NULL),
(62, 10, 'GS-2610-1C0DD753ACC66193', '2a9fd2ba-7a0e-4d4b-abf5-3f272847e9f0', '2a9fd2ba7a0edd4b9bf53f272847e9f05ca0b1397bdf51570db64b64a7be0ca2', 'Pembeli Demo 1024 Kelompok 3', 'oktober.1024.3@example.test', '081200001234', 3, 175000, 525000, 'confirmed', '2026-10-23 10:00:00', '2026-10-23 02:30:00', '2026-11-07 07:24:50', 0, '2026-10-23 09:35:00', NULL),
(63, 10, 'GS-2610-9B579352A20498FB', '52d21568-a099-45f0-ac3f-cd93e16d4869', '52d21568a09945f08c3fcd93e16d4869798aa533a2faafa9a2b1c4466a4658cd', 'Pembeli Demo 1024 Kelompok 4', 'oktober.1024.4@example.test', '081200001234', 4, 175000, 700000, 'confirmed', '2026-10-23 10:10:00', '2026-10-23 02:40:00', '2026-11-07 07:24:50', 0, '2026-10-23 09:45:00', NULL),
(64, 10, 'GS-2610-3DA0B52DBDE8740F', '0518ff44-7c73-4117-a412-dfb976513595', '0518ff447c73d1174412dfb976513595468adfd69aed702cc27bd8c82bbe8f80', 'Pembeli Demo 1024 Kelompok 5', 'oktober.1024.5@example.test', '081200001234', 1, 175000, 175000, 'confirmed', '2026-10-23 10:20:00', '2026-10-23 02:50:00', '2026-11-07 07:24:50', 0, '2026-10-23 09:55:00', NULL),
(65, 10, 'GS-2610-0A069066B98873FC', '942d4dfc-c3be-4875-a7cd-53b33fa033a2', '942d4dfcc3beb87577cd53b33fa033a25628d37a15c2db636b68156bbda96f3e', 'Pembeli Demo 1024 Kelompok 6', 'oktober.1024.6@example.test', '081200001234', 2, 175000, 350000, 'confirmed', '2026-10-23 10:30:00', '2026-10-23 03:00:00', '2026-11-07 07:24:50', 0, '2026-10-23 10:05:00', NULL),
(66, 10, 'GS-2610-CC71986CB45B2A1A', 'f5437679-16ba-4413-a57b-eb915e64a4e4', 'f543767916ba6413a57beb915e64a4e4b5999c1e7b9d44c16eb76c7c140e9f7e', 'Pembeli Demo 1024 Kelompok 7', 'oktober.1024.7@example.test', '081200001234', 3, 175000, 525000, 'confirmed', '2026-10-23 10:40:00', '2026-10-23 03:10:00', '2026-11-07 07:24:50', 0, '2026-10-23 10:15:00', NULL),
(67, 1, 'GS-2611-132C0C57A97D7028', 'ff4c75d8-bafb-46c6-b38b-82593d528bcf', '32c9b94f78981d9ea1b1765ac86c7e2a46d9ecfc890fd6c3a18e781530a56dd3', 'Mahmud', 'mamud@gmail.com', '0899223399', 3, 100000, 300000, 'confirmed', '2026-11-09 12:51:07', '2026-11-09 05:21:07', '2026-11-09 05:22:01', 0, '2026-11-09 12:22:01', NULL),
(68, 1, 'GS-2611-0496608D8E2BCA5B', '9c91d630-dfda-4af6-9456-346d664196d5', '16b27089bbf1b245d19cc427e1fb9f2d5c5815c53a38b67545153ed0372bb941', 'Herman', 'ariansyahrangga0@gmail.com', '08222222222', 1, 100000, 100000, 'confirmed', '2026-11-09 15:29:27', '2026-11-09 07:59:27', '2026-11-09 08:00:00', 0, '2026-11-09 15:00:00', NULL),
(69, 1, 'GS-2611-D602128BA0BCB714', 'ef744c0f-173d-42bd-b969-0b431b335885', '16b27089bbf1b245d19cc427e1fb9f2d5c5815c53a38b67545153ed0372bb941', 'Alex', 'ariansyahrangga0@gmail.com', '08222222222', 1, 100000, 100000, 'pending', '2026-11-09 16:08:21', '2026-11-09 08:38:21', '2026-11-09 08:38:26', 1, NULL, NULL),
(70, 1, 'GS-2611-0895AB9C4E776747', '3845f5f5-c968-458f-a1ab-72e726b0959b', '16b27089bbf1b245d19cc427e1fb9f2d5c5815c53a38b67545153ed0372bb941', 'Salsa', 'ariansyahrangga0@gmail.com', '08222222222', 1, 100000, 100000, 'confirmed', '2026-11-09 17:26:46', '2026-11-09 09:56:46', '2026-11-09 09:57:10', 0, '2026-11-09 16:57:10', NULL),
(71, 11, 'GS-2611-2BD6DBF264CFDE6C', '09ffdef6-0fc8-49d3-aac2-f0aafaf501cc', '4ea276d3b27789b96a02860c88fe7d85f7216ba06a95d6db582081d80583b709', 'Dini', 'ariansyahrangga0@gmail.com', '08222222222', 2, 400000, 800000, 'confirmed', '2026-11-10 10:58:14', '2026-11-10 03:28:14', '2026-11-10 03:28:55', 0, '2026-11-10 10:28:55', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `reservation_emails`
--

CREATE TABLE `reservation_emails` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `reservation_id` bigint(20) UNSIGNED NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `queued_at` datetime DEFAULT NULL,
  `sent_at` datetime DEFAULT NULL,
  `problem` varchar(40) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `reservation_emails`
--

INSERT INTO `reservation_emails` (`id`, `reservation_id`, `status`, `queued_at`, `sent_at`, `problem`, `created_at`, `updated_at`) VALUES
(1, 70, 'sent', '2026-11-09 16:57:10', '2026-11-09 16:57:15', NULL, '2026-11-09 09:57:10', '2026-11-09 09:57:15'),
(2, 71, 'sent', '2026-11-10 10:28:55', '2026-11-10 10:29:00', NULL, '2026-11-10 03:28:55', '2026-11-10 03:29:00');

-- --------------------------------------------------------

--
-- Table structure for table `reservation_recoveries`
--

CREATE TABLE `reservation_recoveries` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `token_hash` char(64) NOT NULL,
  `email_hash` char(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `prepared_at` datetime DEFAULT NULL,
  `consumed_at` datetime DEFAULT NULL,
  `sent_at` datetime DEFAULT NULL,
  `problem` varchar(40) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `reservation_recoveries`
--

INSERT INTO `reservation_recoveries` (`id`, `token_hash`, `email_hash`, `expires_at`, `prepared_at`, `consumed_at`, `sent_at`, `problem`, `created_at`, `updated_at`) VALUES
(1, '68b6a102b8789db700583323fee816c889bcbf0bb412c3b81e12ef8120a79b29', 'e1c6f7853ad1609f1bdd30ce65b6fdbe676027a7462232e3b003656b4f6901c6', '2026-11-09 15:48:05', '2026-11-09 15:33:07', '2026-11-09 15:33:26', '2026-11-09 15:33:11', NULL, '2026-11-09 08:33:05', '2026-11-09 08:33:26'),
(2, '110f34837c9e1eda9d2b1be962249952399b624454e4641c4abaec09df779254', 'e1c6f7853ad1609f1bdd30ce65b6fdbe676027a7462232e3b003656b4f6901c6', '2026-11-09 17:12:26', '2026-11-09 16:57:27', '2026-11-09 16:58:42', '2026-11-09 16:57:29', NULL, '2026-11-09 09:57:26', '2026-11-09 09:58:42'),
(3, 'f04b9764d9aaebf09f071f1c10ddd3ea4a9f4e5a17174209142761a80f63b1f6', 'e1c6f7853ad1609f1bdd30ce65b6fdbe676027a7462232e3b003656b4f6901c6', '2026-11-10 10:45:05', '2026-11-10 10:30:06', '2026-11-10 10:30:38', '2026-11-10 10:30:07', NULL, '2026-11-10 03:30:05', '2026-11-10 03:30:38');

-- --------------------------------------------------------

--
-- Table structure for table `reservation_tickets`
--

CREATE TABLE `reservation_tickets` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `reservation_id` bigint(20) UNSIGNED NOT NULL,
  `position` int(10) UNSIGNED NOT NULL,
  `holder_name` varchar(150) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `code` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `reservation_tickets`
--

INSERT INTO `reservation_tickets` (`id`, `reservation_id`, `position`, `holder_name`, `created_at`, `updated_at`, `code`) VALUES
(1, 1, 1, 'Peserta Fixture Laporan', '2026-11-07 03:44:31', '2026-11-07 03:44:31', 'GS-3E1FCE2C94F5'),
(2, 2, 1, 'Ayu Demo', '2026-11-07 03:47:18', '2026-11-07 03:47:18', NULL),
(3, 2, 2, 'Bima Demo', '2026-11-07 03:47:18', '2026-11-07 03:47:18', NULL),
(4, 2, 3, 'Citra Demo', '2026-11-07 03:47:18', '2026-11-07 03:47:18', NULL),
(5, 3, 1, 'Citra Demo 1001 Kelompok 1 Peserta 1', '2026-09-30 02:10:00', '2026-09-30 02:15:00', 'GS-92999D8796CF'),
(6, 4, 1, 'Damar Demo 1001 Kelompok 2 Peserta 1', '2026-09-30 02:20:00', '2026-09-30 02:25:00', 'GS-36890EF0C6D2'),
(7, 4, 2, 'Eka Demo 1001 Kelompok 2 Peserta 2', '2026-09-30 02:20:00', '2026-09-30 02:25:00', 'GS-E032A26E6F98'),
(8, 5, 1, 'Eka Demo 1001 Kelompok 3 Peserta 1', '2026-09-30 02:30:00', '2026-09-30 02:35:00', 'GS-A7B348FA72E3'),
(9, 5, 2, 'Farah Demo 1001 Kelompok 3 Peserta 2', '2026-09-30 02:30:00', '2026-09-30 02:35:00', 'GS-68BBB9B22A4E'),
(10, 5, 3, 'Gilang Demo 1001 Kelompok 3 Peserta 3', '2026-09-30 02:30:00', '2026-09-30 02:35:00', 'GS-EC22EEF6DB9D'),
(11, 6, 1, 'Farah Demo 1001 Kelompok 4 Peserta 1', '2026-09-30 02:40:00', '2026-09-30 02:45:00', 'GS-CF585C7AFD34'),
(12, 6, 2, 'Gilang Demo 1001 Kelompok 4 Peserta 2', '2026-09-30 02:40:00', '2026-09-30 02:45:00', 'GS-A83CCF92F3D1'),
(13, 6, 3, 'Hana Demo 1001 Kelompok 4 Peserta 3', '2026-09-30 02:40:00', '2026-09-30 02:45:00', 'GS-9E79C910BBB9'),
(14, 6, 4, 'Ayu Demo 1001 Kelompok 4 Peserta 4', '2026-09-30 02:40:00', '2026-09-30 02:45:00', 'GS-162C1974A3C4'),
(15, 7, 1, 'Gilang Demo 1001 Kelompok 5 Peserta 1', '2026-09-30 02:50:00', '2026-09-30 02:55:00', 'GS-B739A6DA742F'),
(16, 8, 1, 'Hana Demo 1001 Kelompok 6 Peserta 1', '2026-09-30 03:00:00', '2026-09-30 03:05:00', 'GS-51069EECE191'),
(17, 8, 2, 'Ayu Demo 1001 Kelompok 6 Peserta 2', '2026-09-30 03:00:00', '2026-09-30 03:05:00', 'GS-76F6F29B29BA'),
(18, 9, 1, 'Ayu Demo 1001 Kelompok 7 Peserta 1', '2026-09-30 03:10:00', '2026-09-30 03:15:00', 'GS-411D08307AE3'),
(19, 9, 2, 'Bima Demo 1001 Kelompok 7 Peserta 2', '2026-09-30 03:10:00', '2026-09-30 03:15:00', 'GS-D8E38C6E93C3'),
(20, 9, 3, 'Citra Demo 1001 Kelompok 7 Peserta 3', '2026-09-30 03:10:00', '2026-09-30 03:15:00', 'GS-2A5F522EDD7B'),
(21, 10, 1, 'Bima Demo 1001 Kelompok 8 Peserta 1', '2026-09-30 03:20:00', '2026-09-30 03:25:00', 'GS-AE8939DDCFF9'),
(22, 10, 2, 'Citra Demo 1001 Kelompok 8 Peserta 2', '2026-09-30 03:20:00', '2026-09-30 03:25:00', 'GS-8480AEEDA2A1'),
(23, 10, 3, 'Damar Demo 1001 Kelompok 8 Peserta 3', '2026-09-30 03:20:00', '2026-09-30 03:25:00', 'GS-4ED746D454B3'),
(24, 10, 4, 'Eka Demo 1001 Kelompok 8 Peserta 4', '2026-09-30 03:20:00', '2026-09-30 03:25:00', 'GS-871A1CAACFAA'),
(25, 11, 1, 'Citra Demo 1003 Kelompok 1 Peserta 1', '2026-10-02 02:10:00', '2026-10-02 02:15:00', 'GS-FB81F8048116'),
(26, 12, 1, 'Damar Demo 1003 Kelompok 2 Peserta 1', '2026-10-02 02:20:00', '2026-10-02 02:25:00', 'GS-04CF93C6CF82'),
(27, 12, 2, 'Eka Demo 1003 Kelompok 2 Peserta 2', '2026-10-02 02:20:00', '2026-10-02 02:25:00', 'GS-FEFB944EE6F8'),
(28, 13, 1, 'Eka Demo 1003 Kelompok 3 Peserta 1', '2026-10-02 02:30:00', '2026-10-02 02:35:00', 'GS-40F4CFA881FB'),
(29, 13, 2, 'Farah Demo 1003 Kelompok 3 Peserta 2', '2026-10-02 02:30:00', '2026-10-02 02:35:00', 'GS-B956CACD939F'),
(30, 13, 3, 'Gilang Demo 1003 Kelompok 3 Peserta 3', '2026-10-02 02:30:00', '2026-10-02 02:35:00', 'GS-8E04A28751CA'),
(31, 14, 1, 'Farah Demo 1003 Kelompok 4 Peserta 1', '2026-10-02 02:40:00', '2026-10-02 02:45:00', 'GS-CB8A388A6A68'),
(32, 14, 2, 'Gilang Demo 1003 Kelompok 4 Peserta 2', '2026-10-02 02:40:00', '2026-10-02 02:45:00', 'GS-85456DB54843'),
(33, 14, 3, 'Hana Demo 1003 Kelompok 4 Peserta 3', '2026-10-02 02:40:00', '2026-10-02 02:45:00', 'GS-0B0E92A4F52F'),
(34, 14, 4, 'Ayu Demo 1003 Kelompok 4 Peserta 4', '2026-10-02 02:40:00', '2026-10-02 02:45:00', 'GS-C693E35855ED'),
(35, 15, 1, 'Gilang Demo 1003 Kelompok 5 Peserta 1', '2026-10-02 02:50:00', '2026-10-02 02:55:00', 'GS-572FE6DDD4BE'),
(36, 16, 1, 'Hana Demo 1003 Kelompok 6 Peserta 1', '2026-10-02 03:00:00', '2026-10-02 03:05:00', 'GS-9B7ADC4AED29'),
(37, 16, 2, 'Ayu Demo 1003 Kelompok 6 Peserta 2', '2026-10-02 03:00:00', '2026-10-02 03:05:00', 'GS-2A6E7DC51C3E'),
(38, 17, 1, 'Ayu Demo 1003 Kelompok 7 Peserta 1', '2026-10-02 03:10:00', '2026-10-02 03:15:00', 'GS-DABECB068041'),
(39, 17, 2, 'Bima Demo 1003 Kelompok 7 Peserta 2', '2026-10-02 03:10:00', '2026-10-02 03:15:00', 'GS-E50CA34A4378'),
(40, 17, 3, 'Citra Demo 1003 Kelompok 7 Peserta 3', '2026-10-02 03:10:00', '2026-10-02 03:15:00', 'GS-8391A16930F2'),
(41, 18, 1, 'Bima Demo 1003 Kelompok 8 Peserta 1', '2026-10-02 03:20:00', '2026-10-02 03:25:00', 'GS-0476BAD6ADF2'),
(42, 18, 2, 'Citra Demo 1003 Kelompok 8 Peserta 2', '2026-10-02 03:20:00', '2026-10-02 03:25:00', 'GS-44334D17E10D'),
(43, 19, 1, 'Citra Demo 1008 Kelompok 1 Peserta 1', '2026-10-07 02:10:00', '2026-10-07 02:15:00', 'GS-3C1F1FC5EE4E'),
(44, 20, 1, 'Damar Demo 1008 Kelompok 2 Peserta 1', '2026-10-07 02:20:00', '2026-10-07 02:25:00', 'GS-D3D7322F6310'),
(45, 20, 2, 'Eka Demo 1008 Kelompok 2 Peserta 2', '2026-10-07 02:20:00', '2026-10-07 02:25:00', 'GS-88D1DF218620'),
(46, 21, 1, 'Eka Demo 1008 Kelompok 3 Peserta 1', '2026-10-07 02:30:00', '2026-10-07 02:35:00', 'GS-35A042ABF8B7'),
(47, 21, 2, 'Farah Demo 1008 Kelompok 3 Peserta 2', '2026-10-07 02:30:00', '2026-10-07 02:35:00', 'GS-F4B6C89D573A'),
(48, 21, 3, 'Gilang Demo 1008 Kelompok 3 Peserta 3', '2026-10-07 02:30:00', '2026-10-07 02:35:00', 'GS-B4BDC8BCE647'),
(49, 22, 1, 'Farah Demo 1008 Kelompok 4 Peserta 1', '2026-10-07 02:40:00', '2026-10-07 02:45:00', 'GS-548680BDF61E'),
(50, 22, 2, 'Gilang Demo 1008 Kelompok 4 Peserta 2', '2026-10-07 02:40:00', '2026-10-07 02:45:00', 'GS-D1982DA4C896'),
(51, 22, 3, 'Hana Demo 1008 Kelompok 4 Peserta 3', '2026-10-07 02:40:00', '2026-10-07 02:45:00', 'GS-AC22A9E05555'),
(52, 22, 4, 'Ayu Demo 1008 Kelompok 4 Peserta 4', '2026-10-07 02:40:00', '2026-10-07 02:45:00', 'GS-B506C7B6C1BD'),
(53, 23, 1, 'Gilang Demo 1008 Kelompok 5 Peserta 1', '2026-10-07 02:50:00', '2026-10-07 02:55:00', 'GS-44AEFF18B0AA'),
(54, 24, 1, 'Hana Demo 1008 Kelompok 6 Peserta 1', '2026-10-07 03:00:00', '2026-10-07 03:05:00', 'GS-AAD3AA00F53E'),
(55, 24, 2, 'Ayu Demo 1008 Kelompok 6 Peserta 2', '2026-10-07 03:00:00', '2026-10-07 03:05:00', 'GS-DE2F1648E979'),
(56, 25, 1, 'Ayu Demo 1008 Kelompok 7 Peserta 1', '2026-10-07 03:10:00', '2026-10-07 03:15:00', 'GS-FAC4D77CA54E'),
(57, 25, 2, 'Bima Demo 1008 Kelompok 7 Peserta 2', '2026-10-07 03:10:00', '2026-10-07 03:15:00', 'GS-DC9C0930C867'),
(58, 25, 3, 'Citra Demo 1008 Kelompok 7 Peserta 3', '2026-10-07 03:10:00', '2026-10-07 03:15:00', 'GS-23BAAA0E8EF8'),
(59, 26, 1, 'Citra Demo 1010 Kelompok 1 Peserta 1', '2026-10-09 02:10:00', '2026-10-09 02:15:00', 'GS-D80E8E3C2F75'),
(60, 27, 1, 'Damar Demo 1010 Kelompok 2 Peserta 1', '2026-10-09 02:20:00', '2026-10-09 02:25:00', 'GS-4FEDCD597BD2'),
(61, 27, 2, 'Eka Demo 1010 Kelompok 2 Peserta 2', '2026-10-09 02:20:00', '2026-10-09 02:25:00', 'GS-B6AC9B8F5E5B'),
(62, 28, 1, 'Eka Demo 1010 Kelompok 3 Peserta 1', '2026-10-09 02:30:00', '2026-10-09 02:35:00', 'GS-DCA62D25614D'),
(63, 28, 2, 'Farah Demo 1010 Kelompok 3 Peserta 2', '2026-10-09 02:30:00', '2026-10-09 02:35:00', 'GS-ECBD8A6FD088'),
(64, 28, 3, 'Gilang Demo 1010 Kelompok 3 Peserta 3', '2026-10-09 02:30:00', '2026-10-09 02:35:00', 'GS-70132A43AFA5'),
(65, 29, 1, 'Farah Demo 1010 Kelompok 4 Peserta 1', '2026-10-09 02:40:00', '2026-10-09 02:45:00', 'GS-149EAFF666B8'),
(66, 29, 2, 'Gilang Demo 1010 Kelompok 4 Peserta 2', '2026-10-09 02:40:00', '2026-10-09 02:45:00', 'GS-7CA603B74F58'),
(67, 29, 3, 'Hana Demo 1010 Kelompok 4 Peserta 3', '2026-10-09 02:40:00', '2026-10-09 02:45:00', 'GS-06CB1617B5AD'),
(68, 29, 4, 'Ayu Demo 1010 Kelompok 4 Peserta 4', '2026-10-09 02:40:00', '2026-10-09 02:45:00', 'GS-43E62EA46F52'),
(69, 30, 1, 'Gilang Demo 1010 Kelompok 5 Peserta 1', '2026-10-09 02:50:00', '2026-10-09 02:55:00', 'GS-23F51C3F7BF4'),
(70, 31, 1, 'Hana Demo 1010 Kelompok 6 Peserta 1', '2026-10-09 03:00:00', '2026-10-09 03:05:00', 'GS-00A58DAF321B'),
(71, 31, 2, 'Ayu Demo 1010 Kelompok 6 Peserta 2', '2026-10-09 03:00:00', '2026-10-09 03:05:00', 'GS-0639B2CBAFB5'),
(72, 32, 1, 'Ayu Demo 1010 Kelompok 7 Peserta 1', '2026-10-09 03:10:00', '2026-10-09 03:15:00', 'GS-5CDDC6997510'),
(73, 32, 2, 'Bima Demo 1010 Kelompok 7 Peserta 2', '2026-10-09 03:10:00', '2026-10-09 03:15:00', 'GS-6834599DCAAE'),
(74, 32, 3, 'Citra Demo 1010 Kelompok 7 Peserta 3', '2026-10-09 03:10:00', '2026-10-09 03:15:00', 'GS-F6B874C431D1'),
(75, 33, 1, 'Bima Demo 1010 Kelompok 8 Peserta 1', '2026-10-09 03:20:00', '2026-10-09 03:25:00', 'GS-028A3DFC2604'),
(76, 33, 2, 'Citra Demo 1010 Kelompok 8 Peserta 2', '2026-10-09 03:20:00', '2026-10-09 03:25:00', 'GS-6AEDC836D042'),
(77, 33, 3, 'Damar Demo 1010 Kelompok 8 Peserta 3', '2026-10-09 03:20:00', '2026-10-09 03:25:00', 'GS-589A9EDB5A4C'),
(78, 33, 4, 'Eka Demo 1010 Kelompok 8 Peserta 4', '2026-10-09 03:20:00', '2026-10-09 03:25:00', 'GS-B7E9D576D06D'),
(79, 34, 1, 'Citra Demo 1015 Kelompok 1 Peserta 1', '2026-10-14 02:10:00', '2026-10-14 02:15:00', 'GS-3B89F8A974F5'),
(80, 35, 1, 'Damar Demo 1015 Kelompok 2 Peserta 1', '2026-10-14 02:20:00', '2026-10-14 02:25:00', 'GS-F4DB8B94A9BF'),
(81, 35, 2, 'Eka Demo 1015 Kelompok 2 Peserta 2', '2026-10-14 02:20:00', '2026-10-14 02:25:00', 'GS-AE7D03E060DC'),
(82, 36, 1, 'Eka Demo 1015 Kelompok 3 Peserta 1', '2026-10-14 02:30:00', '2026-10-14 02:35:00', 'GS-791A4F5B5E4D'),
(83, 36, 2, 'Farah Demo 1015 Kelompok 3 Peserta 2', '2026-10-14 02:30:00', '2026-10-14 02:35:00', 'GS-0960F4B1FE5C'),
(84, 36, 3, 'Gilang Demo 1015 Kelompok 3 Peserta 3', '2026-10-14 02:30:00', '2026-10-14 02:35:00', 'GS-8C2772279EE8'),
(85, 37, 1, 'Farah Demo 1015 Kelompok 4 Peserta 1', '2026-10-14 02:40:00', '2026-10-14 02:45:00', 'GS-CEE2559663D8'),
(86, 37, 2, 'Gilang Demo 1015 Kelompok 4 Peserta 2', '2026-10-14 02:40:00', '2026-10-14 02:45:00', 'GS-FA669ED1A1B8'),
(87, 37, 3, 'Hana Demo 1015 Kelompok 4 Peserta 3', '2026-10-14 02:40:00', '2026-10-14 02:45:00', 'GS-77337577CDDB'),
(88, 37, 4, 'Ayu Demo 1015 Kelompok 4 Peserta 4', '2026-10-14 02:40:00', '2026-10-14 02:45:00', 'GS-B1C30E8587C0'),
(89, 38, 1, 'Gilang Demo 1015 Kelompok 5 Peserta 1', '2026-10-14 02:50:00', '2026-10-14 02:55:00', 'GS-5D133F99A01C'),
(90, 39, 1, 'Hana Demo 1015 Kelompok 6 Peserta 1', '2026-10-14 03:00:00', '2026-10-14 03:05:00', 'GS-B48CF8F4E969'),
(91, 39, 2, 'Ayu Demo 1015 Kelompok 6 Peserta 2', '2026-10-14 03:00:00', '2026-10-14 03:05:00', 'GS-D2FFB4E14AD7'),
(92, 40, 1, 'Ayu Demo 1015 Kelompok 7 Peserta 1', '2026-10-14 03:10:00', '2026-10-14 03:15:00', 'GS-2A47E93B1E40'),
(93, 40, 2, 'Bima Demo 1015 Kelompok 7 Peserta 2', '2026-10-14 03:10:00', '2026-10-14 03:15:00', 'GS-8747CA08C229'),
(94, 40, 3, 'Citra Demo 1015 Kelompok 7 Peserta 3', '2026-10-14 03:10:00', '2026-10-14 03:15:00', 'GS-B7F236A229F8'),
(95, 41, 1, 'Bima Demo 1015 Kelompok 8 Peserta 1', '2026-10-14 03:20:00', '2026-10-14 03:25:00', 'GS-ECE3BEC8EC2B'),
(96, 41, 2, 'Citra Demo 1015 Kelompok 8 Peserta 2', '2026-10-14 03:20:00', '2026-10-14 03:25:00', 'GS-C87B665EB644'),
(97, 41, 3, 'Damar Demo 1015 Kelompok 8 Peserta 3', '2026-10-14 03:20:00', '2026-10-14 03:25:00', 'GS-EDE77835F07A'),
(98, 41, 4, 'Eka Demo 1015 Kelompok 8 Peserta 4', '2026-10-14 03:20:00', '2026-10-14 03:25:00', 'GS-9E4572494BEB'),
(99, 42, 1, 'Citra Demo 1015 Kelompok 9 Peserta 1', '2026-10-14 03:30:00', '2026-10-14 03:35:00', 'GS-4A3CB60BC14B'),
(100, 43, 1, 'Damar Demo 1015 Kelompok 10 Peserta 1', '2026-10-14 03:40:00', '2026-10-14 03:45:00', 'GS-4CACA9A7E619'),
(101, 44, 1, 'Citra Demo 1017 Kelompok 1 Peserta 1', '2026-10-16 02:10:00', '2026-10-16 02:15:00', 'GS-2E66F8EDC785'),
(102, 45, 1, 'Damar Demo 1017 Kelompok 2 Peserta 1', '2026-10-16 02:20:00', '2026-10-16 02:25:00', 'GS-BF53D6C6EF8B'),
(103, 45, 2, 'Eka Demo 1017 Kelompok 2 Peserta 2', '2026-10-16 02:20:00', '2026-10-16 02:25:00', 'GS-6654429F3520'),
(104, 46, 1, 'Eka Demo 1017 Kelompok 3 Peserta 1', '2026-10-16 02:30:00', '2026-10-16 02:35:00', 'GS-3A90EE0647E8'),
(105, 46, 2, 'Farah Demo 1017 Kelompok 3 Peserta 2', '2026-10-16 02:30:00', '2026-10-16 02:35:00', 'GS-941B009B204D'),
(106, 46, 3, 'Gilang Demo 1017 Kelompok 3 Peserta 3', '2026-10-16 02:30:00', '2026-10-16 02:35:00', 'GS-B7F74EAB70BD'),
(107, 47, 1, 'Farah Demo 1017 Kelompok 4 Peserta 1', '2026-10-16 02:40:00', '2026-10-16 02:45:00', 'GS-781C70F82FB0'),
(108, 47, 2, 'Gilang Demo 1017 Kelompok 4 Peserta 2', '2026-10-16 02:40:00', '2026-10-16 02:45:00', 'GS-3BE77F10DA7D'),
(109, 47, 3, 'Hana Demo 1017 Kelompok 4 Peserta 3', '2026-10-16 02:40:00', '2026-10-16 02:45:00', 'GS-9DDC695CA8C1'),
(110, 47, 4, 'Ayu Demo 1017 Kelompok 4 Peserta 4', '2026-10-16 02:40:00', '2026-10-16 02:45:00', 'GS-7731354EC2CB'),
(111, 48, 1, 'Gilang Demo 1017 Kelompok 5 Peserta 1', '2026-10-16 02:50:00', '2026-10-16 02:55:00', 'GS-00B17B6C4B8D'),
(112, 49, 1, 'Hana Demo 1017 Kelompok 6 Peserta 1', '2026-10-16 03:00:00', '2026-10-16 03:05:00', 'GS-7808DB3A6DD9'),
(113, 49, 2, 'Ayu Demo 1017 Kelompok 6 Peserta 2', '2026-10-16 03:00:00', '2026-10-16 03:05:00', 'GS-2A2E48B874FB'),
(114, 50, 1, 'Ayu Demo 1017 Kelompok 7 Peserta 1', '2026-10-16 03:10:00', '2026-10-16 03:15:00', 'GS-1A6C04F526C7'),
(115, 50, 2, 'Bima Demo 1017 Kelompok 7 Peserta 2', '2026-10-16 03:10:00', '2026-10-16 03:15:00', 'GS-4307B51FCEE1'),
(116, 50, 3, 'Citra Demo 1017 Kelompok 7 Peserta 3', '2026-10-16 03:10:00', '2026-10-16 03:15:00', 'GS-1CAA61A4FB2A'),
(117, 51, 1, 'Bima Demo 1017 Kelompok 8 Peserta 1', '2026-10-16 03:20:00', '2026-10-16 03:25:00', 'GS-FE3B1784F1CF'),
(118, 51, 2, 'Citra Demo 1017 Kelompok 8 Peserta 2', '2026-10-16 03:20:00', '2026-10-16 03:25:00', 'GS-844413F6EB96'),
(119, 51, 3, 'Damar Demo 1017 Kelompok 8 Peserta 3', '2026-10-16 03:20:00', '2026-10-16 03:25:00', 'GS-80930C44E4FF'),
(120, 51, 4, 'Eka Demo 1017 Kelompok 8 Peserta 4', '2026-10-16 03:20:00', '2026-10-16 03:25:00', 'GS-8566AD30EB6A'),
(121, 52, 1, 'Citra Demo 1022 Kelompok 1 Peserta 1', '2026-10-21 02:10:00', '2026-10-21 02:15:00', 'GS-682CC208A46F'),
(122, 53, 1, 'Damar Demo 1022 Kelompok 2 Peserta 1', '2026-10-21 02:20:00', '2026-10-21 02:25:00', 'GS-20D2250BA861'),
(123, 53, 2, 'Eka Demo 1022 Kelompok 2 Peserta 2', '2026-10-21 02:20:00', '2026-10-21 02:25:00', 'GS-1C9828E4BDF8'),
(124, 54, 1, 'Eka Demo 1022 Kelompok 3 Peserta 1', '2026-10-21 02:30:00', '2026-10-21 02:35:00', 'GS-C3532602CE24'),
(125, 54, 2, 'Farah Demo 1022 Kelompok 3 Peserta 2', '2026-10-21 02:30:00', '2026-10-21 02:35:00', 'GS-A8CB6CFDCE97'),
(126, 54, 3, 'Gilang Demo 1022 Kelompok 3 Peserta 3', '2026-10-21 02:30:00', '2026-10-21 02:35:00', 'GS-D77D52672753'),
(127, 55, 1, 'Farah Demo 1022 Kelompok 4 Peserta 1', '2026-10-21 02:40:00', '2026-10-21 02:45:00', 'GS-2021E41087D8'),
(128, 55, 2, 'Gilang Demo 1022 Kelompok 4 Peserta 2', '2026-10-21 02:40:00', '2026-10-21 02:45:00', 'GS-14A52F3FF0B2'),
(129, 55, 3, 'Hana Demo 1022 Kelompok 4 Peserta 3', '2026-10-21 02:40:00', '2026-10-21 02:45:00', 'GS-633892235946'),
(130, 55, 4, 'Ayu Demo 1022 Kelompok 4 Peserta 4', '2026-10-21 02:40:00', '2026-10-21 02:45:00', 'GS-CE19E8197445'),
(131, 56, 1, 'Gilang Demo 1022 Kelompok 5 Peserta 1', '2026-10-21 02:50:00', '2026-10-21 02:55:00', 'GS-10AF732B8BF3'),
(132, 57, 1, 'Hana Demo 1022 Kelompok 6 Peserta 1', '2026-10-21 03:00:00', '2026-10-21 03:05:00', 'GS-3678D4812D42'),
(133, 57, 2, 'Ayu Demo 1022 Kelompok 6 Peserta 2', '2026-10-21 03:00:00', '2026-10-21 03:05:00', 'GS-08EA17D2C9B6'),
(134, 58, 1, 'Ayu Demo 1022 Kelompok 7 Peserta 1', '2026-10-21 03:10:00', '2026-10-21 03:15:00', 'GS-A355F6AE005F'),
(135, 58, 2, 'Bima Demo 1022 Kelompok 7 Peserta 2', '2026-10-21 03:10:00', '2026-10-21 03:15:00', 'GS-D0D56552D8BD'),
(136, 58, 3, 'Citra Demo 1022 Kelompok 7 Peserta 3', '2026-10-21 03:10:00', '2026-10-21 03:15:00', 'GS-E1295CA16CEF'),
(137, 59, 1, 'Bima Demo 1022 Kelompok 8 Peserta 1', '2026-10-21 03:20:00', '2026-10-21 03:25:00', 'GS-0879C07F7651'),
(138, 59, 2, 'Citra Demo 1022 Kelompok 8 Peserta 2', '2026-10-21 03:20:00', '2026-10-21 03:25:00', 'GS-23DB6D332751'),
(139, 60, 1, 'Citra Demo 1024 Kelompok 1 Peserta 1', '2026-10-23 02:10:00', '2026-10-23 02:15:00', 'GS-349FA6D4CD5E'),
(140, 61, 1, 'Damar Demo 1024 Kelompok 2 Peserta 1', '2026-10-23 02:20:00', '2026-10-23 02:25:00', 'GS-A8009D4F9374'),
(141, 61, 2, 'Eka Demo 1024 Kelompok 2 Peserta 2', '2026-10-23 02:20:00', '2026-10-23 02:25:00', 'GS-A4511A73CA90'),
(142, 62, 1, 'Eka Demo 1024 Kelompok 3 Peserta 1', '2026-10-23 02:30:00', '2026-10-23 02:35:00', 'GS-D7A49421D2BB'),
(143, 62, 2, 'Farah Demo 1024 Kelompok 3 Peserta 2', '2026-10-23 02:30:00', '2026-10-23 02:35:00', 'GS-AFADFC0EA936'),
(144, 62, 3, 'Gilang Demo 1024 Kelompok 3 Peserta 3', '2026-10-23 02:30:00', '2026-10-23 02:35:00', 'GS-E81E4BD7B03E'),
(145, 63, 1, 'Farah Demo 1024 Kelompok 4 Peserta 1', '2026-10-23 02:40:00', '2026-10-23 02:45:00', 'GS-8D961A3793AC'),
(146, 63, 2, 'Gilang Demo 1024 Kelompok 4 Peserta 2', '2026-10-23 02:40:00', '2026-10-23 02:45:00', 'GS-E2531458B778'),
(147, 63, 3, 'Hana Demo 1024 Kelompok 4 Peserta 3', '2026-10-23 02:40:00', '2026-10-23 02:45:00', 'GS-13BB5C889B9E'),
(148, 63, 4, 'Ayu Demo 1024 Kelompok 4 Peserta 4', '2026-10-23 02:40:00', '2026-10-23 02:45:00', 'GS-67E92D5E6919'),
(149, 64, 1, 'Gilang Demo 1024 Kelompok 5 Peserta 1', '2026-10-23 02:50:00', '2026-10-23 02:55:00', 'GS-2708FC45BD53'),
(150, 65, 1, 'Hana Demo 1024 Kelompok 6 Peserta 1', '2026-10-23 03:00:00', '2026-10-23 03:05:00', 'GS-C8D0693D0A7A'),
(151, 65, 2, 'Ayu Demo 1024 Kelompok 6 Peserta 2', '2026-10-23 03:00:00', '2026-10-23 03:05:00', 'GS-0BD1214F94CB'),
(152, 66, 1, 'Ayu Demo 1024 Kelompok 7 Peserta 1', '2026-10-23 03:10:00', '2026-10-23 03:15:00', 'GS-A4AF9A5B9B8D'),
(153, 66, 2, 'Bima Demo 1024 Kelompok 7 Peserta 2', '2026-10-23 03:10:00', '2026-10-23 03:15:00', 'GS-5660168D5E96'),
(154, 66, 3, 'Citra Demo 1024 Kelompok 7 Peserta 3', '2026-10-23 03:10:00', '2026-10-23 03:15:00', 'GS-0B76F343CE27'),
(155, 67, 1, 'mahmud', '2026-11-09 05:21:08', '2026-11-09 05:22:01', 'GS-91D784B9C74A'),
(156, 67, 2, 'sauqi', '2026-11-09 05:21:08', '2026-11-09 05:22:01', 'GS-941F97E730E1'),
(157, 67, 3, 'sofia', '2026-11-09 05:21:08', '2026-11-09 05:22:01', 'GS-5845BF198DDA'),
(158, 68, 1, 'Herman', '2026-11-09 07:59:27', '2026-11-09 08:00:00', 'GS-5A972ED3A6BC'),
(159, 69, 1, 'Alex', '2026-11-09 08:38:21', '2026-11-09 08:38:21', NULL),
(160, 70, 1, 'Salsa', '2026-11-09 09:56:46', '2026-11-09 09:57:10', 'GS-896A6346F868'),
(161, 71, 1, 'Dini', '2026-11-10 03:28:14', '2026-11-10 03:28:55', 'GS-33B9C3CD2613'),
(162, 71, 2, 'Putri', '2026-11-10 03:28:14', '2026-11-10 03:28:55', 'GS-9CAADC481686');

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
('OlMzRIBgjSmwdxjQd88sjiDiKtpeCLjFgXxsnqTm', 3, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', 'eyJfdG9rZW4iOiJRUTVRcWVacWRoNVNMZDhvdWhJUm90MEtibXBTZkl3WFluTnlpREF5IiwidXJsIjpbXSwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cLzEyNy4wLjAuMTo4MDAxXC9hZG1pbiIsInJvdXRlIjoiYWRtaW4uZGFzaGJvYXJkIn0sIl9mbGFzaCI6eyJvbGQiOltdLCJuZXciOltdfSwibG9naW5fd2ViXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiOjMsInBhc3N3b3JkX2hhc2hfd2ViIjoiMzEwMjE5MjNmOGU2ODkzMTNmNWI4NWZlNTI0NDUzMGQ2MzIyMGY1YzY4MjY2ZWJjOTcyNjAzNmMzNzc5YTAxOSJ9', 1794306299);

-- --------------------------------------------------------

--
-- Table structure for table `social_event_account_mappings`
--

CREATE TABLE `social_event_account_mappings` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `receipt_account_id` bigint(20) UNSIGNED NOT NULL,
  `advance_account_id` bigint(20) UNSIGNED NOT NULL,
  `revenue_account_id` bigint(20) UNSIGNED NOT NULL,
  `updated_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `social_event_account_mappings`
--

INSERT INTO `social_event_account_mappings` (`id`, `receipt_account_id`, `advance_account_id`, `revenue_account_id`, `updated_by`, `created_at`, `updated_at`) VALUES
(1, 3, 4, 5, 1, '2026-11-07 03:44:29', '2026-11-07 03:44:29');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `is_admin` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `email_verified_at`, `password`, `remember_token`, `created_at`, `updated_at`, `is_admin`) VALUES
(1, 'Admin Demo Sidang', 'admin.sidang@example.test', '2026-11-07 03:44:29', '$2y$12$xoFxosIYHGc41ovWjt/Fx.9R1jLzI1ToiXA/3LGtzU4HPuXInnkE2', 'iwn8BnxWpq', '2026-11-07 03:44:29', '2026-11-07 03:44:29', 1),
(2, 'Salsa', 'salsa@gmail', NULL, '$2y$12$6SJYcSoRJRSe5W3WiGdCJupMnLIlepY2KLExPDg2/5PoGpKtRou.e', NULL, '2026-11-09 15:33:35', '2026-11-09 15:33:35', 1),
(3, 'Siska', 'siska@gmail.com', NULL, '$2y$12$aMnbcVGsMNwMbzYQzqxhvesZoRjWfDnKilp.8MyVbgPpE3YuwG5vS', NULL, '2026-11-09 15:34:50', '2026-11-09 15:34:50', 1);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `accounts`
--
ALTER TABLE `accounts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `accounts_code_unique` (`code`);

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
-- Indexes for table `event_categories`
--
ALTER TABLE `event_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `event_categories_name_key_unique` (`name_key`);

--
-- Indexes for table `event_expenses`
--
ALTER TABLE `event_expenses`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `event_expenses_reference_unique` (`reference`),
  ADD UNIQUE KEY `event_expenses_event_schedule_cost_id_unique` (`event_schedule_cost_id`),
  ADD KEY `event_expenses_expense_account_id_foreign` (`expense_account_id`),
  ADD KEY `event_expenses_funding_account_id_foreign` (`funding_account_id`),
  ADD KEY `event_expenses_created_by_foreign` (`created_by`),
  ADD KEY `event_expenses_posted_by_foreign` (`posted_by`),
  ADD KEY `event_expenses_event_schedule_id_paid_on_index` (`event_schedule_id`,`paid_on`),
  ADD KEY `event_expenses_status_paid_on_index` (`status`,`paid_on`);

--
-- Indexes for table `event_masters`
--
ALTER TABLE `event_masters`
  ADD PRIMARY KEY (`id`),
  ADD KEY `event_masters_event_category_id_foreign` (`event_category_id`);

--
-- Indexes for table `event_master_costs`
--
ALTER TABLE `event_master_costs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `event_master_costs_event_master_id_foreign` (`event_master_id`);

--
-- Indexes for table `event_schedules`
--
ALTER TABLE `event_schedules`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `event_schedules_slug_unique` (`slug`),
  ADD KEY `event_schedules_event_master_id_foreign` (`event_master_id`),
  ADD KEY `event_schedules_status_date_start_time_index` (`status`,`date`,`start_time`),
  ADD KEY `event_schedules_completed_by_foreign` (`completed_by`);

--
-- Indexes for table `event_schedule_costs`
--
ALTER TABLE `event_schedule_costs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `event_schedule_costs_event_schedule_id_foreign` (`event_schedule_id`);

--
-- Indexes for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
  ADD KEY `failed_jobs_connection_queue_failed_at_index` (`connection`,`queue`,`failed_at`);

--
-- Indexes for table `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `jobs_queue_index` (`queue`);

--
-- Indexes for table `job_batches`
--
ALTER TABLE `job_batches`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `journal_entries`
--
ALTER TABLE `journal_entries`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `journal_entries_reference_unique` (`reference`),
  ADD UNIQUE KEY `journal_entries_event_expense_id_unique` (`event_expense_id`),
  ADD UNIQUE KEY `journal_reservation_kind_unique` (`reservation_id`,`kind`),
  ADD UNIQUE KEY `journal_payment_kind_unique` (`payment_attempt_id`,`kind`),
  ADD UNIQUE KEY `journal_entries_advance_journal_id_unique` (`advance_journal_id`),
  ADD KEY `journal_entries_event_schedule_id_foreign` (`event_schedule_id`),
  ADD KEY `journal_entries_posted_by_foreign` (`posted_by`);

--
-- Indexes for table `journal_lines`
--
ALTER TABLE `journal_lines`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `journal_lines_journal_entry_id_position_unique` (`journal_entry_id`,`position`),
  ADD KEY `journal_lines_account_id_foreign` (`account_id`);

--
-- Indexes for table `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`email`);

--
-- Indexes for table `payment_attempts`
--
ALTER TABLE `payment_attempts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `payment_attempts_order_id_unique` (`order_id`),
  ADD KEY `payment_attempts_reservation_id_foreign` (`reservation_id`),
  ADD KEY `payment_attempts_closed_at_paid_at_index` (`closed_at`,`paid_at`);

--
-- Indexes for table `recovery_reservations`
--
ALTER TABLE `recovery_reservations`
  ADD PRIMARY KEY (`recovery_id`,`reservation_id`),
  ADD KEY `recovery_reservations_reservation_id_foreign` (`reservation_id`);

--
-- Indexes for table `reservations`
--
ALTER TABLE `reservations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `reservations_code_unique` (`code`),
  ADD UNIQUE KEY `reservations_form_token_unique` (`form_token`),
  ADD KEY `reservations_seat_holds_index` (`event_schedule_id`,`status`,`expires_at`),
  ADD KEY `reservations_status_expiry_index` (`status`,`expires_at`);

--
-- Indexes for table `reservation_emails`
--
ALTER TABLE `reservation_emails`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `reservation_emails_reservation_id_unique` (`reservation_id`),
  ADD KEY `reservation_emails_status_index` (`status`);

--
-- Indexes for table `reservation_recoveries`
--
ALTER TABLE `reservation_recoveries`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `reservation_recoveries_token_hash_unique` (`token_hash`),
  ADD KEY `reservation_recoveries_expires_at_index` (`expires_at`);

--
-- Indexes for table `reservation_tickets`
--
ALTER TABLE `reservation_tickets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `reservation_tickets_reservation_id_position_unique` (`reservation_id`,`position`),
  ADD UNIQUE KEY `reservation_tickets_code_unique` (`code`);

--
-- Indexes for table `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sessions_user_id_index` (`user_id`),
  ADD KEY `sessions_last_activity_index` (`last_activity`);

--
-- Indexes for table `social_event_account_mappings`
--
ALTER TABLE `social_event_account_mappings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `se_mapping_receipt_fk` (`receipt_account_id`),
  ADD KEY `se_mapping_advance_fk` (`advance_account_id`),
  ADD KEY `se_mapping_revenue_fk` (`revenue_account_id`),
  ADD KEY `se_mapping_admin_fk` (`updated_by`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_email_unique` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `accounts`
--
ALTER TABLE `accounts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `event_categories`
--
ALTER TABLE `event_categories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `event_expenses`
--
ALTER TABLE `event_expenses`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=44;

--
-- AUTO_INCREMENT for table `event_masters`
--
ALTER TABLE `event_masters`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `event_master_costs`
--
ALTER TABLE `event_master_costs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `event_schedules`
--
ALTER TABLE `event_schedules`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `event_schedule_costs`
--
ALTER TABLE `event_schedule_costs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=45;

--
-- AUTO_INCREMENT for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `journal_entries`
--
ALTER TABLE `journal_entries`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=175;

--
-- AUTO_INCREMENT for table `journal_lines`
--
ALTER TABLE `journal_lines`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=349;

--
-- AUTO_INCREMENT for table `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `payment_attempts`
--
ALTER TABLE `payment_attempts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=72;

--
-- AUTO_INCREMENT for table `reservations`
--
ALTER TABLE `reservations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=72;

--
-- AUTO_INCREMENT for table `reservation_emails`
--
ALTER TABLE `reservation_emails`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `reservation_recoveries`
--
ALTER TABLE `reservation_recoveries`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `reservation_tickets`
--
ALTER TABLE `reservation_tickets`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=163;

--
-- AUTO_INCREMENT for table `social_event_account_mappings`
--
ALTER TABLE `social_event_account_mappings`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `event_expenses`
--
ALTER TABLE `event_expenses`
  ADD CONSTRAINT `event_expenses_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `event_expenses_event_schedule_cost_id_foreign` FOREIGN KEY (`event_schedule_cost_id`) REFERENCES `event_schedule_costs` (`id`),
  ADD CONSTRAINT `event_expenses_event_schedule_id_foreign` FOREIGN KEY (`event_schedule_id`) REFERENCES `event_schedules` (`id`),
  ADD CONSTRAINT `event_expenses_expense_account_id_foreign` FOREIGN KEY (`expense_account_id`) REFERENCES `accounts` (`id`),
  ADD CONSTRAINT `event_expenses_funding_account_id_foreign` FOREIGN KEY (`funding_account_id`) REFERENCES `accounts` (`id`),
  ADD CONSTRAINT `event_expenses_posted_by_foreign` FOREIGN KEY (`posted_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `event_masters`
--
ALTER TABLE `event_masters`
  ADD CONSTRAINT `event_masters_event_category_id_foreign` FOREIGN KEY (`event_category_id`) REFERENCES `event_categories` (`id`);

--
-- Constraints for table `event_master_costs`
--
ALTER TABLE `event_master_costs`
  ADD CONSTRAINT `event_master_costs_event_master_id_foreign` FOREIGN KEY (`event_master_id`) REFERENCES `event_masters` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `event_schedules`
--
ALTER TABLE `event_schedules`
  ADD CONSTRAINT `event_schedules_completed_by_foreign` FOREIGN KEY (`completed_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `event_schedules_event_master_id_foreign` FOREIGN KEY (`event_master_id`) REFERENCES `event_masters` (`id`);

--
-- Constraints for table `event_schedule_costs`
--
ALTER TABLE `event_schedule_costs`
  ADD CONSTRAINT `event_schedule_costs_event_schedule_id_foreign` FOREIGN KEY (`event_schedule_id`) REFERENCES `event_schedules` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `journal_entries`
--
ALTER TABLE `journal_entries`
  ADD CONSTRAINT `journal_entries_advance_journal_id_foreign` FOREIGN KEY (`advance_journal_id`) REFERENCES `journal_entries` (`id`),
  ADD CONSTRAINT `journal_entries_event_expense_id_foreign` FOREIGN KEY (`event_expense_id`) REFERENCES `event_expenses` (`id`),
  ADD CONSTRAINT `journal_entries_event_schedule_id_foreign` FOREIGN KEY (`event_schedule_id`) REFERENCES `event_schedules` (`id`),
  ADD CONSTRAINT `journal_entries_payment_attempt_id_foreign` FOREIGN KEY (`payment_attempt_id`) REFERENCES `payment_attempts` (`id`),
  ADD CONSTRAINT `journal_entries_posted_by_foreign` FOREIGN KEY (`posted_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `journal_entries_reservation_id_foreign` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`id`);

--
-- Constraints for table `journal_lines`
--
ALTER TABLE `journal_lines`
  ADD CONSTRAINT `journal_lines_account_id_foreign` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`),
  ADD CONSTRAINT `journal_lines_journal_entry_id_foreign` FOREIGN KEY (`journal_entry_id`) REFERENCES `journal_entries` (`id`);

--
-- Constraints for table `payment_attempts`
--
ALTER TABLE `payment_attempts`
  ADD CONSTRAINT `payment_attempts_reservation_id_foreign` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`id`);

--
-- Constraints for table `recovery_reservations`
--
ALTER TABLE `recovery_reservations`
  ADD CONSTRAINT `recovery_reservations_recovery_id_foreign` FOREIGN KEY (`recovery_id`) REFERENCES `reservation_recoveries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `recovery_reservations_reservation_id_foreign` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `reservations`
--
ALTER TABLE `reservations`
  ADD CONSTRAINT `reservations_event_schedule_id_foreign` FOREIGN KEY (`event_schedule_id`) REFERENCES `event_schedules` (`id`);

--
-- Constraints for table `reservation_emails`
--
ALTER TABLE `reservation_emails`
  ADD CONSTRAINT `reservation_emails_reservation_id_foreign` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`id`);

--
-- Constraints for table `reservation_tickets`
--
ALTER TABLE `reservation_tickets`
  ADD CONSTRAINT `reservation_tickets_reservation_id_foreign` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `social_event_account_mappings`
--
ALTER TABLE `social_event_account_mappings`
  ADD CONSTRAINT `se_mapping_admin_fk` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `se_mapping_advance_fk` FOREIGN KEY (`advance_account_id`) REFERENCES `accounts` (`id`),
  ADD CONSTRAINT `se_mapping_receipt_fk` FOREIGN KEY (`receipt_account_id`) REFERENCES `accounts` (`id`),
  ADD CONSTRAINT `se_mapping_revenue_fk` FOREIGN KEY (`revenue_account_id`) REFERENCES `accounts` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
