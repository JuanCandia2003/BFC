-- ============================================================================
-- Ballet Folclórico de Cochabamba (BFC v2.0) - Datos Iniciales & Teatro Achá
-- Compatible con MySQL 8.0 (UTF-8 / utf8mb4_unicode_ci)
-- ============================================================================

SET NAMES utf8mb4;
SET time_zone = '-04:00';
SET FOREIGN_KEY_CHECKS = 0;

USE `BFC`;

-- ----------------------------------------------------------------------------
-- 1. ADMINISTRADOR
-- ----------------------------------------------------------------------------
INSERT IGNORE INTO `admin` (`id`, `usuario`, `password`, `nombre`, `activo`, `creado_en`) VALUES
(1, 'admin', '$2y$10$Mf.iz2XqBHdCdT3GMg1jD.XM8uNS.1DnwznJoNbJnIGlqA.f4NET.', 'Administrador Principal', 1, '2026-02-10 19:50:22');

-- ----------------------------------------------------------------------------
-- 2. BAILARINES (migrados desde mysql/BFC.sql)
-- ----------------------------------------------------------------------------
INSERT IGNORE INTO `bailarines` (`id`, `nombre`, `email`, `telefono`, `genero`, `password`, `activo`, `creado_en`) VALUES
(4,  'Juan Candia',          'jdcm3002@gmail.com',               '12872549', 'M', '$2y$10$bHcwiAP4LMM0V/ureyvF1ORxE2t4hCkELA331TjcUGSL136U9lDVq', 1, '2026-02-10 20:24:50'),
(5,  'Lucia Salas',          'luciasalascostas@gmail.com',       '72706455', 'F', '$2y$10$MzJiBa/9ANwmTvCM5j8gZuLFOquncRVhq7GLH3eZUoTLI9nXgTOve', 1, '2026-02-19 20:44:06'),
(6,  'Paolo Jimenez',        'pajimenez.a@gmail.com',            '',         'M', '$2y$10$S25EH.jGXQ2NhTtUeb2XhuediEL/0kqWdcZzXcYl/3p0EXA2zIOkO', 1, '2026-02-19 23:16:00'),
(7,  'Isabela Delgadillo',   'idelgadillogaldo@gmail.com',       '',         'F', '$2y$10$LYhwnqMOMkb/58GpBFX.uuF.oqPHkecRoehK5MAm7jO5l7SNIyzCS', 1, '2026-02-19 23:16:37'),
(8,  'Salvador Antequera',   'salvadorantequeracanedo@gmail.com','',         'M', '$2y$10$x6z7PVbCodGnEXaCZZDyi.TS1O0CtiacocuE8W0gXXeIgjRHkwmCm', 1, '2026-02-19 23:17:06'),
(9,  'Valeria Cirbian',      'valeriacirbian@gmail.com',         '',         'F', '$2y$10$GsXUJ4fX6jxy3AIon8wuYeniR86om1N0zrlkBg1DC3buB7UrYqEe.', 1, '2026-02-19 23:17:35'),
(10, 'Isabel Torrez',        'isabeltorrez0507@gmail.com',       '',         'F', '$2y$10$1EnIdeiApZVq1vtm47xcPu7YAq3Zvxq6sN9XWHnkDPZ2V0raSe69e', 1, '2026-02-19 23:18:01'),
(11, 'Esteban Torrez',       'estebantorrez2020@gmail.com',      '',         'M', '$2y$10$TBbPmL7pcZMvvfjdqVaaj.kNKMxDGuVtAFSznqT5u9FmkYoOpfdKi', 1, '2026-02-19 23:18:27'),
(12, 'Natalia Becerra',      'natybecerra28@gmail.com',          '',         'F', '$2y$10$8GYzLZhtBD1LpNuHlvSNJ.lznmGF8dCR9pxzlU3y7Wc58FM1Z9DJW', 1, '2026-02-19 23:18:56'),
(13, 'Camila Nogales',       'camilanogalesquiroz@gmail.com',    '',         'F', '$2y$10$3nnYFJ284HCZy9IG2vHcUORtnpk/qRTP84GIqki1d2gw6n3SmGzGO', 1, '2026-02-19 23:58:29'),
(14, 'Celia Luna',           'celialuna137@gmail.com',           '',         'F', '$2y$10$pAZAxU6f5H01cLZbwDM6duYVMdLB7unUprxy1mesWjIj3L4rBJOl2', 1, '2026-02-20 00:01:09'),
(15, 'Melani Chiquie',       'chiquiemelaniep21@gmail.com',      '',         'F', '$2y$10$YKxY4QPMvCH9QzlbJyxLpuuk/DQCul3MkwTrYW95NpdOzBVAK10Qi', 1, '2026-02-20 01:18:07'),
(16, 'Alejandra Gutierres',  'ale05325@gmail.com',               '',         'F', '$2y$10$9Imc1rqki957NuTvbs/qCuNpXJu7De9y8eJ32l8G8E6sryIuMpYgu', 1, '2026-02-20 01:18:43'),
(17, 'Jessica Guerrero',     'guerrerojessica268@gmail.com',     '',         'F', '$2y$10$lLDK9VGKRKRUwRLxdVE/yu5IqdIBHaJk8fepLqMOqJGFulwT5wydW', 1, '2026-02-20 01:19:06'),
(19, 'Veimar Torrez',        'veimartorrez@hotmail.com',         '71706039', 'M', '$2y$10$ZY2b6nZc.8FO0oYrRYvlgOshufp0ZbtQG7TCy1EgiJF.VFAV/p4ZW', 1, '2026-03-06 01:57:02');

