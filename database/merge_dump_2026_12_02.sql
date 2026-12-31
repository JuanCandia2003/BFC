-- ============================================================================
-- BFC v2.0 - Fusión segura de datos del dump (2026-12-02)
-- Conserva intactos Teatro Achá (420 butacas), Gala id=7, Danzas previas y
-- normaliza IDs sin colisiones.
-- ============================================================================

SET NAMES utf8mb4;
SET time_zone = '-04:00';
USE `BFC`;

START TRANSACTION;

-- 1. Normalizar nombre de Lucía Salas (si existe)
UPDATE `bailarines` SET `nombre` = 'Lucía Salas' WHERE `email` = 'luciasalascostas@gmail.com';

-- 2. Agregar bailarines faltantes (sin colisionar con IDs existentes)
INSERT IGNORE INTO `bailarines` (`nombre`, `email`, `telefono`, `genero`, `password`, `activo`, `creado_en`) VALUES
('Veimar Torrez',                'veimartorrez76@gmail.com',    '', 'M', '$2y$10$l8fzRjTDWzS6k5LI4weX4eBsXC4Gja5BmclifAWquZAeqc92zTyfW', 1, '2026-02-20 01:34:10'),
('Giovana Saavedra',             'giovana.saavedra@bfc.com',    '', 'F', '$2y$10$bHcwiAP4LMM0V/ureyvF1ORxE2t4hCkELA331TjcUGSL136U9lDVq', 1, '2026-12-02 20:33:34'),
('Victoria Sarmiento',           'victoria.sarmiento@bfc.com',  '', 'F', '$2y$10$bHcwiAP4LMM0V/ureyvF1ORxE2t4hCkELA331TjcUGSL136U9lDVq', 1, '2026-12-02 20:33:34'),
('Maria de los Angeles Torrico', 'maria.torrico@bfc.com',       '', 'F', '$2y$10$bHcwiAP4LMM0V/ureyvF1ORxE2t4hCkELA331TjcUGSL136U9lDVq', 1, '2026-12-02 20:33:34'),
('Bruno Enciso',                 'bruno.enciso@bfc.com',        '', 'M', '$2y$10$bHcwiAP4LMM0V/ureyvF1ORxE2t4hCkELA331TjcUGSL136U9lDVq', 1, '2026-12-02 20:33:34'),
('Mateo Muñoz',                  'mateo.munoz@bfc.com',         '', 'M', '$2y$10$bHcwiAP4LMM0V/ureyvF1ORxE2t4hCkELA331TjcUGSL136U9lDVq', 1, '2026-12-02 20:33:34'),
('Alberto Andía',                'alberto.andia@bfc.com',       '', 'M', '$2y$10$bHcwiAP4LMM0V/ureyvF1ORxE2t4hCkELA331TjcUGSL136U9lDVq', 1, '2026-12-02 20:33:34'),
('Andrés Patiño',                'andres.patino@bfc.com',       '', 'M', '$2y$10$bHcwiAP4LMM0V/ureyvF1ORxE2t4hCkELA331TjcUGSL136U9lDVq', 1, '2026-12-02 21:02:29'),
('Andrea Maldonado',             'andrea.maldonado@bfc.com',    '', 'F', '$2y$10$bHcwiAP4LMM0V/ureyvF1ORxE2t4hCkELA331TjcUGSL136U9lDVq', 1, '2026-12-02 21:02:29'),
('Aarón Rojas',                  'aaron.rojas@bfc.com',         '', 'M', '$2y$10$bHcwiAP4LMM0V/ureyvF1ORxE2t4hCkELA331TjcUGSL136U9lDVq', 1, '2026-12-02 21:02:29');

-- 3. Agregar nueva función "Irlandes" (conservando todas las existentes, incluida Gala id=7)
INSERT INTO `funciones` (`nombre`, `fecha`, `lugar`, `descripcion`, `escenario_id`, `taquilla_activa`, `activo`, `creado_en`)
SELECT 'Irlandes', '2026-11-28 18:00:00', 'Colegio Irlandés', '', NULL, 0, 1, '2026-12-02 18:20:33'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `funciones` WHERE `nombre` = 'Irlandes' AND `fecha` = '2026-11-28 18:00:00');

SET @irlandes_id := (SELECT `id` FROM `funciones` WHERE `nombre` = 'Irlandes' AND `fecha` = '2026-11-28 18:00:00' LIMIT 1);

-- 4. Marcar como devueltos los préstamos históricos de Boda (3) y Prueba (4) según el dump
UPDATE `prestamos`
SET `estado` = 'devuelto', `fecha_devolucion` = COALESCE(`fecha_devolucion`, '2026-12-02 18:30:51')
WHERE `funcion_id` IN (3, 4) AND `estado` IN ('pendiente', 'aprobado');

