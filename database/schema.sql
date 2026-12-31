-- ============================================================================
-- Ballet Folclórico de Cochabamba (BFC v2.0) - Esquema de Base de Datos
-- Motor: InnoDB | Codificación: utf8mb4_unicode_ci
-- ============================================================================

SET NAMES utf8mb4;
SET time_zone = '-04:00';
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `BFC`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `BFC`;

-- 1. Administradores
CREATE TABLE IF NOT EXISTS `admin` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `usuario` VARCHAR(50) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `nombre` VARCHAR(100) NOT NULL,
  `activo` TINYINT(1) NOT NULL DEFAULT 1,
  `creado_en` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admin_usuario` (`usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Bailarines
CREATE TABLE IF NOT EXISTS `bailarines` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `nombre` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `telefono` VARCHAR(20) DEFAULT NULL,
  `genero` ENUM('M','F','Otro') NOT NULL DEFAULT 'Otro',
  `password` VARCHAR(255) NOT NULL,
  `activo` TINYINT(1) NOT NULL DEFAULT 1,
  `creado_en` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bailarines_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Vestuarios
CREATE TABLE IF NOT EXISTS `vestuarios` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `nombre` VARCHAR(100) NOT NULL,
  `tipo` ENUM('prenda','calzado','accesorio') NOT NULL DEFAULT 'prenda',
  `genero` ENUM('Hombre','Mujer','Unisex') NOT NULL DEFAULT 'Unisex',
  `talla` VARCHAR(30) NOT NULL DEFAULT '',
  `color` VARCHAR(50) NOT NULL DEFAULT '',
  `descripcion` TEXT DEFAULT NULL,
  `cantidad_total` INT NOT NULL DEFAULT 1,
  `cantidad_disponible` INT NOT NULL DEFAULT 1,
  `imagen` VARCHAR(255) DEFAULT NULL,
  `activo` TINYINT(1) NOT NULL DEFAULT 1,
  `creado_en` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_vestuarios_tipo_genero` (`tipo`, `genero`),
  KEY `idx_vestuarios_activo` (`activo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Danzas
CREATE TABLE IF NOT EXISTS `danzas` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `nombre` VARCHAR(120) NOT NULL,
  `region` VARCHAR(80) DEFAULT NULL,
  `descripcion` TEXT DEFAULT NULL,
  `activo` TINYINT(1) NOT NULL DEFAULT 1,
  `creado_en` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_danzas_nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Relación Danzas <-> Vestuarios (kits por danza y género)
CREATE TABLE IF NOT EXISTS `danza_vestuarios` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `danza_id` INT NOT NULL,
  `vestuario_id` INT NOT NULL,
  `genero` ENUM('Hombre','Mujer','Unisex') NOT NULL DEFAULT 'Unisex',
  `cantidad_por_bailarin` INT NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_danza_vestuario_genero` (`danza_id`, `vestuario_id`, `genero`),
  KEY `idx_dv_vestuario` (`vestuario_id`),
  CONSTRAINT `fk_dv_danza` FOREIGN KEY (`danza_id`) REFERENCES `danzas` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_dv_vestuario` FOREIGN KEY (`vestuario_id`) REFERENCES `vestuarios` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Escenarios
CREATE TABLE IF NOT EXISTS `escenarios` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `nombre` VARCHAR(150) NOT NULL,
  `direccion` VARCHAR(200) DEFAULT NULL,
  `ciudad` VARCHAR(80) NOT NULL DEFAULT 'Cochabamba',
  `modo` ENUM('numerado','general') NOT NULL DEFAULT 'numerado',
  `capacidad_total` INT NOT NULL DEFAULT 0,
  `activo` TINYINT(1) NOT NULL DEFAULT 1,
  `creado_en` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Sectores de escenario