-- ----------------------------------------------------------------------------
-- 3. VESTUARIOS (normalizados: encoding corregido, talla/color separados, tipo)
-- ----------------------------------------------------------------------------
INSERT IGNORE INTO `vestuarios` (`id`, `nombre`, `tipo`, `genero`, `talla`, `color`, `descripcion`, `cantidad_total`, `cantidad_disponible`, `imagen`, `activo`, `creado_en`) VALUES
(4,  'Almillas',                              'prenda',    'Mujer',  'Única', '',         '',                                    11, 11, NULL, 1, '2026-02-19 20:47:15'),
(5,  'Chumpis con chuspas',                   'accesorio', 'Mujer',  'Única', '',         '',                                    10, 10, NULL, 1, '2026-02-19 20:47:49'),
(6,  'Aguayo',                                'accesorio', 'Unisex', 'Única', '',         '',                                    15, 15, NULL, 1, '2026-02-19 20:48:20'),
(7,  'Sombrero de oveja',                     'accesorio', 'Unisex', 'Única', '',         '',                                    20, 20, NULL, 1, '2026-02-19 20:48:49'),
(8,  'Lluchus (chulo grueso)',                'accesorio', 'Hombre', 'Única', '',         '',                                    6,  6,  NULL, 1, '2026-02-19 20:51:09'),
(9,  'Pantalón de bayeta',                    'prenda',    'Hombre', 'Única', 'Negro',    '',                                    4,  4,  NULL, 1, '2026-02-19 20:52:22'),
(10, 'Pantalón de bayeta',                    'prenda',    'Hombre', 'Única', 'Blanco',   '',                                    4,  4,  NULL, 1, '2026-02-19 20:52:42'),
(11, 'Camisa de tocuyo',                      'prenda',    'Hombre', 'Única', '',         '',                                    3,  3,  NULL, 1, '2026-02-19 20:53:49'),
(12, 'Faja Tinku',                            'accesorio', 'Hombre', 'Única', 'Morado',   '',                                    4,  4,  NULL, 1, '2026-02-19 20:54:34'),
(13, 'Faja Tinku',                            'accesorio', 'Hombre', 'Única', 'A cuadros','',                                   4,  4,  NULL, 1, '2026-02-19 20:55:17'),
(14, 'Chalinas Tinku',                        'accesorio', 'Unisex', '',      '',         '',                                    18, 18, NULL, 1, '2026-02-19 20:56:05'),
(15, 'Blusa de encaje Cochabamba',            'prenda',    'Mujer',  'Única', '',         '',                                    6,  6,  NULL, 1, '2026-02-19 20:57:11'),
(16, 'Pollera elegante Cochabamba y tullmas', 'prenda',    'Mujer',  'Única', '',         '',                                    6,  6,  NULL, 1, '2026-02-19 20:57:49'),
(17, 'Mantas de encaje',                      'accesorio', 'Mujer',  'Única', '',         '',                                    2,  2,  NULL, 1, '2026-02-19 20:58:33'),
(18, 'Manta',                                 'accesorio', 'Mujer',  'Única', 'Blanca',   '',                                    2,  2,  NULL, 1, '2026-02-19 20:58:53'),
(19, 'Manta',                                 'accesorio', 'Mujer',  'Única', 'Guinda',   '',                                    2,  2,  NULL, 1, '2026-02-19 20:59:08'),
(20, 'Manta',                                 'accesorio', 'Mujer',  'Única', 'Ploma',    '',                                    2,  2,  NULL, 1, '2026-02-19 20:59:22'),
(21, 'Camisa de tocuyo',                      'prenda',    'Mujer',  '',      '',         '',                                    5,  5,  NULL, 1, '2026-02-19 21:07:38'),
(22, 'Caporales botas, pantalón, sombrero y faja', 'prenda','Hombre','Única', '',         'Conjunto masculino con botas y accesorios', 10, 10, NULL, 1, '2026-02-19 21:18:55'),
(23, 'Caporales chaqueta',                    'prenda',    'Hombre', 'Única', '',         '',                                    10, 10, NULL, 1, '2026-02-19 21:20:58'),
(24, 'Caporales blusa corsé',                 'prenda',    'Mujer',  '',      '',         '',                                    10, 10, NULL, 1, '2026-02-19 21:22:04'),
(25, 'Caporales pollera, tullmas y sombrero', 'prenda',    'Mujer',  '10',    '',         '',                                    10, 10, NULL, 1, '2026-02-19 21:23:08'),
(26, 'Caporal tacos',                         'calzado',   'Mujer',  '',      '',         '',                                    10, 10, NULL, 1, '2026-02-19 21:23:32'),
(27, 'Pantalones Oriente',                    'prenda',    'Hombre', '',      'Blanco',   '',                                    2,  2,  NULL, 1, '2026-02-19 21:25:35'),
(28, 'Pujllay acsu',                          'prenda',    'Mujer',  '',      '',         '',                                    6,  6,  NULL, 1, '2026-03-05 23:59:54'),
(29, 'Pujllay almilla',                       'prenda',    'Mujer',  '',      '',         '',                                    6,  6,  NULL, 1, '2026-03-06 00:00:10'),
(30, 'Pujllay sombrero',                      'accesorio', 'Mujer',  '',      '',         '',                                    6,  6,  NULL, 1, '2026-03-06 00:00:24'),
(31, 'Pujllay cintas con monedas',            'accesorio', 'Mujer',  '',      '',         '',                                    6,  6,  NULL, 1, '2026-03-06 00:00:46'),
(32, 'Pujllay topos',                         'accesorio', 'Mujer',  '',      '',         '',                                    6,  6,  NULL, 1, '2026-03-06 00:01:03'),
(33, 'Pujllay saco',                          'prenda',    'Hombre', '',      '',         '',                                    6,  6,  NULL, 1, '2026-03-06 00:01:28'),
(34, 'Pujllay pantalón negro',                'prenda',    'Hombre', '',      'Negro',    '',                                    6,  6,  NULL, 1, '2026-03-06 01:32:13'),
(35, 'Pujllay poncho',                        'prenda',    'Hombre', '',      '',         '',                                    6,  6,  NULL, 1, '2026-03-06 01:32:37'),
(36, 'Pañoleta fucsia',                       'accesorio', 'Hombre', '',      'Fucsia',   '',                                    10, 10, NULL, 1, '2026-03-06 01:38:03'),
(37, 'Pañoleta amarilla',                     'accesorio', 'Hombre', '',      'Amarilla', '',                                    12, 12, NULL, 1, '2026-03-06 01:38:20'),
(38, 'Pujllay flores montera',                'accesorio', 'Hombre', '',      '',         '',                                    6,  6,  NULL, 1, '2026-03-06 01:38:47'),
(39, 'Cofia',                                 'accesorio', 'Hombre', '',      '',         '',                                    6,  6,  NULL, 1, '2026-03-06 01:39:08'),
(40, 'Pollera chuquisaqueña',                 'prenda',    'Mujer',  '',      '',         '',                                    6,  6,  NULL, 1, '2026-03-06 01:39:58'),
(41, 'Blusa chuquisaqueña',                   'prenda',    'Mujer',  '',      '',         '',                                    6,  6,  NULL, 1, '2026-03-06 01:40:09'),
(42, 'Leva',                                  'prenda',    'Hombre', '',      'Negra',    '',                                    6,  6,  NULL, 1, '2026-03-06 01:40:39'),
(43, 'Traje cantarina',                       'prenda',    'Mujer',  '',      '',         '3 fustes, 1 pollera, 1 blusa',        4,  4,  NULL, 1, '2026-03-06 01:41:32');

