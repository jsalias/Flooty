-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 02-01-2026 a las 16:22:31
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `footy`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `bookings`
--

CREATE TABLE `bookings` (
  `id` int(11) NOT NULL,
  `listing_id` int(11) NOT NULL,
  `renter_id` int(11) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `days` int(11) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `status` enum('pending','paid','delivered','returned','cancelled') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `bookings`
--

INSERT INTO `bookings` (`id`, `listing_id`, `renter_id`, `start_date`, `end_date`, `days`, `total_amount`, `status`, `created_at`) VALUES
(4, 14, 2, '2025-11-12', '2025-11-13', 1, 10.00, 'pending', '2025-11-02 21:28:59'),
(5, 14, 1, '2025-11-26', '2025-11-28', 2, 20.00, 'pending', '2025-11-02 21:34:11'),
(6, 15, 2, '2025-11-11', '2025-11-19', 8, 40.00, 'pending', '2025-11-02 21:40:53'),
(7, 6, 2, '2025-11-28', '2025-11-30', 2, 20.00, 'pending', '2025-11-02 21:41:18'),
(8, 19, 2, '2025-11-19', '2025-11-21', 2, 30.00, 'pending', '2025-11-03 18:33:05'),
(9, 19, 2, '2025-11-28', '2025-11-29', 1, 15.00, 'pending', '2025-11-04 10:42:02'),
(10, 14, 7, '2025-11-05', '2025-11-09', 4, 40.00, 'pending', '2025-11-04 14:22:16'),
(11, 19, 2, '2025-11-14', '2025-11-18', 4, 60.00, 'pending', '2025-11-09 19:23:57'),
(12, 14, 2, '2025-12-17', '2025-12-31', 14, 140.00, 'pending', '2025-11-09 19:27:04'),
(13, 18, 12, '2025-12-26', '2025-12-31', 5, 225.00, 'pending', '2025-12-18 09:53:23'),
(14, 16, 13, '2025-12-23', '2025-12-30', 7, 70.00, 'pending', '2025-12-21 11:49:36'),
(15, 19, 14, '2025-12-28', '2026-01-08', 11, 165.00, 'pending', '2025-12-21 15:33:45'),
(16, 26, 2, '2025-12-27', '2025-12-28', 1, 25.00, 'pending', '2025-12-21 15:43:53'),
(17, 27, 17, '2025-12-23', '2025-12-26', 3, 60.00, 'cancelled', '2025-12-22 20:23:46'),
(18, 27, 14, '2026-01-01', '2026-01-24', 23, 460.00, 'pending', '2025-12-23 15:04:22'),
(19, 23, 14, '2026-01-10', '2026-01-29', 19, 342.00, 'cancelled', '2025-12-25 18:39:59'),
(20, 28, 17, '2025-12-26', '2025-12-28', 2, 30.00, 'cancelled', '2025-12-25 20:03:11'),
(21, 7, 17, '2026-01-06', '2026-01-09', 3, 30.00, 'cancelled', '2025-12-25 20:04:50'),
(22, 8, 17, '2025-12-26', '2025-12-28', 2, 50.00, 'cancelled', '2025-12-25 20:05:53'),
(23, 23, 17, '2025-12-30', '2026-01-03', 4, 72.00, 'pending', '2025-12-28 18:05:50');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(80) NOT NULL,
  `slug` varchar(140) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `categories`
--

INSERT INTO `categories` (`id`, `name`, `slug`, `created_at`) VALUES
(1, 'Herramientas', NULL, '2025-11-02 12:19:35'),
(2, 'Deportes', NULL, '2025-11-02 12:19:35'),
(3, 'Tecnología', NULL, '2025-11-02 12:19:35'),
(4, 'Instrumentos musicales', 'Instrumentos Musicales', '2025-11-02 12:19:35'),
(5, 'Hogar', NULL, '2025-11-02 12:19:35'),
(6, 'Otros', NULL, '2025-11-02 12:19:35'),
(7, 'Belleza y Salud', 'belleza-y-salud', '2025-11-09 21:41:57'),
(8, 'Indumentaria', 'indumentaria', '2025-11-09 22:07:45'),
(9, 'Juegos para niños', 'Juegos para niños', '2025-12-21 12:13:02');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `listings`
--

CREATE TABLE `listings` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `category_id` int(11) DEFAULT NULL,
  `title` varchar(160) NOT NULL,
  `description` text DEFAULT NULL,
  `price_per_day` decimal(10,2) NOT NULL,
  `deposit` decimal(10,2) DEFAULT 0.00,
  `city` varchar(100) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `lat` decimal(10,7) DEFAULT NULL,
  `lng` decimal(10,7) DEFAULT NULL,
  `status` enum('active','paused','deleted') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `listings`
--

INSERT INTO `listings` (`id`, `user_id`, `category_id`, `title`, `description`, `price_per_day`, `deposit`, `city`, `address`, `lat`, `lng`, `status`, `created_at`) VALUES
(6, 2, 2, 'Tabla de Padlle', 'Muy recomendable!', 10.00, 100.00, 'Málaga', 'Calle mar 100', NULL, NULL, 'deleted', '2025-11-02 15:53:02'),
(7, 2, 2, 'Tabla de Padlle', 'Muy recomendable!', 10.00, 100.00, 'Málaga', 'Calle mar 100', NULL, NULL, 'active', '2025-11-02 19:36:55'),
(8, 2, 4, 'Guitarra', 'Muy buena!', 25.00, 150.00, 'Málaga', 'Calle mar 100', NULL, NULL, 'active', '2025-11-02 19:43:36'),
(9, 2, 4, 'Guitarra', 'Muy buena!', 30.00, 150.00, 'Málaga', 'Calle mar 100', NULL, NULL, 'active', '2025-11-02 19:59:00'),
(10, 2, 4, 'Guitarra', 'Muy buena!', 30.00, 150.00, 'Málaga', 'Calle mar 100', NULL, NULL, 'active', '2025-11-02 20:01:14'),
(11, 2, 4, 'Guitarra', 'Buena!', 10.00, 0.00, 'Málaga', 'Calle Mar 100', NULL, NULL, 'active', '2025-11-02 20:01:53'),
(12, 2, 4, 'Guitarra', 'Buena!', 10.00, 0.00, 'Málaga', 'Calle Mar 100', NULL, NULL, 'deleted', '2025-11-02 20:03:03'),
(13, 2, 4, 'Guitarra', 'Buena!', 10.00, 0.00, 'Málaga', 'Calle Mar 100', NULL, NULL, 'active', '2025-11-02 20:04:58'),
(14, 2, 4, 'Guitarra', 'Buana', 10.00, 1500.00, 'Málaga', 'Calle mar 100', NULL, NULL, 'active', '2025-11-02 20:20:10'),
(15, 9, 3, 'Camara de fotos', 'Es una camara muy buena.', 5.00, 0.00, NULL, NULL, NULL, NULL, 'active', '2025-11-02 20:25:32'),
(16, 2, 3, 'Patinete Electrico', 'Semi nuevo !! funciona muy bien!', 11.00, 150.00, 'Málaga', NULL, NULL, NULL, 'active', '2025-11-03 11:26:42'),
(17, 3, 2, 'Bicicleta', 'Muy buena para paseos!', 15.00, 25.00, 'Málaga', 'Calle Mar 100', NULL, NULL, 'active', '2025-11-03 11:34:30'),
(18, 8, NULL, 'Guitarra Electrica', 'Muy Buena! Solo para profesionales.', 45.00, 0.00, 'Málaga', NULL, NULL, NULL, 'active', '2025-11-03 17:56:01'),
(19, 10, 2, 'Bicicleta', 'Linda!', 15.00, 150.00, 'Málaga', NULL, NULL, NULL, 'active', '2025-11-03 18:31:46'),
(23, 12, 6, 'Coche Seat Leon', 'Coche en alquiler por dia', 18.00, 100.00, 'Málaga', NULL, NULL, NULL, 'active', '2025-12-18 09:57:52'),
(24, 13, 2, 'Bicicleta', 'Tengo varias bicicletas en alquiler, zona El Palo', 5.00, 50.00, 'Málaga', 'Calle mar 100', NULL, NULL, 'active', '2025-12-21 12:02:27'),
(26, 14, 2, 'Bicecleta electrica', 'Como nueva!!! 100 km de autonomia', 25.00, 250.00, 'Málaga', 'lagunilla 3', NULL, NULL, 'active', '2025-12-21 15:41:53'),
(27, 2, 2, 'Bicicleta de Carrera', 'Es una verdadera reliquia!! Se utilizo en el tour de France', 20.00, 500.00, 'Málaga', 'Reding 15', NULL, NULL, 'active', '2025-12-22 20:16:20'),
(28, 14, 7, 'Consola Iluminación', 'Muy Buena poco uso!!', 15.00, 10.00, 'Málaga', NULL, NULL, NULL, 'active', '2025-12-23 15:09:16'),
(29, 17, 3, 'Consola Iluminación', 'Muy bien estado', 10.00, 20.00, 'Málaga', 'monte sancha 10', NULL, NULL, 'active', '2025-12-25 20:08:21'),
(35, 2, NULL, 'bici', 'dasd', 23.00, 132.00, NULL, NULL, NULL, NULL, 'deleted', '2025-12-27 19:43:29'),
(36, 2, 2, 'bicicleta', 'casc', 312.00, 312.00, 'Málaga', NULL, NULL, NULL, 'active', '2025-12-27 20:08:21'),
(37, 2, 8, 'Vestido de Novia', 'Solo tiene un uso...', 120.00, 350.00, 'Málaga', 'Calle Mar 100', NULL, NULL, 'active', '2025-12-28 15:03:57'),
(38, 2, 4, 'Piano de concierto', 'Es un excelente piano para profefionales', 500.00, 2500.00, 'Málaga', 'Reding 15', NULL, NULL, 'deleted', '2025-12-28 17:35:11'),
(39, 2, 4, 'Piano', 'Excelente piano', 400.00, 2000.00, 'Málaga', 'lagunilla 3', NULL, NULL, 'deleted', '2025-12-28 17:39:00'),
(40, 2, NULL, 'piano', '', 12.00, 12.00, NULL, NULL, NULL, NULL, 'deleted', '2025-12-28 17:50:49'),
(41, 2, NULL, 'cscasca', '', 312.00, 312.00, NULL, NULL, NULL, NULL, 'deleted', '2025-12-28 17:58:47'),
(42, 2, 4, 'Piano de concierto', 'Excelente instrumento para profesionales', 300.00, 1500.00, 'Málaga', 'Calle mar 100', NULL, NULL, 'active', '2025-12-28 18:00:33'),
(43, 18, 1, 'Elevador', 'Una excelente herramienta para realizar trabajos en altura.', 150.00, 500.00, 'Málaga', 'Calle mar 100', NULL, NULL, 'active', '2025-12-28 18:03:54'),
(44, 17, 8, 'Traje Hombre Casamiento', 'Un solo uso impecable', 5.00, 10.00, 'Málaga', NULL, NULL, NULL, 'active', '2025-12-28 18:08:53'),
(45, 2, 2, 'Patinete Electrico', 'Es un excelente medio de trasporte para esta ciudad!', 20.00, 100.00, 'Málaga', 'Calle Mar 100', NULL, NULL, 'active', '2025-12-29 20:52:53'),
(46, 2, 2, 'Bicicleta de montaña', 'Muy buena para recorridos de montañas y terrenos dificiles', 20.00, 80.00, 'Balcelona', 'Lagunilla 3', NULL, NULL, 'active', '2025-12-29 20:54:39');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `listing_images`
--

CREATE TABLE `listing_images` (
  `id` int(11) NOT NULL,
  `listing_id` int(11) NOT NULL,
  `path` varchar(255) NOT NULL,
  `is_cover` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `listing_images`
--

INSERT INTO `listing_images` (`id`, `listing_id`, `path`, `is_cover`, `created_at`) VALUES
(1, 6, '0d32a1b750a51492.jpeg', 1, '2025-11-02 15:53:02'),
(2, 7, 'fdba5a1a7f31170d.jpeg', 1, '2025-11-02 19:36:55'),
(3, 8, '905c8b2e01f6125d.jpeg', 1, '2025-11-02 19:43:36'),
(4, 8, '772e09ce5fc7cf16.jpeg', 0, '2025-11-02 19:43:36'),
(5, 8, 'f70fdb3863b825b1.jpeg', 0, '2025-11-02 19:43:36'),
(6, 9, 'b9849c9cd783cd31.jpeg', 1, '2025-11-02 19:59:00'),
(7, 9, 'ee2a8c66c540bb37.jpeg', 0, '2025-11-02 19:59:00'),
(8, 9, '035eef7325d3b782.jpeg', 0, '2025-11-02 19:59:00'),
(9, 10, '1ba2b9c70c067933.jpeg', 1, '2025-11-02 20:01:14'),
(10, 10, '37022af45acb060a.jpeg', 0, '2025-11-02 20:01:14'),
(11, 10, 'f1131cb1786762da.jpeg', 0, '2025-11-02 20:01:14'),
(12, 11, '1f5cd5480a79dbfa.jpeg', 1, '2025-11-02 20:01:53'),
(13, 11, 'bdceecf7eed72243.jpeg', 0, '2025-11-02 20:01:53'),
(14, 11, '16338a8a526df0fa.jpeg', 0, '2025-11-02 20:01:53'),
(15, 12, 'cd7610ffbc732dc1.jpeg', 1, '2025-11-02 20:03:03'),
(16, 12, '2fce861747de908d.jpeg', 0, '2025-11-02 20:03:03'),
(17, 12, '2a6cd5ae1337c5a7.jpeg', 0, '2025-11-02 20:03:03'),
(18, 13, '9ebb829c81379168.jpeg', 1, '2025-11-02 20:04:58'),
(19, 13, '5626a1e9799e76d2.jpeg', 0, '2025-11-02 20:04:58'),
(20, 13, 'c4011340f66129d6.jpeg', 0, '2025-11-02 20:04:58'),
(21, 14, '6d234ddfa3996e60.jpeg', 1, '2025-11-02 20:20:10'),
(22, 14, '818c6de99721099f.jpeg', 0, '2025-11-02 20:20:10'),
(23, 15, '348a6db970d166bf.jpeg', 1, '2025-11-02 20:25:32'),
(25, 17, '6b9ab041a72ac757.jpeg', 1, '2025-11-03 11:34:30'),
(26, 19, '9ba7f0b511fe9954.jpeg', 1, '2025-11-03 18:31:46'),
(29, 23, '257041d6fba6716a.jpg', 1, '2025-12-18 09:57:52'),
(30, 24, '269b4d479758505e.png', 1, '2025-12-21 12:02:27'),
(31, 24, 'cdca2ee596a635eb.jpeg', 0, '2025-12-21 12:02:27'),
(32, 26, 'e9b69da0071242e3.jpg', 1, '2025-12-21 15:41:53'),
(33, 16, 'l16_a039053567688746.jpg', 1, '2025-12-22 16:52:21'),
(34, 14, 'l14_cdbb902fda6c899d.jpg', 0, '2025-12-22 16:52:54'),
(35, 27, 'l27_680fb48bce1e5273.webp', 0, '2025-12-22 20:16:47'),
(36, 27, 'l27_8af7ff023ad5aff8.webp', 0, '2025-12-22 20:16:47'),
(37, 27, 'l27_e3a404ef6e82dda7.webp', 1, '2025-12-22 20:16:47'),
(38, 27, 'l27_854e84fb0a9e3aca.webp', 0, '2025-12-22 20:16:47'),
(40, 28, 'l28_b96ac2c9e2377c8f.jpg', 0, '2025-12-25 18:15:08'),
(41, 28, 'l28_4e72e05a523c30bf.jpg', 0, '2025-12-25 18:15:08'),
(42, 28, 'l28_35adb24fdbfed25c.jpg', 1, '2025-12-25 18:15:08'),
(43, 29, 'l29_c5eaec6c07983441.jpg', 0, '2025-12-25 20:09:19'),
(44, 29, 'l29_a2fbfaf21fc1f219.jpg', 1, '2025-12-25 20:09:59'),
(46, 36, 'l36_30844367a52ffd37.jpg', 1, '2025-12-27 20:08:21'),
(50, 37, 'l37_85d2f6458015af1e.webp', 1, '2025-12-28 15:03:57'),
(51, 37, 'l37_cb056f9c03b92da0.webp', 0, '2025-12-28 15:03:57'),
(52, 40, 'img_20251228_185049_1cde212d1ee5.webp', 1, '2025-12-28 17:50:49'),
(53, 40, 'img_20251228_185049_30afaec9a7cc.webp', 0, '2025-12-28 17:50:49'),
(54, 40, 'img_20251228_185049_790926aec3f2.webp', 0, '2025-12-28 17:50:49'),
(55, 41, 'img_20251228_185847_5f0378f6825f.webp', 1, '2025-12-28 17:58:47'),
(56, 41, 'img_20251228_185847_b1d9080064c7.webp', 0, '2025-12-28 17:58:47'),
(57, 42, 'img_20251228_190033_b8d561cf5981.webp', 0, '2025-12-28 18:00:33'),
(58, 42, 'img_20251228_190033_477bc371444b.webp', 0, '2025-12-28 18:00:33'),
(59, 42, 'img_20251228_190033_8a5d0bae1265.webp', 0, '2025-12-28 18:00:33'),
(60, 42, 'img_20251228_190033_267b30a9be18.webp', 1, '2025-12-28 18:00:33'),
(61, 43, 'img_20251228_190354_8c9cba83fb97.webp', 1, '2025-12-28 18:03:54'),
(62, 43, 'img_20251228_190354_59cdac19d1fd.webp', 0, '2025-12-28 18:03:54'),
(63, 43, 'img_20251228_190354_13617d9ea67b.webp', 0, '2025-12-28 18:03:54'),
(68, 45, 'img_20251229_215253_b4a81a43d8a8.jpg', 1, '2025-12-29 20:52:53'),
(69, 46, 'img_20251229_215439_226367e1b6a9.jpg', 1, '2025-12-29 20:54:39'),
(70, 44, 'l44_c2ae3b1487e1315b.webp', 0, '2025-12-30 20:12:31'),
(71, 44, 'l44_2e3d031206b492dd.webp', 1, '2025-12-30 20:12:31'),
(73, 44, 'l44_e94b7347b8964c6a.webp', 0, '2025-12-30 20:13:03');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `reviews`
--

CREATE TABLE `reviews` (
  `id` int(11) NOT NULL,
  `booking_id` int(11) NOT NULL,
  `reviewer_id` int(11) NOT NULL,
  `rating` tinyint(4) NOT NULL CHECK (`rating` between 1 and 5),
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(120) NOT NULL,
  `email` varchar(160) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('user','business','admin') NOT NULL DEFAULT 'user',
  `phone` varchar(30) DEFAULT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password_hash`, `role`, `phone`, `avatar`, `created_at`) VALUES
(1, 'Admin', 'admin@footy.local', '$2y$10$Xq1nflAwOQf.fNteEfkOVuX5hCCOVj0R531MXuNQ.JrPYP8o0ExLu', 'admin', NULL, NULL, '2025-11-02 09:53:26'),
(2, 'Juan Ignacio Salias', 'juanignaciosalias@gmail.com', '$2y$10$ckQ1unIsN7GHi7BVuliZTOxUx9iwJcYHpa/m5U3lXFLG1E/sXNtAG', 'user', '84462964596', NULL, '2025-11-02 10:11:29'),
(3, 'Pedro Gambero', 'Pedro@gmail.com', '$2y$10$pL2wKcV7zown2fpnVNAax.i5j7ekrRq4yQHcpRF/heFV9X9EeYYMy', 'user', '02494014320', NULL, '2025-11-02 10:19:07'),
(5, 'Isma Rosas', 'isma@flooty.com', '$2y$10$NgNaj/lKCuH0A1pzSMGy2.VWHAuIFu2NGjfZ879b4eP1pEUNcK55m', 'user', NULL, NULL, '2025-11-02 11:41:44'),
(7, 'Alvaro Perez', 'alvaro@perez.com', '$2y$10$YKXHrYNyEvMOIEYm4G4EXOF6LXhezfsJVJIEbWWrWpkfapVuo0D0u', 'business', NULL, NULL, '2025-11-02 13:20:45'),
(8, 'Mario Pino', 'mario@flooty.local', '$2y$10$Us6HiNcKqt9ij8HB/Q7No.Ar7.If7GYt7ejNFT0pLMnwmISJgKcV6', 'business', NULL, NULL, '2025-11-02 13:21:32'),
(9, 'cintia ceuninck', 'cintiaceuninck000@gmail.com', '$2y$10$wt3Px5Tfgs0E0IaVrJKF9e.balcOFlB76HSR6FqzLJJqXuKlaiNb.', 'user', '666607931', NULL, '2025-11-02 20:23:05'),
(10, 'Pedro Gambero Molina', 'pit@flooty.com', '$2y$10$ygvd98nnsLbTjpCi1kCPlOReBTqyoCmbIZr8LQHSXSydqqHU9H2K6', 'user', '02494014320', NULL, '2025-11-03 18:30:20'),
(12, 'Martin Perez', 'martin@gmail.com', '$2y$10$kKq4.xUIrPVxKheWW0GvSORBDDIe3KlWgDkyEW0rCD71kFHJI/nP.', 'user', NULL, NULL, '2025-12-18 09:21:09'),
(13, 'Olga', 'olgachipy@hotmail.com', '$2y$10$Ept3Gnt.cBcjdTDzslHy8ehTsy7OqAl5e2Nuk3gKVco6YeGFyblnW', 'user', '84462964596', NULL, '2025-12-21 11:46:25'),
(14, 'Oscar', 'lozainmarcelo5@gmail.com', '$2y$10$VfpYivV2YtkmwQwKh1kJWuuQ9TfZNkIO/y5Pxj5BTvtNcwlgzK76i', 'user', '666607931', NULL, '2025-12-21 15:32:26'),
(15, 'Cintia', 'cintia@gmail.com', '$2y$10$Qt4e4rbsCK.tKCKeRAIaAe582L1/zkWGYgeKZ6GRSzLLJBxa1ulLC', 'business', '4555425545', NULL, '2025-12-22 16:06:52'),
(16, 'Guadalupe', 'guada@gmail.com', '$2y$10$y5wGyPZf5g0MvlJJU35BqO15YuZ7KOg81iZBsDX0GwFWRR3NbZmBa', 'user', '665612261', NULL, '2025-12-22 16:09:52'),
(17, 'Cintia', 'cintiaceuninck@hotmail.com', '$2y$10$zrw9rZ9U3McjKIs5D6/MAelRyK5I2e18XhW0JKhoXJUUiEtqyNZ/u', 'user', '', NULL, '2025-12-22 20:23:20'),
(18, 'Peter', 'peter@gmail.com', '$2y$10$UstUwXtGKitGWu00ohgyKu6eUv51eOcx/502uFUIL.Q0Q/Hh2ZE.G', 'user', NULL, NULL, '2025-12-26 15:38:01'),
(19, 'Juan Ignacio Salias', 'juani@gmail.com', '$2y$10$JcvskhfiR1axvWLtLZ1SSuWYfvzaQ9lVp01cL1rvCHD53r4WY.rdq', 'business', '02494014320', NULL, '2025-12-27 17:42:53');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `listing_id` (`listing_id`),
  ADD KEY `renter_id` (`renter_id`);

--
-- Indices de la tabla `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indices de la tabla `listings`
--
ALTER TABLE `listings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `category_id` (`category_id`);
ALTER TABLE `listings` ADD FULLTEXT KEY `ft_title_desc` (`title`,`description`);

--
-- Indices de la tabla `listing_images`
--
ALTER TABLE `listing_images`
  ADD PRIMARY KEY (`id`),
  ADD KEY `listing_id` (`listing_id`);

--
-- Indices de la tabla `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_booking_reviewer` (`booking_id`,`reviewer_id`),
  ADD KEY `reviewer_id` (`reviewer_id`);

--
-- Indices de la tabla `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT de la tabla `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT de la tabla `listings`
--
ALTER TABLE `listings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=47;

--
-- AUTO_INCREMENT de la tabla `listing_images`
--
ALTER TABLE `listing_images`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=74;

--
-- AUTO_INCREMENT de la tabla `reviews`
--
ALTER TABLE `reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`listing_id`) REFERENCES `listings` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `bookings_ibfk_2` FOREIGN KEY (`renter_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `listings`
--
ALTER TABLE `listings`
  ADD CONSTRAINT `listings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `listings_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `listing_images`
--
ALTER TABLE `listing_images`
  ADD CONSTRAINT `fk_li_listing` FOREIGN KEY (`listing_id`) REFERENCES `listings` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `reviews_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reviews_ibfk_2` FOREIGN KEY (`reviewer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
