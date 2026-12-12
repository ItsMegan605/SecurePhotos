-- Progettazione Web 
DROP DATABASE if exists secure_photos_db; 
CREATE DATABASE secure_photos_db; 
USE secure_photos_db; 
-- MySQL dump 10.13  Distrib 5.7.28, for Win64 (x86_64)
--
-- Host: localhost    Database: secure_photos_db
-- ------------------------------------------------------
-- Server version	5.7.28

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `access`
--

DROP TABLE IF EXISTS `access`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `access` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(100) NOT NULL,
  `ip_address` varchar(45) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `timestamp` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `access`
--

LOCK TABLES `access` WRITE;
/*!40000 ALTER TABLE `access` DISABLE KEYS */;
INSERT INTO `access` VALUES (14,'if@bastian.it','10.0.0.3','2026-12-10 17:42:24'),(15,'if@bastian.it','10.0.0.3','2026-12-10 17:43:12'),(16,'if@bastian.it','10.0.0.3','2026-12-10 17:43:31'),(17,'if@bastian.it','10.0.0.3','2026-12-10 17:43:46'),(18,'if@bastian.it','10.0.0.3','2026-12-10 17:43:59'),(19,'if@bastian.it','10.0.0.3','2026-12-10 17:46:01'),(20,'megan@gmail.com','::1','2026-12-11 11:59:35'),(21,'if@bastian.it','::1','2026-12-11 14:41:36'),(22,'seba@seba.com','127.0.0.1','2026-12-12 11:19:50'),(23,'samuele@sedere.it','127.0.0.1','2026-12-12 11:20:13'),(24,'samuele@sedere.it','127.0.0.1','2026-12-12 11:46:09'),(25,'samuele@sedere.it','127.0.0.1','2026-12-12 11:55:23'),(26,'samuele@sedere.it','127.0.0.1','2026-12-12 11:56:04'),(27,'samuele@sedere.it','127.0.0.1','2026-12-12 11:56:16');
/*!40000 ALTER TABLE `access` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `blocked_ips`
--

DROP TABLE IF EXISTS `blocked_ips`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `blocked_ips` (
  `ip_address` varchar(45) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `blocked_until` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ip_address`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `blocked_ips`
--

LOCK TABLES `blocked_ips` WRITE;
/*!40000 ALTER TABLE `blocked_ips` DISABLE KEYS */;
/*!40000 ALTER TABLE `blocked_ips` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `images`
--

DROP TABLE IF EXISTS `images`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `images` (
  `id` varchar(40) CHARACTER SET armscii8 NOT NULL,
  `username` varchar(100) CHARACTER SET armscii8 NOT NULL,
  `description` varchar(500) CHARACTER SET armscii8 DEFAULT NULL,
  `premium` tinyint(1) NOT NULL DEFAULT '0',
  `timestamp` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `dimension` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_username` (`username`),
  CONSTRAINT `fk_username` FOREIGN KEY (`username`) REFERENCES `users` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `images`
--

LOCK TABLES `images` WRITE;
/*!40000 ALTER TABLE `images` DISABLE KEYS */;
/*!40000 ALTER TABLE `images` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `username` varchar(100) CHARACTER SET armscii8 NOT NULL,
  `password` varchar(256) CHARACTER SET armscii8 NOT NULL,
  `email` varchar(100) CHARACTER SET armscii8 NOT NULL,
  `role` varchar(100) CHARACTER SET armscii8 NOT NULL DEFAULT 'NORMAL',
  `occupied_memory` int(11) NOT NULL DEFAULT '0',
  `blocked_until` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`email`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES ('ifbastian01','$argon2id$v=19$m=65536,t=4,p=1$NlhOdXdIcXR6dFg3Z3llZg$TT/mTuGcsWEYc/N201mE7uxunG7M+ld+FPrjtPaD/bY','if@bastian.it','NORMAL',0,'2026-12-10 17:45:59'),('Megan00','$argon2id$v=19$m=65536,t=4,p=1$Q0szOGtKVHEyeGtDcnU3Rg$zcWrjdYDsb/l4UbefJ9zYNWlSfP+f3bKJcKS7z5xSgs','megan@gmail.com','NORMAL',0,'2026-12-11 12:00:04'),('Samuele','$argon2id$v=19$m=65536,t=4,p=1$YllOdnJwZnpqN2lQZFdQWQ$bLh6y/BJTHNCv989X4y0Mh0c3zxUnWN9Er9FBIX136E','samuele@sedere.it','NORMAL',0,'2026-12-12 11:20:19');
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

-- Dump completed on 2026-12-12 15:51:59