-- ----------------------------------------------------------------------------
-- 4. ESCENARIO: TEATRO JOSÉ MARÍA ACHÁ (420 butacas numeradas)
-- ----------------------------------------------------------------------------
INSERT IGNORE INTO `escenarios` (`id`, `nombre`, `direccion`, `ciudad`, `modo`, `capacidad_total`, `activo`) VALUES
(1, 'Teatro José María Achá', 'Calle España entre Heroínas y Colombia', 'Cochabamba', 'numerado', 420, 1);

INSERT IGNORE INTO `escenario_sectores` (`id`, `escenario_id`, `codigo`, `nombre`, `nivel`, `precio_base`, `color_hex`, `orden`) VALUES
(1, 1, 'PB',  'Platea Baja',              'baja',  80.00, '#9B1C2E', 1),
(2, 1, 'PO',  'Palco Oficial',            'palco', 120.00,'#C99A2E', 2),
(3, 1, 'PLI', 'Palcos Laterales Izq.',    'palco', 100.00,'#7C2D12', 3),
(4, 1, 'PLD', 'Palcos Laterales Der.',    'palco', 100.00,'#7C2D12', 4),
(5, 1, 'GA',  'Platea Alta / Galería',    'alta',  50.00, '#1E3A5F', 5);

-- 4.1 Platea Baja: 220 butacas (filas A-L: 4 izq + 9 centro + 4 der = 17 c/u = 204; fila M: 4+8+4 = 16)
INSERT IGNORE INTO `escenario_butacas` (`escenario_id`, `sector_id`, `codigo`, `fila`, `numero`, `bloque`, `pos_x`, `pos_y`, `activa`)
WITH RECURSIVE
  rows_pb AS (
    SELECT 1 AS r, 'A' AS fila, 17 AS total_seats UNION ALL
    SELECT 2, 'B', 17 UNION ALL
    SELECT 3, 'C', 17 UNION ALL
    SELECT 4, 'D', 17 UNION ALL
    SELECT 5, 'E', 17 UNION ALL
    SELECT 6, 'F', 17 UNION ALL
    SELECT 7, 'G', 17 UNION ALL
    SELECT 8, 'H', 17 UNION ALL
    SELECT 9, 'I', 17 UNION ALL
    SELECT 10,'J', 17 UNION ALL
    SELECT 11,'K', 17 UNION ALL
    SELECT 12,'L', 17 UNION ALL
    SELECT 13,'M', 16
  ),
  nums AS (
    SELECT 1 AS n
    UNION ALL
    SELECT n + 1 FROM nums WHERE n < 20
  )
