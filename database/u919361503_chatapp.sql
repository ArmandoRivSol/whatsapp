-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1:3306
-- Tiempo de generación: 07-03-2026 a las 01:20:07
-- Versión del servidor: 11.8.3-MariaDB-log
-- Versión de PHP: 7.2.34

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `u919361503_chatapp`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `conversations`
--

CREATE TABLE `conversations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `type` enum('direct') NOT NULL DEFAULT 'direct',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `conversations`
--

INSERT INTO `conversations` (`id`, `type`, `created_at`, `updated_at`) VALUES
(1, 'direct', '2026-02-27 22:09:55', '2026-03-06 00:40:26'),
(2, 'direct', '2026-02-28 01:44:44', '2026-02-28 01:44:44'),
(3, 'direct', '2026-02-28 01:44:53', '2026-03-03 02:25:56');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `conversation_participants`
--

CREATE TABLE `conversation_participants` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `conversation_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `conversation_participants`
--

INSERT INTO `conversation_participants` (`id`, `conversation_id`, `user_id`, `created_at`, `updated_at`) VALUES
(1, 1, 1, '2026-02-27 22:09:55', '2026-02-27 22:09:55'),
(2, 1, 2, '2026-02-27 22:09:55', '2026-02-27 22:09:55'),
(3, 2, 3, '2026-02-28 01:44:44', '2026-02-28 01:44:44'),
(4, 2, 2, '2026-02-28 01:44:44', '2026-02-28 01:44:44'),
(5, 3, 3, '2026-02-28 01:44:53', '2026-02-28 01:44:53'),
(6, 3, 1, '2026-02-28 01:44:53', '2026-02-28 01:44:53');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `friendships`
--

CREATE TABLE `friendships` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `friend_id` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `friendships`
--

INSERT INTO `friendships` (`id`, `user_id`, `friend_id`, `created_at`, `updated_at`) VALUES
(1, 2, 1, '2026-02-27 22:42:15', '2026-02-27 22:42:15'),
(2, 1, 2, '2026-02-27 22:42:15', '2026-02-27 22:42:15'),
(3, 1, 3, '2026-02-28 01:47:34', '2026-02-28 01:47:34'),
(4, 3, 1, '2026-02-28 01:47:34', '2026-02-28 01:47:34');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `friend_requests`
--

CREATE TABLE `friend_requests` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `sender_id` bigint(20) UNSIGNED NOT NULL,
  `receiver_id` bigint(20) UNSIGNED NOT NULL,
  `from_user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `to_user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `status` enum('pending','accepted','rejected') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `friend_requests`
--

INSERT INTO `friend_requests` (`id`, `sender_id`, `receiver_id`, `from_user_id`, `to_user_id`, `status`, `created_at`, `updated_at`) VALUES
(1, 2, 1, NULL, NULL, 'accepted', '2026-02-27 21:56:30', '2026-02-27 22:07:33'),
(2, 1, 2, NULL, NULL, 'accepted', '2026-02-27 22:09:52', '2026-02-27 22:42:15'),
(3, 3, 2, NULL, NULL, 'pending', '2026-02-28 01:44:22', '2026-02-28 01:44:22'),
(4, 3, 1, NULL, NULL, 'accepted', '2026-02-28 01:44:26', '2026-02-28 01:47:34');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `messages`
--

CREATE TABLE `messages` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `sender_id` bigint(20) UNSIGNED DEFAULT NULL,
  `receiver_id` bigint(20) UNSIGNED DEFAULT NULL,
  `from_user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `to_user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `conversation_id` bigint(20) UNSIGNED DEFAULT NULL,
  `body_encrypted` longtext DEFAULT NULL,
  `type` enum('text','image','video','audio','file') NOT NULL DEFAULT 'text',
  `file_disk` varchar(255) DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `file_name` varchar(255) DEFAULT NULL,
  `file_mime` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `body` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `messages`
--

