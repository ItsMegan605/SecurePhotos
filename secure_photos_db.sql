-- phpMyAdmin SQL Dump
-- version 5.1.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Creato il: Dic 06, 2026 alle 15:54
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
  `id` varchar(40) CHARACTER SET armscii8 NOT NULL,
  `username` varchar(100) CHARACTER SET armscii8 NOT NULL,
  `description` varchar(500) CHARACTER SET armscii8 DEFAULT NULL,
  `premium` tinyint(1) NOT NULL DEFAULT '0',
  `timestamp` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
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
('Eleonora', '$argon2id$v=19$m=65536,t=4,p=1$clFURmU2dEkyenVYN3pnbg$BBod1hEAEZyJOX+CleJ7YGBhLJoeFsRuDpm+8KSiHEc', 'e.sgorbini@studenti.unipi.it', 'NORMAL'),
('AWDA_bruno', '$argon2id$v=19$m=65536,t=4,p=1$UUxuOGJ1WjdxYzh4U0M2eg$OwosLrN1KcVmIoqE4tu5G60I/VCDFBXAlEv971cwOZ8', 'massimo@pericolo.com', 'NORMAL'),
('MeganGasa', '$argon2id$v=19$m=65536,t=4,p=1$Mk5vUmc5Nmdkd05IWlFycQ$DcZgFjocpjfNGnTAMWJ1QJ7YKi9plrFcyB9VoWJTP88', 'megan@for.c', 'NORMAL'),
('Sebas', '$argon2id$v=19$m=65536,t=4,p=1$V1ZXcEpsdWpoMHV4YmlJYw$bt9Rew3isAuWKWTUMSzhwDTrSA3aeiLL4Nv90bg4fl4', 'seba@seba.com', 'ADMIN');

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
  ADD PRIMARY KEY (`email`),
  ADD UNIQUE KEY `username` (`username`);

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