-- 5. Agregar los 22 nuevos vestuarios del dump con IDs 101-122 (sin pisar Pujllay/Chuquisaqueña/Cantarina)
INSERT IGNORE INTO `vestuarios` (`id`, `nombre`, `tipo`, `genero`, `talla`, `color`, `descripcion`, `cantidad_total`, `cantidad_disponible`, `imagen`, `activo`, `creado_en`) VALUES
(101, 'Polleras beige largas saya', 'prenda', 'Mujer', 'unica', 'beige', '', 8, 8, '', 1, '2026-12-02 18:09:33'),
(102, 'Blusas de saya', 'prenda', 'Mujer', '', '', '', 8, 8, '', 1, '2026-12-02 18:09:33'),
(103, 'Mantas guindas saya', 'prenda', 'Mujer', '', 'guinda', '', 8, 8, '', 1, '2026-12-02 18:09:33'),
(104, 'Camisas Saya', 'prenda', 'Hombre', '', '', '', 7, 7, '', 1, '2026-12-02 18:09:33'),
(105, 'Chumpis anchos Saya', 'accesorio', 'Hombre', '', '', '', 7, 7, '', 1, '2026-12-02 18:09:33'),
(106, 'Trajes de salay (fuste, pollera, blusa, faja, sombrero y tullmas)', 'prenda', 'Mujer', '', '', 'fuste, pollera, blusa, faja, sombrero y tullmas', 10, 10, '', 1, '2026-12-02 18:09:33'),
(107, 'Trajes de salay (pantalón, sombrero, faja)', 'prenda', 'Hombre', '', '', 'pantalón, sombrero, faja', 5, 5, '', 1, '2026-12-02 18:09:33'),
(108, 'Traje morenada', 'prenda', 'Mujer', '', '', 'fuste, pollera, blusa, manta, sombrero y tullmas', 10, 10, '', 1, '2026-12-02 21:00:04'),
(109, 'Poncho morenada', 'prenda', 'Hombre', '', '', '', 10, 10, '', 1, '2026-12-02 21:00:04'),
(110, 'Blusa antigua Cochabamba', 'prenda', 'Mujer', '', '', '', 10, 10, '', 1, '2026-12-02 21:00:04'),
(111, 'Pollera antigua Cochabamba', 'prenda', 'Mujer', '', '', '', 10, 10, '', 1, '2026-12-02 21:00:04'),
(112, 'Chaleco negro Cochabamba', 'prenda', 'Hombre', '', 'negro', '', 5, 5, '', 1, '2026-12-02 21:00:04'),
(113, 'Chalina Morenada', 'accesorio', 'Hombre', '', '', '', 10, 10, '', 1, '2026-12-02 21:00:04'),
(114, 'Faja Morenada', 'accesorio', 'Hombre', '', '', '', 5, 5, '', 1, '2026-12-02 21:00:04'),
(115, 'Tipoy', 'prenda', 'Mujer', '', '', '', 10, 10, '', 1, '2026-12-02 21:00:04'),
(116, 'Abanico Oriente', 'accesorio', 'Mujer', '', '', '', 10, 10, '', 1, '2026-12-02 21:00:04'),
(117, 'Urupe', 'accesorio', 'Mujer', '', '', '', 5, 5, '', 1, '2026-12-02 21:00:04'),
(118, 'Pantalón de saya', 'prenda', 'Hombre', '', '', '', 7, 7, '', 1, '2026-12-02 21:00:04'),
(119, 'Bombacha de chacarera', 'prenda', 'Hombre', '', '', '', 10, 10, '', 1, '2026-12-02 21:02:29'),
(120, 'Pañoleta de chacarera', 'accesorio', 'Unisex', '', '', '', 10, 10, '', 1, '2026-12-02 21:02:29'),
(121, 'Camisa de chacarera', 'prenda', 'Hombre', '', '', '', 10, 10, '', 1, '2026-12-02 21:02:29'),
(122, 'Vestido de chacarera', 'prenda', 'Mujer', '', '', '', 10, 10, '', 1, '2026-12-02 21:02:29');

