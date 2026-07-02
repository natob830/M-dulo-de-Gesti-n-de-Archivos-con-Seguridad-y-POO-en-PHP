-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 02-07-2026 a las 05:05:42
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `sistema_archivos`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `archivos`
--

CREATE TABLE `archivos` (
  `id` int(11) NOT NULL,
  `nombre_original` varchar(255) NOT NULL,
  `nombre_servidor` varchar(255) NOT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `usuario_id` int(11) NOT NULL,
  `fecha_subida` datetime DEFAULT current_timestamp(),
  `eliminado_por` int(11) DEFAULT NULL,
  `fecha_eliminacion` datetime DEFAULT NULL,
  `tamano_archivo` bigint(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `archivos`
--

INSERT INTO `archivos` (`id`, `nombre_original`, `nombre_servidor`, `descripcion`, `usuario_id`, `fecha_subida`, `eliminado_por`, `fecha_eliminacion`, `tamano_archivo`) VALUES
(13, 'pare 2.pdf', 'archivo_6a459866a6bf74.52289967.pdf', 'Prueba 1', 5, '2026-07-01 17:44:54', 5, '2026-07-01 17:47:51', 335998),
(14, 'R2_ImgRepositorio31.png', 'archivo_6a459886035bf2.71494061.png', 'Prueba 2', 5, '2026-07-01 17:45:26', NULL, NULL, 1009304),
(15, 'Registro de Asistencia QUINEC_actividades.pdf', 'archivo_6a4598c1885cc6.40647015.pdf', 'Prueba 3', 7, '2026-07-01 17:46:25', 5, '2026-07-01 19:05:01', 837778),
(16, 'Captura de Pantalla 2026-06-01 a la_s_ 17.58.22.png', 'archivo_6a4598d1086962.54351382.png', 'Prueba 4', 7, '2026-07-01 17:46:41', 5, '2026-07-01 17:47:19', 189647),
(17, 'R2_ImgRepositorio31 _1_.png', 'archivo_6a45aaf877a583.30291684.png', 'Prueba 33', 5, '2026-07-01 19:04:08', NULL, NULL, 1009304),
(18, 'R2_ImgRepositorio31 _1_.png', 'archivo_6a45aafa00e129.99218018.png', 'Prueba 33', 5, '2026-07-01 19:04:10', NULL, NULL, 1009304),
(19, 'R2_ImgRepositorio31 _1_.png', 'archivo_6a45aea1b4b3e8.27407839.png', 'Prueba 00', 7, '2026-07-01 19:19:45', NULL, NULL, 1009304);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL,
  `cedula` varchar(20) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `correo` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `rol` enum('admin','usuario') NOT NULL DEFAULT 'usuario',
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id`, `cedula`, `nombre`, `correo`, `password`, `rol`, `fecha_registro`) VALUES
(5, '1727712257', 'Byron V. Ñato', 'bvnato@utpl.edu.ec', '$2y$10$vZuaWe5ELfn6gfvnf2tL..RJ/T5GSp85I6bIu4igv9o4hdb9ABm8S', 'admin', '2026-07-01 00:46:22'),
(6, '1234567891', 'Mgtr. Diana Alexandra Torres Guarnizo', 'datorres@utpl.edu.ec', '$2y$10$m9LeGuXu0up.z2Kle8p8juqGVJSAeLqgx1sQZlDudrpLik/xJmXFy', 'usuario', '2026-07-01 01:13:53'),
(7, '1727712256', 'Docente UTPL', 'docente@utpl.edu.ec', '$2y$10$SHwYx0dGg8hV9oPQkW055e0ymcxIkHHTlBr594B6QpUD38FzFVDX6', 'usuario', '2026-07-01 02:39:35');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `archivos`
--
ALTER TABLE `archivos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_usuario` (`usuario_id`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `correo` (`correo`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `archivos`
--
ALTER TABLE `archivos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `archivos`
--
ALTER TABLE `archivos`
  ADD CONSTRAINT `archivos_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