SELECT
  1 AS escenario_id,
  1 AS sector_id,
  CONCAT('PB-', rows_pb.fila, '-', LPAD(nums.n, 2, '0')) AS codigo,
  rows_pb.fila,
  nums.n AS numero,
  CASE
    WHEN nums.n <= 4 THEN 'izq'
    WHEN nums.n > rows_pb.total_seats - 4 THEN 'der'
    ELSE 'centro'
  END AS bloque,
  CASE
    WHEN nums.n <= 4 THEN nums.n * 28
    WHEN nums.n <= rows_pb.total_seats - 4 THEN (nums.n * 28) + 28
    ELSE (nums.n * 28) + 56
  END AS pos_x,
  rows_pb.r * 30 AS pos_y,
  1 AS activa
FROM rows_pb
JOIN nums ON nums.n <= rows_pb.total_seats
ORDER BY rows_pb.r, nums.n;

-- 4.2 Palco Oficial: 16 butacas (filas PO1, PO2 x 8)
INSERT IGNORE INTO `escenario_butacas` (`escenario_id`, `sector_id`, `codigo`, `fila`, `numero`, `bloque`, `pos_x`, `pos_y`, `activa`)
WITH RECURSIVE
  rows_po AS (
    SELECT 1 AS r, 'PO1' AS fila UNION ALL
    SELECT 2, 'PO2'
  ),
  nums AS (
    SELECT 1 AS n
    UNION ALL
    SELECT n + 1 FROM nums WHERE n < 8
  )
SELECT
  1, 2,
  CONCAT('PO-', rows_po.fila, '-', LPAD(nums.n, 2, '0')),
  rows_po.fila,
  nums.n,
  'palco',
  168 + (nums.n * 30),
  440 + (rows_po.r * 30),
  1
FROM rows_po
CROSS JOIN nums
ORDER BY rows_po.r, nums.n;

-- 4.3 Palcos Laterales Izquierdos: 32 butacas (PLI1-PLI4 x 8)
INSERT IGNORE INTO `escenario_butacas` (`escenario_id`, `sector_id`, `codigo`, `fila`, `numero`, `bloque`, `pos_x`, `pos_y`, `activa`)
WITH RECURSIVE
  rows_pli AS (
    SELECT 1 AS r, 'PLI1' AS fila UNION ALL
    SELECT 2, 'PLI2' UNION ALL
    SELECT 3, 'PLI3' UNION ALL
    SELECT 4, 'PLI4'
  ),
  nums AS (
    SELECT 1 AS n
    UNION ALL
    SELECT n + 1 FROM nums WHERE n < 8
  )