INSERT INTO `messages` (`id`, `sender_id`, `receiver_id`, `from_user_id`, `to_user_id`, `conversation_id`, `body_encrypted`, `type`, `file_disk`, `file_path`, `file_name`, `file_mime`, `created_at`, `updated_at`, `body`) VALUES
(1, 2, NULL, NULL, NULL, 1, NULL, 'text', NULL, NULL, NULL, NULL, '2026-02-27 22:47:00', '2026-02-27 22:47:00', NULL),
(2, 2, NULL, NULL, NULL, 1, 'eyJpdiI6ImptdjZnM1M3ck00aXcybExxbUVHRlE9PSIsInZhbHVlIjoiZGJLeG9pTlRjb3JKdmFMdTVFdElKUT09IiwibWFjIjoiMGE5MGRmMjQ0MjE2ZmFiMGEzZWUwZTRkNjM1YjFmYmE3MDc2NGE2NzRiZjQ4OTQzYjRiMmMyY2RjMWY1YWVkZiIsInRhZyI6IiJ9', 'text', NULL, NULL, NULL, NULL, '2026-02-27 22:47:11', '2026-02-27 22:47:11', NULL),
(3, 2, NULL, NULL, NULL, 1, 'eyJpdiI6IlRzSDVvWnEzaDFSY2wxQUxwd0dhZlE9PSIsInZhbHVlIjoiTFJYMHZ1TmpkSUhsanBQMlYyUmNBdz09IiwibWFjIjoiYjA3NzFiNmVhMzJiODk3ZWJiYWM2NGNiYjM4NjExMWY1NTkwY2MxNjVjMDIyNWIxZTY3NjYwNzI2NDgxYzZjNSIsInRhZyI6IiJ9', 'text', NULL, NULL, NULL, NULL, '2026-02-27 22:47:20', '2026-02-27 22:47:20', NULL),
(4, 1, NULL, NULL, NULL, 1, 'eyJpdiI6IlpFeTk1WE45Q3FUQStOY0QxU1M2c3c9PSIsInZhbHVlIjoiRDZxeDdTMHJrS05iTU9hN010d2lrUT09IiwibWFjIjoiZGU5NWY2MDJkZTRlZjkyODA5YWZjN2M0MDVkNGIzNjQzNTdmNTIxMjdjYzMyMDg5YTMyMzFlZDU4YmIwMmU5ZiIsInRhZyI6IiJ9', 'text', NULL, NULL, NULL, NULL, '2026-02-28 00:24:42', '2026-02-28 00:24:42', 'Adios'),
(5, 1, NULL, NULL, NULL, 1, 'eyJpdiI6ImhnNlFKRlBYUnVMQ24veThqS0wwSEE9PSIsInZhbHVlIjoic1NPbHh5QjJtL3BrT2dDZzhHYUsrQT09IiwibWFjIjoiMmY3NWZhOGJhZTg1ODU3NGM4MGY1MmViNjY4NDBkM2U4NzM1NzdkOGM4ZWIyNzU0YzljOGRlMTJiYWU4ZDEyNyIsInRhZyI6IiJ9', 'text', NULL, NULL, NULL, NULL, '2026-02-28 00:24:54', '2026-02-28 00:24:54', 'Soy wicho'),
(6, 1, NULL, NULL, NULL, 1, NULL, 'image', NULL, NULL, NULL, NULL, '2026-02-28 00:36:34', '2026-02-28 00:36:34', NULL),
(7, 3, NULL, NULL, NULL, 3, 'eyJpdiI6InhjKzhGb1NrKzdqek5DeCsra0ZWbGc9PSIsInZhbHVlIjoiRkZ1K1BvMzVycHR5ZElwNmhxMmdwUT09IiwibWFjIjoiN2I1Y2E2N2I4YTcxYzBjNzAyMzdhOTM2Mzc1YjczZTEyMWMyOTFmMzE2MTI5ODc1NGI0MGMxN2UzNWI4ZmY4NSIsInRhZyI6IiJ9', 'text', NULL, NULL, NULL, NULL, '2026-02-28 01:45:02', '2026-02-28 01:45:02', 'hola bb'),
(8, 1, NULL, NULL, NULL, 3, 'eyJpdiI6IndEZUF5eFpkM2p1RXY0QlBhdjJMK3c9PSIsInZhbHVlIjoiMkkwcWt1NmkzNUkrTjRPa1dXWTB6aC9PZEdpUzBQQ2dEbDFNNXFKYndmUT0iLCJtYWMiOiI5MDdlMjExMjVmN2RmODk3Mzc1MmY4NTgyYjkwZGIwMmFmNTAxZjU0ZTY4OWRmNDIzMDE0MGExNzQxMjVlNGZjIiwidGFnIjoiIn0=', 'text', NULL, NULL, NULL, NULL, '2026-02-28 01:47:54', '2026-02-28 01:47:54', 'Que haces ademas de nada'),
(9, 1, NULL, NULL, NULL, 3, 'eyJpdiI6IjM5NzdUTkRpT1BiRDRIL2JqbjFpVGc9PSIsInZhbHVlIjoiNVQ3OUptR2ZaSWsvdTlpWXVQenBqdz09IiwibWFjIjoiYmMzNmIyZGJlNTYyNmRlZmU3ZDhiMWFlOTM2YWZjYjEzNzY1ZWJjYWJhMTA0N2JiMmVlMmUzOTljMDE4ZjNjOCIsInRhZyI6IiJ9', 'image', NULL, NULL, NULL, NULL, '2026-02-28 01:48:07', '2026-02-28 01:48:07', 'Soy ese'),
(10, 3, NULL, NULL, NULL, 3, 'eyJpdiI6IkoyMGhLQ1paOEk0c2FEeFo0VDY2VWc9PSIsInZhbHVlIjoiSUxueTFNWmMrQno0Qzd6clNDMHRvUT09IiwibWFjIjoiZjAyZjI4MmNmYjM2Yzg0M2VjYjY4ZDIyZGRlYTc1ZjEzMDYxM2RjM2IyZGVmZjY0NGY4MWFkMzQ5MTBmNDZiMiIsInRhZyI6IiJ9', 'text', NULL, NULL, NULL, NULL, '2026-02-28 01:48:30', '2026-02-28 01:48:30', 'si eres'),
(11, 1, NULL, NULL, NULL, 3, 'eyJpdiI6IjF4bHByVElwUE1XRHBHejNrUjlMc2c9PSIsInZhbHVlIjoiUkYwWW54Z2x4M09YRW9LNEVaaFZadz09IiwibWFjIjoiZTdmZmI1OGI4Njg3MzdlYzI5YWNiYzMyNWUyNzkxZDQyMzVjYWZlNzdmY2Y0ZTMxOTJhNTBjOGE2NGM1M2FiMiIsInRhZyI6IiJ9', 'image', NULL, NULL, NULL, NULL, '2026-02-28 02:09:25', '2026-02-28 02:09:25', 'Saca lol'),
(12, 3, NULL, NULL, NULL, 3, 'eyJpdiI6IkxaVG1VWmtaZEY2SVZtWVZxeHJocmc9PSIsInZhbHVlIjoiNElBTExYbjd4QlBjeVFxRTQ3WFplQT09IiwibWFjIjoiZGZkNGVmZTJiMzNmYTY1M2EwMzA5M2U0MjhjZWU2MGVkOTRhNzkxZDExM2VmODEwYjg4MTEwODBjOTkxYTc5MiIsInRhZyI6IiJ9', 'text', NULL, NULL, NULL, NULL, '2026-03-03 02:23:40', '2026-03-03 02:23:40', 'voy'),
(13, 1, NULL, NULL, NULL, 3, 'eyJpdiI6IklJTTRFWHF4VUREYXM1Vnp6Qk55R2c9PSIsInZhbHVlIjoiV0NtOHIzMTlPTzg2dlNyYzZodGVzdz09IiwibWFjIjoiZWIzNmE4MGM1NjY0NGMzZDBlMjZkNTM4OTU0OWI2NjRlNzQ1MGU4MzY3YWRkMmY1MDdjMmEyNGJlODE5OTA5ZCIsInRhZyI6IiJ9', 'text', NULL, NULL, NULL, NULL, '2026-03-03 02:25:56', '2026-03-03 02:25:56', 'ola'),
(14, 1, NULL, NULL, NULL, 1, NULL, 'image', NULL, NULL, NULL, NULL, '2026-03-06 00:40:26', '2026-03-06 00:40:26', NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `message_attachments`
--

CREATE TABLE `message_attachments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `message_id` bigint(20) UNSIGNED NOT NULL,
  `disk` varchar(255) NOT NULL DEFAULT 'local',
  `path` varchar(255) NOT NULL,
  `original_name` varchar(255) NOT NULL,
  `mime` varchar(255) NOT NULL,
  `size` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `message_attachments`
--

INSERT INTO `message_attachments` (`id`, `message_id`, `disk`, `path`, `original_name`, `mime`, `size`, `created_at`, `updated_at`) VALUES
(1, 6, 'local', 'chat_encrypted/2026/02/28/dacad6fd-524c-4425-896e-9487693dc13a.bin', '8d74cf7d34136145c910fa8276ff61b8.jpg', 'image/jpeg', 62794, '2026-02-28 00:36:34', '2026-02-28 00:36:34'),
(2, 9, 'local', 'chat_encrypted/2026/02/28/3660955a-30f4-4a81-9203-fef02c2638d3.bin', 'cd97f101e2603a65a826b184aa4ab58a.jpg', 'image/jpeg', 77438, '2026-02-28 01:48:07', '2026-02-28 01:48:07'),
(3, 11, 'local', 'chat_encrypted/2026/02/28/f88116cc-6e5c-4303-86cc-cb508adb5909.bin', '8d74cf7d34136145c910fa8276ff61b8.jpg', 'image/jpeg', 62794, '2026-02-28 02:09:25', '2026-02-28 02:09:25'),
(4, 14, 'local', 'chat_encrypted/2026/03/06/4bd0707d-8bb2-4109-b06e-5387f2864e4a.bin', 'primal-100089917-large.jpg', 'image/jpeg', 120093, '2026-03-06 00:40:26', '2026-03-06 00:40:26');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `sessions`
--

CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `must_change_password` tinyint(1) NOT NULL DEFAULT 1,
  `avatar_path` varchar(255) DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `email_verified_at`, `password`, `must_change_password`, `avatar_path`, `remember_token`, `created_at`, `updated_at`) VALUES
(1, 'Luis Angel', 'daysgone8336@gmail.com', NULL, '$2y$12$du12nZpZ7uy5P6LbUM.QueT4AdqUaK9hpAAIsel0ZqfJNM2PsYtri', 0, 'avatars/avatar_1_1772244474.jpg', 'OnwJX4YeREGXC2cBKHyxuXFLsYgXmPNAfH4azfUr92SWYm0EdEa6GiCMb93n', '2026-02-27 21:43:37', '2026-02-28 02:07:54'),
(2, 'Enrique', 'panchito8336@gmail.com', NULL, '$2y$12$YDsiFuBG8F7M8pliXq6zp.Y2spnvrPOX05GHV7anj8MzwQB4xuEFO', 0, 'https://i.pinimg.com/736x/cd/97/f1/cd97f101e2603a65a826b184aa4ab58a.jpg', NULL, '2026-02-27 21:54:27', '2026-02-27 21:55:36'),
(3, 'chat', 'nuevosj41@gmail.com', NULL, '$2y$12$VDCPJQWvP.jFqs7e8s76Y.CZqZJKK18fRUkq9ka/pv6LERGe7NNbi', 0, 'avatars/63uz0iJ8f8MtHkThuNf2PD4wTQjk3Gklxz9YyGwm.jpg', NULL, '2026-02-28 01:42:59', '2026-02-28 01:46:34');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `conversations`
--
ALTER TABLE `conversations`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `conversation_participants`
--
ALTER TABLE `conversation_participants`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `conv_user_unique` (`conversation_id`,`user_id`),
  ADD KEY `cp_user_id_index` (`user_id`);

--
-- Indices de la tabla `friendships`
--
ALTER TABLE `friendships`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `friendships_user_id_friend_id_unique` (`user_id`,`friend_id`),
  ADD KEY `friendships_friend_id_foreign` (`friend_id`);

--
-- Indices de la tabla `friend_requests`
--
ALTER TABLE `friend_requests`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `fr_unique_pending` (`from_user_id`,`to_user_id`,`status`),
  ADD KEY `friend_requests_to_user_id_foreign` (`to_user_id`),
  ADD KEY `fr_sender_idx` (`sender_id`),
  ADD KEY `fr_receiver_idx` (`receiver_id`);

--
-- Indices de la tabla `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `messages_to_user_id_foreign` (`to_user_id`),
  ADD KEY `messages_from_to_created_index` (`from_user_id`,`to_user_id`,`created_at`),
  ADD KEY `messages_conversation_id_index` (`conversation_id`),
  ADD KEY `messages_sender_id_index` (`sender_id`),
  ADD KEY `messages_receiver_id_index` (`receiver_id`);

--
-- Indices de la tabla `message_attachments`
--
ALTER TABLE `message_attachments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `message_attachments_message_id_index` (`message_id`);

--
-- Indices de la tabla `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`email`);