CREATE TABLE IF NOT EXISTS `escenario_sectores` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `escenario_id` INT NOT NULL,
  `codigo` VARCHAR(20) NOT NULL,
  `nombre` VARCHAR(80) NOT NULL,
  `nivel` ENUM('baja','palco','alta','general') NOT NULL DEFAULT 'baja',
  `precio_base` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `color_hex` VARCHAR(16) NOT NULL DEFAULT '#9B1C2E',
  `orden` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_escenario_sector_codigo` (`escenario_id`, `codigo`),
  KEY `idx_sectores_orden` (`escenario_id`, `orden`),
  CONSTRAINT `fk_sectores_escenario` FOREIGN KEY (`escenario_id`) REFERENCES `escenarios` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Butacas de escenario
CREATE TABLE IF NOT EXISTS `escenario_butacas` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `escenario_id` INT NOT NULL,
  `sector_id` INT NOT NULL,
  `codigo` VARCHAR(20) NOT NULL,
  `fila` VARCHAR(10) NOT NULL,
  `numero` INT NOT NULL,
  `bloque` ENUM('izq','centro','der','palco','general') NOT NULL DEFAULT 'centro',
  `pos_x` INT NOT NULL DEFAULT 0,
  `pos_y` INT NOT NULL DEFAULT 0,
  `activa` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_escenario_butaca_codigo` (`escenario_id`, `codigo`),
  KEY `idx_butacas_sector` (`sector_id`),
  KEY `idx_butacas_posicion` (`escenario_id`, `pos_y`, `pos_x`),
  CONSTRAINT `fk_butacas_escenario` FOREIGN KEY (`escenario_id`) REFERENCES `escenarios` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_butacas_sector` FOREIGN KEY (`sector_id`) REFERENCES `escenario_sectores` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Funciones / Presentaciones
CREATE TABLE IF NOT EXISTS `funciones` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `nombre` VARCHAR(150) NOT NULL,
  `fecha` DATETIME NOT NULL,
  `lugar` VARCHAR(150) DEFAULT NULL,
  `descripcion` TEXT DEFAULT NULL,
  `escenario_id` INT DEFAULT NULL,
  `taquilla_activa` TINYINT(1) NOT NULL DEFAULT 0,
  `activo` TINYINT(1) NOT NULL DEFAULT 1,
  `creado_en` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_funciones_fecha` (`fecha`),
  KEY `idx_funciones_escenario` (`escenario_id`),
  CONSTRAINT `fk_funciones_escenario` FOREIGN KEY (`escenario_id`) REFERENCES `escenarios` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Precios por sector para cada función
CREATE TABLE IF NOT EXISTS `funcion_precios_sector` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `funcion_id` INT NOT NULL,
  `sector_id` INT NOT NULL,
  `precio` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_funcion_sector` (`funcion_id`, `sector_id`),
  KEY `idx_fps_sector` (`sector_id`),
  CONSTRAINT `fk_fps_funcion` FOREIGN KEY (`funcion_id`) REFERENCES `funciones` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_fps_sector` FOREIGN KEY (`sector_id`) REFERENCES `escenario_sectores` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Lotes de préstamo (solicitudes por danza / función)
CREATE TABLE IF NOT EXISTS `prestamo_lotes` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `bailarin_id` INT NOT NULL,
  `funcion_id` INT NOT NULL,
  `danza_id` INT DEFAULT NULL,
  `observaciones` TEXT DEFAULT NULL,
  `estado` ENUM('pendiente','parcial','aprobado','rechazado','devuelto') NOT NULL DEFAULT 'pendiente',
  `fecha_solicitud` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_lotes_bailarin` (`bailarin_id`),
  KEY `idx_lotes_funcion` (`funcion_id`),
  KEY `idx_lotes_danza` (`danza_id`),
  CONSTRAINT `fk_lotes_bailarin` FOREIGN KEY (`bailarin_id`) REFERENCES `bailarines` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_lotes_funcion` FOREIGN KEY (`funcion_id`) REFERENCES `funciones` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_lotes_danza` FOREIGN KEY (`danza_id`) REFERENCES `danzas` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. Préstamos individuales de vestuario
CREATE TABLE IF NOT EXISTS `prestamos` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `lote_id` INT DEFAULT NULL,
  `bailarin_id` INT NOT NULL,
  `vestuario_id` INT NOT NULL,
  `funcion_id` INT NOT NULL,
  `cantidad` INT NOT NULL DEFAULT 1,
  `fecha_solicitud` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fecha_devolucion` DATETIME DEFAULT NULL,
  `estado` ENUM('pendiente','aprobado','rechazado','devuelto') NOT NULL DEFAULT 'pendiente',
  `observaciones` TEXT DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_prestamos_lote` (`lote_id`),
  KEY `idx_prestamos_bailarin` (`bailarin_id`),
  KEY `idx_prestamos_vestuario` (`vestuario_id`),
  KEY `idx_prestamos_funcion` (`funcion_id`),
  KEY `idx_prestamos_estado` (`estado`),
  CONSTRAINT `fk_prestamos_lote` FOREIGN KEY (`lote_id`) REFERENCES `prestamo_lotes` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_prestamos_bailarin` FOREIGN KEY (`bailarin_id`) REFERENCES `bailarines` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_prestamos_vestuario` FOREIGN KEY (`vestuario_id`) REFERENCES `vestuarios` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_prestamos_funcion` FOREIGN KEY (`funcion_id`) REFERENCES `funciones` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. Órdenes de taquilla
