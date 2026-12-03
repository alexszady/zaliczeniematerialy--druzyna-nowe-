-- System zarządzania drużyną piłkarską - MySQL / MariaDB (XAMPP, phpMyAdmin)
-- Import: phpMyAdmin -> Import -> wybierz ten plik -> Wykonaj

CREATE DATABASE IF NOT EXISTS druzyna
    CHARACTER SET utf8mb4 COLLATE utf8mb4_polish_ci;
USE druzyna;

SET NAMES utf8mb4;

DROP TABLE IF EXISTS players;
DROP TABLE IF EXISTS matches;

CREATE TABLE players (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL,
    number      INT          NOT NULL,
    position    VARCHAR(50)  NOT NULL,
    goals       INT DEFAULT 0,
    assists     INT DEFAULT 0,
    appearances INT DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_polish_ci;

CREATE TABLE matches (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    opponent   VARCHAR(100) NOT NULL,
    match_date DATE         NOT NULL,
    match_time TIME         NULL,
    location   VARCHAR(150) NULL,
    result     VARCHAR(10)  DEFAULT '-'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_polish_ci;

-- Konta administratora (nie są kasowane przy ponownym imporcie)
CREATE TABLE IF NOT EXISTS admins (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(50)  NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_polish_ci;

INSERT INTO players (name, number, position, goals, assists, appearances) VALUES
    ('Jan Kowalski',       1, 'Bramkarz',  0, 0, 8),
    ('Adam Nowak',         4, 'Obrońca',   1, 1, 8),
    ('Piotr Wiśniewski',   5, 'Obrońca',   0, 2, 7),
    ('Kamil Wójcik',       8, 'Pomocnik',  4, 5, 8),
    ('Michał Kamiński',   10, 'Pomocnik',  7, 4, 8),
    ('Jakub Lewandowski',  7, 'Napastnik',11, 3, 8),
    ('Mateusz Zieliński',  9, 'Napastnik', 8, 2, 7);

INSERT INTO matches (opponent, match_date, match_time, location, result) VALUES
    ('FC Orzeł',    '2026-09-15', '18:00:00', 'Stadion Miejski', '3:1'),
    ('KS Victoria', '2026-09-22', '17:30:00', 'Stadion Miejski', '-'),
    ('LKS Sokół',   '2026-10-01', '19:00:00', 'Stadion Miejski', '-');