--
-- Indices de la tabla `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sessions_user_id_index` (`user_id`),
  ADD KEY `sessions_last_activity_index` (`last_activity`);

--
-- Indices de la tabla `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_email_unique` (`email`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `conversations`
--
ALTER TABLE `conversations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `conversation_participants`
--
ALTER TABLE `conversation_participants`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `friendships`
--
ALTER TABLE `friendships`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `friend_requests`
--
ALTER TABLE `friend_requests`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `messages`
--
ALTER TABLE `messages`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT de la tabla `message_attachments`
--
ALTER TABLE `message_attachments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `conversation_participants`
--
ALTER TABLE `conversation_participants`
  ADD CONSTRAINT `cp_conversation_id_foreign` FOREIGN KEY (`conversation_id`) REFERENCES `conversations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `cp_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `friendships`
--
ALTER TABLE `friendships`
  ADD CONSTRAINT `friendships_friend_id_foreign` FOREIGN KEY (`friend_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `friendships_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `friend_requests`
--
ALTER TABLE `friend_requests`
  ADD CONSTRAINT `fr_receiver_fk` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fr_sender_fk` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `friend_requests_from_user_id_foreign` FOREIGN KEY (`from_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `friend_requests_to_user_id_foreign` FOREIGN KEY (`to_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `messages_conversation_id_foreign` FOREIGN KEY (`conversation_id`) REFERENCES `conversations` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `message_attachments`
--
ALTER TABLE `message_attachments`
  ADD CONSTRAINT `message_attachments_message_id_foreign` FOREIGN KEY (`message_id`) REFERENCES `messages` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