SELECT
  1, 3,
  CONCAT('PLI-', rows_pli.fila, '-', LPAD(nums.n, 2, '0')),
  rows_pli.fila,
  nums.n,
  'palco',
  10 + ((nums.n - 1) % 4) * 26,
  (rows_pli.r * 85) + (FLOOR((nums.n - 1) / 4) * 26),
  1
FROM rows_pli
CROSS JOIN nums
ORDER BY rows_pli.r, nums.n;

-- 4.4 Palcos Laterales Derechos: 32 butacas (PLD1-PLD4 x 8)
INSERT IGNORE INTO `escenario_butacas` (`escenario_id`, `sector_id`, `codigo`, `fila`, `numero`, `bloque`, `pos_x`, `pos_y`, `activa`)
WITH RECURSIVE
  rows_pld AS (
    SELECT 1 AS r, 'PLD1' AS fila UNION ALL
    SELECT 2, 'PLD2' UNION ALL
    SELECT 3, 'PLD3' UNION ALL
    SELECT 4, 'PLD4'
  ),
  nums AS (
    SELECT 1 AS n
    UNION ALL
    SELECT n + 1 FROM nums WHERE n < 8
  )
SELECT
  1, 4,
  CONCAT('PLD-', rows_pld.fila, '-', LPAD(nums.n, 2, '0')),
  rows_pld.fila,
  nums.n,
  'palco',
  570 + ((nums.n - 1) % 4) * 26,
  (rows_pld.r * 85) + (FLOOR((nums.n - 1) / 4) * 26),
  1
FROM rows_pld
CROSS JOIN nums
ORDER BY rows_pld.r, nums.n;

-- 4.5 Platea Alta / Galería: 120 butacas (filas GA-GF x 20: 5 izq + 10 centro + 5 der)
INSERT IGNORE INTO `escenario_butacas` (`escenario_id`, `sector_id`, `codigo`, `fila`, `numero`, `bloque`, `pos_x`, `pos_y`, `activa`)
WITH RECURSIVE
  rows_ga AS (
    SELECT 1 AS r, 'GA' AS fila UNION ALL
    SELECT 2, 'GB' UNION ALL
    SELECT 3, 'GC' UNION ALL
    SELECT 4, 'GD' UNION ALL
    SELECT 5, 'GE' UNION ALL
    SELECT 6, 'GF'
  ),
  nums AS (
    SELECT 1 AS n
    UNION ALL
    SELECT n + 1 FROM nums WHERE n < 20
  )
SELECT
  1, 5,
  CONCAT('GA-', rows_ga.fila, '-', LPAD(nums.n, 2, '0')),
  rows_ga.fila,
  nums.n,
  CASE
    WHEN nums.n <= 5 THEN 'izq'
    WHEN nums.n >= 16 THEN 'der'
    ELSE 'centro'
  END,
  CASE
    WHEN nums.n <= 5 THEN nums.n * 24
    WHEN nums.n <= 15 THEN (nums.n * 24) + 24
    ELSE (nums.n * 24) + 48
  END,
  540 + (rows_ga.r * 28),
  1
FROM rows_ga
CROSS JOIN nums
ORDER BY rows_ga.r, nums.n;

-- Actualizar capacidad real calculada
UPDATE `escenarios` e
SET e.capacidad_total = (SELECT COUNT(*) FROM `escenario_butacas` b WHERE b.escenario_id = e.id AND b.activa = 1)
WHERE e.id = 1;

-- ----------------------------------------------------------------------------
-- 5. DANZAS Y VINCULACIÓN CON VESTUARIOS
-- ----------------------------------------------------------------------------
INSERT IGNORE INTO `danzas` (`id`, `nombre`, `region`, `descripcion`, `activo`) VALUES
(1, 'Tinku',               'Potosí',      'Danza ceremonial guerrera del norte de Potosí.', 1),
(2, 'Pujllay',             'Chuquisaca',  'Danza festiva de la cultura Yampara en Tarabuco.', 1),
(3, 'Caporales',           'La Paz',      'Danza folclórica urbana de energía y ritmo vigoroso.', 1),
(4, 'Cueca Cochabambina',  'Cochabamba',  'Danza tradicional valluna con pañuelo y elegancia.', 1),
(5, 'Cueca Chuquisaqueña', 'Chuquisaca',  'Danza señorial capitalina de salón y tradición.', 1),
(6, 'Cantarina',           'Cochabamba',  'Estampa costumbrista tradicional del valle cochabambino.', 1);

