-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: bikerental_db
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Current Database: `bikerental_db`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `bikerental_db` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;

USE `bikerental_db`;

--
-- Table structure for table `activity_log`
--

DROP TABLE IF EXISTS `activity_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `activity_log` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `event_type` varchar(40) NOT NULL,
  `username_typed` varchar(100) DEFAULT NULL,
  `user_ref` varchar(20) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `details` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_log_event` (`event_type`),
  KEY `idx_log_created` (`created_at`),
  KEY `idx_log_ip` (`ip_address`),
  KEY `idx_log_user` (`username_typed`)
) ENGINE=InnoDB AUTO_INCREMENT=246 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `activity_log`
--

LOCK TABLES `activity_log` WRITE;
/*!40000 ALTER TABLE `activity_log` DISABLE KEYS */;
INSERT INTO `activity_log` VALUES (1,'REGISTERED','jaytest01','2026-7777','::1','curl/8.21.0','Account saved, awaiting email verification','2026-11-03 23:03:43'),(2,'OTP_SENT','jaytest01','2026-7777','::1','curl/8.21.0','Registration code emailed','2026-11-03 23:03:43'),(3,'ACCOUNT_VERIFIED','jaytest01','2026-7777','::1','curl/8.21.0','Registration code accepted','2026-11-03 23:04:01'),(4,'OTP_SENT','admin','0000-0001','::1','curl/8.21.0','Log-in code emailed','2026-11-03 23:07:39'),(5,'LOGIN_SUCCESS','admin','0000-0001','::1','curl/8.21.0','Password and OTP accepted','2026-11-03 23:07:39'),(6,'LOGIN_FAILED','locktest','2026-9999','::1','curl/8.21.0','Wrong password','2026-11-03 23:08:04'),(7,'LOGIN_FAILED','locktest','2026-9999','::1','curl/8.21.0','Wrong password','2026-11-03 23:08:04'),(8,'LOCKOUT_TIER_1','locktest','2026-9999','::1','curl/8.21.0','3 consecutive failures','2026-11-03 23:08:04'),(9,'ALERT_EMAIL_SENT','locktest','2026-9999','::1','curl/8.21.0','Tier 1 alert to the account owner','2026-11-03 23:08:04'),(10,'LOGIN_FAILED','locktest','2026-9999','::1','curl/8.21.0','Wrong password','2026-11-03 23:08:04'),(11,'LOCKOUT_TIER_2','locktest','2026-9999','::1','curl/8.21.0','6 consecutive failures','2026-11-03 23:08:38'),(12,'ALERT_EMAIL_SENT','locktest','2026-9999','::1','curl/8.21.0','Tier 2 alert to the account owner','2026-11-03 23:08:38'),(13,'LOGIN_FAILED','locktest','2026-9999','::1','curl/8.21.0','Wrong password','2026-11-03 23:08:38'),(14,'LOCKOUT_TIER_3','locktest','2026-9999','::1','curl/8.21.0','9 consecutive failures','2026-11-03 23:08:44'),(15,'ALERT_EMAIL_SENT','locktest','2026-9999','::1','curl/8.21.0','Tier 3 alert to the account owner','2026-11-03 23:08:44'),(16,'LOGIN_FAILED','locktest','2026-9999','::1','curl/8.21.0','Wrong password','2026-11-03 23:08:44'),(17,'LOGIN_FAILED','ghost1',NULL,'::1','curl/8.21.0','Unknown username','2026-11-03 23:08:49'),(18,'LOGIN_FAILED','ghost2',NULL,'::1','curl/8.21.0','Unknown username','2026-11-03 23:08:50'),(19,'LOGIN_FAILED','ghost3',NULL,'::1','curl/8.21.0','Unknown username','2026-11-03 23:08:50'),(20,'LOGIN_FAILED','ghost4',NULL,'::1','curl/8.21.0','Unknown username','2026-11-03 23:08:51'),(21,'LOGIN_FAILED','ghost5',NULL,'::1','curl/8.21.0','Unknown username','2026-11-03 23:09:11'),(22,'IP_BLOCKED',NULL,NULL,'::1','curl/8.21.0','10 failures in ten minutes; blocked for 600 seconds','2026-11-03 23:09:11'),(23,'LOGIN_FAILED','ghost6',NULL,'::1','curl/8.21.0','Refused: IP is blocked','2026-11-03 23:09:12'),(24,'ADMIN_VIEWED_DASHBOARD','admin','0000-0001','::1','curl/8.21.0','Security monitoring dashboard opened','2026-11-03 23:49:54'),(25,'CAPTCHA_FAILED','otptest',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.26100.9711','Registration captcha','2026-11-07 23:33:43'),(26,'REGISTERED','otptest','2023-0147','127.0.0.1','Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.26100.9711','Account saved, awaiting email verification','2026-11-07 23:33:56'),(27,'OTP_SENT','otptest','2023-0147','127.0.0.1','Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.26100.9711','Registration code emailed','2026-11-07 23:34:00'),(28,'CAPTCHA_FAILED','otptest',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.26100.9711','Registration captcha','2026-11-07 23:35:28'),(29,'REGISTERED','otptest','2023-0147','127.0.0.1','Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.26100.9711','Account saved, awaiting email verification','2026-11-07 23:35:37'),(30,'OTP_SENT','otptest','2023-0147','127.0.0.1','Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.26100.9711','Registration code emailed','2026-11-07 23:35:40'),(31,'CAPTCHA_FAILED',NULL,NULL,'::1','curl/8.21.0','Registration captcha','2026-11-08 22:52:13'),(32,'CAPTCHA_FAILED','cocojhay',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','Registration captcha','2026-11-08 22:54:33'),(33,'CAPTCHA_FAILED','cocojhay',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','Registration captcha','2026-11-08 22:59:40'),(34,'ADMIN_VIEWED_DASHBOARD','admin','0000-0001','::1','curl/8.21.0','Security monitoring dashboard opened','2026-11-11 21:54:58'),(35,'ADMIN_ACCESS_DENIED','user017','0000-0017','::1','curl/8.21.0','Non-admin opened the monitoring dashboard','2026-11-11 21:55:04'),(36,'ADMIN_ACCESS_DENIED','user017','0000-0017','::1','curl/8.21.0','Non-admin opened the monitoring dashboard','2026-11-11 21:55:04'),(37,'CAPTCHA_FAILED','admin',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Log-in captcha','2026-11-11 22:22:09'),(38,'OTP_SENT','admin','0000-0001','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Log-in code emailed','2026-11-11 22:23:01'),(39,'LOGIN_SUCCESS','admin','0000-0001','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Password and OTP accepted','2026-11-11 22:23:20'),(40,'ADMIN_VIEWED_DASHBOARD','admin','0000-0001','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Security monitoring dashboard opened','2026-11-11 22:23:36'),(41,'OTP_SENT','admin','0000-0001','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Log-in code emailed','2026-11-11 22:30:01'),(42,'LOGIN_SUCCESS','admin','0000-0001','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Password and OTP accepted','2026-11-11 22:30:20'),(43,'OTP_SENT','admin','0000-0001','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Log-in code emailed','2026-11-11 22:51:51'),(44,'OTP_FAILED','admin','0000-0001','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Log-in code: wrong','2026-11-11 22:52:46'),(45,'OTP_SENT','admin','0000-0001','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Log-in code re-sent','2026-11-11 22:52:56'),(46,'LOGIN_SUCCESS','admin','0000-0001','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Password and OTP accepted','2026-11-11 22:53:10'),(47,'ADMIN_VIEWED_DASHBOARD','admin','0000-0001','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Security monitoring dashboard opened','2026-11-11 22:58:24'),(48,'ADMIN_VIEWED_DASHBOARD','admin','0000-0001','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Security monitoring dashboard opened','2026-11-11 22:58:30'),(49,'ADMIN_VIEWED_DASHBOARD','admin','0000-0001','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Security monitoring dashboard opened','2026-11-11 22:59:02'),(50,'OTP_SENT','admin','0000-0001','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Log-in code emailed','2026-11-11 23:02:15'),(51,'LOGIN_SUCCESS','admin','0000-0001','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Password and OTP accepted','2026-11-11 23:02:36'),(52,'ADMIN_VIEWED_DASHBOARD','admin','0000-0001','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Security monitoring dashboard opened','2026-11-11 23:02:40'),(53,'ADMIN_VIEWED_DASHBOARD','admin','0000-0001','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Security monitoring dashboard opened','2026-11-11 23:03:55'),(54,'CAPTCHA_FAILED','',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Log-in captcha','2026-11-15 23:58:33'),(55,'LOGIN_FAILED','jayaguelo_5',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Unknown username','2026-11-15 23:58:47'),(56,'LOGIN_FAILED','jayaguelo_5',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Unknown username','2026-11-15 23:58:57'),(57,'LOGIN_FAILED','jayaguelo_5',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Unknown username','2026-11-15 23:59:12'),(58,'LOGIN_FAILED','jayaguelo_5',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Unknown username','2026-11-15 23:59:31'),(59,'LOGIN_FAILED','jhayaguelo93@gmail.com',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Unknown username','2026-11-15 23:59:58'),(60,'LOGIN_FAILED','jhayaguelo93@gmail.com',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Unknown username','2026-11-16 00:00:12'),(61,'CAPTCHA_FAILED','',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Log-in captcha','2026-11-16 08:07:53'),(62,'CAPTCHA_FAILED','',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Log-in captcha','2026-11-16 08:07:54'),(63,'CAPTCHA_FAILED','',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Log-in captcha','2026-11-16 08:07:55'),(64,'CAPTCHA_FAILED','',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Log-in captcha','2026-11-16 08:07:55'),(65,'CAPTCHA_FAILED','',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Log-in captcha','2026-11-16 08:07:56'),(66,'CAPTCHA_FAILED','',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Log-in captcha','2026-11-16 08:07:56'),(67,'LOGIN_FAILED','jhayaguelo93@gmail.com',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Unknown username','2026-11-16 08:08:10'),(68,'CAPTCHA_FAILED','cocojay',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Registration captcha','2026-11-16 08:20:23'),(69,'REGISTERED','cocojay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Account saved, awaiting email verification','2026-11-16 08:24:17'),(70,'OTP_SENT','cocojay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Registration code emailed','2026-11-16 08:24:22'),(71,'ACCOUNT_VERIFIED','cocojay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Registration code accepted','2026-11-16 08:26:40'),(72,'OTP_SENT','cocojay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Log-in code emailed','2026-11-16 08:27:06'),(73,'LOGIN_SUCCESS','cocojay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Password and OTP accepted','2026-11-16 08:27:35'),(74,'LOGIN_FAILED','cocojay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Wrong password','2026-11-16 08:41:23'),(75,'LOGIN_FAILED','cocojay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Wrong password','2026-11-16 08:41:34'),(76,'LOCKOUT_TIER_1','cocojay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','3 consecutive failures','2026-11-16 08:41:45'),(77,'ALERT_EMAIL_SENT','cocojay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Tier 1 alert to the account owner','2026-11-16 08:41:49'),(78,'LOGIN_FAILED','cocojay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Wrong password','2026-11-16 08:41:49'),(79,'LOGIN_FAILED','cocojay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Wrong password','2026-11-16 08:42:43'),(80,'LOGIN_FAILED','cocojay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Wrong password','2026-11-16 08:43:37'),(81,'OTP_SENT','cocojay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Log-in code emailed','2026-11-16 08:44:10'),(82,'LOGIN_SUCCESS','cocojay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Password and OTP accepted','2026-11-16 08:44:35'),(83,'OTP_SENT','cocojay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Log-in code emailed','2026-11-16 09:03:04'),(84,'OTP_SENT','admin','0000-0001','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Log-in code emailed','2026-11-16 09:53:51'),(85,'LOGIN_SUCCESS','admin','0000-0001','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Password and OTP accepted','2026-11-16 09:54:17'),(86,'ADMIN_VIEWED_DASHBOARD','admin','0000-0001','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Security monitoring dashboard opened','2026-11-16 09:54:28'),(87,'ADMIN_VIEWED_DASHBOARD','admin','0000-0001','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Security monitoring dashboard opened','2026-11-16 09:54:40'),(88,'OTP_SENT','admin','0000-0001','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) OpenCode/2.1.4 Chrome/152.0.7977.167 Electron/44.9.1 Safari/537.36','Log-in code emailed','2026-11-16 10:00:21'),(89,'LOGIN_SUCCESS','admin','0000-0001','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) OpenCode/2.1.4 Chrome/152.0.7977.167 Electron/44.9.1 Safari/537.36','Password and OTP accepted','2026-11-16 10:00:31'),(90,'ADMIN_VIEWED_DASHBOARD','admin','0000-0001','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) OpenCode/2.1.4 Chrome/152.0.7977.167 Electron/44.9.1 Safari/537.36','Security monitoring dashboard opened','2026-11-16 10:00:56'),(91,'OTP_SENT','admin','0000-0001','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Log-in code emailed','2026-11-16 10:02:07'),(92,'LOGIN_SUCCESS','admin','0000-0001','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Password and OTP accepted','2026-11-16 10:02:36'),(93,'LOGIN_FAILED','nouser_xyz',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) OpenCode/2.1.4 Chrome/152.0.7977.167 Electron/44.9.1 Safari/537.36','Unknown username','2026-11-16 10:05:34'),(94,'OTP_SENT','cocojay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Log-in code emailed','2026-11-17 23:03:48'),(95,'OTP_SENT','cocojay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Log-in code emailed','2026-11-19 22:29:49'),(96,'OTP_SENT','cocojay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Log-in code re-sent','2026-11-19 22:30:52'),(97,'LOGIN_SUCCESS','cocojay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Password and OTP accepted','2026-11-19 22:31:13'),(98,'CAPTCHA_FAILED','admin',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Log-in captcha','2026-11-23 09:05:28'),(99,'LOGIN_FAILED','admin','0000-0001','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Wrong password','2026-11-23 09:05:41'),(100,'OTP_SENT','cocojay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Log-in code emailed','2026-11-23 09:06:13'),(101,'LOGIN_SUCCESS','cocojay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Password and OTP accepted','2026-11-23 09:06:45'),(102,'LOGIN_FAILED','cocojay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Wrong password','2026-11-23 09:07:19'),(103,'LOGIN_FAILED','cocojay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Wrong password','2026-11-23 09:07:33'),(104,'LOCKOUT_TIER_1','cocojay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','3 consecutive failures','2026-11-23 09:07:42'),(105,'ALERT_EMAIL_SENT','cocojay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Tier 1 alert to the account owner','2026-11-23 09:07:47'),(106,'LOGIN_FAILED','cocojay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Wrong password','2026-11-23 09:07:47'),(107,'CAPTCHA_FAILED','cocojay',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Log-in captcha','2026-11-23 09:26:39'),(108,'LOGIN_FAILED','cocojay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Wrong password','2026-11-23 09:26:53'),(109,'LOGIN_FAILED','cocojay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Wrong password','2026-11-23 09:27:02'),(110,'LOCKOUT_TIER_2','cocojay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','6 consecutive failures','2026-11-23 09:27:12'),(111,'ALERT_EMAIL_SENT','cocojay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Tier 2 alert to the account owner','2026-11-23 09:27:16'),(112,'LOGIN_FAILED','cocojay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Wrong password','2026-11-23 09:27:16'),(113,'ADMIN_VIEWED_DASHBOARD','admin','0000-0001','0.0.0.0','unknown','Security monitoring dashboard opened','2026-11-23 09:33:50'),(114,'ADMIN_VIEWED_DASHBOARD','admin','0000-0001','0.0.0.0','unknown','Security monitoring dashboard opened','2026-11-23 09:34:05'),(115,'ADMIN_ACCESS_DENIED','user017','0000-0017','0.0.0.0','unknown','Non-admin opened the monitoring dashboard','2026-11-23 09:34:13'),(116,'OTP_SENT','admin','0000-0001','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Log-in code emailed','2026-11-23 09:35:46'),(117,'LOGIN_SUCCESS','admin','0000-0001','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Password and OTP accepted','2026-11-23 09:36:40'),(118,'OTP_SENT','admin','0000-0001','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Log-in code emailed','2026-11-23 10:01:24'),(119,'LOGIN_SUCCESS','admin','0000-0001','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Password and OTP accepted','2026-11-23 10:01:41'),(120,'ADMIN_VIEWED_DASHBOARD','admin','0000-0001','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Security monitoring dashboard opened','2026-11-23 10:01:48'),(121,'ADMIN_VIEWED_DASHBOARD','admin','0000-0001','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Security monitoring dashboard opened','2026-11-23 10:01:57'),(122,'LOGIN_FAILED','cocojay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Wrong password','2026-11-23 10:12:09'),(123,'OTP_SENT','cocojay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Log-in code emailed','2026-11-23 10:12:38'),(124,'LOGIN_SUCCESS','cocojay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Password and OTP accepted','2026-11-23 10:12:59'),(125,'LOGIN_FAILED','cocojay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Wrong password','2026-11-23 10:27:50'),(126,'OTP_SENT','cocojay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Log-in code emailed','2026-11-23 10:28:15'),(127,'CAPTCHA_FAILED','cocojhay',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Log-in captcha','2026-11-23 15:31:17'),(128,'LOGIN_FAILED','cocojhay',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Unknown username','2026-11-23 15:31:36'),(129,'CAPTCHA_FAILED','cocojhay',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Log-in captcha','2026-11-23 15:50:09'),(130,'REGISTERED','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Account saved, awaiting email verification','2026-11-23 15:55:39'),(131,'OTP_SENT','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Registration code emailed','2026-11-23 15:55:45'),(132,'ACCOUNT_VERIFIED','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Registration code accepted','2026-11-23 15:56:15'),(133,'OTP_SENT','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Log-in code emailed','2026-11-23 15:56:34'),(134,'LOGIN_SUCCESS','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Password and OTP accepted','2026-11-23 15:57:12'),(135,'OTP_SENT','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Log-in code emailed','2026-11-23 18:41:23'),(136,'LOGIN_SUCCESS','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Password and OTP accepted','2026-11-23 18:41:42'),(137,'LOGIN_FAILED','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Wrong password','2026-11-23 19:04:54'),(138,'OTP_SENT','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Log-in code emailed','2026-11-23 19:05:23'),(139,'LOGIN_SUCCESS','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Password and OTP accepted','2026-11-23 19:05:52'),(140,'LOGIN_FAILED','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Wrong password','2026-11-23 19:06:42'),(141,'CAPTCHA_FAILED','cocojhay',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Log-in captcha','2026-11-23 19:06:52'),(142,'LOGIN_FAILED','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Wrong password','2026-11-23 19:07:00'),(143,'LOCKOUT_TIER_1','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','3 consecutive failures','2026-11-23 19:07:14'),(144,'ALERT_EMAIL_SENT','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Tier 1 alert to the account owner','2026-11-23 19:07:19'),(145,'LOGIN_FAILED','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Wrong password','2026-11-23 19:07:19'),(146,'RESET_REQUESTED','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Forgot Password started','2026-11-23 19:08:49'),(147,'CAPTCHA_FAILED','cocojhay',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Log-in captcha','2026-11-24 21:15:22'),(148,'OTP_SENT','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Log-in code emailed','2026-11-24 21:15:39'),(149,'LOGIN_SUCCESS','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Password and OTP accepted','2026-11-24 21:15:59'),(150,'OTP_SENT','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Log-in code emailed','2026-11-24 21:32:35'),(151,'LOGIN_SUCCESS','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Password and OTP accepted','2026-11-24 21:32:54'),(152,'LOGIN_FAILED','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Wrong password','2026-11-24 21:52:42'),(153,'OTP_SENT','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Log-in code emailed','2026-11-24 21:53:33'),(154,'LOGIN_SUCCESS','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Password and OTP accepted','2026-11-24 21:53:46'),(155,'LOGIN_FAILED','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Wrong password','2026-11-25 02:15:35'),(156,'LOGIN_FAILED','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Wrong password','2026-11-25 02:15:51'),(157,'LOCKOUT_TIER_1','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','3 consecutive failures','2026-11-25 02:16:12'),(158,'ALERT_EMAIL_SENT','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Tier 1 alert to the account owner','2026-11-25 02:16:17'),(159,'LOGIN_FAILED','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Wrong password','2026-11-25 02:16:17'),(160,'RESET_REQUESTED','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Forgot Password started','2026-11-25 02:19:10'),(161,'LOGIN_FAILED','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Wrong password','2026-11-25 09:36:16'),(162,'LOGIN_FAILED','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Wrong password','2026-11-25 09:36:30'),(163,'LOCKOUT_TIER_2','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','6 consecutive failures','2026-11-25 09:36:45'),(164,'ALERT_EMAIL_SENT','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Tier 2 alert to the account owner','2026-11-25 09:36:49'),(165,'LOGIN_FAILED','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Wrong password','2026-11-25 09:36:49'),(166,'OTP_SENT','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Log-in code emailed','2026-11-25 09:37:39'),(167,'LOGIN_SUCCESS','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Password and OTP accepted','2026-11-25 09:38:05'),(168,'OTP_SENT','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Log-in code emailed','2026-11-25 09:42:38'),(169,'LOGIN_SUCCESS','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Password and OTP accepted','2026-11-25 09:42:54'),(170,'OTP_SENT','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Log-in code emailed','2026-11-25 09:54:24'),(171,'LOGIN_SUCCESS','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Password and OTP accepted','2026-11-25 09:54:39'),(172,'LOGIN_FAILED','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Wrong password','2026-11-25 10:48:08'),(173,'OTP_SENT','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Log-in code emailed','2026-11-25 10:48:38'),(174,'LOGIN_SUCCESS','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Password and OTP accepted','2026-11-25 10:49:06'),(175,'CAPTCHA_FAILED','cocojhay',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Log-in captcha','2026-11-25 13:55:02'),(176,'LOGIN_FAILED','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Wrong password','2026-11-25 13:55:13'),(177,'RESET_REQUESTED','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Forgot Password started','2026-11-25 13:55:33'),(178,'OTP_SENT','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Password reset code emailed','2026-11-25 13:56:05'),(179,'OTP_SENT','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Password reset code re-sent','2026-11-25 13:57:10'),(180,'OTP_SENT','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Log-in code emailed','2026-11-25 14:03:38'),(181,'LOGIN_SUCCESS','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Password and OTP accepted','2026-11-25 14:03:52'),(182,'CAPTCHA_FAILED','cocojhay',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Log-in captcha','2026-11-25 14:28:12'),(183,'CAPTCHA_FAILED','cocojhay',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Log-in captcha','2026-11-25 14:36:01'),(184,'OTP_SENT','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Log-in code emailed','2026-11-25 14:36:29'),(185,'OTP_FAILED','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Log-in code: wrong','2026-11-25 14:36:47'),(186,'LOGIN_SUCCESS','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Password and OTP accepted','2026-11-25 14:36:57'),(187,'LOGIN_FAILED','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Wrong password','2026-11-26 09:01:28'),(188,'LOGIN_FAILED','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Wrong password','2026-11-26 09:01:59'),(189,'LOCKOUT_TIER_1','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','3 consecutive failures','2026-11-26 09:02:17'),(190,'ALERT_EMAIL_SENT','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Tier 1 alert to the account owner','2026-11-26 09:02:21'),(191,'LOGIN_FAILED','cocojhay','2023-1493','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Wrong password','2026-11-26 09:02:21'),(192,'CAPTCHA_FAILED','cocojhay',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Log-in captcha','2026-11-26 09:26:49'),(193,'LOGIN_FAILED','cocojhay',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Unknown username','2026-11-26 09:27:13'),(194,'REGISTERED','Cocojhay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Account saved, awaiting email verification','2026-11-26 09:36:14'),(195,'OTP_SENT','Cocojhay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Registration code emailed','2026-11-26 09:36:14'),(196,'OTP_SENT','Cocojhay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Registration code re-sent','2026-11-26 09:38:03'),(197,'ACCOUNT_VERIFIED','Cocojhay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Registration code accepted','2026-11-26 09:38:24'),(198,'LOGIN_FAILED','Cocojhay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Wrong password','2026-11-26 09:38:46'),(199,'RESET_REQUESTED','cocojhay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Forgot Password started','2026-11-26 09:40:09'),(200,'OTP_SENT','cocojhay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Password reset code emailed','2026-11-26 09:40:26'),(201,'RESET_REQUESTED','Cocojhay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Forgot Password started','2026-11-26 09:54:56'),(202,'OTP_SENT','Cocojhay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Password reset code emailed','2026-11-26 09:55:12'),(203,'LOGIN_FAILED','Cocojhay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Wrong password','2026-11-26 09:58:16'),(204,'RESET_REQUESTED','Cocojhay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Forgot Password started','2026-11-26 09:59:21'),(205,'OTP_SENT','Cocojhay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Password reset code emailed','2026-11-26 09:59:37'),(206,'PASSWORD_CHANGED','Cocojhay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Password changed after OTP','2026-11-26 10:00:20'),(207,'ALERT_EMAIL_SENT','Cocojhay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Password-changed notice to the account owner','2026-11-26 10:00:25'),(208,'LOGIN_FAILED','Cocojhay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Wrong password','2026-11-26 10:03:29'),(209,'RESET_REQUESTED','Cocojhay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Forgot Password started','2026-11-26 10:18:52'),(210,'OTP_SENT','Cocojhay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Password reset code emailed','2026-11-26 10:19:09'),(211,'PASSWORD_CHANGED','Cocojhay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Password changed after OTP','2026-11-26 10:20:16'),(212,'ALERT_EMAIL_SENT','Cocojhay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Password-changed notice to the account owner','2026-11-26 10:20:20'),(213,'LOGIN_FAILED','Cocojhay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Wrong password','2026-11-26 10:20:46'),(214,'LOGIN_FAILED','Cocojhay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Wrong password','2026-11-26 10:21:11'),(215,'LOCKOUT_TIER_1','Cocojhay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','3 consecutive failures','2026-11-26 10:22:10'),(216,'ALERT_EMAIL_SENT','Cocojhay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Tier 1 alert to the account owner','2026-11-26 10:22:13'),(217,'LOGIN_FAILED','Cocojhay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Wrong password','2026-11-26 10:22:13'),(218,'LOGIN_FAILED','Cocojhay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Wrong password','2026-11-26 10:22:49'),(219,'CAPTCHA_FAILED','Cocojhay',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Log-in captcha','2026-11-26 10:26:22'),(220,'RESET_REQUESTED','Cocojhay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Forgot Password started','2026-11-26 10:36:39'),(221,'OTP_SENT','Cocojhay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Password reset code emailed','2026-11-26 10:36:58'),(222,'PASSWORD_CHANGED','Cocojhay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Password changed after OTP','2026-11-26 10:37:57'),(223,'ALERT_EMAIL_SENT','Cocojhay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Password-changed notice to the account owner','2026-11-26 10:38:01'),(224,'OTP_SENT','Cocojhay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Log-in code emailed','2026-11-26 10:38:27'),(225,'OTP_FAILED','Cocojhay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Log-in code: wrong','2026-11-26 10:38:43'),(226,'OTP_FAILED','Cocojhay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Log-in code: wrong','2026-11-26 10:38:51'),(227,'OTP_SENT','Cocojhay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Log-in code re-sent','2026-11-26 10:39:42'),(228,'LOGIN_SUCCESS','Cocojhay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Password and OTP accepted','2026-11-26 10:39:55'),(229,'CAPTCHA_FAILED','Cocojhay',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Log-in captcha','2026-11-26 10:53:53'),(230,'LOGIN_FAILED','Cocojhay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Wrong password','2026-11-26 10:54:17'),(231,'LOGIN_FAILED','Cocojhay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Wrong password','2026-11-26 10:55:58'),(232,'LOCKOUT_TIER_1','Cocojhay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','3 consecutive failures','2026-11-26 10:56:17'),(233,'ALERT_EMAIL_SENT','Cocojhay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Tier 1 alert to the account owner','2026-11-26 10:56:21'),(234,'LOGIN_FAILED','Cocojhay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Wrong password','2026-11-26 10:56:21'),(235,'LOGIN_FAILED','Cocojhay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Wrong password','2026-11-26 10:57:08'),(236,'OTP_SENT','Cocojhay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Log-in code emailed','2026-11-26 10:57:33'),(237,'LOGIN_SUCCESS','Cocojhay','2023-1492','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Password and OTP accepted','2026-11-26 10:57:51'),(238,'CAPTCHA_FAILED','sad',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Log-in captcha','2026-11-28 22:10:15'),(239,'CAPTCHA_FAILED','sad',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Log-in captcha','2026-11-28 22:10:25'),(240,'CAPTCHA_FAILED','sad',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Log-in captcha','2026-11-28 22:10:39'),(241,'CAPTCHA_FAILED','sad',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Log-in captcha','2026-11-28 22:10:46'),(242,'CAPTCHA_FAILED','cocojhay',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Log-in captcha','2026-11-28 22:11:17'),(243,'CAPTCHA_FAILED','cocojhay',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Log-in captcha','2026-11-28 22:11:21'),(244,'CAPTCHA_FAILED','cocojhay',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Log-in captcha','2026-11-28 22:11:26'),(245,'CAPTCHA_FAILED','cocojhay',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Log-in captcha','2026-11-28 22:11:34');
/*!40000 ALTER TABLE `activity_log` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bikes`
--

DROP TABLE IF EXISTS `bikes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bikes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `category` enum('Mountain','Road','Electric','Hybrid') NOT NULL,
  `price_per_day` decimal(10,2) NOT NULL,
  `status` enum('Available','Rented','Maintenance') NOT NULL DEFAULT 'Available',
  `image_url` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bikes`
--

LOCK TABLES `bikes` WRITE;
/*!40000 ALTER TABLE `bikes` DISABLE KEYS */;
INSERT INTO `bikes` VALUES (1,'Trail Blazer X1','Mountain',25.00,'Available','images/mountain_bike.jpg','Conquer rugged trails with full dual suspension, high-traction tires, and reliable hydraulic disc brakes.'),(2,'AeroSwift Pro','Road',30.00,'Available','images/road_bike.jpg','An ultra-lightweight carbon frame bike engineered for aerodynamic speed, efficiency, and long tarmac rides.'),(3,'VoltRide Cruiser','Electric',40.00,'Available','images/electric_bike.jpg','Cruise effortlessly around town with a powerful 500W pedal-assist motor, long battery range, and comfortable seat.'),(4,'CityFlow Hybrid','Hybrid',20.00,'Rented','images/hybrid_bike.jpg','The perfect balance of road speed and mountain comfort. Ideal for daily city commutes and leisure weekend trails.');
/*!40000 ALTER TABLE `bikes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ip_blocks`
--

DROP TABLE IF EXISTS `ip_blocks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ip_blocks` (
  `ip_address` varchar(45) NOT NULL,
  `failures` int(10) unsigned NOT NULL DEFAULT 0,
  `blocked_until` datetime NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`ip_address`),
  KEY `idx_block_until` (`blocked_until`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ip_blocks`
--

LOCK TABLES `ip_blocks` WRITE;
/*!40000 ALTER TABLE `ip_blocks` DISABLE KEYS */;
/*!40000 ALTER TABLE `ip_blocks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `otp_codes`
--

DROP TABLE IF EXISTS `otp_codes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `otp_codes` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_ref` varchar(20) NOT NULL,
  `purpose` enum('register','login','reset') NOT NULL,
  `code_hash` varchar(255) NOT NULL,
  `attempts` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `resends` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `expires_at` datetime NOT NULL,
  `used` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_otp_user` (`user_ref`,`purpose`,`used`)
) ENGINE=InnoDB AUTO_INCREMENT=51 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `otp_codes`
--

LOCK TABLES `otp_codes` WRITE;
/*!40000 ALTER TABLE `otp_codes` DISABLE KEYS */;
INSERT INTO `otp_codes` VALUES (41,'2023-1492','register','$2y$10$MN1edOCFpqVla20mFCp3Fef0Xy0QJOOP.4z5MI4oV5tVxq/Dx4XNy',0,0,'2026-11-26 09:41:14',1,'2026-11-26 09:36:14'),(42,'2023-1492','register','$2y$10$m65Pd7LHDj9w0KdeswGekOWH3laheV0zmnzF8rrdaN.evLyDUfUA2',0,0,'2026-11-26 09:42:57',1,'2026-11-26 09:37:58'),(43,'2023-1492','reset','$2y$10$UcBsyg/i2jYaGUuK./Fr2.b1ALAJYjfaF55rru260iD4s7aHUBUQa',0,0,'2026-11-26 09:45:22',1,'2026-11-26 09:40:22'),(44,'2023-1492','reset','$2y$10$uA1QeFQIqObYZYMIvKdilOizb8IjYn7.O9Zh4alFQb.T0phP1x5ve',0,0,'2026-11-26 10:00:08',1,'2026-11-26 09:55:08'),(45,'2023-1492','reset','$2y$10$PCc/mcZGbV/e689pkjh8U.4urn/b7.WG6qwDYFz9Ystm9T9QQQ.Ii',0,0,'2026-11-26 10:04:33',1,'2026-11-26 09:59:33'),(46,'2023-1492','reset','$2y$10$MdTCvdqYeve59BuIOTSmJeSkwo8F5hdQ7xjAxe814zrU/7JDIn88.',0,0,'2026-11-26 10:24:05',1,'2026-11-26 10:19:05'),(47,'2023-1492','reset','$2y$10$lqkGoDmqKRG6NVpH5yycM.h9dioRMjVq1zFJGM2tw8ZHqyvST1TWW',0,0,'2026-11-26 10:41:54',1,'2026-11-26 10:36:54'),(48,'2023-1492','login','$2y$10$9P.e2.B/bwYO9ojWVawopOUlQNhxktxhFJ/OeBnlDps/wOfLPFyh.',2,0,'2026-11-26 10:43:23',1,'2026-11-26 10:38:23'),(49,'2023-1492','login','$2y$10$wtMv6haF4wRTclVfrBrhVOaNYgcWDTeYBfmtERSjLd8v2SHuTbEPq',0,0,'2026-11-26 10:44:38',1,'2026-11-26 10:39:38'),(50,'2023-1492','login','$2y$10$kz0uSGPnXWf8ql69KqBlouFPD3j8p.pkWbvZGek7xVQlyk2pOXtwq',0,0,'2026-11-26 11:02:30',1,'2026-11-26 10:57:30');
/*!40000 ALTER TABLE `otp_codes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_history`
--

DROP TABLE IF EXISTS `password_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `password_history` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_ref` varchar(20) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_hist_user` (`user_ref`,`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_history`
--

LOCK TABLES `password_history` WRITE;
/*!40000 ALTER TABLE `password_history` DISABLE KEYS */;
INSERT INTO `password_history` VALUES (1,'2023-1492','$2y$10$2IHuB5OvYRtsa2ubaFo9yeEUz4prXhswc/Mw3TGWnupAMBCPooEra','2026-11-26 10:00:20'),(2,'2023-1492','$2y$10$nQZLUcI9tDUhMOf2yuiroO4b1MBOQpfDi4oQ3vyrAecakXwx5gjgK','2026-11-26 10:20:16'),(3,'2023-1492','$2y$10$3fsUyygesmJRp2WAVrSw6e7U6DKZ3KfJdAZKJTLSX//Qjv3akeO56','2026-11-26 10:37:57');
/*!40000 ALTER TABLE `password_history` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `rentals`
--

DROP TABLE IF EXISTS `rentals`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `rentals` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `bike_id` int(11) NOT NULL,
  `customer_name` varchar(100) NOT NULL,
  `customer_email` varchar(100) NOT NULL,
  `customer_phone` varchar(20) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `total_price` decimal(10,2) NOT NULL,
  `status` enum('Pending','Active','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `bike_id` (`bike_id`),
  CONSTRAINT `fk_rentals_bikes` FOREIGN KEY (`bike_id`) REFERENCES `bikes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rentals`
--

LOCK TABLES `rentals` WRITE;
/*!40000 ALTER TABLE `rentals` DISABLE KEYS */;
INSERT INTO `rentals` VALUES (1,4,'jay aguelo','jayaguelo@gmail.com','09394859449','2026-09-23','2026-09-27',100.00,'Active','2026-05-21 02:12:29');
/*!40000 ALTER TABLE `rentals` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `security_answers`
--

DROP TABLE IF EXISTS `security_answers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `security_answers` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_ref` varchar(9) NOT NULL,
  `question_no` tinyint(3) unsigned NOT NULL,
  `answer_hash` varchar(255) NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_answer_slot` (`user_ref`,`question_no`)
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `security_answers`
--

LOCK TABLES `security_answers` WRITE;
/*!40000 ALTER TABLE `security_answers` DISABLE KEYS */;
INSERT INTO `security_answers` VALUES (22,'2023-1492',1,'$2y$10$gXLP/CV3OTsh9g6L2TMTPeEMaB8sCViffFmlrS9gjZBjNLmN6IMle','2026-11-26 09:36:14'),(23,'2023-1492',2,'$2y$10$3aFN8u2PwdQ6p69nszqbRO8qEvnrpYELiJv.gE/154LDqJQXw6YRW','2026-11-26 09:36:14'),(24,'2023-1492',3,'$2y$10$20sAltTnTIPib9mNQDI20e/E7ggYD1q9FDYgV37JWiT/pGxLmL/NO','2026-11-26 09:36:14');
/*!40000 ALTER TABLE `security_answers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `security_flags`
--

DROP TABLE IF EXISTS `security_flags`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `security_flags` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `pattern` varchar(40) NOT NULL,
  `severity` varchar(10) NOT NULL,
  `target` varchar(100) NOT NULL,
  `message` varchar(255) NOT NULL,
  `flag_date` date NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_flag_day` (`pattern`,`target`,`flag_date`),
  KEY `idx_flag_date` (`flag_date`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `security_flags`
--

LOCK TABLES `security_flags` WRITE;
/*!40000 ALTER TABLE `security_flags` DISABLE KEYS */;
INSERT INTO `security_flags` VALUES (1,'IP over threshold','HIGH','::1','11 failures from 7 username(s) in 24 hours; threshold is 8.','2026-11-03','2026-11-03 23:48:48');
/*!40000 ALTER TABLE `security_flags` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_number` varchar(9) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `middle_name` varchar(50) DEFAULT NULL,
  `last_name` varchar(50) NOT NULL,
  `name_ext` varchar(10) DEFAULT NULL,
  `gender` enum('Male','Female') DEFAULT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `password` varchar(255) NOT NULL,
  `failed_attempts` int(11) DEFAULT 0,
  `locked_until` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `birthdate` date DEFAULT NULL,
  `age` tinyint(3) unsigned DEFAULT NULL,
  `height_cm` decimal(5,1) DEFAULT NULL,
  `weight_kg` decimal(5,1) DEFAULT NULL,
  `purok` varchar(50) DEFAULT NULL,
  `barangay` varchar(50) DEFAULT NULL,
  `municipality` varchar(50) DEFAULT NULL,
  `province` varchar(50) DEFAULT NULL,
  `country` varchar(50) DEFAULT 'Philippines',
  `zip_code` char(4) DEFAULT NULL,
  `username` varchar(20) DEFAULT NULL,
  `role` enum('user','admin') NOT NULL DEFAULT 'user',
  `is_verified` tinyint(1) NOT NULL DEFAULT 0,
  `lock_tier` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `consent_at` datetime DEFAULT NULL,
  `license_no_enc` text DEFAULT NULL,
  `emergency_contact` varchar(11) DEFAULT NULL,
  `skill_level` varchar(20) DEFAULT NULL,
  `preferred_bike` varchar(20) DEFAULT NULL,
  `medical_notes` varchar(100) DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id_number`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `uniq_user_id` (`id`),
  UNIQUE KEY `uniq_username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=45 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'0000-0001','Admin',NULL,'User',NULL,NULL,'jay.aguelo@csucc.edu.ph','09000000000','$2y$10$kYyr/cqwj6QVj7UzGZyDSebAq4AslcLhxq39RwT7BAYqqofZMbnta',0,NULL,'2026-10-26 00:51:18',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Philippines',NULL,'admin','admin',1,0,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-23 09:33:09'),(44,'2023-1492','Jay','Cabas','Aguelo',NULL,NULL,'jhayaguelo93@gmail.com','09385400995','$2y$10$IPwmo2X8n89Eqx/5/Xb3vOTXRkM7/hqsCTvLYeQLDa3vwHtRdIyai',0,NULL,'2026-11-26 01:36:14','2000-02-14',26,170.0,NULL,'Purok4','Marcos','Magallanes','Agusan Del Norte','Philippines','8604','Cocojhay','user',1,0,'2026-11-26 09:36:14','U+2bVSAh/BsGChTAChEjcNFzp6oauSOXVC/Je4FuVAs=','09385400995','Beginner','Mountain','nothing','2026-11-26 09:38:24');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-11-29 23:52:35
