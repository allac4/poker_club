-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Хост: 127.0.0.1:3306
-- Время создания: Дек 25 2026 г., 12:55
-- Версия сервера: 8.0.30
-- Версия PHP: 7.2.34

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- База данных: `poker_club`
--

-- --------------------------------------------------------

--
-- Структура таблицы `players`
--

CREATE TABLE `players` (
  `id` int NOT NULL,
  `user_id` int DEFAULT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_points` int DEFAULT '0',
  `tournaments_played` int DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `players`
--

INSERT INTO `players` (`id`, `user_id`, `name`, `total_points`, `tournaments_played`) VALUES
(1, 2, 'admin', 0, 0),
(2, 3, 'test', 0, 0);

-- --------------------------------------------------------

--
-- Структура таблицы `poker_tables`
--

CREATE TABLE `poker_tables` (
  `id` int NOT NULL,
  `tournament_id` int DEFAULT NULL,
  `table_number` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `rating_points`
--

CREATE TABLE `rating_points` (
  `id` int NOT NULL,
  `place` int NOT NULL,
  `tables_mode` enum('one','two') COLLATE utf8mb4_unicode_ci NOT NULL,
  `points` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `rating_points`
--

INSERT INTO `rating_points` (`id`, `place`, `tables_mode`, `points`) VALUES
(1, 1, 'one', 150),
(2, 2, 'one', 110),
(3, 3, 'one', 85),
(4, 4, 'one', 65),
(5, 5, 'one', 50),
(6, 6, 'one', 40),
(7, 7, 'one', 30),
(8, 8, 'one', 20),
(9, 9, 'one', 15),
(10, 10, 'one', 10),
(11, 11, 'one', 5),
(12, 1, 'two', 280),
(13, 2, 'two', 230),
(14, 3, 'two', 190),
(15, 4, 'two', 160),
(16, 5, 'two', 140),
(17, 6, 'two', 120),
(18, 7, 'two', 100),
(19, 8, 'two', 85),
(20, 9, 'two', 70),
(21, 10, 'two', 60),
(22, 11, 'two', 50),
(23, 12, 'two', 45),
(24, 13, 'two', 40),
(25, 14, 'two', 35),
(26, 15, 'two', 30),
(27, 16, 'two', 25),
(28, 17, 'two', 22),
(29, 18, 'two', 20),
(30, 19, 'two', 18),
(31, 20, 'two', 15);

-- --------------------------------------------------------

--
-- Структура таблицы `table_seats`
--

CREATE TABLE `table_seats` (
  `id` int NOT NULL,
  `table_id` int DEFAULT NULL,
  `player_id` int DEFAULT NULL,
  `seat_number` int DEFAULT NULL,
  `current_points` int DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `tournaments`
--

CREATE TABLE `tournaments` (
  `id` int NOT NULL,
  `title` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `event_date` datetime NOT NULL,
  `status` enum('upcoming','active','finished') COLLATE utf8mb4_unicode_ci DEFAULT 'upcoming',
  `description` text COLLATE utf8mb4_unicode_ci,
  `current_level` int DEFAULT '1',
  `level_started_at` datetime DEFAULT NULL,
  `level_paused_at` datetime DEFAULT NULL,
  `level_remaining_sec` int DEFAULT '600',
  `level_duration_sec` int DEFAULT '600'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `tournaments`
--

INSERT INTO `tournaments` (`id`, `title`, `event_date`, `status`, `description`, `current_level`, `level_started_at`, `level_paused_at`, `level_remaining_sec`, `level_duration_sec`) VALUES
(2, 'Turik', '2026-12-26 20:00:00', 'upcoming', 'asdasd', 1, NULL, NULL, 600, 600);

-- --------------------------------------------------------

--
-- Структура таблицы `tournament_levels`
--

CREATE TABLE `tournament_levels` (
  `id` int NOT NULL,
  `tournament_id` int NOT NULL,
  `level_number` int NOT NULL,
  `small_blind` int NOT NULL,
  `big_blind` int NOT NULL,
  `duration_sec` int NOT NULL DEFAULT '600'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `tournament_levels`
--

INSERT INTO `tournament_levels` (`id`, `tournament_id`, `level_number`, `small_blind`, `big_blind`, `duration_sec`) VALUES
(16, 2, 1, 100, 200, 600),
(17, 2, 2, 200, 400, 600),
(18, 2, 3, 300, 600, 600),
(19, 2, 4, 400, 800, 600),
(20, 2, 5, 500, 1000, 600),
(21, 2, 6, 1000, 2000, 600),
(22, 2, 7, 2000, 4000, 600),
(23, 2, 8, 3000, 6000, 600),
(24, 2, 9, 4000, 8000, 600),
(25, 2, 10, 5000, 10000, 600),
(26, 2, 11, 10000, 15000, 600),
(27, 2, 12, 15000, 20000, 600),
(28, 2, 13, 20000, 30000, 600),
(29, 2, 14, 30000, 40000, 600),
(30, 2, 15, 40000, 50000, 600);

-- --------------------------------------------------------

--
-- Структура таблицы `tournament_registrations`
--

CREATE TABLE `tournament_registrations` (
  `id` int NOT NULL,
  `tournament_id` int NOT NULL,
  `player_id` int NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `tournament_registrations`
--

INSERT INTO `tournament_registrations` (`id`, `tournament_id`, `player_id`, `created_at`) VALUES
(1, 2, 1, '2026-12-25 09:54:14'),
(2, 2, 2, '2026-12-25 09:54:32');

-- --------------------------------------------------------

--
-- Структура таблицы `tournament_results`
--

CREATE TABLE `tournament_results` (
  `id` int NOT NULL,
  `tournament_id` int NOT NULL,
  `player_id` int NOT NULL,
  `place` int NOT NULL,
  `eliminated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `tournament_results`
--

INSERT INTO `tournament_results` (`id`, `tournament_id`, `player_id`, `place`, `eliminated_at`) VALUES
(2, 2, 2, 2, '2026-12-25 09:54:43');

-- --------------------------------------------------------

--
-- Структура таблицы `users`
--

CREATE TABLE `users` (
  `id` int NOT NULL,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('user','admin') COLLATE utf8mb4_unicode_ci DEFAULT 'user',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `role`, `created_at`) VALUES
(2, 'admin', 'admin@mail.ru', '$2y$10$7Yq3T2RvT2lIOutrY1Up9O3f5WqwfMPvAL8Bcet.p1b.sHP6duJRK', 'admin', '2026-12-25 09:52:46'),
(3, 'test', 'test@mail.ru', '$2y$10$CILvBUlAAgxhhwOLT6QeYOn6tANrmFNIZNeGJ2ECctLmoZu0gOVeK', 'user', '2026-12-25 09:53:03');

--
-- Индексы сохранённых таблиц
--

--
-- Индексы таблицы `players`
--
ALTER TABLE `players`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Индексы таблицы `poker_tables`
--
ALTER TABLE `poker_tables`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tournament_id` (`tournament_id`);

--
-- Индексы таблицы `rating_points`
--
ALTER TABLE `rating_points`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_rating` (`place`,`tables_mode`);

--
-- Индексы таблицы `table_seats`
--
ALTER TABLE `table_seats`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_seat` (`table_id`,`seat_number`),
  ADD KEY `player_id` (`player_id`);

--
-- Индексы таблицы `tournaments`
--
ALTER TABLE `tournaments`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `tournament_levels`
--
ALTER TABLE `tournament_levels`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_level` (`tournament_id`,`level_number`);

--
-- Индексы таблицы `tournament_registrations`
--
ALTER TABLE `tournament_registrations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_reg` (`tournament_id`,`player_id`),
  ADD KEY `player_id` (`player_id`);

--
-- Индексы таблицы `tournament_results`
--
ALTER TABLE `tournament_results`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_result` (`tournament_id`,`player_id`),
  ADD KEY `player_id` (`player_id`);

--
-- Индексы таблицы `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT для сохранённых таблиц
--

--
-- AUTO_INCREMENT для таблицы `players`
--
ALTER TABLE `players`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT для таблицы `poker_tables`
--
ALTER TABLE `poker_tables`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `rating_points`
--
ALTER TABLE `rating_points`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT для таблицы `table_seats`
--
ALTER TABLE `table_seats`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `tournaments`
--
ALTER TABLE `tournaments`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT для таблицы `tournament_levels`
--
ALTER TABLE `tournament_levels`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT для таблицы `tournament_registrations`
--
ALTER TABLE `tournament_registrations`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT для таблицы `tournament_results`
--
ALTER TABLE `tournament_results`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT для таблицы `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Ограничения внешнего ключа сохраненных таблиц
--

--
-- Ограничения внешнего ключа таблицы `players`
--
ALTER TABLE `players`
  ADD CONSTRAINT `players_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `poker_tables`
--
ALTER TABLE `poker_tables`
  ADD CONSTRAINT `poker_tables_ibfk_1` FOREIGN KEY (`tournament_id`) REFERENCES `tournaments` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `table_seats`
--
ALTER TABLE `table_seats`
  ADD CONSTRAINT `table_seats_ibfk_1` FOREIGN KEY (`table_id`) REFERENCES `poker_tables` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `table_seats_ibfk_2` FOREIGN KEY (`player_id`) REFERENCES `players` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `tournament_levels`
--
ALTER TABLE `tournament_levels`
  ADD CONSTRAINT `tournament_levels_ibfk_1` FOREIGN KEY (`tournament_id`) REFERENCES `tournaments` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `tournament_registrations`
--
ALTER TABLE `tournament_registrations`
  ADD CONSTRAINT `tournament_registrations_ibfk_1` FOREIGN KEY (`tournament_id`) REFERENCES `tournaments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `tournament_registrations_ibfk_2` FOREIGN KEY (`player_id`) REFERENCES `players` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `tournament_results`
--
ALTER TABLE `tournament_results`
  ADD CONSTRAINT `tournament_results_ibfk_1` FOREIGN KEY (`tournament_id`) REFERENCES `tournaments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `tournament_results_ibfk_2` FOREIGN KEY (`player_id`) REFERENCES `players` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