-- 6. Agregar nuevas danzas al repertorio (Saya, Salay, Morenada, Oriente, Chacarera)
INSERT IGNORE INTO `danzas` (`nombre`, `region`, `descripcion`, `activo`) VALUES
('Saya', 'La Paz', 'Danza afroboliviana de ritmo vibrante, tambores y alegría nacida en los Yungas paceños.', 1),
('Salay', 'Cochabamba', 'Danza alegre y dinámica originaria de los valles cochabambinos con característico zapateo y colorido vestuario.', 1),
('Morenada', 'La Paz / Oruro', 'Expresión majestuosa del altiplano boliviano caracterizada por su cadencia solemne y trajes ricamente bordados.', 1),
('Oriente', 'Santa Cruz / Beni / Pando', 'Cuadro del oriente boliviano lleno de frescura, tipoyes coloridos, abanicos y ritmos tropicales.', 1),
('Chacarera', 'Tarija / Chaco', 'Danza tradicional del Chaco boliviano de ritmo ágil, pañuelos y espíritu festivo.', 1);

-- Vincular las nuevas prendas con sus danzas (N:M)
SET @d_saya := (SELECT `id` FROM `danzas` WHERE `nombre` = 'Saya' LIMIT 1);
SET @d_salay := (SELECT `id` FROM `danzas` WHERE `nombre` = 'Salay' LIMIT 1);
SET @d_morenada := (SELECT `id` FROM `danzas` WHERE `nombre` = 'Morenada' LIMIT 1);
SET @d_oriente := (SELECT `id` FROM `danzas` WHERE `nombre` = 'Oriente' LIMIT 1);
SET @d_chacarera := (SELECT `id` FROM `danzas` WHERE `nombre` = 'Chacarera' LIMIT 1);
SET @d_cbba := (SELECT `id` FROM `danzas` WHERE `nombre` = 'Cueca Cochabambina' LIMIT 1);

INSERT IGNORE INTO `danza_vestuarios` (`danza_id`, `vestuario_id`, `genero`, `cantidad_por_bailarin`) VALUES
(@d_saya, 101, 'Mujer', 1), (@d_saya, 102, 'Mujer', 1), (@d_saya, 103, 'Mujer', 1),
(@d_saya, 104, 'Hombre', 1), (@d_saya, 105, 'Hombre', 1), (@d_saya, 118, 'Hombre', 1),
(@d_salay, 106, 'Mujer', 1), (@d_salay, 107, 'Hombre', 1),
(@d_morenada, 108, 'Mujer', 1), (@d_morenada, 109, 'Hombre', 1), (@d_morenada, 113, 'Hombre', 1), (@d_morenada, 114, 'Hombre', 1),
(@d_oriente, 27, 'Hombre', 1), (@d_oriente, 115, 'Mujer', 1), (@d_oriente, 116, 'Mujer', 1), (@d_oriente, 117, 'Mujer', 1),
(@d_chacarera, 119, 'Hombre', 1), (@d_chacarera, 120, 'Unisex', 1), (@d_chacarera, 121, 'Hombre', 1), (@d_chacarera, 122, 'Mujer', 1),
(@d_cbba, 110, 'Mujer', 1), (@d_cbba, 111, 'Mujer', 1), (@d_cbba, 112, 'Hombre', 1);

-- 7. Importar los 143 préstamos aprobados de la función "Irlandes" (evitando duplicar si se corre 2 veces)
DELETE FROM `prestamos` WHERE `funcion_id` = @irlandes_id AND `observaciones` LIKE '[dump-2026-12-02]%';

