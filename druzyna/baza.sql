-- OPCJONALNE: aplikacja sama tworzy bazę i dane startowe przy pierwszym wejściu na stronę.
-- Ten plik służy do ręcznego importu w phpMyAdmin (XAMPP) i do dokumentacji schematu.
CREATE DATABASE IF NOT EXISTS druzyna CHARACTER SET utf8mb4 COLLATE utf8mb4_polish_ci;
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

CREATE TABLE IF NOT EXISTS admins (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(50)  NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_polish_ci;

INSERT INTO players (name, number, position, goals, assists, appearances) VALUES
 ('Jan Kowalski',1,'Bramkarz',0,0,8),('Tomasz Mazur',12,'Bramkarz',0,0,1),
 ('Adam Nowak',4,'Obrońca',1,1,8),('Piotr Wiśniewski',5,'Obrońca',0,2,7),('Szymon Dąbrowski',3,'Obrońca',1,0,6),
 ('Kamil Wójcik',8,'Pomocnik',4,5,8),('Michał Kamiński',10,'Pomocnik',7,4,8),('Bartosz Krawczyk',6,'Pomocnik',2,3,7),
 ('Jakub Lewandowski',11,'Napastnik',11,3,8),('Mateusz Zieliński',9,'Napastnik',8,2,7),('Oskar Szymański',17,'Napastnik',3,1,5);

INSERT INTO matches (opponent, match_date, match_time, location, result) VALUES
 ('FC Orzeł',CURDATE() - INTERVAL 35 DAY,'18:00:00','Stadion Miejski','3:1'),
 ('KS Victoria',CURDATE() - INTERVAL 28 DAY,'17:30:00','Stadion Victorii','1:1'),
 ('LKS Sokół',CURDATE() - INTERVAL 21 DAY,'19:00:00','Stadion Miejski','2:0'),
 ('Orlęta Wrocław',CURDATE() - INTERVAL 14 DAY,'16:00:00','Orlik Wrocław','0:2'),
 ('Zryw Opole',CURDATE() - INTERVAL 7 DAY,'18:00:00','Stadion Miejski','4:2'),
 ('Piast Młody',CURDATE() + INTERVAL 5 DAY,'18:00:00','Stadion Miejski','-'),
 ('Gwardia 1920',CURDATE() + INTERVAL 12 DAY,'17:00:00','Arena Gwardii','-'),
 ('Błękitni',CURDATE() + INTERVAL 19 DAY,'19:00:00','Stadion Miejski','-');
