-- Baza danych: System zarządzania drużyną piłkarską (SQLite)
-- Schemat zgodny z server.js (tabele players i matches).

PRAGMA foreign_keys = ON;

DROP TABLE IF EXISTS players;
DROP TABLE IF EXISTS matches;

CREATE TABLE players (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    name        TEXT    NOT NULL,
    number      INTEGER NOT NULL,
    position    TEXT    NOT NULL,
    goals       INTEGER DEFAULT 0,
    assists     INTEGER DEFAULT 0,
    appearances INTEGER DEFAULT 0
);

CREATE TABLE matches (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    opponent   TEXT NOT NULL,
    match_date TEXT NOT NULL,   -- format RRRR-MM-DD
    match_time TEXT,            -- format GG:MM
    location   TEXT,
    result     TEXT DEFAULT '-' -- np. '3:1', '-' = mecz nierozegrany
);

-- Dane startowe (takie same jak w server.js)
INSERT INTO players (name, number, position, goals, assists, appearances) VALUES
    ('Jan Kowalski',       1, 'Bramkarz',  0, 0, 8),
    ('Adam Nowak',         4, 'Obrońca',   1, 1, 8),
    ('Piotr Wiśniewski',   5, 'Obrońca',   0, 2, 7),
    ('Kamil Wójcik',       8, 'Pomocnik',  4, 5, 8),
    ('Michał Kamiński',   10, 'Pomocnik',  7, 4, 8),
    ('Jakub Lewandowski',  7, 'Napastnik',11, 3, 8),
    ('Mateusz Zieliński',  9, 'Napastnik', 8, 2, 7);

INSERT INTO matches (opponent, match_date, match_time, location, result) VALUES
    ('FC Orzeł',   '2026-09-15', '18:00', 'Stadion Miejski', '3:1'),
    ('KS Victoria','2026-09-22', '17:30', 'Stadion Miejski', '-'),
    ('LKS Sokół',  '2026-10-01', '19:00', 'Stadion Miejski', '-');