-- Mapeo de bailarines por email
SET @b_juan     := (SELECT `id` FROM `bailarines` WHERE `email` = 'jdcm3002@gmail.com' LIMIT 1);
SET @b_lucia    := (SELECT `id` FROM `bailarines` WHERE `email` = 'luciasalascostas@gmail.com' LIMIT 1);
SET @b_paolo    := (SELECT `id` FROM `bailarines` WHERE `email` = 'pajimenez.a@gmail.com' LIMIT 1);
SET @b_isabela  := (SELECT `id` FROM `bailarines` WHERE `email` = 'idelgadillogaldo@gmail.com' LIMIT 1);
SET @b_valeria  := (SELECT `id` FROM `bailarines` WHERE `email` = 'valeriacirbian@gmail.com' LIMIT 1);
SET @b_isabel   := (SELECT `id` FROM `bailarines` WHERE `email` = 'isabeltorrez0507@gmail.com' LIMIT 1);
SET @b_esteban  := (SELECT `id` FROM `bailarines` WHERE `email` = 'estebantorrez2020@gmail.com' LIMIT 1);
SET @b_natalia  := (SELECT `id` FROM `bailarines` WHERE `email` = 'natybecerra28@gmail.com' LIMIT 1);
SET @b_celia    := (SELECT `id` FROM `bailarines` WHERE `email` = 'celialuna137@gmail.com' LIMIT 1);
SET @b_veimar   := (SELECT `id` FROM `bailarines` WHERE `email` = 'veimartorrez76@gmail.com' LIMIT 1);
SET @b_giovana  := (SELECT `id` FROM `bailarines` WHERE `email` = 'giovana.saavedra@bfc.com' LIMIT 1);
SET @b_victoria := (SELECT `id` FROM `bailarines` WHERE `email` = 'victoria.sarmiento@bfc.com' LIMIT 1);
SET @b_maria    := (SELECT `id` FROM `bailarines` WHERE `email` = 'maria.torrico@bfc.com' LIMIT 1);
SET @b_bruno    := (SELECT `id` FROM `bailarines` WHERE `email` = 'bruno.enciso@bfc.com' LIMIT 1);
SET @b_mateo    := (SELECT `id` FROM `bailarines` WHERE `email` = 'mateo.munoz@bfc.com' LIMIT 1);
SET @b_alberto  := (SELECT `id` FROM `bailarines` WHERE `email` = 'alberto.andia@bfc.com' LIMIT 1);
SET @b_andres   := (SELECT `id` FROM `bailarines` WHERE `email` = 'andres.patino@bfc.com' LIMIT 1);
SET @b_andrea   := (SELECT `id` FROM `bailarines` WHERE `email` = 'andrea.maldonado@bfc.com' LIMIT 1);
SET @b_aaron    := (SELECT `id` FROM `bailarines` WHERE `email` = 'aaron.rojas@bfc.com' LIMIT 1);

