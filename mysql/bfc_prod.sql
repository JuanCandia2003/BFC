-- MySQL dump 10.13  Distrib 8.0.46, for Linux (x86_64)
--
-- Host: localhost    Database: BFC
-- ------------------------------------------------------
-- Server version	8.0.46

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `admin`
--

DROP TABLE IF EXISTS `admin`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `admin` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nombre` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `creado_en` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admin_usuario` (`usuario`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `admin`
--

LOCK TABLES `admin` WRITE;
/*!40000 ALTER TABLE `admin` DISABLE KEYS */;
INSERT INTO `admin` VALUES (1,'admin','$2y$10$Mf.iz2XqBHdCdT3GMg1jD.XM8uNS.1DnwznJoNbJnIGlqA.f4NET.','Administrador Principal',1,'2026-02-10 23:50:22');
/*!40000 ALTER TABLE `admin` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bailarines`
--

DROP TABLE IF EXISTS `bailarines`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bailarines` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `telefono` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `genero` enum('M','F','Otro') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Otro',
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `creado_en` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bailarines_email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=30 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bailarines`
--

LOCK TABLES `bailarines` WRITE;
/*!40000 ALTER TABLE `bailarines` DISABLE KEYS */;
INSERT INTO `bailarines` VALUES (4,'Juan Candia','jdcm3002@gmail.com','12872549','M','$2y$10$bHcwiAP4LMM0V/ureyvF1ORxE2t4hCkELA331TjcUGSL136U9lDVq',1,'2026-02-11 00:24:50'),(5,'Lucía Salas','luciasalascostas@gmail.com','72706455','F','$2y$10$MzJiBa/9ANwmTvCM5j8gZuLFOquncRVhq7GLH3eZUoTLI9nXgTOve',1,'2026-02-20 00:44:06'),(6,'Paolo Jimenez','pajimenez.a@gmail.com','','M','$2y$10$S25EH.jGXQ2NhTtUeb2XhuediEL/0kqWdcZzXcYl/3p0EXA2zIOkO',1,'2026-02-20 03:16:00'),(7,'Isabela Delgadillo','idelgadillogaldo@gmail.com','','F','$2y$10$LYhwnqMOMkb/58GpBFX.uuF.oqPHkecRoehK5MAm7jO5l7SNIyzCS',1,'2026-02-20 03:16:37'),(8,'Salvador Antequera','salvadorantequeracanedo@gmail.com','','M','$2y$10$x6z7PVbCodGnEXaCZZDyi.TS1O0CtiacocuE8W0gXXeIgjRHkwmCm',1,'2026-02-20 03:17:06'),(9,'Valeria Cirbian','valeriacirbian@gmail.com','','F','$2y$10$GsXUJ4fX6jxy3AIon8wuYeniR86om1N0zrlkBg1DC3buB7UrYqEe.',1,'2026-02-20 03:17:35'),(10,'Isabel Torrez','isabeltorrez0507@gmail.com','','F','$2y$10$1EnIdeiApZVq1vtm47xcPu7YAq3Zvxq6sN9XWHnkDPZ2V0raSe69e',1,'2026-02-20 03:18:01'),(11,'Esteban Torrez','estebantorrez2020@gmail.com','','M','$2y$10$TBbPmL7pcZMvvfjdqVaaj.kNKMxDGuVtAFSznqT5u9FmkYoOpfdKi',1,'2026-02-20 03:18:27'),(12,'Natalia Becerra','natybecerra28@gmail.com','','F','$2y$10$8GYzLZhtBD1LpNuHlvSNJ.lznmGF8dCR9pxzlU3y7Wc58FM1Z9DJW',1,'2026-02-20 03:18:56'),(13,'Camila Nogales','camilanogalesquiroz@gmail.com','','F','$2y$10$3nnYFJ284HCZy9IG2vHcUORtnpk/qRTP84GIqki1d2gw6n3SmGzGO',1,'2026-02-20 03:58:29'),(14,'Celia Luna','celialuna137@gmail.com','','F','$2y$10$pAZAxU6f5H01cLZbwDM6duYVMdLB7unUprxy1mesWjIj3L4rBJOl2',1,'2026-02-20 04:01:09'),(15,'Melani Chiquie','chiquiemelaniep21@gmail.com','','F','$2y$10$YKxY4QPMvCH9QzlbJyxLpuuk/DQCul3MkwTrYW95NpdOzBVAK10Qi',1,'2026-02-20 05:18:07'),(16,'Alejandra Gutierres','ale05325@gmail.com','','F','$2y$10$9Imc1rqki957NuTvbs/qCuNpXJu7De9y8eJ32l8G8E6sryIuMpYgu',1,'2026-02-20 05:18:43'),(17,'Jessica Guerrero','guerrerojessica268@gmail.com','','F','$2y$10$lLDK9VGKRKRUwRLxdVE/yu5IqdIBHaJk8fepLqMOqJGFulwT5wydW',1,'2026-02-20 05:19:06'),(19,'Veimar Torrez','veimartorrez@hotmail.com','71706039','M','$2y$10$ZY2b6nZc.8FO0oYrRYvlgOshufp0ZbtQG7TCy1EgiJF.VFAV/p4ZW',1,'2026-03-06 05:57:02'),(20,'Veimar Torrez','veimartorrez76@gmail.com','','M','$2y$10$l8fzRjTDWzS6k5LI4weX4eBsXC4Gja5BmclifAWquZAeqc92zTyfW',1,'2026-02-20 05:34:10'),(21,'Giovana Saavedra','giovana.saavedra@bfc.com','','F','$2y$10$bHcwiAP4LMM0V/ureyvF1ORxE2t4hCkELA331TjcUGSL136U9lDVq',1,'2026-12-03 00:33:34'),(22,'Victoria Sarmiento','victoria.sarmiento@bfc.com','','F','$2y$10$bHcwiAP4LMM0V/ureyvF1ORxE2t4hCkELA331TjcUGSL136U9lDVq',1,'2026-12-03 00:33:34'),(23,'Maria de los Angeles Torrico','maria.torrico@bfc.com','','F','$2y$10$bHcwiAP4LMM0V/ureyvF1ORxE2t4hCkELA331TjcUGSL136U9lDVq',1,'2026-12-03 00:33:34'),(24,'Bruno Enciso','bruno.enciso@bfc.com','','M','$2y$10$bHcwiAP4LMM0V/ureyvF1ORxE2t4hCkELA331TjcUGSL136U9lDVq',1,'2026-12-03 00:33:34'),(25,'Mateo Muñoz','mateo.munoz@bfc.com','','M','$2y$10$bHcwiAP4LMM0V/ureyvF1ORxE2t4hCkELA331TjcUGSL136U9lDVq',1,'2026-12-03 00:33:34'),(26,'Alberto Andía','alberto.andia@bfc.com','','M','$2y$10$bHcwiAP4LMM0V/ureyvF1ORxE2t4hCkELA331TjcUGSL136U9lDVq',1,'2026-12-03 00:33:34'),(27,'Andrés Patiño','andres.patino@bfc.com','','M','$2y$10$bHcwiAP4LMM0V/ureyvF1ORxE2t4hCkELA331TjcUGSL136U9lDVq',1,'2026-12-03 01:02:29'),(28,'Andrea Maldonado','andrea.maldonado@bfc.com','','F','$2y$10$bHcwiAP4LMM0V/ureyvF1ORxE2t4hCkELA331TjcUGSL136U9lDVq',1,'2026-12-03 01:02:29'),(29,'Aarón Rojas','aaron.rojas@bfc.com','','M','$2y$10$bHcwiAP4LMM0V/ureyvF1ORxE2t4hCkELA331TjcUGSL136U9lDVq',1,'2026-12-03 01:02:29');
/*!40000 ALTER TABLE `bailarines` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bloqueos_butacas`
--

DROP TABLE IF EXISTS `bloqueos_butacas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bloqueos_butacas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `funcion_id` int NOT NULL,
  `butaca_id` int NOT NULL,
  `motivo` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Cortesía',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bloqueos_funcion_butaca` (`funcion_id`,`butaca_id`),
  KEY `idx_bloqueos_butaca` (`butaca_id`),
  CONSTRAINT `fk_bloqueos_butaca` FOREIGN KEY (`butaca_id`) REFERENCES `escenario_butacas` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_bloqueos_funcion` FOREIGN KEY (`funcion_id`) REFERENCES `funciones` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bloqueos_butacas`
--

LOCK TABLES `bloqueos_butacas` WRITE;
/*!40000 ALTER TABLE `bloqueos_butacas` DISABLE KEYS */;
/*!40000 ALTER TABLE `bloqueos_butacas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `boletos`
--

DROP TABLE IF EXISTS `boletos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `boletos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `orden_id` int NOT NULL,
  `funcion_id` int NOT NULL,
  `butaca_id` int DEFAULT NULL,
  `sector_id` int NOT NULL,
  `precio` decimal(10,2) NOT NULL DEFAULT '0.00',
  `codigo_qr_token` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `estado` enum('reservado','vendido','cancelado') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'reservado',
  `validado_en` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_boletos_qr` (`codigo_qr_token`),
  UNIQUE KEY `uq_boletos_funcion_butaca` (`funcion_id`,`butaca_id`),
  KEY `idx_boletos_orden` (`orden_id`),
  KEY `idx_boletos_sector` (`sector_id`),
  KEY `idx_boletos_estado` (`estado`),
  KEY `fk_boletos_butaca` (`butaca_id`),
  CONSTRAINT `fk_boletos_butaca` FOREIGN KEY (`butaca_id`) REFERENCES `escenario_butacas` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_boletos_funcion` FOREIGN KEY (`funcion_id`) REFERENCES `funciones` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_boletos_orden` FOREIGN KEY (`orden_id`) REFERENCES `ordenes_taquilla` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_boletos_sector` FOREIGN KEY (`sector_id`) REFERENCES `escenario_sectores` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `boletos`
--

LOCK TABLES `boletos` WRITE;
/*!40000 ALTER TABLE `boletos` DISABLE KEYS */;
/*!40000 ALTER TABLE `boletos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `consultas_whatsapp`
--

DROP TABLE IF EXISTS `consultas_whatsapp`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `consultas_whatsapp` (
  `id` int NOT NULL AUTO_INCREMENT,
  `tipo` enum('contratacion','audicion','consulta','taquilla') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'consulta',
  `nombre` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `telefono` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `detalle` text COLLATE utf8mb4_unicode_ci,
  `mensaje_generado` text COLLATE utf8mb4_unicode_ci,
  `estado` enum('nueva','atendida') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'nueva',
  `creado_en` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_consultas_tipo_estado` (`tipo`,`estado`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `consultas_whatsapp`
--

LOCK TABLES `consultas_whatsapp` WRITE;
/*!40000 ALTER TABLE `consultas_whatsapp` DISABLE KEYS */;
INSERT INTO `consultas_whatsapp` VALUES (1,'audicion','Andres Campos',NULL,NULL,'Experiencia: Ninguna (quiero empezar) | Modalidad: Audición Elenco Oficial','Hola, Ballet Folclórico de Cochabamba. Me interesa postular a *audiciones / escuela de danza*.\n\n• *Nombre:* Andres Campos\n• *Experiencia previa:* Ninguna (quiero empezar)\n• *Modalidad:* Audición Elenco Oficial','nueva','2026-12-22 03:05:37');
/*!40000 ALTER TABLE `consultas_whatsapp` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `danza_vestuarios`
--

DROP TABLE IF EXISTS `danza_vestuarios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `danza_vestuarios` (
  `id` int NOT NULL AUTO_INCREMENT,
  `danza_id` int NOT NULL,
  `vestuario_id` int NOT NULL,
  `genero` enum('Hombre','Mujer','Unisex') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Unisex',
  `cantidad_por_bailarin` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_danza_vestuario_genero` (`danza_id`,`vestuario_id`,`genero`),
  KEY `idx_dv_vestuario` (`vestuario_id`),
  CONSTRAINT `fk_dv_danza` FOREIGN KEY (`danza_id`) REFERENCES `danzas` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_dv_vestuario` FOREIGN KEY (`vestuario_id`) REFERENCES `vestuarios` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=63 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `danza_vestuarios`
--

LOCK TABLES `danza_vestuarios` WRITE;
/*!40000 ALTER TABLE `danza_vestuarios` DISABLE KEYS */;
INSERT INTO `danza_vestuarios` VALUES (1,1,4,'Mujer',1),(2,1,5,'Mujer',1),(3,1,6,'Unisex',1),(4,1,7,'Unisex',1),(5,1,8,'Hombre',1),(6,1,9,'Hombre',1),(7,1,10,'Hombre',1),(8,1,11,'Hombre',1),(9,1,12,'Hombre',1),(10,1,13,'Hombre',1),(11,1,14,'Unisex',1),(12,1,21,'Mujer',1),(13,2,28,'Mujer',1),(14,2,29,'Mujer',1),(15,2,30,'Mujer',1),(16,2,31,'Mujer',1),(17,2,32,'Mujer',1),(18,2,33,'Hombre',1),(19,2,34,'Hombre',1),(20,2,35,'Hombre',1),(21,2,36,'Hombre',1),(22,2,37,'Hombre',1),(23,2,38,'Hombre',1),(24,2,39,'Hombre',1),(25,3,22,'Hombre',1),(26,3,23,'Hombre',1),(27,3,24,'Mujer',1),(28,3,25,'Mujer',1),(29,3,26,'Mujer',1),(30,4,15,'Mujer',1),(31,4,16,'Mujer',1),(32,4,17,'Mujer',1),(33,4,18,'Mujer',1),(34,4,19,'Mujer',1),(35,4,20,'Mujer',1),(36,5,40,'Mujer',1),(37,5,41,'Mujer',1),(38,5,42,'Hombre',1),(39,6,43,'Mujer',1),(40,7,101,'Mujer',1),(41,7,102,'Mujer',1),(42,7,103,'Mujer',1),(43,7,104,'Hombre',1),(44,7,105,'Hombre',1),(45,7,118,'Hombre',1),(46,8,106,'Mujer',1),(47,8,107,'Hombre',1),(48,9,108,'Mujer',1),(49,9,109,'Hombre',1),(50,9,113,'Hombre',1),(51,9,114,'Hombre',1),(52,10,27,'Hombre',1),(53,10,115,'Mujer',1),(54,10,116,'Mujer',1),(55,10,117,'Mujer',1),(56,11,119,'Hombre',1),(57,11,120,'Unisex',1),(58,11,121,'Hombre',1),(59,11,122,'Mujer',1),(60,4,110,'Mujer',1),(61,4,111,'Mujer',1),(62,4,112,'Hombre',1);
/*!40000 ALTER TABLE `danza_vestuarios` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `danzas`
--

DROP TABLE IF EXISTS `danzas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `danzas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `region` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `creado_en` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_danzas_nombre` (`nombre`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `danzas`
--

LOCK TABLES `danzas` WRITE;
/*!40000 ALTER TABLE `danzas` DISABLE KEYS */;
INSERT INTO `danzas` VALUES (1,'Tinku','Potosí','Danza ceremonial guerrera del norte de Potosí.',1,'2026-12-21 16:18:42'),(2,'Pujllay','Chuquisaca','Danza festiva de la cultura Yampara en Tarabuco.',1,'2026-12-21 16:18:42'),(3,'Caporales','La Paz','Danza folclórica urbana de energía y ritmo vigoroso.',1,'2026-12-21 16:18:42'),(4,'Cueca Cochabambina','Cochabamba','Danza tradicional valluna con pañuelo y elegancia.',1,'2026-12-21 16:18:42'),(5,'Cueca Chuquisaqueña','Chuquisaca','Danza señorial capitalina de salón y tradición.',1,'2026-12-21 16:18:42'),(6,'Cantarina','Cochabamba','Estampa costumbrista tradicional del valle cochabambino.',1,'2026-12-21 16:18:42'),(7,'Saya','La Paz','Danza afroboliviana de ritmo vibrante, tambores y alegría nacida en los Yungas paceños.',1,'2026-12-31 01:56:22'),(8,'Salay','Cochabamba','Danza alegre y dinámica originaria de los valles cochabambinos con característico zapateo y colorido vestuario.',1,'2026-12-31 01:56:22'),(9,'Morenada','La Paz / Oruro','Expresión majestuosa del altiplano boliviano caracterizada por su cadencia solemne y trajes ricamente bordados.',1,'2026-12-31 01:56:22'),(10,'Oriente','Santa Cruz / Beni / Pando','Cuadro del oriente boliviano lleno de frescura, tipoyes coloridos, abanicos y ritmos tropicales.',1,'2026-12-31 01:56:22'),(11,'Chacarera','Tarija / Chaco','Danza tradicional del Chaco boliviano de ritmo ágil, pañuelos y espíritu festivo.',1,'2026-12-31 01:56:22');
/*!40000 ALTER TABLE `danzas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `escenario_butacas`
--

DROP TABLE IF EXISTS `escenario_butacas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `escenario_butacas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `escenario_id` int NOT NULL,
  `sector_id` int NOT NULL,
  `codigo` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `fila` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `numero` int NOT NULL,
  `bloque` enum('izq','centro','der','palco','general') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'centro',
  `pos_x` int NOT NULL DEFAULT '0',
  `pos_y` int NOT NULL DEFAULT '0',
  `activa` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_escenario_butaca_codigo` (`escenario_id`,`codigo`),
  KEY `idx_butacas_sector` (`sector_id`),
  KEY `idx_butacas_posicion` (`escenario_id`,`pos_y`,`pos_x`),
  CONSTRAINT `fk_butacas_escenario` FOREIGN KEY (`escenario_id`) REFERENCES `escenarios` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_butacas_sector` FOREIGN KEY (`sector_id`) REFERENCES `escenario_sectores` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=1495 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `escenario_butacas`
--

LOCK TABLES `escenario_butacas` WRITE;
/*!40000 ALTER TABLE `escenario_butacas` DISABLE KEYS */;
INSERT INTO `escenario_butacas` VALUES (1014,1,1,'PB-A-12','A',12,'izq',1,1,1),(1015,1,1,'PB-A-10','A',10,'izq',2,1,1),(1016,1,1,'PB-A-8','A',8,'izq',3,1,1),(1017,1,1,'PB-A-6','A',6,'izq',4,1,1),(1018,1,1,'PB-A-4','A',4,'izq',5,1,1),(1019,1,1,'PB-A-2','A',2,'izq',6,1,1),(1020,1,1,'PB-A-1','A',1,'der',1,1,1),(1021,1,1,'PB-A-3','A',3,'der',2,1,1),(1022,1,1,'PB-A-5','A',5,'der',3,1,1),(1023,1,1,'PB-A-7','A',7,'der',4,1,1),(1024,1,1,'PB-A-9','A',9,'der',5,1,1),(1025,1,1,'PB-A-11','A',11,'der',6,1,1),(1026,1,1,'PB-B-14','B',14,'izq',1,2,1),(1027,1,1,'PB-B-12','B',12,'izq',2,2,1),(1028,1,1,'PB-B-10','B',10,'izq',3,2,1),(1029,1,1,'PB-B-8','B',8,'izq',4,2,1),(1030,1,1,'PB-B-6','B',6,'izq',5,2,1),(1031,1,1,'PB-B-4','B',4,'izq',6,2,1),(1032,1,1,'PB-B-2','B',2,'izq',7,2,1),(1033,1,1,'PB-B-1','B',1,'der',1,2,1),(1034,1,1,'PB-B-3','B',3,'der',2,2,1),(1035,1,1,'PB-B-5','B',5,'der',3,2,1),(1036,1,1,'PB-B-7','B',7,'der',4,2,1),(1037,1,1,'PB-B-9','B',9,'der',5,2,1),(1038,1,1,'PB-B-11','B',11,'der',6,2,1),(1039,1,1,'PB-B-13','B',13,'der',7,2,1),(1040,1,1,'PB-B-15','B',15,'der',8,2,1),(1041,1,1,'PB-C-16','C',16,'izq',1,3,1),(1042,1,1,'PB-C-14','C',14,'izq',2,3,1),(1043,1,1,'PB-C-12','C',12,'izq',3,3,1),(1044,1,1,'PB-C-10','C',10,'izq',4,3,1),(1045,1,1,'PB-C-8','C',8,'izq',5,3,1),(1046,1,1,'PB-C-6','C',6,'izq',6,3,1),(1047,1,1,'PB-C-4','C',4,'izq',7,3,1),(1048,1,1,'PB-C-2','C',2,'izq',8,3,1),(1049,1,1,'PB-C-1','C',1,'der',1,3,1),(1050,1,1,'PB-C-3','C',3,'der',2,3,1),(1051,1,1,'PB-C-5','C',5,'der',3,3,1),(1052,1,1,'PB-C-7','C',7,'der',4,3,1),(1053,1,1,'PB-C-9','C',9,'der',5,3,1),(1054,1,1,'PB-C-11','C',11,'der',6,3,1),(1055,1,1,'PB-C-13','C',13,'der',7,3,1),(1056,1,1,'PB-C-15','C',15,'der',8,3,1),(1057,1,1,'PB-C-17','C',17,'der',9,3,1),(1058,1,1,'PB-D-18','D',18,'izq',1,4,1),(1059,1,1,'PB-D-16','D',16,'izq',2,4,1),(1060,1,1,'PB-D-14','D',14,'izq',3,4,1),(1061,1,1,'PB-D-12','D',12,'izq',4,4,1),(1062,1,1,'PB-D-10','D',10,'izq',5,4,1),(1063,1,1,'PB-D-8','D',8,'izq',6,4,1),(1064,1,1,'PB-D-6','D',6,'izq',7,4,1),(1065,1,1,'PB-D-4','D',4,'izq',8,4,1),(1066,1,1,'PB-D-2','D',2,'izq',9,4,1),(1067,1,1,'PB-D-1','D',1,'der',1,4,1),(1068,1,1,'PB-D-3','D',3,'der',2,4,1),(1069,1,1,'PB-D-5','D',5,'der',3,4,1),(1070,1,1,'PB-D-7','D',7,'der',4,4,1),(1071,1,1,'PB-D-9','D',9,'der',5,4,1),(1072,1,1,'PB-D-11','D',11,'der',6,4,1),(1073,1,1,'PB-D-13','D',13,'der',7,4,1),(1074,1,1,'PB-D-15','D',15,'der',8,4,1),(1075,1,1,'PB-D-17','D',17,'der',9,4,1),(1076,1,1,'PB-E-18','E',18,'izq',1,5,1),(1077,1,1,'PB-E-16','E',16,'izq',2,5,1),(1078,1,1,'PB-E-14','E',14,'izq',3,5,1),(1079,1,1,'PB-E-12','E',12,'izq',4,5,1),(1080,1,1,'PB-E-10','E',10,'izq',5,5,1),(1081,1,1,'PB-E-8','E',8,'izq',6,5,1),(1082,1,1,'PB-E-6','E',6,'izq',7,5,1),(1083,1,1,'PB-E-4','E',4,'izq',8,5,1),(1084,1,1,'PB-E-2','E',2,'izq',9,5,1),(1085,1,1,'PB-E-1','E',1,'der',1,5,1),(1086,1,1,'PB-E-3','E',3,'der',2,5,1),(1087,1,1,'PB-E-5','E',5,'der',3,5,1),(1088,1,1,'PB-E-7','E',7,'der',4,5,1),(1089,1,1,'PB-E-9','E',9,'der',5,5,1),(1090,1,1,'PB-E-11','E',11,'der',6,5,1),(1091,1,1,'PB-E-13','E',13,'der',7,5,1),(1092,1,1,'PB-E-15','E',15,'der',8,5,1),(1093,1,1,'PB-E-17','E',17,'der',9,5,1),(1094,1,1,'PB-F-18','F',18,'izq',1,6,1),(1095,1,1,'PB-F-16','F',16,'izq',2,6,1),(1096,1,1,'PB-F-14','F',14,'izq',3,6,1),(1097,1,1,'PB-F-12','F',12,'izq',4,6,1),(1098,1,1,'PB-F-10','F',10,'izq',5,6,1),(1099,1,1,'PB-F-8','F',8,'izq',6,6,1),(1100,1,1,'PB-F-6','F',6,'izq',7,6,1),(1101,1,1,'PB-F-4','F',4,'izq',8,6,1),(1102,1,1,'PB-F-2','F',2,'izq',9,6,1),(1103,1,1,'PB-F-1','F',1,'der',1,6,1),(1104,1,1,'PB-F-3','F',3,'der',2,6,1),(1105,1,1,'PB-F-5','F',5,'der',3,6,1),(1106,1,1,'PB-F-7','F',7,'der',4,6,1),(1107,1,1,'PB-F-9','F',9,'der',5,6,1),(1108,1,1,'PB-F-11','F',11,'der',6,6,1),(1109,1,1,'PB-F-13','F',13,'der',7,6,1),(1110,1,1,'PB-F-15','F',15,'der',8,6,1),(1111,1,1,'PB-F-17','F',17,'der',9,6,1),(1112,1,1,'PB-G-18','G',18,'izq',1,7,1),(1113,1,1,'PB-G-16','G',16,'izq',2,7,1),(1114,1,1,'PB-G-14','G',14,'izq',3,7,1),(1115,1,1,'PB-G-12','G',12,'izq',4,7,1),(1116,1,1,'PB-G-10','G',10,'izq',5,7,1),(1117,1,1,'PB-G-8','G',8,'izq',6,7,1),(1118,1,1,'PB-G-6','G',6,'izq',7,7,1),(1119,1,1,'PB-G-4','G',4,'izq',8,7,1),(1120,1,1,'PB-G-2','G',2,'izq',9,7,1),(1121,1,1,'PB-G-1','G',1,'der',1,7,1),(1122,1,1,'PB-G-3','G',3,'der',2,7,1),(1123,1,1,'PB-G-5','G',5,'der',3,7,1),(1124,1,1,'PB-G-7','G',7,'der',4,7,1),(1125,1,1,'PB-G-9','G',9,'der',5,7,1),(1126,1,1,'PB-G-11','G',11,'der',6,7,1),(1127,1,1,'PB-G-13','G',13,'der',7,7,1),(1128,1,1,'PB-G-15','G',15,'der',8,7,1),(1129,1,1,'PB-G-17','G',17,'der',9,7,1),(1130,1,1,'PB-H-18','H',18,'izq',1,8,1),(1131,1,1,'PB-H-16','H',16,'izq',2,8,1),(1132,1,1,'PB-H-14','H',14,'izq',3,8,1),(1133,1,1,'PB-H-12','H',12,'izq',4,8,1),(1134,1,1,'PB-H-10','H',10,'izq',5,8,1),(1135,1,1,'PB-H-8','H',8,'izq',6,8,1),(1136,1,1,'PB-H-6','H',6,'izq',7,8,1),(1137,1,1,'PB-H-4','H',4,'izq',8,8,1),(1138,1,1,'PB-H-2','H',2,'izq',9,8,1),(1139,1,1,'PB-H-1','H',1,'der',1,8,1),(1140,1,1,'PB-H-3','H',3,'der',2,8,1),(1141,1,1,'PB-H-5','H',5,'der',3,8,1),(1142,1,1,'PB-H-7','H',7,'der',4,8,1),(1143,1,1,'PB-H-9','H',9,'der',5,8,1),(1144,1,1,'PB-H-11','H',11,'der',6,8,1),(1145,1,1,'PB-H-13','H',13,'der',7,8,1),(1146,1,1,'PB-H-15','H',15,'der',8,8,1),(1147,1,1,'PB-H-17','H',17,'der',9,8,1),(1148,1,1,'PB-I-18','I',18,'izq',1,9,1),(1149,1,1,'PB-I-16','I',16,'izq',2,9,1),(1150,1,1,'PB-I-14','I',14,'izq',3,9,1),(1151,1,1,'PB-I-12','I',12,'izq',4,9,1),(1152,1,1,'PB-I-10','I',10,'izq',5,9,1),(1153,1,1,'PB-I-8','I',8,'izq',6,9,1),(1154,1,1,'PB-I-6','I',6,'izq',7,9,1),(1155,1,1,'PB-I-4','I',4,'izq',8,9,1),(1156,1,1,'PB-I-2','I',2,'izq',9,9,1),(1157,1,1,'PB-I-1','I',1,'der',1,9,1),(1158,1,1,'PB-I-3','I',3,'der',2,9,1),(1159,1,1,'PB-I-5','I',5,'der',3,9,1),(1160,1,1,'PB-I-7','I',7,'der',4,9,1),(1161,1,1,'PB-I-9','I',9,'der',5,9,1),(1162,1,1,'PB-I-11','I',11,'der',6,9,1),(1163,1,1,'PB-I-13','I',13,'der',7,9,1),(1164,1,1,'PB-I-15','I',15,'der',8,9,1),(1165,1,1,'PB-I-17','I',17,'der',9,9,1),(1166,1,1,'PB-J-18','J',18,'izq',1,10,1),(1167,1,1,'PB-J-16','J',16,'izq',2,10,1),(1168,1,1,'PB-J-14','J',14,'izq',3,10,1),(1169,1,1,'PB-J-12','J',12,'izq',4,10,1),(1170,1,1,'PB-J-10','J',10,'izq',5,10,1),(1171,1,1,'PB-J-8','J',8,'izq',6,10,1),(1172,1,1,'PB-J-6','J',6,'izq',7,10,1),(1173,1,1,'PB-J-4','J',4,'izq',8,10,1),(1174,1,1,'PB-J-2','J',2,'izq',9,10,1),(1175,1,1,'PB-J-1','J',1,'der',1,10,1),(1176,1,1,'PB-J-3','J',3,'der',2,10,1),(1177,1,1,'PB-J-5','J',5,'der',3,10,1),(1178,1,1,'PB-J-7','J',7,'der',4,10,1),(1179,1,1,'PB-J-9','J',9,'der',5,10,1),(1180,1,1,'PB-J-11','J',11,'der',6,10,1),(1181,1,1,'PB-J-13','J',13,'der',7,10,1),(1182,1,1,'PB-J-15','J',15,'der',8,10,1),(1183,1,1,'PB-J-17','J',17,'der',9,10,1),(1184,1,1,'PB-K-12','K',12,'izq',1,11,1),(1185,1,1,'PB-K-10','K',10,'izq',2,11,1),(1186,1,1,'PB-K-8','K',8,'izq',3,11,1),(1187,1,1,'PB-K-6','K',6,'izq',4,11,1),(1188,1,1,'PB-K-4','K',4,'izq',5,11,1),(1189,1,1,'PB-K-2','K',2,'izq',6,11,1),(1190,1,1,'PB-K-1','K',1,'der',1,11,1),(1191,1,1,'PB-K-3','K',3,'der',2,11,1),(1192,1,1,'PB-K-5','K',5,'der',3,11,1),(1193,1,1,'PB-K-7','K',7,'der',4,11,1),(1194,1,1,'PB-K-9','K',9,'der',5,11,1),(1195,1,1,'PB-K-11','K',11,'der',6,11,1),(1196,1,1,'PB-L-12','L',12,'izq',1,12,1),(1197,1,1,'PB-L-10','L',10,'izq',2,12,1),(1198,1,1,'PB-L-8','L',8,'izq',3,12,1),(1199,1,1,'PB-L-6','L',6,'izq',4,12,1),(1200,1,1,'PB-L-4','L',4,'izq',5,12,1),(1201,1,1,'PB-L-2','L',2,'izq',6,12,1),(1202,1,1,'PB-L-1','L',1,'der',1,12,1),(1203,1,1,'PB-L-3','L',3,'der',2,12,1),(1204,1,1,'PB-L-5','L',5,'der',3,12,1),(1205,1,1,'PB-L-7','L',7,'der',4,12,1),(1206,1,1,'PB-L-9','L',9,'der',5,12,1),(1207,1,1,'PB-L-11','L',11,'der',6,12,1),(1208,1,1,'PB-LL-12','LL',12,'izq',1,13,1),(1209,1,1,'PB-LL-10','LL',10,'izq',2,13,1),(1210,1,1,'PB-LL-8','LL',8,'izq',3,13,1),(1211,1,1,'PB-LL-6','LL',6,'izq',4,13,1),(1212,1,1,'PB-LL-4','LL',4,'izq',5,13,1),(1213,1,1,'PB-LL-2','LL',2,'izq',6,13,1),(1214,1,1,'PB-LL-1','LL',1,'der',1,13,1),(1215,1,1,'PB-LL-3','LL',3,'der',2,13,1),(1216,1,1,'PB-LL-5','LL',5,'der',3,13,1),(1217,1,1,'PB-LL-7','LL',7,'der',4,13,1),(1218,1,1,'PB-LL-9','LL',9,'der',5,13,1),(1219,1,1,'PB-LL-11','LL',11,'der',6,13,1),(1220,1,1,'PB-M-10','M',10,'izq',1,14,1),(1221,1,1,'PB-M-8','M',8,'izq',2,14,1),(1222,1,1,'PB-M-6','M',6,'izq',3,14,1),(1223,1,1,'PB-M-4','M',4,'izq',4,14,1),(1224,1,1,'PB-M-2','M',2,'izq',5,14,1),(1225,1,1,'PB-M-1','M',1,'der',1,14,1),(1226,1,1,'PB-M-3','M',3,'der',2,14,1),(1227,1,1,'PB-M-5','M',5,'der',3,14,1),(1228,1,1,'PB-M-7','M',7,'der',4,14,1),(1229,1,1,'PB-M-9','M',9,'der',5,14,1),(1230,1,1,'PB-N-8','N',8,'izq',1,15,1),(1231,1,1,'PB-N-4','N',4,'izq',2,15,1),(1232,1,1,'PB-N-2','N',2,'izq',3,15,1),(1233,1,1,'PB-N-1','N',1,'der',1,15,1),(1234,1,1,'PB-N-3','N',3,'der',2,15,1),(1235,1,1,'PB-N-5','N',5,'der',3,15,1),(1236,1,2,'PC-A-8','A',8,'izq',1,1,1),(1237,1,2,'PC-A-6','A',6,'izq',2,1,1),(1238,1,2,'PC-A-4','A',4,'izq',3,1,1),(1239,1,2,'PC-A-2','A',2,'izq',4,1,1),(1240,1,2,'PC-A-1','A',1,'der',1,1,1),(1241,1,2,'PC-A-3','A',3,'der',2,1,1),(1242,1,2,'PC-A-5','A',5,'der',3,1,1),(1243,1,2,'PC-A-7','A',7,'der',4,1,1),(1244,1,2,'PC-B-6','B',6,'izq',1,2,1),(1245,1,2,'PC-B-4','B',4,'izq',2,2,1),(1246,1,2,'PC-B-2','B',2,'izq',3,2,1),(1247,1,2,'PC-B-1','B',1,'der',1,2,1),(1248,1,2,'PC-B-3','B',3,'der',2,2,1),(1249,1,2,'PC-B-5','B',5,'der',3,2,1),(1250,1,4,'PD1-A-3','A',3,'palco',1,1,1),(1251,1,3,'PI1-A-3','A',3,'palco',1,1,1),(1252,1,4,'PD1-A-4','A',4,'palco',1,1,1),(1253,1,3,'PI1-A-4','A',4,'palco',1,1,1),(1254,1,4,'PD1-A-1','A',1,'palco',1,1,1),(1255,1,3,'PI1-A-1','A',1,'palco',1,1,1),(1256,1,4,'PD1-A-2','A',2,'palco',1,1,1),(1257,1,3,'PI1-A-2','A',2,'palco',1,1,1),(1258,1,4,'PD1-B-7','B',7,'palco',1,2,1),(1259,1,3,'PI1-B-7','B',7,'palco',1,2,1),(1260,1,4,'PD1-B-8','B',8,'palco',1,2,1),(1261,1,3,'PI1-B-8','B',8,'palco',1,2,1),(1262,1,4,'PD1-B-5','B',5,'palco',1,2,1),(1263,1,3,'PI1-B-5','B',5,'palco',1,2,1),(1264,1,4,'PD1-B-6','B',6,'palco',1,2,1),(1265,1,3,'PI1-B-6','B',6,'palco',1,2,1),(1266,1,4,'PD1-C-11','C',11,'palco',1,3,1),(1267,1,3,'PI1-C-11','C',11,'palco',1,3,1),(1268,1,4,'PD1-C-12','C',12,'palco',1,3,1),(1269,1,3,'PI1-C-12','C',12,'palco',1,3,1),(1270,1,4,'PD1-C-9','C',9,'palco',1,3,1),(1271,1,3,'PI1-C-9','C',9,'palco',1,3,1),(1272,1,4,'PD1-C-10','C',10,'palco',1,3,1),(1273,1,3,'PI1-C-10','C',10,'palco',1,3,1),(1274,1,4,'PD1-D-15','D',15,'palco',1,4,1),(1275,1,3,'PI1-D-15','D',15,'palco',1,4,1),(1276,1,4,'PD1-D-16','D',16,'palco',1,4,1),(1277,1,3,'PI1-D-16','D',16,'palco',1,4,1),(1278,1,4,'PD1-D-13','D',13,'palco',1,4,1),(1279,1,3,'PI1-D-13','D',13,'palco',1,4,1),(1280,1,4,'PD1-D-14','D',14,'palco',1,4,1),(1281,1,3,'PI1-D-14','D',14,'palco',1,4,1),(1282,1,4,'PD1-E-19','E',19,'palco',1,5,1),(1283,1,3,'PI1-E-19','E',19,'palco',1,5,1),(1284,1,4,'PD1-E-20','E',20,'palco',1,5,1),(1285,1,3,'PI1-E-20','E',20,'palco',1,5,1),(1286,1,4,'PD1-E-17','E',17,'palco',1,5,1),(1287,1,3,'PI1-E-17','E',17,'palco',1,5,1),(1288,1,4,'PD1-E-18','E',18,'palco',1,5,1),(1289,1,3,'PI1-E-18','E',18,'palco',1,5,1),(1290,1,4,'PD2-A-3','A',3,'palco',2,1,1),(1291,1,3,'PI2-A-3','A',3,'palco',2,1,1),(1292,1,4,'PD2-A-4','A',4,'palco',2,1,1),(1293,1,3,'PI2-A-4','A',4,'palco',2,1,1),(1294,1,4,'PD2-A-1','A',1,'palco',2,1,1),(1295,1,3,'PI2-A-1','A',1,'palco',2,1,1),(1296,1,4,'PD2-A-2','A',2,'palco',2,1,1),(1297,1,3,'PI2-A-2','A',2,'palco',2,1,1),(1298,1,4,'PD2-B-7','B',7,'palco',2,2,1),(1299,1,3,'PI2-B-7','B',7,'palco',2,2,1),(1300,1,4,'PD2-B-8','B',8,'palco',2,2,1),(1301,1,3,'PI2-B-8','B',8,'palco',2,2,1),(1302,1,4,'PD2-B-5','B',5,'palco',2,2,1),(1303,1,3,'PI2-B-5','B',5,'palco',2,2,1),(1304,1,4,'PD2-B-6','B',6,'palco',2,2,1),(1305,1,3,'PI2-B-6','B',6,'palco',2,2,1),(1306,1,4,'PD2-C-11','C',11,'palco',2,3,1),(1307,1,3,'PI2-C-11','C',11,'palco',2,3,1),(1308,1,4,'PD2-C-12','C',12,'palco',2,3,1),(1309,1,3,'PI2-C-12','C',12,'palco',2,3,1),(1310,1,4,'PD2-C-9','C',9,'palco',2,3,1),(1311,1,3,'PI2-C-9','C',9,'palco',2,3,1),(1312,1,4,'PD2-C-10','C',10,'palco',2,3,1),(1313,1,3,'PI2-C-10','C',10,'palco',2,3,1),(1314,1,4,'PD2-D-15','D',15,'palco',2,4,1),(1315,1,3,'PI2-D-15','D',15,'palco',2,4,1),(1316,1,4,'PD2-D-16','D',16,'palco',2,4,1),(1317,1,3,'PI2-D-16','D',16,'palco',2,4,1),(1318,1,4,'PD2-D-13','D',13,'palco',2,4,1),(1319,1,3,'PI2-D-13','D',13,'palco',2,4,1),(1320,1,4,'PD2-D-14','D',14,'palco',2,4,1),(1321,1,3,'PI2-D-14','D',14,'palco',2,4,1),(1322,1,4,'PD2-E-19','E',19,'palco',2,5,1),(1323,1,3,'PI2-E-19','E',19,'palco',2,5,1),(1324,1,4,'PD2-E-20','E',20,'palco',2,5,1),(1325,1,3,'PI2-E-20','E',20,'palco',2,5,1),(1326,1,4,'PD2-E-17','E',17,'palco',2,5,1),(1327,1,3,'PI2-E-17','E',17,'palco',2,5,1),(1328,1,4,'PD2-E-18','E',18,'palco',2,5,1),(1329,1,3,'PI2-E-18','E',18,'palco',2,5,1),(1330,1,4,'PD3-A-3','A',3,'palco',3,1,1),(1331,1,3,'PI3-A-3','A',3,'palco',3,1,1),(1332,1,4,'PD3-A-4','A',4,'palco',3,1,1),(1333,1,3,'PI3-A-4','A',4,'palco',3,1,1),(1334,1,4,'PD3-A-1','A',1,'palco',3,1,1),(1335,1,3,'PI3-A-1','A',1,'palco',3,1,1),(1336,1,4,'PD3-A-2','A',2,'palco',3,1,1),(1337,1,3,'PI3-A-2','A',2,'palco',3,1,1),(1338,1,4,'PD3-B-7','B',7,'palco',3,2,1),(1339,1,3,'PI3-B-7','B',7,'palco',3,2,1),(1340,1,4,'PD3-B-8','B',8,'palco',3,2,1),(1341,1,3,'PI3-B-8','B',8,'palco',3,2,1),(1342,1,4,'PD3-B-5','B',5,'palco',3,2,1),(1343,1,3,'PI3-B-5','B',5,'palco',3,2,1),(1344,1,4,'PD3-B-6','B',6,'palco',3,2,1),(1345,1,3,'PI3-B-6','B',6,'palco',3,2,1),(1346,1,4,'PD3-C-11','C',11,'palco',3,3,1),(1347,1,3,'PI3-C-11','C',11,'palco',3,3,1),(1348,1,4,'PD3-C-12','C',12,'palco',3,3,1),(1349,1,3,'PI3-C-12','C',12,'palco',3,3,1),(1350,1,4,'PD3-C-9','C',9,'palco',3,3,1),(1351,1,3,'PI3-C-9','C',9,'palco',3,3,1),(1352,1,4,'PD3-C-10','C',10,'palco',3,3,1),(1353,1,3,'PI3-C-10','C',10,'palco',3,3,1),(1354,1,4,'PD3-D-15','D',15,'palco',3,4,1),(1355,1,3,'PI3-D-15','D',15,'palco',3,4,1),(1356,1,4,'PD3-D-16','D',16,'palco',3,4,1),(1357,1,3,'PI3-D-16','D',16,'palco',3,4,1),(1358,1,4,'PD3-D-13','D',13,'palco',3,4,1),(1359,1,3,'PI3-D-13','D',13,'palco',3,4,1),(1360,1,4,'PD3-D-14','D',14,'palco',3,4,1),(1361,1,3,'PI3-D-14','D',14,'palco',3,4,1),(1362,1,4,'PD3-E-19','E',19,'palco',3,5,1),(1363,1,3,'PI3-E-19','E',19,'palco',3,5,1),(1364,1,4,'PD3-E-20','E',20,'palco',3,5,1),(1365,1,3,'PI3-E-20','E',20,'palco',3,5,1),(1366,1,4,'PD3-E-17','E',17,'palco',3,5,1),(1367,1,3,'PI3-E-17','E',17,'palco',3,5,1),(1368,1,4,'PD3-E-18','E',18,'palco',3,5,1),(1369,1,3,'PI3-E-18','E',18,'palco',3,5,1),(1370,1,5,'PA-A-12','A',12,'izq',1,1,1),(1371,1,5,'PA-A-10','A',10,'izq',2,1,1),(1372,1,5,'PA-A-8','A',8,'izq',3,1,1),(1373,1,5,'PA-A-6','A',6,'izq',4,1,1),(1374,1,5,'PA-A-4','A',4,'centro',1,1,1),(1375,1,5,'PA-A-2','A',2,'centro',2,1,1),(1376,1,5,'PA-A-1','A',1,'centro',3,1,1),(1377,1,5,'PA-A-3','A',3,'centro',4,1,1),(1378,1,5,'PA-A-5','A',5,'der',1,1,1),(1379,1,5,'PA-A-7','A',7,'der',2,1,1),(1380,1,5,'PA-A-9','A',9,'der',3,1,1),(1381,1,5,'PA-A-11','A',11,'der',4,1,1),(1382,1,5,'PA-B-16','B',16,'izq',1,2,1),(1383,1,5,'PA-B-14','B',14,'izq',2,2,1),(1384,1,5,'PA-B-12','B',12,'izq',3,2,1),(1385,1,5,'PA-B-10','B',10,'izq',4,2,1),(1386,1,5,'PA-B-8','B',8,'izq',5,2,1),(1387,1,5,'PA-B-6','B',6,'izq',6,2,1),(1388,1,5,'PA-B-4','B',4,'izq',7,2,1),(1389,1,5,'PA-B-2','B',2,'izq',8,2,1),(1390,1,5,'PA-B-1','B',1,'der',1,2,1),(1391,1,5,'PA-B-3','B',3,'der',2,2,1),(1392,1,5,'PA-B-5','B',5,'der',3,2,1),(1393,1,5,'PA-B-7','B',7,'der',4,2,1),(1394,1,5,'PA-B-9','B',9,'der',5,2,1),(1395,1,5,'PA-B-11','B',11,'der',6,2,1),(1396,1,5,'PA-B-13','B',13,'der',7,2,1),(1397,1,5,'PA-B-15','B',15,'der',8,2,1),(1398,1,5,'PA-B-17','B',17,'der',9,2,1),(1399,1,5,'PA-C-16','C',16,'izq',1,3,1),(1400,1,5,'PA-C-14','C',14,'izq',2,3,1),(1401,1,5,'PA-C-12','C',12,'izq',3,3,1),(1402,1,5,'PA-C-10','C',10,'izq',4,3,1),(1403,1,5,'PA-C-8','C',8,'izq',5,3,1),(1404,1,5,'PA-C-6','C',6,'izq',6,3,1),(1405,1,5,'PA-C-4','C',4,'izq',7,3,1),(1406,1,5,'PA-C-2','C',2,'izq',8,3,1),(1407,1,5,'PA-C-1','C',1,'der',1,3,1),(1408,1,5,'PA-C-3','C',3,'der',2,3,1),(1409,1,5,'PA-C-5','C',5,'der',3,3,1),(1410,1,5,'PA-C-7','C',7,'der',4,3,1),(1411,1,5,'PA-C-9','C',9,'der',5,3,1),(1412,1,5,'PA-C-11','C',11,'der',6,3,1),(1413,1,5,'PA-C-13','C',13,'der',7,3,1),(1414,1,5,'PA-C-15','C',15,'der',8,3,1),(1415,1,5,'PA-C-17','C',17,'der',9,3,1),(1416,1,5,'PA-D-16','D',16,'izq',1,4,1),(1417,1,5,'PA-D-14','D',14,'izq',2,4,1),(1418,1,5,'PA-D-12','D',12,'izq',3,4,1),(1419,1,5,'PA-D-10','D',10,'izq',4,4,1),(1420,1,5,'PA-D-8','D',8,'izq',5,4,1),(1421,1,5,'PA-D-6','D',6,'izq',6,4,1),(1422,1,5,'PA-D-4','D',4,'izq',7,4,1),(1423,1,5,'PA-D-2','D',2,'izq',8,4,1),(1424,1,5,'PA-D-1','D',1,'der',1,4,1),(1425,1,5,'PA-D-3','D',3,'der',2,4,1),(1426,1,5,'PA-D-5','D',5,'der',3,4,1),(1427,1,5,'PA-D-7','D',7,'der',4,4,1),(1428,1,5,'PA-D-9','D',9,'der',5,4,1),(1429,1,5,'PA-D-11','D',11,'der',6,4,1),(1430,1,5,'PA-D-13','D',13,'der',7,4,1),(1431,1,5,'PA-D-15','D',15,'der',8,4,1),(1432,1,5,'PA-D-17','D',17,'der',9,4,1),(1433,1,5,'PA-E-16','E',16,'izq',1,5,1),(1434,1,5,'PA-E-14','E',14,'izq',2,5,1),(1435,1,5,'PA-E-12','E',12,'izq',3,5,1),(1436,1,5,'PA-E-10','E',10,'izq',4,5,1),(1437,1,5,'PA-E-8','E',8,'izq',5,5,1),(1438,1,5,'PA-E-6','E',6,'izq',6,5,1),(1439,1,5,'PA-E-4','E',4,'izq',7,5,1),(1440,1,5,'PA-E-2','E',2,'izq',8,5,1),(1441,1,5,'PA-E-1','E',1,'der',1,5,1),(1442,1,5,'PA-E-3','E',3,'der',2,5,1),(1443,1,5,'PA-E-5','E',5,'der',3,5,1),(1444,1,5,'PA-E-7','E',7,'der',4,5,1),(1445,1,5,'PA-E-9','E',9,'der',5,5,1),(1446,1,5,'PA-E-11','E',11,'der',6,5,1),(1447,1,5,'PA-E-13','E',13,'der',7,5,1),(1448,1,5,'PA-E-15','E',15,'der',8,5,1),(1449,1,5,'PA-F-14','F',14,'izq',1,6,1),(1450,1,5,'PA-F-12','F',12,'izq',2,6,1),(1451,1,5,'PA-F-10','F',10,'izq',3,6,1),(1452,1,5,'PA-F-8','F',8,'izq',4,6,1),(1453,1,5,'PA-F-6','F',6,'izq',5,6,1),(1454,1,5,'PA-F-4','F',4,'izq',6,6,1),(1455,1,5,'PA-F-2','F',2,'izq',7,6,1),(1456,1,5,'PA-F-1','F',1,'der',1,6,1),(1457,1,5,'PA-F-3','F',3,'der',2,6,1),(1458,1,5,'PA-F-5','F',5,'der',3,6,1),(1459,1,5,'PA-F-7','F',7,'der',4,6,1),(1460,1,5,'PA-F-9','F',9,'der',5,6,1),(1461,1,5,'PA-F-11','F',11,'der',6,6,1),(1462,1,5,'PA-F-13','F',13,'der',7,6,1),(1463,1,5,'PA-F-15','F',15,'der',8,6,1),(1464,1,5,'PA-F-17','F',17,'der',9,6,1),(1465,1,5,'PA-G-16','G',16,'izq',1,7,1),(1466,1,5,'PA-G-14','G',14,'izq',2,7,1),(1467,1,5,'PA-G-12','G',12,'izq',3,7,1),(1468,1,5,'PA-G-10','G',10,'izq',4,7,1),(1469,1,5,'PA-G-8','G',8,'izq',5,7,1),(1470,1,5,'PA-G-6','G',6,'izq',6,7,1),(1471,1,5,'PA-G-4','G',4,'izq',7,7,1),(1472,1,5,'PA-G-2','G',2,'izq',8,7,1),(1473,1,5,'PA-G-1','G',1,'der',1,7,1),(1474,1,5,'PA-G-3','G',3,'der',2,7,1),(1475,1,5,'PA-G-5','G',5,'der',3,7,1),(1476,1,5,'PA-G-7','G',7,'der',4,7,1),(1477,1,5,'PA-G-9','G',9,'der',5,7,1),(1478,1,5,'PA-G-11','G',11,'der',6,7,1),(1479,1,5,'PA-G-13','G',13,'der',7,7,1),(1480,1,5,'PA-G-15','G',15,'der',8,7,1),(1481,1,5,'PA-H-12','H',12,'izq',1,8,1),(1482,1,5,'PA-H-10','H',10,'izq',2,8,1),(1483,1,5,'PA-H-8','H',8,'izq',3,8,1),(1484,1,5,'PA-H-6','H',6,'izq',4,8,1),(1485,1,5,'PA-H-4','H',4,'izq',5,8,1),(1486,1,5,'PA-H-2','H',2,'izq',6,8,1),(1487,1,5,'PA-H-1','H',1,'der',1,8,1),(1488,1,5,'PA-H-3','H',3,'der',2,8,1),(1489,1,5,'PA-H-5','H',5,'der',3,8,1),(1490,1,5,'PA-H-7','H',7,'der',4,8,1),(1491,1,5,'PA-H-9','H',9,'der',5,8,1),(1492,1,5,'PA-H-11','H',11,'der',6,8,1),(1493,1,5,'PA-H-13','H',13,'der',7,8,1),(1494,1,5,'PA-H-15','H',15,'der',8,8,1);
/*!40000 ALTER TABLE `escenario_butacas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `escenario_sectores`
--

DROP TABLE IF EXISTS `escenario_sectores`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `escenario_sectores` (
  `id` int NOT NULL AUTO_INCREMENT,
  `escenario_id` int NOT NULL,
  `codigo` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nombre` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nivel` enum('baja','palco','alta','general') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'baja',
  `precio_base` decimal(10,2) NOT NULL DEFAULT '0.00',
  `color_hex` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '#9B1C2E',
  `orden` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_escenario_sector_codigo` (`escenario_id`,`codigo`),
  KEY `idx_sectores_orden` (`escenario_id`,`orden`),
  CONSTRAINT `fk_sectores_escenario` FOREIGN KEY (`escenario_id`) REFERENCES `escenarios` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `escenario_sectores`
--

LOCK TABLES `escenario_sectores` WRITE;
/*!40000 ALTER TABLE `escenario_sectores` DISABLE KEYS */;
INSERT INTO `escenario_sectores` VALUES (1,1,'PB','Platea Baja','baja',80.00,'#9B1C2E',1),(2,1,'PC','Palco Central','palco',120.00,'#C99A2E',2),(3,1,'PLI','Palco Izquierdo','palco',100.00,'#7C2D12',3),(4,1,'PLD','Palco Derecho','palco',100.00,'#7C2D12',4),(5,1,'PA','Platea Alta','alta',50.00,'#1E3A5F',5);
/*!40000 ALTER TABLE `escenario_sectores` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `escenarios`
--

DROP TABLE IF EXISTS `escenarios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `escenarios` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `direccion` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ciudad` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Cochabamba',
  `modo` enum('numerado','general') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'numerado',
  `capacidad_total` int NOT NULL DEFAULT '0',
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `creado_en` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `escenarios`
--

LOCK TABLES `escenarios` WRITE;
/*!40000 ALTER TABLE `escenarios` DISABLE KEYS */;
INSERT INTO `escenarios` VALUES (1,'Teatro José María Achá','Calle España entre Heroínas y Colombia','Cochabamba','numerado',481,1,'2026-12-21 16:18:42');
/*!40000 ALTER TABLE `escenarios` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `funcion_precios_sector`
--

DROP TABLE IF EXISTS `funcion_precios_sector`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `funcion_precios_sector` (
  `id` int NOT NULL AUTO_INCREMENT,
  `funcion_id` int NOT NULL,
  `sector_id` int NOT NULL,
  `precio` decimal(10,2) NOT NULL DEFAULT '0.00',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_funcion_sector` (`funcion_id`,`sector_id`),
  KEY `idx_fps_sector` (`sector_id`),
  CONSTRAINT `fk_fps_funcion` FOREIGN KEY (`funcion_id`) REFERENCES `funciones` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_fps_sector` FOREIGN KEY (`sector_id`) REFERENCES `escenario_sectores` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `funcion_precios_sector`
--

LOCK TABLES `funcion_precios_sector` WRITE;
/*!40000 ALTER TABLE `funcion_precios_sector` DISABLE KEYS */;
INSERT INTO `funcion_precios_sector` VALUES (1,7,1,80.00),(2,7,2,120.00),(3,7,3,100.00),(4,7,4,100.00),(5,7,5,50.00),(6,9,1,80.00),(7,9,2,60.00),(8,9,3,100.00),(9,9,4,100.00),(10,9,5,50.00);
/*!40000 ALTER TABLE `funcion_precios_sector` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `funciones`
--

DROP TABLE IF EXISTS `funciones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `funciones` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `fecha` datetime NOT NULL,
  `lugar` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci,
  `escenario_id` int DEFAULT NULL,
  `taquilla_activa` tinyint(1) NOT NULL DEFAULT '0',
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `creado_en` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_funciones_fecha` (`fecha`),
  KEY `idx_funciones_escenario` (`escenario_id`),
  CONSTRAINT `fk_funciones_escenario` FOREIGN KEY (`escenario_id`) REFERENCES `escenarios` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `funciones`
--

LOCK TABLES `funciones` WRITE;
/*!40000 ALTER TABLE `funciones` DISABLE KEYS */;
INSERT INTO `funciones` VALUES (3,'Boda','2026-02-21 14:47:00','Salón de eventos La Terraza','',NULL,0,1,'2026-02-18 22:47:28'),(4,'Prueba','2026-02-20 23:53:00','Mi casita','Este evento es de prueba',NULL,0,1,'2026-02-19 03:49:48'),(5,'Majito','2026-03-11 19:30:00','Teatro José María Achá','',1,0,1,'2026-03-06 05:43:43'),(6,'Danza Panamá','2026-04-15 00:00:00','Panamá','Solo Alejandra y Paolo',NULL,0,1,'2026-03-06 05:53:05'),(7,'Gala Folclórica Aniversario BFC','2027-01-20 19:30:00','Teatro José María Achá','Presentación de gala con el repertorio nacional del Ballet Folclórico de Cochabamba.',1,1,0,'2026-12-21 16:18:42'),(8,'Irlandes','2026-11-28 18:00:00','Colegio Irlandés','',NULL,0,1,'2026-12-02 22:20:33'),(9,'Funcion prueba','2027-01-30 22:00:00','','',1,1,1,'2026-12-31 02:00:30');
/*!40000 ALTER TABLE `funciones` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ordenes_taquilla`
--

DROP TABLE IF EXISTS `ordenes_taquilla`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ordenes_taquilla` (
  `id` int NOT NULL AUTO_INCREMENT,
  `codigo_reserva` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `funcion_id` int NOT NULL,
  `cliente_nombre` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `cliente_telefono` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `cliente_email` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `total` decimal(10,2) NOT NULL DEFAULT '0.00',
  `estado` enum('pendiente','confirmada','cancelada','expirada') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pendiente',
  `notas` text COLLATE utf8mb4_unicode_ci,
  `creado_en` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ordenes_codigo_reserva` (`codigo_reserva`),
  KEY `idx_ordenes_funcion` (`funcion_id`),
  KEY `idx_ordenes_estado` (`estado`),
  CONSTRAINT `fk_ordenes_funcion` FOREIGN KEY (`funcion_id`) REFERENCES `funciones` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ordenes_taquilla`
--

LOCK TABLES `ordenes_taquilla` WRITE;
/*!40000 ALTER TABLE `ordenes_taquilla` DISABLE KEYS */;
/*!40000 ALTER TABLE `ordenes_taquilla` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pagos`
--

DROP TABLE IF EXISTS `pagos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pagos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `orden_id` int NOT NULL,
  `metodo` enum('reserva_manual','qr_simple','tigo_money','tarjeta','efectivo') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'reserva_manual',
  `monto` decimal(10,2) NOT NULL DEFAULT '0.00',
  `estado` enum('pendiente','aprobado','rechazado') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pendiente',
  `referencia_pasarela` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `comprobante_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `creado_en` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pagos_orden` (`orden_id`),
  KEY `idx_pagos_estado` (`estado`),
  CONSTRAINT `fk_pagos_orden` FOREIGN KEY (`orden_id`) REFERENCES `ordenes_taquilla` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pagos`
--

LOCK TABLES `pagos` WRITE;
/*!40000 ALTER TABLE `pagos` DISABLE KEYS */;
/*!40000 ALTER TABLE `pagos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `prestamo_lotes`
--

DROP TABLE IF EXISTS `prestamo_lotes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `prestamo_lotes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `bailarin_id` int NOT NULL,
  `funcion_id` int NOT NULL,
  `danza_id` int DEFAULT NULL,
  `observaciones` text COLLATE utf8mb4_unicode_ci,
  `estado` enum('pendiente','parcial','aprobado','rechazado','devuelto') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pendiente',
  `fecha_solicitud` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_lotes_bailarin` (`bailarin_id`),
  KEY `idx_lotes_funcion` (`funcion_id`),
  KEY `idx_lotes_danza` (`danza_id`),
  CONSTRAINT `fk_lotes_bailarin` FOREIGN KEY (`bailarin_id`) REFERENCES `bailarines` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_lotes_danza` FOREIGN KEY (`danza_id`) REFERENCES `danzas` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_lotes_funcion` FOREIGN KEY (`funcion_id`) REFERENCES `funciones` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `prestamo_lotes`
--

LOCK TABLES `prestamo_lotes` WRITE;
/*!40000 ALTER TABLE `prestamo_lotes` DISABLE KEYS */;
/*!40000 ALTER TABLE `prestamo_lotes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `prestamos`
--

DROP TABLE IF EXISTS `prestamos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `prestamos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `lote_id` int DEFAULT NULL,
  `bailarin_id` int NOT NULL,
  `vestuario_id` int NOT NULL,
  `funcion_id` int NOT NULL,
  `cantidad` int NOT NULL DEFAULT '1',
  `fecha_solicitud` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fecha_devolucion` datetime DEFAULT NULL,
  `estado` enum('pendiente','aprobado','rechazado','devuelto') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pendiente',
  `observaciones` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  KEY `idx_prestamos_lote` (`lote_id`),
  KEY `idx_prestamos_bailarin` (`bailarin_id`),
  KEY `idx_prestamos_vestuario` (`vestuario_id`),
  KEY `idx_prestamos_funcion` (`funcion_id`),
  KEY `idx_prestamos_estado` (`estado`),
  CONSTRAINT `fk_prestamos_bailarin` FOREIGN KEY (`bailarin_id`) REFERENCES `bailarines` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_prestamos_funcion` FOREIGN KEY (`funcion_id`) REFERENCES `funciones` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_prestamos_lote` FOREIGN KEY (`lote_id`) REFERENCES `prestamo_lotes` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_prestamos_vestuario` FOREIGN KEY (`vestuario_id`) REFERENCES `vestuarios` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=209 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `prestamos`
--

LOCK TABLES `prestamos` WRITE;
/*!40000 ALTER TABLE `prestamos` DISABLE KEYS */;
INSERT INTO `prestamos` VALUES (6,NULL,5,4,3,1,'2026-02-20 01:33:09','2026-12-02 18:30:51','devuelto','4'),(7,NULL,5,15,3,1,'2026-02-20 01:33:52','2026-12-02 18:30:51','devuelto','Celeste'),(8,NULL,5,16,3,1,'2026-02-20 01:34:01','2026-12-02 18:30:51','devuelto','Tumbo'),(9,NULL,4,12,3,1,'2026-02-20 01:36:14','2026-12-02 18:30:51','devuelto',''),(10,NULL,4,14,3,1,'2026-02-20 01:36:44','2026-12-02 18:30:51','devuelto',''),(11,NULL,4,14,3,1,'2026-02-20 01:36:49','2026-12-02 18:30:51','devuelto',''),(12,NULL,4,14,3,1,'2026-02-20 01:36:52','2026-12-02 18:30:51','devuelto',''),(13,NULL,4,14,3,1,'2026-02-20 01:36:56','2026-12-02 18:30:51','devuelto',''),(14,NULL,4,8,3,1,'2026-02-20 01:37:09','2026-12-02 18:30:51','devuelto',''),(15,NULL,4,8,3,1,'2026-02-20 01:37:32','2026-02-19 17:38:19','devuelto',''),(16,NULL,4,8,3,1,'2026-02-20 01:38:29','2026-02-19 21:21:33','devuelto',''),(17,NULL,4,8,3,1,'2026-02-20 01:38:47','2026-12-02 18:30:51','devuelto',''),(18,NULL,11,9,3,1,'2026-02-20 05:18:20','2026-12-02 18:30:51','devuelto',''),(19,NULL,13,4,3,1,'2026-02-20 05:18:31','2026-12-02 18:30:51','devuelto','Sin número CN'),(20,NULL,11,14,3,1,'2026-02-20 05:18:36','2026-12-02 18:30:51','devuelto',''),(21,NULL,12,15,3,1,'2026-02-20 05:19:08','2026-12-02 18:30:51','devuelto','Crema'),(22,NULL,12,16,3,1,'2026-02-20 05:19:14','2026-12-02 18:30:51','devuelto',''),(23,NULL,12,4,3,1,'2026-02-20 05:19:25','2026-03-06 01:56:10','devuelto',''),(24,NULL,9,4,3,1,'2026-02-20 05:19:37','2026-12-02 18:30:51','devuelto',''),(25,NULL,9,4,3,1,'2026-02-20 05:19:55','2026-02-19 21:20:36','devuelto',''),(26,NULL,14,16,3,1,'2026-02-20 05:19:55','2026-12-02 18:30:51','devuelto',''),(27,NULL,11,14,3,1,'2026-02-20 05:20:23','2026-12-02 18:30:51','devuelto',''),(28,NULL,9,5,3,1,'2026-02-20 05:20:24','2026-12-02 18:30:51','devuelto',''),(29,NULL,11,14,3,1,'2026-02-20 05:20:30','2026-12-02 18:30:51','devuelto',''),(30,NULL,9,15,3,1,'2026-02-20 05:20:47','2026-12-02 18:30:51','devuelto',''),(31,NULL,6,8,4,1,'2026-02-20 05:20:51','2026-12-02 18:30:51','devuelto','15'),(32,NULL,6,10,3,1,'2026-02-20 05:21:03','2026-12-02 18:30:51','devuelto','15'),(33,NULL,9,16,3,1,'2026-02-20 05:21:03','2026-12-02 18:30:51','devuelto',''),(34,NULL,16,4,3,1,'2026-02-20 05:21:07','2026-12-02 18:30:51','devuelto',''),(35,NULL,6,12,3,1,'2026-02-20 05:21:19','2026-12-02 18:30:51','devuelto','15'),(36,NULL,16,6,3,1,'2026-02-20 05:21:26','2026-12-02 18:30:51','devuelto',''),(37,NULL,6,14,3,1,'2026-02-20 05:21:30','2026-12-02 18:30:51','devuelto',''),(38,NULL,14,15,3,1,'2026-02-20 05:21:37','2026-12-02 18:30:51','devuelto','Blusa naranja'),(39,NULL,16,16,3,1,'2026-02-20 05:21:54','2026-12-02 18:30:51','devuelto','Azul con blanco'),(40,NULL,14,4,3,1,'2026-02-20 05:22:31','2026-12-02 18:30:51','devuelto','Negro'),(41,NULL,7,4,3,1,'2026-02-20 05:22:35','2026-12-02 18:30:51','devuelto','Talla 7, color negro'),(42,NULL,14,5,3,1,'2026-02-20 05:22:57','2026-12-02 18:30:51','devuelto','Verde'),(43,NULL,16,15,3,1,'2026-02-20 05:23:42','2026-12-02 18:30:51','devuelto','Blanca'),(44,NULL,15,4,3,1,'2026-02-20 05:24:23','2026-12-02 18:30:51','devuelto',''),(45,NULL,15,6,3,1,'2026-02-20 05:25:15','2026-12-02 18:30:51','devuelto','Fucsia'),(46,NULL,16,15,3,1,'2026-02-20 05:25:38','2026-12-02 18:30:51','devuelto','Blanca'),(47,NULL,12,4,3,1,'2026-02-20 05:25:44','2026-02-19 21:28:19','devuelto',''),(48,NULL,12,4,3,1,'2026-02-20 05:27:19','2026-12-02 18:30:51','devuelto',''),(49,NULL,6,14,3,1,'2026-02-20 05:27:25','2026-12-02 18:30:51','devuelto',''),(50,NULL,6,14,3,1,'2026-02-20 05:27:41','2026-12-02 18:30:51','devuelto',''),(51,NULL,11,14,3,1,'2026-02-20 05:27:54','2026-02-19 21:28:40','devuelto',''),(52,NULL,11,14,3,1,'2026-02-20 05:28:51','2026-12-02 18:30:51','devuelto',''),(53,NULL,5,43,5,1,'2026-03-06 05:44:15',NULL,'aprobado',''),(54,NULL,6,42,5,1,'2026-03-06 05:50:25',NULL,'aprobado',''),(55,NULL,16,28,5,1,'2026-03-06 05:53:09','2026-03-06 01:53:41','devuelto',''),(56,NULL,16,28,5,1,'2026-03-06 06:01:44','2026-03-06 02:04:39','devuelto','Unico'),(57,NULL,16,29,5,1,'2026-03-06 06:01:58','2026-03-06 02:04:49','devuelto','Unico'),(58,NULL,16,28,5,1,'2026-03-06 06:02:06',NULL,'aprobado',''),(59,NULL,16,29,5,1,'2026-03-06 06:03:00',NULL,'aprobado','Única'),(60,NULL,16,30,5,1,'2026-03-06 06:03:10',NULL,'aprobado','Única'),(61,NULL,16,31,5,1,'2026-03-06 06:03:20',NULL,'aprobado','Única'),(62,NULL,16,28,5,1,'2026-03-06 06:03:54',NULL,'aprobado','Única'),(63,NULL,9,40,5,1,'2026-03-06 06:09:33',NULL,'aprobado','Color tumbo'),(64,NULL,9,41,5,1,'2026-03-06 06:09:59',NULL,'aprobado','Color celeste'),(65,NULL,9,43,5,1,'2026-03-06 06:10:55',NULL,'aprobado','Solo fustes color verde'),(66,NULL,9,103,8,1,'2026-12-02 22:18:55',NULL,'aprobado','Saya - Manta'),(67,NULL,9,102,8,1,'2026-12-02 22:18:55',NULL,'aprobado','Saya - Blusa'),(68,NULL,9,101,8,1,'2026-12-02 22:18:55',NULL,'aprobado','Saya - Pollera'),(69,NULL,9,4,8,1,'2026-12-02 22:18:55',NULL,'aprobado','Tinku - Almilla'),(70,NULL,10,24,8,1,'2026-12-02 22:18:55',NULL,'aprobado','Caporales - Blusa corsé'),(71,NULL,10,25,8,1,'2026-12-02 22:18:55',NULL,'aprobado','Caporales - Pollera, tullmas y sombrero'),(72,NULL,10,26,8,1,'2026-12-02 22:18:55',NULL,'aprobado','Caporales - Tacos'),(73,NULL,10,4,8,1,'2026-12-02 22:18:55',NULL,'aprobado','Tinkuy - Almilla 6'),(74,NULL,10,102,8,1,'2026-12-02 22:18:55',NULL,'aprobado','Saya - Blusa 6'),(75,NULL,10,101,8,1,'2026-12-02 22:18:55',NULL,'aprobado','Saya - Pollera'),(76,NULL,10,103,8,1,'2026-12-02 22:18:55',NULL,'aprobado','Saya - Manta'),(77,NULL,10,106,8,1,'2026-12-02 22:18:55',NULL,'aprobado','Salay'),(78,NULL,7,4,8,1,'2026-12-02 22:18:55',NULL,'aprobado','Tinkuy - Almilla 7'),(79,NULL,7,102,8,1,'2026-12-02 22:18:55',NULL,'aprobado','Saya - Blusa'),(80,NULL,7,101,8,1,'2026-12-02 22:18:55',NULL,'aprobado','Saya - Pollera'),(81,NULL,14,15,8,1,'2026-12-02 22:18:55',NULL,'aprobado','Cochabamba elegante Tumbo - Blusa'),(82,NULL,14,16,8,1,'2026-12-02 22:18:55',NULL,'aprobado','Cochabamba elegante Tumbo - Pollera y tullmas'),(83,NULL,14,102,8,1,'2026-12-02 22:18:55',NULL,'aprobado','Saya - Blusa'),(84,NULL,14,103,8,1,'2026-12-02 22:18:55',NULL,'aprobado','Saya - Manta guinda'),(85,NULL,14,101,8,1,'2026-12-02 22:18:55',NULL,'aprobado','Saya - Pollera'),(86,NULL,14,4,8,1,'2026-12-02 22:18:55',NULL,'aprobado','Tinkuy - Almilla'),(87,NULL,14,6,8,1,'2026-12-02 22:18:55',NULL,'aprobado','Tinkuy - Aguayo'),(88,NULL,6,104,8,1,'2026-12-02 22:18:55',NULL,'aprobado','Saya - Camisa/Blusa'),(89,NULL,6,105,8,1,'2026-12-02 22:18:55',NULL,'aprobado','Saya - Faja'),(90,NULL,6,107,8,1,'2026-12-02 22:18:55',NULL,'aprobado','Salay'),(91,NULL,6,10,8,1,'2026-12-02 22:18:55',NULL,'aprobado','Tinku - Pantalón blanco'),(92,NULL,6,8,8,1,'2026-12-02 22:18:55',NULL,'aprobado','Tinku - Lluchu'),(93,NULL,6,22,8,1,'2026-12-02 22:18:55',NULL,'aprobado','Caporales - Botas, pantalón, sombrero y faja'),(94,NULL,6,23,8,1,'2026-12-02 22:18:55',NULL,'aprobado','Caporales - Chaqueta'),(95,NULL,4,105,8,1,'2026-12-02 22:18:55',NULL,'aprobado','Saya - Faja'),(96,NULL,4,22,8,1,'2026-12-02 22:18:55',NULL,'aprobado','Caporales - Botas, pantalón, sombrero y faja'),(97,NULL,4,23,8,1,'2026-12-02 22:18:55',NULL,'aprobado','Caporales - Chaqueta'),(98,NULL,4,107,8,1,'2026-12-02 22:18:55',NULL,'aprobado','Salay MG'),(99,NULL,4,8,8,1,'2026-12-02 22:18:55',NULL,'aprobado','Tinkuy - Lluchu'),(100,NULL,4,10,8,1,'2026-12-02 22:18:55',NULL,'aprobado','Tinkuy - Pantalón'),(101,NULL,12,24,8,1,'2026-12-02 22:18:55',NULL,'aprobado','Caporales - Blusa corsé'),(102,NULL,12,25,8,1,'2026-12-02 22:18:55',NULL,'aprobado','Caporales - Pollera, tullmas y sombrero'),(103,NULL,12,26,8,1,'2026-12-02 22:18:55',NULL,'aprobado','Caporales - Tacos'),(104,NULL,12,4,8,1,'2026-12-02 22:18:55',NULL,'aprobado','Tinkuy - Almilla'),(105,NULL,12,102,8,1,'2026-12-02 22:18:55',NULL,'aprobado','Saya - Blusa'),(106,NULL,12,101,8,1,'2026-12-02 22:18:55',NULL,'aprobado','Saya - Pollera'),(107,NULL,12,103,8,1,'2026-12-02 22:18:55',NULL,'aprobado','Saya - Manta guinda'),(108,NULL,12,106,8,1,'2026-12-02 22:18:55',NULL,'aprobado','Salay'),(109,NULL,5,15,8,1,'2026-12-02 22:18:55',NULL,'aprobado','Cochabamba elegante Tumbo - Blusa'),(110,NULL,5,16,8,1,'2026-12-02 22:18:55',NULL,'aprobado','Cochabamba elegante Tumbo - Pollera y tullmas'),(111,NULL,5,24,8,1,'2026-12-02 22:18:55',NULL,'aprobado','Caporales - Blusa corsé'),(112,NULL,5,25,8,1,'2026-12-02 22:18:55',NULL,'aprobado','Caporales - Pollera, tullmas y sombrero'),(113,NULL,5,26,8,1,'2026-12-02 22:18:55',NULL,'aprobado','Caporales - Tacos'),(114,NULL,5,102,8,1,'2026-12-02 22:18:55',NULL,'aprobado','Saya - Blusa'),(115,NULL,5,101,8,1,'2026-12-02 22:18:55',NULL,'aprobado','Saya - Pollera'),(116,NULL,5,103,8,1,'2026-12-02 22:18:55',NULL,'aprobado','Saya - Manta guinda (1/2)'),(117,NULL,5,103,8,1,'2026-12-02 22:18:55',NULL,'aprobado','Saya - Manta guinda (2/2)'),(118,NULL,5,4,8,1,'2026-12-02 22:18:55',NULL,'aprobado','Tinkuy - Almilla'),(119,NULL,5,5,8,1,'2026-12-02 22:18:55',NULL,'aprobado','Tinkuy - Faja / Chumpi con chuspas'),(120,NULL,5,106,8,1,'2026-12-02 22:18:55',NULL,'aprobado','Salay'),(121,NULL,20,9,8,1,'2026-12-03 00:42:31',NULL,'aprobado','Tinkuy - Pantalón negro'),(122,NULL,20,13,8,1,'2026-12-03 00:42:31',NULL,'aprobado','Tinkuy - Faja a cuadros'),(123,NULL,20,107,8,1,'2026-12-03 00:42:31',NULL,'aprobado','Salay'),(124,NULL,20,104,8,1,'2026-12-03 00:42:31',NULL,'aprobado','Saya - Camisa'),(125,NULL,20,105,8,1,'2026-12-03 00:42:31',NULL,'aprobado','Saya - Chumpi ancho'),(126,NULL,11,22,8,1,'2026-12-03 00:42:31',NULL,'aprobado','Caporales - Botas, pantalón, sombrero y faja'),(127,NULL,11,23,8,1,'2026-12-03 00:42:31',NULL,'aprobado','Caporales - Chaqueta'),(128,NULL,11,107,8,1,'2026-12-03 00:42:31',NULL,'aprobado','Salay'),(129,NULL,11,9,8,1,'2026-12-03 00:42:31',NULL,'aprobado','Tinkuy - Pantalón negro'),(130,NULL,11,13,8,1,'2026-12-03 00:42:31',NULL,'aprobado','Tinkuy - Faja a cuadros'),(131,NULL,11,14,8,1,'2026-12-03 00:42:31',NULL,'aprobado','Tinkuy - Faja adicional'),(132,NULL,21,24,8,1,'2026-12-03 00:42:31',NULL,'aprobado','Caporales - Blusa corsé'),(133,NULL,21,25,8,1,'2026-12-03 00:42:31',NULL,'aprobado','Caporales - Pollera, tullmas y sombrero'),(134,NULL,21,15,8,1,'2026-12-03 00:42:31',NULL,'aprobado','Cochabamba traje elegante azul y celeste - Blusa'),(135,NULL,21,16,8,1,'2026-12-03 00:42:31',NULL,'aprobado','Cochabamba traje elegante azul y celeste - Pollera y tullmas'),(136,NULL,23,4,8,1,'2026-12-03 00:42:31',NULL,'aprobado','Tinkuy - Almilla'),(137,NULL,23,5,8,1,'2026-12-03 00:42:31',NULL,'aprobado','Tinkuy - Chuspas'),(138,NULL,23,6,8,1,'2026-12-03 00:42:31',NULL,'aprobado','Tinkuy - Aguayo (por confirmar)'),(139,NULL,22,4,8,1,'2026-12-03 00:42:31',NULL,'aprobado','Tinkuy - Almilla'),(140,NULL,22,5,8,1,'2026-12-03 00:42:31',NULL,'aprobado','Tinkuy - Faja con chuspas'),(141,NULL,22,6,8,1,'2026-12-03 00:42:31',NULL,'aprobado','Tinkuy - Aguayo'),(142,NULL,25,22,8,1,'2026-12-03 00:42:31',NULL,'aprobado','Caporales - Botas, pantalón, sombrero y faja'),(143,NULL,25,23,8,1,'2026-12-03 00:42:31',NULL,'aprobado','Caporales - Chaqueta'),(144,NULL,9,108,8,1,'2026-12-03 01:00:04',NULL,'aprobado','Color guindo'),(145,NULL,9,111,8,1,'2026-12-03 01:00:04',NULL,'aprobado','Color morado'),(146,NULL,9,110,8,1,'2026-12-03 01:00:04',NULL,'aprobado','Color morado'),(147,NULL,9,115,8,1,'2026-12-03 01:00:04',NULL,'aprobado','Oriente'),(148,NULL,10,108,8,1,'2026-12-03 01:00:04',NULL,'aprobado','Color celeste (china)'),(149,NULL,10,111,8,1,'2026-12-03 01:00:04',NULL,'aprobado','Color azul'),(150,NULL,10,110,8,1,'2026-12-03 01:00:04',NULL,'aprobado','Color azul'),(151,NULL,10,115,8,1,'2026-12-03 01:00:04',NULL,'aprobado','Oriente - Color amarillo'),(152,NULL,21,108,8,1,'2026-12-03 01:00:04',NULL,'aprobado','Color rosado'),(153,NULL,21,111,8,1,'2026-12-03 01:00:04',NULL,'aprobado','Color verde'),(154,NULL,21,110,8,1,'2026-12-03 01:00:04',NULL,'aprobado','Color verde'),(155,NULL,21,115,8,1,'2026-12-03 01:00:04',NULL,'aprobado','Oriente'),(156,NULL,21,116,8,1,'2026-12-03 01:00:04',NULL,'aprobado','Oriente'),(157,NULL,23,111,8,1,'2026-12-03 01:00:04',NULL,'aprobado','Color naranja'),(158,NULL,23,110,8,1,'2026-12-03 01:00:04',NULL,'aprobado','Color amarilla'),(159,NULL,23,115,8,1,'2026-12-03 01:00:04',NULL,'aprobado','Oriente - Color beige'),(160,NULL,23,116,8,1,'2026-12-03 01:00:04',NULL,'aprobado','Oriente'),(161,NULL,22,111,8,1,'2026-12-03 01:00:04',NULL,'aprobado','Color naranja'),(162,NULL,22,110,8,1,'2026-12-03 01:00:04',NULL,'aprobado','Color blanca'),(163,NULL,22,115,8,1,'2026-12-03 01:00:04',NULL,'aprobado','Oriente'),(164,NULL,14,108,8,1,'2026-12-03 01:00:04',NULL,'aprobado','Color verde'),(165,NULL,6,113,8,1,'2026-12-03 01:00:04',NULL,'aprobado','Morenada'),(166,NULL,6,109,8,1,'2026-12-03 01:00:04',NULL,'aprobado','Morenada'),(167,NULL,4,118,8,1,'2026-12-03 01:00:04',NULL,'aprobado','Saya'),(168,NULL,4,114,8,1,'2026-12-03 01:00:04',NULL,'aprobado','Talla/N° 11'),(169,NULL,12,115,8,1,'2026-12-03 01:00:04',NULL,'aprobado','Oriente - Color rojo'),(170,NULL,12,116,8,1,'2026-12-03 01:00:04',NULL,'aprobado','Oriente'),(171,NULL,12,117,8,1,'2026-12-03 01:00:04',NULL,'aprobado','Oriente'),(172,NULL,12,111,8,1,'2026-12-03 01:00:04',NULL,'aprobado','Color rojo'),(173,NULL,12,110,8,1,'2026-12-03 01:00:04',NULL,'aprobado','Color rojo'),(174,NULL,12,108,8,1,'2026-12-03 01:00:04',NULL,'aprobado','Color guindo'),(175,NULL,24,109,8,1,'2026-12-03 01:00:04',NULL,'aprobado','Color guindo'),(176,NULL,24,113,8,1,'2026-12-03 01:00:04',NULL,'aprobado','Color café'),(177,NULL,26,112,8,1,'2026-12-03 01:00:04',NULL,'aprobado','Cochabamba'),(178,NULL,26,109,8,1,'2026-12-03 01:00:04',NULL,'aprobado','Color verde'),(179,NULL,26,113,8,1,'2026-12-03 01:00:04',NULL,'aprobado','Color café'),(180,NULL,5,115,8,1,'2026-12-03 01:00:04',NULL,'aprobado','Oriente - Color verde'),(181,NULL,5,116,8,1,'2026-12-03 01:00:04',NULL,'aprobado','Oriente (1/2)'),(182,NULL,5,116,8,1,'2026-12-03 01:00:04',NULL,'aprobado','Oriente (2/2)'),(183,NULL,5,108,8,1,'2026-12-03 01:00:04',NULL,'aprobado','Color rosado'),(184,NULL,27,109,8,1,'2026-12-03 01:02:30',NULL,'aprobado','Color verde'),(185,NULL,27,22,8,1,'2026-12-03 01:02:30',NULL,'aprobado','Caporales - Botas, pantalón, sombrero y faja'),(186,NULL,27,23,8,1,'2026-12-03 01:02:30',NULL,'aprobado','Caporales - Chaqueta'),(187,NULL,27,9,8,1,'2026-12-03 01:02:30',NULL,'aprobado','Tinkuy - Pantalón negro'),(188,NULL,27,13,8,1,'2026-12-03 01:02:30',NULL,'aprobado','Tinkuy - Faja a cuadros 15'),(189,NULL,28,111,8,1,'2026-12-03 01:02:30',NULL,'aprobado','Color verde'),(190,NULL,28,110,8,1,'2026-12-03 01:02:30',NULL,'aprobado','Color verde'),(191,NULL,28,115,8,1,'2026-12-03 01:02:30',NULL,'aprobado','Oriente'),(192,NULL,28,108,8,1,'2026-12-03 01:02:30',NULL,'aprobado','Color rosado'),(193,NULL,28,4,8,1,'2026-12-03 01:02:30',NULL,'aprobado','Tinkuy - Almilla'),(194,NULL,28,6,8,1,'2026-12-03 01:02:30',NULL,'aprobado','Tinkuy - Aguayo'),(195,NULL,28,5,8,1,'2026-12-03 01:02:30',NULL,'aprobado','Tinkuy - Faja / Chumpi con chuspas'),(196,NULL,29,22,8,1,'2026-12-03 01:02:30',NULL,'aprobado','Caporales - Botas, pantalón, sombrero y faja'),(197,NULL,29,23,8,1,'2026-12-03 01:02:30',NULL,'aprobado','Caporales - Chaqueta'),(198,NULL,29,109,8,1,'2026-12-03 01:02:30',NULL,'aprobado','Color verde'),(199,NULL,29,113,8,1,'2026-12-03 01:02:30',NULL,'aprobado','Morenada'),(200,NULL,29,119,8,1,'2026-12-03 01:02:30',NULL,'aprobado','Chaco / Chacarera'),(201,NULL,29,120,8,1,'2026-12-03 01:02:30',NULL,'aprobado','Color roja'),(202,NULL,29,10,8,1,'2026-12-03 01:02:30',NULL,'aprobado','Tinkuy - Pantalón blanco'),(203,NULL,29,12,8,1,'2026-12-03 01:02:30',NULL,'aprobado','Tinkuy - Faja morada'),(204,NULL,29,13,8,1,'2026-12-03 01:02:30',NULL,'aprobado','Tinkuy - Faja adicional (1/3)'),(205,NULL,29,13,8,1,'2026-12-03 01:02:30',NULL,'aprobado','Tinkuy - Faja adicional (2/3)'),(206,NULL,29,13,8,1,'2026-12-03 01:02:30',NULL,'aprobado','Tinkuy - Faja adicional (3/3)'),(207,NULL,27,113,8,1,'2026-11-27 01:12:23',NULL,'aprobado',''),(208,NULL,9,116,8,1,'2026-11-27 01:13:22',NULL,'aprobado','');
/*!40000 ALTER TABLE `prestamos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `vestuarios`
--

DROP TABLE IF EXISTS `vestuarios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `vestuarios` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipo` enum('prenda','calzado','accesorio') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'prenda',
  `genero` enum('Hombre','Mujer','Unisex') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Unisex',
  `talla` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `color` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `descripcion` text COLLATE utf8mb4_unicode_ci,
  `cantidad_total` int NOT NULL DEFAULT '1',
  `cantidad_disponible` int NOT NULL DEFAULT '1',
  `imagen` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `creado_en` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_vestuarios_tipo_genero` (`tipo`,`genero`),
  KEY `idx_vestuarios_activo` (`activo`)
) ENGINE=InnoDB AUTO_INCREMENT=123 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `vestuarios`
--

LOCK TABLES `vestuarios` WRITE;
/*!40000 ALTER TABLE `vestuarios` DISABLE KEYS */;
INSERT INTO `vestuarios` VALUES (4,'Almillas','prenda','Mujer','Única','','',11,2,NULL,1,'2026-02-20 00:47:15'),(5,'Chumpis con chuspas','accesorio','Mujer','Única','','',10,6,NULL,1,'2026-02-20 00:47:49'),(6,'Aguayo','accesorio','Unisex','Única','','',15,11,NULL,1,'2026-02-20 00:48:20'),(7,'Sombrero de oveja','accesorio','Unisex','Única','','',20,20,NULL,1,'2026-02-20 00:48:49'),(8,'Lluchus (chulo grueso)','accesorio','Hombre','Única','','',6,4,NULL,1,'2026-02-20 00:51:09'),(9,'Pantalón de bayeta','prenda','Hombre','Única','Negro','',4,1,NULL,1,'2026-02-20 00:52:22'),(10,'Pantalón de bayeta','prenda','Hombre','Única','Blanco','',4,1,NULL,1,'2026-02-20 00:52:42'),(11,'Camisa de tocuyo','prenda','Hombre','Única','','',3,3,NULL,1,'2026-02-20 00:53:49'),(12,'Faja Tinku','accesorio','Hombre','Única','Morado','',4,3,NULL,1,'2026-02-20 00:54:34'),(13,'Faja Tinku','accesorio','Hombre','Única','A cuadros','',4,0,NULL,1,'2026-02-20 00:55:17'),(14,'Chalinas Tinku','accesorio','Unisex','','','',18,17,NULL,1,'2026-02-20 00:56:05'),(15,'Blusa de encaje Cochabamba','prenda','Mujer','Única','','',6,3,NULL,1,'2026-02-20 00:57:11'),(16,'Pollera elegante Cochabamba y tullmas','prenda','Mujer','Única','','',6,3,NULL,1,'2026-02-20 00:57:49'),(17,'Mantas de encaje','accesorio','Mujer','Única','','',2,2,NULL,1,'2026-02-20 00:58:33'),(18,'Manta','accesorio','Mujer','Única','Blanca','',2,2,NULL,1,'2026-02-20 00:58:53'),(19,'Manta','accesorio','Mujer','Única','Guinda','',2,2,NULL,1,'2026-02-20 00:59:08'),(20,'Manta','accesorio','Mujer','Única','Ploma','',2,2,NULL,1,'2026-02-20 00:59:22'),(21,'Camisa de tocuyo','prenda','Mujer','','','',5,5,NULL,1,'2026-02-20 01:07:38'),(22,'Caporales botas, pantalón, sombrero y faja','prenda','Hombre','Única','','Conjunto masculino con botas y accesorios',10,4,NULL,1,'2026-02-20 01:18:55'),(23,'Caporales chaqueta','prenda','Hombre','Única','','',10,4,NULL,1,'2026-02-20 01:20:58'),(24,'Caporales blusa corsé','prenda','Mujer','','','',10,6,NULL,1,'2026-02-20 01:22:04'),(25,'Caporales pollera, tullmas y sombrero','prenda','Mujer','10','','',10,6,NULL,1,'2026-02-20 01:23:08'),(26,'Caporal tacos','calzado','Mujer','','','',10,7,NULL,1,'2026-02-20 01:23:32'),(27,'Pantalones Oriente','prenda','Hombre','','Blanco','',2,2,NULL,1,'2026-02-20 01:25:35'),(28,'Pujllay acsu','prenda','Mujer','','','',6,4,NULL,1,'2026-03-06 03:59:54'),(29,'Pujllay almilla','prenda','Mujer','','','',6,5,NULL,1,'2026-03-06 04:00:10'),(30,'Pujllay sombrero','accesorio','Mujer','','','',6,5,NULL,1,'2026-03-06 04:00:24'),(31,'Pujllay cintas con monedas','accesorio','Mujer','','','',6,5,NULL,1,'2026-03-06 04:00:46'),(32,'Pujllay topos','accesorio','Mujer','','','',6,6,NULL,1,'2026-03-06 04:01:03'),(33,'Pujllay saco','prenda','Hombre','','','',6,6,NULL,1,'2026-03-06 04:01:28'),(34,'Pujllay pantalón negro','prenda','Hombre','','Negro','',6,6,NULL,1,'2026-03-06 05:32:13'),(35,'Pujllay poncho','prenda','Hombre','','','',6,6,NULL,1,'2026-03-06 05:32:37'),(36,'Pañoleta fucsia','accesorio','Hombre','','Fucsia','',10,10,NULL,1,'2026-03-06 05:38:03'),(37,'Pañoleta amarilla','accesorio','Hombre','','Amarilla','',12,12,NULL,1,'2026-03-06 05:38:20'),(38,'Pujllay flores montera','accesorio','Hombre','','','',6,6,NULL,1,'2026-03-06 05:38:47'),(39,'Cofia','accesorio','Hombre','','','',6,6,NULL,1,'2026-03-06 05:39:08'),(40,'Pollera chuquisaqueña','prenda','Mujer','','','',6,5,NULL,1,'2026-03-06 05:39:58'),(41,'Blusa chuquisaqueña','prenda','Mujer','','','',6,5,NULL,1,'2026-03-06 05:40:09'),(42,'Leva','prenda','Hombre','','Negra','',6,5,NULL,1,'2026-03-06 05:40:39'),(43,'Traje cantarina','prenda','Mujer','','','3 fustes, 1 pollera, 1 blusa',4,2,NULL,1,'2026-03-06 05:41:32'),(101,'Polleras beige largas saya','prenda','Mujer','unica','beige','',8,2,'',1,'2026-12-02 22:09:33'),(102,'Blusas de saya','prenda','Mujer','','','',8,2,'',1,'2026-12-02 22:09:33'),(103,'Mantas guindas saya','prenda','Mujer','','guinda','',8,2,'',1,'2026-12-02 22:09:33'),(104,'Camisas Saya','prenda','Hombre','','','',7,5,'',1,'2026-12-02 22:09:33'),(105,'Chumpis anchos Saya','accesorio','Hombre','','','',7,4,'',1,'2026-12-02 22:09:33'),(106,'Trajes de salay (fuste, pollera, blusa, faja, sombrero y tullmas)','prenda','Mujer','','','fuste, pollera, blusa, faja, sombrero y tullmas',10,7,'',1,'2026-12-02 22:09:33'),(107,'Trajes de salay (pantalón, sombrero, faja)','prenda','Hombre','','','pantalón, sombrero, faja',5,1,'',1,'2026-12-02 22:09:33'),(108,'Traje morenada','prenda','Mujer','','','fuste, pollera, blusa, manta, sombrero y tullmas',10,3,'',1,'2026-12-03 01:00:04'),(109,'Poncho morenada','prenda','Hombre','','','',10,5,'',1,'2026-12-03 01:00:04'),(110,'Blusa antigua Cochabamba','prenda','Mujer','','','',10,3,'',1,'2026-12-03 01:00:04'),(111,'Pollera antigua Cochabamba','prenda','Mujer','','','',10,3,'',1,'2026-12-03 01:00:04'),(112,'Chaleco negro Cochabamba','prenda','Hombre','','negro','',5,4,'',1,'2026-12-03 01:00:04'),(113,'Chalina Morenada','accesorio','Hombre','','','',10,5,'',1,'2026-12-03 01:00:04'),(114,'Faja Morenada','accesorio','Hombre','','','',5,4,'',1,'2026-12-03 01:00:04'),(115,'Tipoy','prenda','Mujer','','','',10,2,'',1,'2026-12-03 01:00:04'),(116,'Abanico Oriente','accesorio','Mujer','','','',10,4,'',1,'2026-12-03 01:00:04'),(117,'Urupe','accesorio','Mujer','','','',5,4,'',1,'2026-12-03 01:00:04'),(118,'Pantalón de saya','prenda','Hombre','','','',7,6,'',1,'2026-12-03 01:00:04'),(119,'Bombacha de chacarera','prenda','Hombre','','','',10,9,'',1,'2026-12-03 01:02:29'),(120,'Pañoleta de chacarera','accesorio','Unisex','','','',10,9,'',1,'2026-12-03 01:02:29'),(121,'Camisa de chacarera','prenda','Hombre','','','',10,10,'',1,'2026-12-03 01:02:29'),(122,'Vestido de chacarera','prenda','Mujer','','','',10,10,'',1,'2026-12-03 01:02:29');
/*!40000 ALTER TABLE `vestuarios` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'BFC'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-31  2:29:44
