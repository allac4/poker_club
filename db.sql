CREATE DATABASE IF NOT EXISTS poker_club DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE poker_club;

DROP TABLE IF EXISTS tournament_results;
DROP TABLE IF EXISTS tournament_registrations;
DROP TABLE IF EXISTS table_seats;
DROP TABLE IF EXISTS poker_tables;
DROP TABLE IF EXISTS tournament_levels;
DROP TABLE IF EXISTS tournaments;
DROP TABLE IF EXISTS rating_points;
DROP TABLE IF EXISTS players;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE players (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    name VARCHAR(100) NOT NULL,
    total_points INT DEFAULT 0,
    tournaments_played INT DEFAULT 0,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE tournaments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    event_date DATETIME NOT NULL,
    status ENUM('upcoming', 'active', 'finished') DEFAULT 'upcoming',
    description TEXT NULL,
    current_level INT DEFAULT 1,
    level_started_at DATETIME NULL,
    level_paused_at DATETIME NULL,
    level_remaining_sec INT DEFAULT 600,
    level_duration_sec INT DEFAULT 600
);

CREATE TABLE tournament_levels (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tournament_id INT NOT NULL,
    level_number INT NOT NULL,
    small_blind INT NOT NULL,
    big_blind INT NOT NULL,
    duration_sec INT NOT NULL DEFAULT 600,
    FOREIGN KEY (tournament_id) REFERENCES tournaments(id) ON DELETE CASCADE,
    UNIQUE KEY uniq_level (tournament_id, level_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE poker_tables (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tournament_id INT,
    table_number INT NOT NULL,
    FOREIGN KEY (tournament_id) REFERENCES tournaments(id) ON DELETE CASCADE
);

CREATE TABLE table_seats (
    id INT AUTO_INCREMENT PRIMARY KEY,
    table_id INT,
    player_id INT,
    seat_number INT,
    current_points INT DEFAULT 0,
    FOREIGN KEY (table_id) REFERENCES poker_tables(id) ON DELETE CASCADE,
    FOREIGN KEY (player_id) REFERENCES players(id) ON DELETE CASCADE,
    UNIQUE KEY uniq_seat (table_id, seat_number)
);

CREATE TABLE tournament_registrations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tournament_id INT NOT NULL,
    player_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_reg (tournament_id, player_id),
    FOREIGN KEY (tournament_id) REFERENCES tournaments(id) ON DELETE CASCADE,
    FOREIGN KEY (player_id) REFERENCES players(id) ON DELETE CASCADE
);

CREATE TABLE tournament_results (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tournament_id INT NOT NULL,
    player_id INT NOT NULL,
    place INT NOT NULL,
    eliminated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_result (tournament_id, player_id),
    FOREIGN KEY (tournament_id) REFERENCES tournaments(id) ON DELETE CASCADE,
    FOREIGN KEY (player_id) REFERENCES players(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE rating_points (
    id INT AUTO_INCREMENT PRIMARY KEY,
    place INT NOT NULL,
    tables_mode ENUM('one','two') NOT NULL,
    points INT NOT NULL,
    UNIQUE KEY uniq_rating (place, tables_mode)
);

INSERT INTO rating_points (place, tables_mode, points) VALUES
(1,'one',150),(2,'one',110),(3,'one',85),(4,'one',65),(5,'one',50),
(6,'one',40),(7,'one',30),(8,'one',20),(9,'one',15),(10,'one',10),(11,'one',5),
(1,'two',280),(2,'two',230),(3,'two',190),(4,'two',160),(5,'two',140),
(6,'two',120),(7,'two',100),(8,'two',85),(9,'two',70),(10,'two',60),
(11,'two',50),(12,'two',45),(13,'two',40),(14,'two',35),(15,'two',30),
(16,'two',25),(17,'two',22),(18,'two',20),(19,'two',18),(20,'two',15);

INSERT INTO users (username, email, password, role)
VALUES ('admin', 'admin@check.ru', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

INSERT INTO tournaments (title, event_date, status, description)
VALUES ('Турнир вечера', NOW(), 'upcoming', 'Еженедельный турнир клуба');

INSERT INTO tournament_levels (tournament_id, level_number, small_blind, big_blind, duration_sec) VALUES
(1, 1, 100, 200, 600),
(1, 2, 200, 400, 600),
(1, 3, 300, 600, 600),
(1, 4, 400, 800, 600),
(1, 5, 500, 1000, 600),
(1, 6, 1000, 2000, 600),
(1, 7, 2000, 4000, 600),
(1, 8, 3000, 6000, 600),
(1, 9, 4000, 8000, 600),
(1, 10, 5000, 10000, 600),
(1, 11, 10000, 15000, 600),
(1, 12, 15000, 20000, 600),
(1, 13, 20000, 30000, 600),
(1, 14, 30000, 40000, 600),
(1, 15, 40000, 50000, 600);