CREATE TABLE IF NOT EXISTS `ordenes_taquilla` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `codigo_reserva` VARCHAR(30) NOT NULL,
  `funcion_id` INT NOT NULL,
  `cliente_nombre` VARCHAR(120) NOT NULL,
  `cliente_telefono` VARCHAR(30) NOT NULL,
  `cliente_email` VARCHAR(120) DEFAULT NULL,
  `total` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `estado` ENUM('pendiente','confirmada','cancelada','expirada') NOT NULL DEFAULT 'pendiente',
  `notas` TEXT DEFAULT NULL,
  `creado_en` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ordenes_codigo_reserva` (`codigo_reserva`),
  KEY `idx_ordenes_funcion` (`funcion_id`),
  KEY `idx_ordenes_estado` (`estado`),
  CONSTRAINT `fk_ordenes_funcion` FOREIGN KEY (`funcion_id`) REFERENCES `funciones` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 14. Boletos emitidos
CREATE TABLE IF NOT EXISTS `boletos` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `orden_id` INT NOT NULL,
  `funcion_id` INT NOT NULL,
  `butaca_id` INT DEFAULT NULL,
  `sector_id` INT NOT NULL,
  `precio` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `codigo_qr_token` VARCHAR(64) NOT NULL,
  `estado` ENUM('reservado','vendido','cancelado') NOT NULL DEFAULT 'reservado',
  `validado_en` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_boletos_qr` (`codigo_qr_token`),
  UNIQUE KEY `uq_boletos_funcion_butaca` (`funcion_id`, `butaca_id`),
  KEY `idx_boletos_orden` (`orden_id`),
  KEY `idx_boletos_sector` (`sector_id`),
  KEY `idx_boletos_estado` (`estado`),
  CONSTRAINT `fk_boletos_orden` FOREIGN KEY (`orden_id`) REFERENCES `ordenes_taquilla` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_boletos_funcion` FOREIGN KEY (`funcion_id`) REFERENCES `funciones` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_boletos_butaca` FOREIGN KEY (`butaca_id`) REFERENCES `escenario_butacas` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_boletos_sector` FOREIGN KEY (`sector_id`) REFERENCES `escenario_sectores` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 15. Pagos
CREATE TABLE IF NOT EXISTS `pagos` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `orden_id` INT NOT NULL,
  `metodo` ENUM('reserva_manual','qr_simple','tigo_money','tarjeta','efectivo') NOT NULL DEFAULT 'reserva_manual',
  `monto` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `estado` ENUM('pendiente','aprobado','rechazado') NOT NULL DEFAULT 'pendiente',
  `referencia_pasarela` VARCHAR(120) DEFAULT NULL,
  `comprobante_url` VARCHAR(255) DEFAULT NULL,
  `creado_en` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pagos_orden` (`orden_id`),
  KEY `idx_pagos_estado` (`estado`),
  CONSTRAINT `fk_pagos_orden` FOREIGN KEY (`orden_id`) REFERENCES `ordenes_taquilla` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 16. Consultas WhatsApp / Solicitudes públicas
CREATE TABLE IF NOT EXISTS `consultas_whatsapp` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `tipo` ENUM('contratacion','audicion','consulta','taquilla') NOT NULL DEFAULT 'consulta',
  `nombre` VARCHAR(120) NOT NULL,
  `telefono` VARCHAR(30) DEFAULT NULL,
  `email` VARCHAR(120) DEFAULT NULL,
  `detalle` TEXT DEFAULT NULL,
  `mensaje_generado` TEXT DEFAULT NULL,
  `estado` ENUM('nueva','atendida') NOT NULL DEFAULT 'nueva',
  `creado_en` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_consultas_tipo_estado` (`tipo`, `estado`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 17. Bloqueos de butacas (cortesías / mantenimiento por función)
CREATE TABLE IF NOT EXISTS `bloqueos_butacas` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `funcion_id` INT NOT NULL,
  `butaca_id` INT NOT NULL,
  `motivo` VARCHAR(120) NOT NULL DEFAULT 'Cortesía',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bloqueos_funcion_butaca` (`funcion_id`, `butaca_id`),
  KEY `idx_bloqueos_butaca` (`butaca_id`),
  CONSTRAINT `fk_bloqueos_funcion` FOREIGN KEY (`funcion_id`) REFERENCES `funciones` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_bloqueos_butaca` FOREIGN KEY (`butaca_id`) REFERENCES `escenario_butacas` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