-- Vincular vestuarios existentes a cada danza
INSERT IGNORE INTO `danza_vestuarios` (`danza_id`, `vestuario_id`, `genero`, `cantidad_por_bailarin`) VALUES
-- Tinku
(1, 4,  'Mujer',  1), -- Almillas
(1, 5,  'Mujer',  1), -- Chumpis con chuspas
(1, 6,  'Unisex', 1), -- Aguayo
(1, 7,  'Unisex', 1), -- Sombrero de oveja
(1, 8,  'Hombre', 1), -- Lluchus
(1, 9,  'Hombre', 1), -- Pantalón de bayeta negro
(1, 10, 'Hombre', 1), -- Pantalón de bayeta blanco
(1, 11, 'Hombre', 1), -- Camisa de tocuyo hombre
(1, 12, 'Hombre', 1), -- Faja Tinku morado
(1, 13, 'Hombre', 1), -- Faja Tinku a cuadros
(1, 14, 'Unisex', 1), -- Chalinas Tinku
(1, 21, 'Mujer',  1), -- Camisa de tocuyo mujer
-- Pujllay
(2, 28, 'Mujer',  1), -- Pujllay acsu
(2, 29, 'Mujer',  1), -- Pujllay almilla
(2, 30, 'Mujer',  1), -- Pujllay sombrero
(2, 31, 'Mujer',  1), -- Pujllay cintas con monedas
(2, 32, 'Mujer',  1), -- Pujllay topos
(2, 33, 'Hombre', 1), -- Pujllay saco
(2, 34, 'Hombre', 1), -- Pujllay pantalón negro
(2, 35, 'Hombre', 1), -- Pujllay poncho
(2, 36, 'Hombre', 1), -- Pañoleta fucsia
(2, 37, 'Hombre', 1), -- Pañoleta amarilla
(2, 38, 'Hombre', 1), -- Pujllay flores montera
(2, 39, 'Hombre', 1), -- Cofia
-- Caporales
(3, 22, 'Hombre', 1), -- Caporales botas, pantalón, sombrero y faja
(3, 23, 'Hombre', 1), -- Caporales chaqueta
(3, 24, 'Mujer',  1), -- Caporales blusa corsé
(3, 25, 'Mujer',  1), -- Caporales pollera, tullmas y sombrero
(3, 26, 'Mujer',  1), -- Caporal tacos
-- Cueca Cochabambina
(4, 15, 'Mujer',  1), -- Blusa de encaje Cochabamba
(4, 16, 'Mujer',  1), -- Pollera elegante Cochabamba y tullmas
(4, 17, 'Mujer',  1), -- Mantas de encaje
(4, 18, 'Mujer',  1), -- Manta blanca
(4, 19, 'Mujer',  1), -- Manta guinda
(4, 20, 'Mujer',  1), -- Manta ploma
-- Cueca Chuquisaqueña
(5, 40, 'Mujer',  1), -- Pollera chuquisaqueña
(5, 41, 'Mujer',  1), -- Blusa chuquisaqueña
(5, 42, 'Hombre', 1), -- Leva negra
-- Cantarina
(6, 43, 'Mujer',  1); -- Traje cantarina

-- ----------------------------------------------------------------------------
-- 6. FUNCIONES (migradas + gala próxima con taquilla activa en Teatro Achá)
-- ----------------------------------------------------------------------------
INSERT IGNORE INTO `funciones` (`id`, `nombre`, `fecha`, `lugar`, `descripcion`, `escenario_id`, `taquilla_activa`, `activo`, `creado_en`) VALUES
(3, 'Boda',         '2026-02-21 14:47:00', 'Salón de eventos La Terraza', '', NULL, 0, 1, '2026-02-18 18:47:28'),
(4, 'Prueba',       '2026-02-20 23:53:00', 'Mi casita', 'Este evento es de prueba', NULL, 0, 1, '2026-02-18 23:49:48'),
(5, 'Majito',       '2026-03-11 19:30:00', 'Teatro José María Achá', '', 1, 0, 1, '2026-03-06 01:43:43'),
(6, 'Danza Panamá', '2026-04-15 00:00:00', 'Panamá', 'Solo Alejandra y Paolo', NULL, 0, 1, '2026-03-06 01:53:05'),
(7, 'Gala Folclórica Aniversario BFC', DATE_ADD(CURDATE(), INTERVAL 30 DAY) + INTERVAL 19 HOUR + INTERVAL 30 MINUTE, 'Teatro José María Achá', 'Presentación de gala con el repertorio nacional del Ballet Folclórico de Cochabamba.', 1, 1, 1, NOW());

-- Precios por sector para la Gala en Teatro Achá (función id 7)
INSERT IGNORE INTO `funcion_precios_sector` (`funcion_id`, `sector_id`, `precio`) VALUES
(7, 1, 80.00),  -- Platea Baja
(7, 2, 120.00), -- Palco Oficial
(7, 3, 100.00), -- Palcos Laterales Izq.
(7, 4, 100.00), -- Palcos Laterales Der.
(7, 5, 50.00);  -- Platea Alta / Galería