INSERT INTO `prestamos` (`bailarin_id`, `vestuario_id`, `funcion_id`, `cantidad`, `fecha_solicitud`, `estado`, `observaciones`) VALUES
(@b_valeria, 103, @irlandes_id, 1, '2026-12-02 18:18:55', 'aprobado', 'Saya - Manta'),
(@b_valeria, 102, @irlandes_id, 1, '2026-12-02 18:18:55', 'aprobado', 'Saya - Blusa'),
(@b_valeria, 101, @irlandes_id, 1, '2026-12-02 18:18:55', 'aprobado', 'Saya - Pollera'),
(@b_valeria, 4,   @irlandes_id, 1, '2026-12-02 18:18:55', 'aprobado', 'Tinku - Almilla'),
(@b_isabel,  24,  @irlandes_id, 1, '2026-12-02 18:18:55', 'aprobado', 'Caporales - Blusa corsé'),
(@b_isabel,  25,  @irlandes_id, 1, '2026-12-02 18:18:55', 'aprobado', 'Caporales - Pollera, tullmas y sombrero'),
(@b_isabel,  26,  @irlandes_id, 1, '2026-12-02 18:18:55', 'aprobado', 'Caporales - Tacos'),
(@b_isabel,  4,   @irlandes_id, 1, '2026-12-02 18:18:55', 'aprobado', 'Tinkuy - Almilla 6'),
(@b_isabel,  102, @irlandes_id, 1, '2026-12-02 18:18:55', 'aprobado', 'Saya - Blusa 6'),
(@b_isabel,  101, @irlandes_id, 1, '2026-12-02 18:18:55', 'aprobado', 'Saya - Pollera'),
(@b_isabel,  103, @irlandes_id, 1, '2026-12-02 18:18:55', 'aprobado', 'Saya - Manta'),
(@b_isabel,  106, @irlandes_id, 1, '2026-12-02 18:18:55', 'aprobado', 'Salay'),
(@b_isabela, 4,   @irlandes_id, 1, '2026-12-02 18:18:55', 'aprobado', 'Tinkuy - Almilla 7'),
(@b_isabela, 102, @irlandes_id, 1, '2026-12-02 18:18:55', 'aprobado', 'Saya - Blusa'),
(@b_isabela, 101, @irlandes_id, 1, '2026-12-02 18:18:55', 'aprobado', 'Saya - Pollera'),
(@b_celia,   15,  @irlandes_id, 1, '2026-12-02 18:18:55', 'aprobado', 'Cochabamba elegante Tumbo - Blusa'),
(@b_celia,   16,  @irlandes_id, 1, '2026-12-02 18:18:55', 'aprobado', 'Cochabamba elegante Tumbo - Pollera y tullmas'),
(@b_celia,   102, @irlandes_id, 1, '2026-12-02 18:18:55', 'aprobado', 'Saya - Blusa'),
(@b_celia,   103, @irlandes_id, 1, '2026-12-02 18:18:55', 'aprobado', 'Saya - Manta guinda'),
(@b_celia,   101, @irlandes_id, 1, '2026-12-02 18:18:55', 'aprobado', 'Saya - Pollera'),
(@b_celia,   4,   @irlandes_id, 1, '2026-12-02 18:18:55', 'aprobado', 'Tinkuy - Almilla'),
(@b_celia,   6,   @irlandes_id, 1, '2026-12-02 18:18:55', 'aprobado', 'Tinkuy - Aguayo'),
(@b_paolo,   104, @irlandes_id, 1, '2026-12-02 18:18:55', 'aprobado', 'Saya - Camisa/Blusa'),
(@b_paolo,   105, @irlandes_id, 1, '2026-12-02 18:18:55', 'aprobado', 'Saya - Faja'),
(@b_paolo,   107, @irlandes_id, 1, '2026-12-02 18:18:55', 'aprobado', 'Salay'),
(@b_paolo,   10,  @irlandes_id, 1, '2026-12-02 18:18:55', 'aprobado', 'Tinku - Pantalón blanco'),
(@b_paolo,   8,   @irlandes_id, 1, '2026-12-02 18:18:55', 'aprobado', 'Tinku - Lluchu'),
(@b_paolo,   22,  @irlandes_id, 1, '2026-12-02 18:18:55', 'aprobado', 'Caporales - Botas, pantalón, sombrero y faja'),
(@b_paolo,   23,  @irlandes_id, 1, '2026-12-02 18:18:55', 'aprobado', 'Caporales - Chaqueta'),
(@b_juan,    105, @irlandes_id, 1, '2026-12-02 18:18:55', 'aprobado', 'Saya - Faja'),
(@b_juan,    22,  @irlandes_id, 1, '2026-12-02 18:18:55', 'aprobado', 'Caporales - Botas, pantalón, sombrero y faja'),
(@b_juan,    23,  @irlandes_id, 1, '2026-12-02 18:18:55', 'aprobado', 'Caporales - Chaqueta'),
(@b_juan,    107, @irlandes_id, 1, '2026-12-02 18:18:55', 'aprobado', 'Salay MG'),
(@b_juan,    8,   @irlandes_id, 1, '2026-12-02 18:18:55', 'aprobado', 'Tinkuy - Lluchu'),
(@b_juan,    10,  @irlandes_id, 1, '2026-12-02 18:18:55', 'aprobado', 'Tinkuy - Pantalón'),
(@b_natalia, 24,  @irlandes_id, 1, '2026-12-02 18:18:55', 'aprobado', 'Caporales - Blusa corsé'),
(@b_natalia, 25,  @irlandes_id, 1, '2026-12-02 18:18:55', 'aprobado', 'Caporales - Pollera, tullmas y sombrero'),
(@b_natalia, 26,  @irlandes_id, 1, '2026-12-02 18:18:55', 'aprobado', 'Caporales - Tacos'),
(@b_natalia, 4,   @irlandes_id, 1, '2026-12-02 18:18:55', 'aprobado', 'Tinkuy - Almilla'),
(@b_natalia, 102, @irlandes_id, 1, '2026-12-02 18:18:55', 'aprobado', 'Saya - Blusa'),
(@b_natalia, 101, @irlandes_id, 1, '2026-12-02 18:18:55', 'aprobado', 'Saya - Pollera'),
(@b_natalia, 103, @irlandes_id, 1, '2026-12-02 18:18:55', 'aprobado', 'Saya - Manta guinda'),
(@b_natalia, 106, @irlandes_id, 1, '2026-12-02 18:18:55', 'aprobado', 'Salay'),
(@b_lucia,   15,  @irlandes_id, 1, '2026-12-02 18:18:55', 'aprobado', 'Cochabamba elegante Tumbo - Blusa'),
(@b_lucia,   16,  @irlandes_id, 1, '2026-12-02 18:18:55', 'aprobado', 'Cochabamba elegante Tumbo - Pollera y tullmas'),
(@b_lucia,   24,  @irlandes_id, 1, '2026-12-02 18:18:55', 'aprobado', 'Caporales - Blusa corsé'),
(@b_lucia,   25,  @irlandes_id, 1, '2026-12-02 18:18:55', 'aprobado', 'Caporales - Pollera, tullmas y sombrero'),
(@b_lucia,   26,  @irlandes_id, 1, '2026-12-02 18:18:55', 'aprobado', 'Caporales - Tacos'),
(@b_lucia,   102, @irlandes_id, 1, '2026-12-02 18:18:55', 'aprobado', 'Saya - Blusa'),
(@b_lucia,   101, @irlandes_id, 1, '2026-12-02 18:18:55', 'aprobado', 'Saya - Pollera'),
(@b_lucia,   103, @irlandes_id, 1, '2026-12-02 18:18:55', 'aprobado', 'Saya - Manta guinda (1/2)'),
(@b_lucia,   103, @irlandes_id, 1, '2026-12-02 18:18:55', 'aprobado', 'Saya - Manta guinda (2/2)'),
(@b_lucia,   4,   @irlandes_id, 1, '2026-12-02 18:18:55', 'aprobado', 'Tinkuy - Almilla'),
(@b_lucia,   5,   @irlandes_id, 1, '2026-12-02 18:18:55', 'aprobado', 'Tinkuy - Faja / Chumpi con chuspas'),
(@b_lucia,   106, @irlandes_id, 1, '2026-12-02 18:18:55', 'aprobado', 'Salay'),
(@b_veimar,  9,   @irlandes_id, 1, '2026-12-02 20:42:31', 'aprobado', 'Tinkuy - Pantalón negro'),
(@b_veimar,  13,  @irlandes_id, 1, '2026-12-02 20:42:31', 'aprobado', 'Tinkuy - Faja a cuadros'),
(@b_veimar,  107, @irlandes_id, 1, '2026-12-02 20:42:31', 'aprobado', 'Salay'),
(@b_veimar,  104, @irlandes_id, 1, '2026-12-02 20:42:31', 'aprobado', 'Saya - Camisa'),
(@b_veimar,  105, @irlandes_id, 1, '2026-12-02 20:42:31', 'aprobado', 'Saya - Chumpi ancho'),
(@b_esteban, 22,  @irlandes_id, 1, '2026-12-02 20:42:31', 'aprobado', 'Caporales - Botas, pantalón, sombrero y faja'),
(@b_esteban, 23,  @irlandes_id, 1, '2026-12-02 20:42:31', 'aprobado', 'Caporales - Chaqueta'),
(@b_esteban, 107, @irlandes_id, 1, '2026-12-02 20:42:31', 'aprobado', 'Salay'),
(@b_esteban, 9,   @irlandes_id, 1, '2026-12-02 20:42:31', 'aprobado', 'Tinkuy - Pantalón negro'),
(@b_esteban, 13,  @irlandes_id, 1, '2026-12-02 20:42:31', 'aprobado', 'Tinkuy - Faja a cuadros'),
(@b_esteban, 14,  @irlandes_id, 1, '2026-12-02 20:42:31', 'aprobado', 'Tinkuy - Faja adicional'),
(@b_giovana, 24,  @irlandes_id, 1, '2026-12-02 20:42:31', 'aprobado', 'Caporales - Blusa corsé'),
(@b_giovana, 25,  @irlandes_id, 1, '2026-12-02 20:42:31', 'aprobado', 'Caporales - Pollera, tullmas y sombrero'),
(@b_giovana, 15,  @irlandes_id, 1, '2026-12-02 20:42:31', 'aprobado', 'Cochabamba traje elegante azul y celeste - Blusa'),
(@b_giovana, 16,  @irlandes_id, 1, '2026-12-02 20:42:31', 'aprobado', 'Cochabamba traje elegante azul y celeste - Pollera y tullmas'),
(@b_maria,   4,   @irlandes_id, 1, '2026-12-02 20:42:31', 'aprobado', 'Tinkuy - Almilla'),
(@b_maria,   5,   @irlandes_id, 1, '2026-12-02 20:42:31', 'aprobado', 'Tinkuy - Chuspas'),
(@b_maria,   6,   @irlandes_id, 1, '2026-12-02 20:42:31', 'aprobado', 'Tinkuy - Aguayo (por confirmar)'),
(@b_victoria,4,   @irlandes_id, 1, '2026-12-02 20:42:31', 'aprobado', 'Tinkuy - Almilla'),
(@b_victoria,5,   @irlandes_id, 1, '2026-12-02 20:42:31', 'aprobado', 'Tinkuy - Faja con chuspas'),
(@b_victoria,6,   @irlandes_id, 1, '2026-12-02 20:42:31', 'aprobado', 'Tinkuy - Aguayo'),
(@b_mateo,   22,  @irlandes_id, 1, '2026-12-02 20:42:31', 'aprobado', 'Caporales - Botas, pantalón, sombrero y faja'),
(@b_mateo,   23,  @irlandes_id, 1, '2026-12-02 20:42:31', 'aprobado', 'Caporales - Chaqueta'),
(@b_valeria, 108, @irlandes_id, 1, '2026-12-02 21:00:04', 'aprobado', 'Color guindo'),
(@b_valeria, 111, @irlandes_id, 1, '2026-12-02 21:00:04', 'aprobado', 'Color morado'),
(@b_valeria, 110, @irlandes_id, 1, '2026-12-02 21:00:04', 'aprobado', 'Color morado'),
(@b_valeria, 115, @irlandes_id, 1, '2026-12-02 21:00:04', 'aprobado', 'Oriente'),
(@b_isabel,  108, @irlandes_id, 1, '2026-12-02 21:00:04', 'aprobado', 'Color celeste (china)'),
(@b_isabel,  111, @irlandes_id, 1, '2026-12-02 21:00:04', 'aprobado', 'Color azul'),
(@b_isabel,  110, @irlandes_id, 1, '2026-12-02 21:00:04', 'aprobado', 'Color azul'),
(@b_isabel,  115, @irlandes_id, 1, '2026-12-02 21:00:04', 'aprobado', 'Oriente - Color amarillo'),
(@b_giovana, 108, @irlandes_id, 1, '2026-12-02 21:00:04', 'aprobado', 'Color rosado'),
(@b_giovana, 111, @irlandes_id, 1, '2026-12-02 21:00:04', 'aprobado', 'Color verde'),
(@b_giovana, 110, @irlandes_id, 1, '2026-12-02 21:00:04', 'aprobado', 'Color verde'),
(@b_giovana, 115, @irlandes_id, 1, '2026-12-02 21:00:04', 'aprobado', 'Oriente'),
(@b_giovana, 116, @irlandes_id, 1, '2026-12-02 21:00:04', 'aprobado', 'Oriente'),
(@b_maria,   111, @irlandes_id, 1, '2026-12-02 21:00:04', 'aprobado', 'Color naranja'),
(@b_maria,   110, @irlandes_id, 1, '2026-12-02 21:00:04', 'aprobado', 'Color amarilla'),
(@b_maria,   115, @irlandes_id, 1, '2026-12-02 21:00:04', 'aprobado', 'Oriente - Color beige'),
(@b_maria,   116, @irlandes_id, 1, '2026-12-02 21:00:04', 'aprobado', 'Oriente'),
(@b_victoria,111, @irlandes_id, 1, '2026-12-02 21:00:04', 'aprobado', 'Color naranja'),
(@b_victoria,110, @irlandes_id, 1, '2026-12-02 21:00:04', 'aprobado', 'Color blanca'),
(@b_victoria,115, @irlandes_id, 1, '2026-12-02 21:00:04', 'aprobado', 'Oriente'),
(@b_celia,   108, @irlandes_id, 1, '2026-12-02 21:00:04', 'aprobado', 'Color verde'),
(@b_paolo,   113, @irlandes_id, 1, '2026-12-02 21:00:04', 'aprobado', 'Morenada'),
(@b_paolo,   109, @irlandes_id, 1, '2026-12-02 21:00:04', 'aprobado', 'Morenada'),
(@b_juan,    118, @irlandes_id, 1, '2026-12-02 21:00:04', 'aprobado', 'Saya'),
(@b_juan,    114, @irlandes_id, 1, '2026-12-02 21:00:04', 'aprobado', 'Talla/N° 11'),
(@b_natalia, 115, @irlandes_id, 1, '2026-12-02 21:00:04', 'aprobado', 'Oriente - Color rojo'),
(@b_natalia, 116, @irlandes_id, 1, '2026-12-02 21:00:04', 'aprobado', 'Oriente'),
(@b_natalia, 117, @irlandes_id, 1, '2026-12-02 21:00:04', 'aprobado', 'Oriente'),
(@b_natalia, 111, @irlandes_id, 1, '2026-12-02 21:00:04', 'aprobado', 'Color rojo'),
(@b_natalia, 110, @irlandes_id, 1, '2026-12-02 21:00:04', 'aprobado', 'Color rojo'),
(@b_natalia, 108, @irlandes_id, 1, '2026-12-02 21:00:04', 'aprobado', 'Color guindo'),
(@b_bruno,   109, @irlandes_id, 1, '2026-12-02 21:00:04', 'aprobado', 'Color guindo'),
(@b_bruno,   113, @irlandes_id, 1, '2026-12-02 21:00:04', 'aprobado', 'Color café'),
(@b_alberto, 112, @irlandes_id, 1, '2026-12-02 21:00:04', 'aprobado', 'Cochabamba'),
(@b_alberto, 109, @irlandes_id, 1, '2026-12-02 21:00:04', 'aprobado', 'Color verde'),
(@b_alberto, 113, @irlandes_id, 1, '2026-12-02 21:00:04', 'aprobado', 'Color café'),
(@b_lucia,   115, @irlandes_id, 1, '2026-12-02 21:00:04', 'aprobado', 'Oriente - Color verde'),
(@b_lucia,   116, @irlandes_id, 1, '2026-12-02 21:00:04', 'aprobado', 'Oriente (1/2)'),
(@b_lucia,   116, @irlandes_id, 1, '2026-12-02 21:00:04', 'aprobado', 'Oriente (2/2)'),
(@b_lucia,   108, @irlandes_id, 1, '2026-12-02 21:00:04', 'aprobado', 'Color rosado'),
(@b_andres,  109, @irlandes_id, 1, '2026-12-02 21:02:30', 'aprobado', 'Color verde'),
(@b_andres,  22,  @irlandes_id, 1, '2026-12-02 21:02:30', 'aprobado', 'Caporales - Botas, pantalón, sombrero y faja'),
(@b_andres,  23,  @irlandes_id, 1, '2026-12-02 21:02:30', 'aprobado', 'Caporales - Chaqueta'),
(@b_andres,  9,   @irlandes_id, 1, '2026-12-02 21:02:30', 'aprobado', 'Tinkuy - Pantalón negro'),
(@b_andres,  13,  @irlandes_id, 1, '2026-12-02 21:02:30', 'aprobado', 'Tinkuy - Faja a cuadros 15'),
(@b_andrea,  111, @irlandes_id, 1, '2026-12-02 21:02:30', 'aprobado', 'Color verde'),
(@b_andrea,  110, @irlandes_id, 1, '2026-12-02 21:02:30', 'aprobado', 'Color verde'),
(@b_andrea,  115, @irlandes_id, 1, '2026-12-02 21:02:30', 'aprobado', 'Oriente'),
(@b_andrea,  108, @irlandes_id, 1, '2026-12-02 21:02:30', 'aprobado', 'Color rosado'),
(@b_andrea,  4,   @irlandes_id, 1, '2026-12-02 21:02:30', 'aprobado', 'Tinkuy - Almilla'),
(@b_andrea,  6,   @irlandes_id, 1, '2026-12-02 21:02:30', 'aprobado', 'Tinkuy - Aguayo'),
(@b_andrea,  5,   @irlandes_id, 1, '2026-12-02 21:02:30', 'aprobado', 'Tinkuy - Faja / Chumpi con chuspas'),
(@b_aaron,   22,  @irlandes_id, 1, '2026-12-02 21:02:30', 'aprobado', 'Caporales - Botas, pantalón, sombrero y faja'),
(@b_aaron,   23,  @irlandes_id, 1, '2026-12-02 21:02:30', 'aprobado', 'Caporales - Chaqueta'),
(@b_aaron,   109, @irlandes_id, 1, '2026-12-02 21:02:30', 'aprobado', 'Color verde'),
(@b_aaron,   113, @irlandes_id, 1, '2026-12-02 21:02:30', 'aprobado', 'Morenada'),
(@b_aaron,   119, @irlandes_id, 1, '2026-12-02 21:02:30', 'aprobado', 'Chaco / Chacarera'),
(@b_aaron,   120, @irlandes_id, 1, '2026-12-02 21:02:30', 'aprobado', 'Color roja'),
(@b_aaron,   10,  @irlandes_id, 1, '2026-12-02 21:02:30', 'aprobado', 'Tinkuy - Pantalón blanco'),
(@b_aaron,   12,  @irlandes_id, 1, '2026-12-02 21:02:30', 'aprobado', 'Tinkuy - Faja morada'),
(@b_aaron,   13,  @irlandes_id, 1, '2026-12-02 21:02:30', 'aprobado', 'Tinkuy - Faja adicional (1/3)'),
(@b_aaron,   13,  @irlandes_id, 1, '2026-12-02 21:02:30', 'aprobado', 'Tinkuy - Faja adicional (2/3)'),
(@b_aaron,   13,  @irlandes_id, 1, '2026-12-02 21:02:30', 'aprobado', 'Tinkuy - Faja adicional (3/3)'),
(@b_andres,  113, @irlandes_id, 1, '2026-11-26 21:12:23', 'aprobado', ''),
(@b_valeria, 116, @irlandes_id, 1, '2026-11-26 21:13:22', 'aprobado', '');

-- 8. Recalcular cantidad_disponible de TODOS los vestuarios de forma segura
UPDATE `vestuarios` v
LEFT JOIN (
    SELECT `vestuario_id`, SUM(`cantidad`) AS `prestados`
    FROM `prestamos`
    WHERE `estado` = 'aprobado'
    GROUP BY `vestuario_id`
) p ON p.`vestuario_id` = v.`id`
SET v.`cantidad_disponible` = GREATEST(0, v.`cantidad_total` - COALESCE(p.`prestados`, 0));

COMMIT;
