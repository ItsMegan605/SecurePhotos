-- phpMyAdmin SQL Dump
-- version 5.1.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Creato il: Dic 02, 2026 alle 09:38
-- Versione del server: 5.7.28
-- Versione PHP: 8.0.10

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `secure_photos_db`
--
CREATE DATABASE IF NOT EXISTS `secure_photos_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `secure_photos_db`;

-- --------------------------------------------------------

--
-- Struttura della tabella `images`
--

DROP TABLE IF EXISTS `images`;
CREATE TABLE `images` (
  `id` varchar(100) CHARACTER SET armscii8 NOT NULL,
  `username` varchar(100) CHARACTER SET armscii8 NOT NULL,
  `description` varchar(500) CHARACTER SET armscii8 NOT NULL,
  `premium` tinyint(1) NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Struttura della tabella `users`
--

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `username` varchar(100) CHARACTER SET armscii8 NOT NULL,
  `password` varchar(256) CHARACTER SET armscii8 NOT NULL,
  `email` varchar(100) CHARACTER SET armscii8 NOT NULL,
  `role` varchar(100) CHARACTER SET armscii8 NOT NULL DEFAULT 'NORMAL'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dump dei dati per la tabella `users`
--

INSERT INTO `users` (`username`, `password`, `email`, `role`) VALUES
('Alberto', '$argon2id$v=19$m=65536,t=4,p=1$ZHlySEYyc3U1VkVGVFE1VQ$omPmIihrXrmjFxPTDAyBaitDMgEVffNdaDa9Pg2T6NM', 'Alberti@cool.com', 'USER'),
('Awdawd', '$argon2id$v=19$m=65536,t=4,p=1$UWpmZXBsajBnendSQWJKVg$hDSuc9NEPWBC3ftaN5ZgO3NhUTCIOvSIiIK8kQR4yNA', 'awdawd@xn--dwad-uoa.ca', 'USER'),
('AWDA_bruno', '$argon2id$v=19$m=65536,t=4,p=1$RktnTFNBOEYwcUpNVHZpLg$nx/FClf4HF/RLanj7L/HJr6niFSbLEVecMy0rxEfnx0', 'awdihawd@dda', 'USER'),
('Formaggio', '$argon2id$v=19$m=65536,t=4,p=1$ZHNCMkxmWEFBTkMwV2w0Rg$ahhZ6xYc8GWVnzDS+xMW1Jj30BYHN6xdxUVql4hRWfk', 'formaggio@nice.com', 'USER'),
('Giaanni', '$argon2id$v=19$m=65536,t=4,p=1$Z3ptM0F2c1Z3RmVuNWdKdw$ikyOtZwUE++uySJMDy7EUbUXZO1hC3G48AqmngqPY3s', 'Gianni@cool.com', 'USER'),
('Gianni', '$argon2id$v=19$m=65536,t=4,p=1$RTFPWWNMSGouNTlydjUzVg$+MbpNpZ+OafEwNwX896Uu8lZ92iwr6QUQ2TfflxspMM', 'Gianni@cool.com', 'USER'),
('Ifbastian', '$argon2id$v=19$m=65536,t=4,p=1$dGtjZm1HSC9rRmpKUWdSOQ$rNrrsXbJY75GwiA3tkw8KN6ElkZCQfFVnB35BFkLEKU', 'ifbastian@pisellino.com', 'USER'),
('Megan', '$argon2id$v=19$m=65536,t=4,p=1$SVNmNS51Y2xjYkpUYWd1Yw$UyXPojXmwMOOetY2nbop2XO99L6u7tQnylBE2rCKvss', 'megan@pancakes.com', 'USER'),
('Sebastiano', '$argon2id$v=19$m=65536,t=4,p=1$T01Eb0pYNUtBV044ZksxOQ$vZa/qrZLlYsX1z1mXdBjMLefgvfcfQTcjq021xymhW4', 'Alberti@cool.com', 'USER');

--
-- Indici per le tabelle scaricate
--

--
-- Indici per le tabelle `images`
--
ALTER TABLE `images`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_username` (`username`);

--
-- Indici per le tabelle `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`username`);

--
-- Limiti per le tabelle scaricate
--

--
-- Limiti per la tabella `images`
--
ALTER TABLE `images`
  ADD CONSTRAINT `fk_username` FOREIGN KEY (`username`) REFERENCES `users` (`username`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