-- ----------------------------------------------------------------------------
-- 7. PRÉSTAMOS (migrados desde mysql/BFC.sql)
-- ----------------------------------------------------------------------------
INSERT IGNORE INTO `prestamos` (`id`, `lote_id`, `bailarin_id`, `vestuario_id`, `funcion_id`, `cantidad`, `fecha_solicitud`, `fecha_devolucion`, `estado`, `observaciones`) VALUES
(6,  NULL, 5,  4,  3, 1, '2026-02-19 21:33:09', NULL,                  'aprobado',  '4'),
(7,  NULL, 5,  15, 3, 1, '2026-02-19 21:33:52', NULL,                  'aprobado',  'Celeste'),
(8,  NULL, 5,  16, 3, 1, '2026-02-19 21:34:01', NULL,                  'aprobado',  'Tumbo'),
(9,  NULL, 4,  12, 3, 1, '2026-02-19 21:36:14', NULL,                  'aprobado',  ''),
(10, NULL, 4,  14, 3, 1, '2026-02-19 21:36:44', NULL,                  'aprobado',  ''),
(11, NULL, 4,  14, 3, 1, '2026-02-19 21:36:49', NULL,                  'aprobado',  ''),
(12, NULL, 4,  14, 3, 1, '2026-02-19 21:36:52', NULL,                  'aprobado',  ''),
(13, NULL, 4,  14, 3, 1, '2026-02-19 21:36:56', NULL,                  'aprobado',  ''),
(14, NULL, 4,  8,  3, 1, '2026-02-19 21:37:09', NULL,                  'aprobado',  ''),
(15, NULL, 4,  8,  3, 1, '2026-02-19 21:37:32', '2026-02-19 17:38:19', 'devuelto',  ''),
(16, NULL, 4,  8,  3, 1, '2026-02-19 21:38:29', '2026-02-19 21:21:33', 'devuelto',  ''),
(17, NULL, 4,  8,  3, 1, '2026-02-19 21:38:47', NULL,                  'aprobado',  ''),
(18, NULL, 11, 9,  3, 1, '2026-02-20 01:18:20', NULL,                  'aprobado',  ''),
(19, NULL, 13, 4,  3, 1, '2026-02-20 01:18:31', NULL,                  'aprobado',  'Sin número CN'),
(20, NULL, 11, 14, 3, 1, '2026-02-20 01:18:36', NULL,                  'aprobado',  ''),
(21, NULL, 12, 15, 3, 1, '2026-02-20 01:19:08', NULL,                  'aprobado',  'Crema'),
(22, NULL, 12, 16, 3, 1, '2026-02-20 01:19:14', NULL,                  'aprobado',  ''),
(23, NULL, 12, 4,  3, 1, '2026-02-20 01:19:25', '2026-03-06 01:56:10', 'devuelto',  ''),
(24, NULL, 9,  4,  3, 1, '2026-02-20 01:19:37', NULL,                  'aprobado',  ''),
(25, NULL, 9,  4,  3, 1, '2026-02-20 01:19:55', '2026-02-19 21:20:36', 'devuelto',  ''),
(26, NULL, 14, 16, 3, 1, '2026-02-20 01:19:55', NULL,                  'aprobado',  ''),
(27, NULL, 11, 14, 3, 1, '2026-02-20 01:20:23', NULL,                  'aprobado',  ''),
(28, NULL, 9,  5,  3, 1, '2026-02-20 01:20:24', NULL,                  'pendiente', ''),
(29, NULL, 11, 14, 3, 1, '2026-02-20 01:20:30', NULL,                  'aprobado',  ''),
(30, NULL, 9,  15, 3, 1, '2026-02-20 01:20:47', NULL,                  'aprobado',  ''),
(31, NULL, 6,  8,  4, 1, '2026-02-20 01:20:51', NULL,                  'aprobado',  '15'),
(32, NULL, 6,  10, 3, 1, '2026-02-20 01:21:03', NULL,                  'aprobado',  '15'),
(33, NULL, 9,  16, 3, 1, '2026-02-20 01:21:03', NULL,                  'aprobado',  ''),
(34, NULL, 16, 4,  3, 1, '2026-02-20 01:21:07', NULL,                  'aprobado',  ''),
(35, NULL, 6,  12, 3, 1, '2026-02-20 01:21:19', NULL,                  'aprobado',  '15'),
(36, NULL, 16, 6,  3, 1, '2026-02-20 01:21:26', NULL,                  'aprobado',  ''),
(37, NULL, 6,  14, 3, 1, '2026-02-20 01:21:30', NULL,                  'aprobado',  ''),
(38, NULL, 14, 15, 3, 1, '2026-02-20 01:21:37', NULL,                  'aprobado',  'Blusa naranja'),
(39, NULL, 16, 16, 3, 1, '2026-02-20 01:21:54', NULL,                  'aprobado',  'Azul con blanco'),
(40, NULL, 14, 4,  3, 1, '2026-02-20 01:22:31', NULL,                  'aprobado',  'Negro'),
(41, NULL, 7,  4,  3, 1, '2026-02-20 01:22:35', NULL,                  'aprobado',  'Talla 7, color negro'),
(42, NULL, 14, 5,  3, 1, '2026-02-20 01:22:57', NULL,                  'aprobado',  'Verde'),
(43, NULL, 16, 15, 3, 1, '2026-02-20 01:23:42', NULL,                  'aprobado',  'Blanca'),
(44, NULL, 15, 4,  3, 1, '2026-02-20 01:24:23', NULL,                  'aprobado',  ''),
(45, NULL, 15, 6,  3, 1, '2026-02-20 01:25:15', NULL,                  'aprobado',  'Fucsia'),
(46, NULL, 16, 15, 3, 1, '2026-02-20 01:25:38', NULL,                  'aprobado',  'Blanca'),
(47, NULL, 12, 4,  3, 1, '2026-02-20 01:25:44', '2026-02-19 21:28:19', 'devuelto',  ''),
(48, NULL, 12, 4,  3, 1, '2026-02-20 01:27:19', NULL,                  'aprobado',  ''),
(49, NULL, 6,  14, 3, 1, '2026-02-20 01:27:25', NULL,                  'aprobado',  ''),
(50, NULL, 6,  14, 3, 1, '2026-02-20 01:27:41', NULL,                  'aprobado',  ''),
(51, NULL, 11, 14, 3, 1, '2026-02-20 01:27:54', '2026-02-19 21:28:40', 'devuelto',  ''),
(52, NULL, 11, 14, 3, 1, '2026-02-20 01:28:51', NULL,                  'aprobado',  ''),
(53, NULL, 5,  43, 5, 1, '2026-03-06 01:44:15', NULL,                  'aprobado',  ''),
(54, NULL, 6,  42, 5, 1, '2026-03-06 01:50:25', NULL,                  'aprobado',  ''),
(55, NULL, 16, 28, 5, 1, '2026-03-06 01:53:09', '2026-03-06 01:53:41', 'devuelto',  ''),
(56, NULL, 16, 28, 5, 1, '2026-03-06 02:01:44', '2026-03-06 02:04:39', 'devuelto',  'Unico'),
(57, NULL, 16, 29, 5, 1, '2026-03-06 02:01:58', '2026-03-06 02:04:49', 'devuelto',  'Unico'),
(58, NULL, 16, 28, 5, 1, '2026-03-06 02:02:06', NULL,                  'aprobado',  ''),
(59, NULL, 16, 29, 5, 1, '2026-03-06 02:03:00', NULL,                  'aprobado',  'Única'),
(60, NULL, 16, 30, 5, 1, '2026-03-06 02:03:10', NULL,                  'aprobado',  'Única'),
(61, NULL, 16, 31, 5, 1, '2026-03-06 02:03:20', NULL,                  'aprobado',  'Única'),
(62, NULL, 16, 28, 5, 1, '2026-03-06 02:03:54', NULL,                  'aprobado',  'Única'),
(63, NULL, 9,  40, 5, 1, '2026-03-06 02:09:33', NULL,                  'aprobado',  'Color tumbo'),
(64, NULL, 9,  41, 5, 1, '2026-03-06 02:09:59', NULL,                  'aprobado',  'Color celeste'),
(65, NULL, 9,  43, 5, 1, '2026-03-06 02:10:55', NULL,                  'aprobado',  'Solo fustes color verde');

-- ----------------------------------------------------------------------------
-- 8. RECÁLCULO DE STOCK REAL (cantidad_disponible = GREATEST(0, total - aprobados activos))
-- ----------------------------------------------------------------------------
UPDATE `vestuarios` v
LEFT JOIN (
  SELECT `vestuario_id`, COALESCE(SUM(`cantidad`), 0) AS prestados_activos
  FROM `prestamos`
  WHERE `estado` = 'aprobado'
  GROUP BY `vestuario_id`
) p ON p.`vestuario_id` = v.`id`
SET v.`cantidad_disponible` = GREATEST(0, v.`cantidad_total` - COALESCE(p.`prestados_activos`, 0));

SET FOREIGN_KEY_CHECKS = 1;
