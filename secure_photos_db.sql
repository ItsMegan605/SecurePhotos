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
-- Table structure for table `images`
--

DROP TABLE IF EXISTS `images`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `images` (
  `id` varchar(40) NOT NULL,
  `username` varchar(100) NOT NULL,
  `description` varchar(500) DEFAULT NULL,
  `premium` tinyint(1) NOT NULL DEFAULT '0',
  `timestamp` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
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
INSERT INTO `images` VALUES ('16a36d549ff0e58ce3a7341cf0b11546.jpg','Eleonora','Io e la Giovanna',0,'2026-12-06 17:47:42'),('35adb5b10f110242607336f8547cbc0d.jpg','Sebas',NULL,1,'2026-12-06 17:50:56'),('541ef77fbd2e712ab63433fa30ba9b31.png','Sebas','aaaa',0,'2026-12-06 17:47:47'),('ae2fe3477cf491ebef1347056faf972b.png','Eleonora','Sebas questa ? per te',0,'2026-12-06 17:48:07');
/*!40000 ALTER TABLE `images` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `username` varchar(100) NOT NULL,
  `password` varchar(256) NOT NULL,
  `email` varchar(100) NOT NULL,
  `role` varchar(100) NOT NULL DEFAULT 'NORMAL',
  PRIMARY KEY (`email`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES ('Eleonora','$argon2id$v=19$m=65536,t=4,p=1$clFURmU2dEkyenVYN3pnbg$BBod1hEAEZyJOX+CleJ7YGBhLJoeFsRuDpm+8KSiHEc','e.sgorbini@studenti.unipi.it','NORMAL'),('AWDA_bruno','$argon2id$v=19$m=65536,t=4,p=1$UUxuOGJ1WjdxYzh4U0M2eg$OwosLrN1KcVmIoqE4tu5G60I/VCDFBXAlEv971cwOZ8','massimo@pericolo.com','NORMAL'),('MeganGasa','$argon2id$v=19$m=65536,t=4,p=1$Mk5vUmc5Nmdkd05IWlFycQ$DcZgFjocpjfNGnTAMWJ1QJ7YKi9plrFcyB9VoWJTP88','megan@for.c','PRIVILEGED'),('Noranora','$argon2id$v=19$m=65536,t=4,p=1$T05EWThDN2tRRTYwbFJtdA$JC0rI+jEBSUvH77lQizcoISM53NzZNu1+zUfBGp2Rcc','nora@nora.com','NORMAL'),('Sebas','$argon2id$v=19$m=65536,t=4,p=1$V1ZXcEpsdWpoMHV4YmlJYw$bt9Rew3isAuWKWTUMSzhwDTrSA3aeiLL4Nv90bg4fl4','seba@seba.com','ADMIN');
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

-- Dump completed on 2026-12-08 12:22:36
