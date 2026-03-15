-- MySQL dump 10.13  Distrib 8.0.43, for Linux (x86_64)
--
-- Host: localhost    Database: r1-versace
-- ------------------------------------------------------
-- Server version	8.0.45-0ubuntu0.22.04.1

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
-- Table structure for table `admin_users`
--

DROP TABLE IF EXISTS `admin_users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `admin_users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nome` text COLLATE utf8mb4_general_ci NOT NULL,
  `email` text COLLATE utf8mb4_general_ci NOT NULL,
  `contato` text COLLATE utf8mb4_general_ci,
  `senha` text COLLATE utf8mb4_general_ci NOT NULL,
  `nivel` int NOT NULL DEFAULT '0',
  `status` int NOT NULL DEFAULT '0',
  `token_recover` text COLLATE utf8mb4_general_ci,
  `avatar` text COLLATE utf8mb4_general_ci,
  `2fa` text COLLATE utf8mb4_general_ci,
  `2fa_auth_login` text COLLATE utf8mb4_general_ci,
  `2fa_auth_withdraw` text COLLATE utf8mb4_general_ci,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `admin_users`
--

LOCK TABLES `admin_users` WRITE;
/*!40000 ALTER TABLE `admin_users` DISABLE KEYS */;
INSERT INTO `admin_users` VALUES (1,'Yarkan','admin@yarkan.com.br',NULL,'$2y$10$Nqva3BfGiT1/0Xzx3mteG.cnh2f/EDhRxUiQscbVC21BbG8DpR9sG',0,1,NULL,NULL,'2803','280324','280324');
/*!40000 ALTER TABLE `admin_users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `afiliados_config`
--

DROP TABLE IF EXISTS `afiliados_config`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `afiliados_config` (
  `id` int NOT NULL AUTO_INCREMENT,
  `cpaLvl1` decimal(10,2) DEFAULT NULL,
  `cpaLvl2` decimal(10,2) DEFAULT NULL,
  `cpaLvl3` decimal(10,2) DEFAULT NULL,
  `chanceCpa` decimal(5,2) DEFAULT NULL,
  `revShareFalso` decimal(5,2) DEFAULT NULL,
  `revShareLvl1` decimal(5,2) DEFAULT NULL,
  `revShareLvl2` decimal(5,2) DEFAULT NULL,
  `revShareLvl3` decimal(5,2) DEFAULT NULL,
  `minDepForCpa` decimal(10,2) DEFAULT NULL,
  `minResgate` decimal(10,2) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `afiliados_config`
--

LOCK TABLES `afiliados_config` WRITE;
/*!40000 ALTER TABLE `afiliados_config` DISABLE KEYS */;
INSERT INTO `afiliados_config` VALUES (1,10.00,5.00,2.00,1.00,0.00,20.00,10.00,5.00,20.00,50.00);
/*!40000 ALTER TABLE `afiliados_config` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `banner`
--

DROP TABLE IF EXISTS `banner`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `banner` (
  `id` int NOT NULL AUTO_INCREMENT,
  `titulo` varchar(255) NOT NULL,
  `criado_em` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `img` text NOT NULL,
  `status` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `banner`
--

LOCK TABLES `banner` WRITE;
/*!40000 ALTER TABLE `banner` DISABLE KEYS */;
INSERT INTO `banner` VALUES (1,'Banner 1','2024-06-28 18:10:47','1753663892_1752016760_IMG_0662.png',1),(2,'Banner 2','2024-06-28 18:08:02','1750744371_BANNER REGRAS DE RECARGA KING777.png',1),(3,'Banner 3','2024-06-28 18:10:47','1750708139_BANNER SUPORTE  KING777.png',1),(4,'Banner 4','2024-06-28 18:08:02','1748301677_f416c36d-250a-416c-a400-c54a0882d9602A.png',1);
/*!40000 ALTER TABLE `banner` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bau`
--

DROP TABLE IF EXISTS `bau`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bau` (
  `id` int NOT NULL AUTO_INCREMENT,
  `num` text COLLATE utf8mb4_general_ci,
  `status` varchar(20) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `token` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `is_get` tinyint(1) DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=486038 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bau`
--

LOCK TABLES `bau` WRITE;
/*!40000 ALTER TABLE `bau` DISABLE KEYS */;
INSERT INTO `bau` VALUES (486037,'','user novo','c4eb65de48dce4c3fc72817f8bf9c4e00f5478cfcf120e5dff4fbff23100a95a',0);
/*!40000 ALTER TABLE `bau` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bonus_config`
--

DROP TABLE IF EXISTS `bonus_config`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bonus_config` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nome` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `porcentagem` decimal(5,2) NOT NULL,
  `limite_usos` int DEFAULT NULL,
  `usos_atuais` int DEFAULT '0',
  `ativo` tinyint(1) DEFAULT '1',
  `data_criacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `data_expiracao` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bonus_config`
--

LOCK TABLES `bonus_config` WRITE;
/*!40000 ALTER TABLE `bonus_config` DISABLE KEYS */;
INSERT INTO `bonus_config` VALUES (1,'Bônus Primeiro Depósito 100%',100.00,1000,63,1,'2025-06-24 04:07:55',NULL);
/*!40000 ALTER TABLE `bonus_config` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bonus_historico`
--

DROP TABLE IF EXISTS `bonus_historico`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bonus_historico` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `bonus_config_id` int NOT NULL,
  `valor_depositado` decimal(10,2) NOT NULL,
  `porcentagem_aplicada` decimal(5,2) NOT NULL,
  `valor_bonus` decimal(10,2) NOT NULL,
  `data_aplicacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `bonus_config_id` (`bonus_config_id`)
) ENGINE=InnoDB AUTO_INCREMENT=64 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bonus_historico`
--

LOCK TABLES `bonus_historico` WRITE;
/*!40000 ALTER TABLE `bonus_historico` DISABLE KEYS */;
/*!40000 ALTER TABLE `bonus_historico` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bspay`
--

DROP TABLE IF EXISTS `bspay`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bspay` (
  `id` int NOT NULL,
  `url` varchar(255) DEFAULT NULL,
  `client_id` text,
  `client_secret` text,
  `atualizado` varchar(45) DEFAULT NULL,
  `ativo` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bspay`
--

LOCK TABLES `bspay` WRITE;
/*!40000 ALTER TABLE `bspay` DISABLE KEYS */;
INSERT INTO `bspay` VALUES (1,'https://api.pixupbr.com','Client ID','Client Secret','0',0);
/*!40000 ALTER TABLE `bspay` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bullspay`
--

DROP TABLE IF EXISTS `bullspay`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bullspay` (
  `id` int NOT NULL AUTO_INCREMENT,
  `client_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `client_secret` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `url` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'https://api-gateway.bullspay.com.br/',
  `ativo` tinyint(1) NOT NULL DEFAULT '0',
  `atualizado` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bullspay`
--

LOCK TABLES `bullspay` WRITE;
/*!40000 ALTER TABLE `bullspay` DISABLE KEYS */;
INSERT INTO `bullspay` VALUES (1,'BP ID','BP SECRET','https://api-gateway.bullspay.com.br/',1,1,'2025-09-05 16:52:48','2025-09-06 01:01:22');
/*!40000 ALTER TABLE `bullspay` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `config`
--

DROP TABLE IF EXISTS `config`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `config` (
  `id` int NOT NULL,
  `nome` varchar(255) COLLATE utf8mb4_bin DEFAULT NULL,
  `nome_site` mediumtext COLLATE utf8mb4_bin,
  `descricao` mediumtext COLLATE utf8mb4_bin,
  `grupoplataforma` varchar(255) COLLATE utf8mb4_bin DEFAULT NULL,
  `logo` mediumtext COLLATE utf8mb4_bin,
  `avatar` mediumtext COLLATE utf8mb4_bin,
  `telegram` mediumtext COLLATE utf8mb4_bin,
  `instagram` mediumtext COLLATE utf8mb4_bin,
  `whatsapp` mediumtext COLLATE utf8mb4_bin,
  `suporte` mediumtext COLLATE utf8mb4_bin,
  `email` varchar(45) COLLATE utf8mb4_bin DEFAULT NULL,
  `sublogo` mediumtext COLLATE utf8mb4_bin,
  `facebookads` mediumtext COLLATE utf8mb4_bin,
  `rodapelogo` text COLLATE utf8mb4_bin,
  `favicon` text COLLATE utf8mb4_bin,
  `logoapp` text COLLATE utf8mb4_bin,
  `googleAnalytics` mediumtext COLLATE utf8mb4_bin,
  `minplay` int DEFAULT NULL,
  `minsaque` double DEFAULT NULL,
  `maxsaque` int DEFAULT '1000',
  `saque_automatico` int NOT NULL,
  `rollover` int DEFAULT NULL,
  `minimo_deposito` int DEFAULT NULL,
  `mindep` mediumtext COLLATE utf8mb4_bin,
  `jackpot` int DEFAULT NULL,
  `navbar` int DEFAULT NULL,
  `numero_jackpot` int DEFAULT NULL,
  `jackpot_custom` mediumtext COLLATE utf8mb4_bin,
  `cor_padrao` varchar(45) COLLATE utf8mb4_bin NOT NULL,
  `background_padrao` varchar(50) COLLATE utf8mb4_bin DEFAULT NULL,
  `custom_css` longtext COLLATE utf8mb4_bin NOT NULL,
  `texto` varchar(45) COLLATE utf8mb4_bin NOT NULL,
  `img_seo` mediumtext COLLATE utf8mb4_bin,
  `keyword` mediumtext COLLATE utf8mb4_bin,
  `marquee` mediumtext COLLATE utf8mb4_bin,
  `status_topheader` int NOT NULL DEFAULT '0',
  `cor_topheader` varchar(48) COLLATE utf8mb4_bin DEFAULT '#ed1c24',
  `niveisbau` mediumtext COLLATE utf8mb4_bin,
  `qntsbaus` int DEFAULT NULL,
  `nvlbau` int DEFAULT NULL,
  `pessoasbau` int DEFAULT NULL,
  `tema` int DEFAULT NULL,
  `versao_app_android` mediumtext COLLATE utf8mb4_bin,
  `versao_app_ios` mediumtext COLLATE utf8mb4_bin,
  `mensagem_app` mediumtext COLLATE utf8mb4_bin,
  `link_app_android` mediumtext COLLATE utf8mb4_bin,
  `link_app_ios` mediumtext COLLATE utf8mb4_bin,
  `broadcast` mediumtext COLLATE utf8mb4_bin,
  `limite_saque` int DEFAULT '0',
  `sort_jackpot` int DEFAULT '1',
  `baixar` varchar(255) COLLATE utf8mb4_bin DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `config`
--

LOCK TABLES `config` WRITE;
/*!40000 ALTER TABLE `config` DISABLE KEYS */;
INSERT INTO `config` VALUES (1,'KING777','','Grupo F.S.','—','logo.png.webp','favicon.png','seugrupoaqui','','',NULL,'','','',NULL,'favicon.png.webp','logoapp.png','',1,2,5000,0,3,2,'10,20,30,50,100,150,200,300,400,500,1000,2000',2,1,1,NULL,'#0096DD','#010e24','','','154504365733.png','Cassino, plataforma chinesa, casa pagante','BEM VINDO A KING777, UMA PLATAFORMA DO GRUPO FS',0,'#0096dd','10,20,30,40,50',100,5,1,37,'2.5.0.1','2.5.0.1','Baixe o APP','Baixe o APP','Baixe o APP','0',5000,2,'baixar.png');
/*!40000 ALTER TABLE `config` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cupom`
--

DROP TABLE IF EXISTS `cupom`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cupom` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nome` text COLLATE utf8mb4_general_ci NOT NULL,
  `tipo` int NOT NULL DEFAULT '2',
  `valor` int NOT NULL,
  `qtd` int NOT NULL DEFAULT '0',
  `qtd_insert` int NOT NULL DEFAULT '0',
  `status` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cupom`
--

LOCK TABLES `cupom` WRITE;
/*!40000 ALTER TABLE `cupom` DISABLE KEYS */;
INSERT INTO `cupom` VALUES (1,'Bônus de Depósito',2,10,1000,5,1),(2,'Bônus de Depósito 2x',2,20,1000,10,1),(3,'Bônus de Depósito 3x',2,30,1000,15,1),(4,'Bônus de Depósito 4x',2,40,1000,20,1),(5,'Bônus de Depósito 5x',2,50,1000,25,1),(6,'Bônus de Depósito 6x',2,60,1000,30,1),(7,'Bônus de Depósito 7x',2,70,1000,35,1),(8,'Bônus de Depósito 8x',2,80,1000,40,1),(9,'Bônus de Depósito 9x',2,90,1000,45,1),(10,'Bônus de Depósito 10x',2,100,1000,50,1);
/*!40000 ALTER TABLE `cupom` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cupom_usados`
--

DROP TABLE IF EXISTS `cupom_usados`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cupom_usados` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int NOT NULL,
  `id_cupom` int NOT NULL,
  `valor` int NOT NULL DEFAULT '0',
  `data_time` datetime DEFAULT NULL,
  `tipo` enum('cadastro','deposito') COLLATE utf8mb4_general_ci NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=754 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cupom_usados`
--

LOCK TABLES `cupom_usados` WRITE;
/*!40000 ALTER TABLE `cupom_usados` DISABLE KEYS */;
/*!40000 ALTER TABLE `cupom_usados` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `expfypay`
--

DROP TABLE IF EXISTS `expfypay`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `expfypay` (
  `id` int NOT NULL,
  `url` varchar(255) DEFAULT NULL,
  `client_id` text,
  `client_secret` text,
  `atualizado` varchar(45) DEFAULT NULL,
  `ativo` int DEFAULT NULL,
  UNIQUE KEY `id` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `expfypay`
--

LOCK TABLES `expfypay` WRITE;
/*!40000 ALTER TABLE `expfypay` DISABLE KEYS */;
INSERT INTO `expfypay` VALUES (1,'https://expfypay.com','pk_b05af5004158e36f4e668d899562182e2e81c87c3bc80bd6','sk_7971a2658c80461cbbf79f5dee151898aac7dbcab746c20f287ed1d1c731b521','0',0);
/*!40000 ALTER TABLE `expfypay` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `financeiro`
--

DROP TABLE IF EXISTS `financeiro`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `financeiro` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario` int DEFAULT NULL,
  `saldo` decimal(10,2) DEFAULT NULL,
  `bonus` decimal(10,2) DEFAULT NULL,
  `saldo_afiliados` decimal(10,2) NOT NULL DEFAULT '0.00',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `financeiro`
--

LOCK TABLES `financeiro` WRITE;
/*!40000 ALTER TABLE `financeiro` DISABLE KEYS */;
/*!40000 ALTER TABLE `financeiro` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `fivepay`
--

DROP TABLE IF EXISTS `fivepay`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fivepay` (
  `id` int NOT NULL,
  `url` varchar(255) DEFAULT NULL,
  `client_id` text,
  `client_secret` text,
  `atualizado` varchar(45) DEFAULT NULL,
  `ativo` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fivepay`
--

LOCK TABLES `fivepay` WRITE;
/*!40000 ALTER TABLE `fivepay` DISABLE KEYS */;
INSERT INTO `fivepay` VALUES (1,'https://safira-pg.fun','yarkan_5060057839','8758fac62ba9bceb45c42629c159b214523a146adf34077235aeea30bdd3398d','0',0);
/*!40000 ALTER TABLE `fivepay` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `fiverscan`
--

DROP TABLE IF EXISTS `fiverscan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fiverscan` (
  `id` int NOT NULL,
  `url` varchar(255) DEFAULT NULL,
  `agent_code` text,
  `agent_token` text,
  `ativo` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fiverscan`
--

LOCK TABLES `fiverscan` WRITE;
/*!40000 ALTER TABLE `fiverscan` DISABLE KEYS */;
INSERT INTO `fiverscan` VALUES (1,'https://api.playfivers.com','2e9c343a-73de-4bb0-9dec-1dfd4a70cc11','d2352e22-a2b6-4738-bba8-454356fbea45',1);
/*!40000 ALTER TABLE `fiverscan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `floats`
--

DROP TABLE IF EXISTS `floats`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `floats` (
  `id` int NOT NULL AUTO_INCREMENT,
  `titulo` varchar(255) NOT NULL,
  `criado_em` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `img` text NOT NULL,
  `status` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=latin1 ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `floats`
--

LOCK TABLES `floats` WRITE;
/*!40000 ALTER TABLE `floats` DISABLE KEYS */;
INSERT INTO `floats` VALUES (1,'Float 1','2024-06-28 21:10:47','/image/1730417905960..gif',1),(2,'Float 2','2024-06-28 21:08:02','/image/1730328870512..webp',1),(3,'Float 3','2024-06-28 21:08:02','/image/1709636294056..gif',1);
/*!40000 ALTER TABLE `floats` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `games`
--

DROP TABLE IF EXISTS `games`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `games` (
  `id` int NOT NULL AUTO_INCREMENT,
  `game_code` text NOT NULL,
  `game_name` text NOT NULL,
  `banner` text,
  `status` int NOT NULL,
  `provider` text,
  `popular` int NOT NULL DEFAULT '0',
  `type` text,
  `game_type` int DEFAULT NULL,
  `distribution` varchar(255) NOT NULL DEFAULT 'apipg16',
  `free_bonus_rounds` int DEFAULT '0',
  `game_original` tinyint(1) DEFAULT '0' COMMENT '0 = jogo falso, 1 = jogo original',
  `supports_free_spins` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `idx_games_supports_free_spins` (`supports_free_spins`),
  KEY `idx_games_original_free_spins` (`game_original`,`supports_free_spins`)
) ENGINE=InnoDB AUTO_INCREMENT=506 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `games`
--

LOCK TABLES `games` WRITE;
/*!40000 ALTER TABLE `games` DISABLE KEYS */;
INSERT INTO `games` VALUES (1,'fortune-tiger','Fortune Tiger','https://igamewin.com/storage/igamewin/1.webp',1,'PGSOFT',1,'slot',3,'PGClone',0,0,0),(2,'fortune-mouse','Fortune Mouse','https://igamewin.com/storage/igamewin/2.webp',1,'PGSOFT',1,'slot',3,'PGClone',0,0,0),(3,'fortune-ox','Fortune Ox','https://igamewin.com/storage/igamewin/3.webp',1,'PGSOFT',1,'slot',3,'PGClone',0,0,0),(4,'dragon-hatch','Dragon Hatch','https://igamewin.com/storage/igamewin/6.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(5,'ganesha-gold','Ganesha Gold','https://igamewin.com/storage/igamewin/7.webp',1,'PGSOFT',1,'slot',3,'PGClone',0,0,0),(6,'double-fortune','Double Fortune','https://igamewin.com/storage/igamewin/8.webp',1,'PGSOFT',1,'slot',3,'PGClone',0,0,0),(7,'the-great-icescape','The Great Icescape','https://igamewin.com/storage/igamewin/9.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(8,'piggy-gold','Piggy Gold','https://igamewin.com/storage/igamewin/10.webp',1,'PGSOFT',1,'slot',3,'PGClone',0,0,0),(9,'jungle-delight','Jungle Delight','https://igamewin.com/storage/igamewin/11.webp',1,'PGSOFT',1,'slot',3,'PGClone',0,0,0),(10,'captains-bounty','Captain’s Bounty','https://igamewin.com/storage/igamewin/12.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(11,'mahjong-ways','Mahjong Ways','https://igamewin.com/storage/igamewin/14.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(12,'gem-saviour-conquest','Gem Saviour Conquest','https://igamewin.com/storage/igamewin/15.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(13,'bikini-paradise','Bikini Paradise','https://igamewin.com/storage/igamewin/17.webp',1,'PGSOFT',1,'slot',3,'PGClone',0,0,0),(14,'ganesha-fortune','Ganesha Fortune','https://igamewin.com/storage/igamewin/20.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(15,'phoenix-rises','Phoenix Rises','https://igamewin.com/storage/igamewin/21.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(16,'wild-fireworks','Wild Fireworks','https://igamewin.com/storage/igamewin/22.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(17,'jewels-prosper','Jewels of Prosperity','https://igamewin.com/storage/igamewin/26.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(18,'galactic-gems','Galactic Gems','https://igamewin.com/storage/igamewin/27.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(19,'gdn-ice-fire','Guardians of Ice & Fire','https://igamewin.com/storage/igamewin/28.webp',1,'PGSOFT',1,'slot',3,'PGClone',0,0,0),(20,'wild-bandito','Wild Bandito','https://igamewin.com/storage/igamewin/29.webp',1,'PGSOFT',1,'slot',3,'PGClone',0,0,0),(21,'candy-bonanza','Candy Bonanza','https://igamewin.com/storage/igamewin/30.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(22,'majestic-ts','Majestic Treasures','https://igamewin.com/storage/igamewin/31.webp',1,'PGSOFT',1,'slot',3,'PGClone',0,0,0),(23,'crypt-fortune','Raider Jane\'s Crypt of Fortune','https://igamewin.com/storage/igamewin/32.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(24,'sprmkt-spree','Supermarket Spree','https://igamewin.com/storage/igamewin/33.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(25,'lgd-monkey-kg','Legendary Monkey King','https://igamewin.com/storage/igamewin/34.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(26,'spirit-wonder','Spirit of Wonder','https://igamewin.com/storage/igamewin/35.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(27,'emoji-riches','Emoji Riches','https://igamewin.com/storage/igamewin/36.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(28,'garuda-gems','Garuda Gems','https://igamewin.com/storage/igamewin/37.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(29,'dest-sun-moon','Destiny of Sun & Moon','https://igamewin.com/storage/igamewin/38.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(30,'butterfly-blossom','Butterfly Blossom','https://igamewin.com/storage/igamewin/39.webp',1,'PGSOFT',1,'slot',3,'PGClone',0,0,0),(31,'rooster-rbl','Rooster Rumble','https://igamewin.com/storage/igamewin/40.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(32,'battleground','Battleground Royale','https://igamewin.com/storage/igamewin/41.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(33,'fortune-rabbit','Fortune Rabbit','https://igamewin.com/storage/igamewin/42.webp',1,'PGSOFT',1,'slot',3,'PGClone',0,0,0),(34,'midas-fortune','Midas Fortune','https://igamewin.com/storage/igamewin/44.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(35,'dreams-of-macau','Dreams of Macau','https://igamewin.com/storage/igamewin/75.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(36,'lucky-neko','Lucky Neko','https://igamewin.com/storage/igamewin/77.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(37,'sct-cleopatra','Secrets of Cleopatra','https://igamewin.com/storage/igamewin/78.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(38,'thai-river','Thai River Wonders','https://igamewin.com/storage/igamewin/79.webp',1,'PGSOFT',1,'slot',3,'PGClone',0,0,0),(39,'opera-dynasty','Opera Dynasty','https://igamewin.com/storage/igamewin/80.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(40,'bali-vacation','Bali Vacation','https://igamewin.com/storage/igamewin/81.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(41,'jack-frosts','Jack Frost\'s Winter','https://igamewin.com/storage/igamewin/82.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(42,'rise-apollo','Rise of Apollo','https://igamewin.com/storage/igamewin/83.webp',1,'PGSOFT',1,'slot',3,'PGClone',0,0,0),(43,'mermaid-riches','Mermaid Riches','https://igamewin.com/storage/igamewin/84.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(44,'crypto-gold','Crypto Gold','https://igamewin.com/storage/igamewin/85.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(45,'heist-stakes','Heist Stakes','https://igamewin.com/storage/igamewin/86.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(46,'ways-of-qilin','Ways of the Qilin','https://igamewin.com/storage/igamewin/87.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(47,'buffalo-win','Buffalo Win','https://igamewin.com/storage/igamewin/88.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(48,'jurassic-kdm','Jurassic Kingdom','https://igamewin.com/storage/igamewin/90.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(49,'cocktail-nite','Cocktail Nights','https://igamewin.com/storage/igamewin/94.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(50,'mask-carnival','Mask Carnival','https://igamewin.com/storage/igamewin/95.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(51,'queen-banquet','The Queen\'s Banquet','https://igamewin.com/storage/igamewin/96.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(52,'speed-winner','Speed Winner','https://igamewin.com/storage/igamewin/97.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(53,'win-win-fpc','Win Win Fish Prawn Crab','https://igamewin.com/storage/igamewin/98.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(54,'lucky-piggy','Lucky Piggy','https://igamewin.com/storage/igamewin/99.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(55,'fortune-dragon','Fortune Dragon','https://igamewin.com/storage/igamewin/135.webp',1,'PGSOFT',1,'slot',3,'PGClone',0,0,0),(56,'cash-mania','Cash Mania','https://igamewin.com/storage/igamewin/136.webp',1,'PGSOFT',1,'slot',3,'PGClone',0,0,0),(57,'gemstones-gold','Gemstones Gold','https://igamewin.com/storage/igamewin/137.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(58,'dragon-hatch2','Dragon Hatch 2','https://igamewin.com/storage/igamewin/138.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(59,'werewolf-hunt','Werewolf\'s Hunt','https://igamewin.com/storage/igamewin/139.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(60,'wild-ape','Wild Ape #3258','https://igamewin.com/storage/igamewin/140.webp',1,'PGSOFT',1,'slot',3,'PGClone',0,0,0),(61,'mafia-mayhem','Mafia Mayhem','https://igamewin.com/storage/igamewin/142.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(62,'forge-wealth','Forge of Wealth','https://igamewin.com/storage/igamewin/143.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(63,'wild-heist-co','Wild Heist Cashout','https://igamewin.com/storage/igamewin/144.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(64,'ninja-raccoon','Ninja Raccoon Frenzy','https://igamewin.com/storage/igamewin/145.webp',1,'PGSOFT',1,'slot',3,'PGClone',0,0,0),(65,'gladi-glory','Gladiator\'s Glory','https://igamewin.com/storage/igamewin/146.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(66,'cruise-royale','Cruise Royale','https://igamewin.com/storage/igamewin/148.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(67,'fruity-candy','Fruity Candy','https://igamewin.com/storage/igamewin/149.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(68,'lucky-clover','Lucky Clover Lady','https://igamewin.com/storage/igamewin/150.webp',1,'PGSOFT',1,'slot',3,'PGClone',0,0,0),(69,'spr-golf-drive','Super Golf Drive','https://igamewin.com/storage/igamewin/151.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(70,'myst-spirits','Mystical Spirits','https://igamewin.com/storage/igamewin/152.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(71,'songkran-spl','Songkran Splash','https://igamewin.com/storage/igamewin/153.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(72,'hawaiian-tiki','Hawaiian Tiki','https://igamewin.com/storage/igamewin/154.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(73,'rave-party-fvr','Rave Party Fever','https://igamewin.com/storage/igamewin/155.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(74,'alchemy-gold','Alchemy Gold','https://igamewin.com/storage/igamewin/157.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(75,'totem-wonders','Totem Wonders','https://igamewin.com/storage/igamewin/158.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(76,'legend-perseus','Legend of Perseus','https://igamewin.com/storage/igamewin/159.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(77,'wild-bounty-sd','Wild Bounty Showdown','https://igamewin.com/storage/igamewin/160.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(78,'wild-coaster','Wild Coaster','https://igamewin.com/storage/igamewin/161.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(79,'pinata-wins','Pinata Wins','https://igamewin.com/storage/igamewin/328.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(80,'mystic-potions','Mystic Potion','https://igamewin.com/storage/igamewin/329.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(81,'anubis-wrath','Anubis Wrath','https://igamewin.com/storage/igamewin/330.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(82,'zombie-outbreak','Zombie Outbreak','https://igamewin.com/storage/igamewin/331.webp',1,'PGSOFT',1,'slot',3,'PGClone',0,0,0),(83,'chicky-run','Chicky Run','https://igamewin.com/storage/igamewin/332.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(84,'shark-hunter','Shark Hunter','https://igamewin.com/storage/igamewin/334.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(85,'yakuza-honor','Yakuza Honor','https://igamewin.com/storage/igamewin/335.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(86,'wings-of-iguazu','Wings of Iguazu','https://igamewin.com/storage/igamewin/336.webp',1,'PGSOFT',1,'slot',3,'PGClone',0,0,0),(87,'three-cz-ds','Three Crazy Piggies','https://igamewin.com/storage/igamewin/337.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(88,'oishi-delights','Oishi Delights','https://igamewin.com/storage/igamewin/338.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(89,'museum-mystery','Museum Mystery','https://igamewin.com/storage/igamewin/339.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(90,'rio-fantasia','Rio Fantasia','https://igamewin.com/storage/igamewin/340.webp',1,'PGSOFT',1,'slot',3,'PGClone',0,0,0),(91,'choc-deluxe','Chocolate Deluxe','https://igamewin.com/storage/igamewin/341.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(92,'fortune-snake','Fortune Snake','https://igamewin.com/storage/igamewin/344.webp',1,'PGSOFT',1,'slot',3,'PGClone',0,0,0),(93,'mr-treas-fort','Mr. Treasure\'s Fortune','https://igamewin.com/storage/igamewin/10584.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(94,'incan-wonders','Incan Wonders','https://igamewin.com/storage/igamewin/10585.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(95,'graffiti-rush','Graffiti Rush','https://igamewin.com/storage/igamewin/10589.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(96,'hip-hop-panda','Hip Hop Panda','https://igamewin.com/storage/igamewin/112.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(97,'candy-burst','Candy Burst','https://igamewin.com/storage/igamewin/16.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(98,'dragon-tiger-luck','Dragon Tiger Luck','https://igamewin.com/storage/igamewin/104.webp',1,'PGSOFT',1,'slot',3,'PGClone',0,0,0),(99,'fortune-gods','Fortune Gods','https://igamewin.com/storage/igamewin/10858.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(100,'santas-gift-rush','Santa\'s Gift Rush','https://igamewin.com/storage/igamewin/10859.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(101,'emperors-favour','Emperor\'s Favour','https://igamewin.com/storage/igamewin/10860.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(102,'ninja-vs-samurai','Ninja vs Samurai','https://igamewin.com/storage/igamewin/10861.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(103,'medusa','Medusa','https://igamewin.com/storage/igamewin/10863.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(104,'mr-hallow-win','Mr. Hallow-Win','https://igamewin.com/storage/igamewin/10865.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(105,'honey-trap-of-diao-chan','Honey Trap of Diao Chan','https://igamewin.com/storage/igamewin/10866.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(106,'plushie-frenzy','Plushie Frenzy','https://igamewin.com/storage/igamewin/10867.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(107,'journey-to-the-wealth','Journey to the Wealth','https://igamewin.com/storage/igamewin/10869.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(108,'legend-of-hou-yi','Legend of Hou Yi','https://igamewin.com/storage/igamewin/10870.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(109,'muay-thai-champion','Muay Thai Champion','https://igamewin.com/storage/igamewin/10871.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(110,'prosperity-lion','Prosperity Lion','https://igamewin.com/storage/igamewin/10872.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(111,'reel-love','Reel Love','https://igamewin.com/storage/igamewin/10874.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(112,'shaolin-soccer','Shaolin Soccer','https://igamewin.com/storage/igamewin/10875.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(113,'flirting-scholar','Flirting Scholar','https://igamewin.com/storage/igamewin/10880.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(114,'circus-delight','Circus Delight','https://igamewin.com/storage/igamewin/10881.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(115,'dragon-legend','Dragon Legend','https://igamewin.com/storage/igamewin/10890.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(116,'leprechaun-riches','Leprechaun Riches','https://igamewin.com/storage/igamewin/10892.webp',1,'PGSOFT',0,'slot',3,'iGameWin',0,0,0),(117,'doomsday-rampg','Doomsday Rampage','https://igamewin.com/storage/igamewin/10931.webp',1,'PGSOFT',1,'slot',3,'PGClone',0,0,0),(118,'treasures-aztec','Treasures of Aztec','https://kto.kgp-cdn.com/kto/2024/06/17132846/Treasures-of-Aztec_2x-766x1024.jpg',1,'PGSOFT',1,'slot',3,'PGClone',0,0,0),(119,'ultimate-striker','Ultimate Striker','https://cdn-cms.razed.com/game-assets/vertexst8/pgs/pgs-ultimate-striker.jpg',1,'PGSOFT',1,'slot',3,'PGClone',0,0,0),(120,'vs20clustcol','Sweet Kingdom','https://igamewin.com/storage/igamewin/171.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(121,'vswaysspltsym','Dwarf & Dragon','https://igamewin.com/storage/igamewin/172.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(122,'vs20shootstars','Heroic Spins','https://igamewin.com/storage/igamewin/173.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(123,'vs20olympgate','Gates of Olympus','https://igamewin.com/storage/igamewin/174.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(124,'vs10bbbonanza','Big Bass Bonanza','https://igamewin.com/storage/igamewin/175.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(125,'vs20sugarrush','Sugar Rush','https://igamewin.com/storage/igamewin/176.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(126,'vs20fruitsw','Sweet Bonanza','https://igamewin.com/storage/igamewin/177.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(127,'vs20starlight','Starlight Princess','https://igamewin.com/storage/igamewin/178.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(128,'vs20doghouse','The Dog House','https://igamewin.com/storage/igamewin/180.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(129,'vs5aztecgems','Aztec Gems','https://igamewin.com/storage/igamewin/183.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(130,'vs25goldparty','Gold Party','https://igamewin.com/storage/igamewin/184.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(131,'vs10floatdrg','Floating Dragon','https://igamewin.com/storage/igamewin/185.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(132,'vs40wildwest','Wild West Gold','https://igamewin.com/storage/igamewin/186.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(133,'vs1tigers','Triple Tigers','https://igamewin.com/storage/igamewin/187.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(134,'vs1dragon8','888 Dragons','https://igamewin.com/storage/igamewin/188.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(135,'vs5joker','Joker\'s Jewels','https://igamewin.com/storage/igamewin/189.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(136,'vs20midas2','Hand of Midas 2','https://igamewin.com/storage/igamewin/190.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(137,'vs5hotbmult','Hot To Burn Multiplier','https://igamewin.com/storage/igamewin/191.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(138,'vswaysbkingasc','Buffalo King Untamed Megaways','https://igamewin.com/storage/igamewin/192.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(139,'vs20medusast','Medusa\'s Stone','https://igamewin.com/storage/igamewin/194.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(140,'vs20devilic','Devilicious','https://igamewin.com/storage/igamewin/195.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(141,'vs25wildies','Wildies','https://igamewin.com/storage/igamewin/196.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(142,'vswaysloki','Revenge of Loki Megaways','https://igamewin.com/storage/igamewin/197.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(143,'vs10bbbrlact','Big Bass Bonanza - Reel Action','https://igamewin.com/storage/igamewin/198.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(144,'vswaysjapan','Starlight Princess Pachi','https://igamewin.com/storage/igamewin/199.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(145,'vs20heartcleo','Heart of Cleopatra','https://igamewin.com/storage/igamewin/200.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(146,'vs20fruitswx','Sweet Bonanza 1000','https://igamewin.com/storage/igamewin/201.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(147,'vs20fortbon','Fruity Treats','https://igamewin.com/storage/igamewin/202.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(148,'vs20candybltz2','Candy Blitz Bombs','https://igamewin.com/storage/igamewin/203.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(149,'vswayshexhaus','Rise of Pyramids','https://igamewin.com/storage/igamewin/204.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(150,'vswaysmegahays','Barnyard Megahays Megaways','https://igamewin.com/storage/igamewin/205.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(151,'vs20stickypos','Ice Lobster','https://igamewin.com/storage/igamewin/206.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(152,'vs20sbpnudge','Aztec Powernudge','https://igamewin.com/storage/igamewin/207.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(153,'vs20bison','Release the Bison','https://igamewin.com/storage/igamewin/208.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(154,'vs10bburger','Big Burger Load it up with Xtra Cheese','https://igamewin.com/storage/igamewin/209.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(155,'vs20portals','Fire Portals','https://igamewin.com/storage/igamewin/211.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(156,'vs20sugarrushx','Sugar Rush 1000','https://igamewin.com/storage/igamewin/212.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(157,'vs20stckwldsc','Pot of Fortune','https://igamewin.com/storage/igamewin/213.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(158,'vs20doghouse2','The Dog House - Dog or Alive','https://igamewin.com/storage/igamewin/214.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(159,'vs40stckwldlvl','Ripe Rewards','https://igamewin.com/storage/igamewin/217.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(160,'vs10frontrun','Front Runner Odds On','https://igamewin.com/storage/igamewin/219.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(161,'vs20powerpays','Red Hot Luck','https://igamewin.com/storage/igamewin/220.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(162,'vs20bigdawgs','The Big Dawgs','https://igamewin.com/storage/igamewin/221.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(163,'vswaysfirewmw','Blazing Wilds Megaways','https://igamewin.com/storage/igamewin/222.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(164,'vs20treesot','Trees of Treasure','https://igamewin.com/storage/igamewin/223.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(165,'vswaysalterego','The Alter Ego','https://igamewin.com/storage/igamewin/224.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(166,'vs10bbfloats','Big Bass Floats my Boat','https://igamewin.com/storage/igamewin/225.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(167,'vswaysmegareel','Pompeii Megareels Megaways','https://igamewin.com/storage/igamewin/226.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(168,'vs20multiup','Wheel O\'Gold','https://igamewin.com/storage/igamewin/227.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(169,'vs10strawberry','Strawberry Cocktail','https://igamewin.com/storage/igamewin/228.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(170,'vs20mmmelon','Mighty Munching Melons','https://igamewin.com/storage/igamewin/229.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(171,'vs20olympdice','Gates of Olympus Dice','https://igamewin.com/storage/igamewin/230.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(172,'vs20clustext','Gears of Horus','https://igamewin.com/storage/igamewin/231.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(173,'vs20mergedwndw','Blade & Fangs','https://igamewin.com/storage/igamewin/232.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(174,'vs20yotdk','Year Of The Dragon King','https://igamewin.com/storage/igamewin/233.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(175,'vswaysexpandng','Castle of Fire','https://igamewin.com/storage/igamewin/234.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(176,'vs10luckfort','Good Luck & Good Fortune','https://igamewin.com/storage/igamewin/235.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(177,'vs20loksriches','Loki\'s Riches','https://igamewin.com/storage/igamewin/236.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(178,'vswaysfltdrgny','Floating Dragon New Year Festival Ultra Megaways Hold & Spin','https://igamewin.com/storage/igamewin/238.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(179,'vswaystimber','Timber Stacks','https://igamewin.com/storage/igamewin/239.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(180,'vs20sugarnudge','Sugar Supreme Powernudge','https://igamewin.com/storage/igamewin/240.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(181,'vs40demonpots','Demon Pots','https://igamewin.com/storage/igamewin/242.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(182,'vs40rainbowr','Rainbow Reels','https://igamewin.com/storage/igamewin/243.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(183,'vs20dhcluster','Twilight Princess','https://igamewin.com/storage/igamewin/244.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(184,'vswaysstrlght','Fortunes of Aztec','https://igamewin.com/storage/igamewin/245.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(185,'vs20gravity','Gravity Bonanza','https://igamewin.com/storage/igamewin/246.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(186,'vs40infwild','Infective Wild','https://igamewin.com/storage/igamewin/247.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(187,'vswaystut','Book of Tut Megaways','https://igamewin.com/storage/igamewin/248.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(188,'vs10gdchalleng','8 Golden Dragon Challenge','https://igamewin.com/storage/igamewin/249.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(189,'vswaysftropics','Frozen Tropics','https://igamewin.com/storage/igamewin/250.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(190,'vswaysincwnd','Gold Oasis','https://igamewin.com/storage/igamewin/251.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(191,'vswaysbbhas','Big Bass Hold & Spinner Megaways','https://igamewin.com/storage/igamewin/252.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(192,'vs10bookviking','Book of Vikings','https://igamewin.com/storage/igamewin/253.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(193,'vs20piggybank','Piggy Bankers','https://igamewin.com/storage/igamewin/254.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(194,'vs50jucier','Sky Bounty','https://igamewin.com/storage/igamewin/256.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(195,'vs243nudge4gold','Hellvis Wild','https://igamewin.com/storage/igamewin/258.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(196,'vs20forge','Forge of Olympus','https://igamewin.com/storage/igamewin/260.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(197,'vs20lvlup','Pub Kings','https://igamewin.com/storage/igamewin/261.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(198,'vs20earthquake','Cyclops Smash','https://igamewin.com/storage/igamewin/262.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(199,'vs10trail','Mustang Trail','https://igamewin.com/storage/igamewin/263.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(200,'vs20splmystery','Spellbinding Mystery','https://igamewin.com/storage/igamewin/264.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(201,'vs20hstgldngt','Heist for the Golden Nuggets','https://igamewin.com/storage/igamewin/265.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(202,'vs20procount','Wisdom of Athena','https://igamewin.com/storage/igamewin/266.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(203,'vs20beefed','Fat Panda','https://igamewin.com/storage/igamewin/268.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(204,'vs10fdrasbf','Floating Dragon - Dragon Boat Festival','https://igamewin.com/storage/igamewin/269.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(205,'vs9outlaw','Pirates Pub ','https://igamewin.com/storage/igamewin/270.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(206,'vs20clustwild','Sticky Bees','https://igamewin.com/storage/igamewin/271.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(207,'vs20jewelparty','Jewel Rush','https://igamewin.com/storage/igamewin/272.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(208,'vs20lampinf','Lamp Of Infinity','https://igamewin.com/storage/igamewin/273.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(209,'vs25spotz','Knight Hot Spotz','https://igamewin.com/storage/igamewin/274.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(210,'vs20stickywild','Wild Bison Charge','https://igamewin.com/storage/igamewin/275.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(211,'vs10jnmntzma','Jane Hunter and the Mask of Montezuma','https://igamewin.com/storage/igamewin/277.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(212,'vswaysrsm','Wild Celebrity Bus Megaways','https://igamewin.com/storage/igamewin/278.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(213,'vs20excalibur','Excalibur Unleashed','https://igamewin.com/storage/igamewin/279.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(214,'vs20hotzone','African Elephant','https://igamewin.com/storage/igamewin/280.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(215,'vs10gizagods','Gods of Giza','https://igamewin.com/storage/igamewin/281.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(216,'vswaysredqueen','The Red Queen','https://igamewin.com/storage/igamewin/282.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(217,'vs20sknights','The Knight King','https://igamewin.com/storage/igamewin/283.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(218,'vs20mvwild','Jasmine Dreams','https://igamewin.com/storage/igamewin/284.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(219,'vs20mochimon','Mochimon','https://igamewin.com/storage/igamewin/285.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(220,'vswaysultrcoin','Cowboy Coins','https://igamewin.com/storage/igamewin/286.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(221,'vs20doghousemh','The Dog House Multihold','https://igamewin.com/storage/igamewin/287.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(222,'vs20pistols','Wild West Duels','https://igamewin.com/storage/igamewin/288.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(223,'vs12tropicana','Club Tropicana','https://igamewin.com/storage/igamewin/289.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(224,'vs25archer','Fire Archer','https://igamewin.com/storage/igamewin/290.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(225,'vs20mammoth','Mammoth Gold Megaways','https://igamewin.com/storage/igamewin/291.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(226,'vs10fisheye','Fish Eye','https://igamewin.com/storage/igamewin/292.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(227,'vswaysmorient','Mystery of the Orient','https://igamewin.com/storage/igamewin/293.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(228,'vs25spgldways','Secret City Gold','https://igamewin.com/storage/igamewin/294.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(229,'vs20drgbless','Dragon Hero','https://igamewin.com/storage/igamewin/295.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(230,'vs20clspwrndg','Sweet Powernudge','https://igamewin.com/storage/igamewin/296.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(231,'vswayspizza','PIZZA PIZZA PIZZA','https://igamewin.com/storage/igamewin/297.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(232,'vs20dugems','Hot Pepper','https://igamewin.com/storage/igamewin/298.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(233,'vs25rlbank','Reel Banks','https://igamewin.com/storage/igamewin/299.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(234,'vswaysfuryodin','Fury of Odin Megaways','https://igamewin.com/storage/igamewin/300.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(235,'vs12bbbxmas','Bigger Bass Blizzard - Christmas Catch','https://igamewin.com/storage/igamewin/301.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(236,'vs10snakeeyes','Snakes & Ladders - Snake Eyes','https://igamewin.com/storage/igamewin/302.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(237,'vs20lcount','Gems of Serengeti','https://igamewin.com/storage/igamewin/303.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(238,'vs20theights','Towering Fortunes','https://igamewin.com/storage/igamewin/305.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(239,'vs20swordofares','Sword of Ares','https://igamewin.com/storage/igamewin/306.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(240,'vs10bbkir','Big Bass Bonanza - Keeping it Reel','https://igamewin.com/storage/igamewin/307.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(241,'vs20mtreasure','Pirate Golden Age','https://igamewin.com/storage/igamewin/309.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(242,'vs10tut','Book Of Tut Respin','https://igamewin.com/storage/igamewin/310.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(243,'vswaysfltdrg','Floating Dragon Hold & Spin Megaways','https://igamewin.com/storage/igamewin/311.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(244,'vs20mparty','Wild Hop & Drop','https://igamewin.com/storage/igamewin/312.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(245,'vs10crownfire','Crown of Fire','https://igamewin.com/storage/igamewin/313.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(246,'vs20sugarcoins','Viking Forge','https://igamewin.com/storage/igamewin/315.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(247,'vswaysbook','Book of Golden Sands','https://igamewin.com/storage/igamewin/316.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(248,'vs20octobeer','Octobeer Fortunes','https://igamewin.com/storage/igamewin/317.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(249,'vs5strh','Striking Hot 5','https://igamewin.com/storage/igamewin/318.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(250,'vs40firehot','Fire Hot 40','https://igamewin.com/storage/igamewin/319.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(251,'vs5firehot','Fire Hot 5','https://igamewin.com/storage/igamewin/320.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(252,'vs20fh','Fire Hot 20','https://igamewin.com/storage/igamewin/321.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(253,'vs100firehot','Fire Hot 100','https://igamewin.com/storage/igamewin/322.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(254,'vs40hotburnx','Hot To Burn Extreme','https://igamewin.com/storage/igamewin/324.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(255,'vs20trswild2','Black Bull','https://igamewin.com/storage/igamewin/325.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(256,'vs20wolfie','Greedy Wolf','https://igamewin.com/storage/igamewin/326.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(257,'vs1024gmayhem','Gorilla Mayhem','https://igamewin.com/storage/igamewin/327.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(258,'vs5luckytig','Tigre Sortudo','https://igamewin.com/storage/igamewin/343.webp',1,'PRAGMATIC',0,'slot',3,'iGameWin',0,0,0),(259,'14087','POP POP CANDY','https://igamewin.com/storage/igamewin/10288.webp',1,'slot-jdb',0,'slot',3,'iGameWin',0,0,0),(260,'14086','Open Sesame Mega','https://igamewin.com/storage/igamewin/10289.webp',1,'slot-jdb',0,'slot',3,'iGameWin',0,0,0),(261,'14042','TREASURE BOWL','https://igamewin.com/storage/igamewin/10290.webp',1,'slot-jdb',0,'slot',3,'iGameWin',0,0,0),(262,'14085','FRUITY BONANZA','https://igamewin.com/storage/igamewin/10291.webp',1,'slot-jdb',0,'slot',3,'iGameWin',0,0,0),(263,'14083','COOCOO FARM','https://igamewin.com/storage/igamewin/10292.webp',1,'slot-jdb',0,'slot',3,'iGameWin',0,0,0),(264,'14082','Elemental Link Water','https://igamewin.com/storage/igamewin/10293.webp',1,'slot-jdb',0,'slot',3,'iGameWin',0,0,0),(265,'14080','ELEMENTAL LINK FIRE','https://igamewin.com/storage/igamewin/10294.webp',1,'slot-jdb',0,'slot',3,'iGameWin',0,0,0),(266,'14077','TRUMPCARD','https://igamewin.com/storage/igamewin/10295.webp',1,'slot-jdb',0,'slot',3,'iGameWin',0,0,0),(267,'14075','FORTUNE NEKO','https://igamewin.com/storage/igamewin/10296.webp',1,'slot-jdb',0,'slot',3,'iGameWin',0,0,0),(268,'14070','BOOK OF MYSTERY','https://igamewin.com/storage/igamewin/10297.webp',1,'slot-jdb',0,'slot',3,'iGameWin',0,0,0),(269,'14068','PROSPERITY TIGER','https://igamewin.com/storage/igamewin/10298.webp',1,'slot-jdb',0,'slot',3,'iGameWin',0,0,0),(270,'14065','BLOSSOM OF WEALTH','https://igamewin.com/storage/igamewin/10299.webp',1,'slot-jdb',0,'slot',3,'iGameWin',0,0,0),(271,'14064','BOOM FIESTA','https://igamewin.com/storage/igamewin/10300.webp',1,'slot-jdb',0,'slot',3,'iGameWin',0,0,0),(272,'14063','CRAZYBIG THREE DRAGONS','https://igamewin.com/storage/igamewin/10301.webp',1,'slot-jdb',0,'slot',3,'iGameWin',0,0,0),(273,'14060','LANTERN WEALTH','https://igamewin.com/storage/igamewin/10302.webp',1,'slot-jdb',0,'slot',3,'iGameWin',0,0,0),(274,'14061','MAYA GOLD','https://igamewin.com/storage/igamewin/10303.webp',1,'slot-jdb',0,'slot',3,'iGameWin',0,0,0),(275,'14059','MARVELOUS IV','https://igamewin.com/storage/igamewin/10304.webp',1,'slot-jdb',0,'slot',3,'iGameWin',0,0,0),(276,'14058','WONDER ELEPHANT','https://igamewin.com/storage/igamewin/10305.webp',1,'slot-jdb',0,'slot',3,'iGameWin',0,0,0),(277,'14055','KONG','https://igamewin.com/storage/igamewin/10306.webp',1,'slot-jdb',0,'slot',3,'iGameWin',0,0,0),(278,'14052','JUNGLE JUNGLE','https://igamewin.com/storage/igamewin/10307.webp',1,'slot-jdb',0,'slot',3,'iGameWin',0,0,0),(279,'14054','LUCKY DIAMOND','https://igamewin.com/storage/igamewin/10308.webp',1,'slot-jdb',0,'slot',3,'iGameWin',0,0,0),(280,'8049','FLIRTING SCHOLAR TANG ?','https://igamewin.com/storage/igamewin/10309.webp',1,'slot-jdb',0,'slot',3,'iGameWin',0,0,0),(281,'8047','WINNING MASK ?','https://igamewin.com/storage/igamewin/10310.webp',1,'slot-jdb',0,'slot',3,'iGameWin',0,0,0),(282,'14048','DOUBLE WILDS','https://igamewin.com/storage/igamewin/10311.webp',1,'slot-jdb',0,'slot',3,'iGameWin',0,0,0),(283,'14047','MONEYBAGS MAN','https://igamewin.com/storage/igamewin/10312.webp',1,'slot-jdb',0,'slot',3,'iGameWin',0,0,0),(284,'14043','GOLDEN DISCO','https://igamewin.com/storage/igamewin/10313.webp',1,'slot-jdb',0,'slot',3,'iGameWin',0,0,0),(285,'14045','Super Niubi Deluxe','https://igamewin.com/storage/igamewin/10314.webp',1,'slot-jdb',0,'slot',3,'iGameWin',0,0,0),(286,'14044','FUNKY KING KONG','https://igamewin.com/storage/igamewin/10315.webp',1,'slot-jdb',0,'slot',3,'iGameWin',0,0,0),(287,'14040','PIRATE TREASURE','https://igamewin.com/storage/igamewin/10316.webp',1,'slot-jdb',0,'slot',3,'iGameWin',0,0,0),(288,'14039','FORTUNE TREASURE','https://igamewin.com/storage/igamewin/10317.webp',1,'slot-jdb',0,'slot',3,'iGameWin',0,0,0),(289,'14038','EGYPT TREASURE','https://igamewin.com/storage/igamewin/10318.webp',1,'slot-jdb',0,'slot',3,'iGameWin',0,0,0),(290,'14034','GO LAI FU','https://igamewin.com/storage/igamewin/10319.webp',1,'slot-jdb',0,'slot',3,'iGameWin',0,0,0),(291,'8050','FORTUNE HORSE','https://igamewin.com/storage/igamewin/10320.webp',1,'slot-jdb',0,'slot',3,'iGameWin',0,0,0),(292,'14027','777ORIENT','https://igamewin.com/storage/igamewin/10321.webp',1,'slot-jdb',0,'slot',3,'iGameWin',0,0,0),(293,'8048','OPEN SESAME ?','https://igamewin.com/storage/igamewin/10322.webp',1,'slot-jdb',0,'slot',3,'iGameWin',0,0,0),(294,'mines','Mines','https://igamewin.com/storage/igamewin/162.webp',1,'SPRIBE',0,'slot',3,'iGameWin',0,0,0),(295,'hotline','Hotline','https://igamewin.com/storage/igamewin/163.webp',1,'SPRIBE',0,'slot',3,'iGameWin',0,0,0),(296,'roulette','Mini Roulette','https://igamewin.com/storage/igamewin/164.webp',1,'SPRIBE',0,'slot',3,'iGameWin',0,0,0),(297,'dice','Dice','https://igamewin.com/storage/igamewin/165.webp',1,'SPRIBE',0,'slot',3,'iGameWin',0,0,0),(298,'plinko','Plinko','https://igamewin.com/storage/igamewin/166.webp',1,'SPRIBE',0,'slot',3,'iGameWin',0,0,0),(299,'goal','Goal','https://igamewin.com/storage/igamewin/167.webp',1,'SPRIBE',0,'slot',3,'iGameWin',0,0,0),(300,'keno','Keno','https://igamewin.com/storage/igamewin/168.webp',1,'SPRIBE',0,'slot',3,'iGameWin',0,0,0),(301,'hilo','Hilo','https://igamewin.com/storage/igamewin/169.webp',1,'SPRIBE',0,'slot',3,'iGameWin',0,0,0),(302,'aviator_core','Aviator','https://igamewin.com/storage/igamewin/170.webp',1,'SPRIBE',0,'slot',3,'iGameWin',0,0,0),(303,'112','Pyramid Raider','https://igamewin.com/storage/igamewin/10130.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(304,'125','Zeus M','https://igamewin.com/storage/igamewin/10131.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(305,'123','Lucky Bats M','https://igamewin.com/storage/igamewin/10132.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(306,'129','Gu Gu Gu 2 M','https://igamewin.com/storage/igamewin/10133.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(307,'137','Disco Night M','https://igamewin.com/storage/igamewin/10134.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(308,'118','SkrSkr','https://igamewin.com/storage/igamewin/10135.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(309,'121','Rave Jump 2 M','https://igamewin.com/storage/igamewin/10136.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(310,'135','Gu Gu Gu M','https://igamewin.com/storage/igamewin/10137.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(311,'116','Wonderland','https://igamewin.com/storage/igamewin/10138.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(312,'115','Snow Queen','https://igamewin.com/storage/igamewin/10139.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(313,'221','Detective Dee 2','https://igamewin.com/storage/igamewin/10140.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(314,'124','Invincible Elephant','https://igamewin.com/storage/igamewin/10141.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(315,'131','Fa Cai Shen M','https://igamewin.com/storage/igamewin/10142.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(316,'109','Rave Jump mobile','https://igamewin.com/storage/igamewin/10143.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(317,'122','Zuma Wild','https://igamewin.com/storage/igamewin/10144.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(318,'139','Fire Chibi M','https://igamewin.com/storage/igamewin/10145.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(319,'127','God of War M','https://igamewin.com/storage/igamewin/10146.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(320,'144','Diamond Treasure','https://igamewin.com/storage/igamewin/10147.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(321,'130','Gold Stealer','https://igamewin.com/storage/igamewin/10148.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(322,'138','Move n\' Jump','https://igamewin.com/storage/igamewin/10149.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(323,'147','Flower Fortunes','https://igamewin.com/storage/igamewin/10150.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(324,'157','5 Boxing','https://igamewin.com/storage/igamewin/10151.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(325,'132','Meow','https://igamewin.com/storage/igamewin/10152.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(326,'142','Hephaestus','https://igamewin.com/storage/igamewin/10153.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(327,'143','Fa Cai Fu Wa','https://igamewin.com/storage/igamewin/10154.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(328,'152','Double Fly','https://igamewin.com/storage/igamewin/10155.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(329,'153','Six Candy','https://igamewin.com/storage/igamewin/10156.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(330,'150','Shou-Xin','https://igamewin.com/storage/igamewin/10157.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(331,'148','Fortune Totem','https://igamewin.com/storage/igamewin/10158.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(332,'136','Running Animals','https://igamewin.com/storage/igamewin/10159.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(333,'140','Fire Chibi 2','https://igamewin.com/storage/igamewin/10160.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(334,'206','Sweet POP','https://igamewin.com/storage/igamewin/10161.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(335,'209','The Cupids','https://igamewin.com/storage/igamewin/10162.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(336,'13','SakuraLegend','https://igamewin.com/storage/igamewin/10163.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(337,'26','777','https://igamewin.com/storage/igamewin/10164.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(338,'72','HappyRichYear','https://igamewin.com/storage/igamewin/10165.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(339,'79','Chameleon','https://igamewin.com/storage/igamewin/10166.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(340,'89','Thor','https://igamewin.com/storage/igamewin/10167.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(341,'214','Ninja Raccoon','https://igamewin.com/storage/igamewin/10168.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(342,'8','SoSweet','https://igamewin.com/storage/igamewin/10169.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(343,'15','GuGuGu','https://igamewin.com/storage/igamewin/10170.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(344,'31','God of War','https://igamewin.com/storage/igamewin/10171.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(345,'42','Sherlock Holmes','https://igamewin.com/storage/igamewin/10172.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(346,'68','WuKong&Peaches','https://igamewin.com/storage/igamewin/10173.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(347,'80','Poseidon','https://igamewin.com/storage/igamewin/10174.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(348,'218','Dollar Bomb','https://igamewin.com/storage/igamewin/10175.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(349,'187','Wing Chun','https://igamewin.com/storage/igamewin/10176.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(350,'46','Wolf Moon','https://igamewin.com/storage/igamewin/10177.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(351,'17','GreatLion','https://igamewin.com/storage/igamewin/10178.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(352,'64','Zeus','https://igamewin.com/storage/igamewin/10179.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(353,'74','Treasure Bowl','https://igamewin.com/storage/igamewin/10180.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(354,'194','Fortune Dragon','https://igamewin.com/storage/igamewin/10181.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(355,'197','Dragon\'s Treasure','https://igamewin.com/storage/igamewin/10182.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(356,'210','Oo Ga Cha Ka','https://igamewin.com/storage/igamewin/10183.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(357,'222','Loy Krathong','https://igamewin.com/storage/igamewin/10184.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(358,'173','6 Toros','https://igamewin.com/storage/igamewin/10185.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(359,'59','SummerMood','https://igamewin.com/storage/igamewin/10186.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(360,'67','GoldenEggs','https://igamewin.com/storage/igamewin/10187.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(361,'96','FootballBaby','https://igamewin.com/storage/igamewin/10188.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(362,'5007','Da Fa Cai','https://igamewin.com/storage/igamewin/10189.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(363,'177','Aladdin\'s lamp','https://igamewin.com/storage/igamewin/10190.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(364,'154','Kronos','https://igamewin.com/storage/igamewin/10191.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(365,'32','Detective Dee','https://igamewin.com/storage/igamewin/10192.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(366,'55','Dragon Heart','https://igamewin.com/storage/igamewin/10193.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(367,'202','OrientalBeauty','https://igamewin.com/storage/igamewin/10194.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(368,'203','RaveHigh','https://igamewin.com/storage/igamewin/10195.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(369,'5009','Uproar in Heaven','https://igamewin.com/storage/igamewin/10196.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(370,'171','Greek Gods','https://igamewin.com/storage/igamewin/10197.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(371,'182','Thor 2','https://igamewin.com/storage/igamewin/10198.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(372,'16','Super5','https://igamewin.com/storage/igamewin/10199.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(373,'77','RedPhoenix','https://igamewin.com/storage/igamewin/10200.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(374,'86','RunningToro','https://igamewin.com/storage/igamewin/10201.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(375,'220','Floating Market','https://igamewin.com/storage/igamewin/10202.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(376,'33','Fire Chibi','https://igamewin.com/storage/igamewin/10203.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(377,'44','Fruit King II','https://igamewin.com/storage/igamewin/10204.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(378,'49','Lonely Planet','https://igamewin.com/storage/igamewin/10205.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(379,'76','WonWonWon','https://igamewin.com/storage/igamewin/10206.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(380,'212','Burning Xi-You','https://igamewin.com/storage/igamewin/10207.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(381,'211','King of Atlantis','https://igamewin.com/storage/igamewin/10208.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(382,'219','King Kong Shake','https://igamewin.com/storage/igamewin/10209.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(383,'3','VampireKiss','https://igamewin.com/storage/igamewin/10210.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(384,'34','Gophers War','https://igamewin.com/storage/igamewin/10211.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(385,'38','All Wilds','https://igamewin.com/storage/igamewin/10212.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(386,'51','Ecstatic Circus','https://igamewin.com/storage/igamewin/10213.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(387,'70','WanBaoDino','https://igamewin.com/storage/igamewin/10214.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(388,'83','FireQueen','https://igamewin.com/storage/igamewin/10215.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(389,'179','Jump High 2','https://igamewin.com/storage/igamewin/10216.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(390,'186','Fire Queen 2','https://igamewin.com/storage/igamewin/10217.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(391,'184','Six Gacha','https://igamewin.com/storage/igamewin/10218.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(392,'1','FruitKing','https://igamewin.com/storage/igamewin/10219.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(393,'20','888','https://igamewin.com/storage/igamewin/10220.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(394,'57','The Beast War','https://igamewin.com/storage/igamewin/10221.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(395,'66','Fire777','https://igamewin.com/storage/igamewin/10222.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(396,'78','Apollo','https://igamewin.com/storage/igamewin/10223.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(397,'5','Mr.Rich','https://igamewin.com/storage/igamewin/10224.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(398,'9','ZhongKui','https://igamewin.com/storage/igamewin/10225.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(399,'21','BigWolf','https://igamewin.com/storage/igamewin/10226.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(400,'23','YuanBao','https://igamewin.com/storage/igamewin/10227.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(401,'24','RaveJump2','https://igamewin.com/storage/igamewin/10228.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(402,'36','Pub Tycoon','https://igamewin.com/storage/igamewin/10229.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(403,'183','Wolf Disco','https://igamewin.com/storage/igamewin/10230.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(404,'7','RaveJump','https://igamewin.com/storage/igamewin/10231.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(405,'52','Jump High','https://igamewin.com/storage/igamewin/10232.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(406,'54','Funny Alpaca','https://igamewin.com/storage/igamewin/10233.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(407,'69','FaCaiShen','https://igamewin.com/storage/igamewin/10234.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(408,'35','CrazyNuozha','https://igamewin.com/storage/igamewin/10235.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(409,'95','FootballBoots','https://igamewin.com/storage/igamewin/10236.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(410,'204','LuckyBoxes','https://igamewin.com/storage/igamewin/10237.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(411,'199','Songkran Festival','https://igamewin.com/storage/igamewin/10238.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(412,'12','TreasureHouse','https://igamewin.com/storage/igamewin/10239.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(413,'19','HotSpin','https://igamewin.com/storage/igamewin/10240.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(414,'22','MonkeyOfficeLegend','https://igamewin.com/storage/igamewin/10241.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(415,'27','Magic World','https://igamewin.com/storage/igamewin/10242.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(416,'39','Apsaras','https://igamewin.com/storage/igamewin/10243.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(417,'105','Jumping Mobile','https://igamewin.com/storage/igamewin/10244.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(418,'195','Lord Ganesha','https://igamewin.com/storage/igamewin/10245.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(419,'223','Acrobatics','https://igamewin.com/storage/igamewin/10246.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(420,'98','All Star Team','https://igamewin.com/storage/igamewin/10247.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(421,'208','Money Tree','https://igamewin.com/storage/igamewin/10248.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(422,'188','Cricket Fever','https://igamewin.com/storage/igamewin/10249.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(423,'2','GodOfChess','https://igamewin.com/storage/igamewin/10250.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(424,'4','WildTarzan','https://igamewin.com/storage/igamewin/10251.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(425,'10','LuckyBats','https://igamewin.com/storage/igamewin/10252.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(426,'81','Treasure Island','https://igamewin.com/storage/igamewin/10253.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(427,'92','WorldCupRussia2018','https://igamewin.com/storage/igamewin/10254.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(428,'205','DiscoNight','https://igamewin.com/storage/igamewin/10255.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(429,'5008','Da Hong Zhong','https://igamewin.com/storage/igamewin/10256.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(430,'226','Lucky Tigers','https://igamewin.com/storage/igamewin/10257.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(431,'225','Mr. Miser','https://igamewin.com/storage/igamewin/10258.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(432,'227','888 Cai Shen','https://igamewin.com/storage/igamewin/10259.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(433,'228','Mirror Mirror','https://igamewin.com/storage/igamewin/10260.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(434,'231','Striker WILD','https://igamewin.com/storage/igamewin/10261.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(435,'241','The Chicken House','https://igamewin.com/storage/igamewin/10262.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(436,'133','Good Fortune M','https://igamewin.com/storage/igamewin/10882.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(437,'128','Wheel Money','https://igamewin.com/storage/igamewin/10883.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(438,'29','WaterWorld','https://igamewin.com/storage/igamewin/10884.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(439,'215','Hot Pinatas','https://igamewin.com/storage/igamewin/10885.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(440,'161','Hercules','https://igamewin.com/storage/igamewin/10886.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(441,'47','Pharaoh\'s Gold','https://igamewin.com/storage/igamewin/10887.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(442,'160','Fa Cai Shen2','https://igamewin.com/storage/igamewin/10888.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(443,'229','Night City','https://igamewin.com/storage/igamewin/10889.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(444,'GB5','Hot DJ','https://igamewin.com/storage/igamewin/10978.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(445,'GB6','Ganesha Jr.','https://igamewin.com/storage/igamewin/10979.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(446,'50','Good Fortune','https://igamewin.com/storage/igamewin/10980.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(447,'201','MuayThai','https://igamewin.com/storage/igamewin/10981.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(448,'GB3','Coin Spinner','https://igamewin.com/storage/igamewin/10982.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(449,'GB2','Monster Hunter','https://igamewin.com/storage/igamewin/10983.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(450,'GB8','Dragon Koi','https://igamewin.com/storage/igamewin/10984.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(451,'GB9','Football Fever','https://igamewin.com/storage/igamewin/10985.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(452,'GB12','Myeong-ryang','https://igamewin.com/storage/igamewin/10986.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(453,'GB15','Hero of the 3 Kingdoms - Cao Cao','https://igamewin.com/storage/igamewin/10987.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(454,'GB13','Football Fever M','https://igamewin.com/storage/igamewin/10988.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(455,'242','Treasure Pirate','https://igamewin.com/storage/igamewin/10989.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(456,'141','Xmas','https://igamewin.com/storage/igamewin/11628.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(457,'104','Chicky Parm Parm','https://igamewin.com/storage/igamewin/11629.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(458,'103','Jewel Luxury','https://igamewin.com/storage/igamewin/11630.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(459,'102','Fruity Carnival','https://igamewin.com/storage/igamewin/11631.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(460,'158','Black Wukong','https://igamewin.com/storage/igamewin/11632.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(461,'252','Wild Disco Night','https://igamewin.com/storage/igamewin/11633.webp',1,'slot-cq9',0,'slot',3,'iGameWin',0,0,0),(462,'fortune-gems-2','Fortune Gems 2','https://igamewin.com/storage/igamewin/10811.webp',1,'slot-tada',0,'slot',3,'iGameWin',0,0,0),(463,'fortune-gems-3','Fortune Gems 3','https://igamewin.com/storage/igamewin/10812.webp',1,'slot-tada',0,'slot',3,'iGameWin',0,0,0),(464,'fortune-gems','Fortune Gems','https://igamewin.com/storage/igamewin/10813.webp',1,'slot-tada',0,'slot',3,'iGameWin',0,0,0),(465,'crazy-seven','Crazy Seven','https://igamewin.com/storage/igamewin/10814.webp',1,'slot-tada',0,'slot',3,'iGameWin',0,0,0),(466,'golden-empire','Golden Empire','https://igamewin.com/storage/igamewin/10815.webp',1,'slot-tada',0,'slot',3,'iGameWin',0,0,0),(467,'mega-ace','Mega Ace','https://igamewin.com/storage/igamewin/10816.webp',1,'slot-tada',0,'slot',3,'iGameWin',0,0,0),(468,'super-rich','Super Rich','https://igamewin.com/storage/igamewin/10817.webp',1,'slot-tada',0,'slot',3,'iGameWin',0,0,0),(469,'boxingking','BoxingKing','https://igamewin.com/storage/igamewin/10818.webp',1,'slot-tada',0,'slot',3,'iGameWin',0,0,0),(470,'ali-baba','Ali Baba','https://igamewin.com/storage/igamewin/10819.webp',1,'slot-tada',0,'slot',3,'iGameWin',0,0,0),(471,'lucky-coming','Lucky Coming','https://igamewin.com/storage/igamewin/10820.webp',1,'slot-tada',0,'slot',3,'iGameWin',0,0,0),(472,'fortune-tree','Fortune Tree','https://igamewin.com/storage/igamewin/10821.webp',1,'slot-tada',0,'slot',3,'iGameWin',0,0,0),(473,'book-of-gold','Book of Gold','https://igamewin.com/storage/igamewin/10822.webp',1,'slot-tada',0,'slot',3,'iGameWin',0,0,0),(474,'jungle-king','Jungle King','https://igamewin.com/storage/igamewin/10823.webp',1,'slot-tada',0,'slot',3,'iGameWin',0,0,0),(475,'magic-lamp','Magic Lamp Bingo','https://igamewin.com/storage/igamewin/10824.webp',1,'slot-tada',0,'slot',3,'iGameWin',0,0,0),(476,'devil-fire-2','Devil Fire 2','https://igamewin.com/storage/igamewin/10825.webp',1,'slot-tada',0,'slot',3,'iGameWin',0,0,0),(477,'gold-rush','Gold Rush','https://igamewin.com/storage/igamewin/10826.webp',1,'slot-tada',0,'slot',3,'iGameWin',0,0,0),(478,'bonus-hunter','Bonus Hunter','https://igamewin.com/storage/igamewin/10827.webp',1,'slot-tada',0,'slot',3,'iGameWin',0,0,0),(479,'world-cup','World Cup','https://igamewin.com/storage/igamewin/10828.webp',1,'slot-tada',0,'slot',3,'iGameWin',0,0,0),(480,'pharaoh-treasure','Pharaoh Treasure','https://igamewin.com/storage/igamewin/10829.webp',1,'slot-tada',0,'slot',3,'iGameWin',0,0,0),(481,'fortune-monkey','Fortune Monkey','https://igamewin.com/storage/igamewin/10830.webp',1,'slot-tada',0,'slot',3,'iGameWin',0,0,0),(482,'golden-queen','Golden Queen','https://igamewin.com/storage/igamewin/10831.webp',1,'slot-tada',0,'slot',3,'iGameWin',0,0,0),(483,'samba','Samba','https://igamewin.com/storage/igamewin/10832.webp',1,'slot-tada',0,'slot',3,'iGameWin',0,0,0),(484,'pirate-queen','Pirate Queen','https://igamewin.com/storage/igamewin/10833.webp',1,'slot-tada',0,'slot',3,'iGameWin',0,0,0),(485,'roma-x','Roma X','https://igamewin.com/storage/igamewin/10834.webp',1,'slot-tada',0,'slot',3,'iGameWin',0,0,0),(486,'bone-fortune','Bone Fortune','https://igamewin.com/storage/igamewin/10835.webp',1,'slot-tada',0,'slot',3,'iGameWin',0,0,0),(487,'devil-fire','Devil Fire','https://igamewin.com/storage/igamewin/10836.webp',1,'slot-tada',0,'slot',3,'iGameWin',0,0,0),(488,'cricket-king-18','Cricket King 18','https://igamewin.com/storage/igamewin/10837.webp',1,'slot-tada',0,'slot',3,'iGameWin',0,0,0),(489,'fortunepig','Fortune Pig','https://igamewin.com/storage/igamewin/10838.webp',1,'slot-tada',0,'slot',3,'iGameWin',0,0,0),(490,'thor-x','Thor X','https://igamewin.com/storage/igamewin/10839.webp',1,'slot-tada',0,'slot',3,'iGameWin',0,0,0),(491,'the-pig-house','The Pig House','https://igamewin.com/storage/igamewin/10840.webp',1,'slot-tada',0,'slot',3,'iGameWin',0,0,0),(492,'agent-ace','Agent Ace','https://igamewin.com/storage/igamewin/10841.webp',1,'slot-tada',0,'slot',3,'iGameWin',0,0,0),(493,'night-city','Night City','https://igamewin.com/storage/igamewin/10842.webp',1,'slot-tada',0,'slot',3,'iGameWin',0,0,0),(494,'fengshen','Fengshen','https://igamewin.com/storage/igamewin/10843.webp',1,'slot-tada',0,'slot',3,'iGameWin',0,0,0),(495,'sin-city','Sin City','https://igamewin.com/storage/igamewin/10844.webp',1,'slot-tada',0,'slot',3,'iGameWin',0,0,0),(496,'chin-shi-huang','Chin Shi Huang','https://igamewin.com/storage/igamewin/10845.webp',1,'slot-tada',0,'slot',3,'iGameWin',0,0,0),(497,'witches-night','Witches Night','https://igamewin.com/storage/igamewin/10846.webp',1,'slot-tada',0,'slot',3,'iGameWin',0,0,0),(498,'dabanggg','Dabanggg','https://igamewin.com/storage/igamewin/10847.webp',1,'slot-tada',0,'slot',3,'iGameWin',0,0,0),(499,'cricket-sah-75','Cricket Sah 75','https://igamewin.com/storage/igamewin/10848.webp',1,'slot-tada',0,'slot',3,'iGameWin',0,0,0),(500,'neko-fortune','Neko Fortune','https://igamewin.com/storage/igamewin/10849.webp',1,'slot-tada',0,'slot',3,'iGameWin',0,0,0),(501,'king-arthur','King Arthur','https://igamewin.com/storage/igamewin/10850.webp',1,'slot-tada',0,'slot',3,'iGameWin',0,0,0),(502,'party-night','Party Night','https://igamewin.com/storage/igamewin/10851.webp',1,'slot-tada',0,'slot',3,'iGameWin',0,0,0),(503,'super-ace','Super Ace','https://igamewin.com/storage/igamewin/10852.webp',1,'slot-tada',0,'slot',3,'iGameWin',0,0,0),(504,'bangla-beauty','Bangla Beauty','https://igamewin.com/storage/igamewin/10853.webp',1,'slot-tada',0,'slot',3,'iGameWin',0,0,0),(505,'prosper-ftree','Prosperity Fortune Tree','https://mediumrare.imgix.net/0e266d67bbb5dd084ec7f70bc758b502a52a258692009e6544c2bb61267f7468?q=85',1,'PGSOFT',1,'slot',3,'PGClone',0,0,0);
/*!40000 ALTER TABLE `games` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `historico_comissoes`
--

DROP TABLE IF EXISTS `historico_comissoes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `historico_comissoes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `afiliado_id` int NOT NULL,
  `valor_comissao` decimal(10,2) NOT NULL,
  `transacao_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `gateway` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Gateway que processou (fivepay, expfypay, etc)',
  `data_processamento` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_afiliado` (`afiliado_id`),
  KEY `idx_transacao` (`transacao_id`),
  KEY `idx_data` (`data_processamento`),
  CONSTRAINT `historico_comissoes_ibfk_1` FOREIGN KEY (`afiliado_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=57 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Histórico de comissões processadas';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `historico_comissoes`
--

LOCK TABLES `historico_comissoes` WRITE;
/*!40000 ALTER TABLE `historico_comissoes` DISABLE KEYS */;
/*!40000 ALTER TABLE `historico_comissoes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `historico_play`
--

DROP TABLE IF EXISTS `historico_play`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `historico_play` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int NOT NULL,
  `nome_game` text COLLATE utf8mb4_general_ci NOT NULL,
  `bet_money` decimal(10,2) NOT NULL DEFAULT '0.00',
  `win_money` decimal(10,2) NOT NULL DEFAULT '0.00',
  `txn_id` text COLLATE utf8mb4_general_ci NOT NULL,
  `created_at` datetime NOT NULL,
  `status_play` int NOT NULL,
  `rebate_processado` tinyint(1) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=94809 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `historico_play`
--

LOCK TABLES `historico_play` WRITE;
/*!40000 ALTER TABLE `historico_play` DISABLE KEYS */;
/*!40000 ALTER TABLE `historico_play` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `historico_rebate`
--

DROP TABLE IF EXISTS `historico_rebate`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `historico_rebate` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int NOT NULL,
  `valor` decimal(10,2) NOT NULL,
  `txn_id` text COLLATE utf8mb4_general_ci NOT NULL,
  `nivel_id` bigint NOT NULL,
  `data_criacao` datetime NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  KEY `id_user` (`id_user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `historico_rebate`
--

LOCK TABLES `historico_rebate` WRITE;
/*!40000 ALTER TABLE `historico_rebate` DISABLE KEYS */;
/*!40000 ALTER TABLE `historico_rebate` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `historico_vip`
--

DROP TABLE IF EXISTS `historico_vip`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `historico_vip` (
  `id` int NOT NULL,
  `id_user` int NOT NULL,
  `bonus` float NOT NULL,
  `data` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `historico_vip`
--

LOCK TABLES `historico_vip` WRITE;
/*!40000 ALTER TABLE `historico_vip` DISABLE KEYS */;
/*!40000 ALTER TABLE `historico_vip` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `igamewin`
--

DROP TABLE IF EXISTS `igamewin`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `igamewin` (
  `id` int NOT NULL AUTO_INCREMENT,
  `url` varchar(255) DEFAULT NULL,
  `agent_code` text,
  `agent_token` text,
  `ativo` int DEFAULT NULL,
  `rtp` int NOT NULL DEFAULT '50',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `igamewin`
--

LOCK TABLES `igamewin` WRITE;
/*!40000 ALTER TABLE `igamewin` DISABLE KEYS */;
INSERT INTO `igamewin` VALUES (1,'https://igamewin.com/api/v1','Agent Code','Agent Token',1,65);
/*!40000 ALTER TABLE `igamewin` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `infinitysoft`
--

DROP TABLE IF EXISTS `infinitysoft`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `infinitysoft` (
  `id` int NOT NULL,
  `url` varchar(255) DEFAULT NULL,
  `agent_code` text,
  `agent_token` text,
  `agent_secret` text,
  `ativo` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `infinitysoft`
--

LOCK TABLES `infinitysoft` WRITE;
/*!40000 ALTER TABLE `infinitysoft` DISABLE KEYS */;
INSERT INTO `infinitysoft` VALUES (1,NULL,NULL,NULL,NULL,0);
/*!40000 ALTER TABLE `infinitysoft` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `logs`
--

DROP TABLE IF EXISTS `logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `logs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `action` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `timestamp` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=674 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `logs`
--

LOCK TABLES `logs` WRITE;
/*!40000 ALTER TABLE `logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `member_feedback`
--

DROP TABLE IF EXISTS `member_feedback`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `member_feedback` (
  `id` int NOT NULL AUTO_INCREMENT,
  `uid` int NOT NULL COMMENT 'ID do usuário da tabela usuarios',
  `content` text NOT NULL COMMENT 'Conteúdo do feedback',
  `status` tinyint(1) DEFAULT '0' COMMENT '0: não revisado, 1: revisado',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_uid` (`uid`),
  KEY `idx_status` (`status`),
  KEY `idx_created_at` (`created_at`),
  CONSTRAINT `fk_feedback_usuario` FOREIGN KEY (`uid`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb3 COMMENT='Tabela de feedbacks dos membros';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `member_feedback`
--

LOCK TABLES `member_feedback` WRITE;
/*!40000 ALTER TABLE `member_feedback` DISABLE KEYS */;
/*!40000 ALTER TABLE `member_feedback` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `mensagens`
--

DROP TABLE IF EXISTS `mensagens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `mensagens` (
  `id` int NOT NULL AUTO_INCREMENT,
  `titulo` varchar(255) NOT NULL,
  `content` varchar(255) DEFAULT NULL,
  `criado_em` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=latin1 ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `mensagens`
--

LOCK TABLES `mensagens` WRITE;
/*!40000 ALTER TABLE `mensagens` DISABLE KEYS */;
INSERT INTO `mensagens` VALUES (1,'R1','R1','2024-06-28 21:10:47',1);
/*!40000 ALTER TABLE `mensagens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `metodos_pagamentos`
--

DROP TABLE IF EXISTS `metodos_pagamentos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `metodos_pagamentos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `realname` varchar(255) DEFAULT NULL,
  `pix_id` varchar(255) DEFAULT NULL,
  `flag` tinyint(1) DEFAULT NULL,
  `pix_account` varchar(255) DEFAULT NULL,
  `state` int DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=128 DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `metodos_pagamentos`
--

LOCK TABLES `metodos_pagamentos` WRITE;
/*!40000 ALTER TABLE `metodos_pagamentos` DISABLE KEYS */;
/*!40000 ALTER TABLE `metodos_pagamentos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pay_valores_cassino`
--

DROP TABLE IF EXISTS `pay_valores_cassino`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_valores_cassino` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int NOT NULL,
  `valor` decimal(10,2) NOT NULL DEFAULT '0.00',
  `tipo` int NOT NULL DEFAULT '0' COMMENT '0: CPA / 1: REV / 2: GAMES',
  `data_time` datetime NOT NULL,
  `game` text COLLATE utf8mb4_general_ci,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pay_valores_cassino`
--

LOCK TABLES `pay_valores_cassino` WRITE;
/*!40000 ALTER TABLE `pay_valores_cassino` DISABLE KEYS */;
/*!40000 ALTER TABLE `pay_valores_cassino` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pgclone`
--

DROP TABLE IF EXISTS `pgclone`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pgclone` (
  `id` int NOT NULL,
  `url` varchar(255) DEFAULT NULL,
  `agent_code` text,
  `agent_token` text,
  `agent_secret` text,
  `ativo` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pgclone`
--

LOCK TABLES `pgclone` WRITE;
/*!40000 ALTER TABLE `pgclone` DISABLE KEYS */;
INSERT INTO `pgclone` VALUES (1,'https://api.pgclone.com','Agent Code','Agent Token','Agent Secret',1);
/*!40000 ALTER TABLE `pgclone` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `playfiver`
--

DROP TABLE IF EXISTS `playfiver`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `playfiver` (
  `id` int NOT NULL,
  `url` varchar(255) DEFAULT NULL,
  `agent_code` text,
  `agent_token` text,
  `agent_secret` varchar(255) DEFAULT NULL,
  `ativo` int DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=latin1 ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `playfiver`
--

LOCK TABLES `playfiver` WRITE;
/*!40000 ALTER TABLE `playfiver` DISABLE KEYS */;
INSERT INTO `playfiver` VALUES (1,'https://api.playfivers.com','Agent Code','Agent Token','Agent Secret',1);
/*!40000 ALTER TABLE `playfiver` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `popups`
--

DROP TABLE IF EXISTS `popups`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `popups` (
  `id` int NOT NULL,
  `titulo` longtext COLLATE utf8mb4_unicode_ci,
  `content` longtext COLLATE utf8mb4_unicode_ci,
  `criado_em` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `redirect_url` mediumtext COLLATE utf8mb4_unicode_ci,
  `img` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `popups`
--

LOCK TABLES `popups` WRITE;
/*!40000 ALTER TABLE `popups` DISABLE KEYS */;
INSERT INTO `popups` VALUES (1,'Recomende amigos para abrir baús de tesouro','.','2024-09-05 08:34:42',NULL,'../image/6825f9687204d.png',1),(2,'Recomendo amigos','W1','2024-09-05 08:34:42','','../image/685a985ebec85.jpg',1),(3,'777Esperto','777Esperto','2024-09-05 08:34:42','','../image/67ed996af245a.webp',1),(4,'R1-VERSACE','R1-VERSACE','2024-09-05 08:34:42',NULL,'../image/6834f964c96de.png',1);
/*!40000 ALTER TABLE `popups` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `promocoes`
--

DROP TABLE IF EXISTS `promocoes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `promocoes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `titulo` varchar(255) NOT NULL,
  `criado_em` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `img` text NOT NULL,
  `status` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `promocoes`
--

LOCK TABLES `promocoes` WRITE;
/*!40000 ALTER TABLE `promocoes` DISABLE KEYS */;
INSERT INTO `promocoes` VALUES (1,'Banner 1','2024-06-28 18:10:47','1750701876_BANNER INDIQUE E GANHE (1).png',1),(2,'Banner 2','2024-06-28 18:08:02','1748476309_BANNER 2.png',1),(3,'Banner 3','2024-06-28 18:10:47','1748476331_BANNER 3.png',1),(4,'Banner 4','2024-06-28 18:08:02','1748476348_BANNER 4.png',1),(5,'Banner 5','2024-06-28 18:08:02','1748476371_BANNER 5.png',1),(6,'Banner 6','2024-06-28 18:08:02','1748476517_BANNER 6.png',1);
/*!40000 ALTER TABLE `promocoes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `provedores`
--

DROP TABLE IF EXISTS `provedores`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `provedores` (
  `id` int NOT NULL AUTO_INCREMENT,
  `code` varchar(20) NOT NULL,
  `name` varchar(100) NOT NULL,
  `type` varchar(20) NOT NULL,
  `status` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `provedores`
--

LOCK TABLES `provedores` WRITE;
/*!40000 ALTER TABLE `provedores` DISABLE KEYS */;
INSERT INTO `provedores` VALUES (1,'PGSOFT','PGSoft','slot',1),(2,'SPRIBE','Spribe','slot',1),(3,'PRAGMATIC','PP','slot',1),(4,'PRAGMATIC','Pragmatic Play','slot',1),(5,'HABANERO','Habanero','live',1),(6,'BOOONGO','Booongo','live',1),(7,'PLAYSON','Playson','slot',1),(8,'CQ9','CQ9','slot',1),(9,'EVOPLAY','Evoplay','slot',1),(10,'TOPTREND','TopTrend Gaming','slot',1),(11,'DREAMTECH','DreamTech','slot',1),(12,'PGSOFT','PG Soft','slot',1),(13,'REELKINGDOM','Reel Kingdom','slot',1),(14,'EZUGI','Ezugi','slot',1),(15,'EVOLUTION','Evolution','slot',1),(16,'PRAGMATICLIVE','Pragmatic Play Live','slot',1);
/*!40000 ALTER TABLE `provedores` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `solicitacao_saques`
--

DROP TABLE IF EXISTS `solicitacao_saques`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `solicitacao_saques` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int NOT NULL,
  `transacao_id` text COLLATE utf8mb4_general_ci NOT NULL,
  `valor` decimal(10,2) NOT NULL DEFAULT '0.00',
  `tipo` text COLLATE utf8mb4_general_ci NOT NULL,
  `pix` text COLLATE utf8mb4_general_ci NOT NULL,
  `telefone` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `data_cad` date NOT NULL,
  `data_hora` time NOT NULL,
  `status` int NOT NULL DEFAULT '0',
  `gateway_usado` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL COMMENT 'Gateway usado (FivePay, BSPay, etc.)',
  `data_aprovacao` datetime DEFAULT NULL COMMENT 'Data e hora da aprovação',
  `resposta_gateway` text COLLATE utf8mb4_general_ci COMMENT 'Resposta JSON do gateway',
  `data_att` datetime DEFAULT NULL,
  `tipo_saque` int NOT NULL DEFAULT '0' COMMENT '0: cassino / 1: afiliados',
  `transaction_id_gateway` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_status_gateway` (`status`,`gateway_usado`)
) ENGINE=InnoDB AUTO_INCREMENT=91 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `solicitacao_saques`
--

LOCK TABLES `solicitacao_saques` WRITE;
/*!40000 ALTER TABLE `solicitacao_saques` DISABLE KEYS */;
/*!40000 ALTER TABLE `solicitacao_saques` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `suitpay`
--

DROP TABLE IF EXISTS `suitpay`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `suitpay` (
  `id` int NOT NULL,
  `url` varchar(255) DEFAULT NULL,
  `client_id` text,
  `client_secret` text,
  `atualizado` varchar(45) DEFAULT NULL,
  `ativo` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `suitpay`
--

LOCK TABLES `suitpay` WRITE;
/*!40000 ALTER TABLE `suitpay` DISABLE KEYS */;
INSERT INTO `suitpay` VALUES (1,'https://api.versellpay.com','versellpay-418','22e5336f-faf0-496e-885c-24a12969325d','0',1);
/*!40000 ALTER TABLE `suitpay` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tarefas_concluidas`
--

DROP TABLE IF EXISTS `tarefas_concluidas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tarefas_concluidas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_usuario` int NOT NULL,
  `welfare_id` varchar(20) NOT NULL,
  `concluido_em` datetime DEFAULT NULL,
  `recompensa` decimal(10,2) DEFAULT '0.00',
  `status` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `usuario_welfare` (`id_usuario`,`welfare_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tarefas_concluidas`
--

LOCK TABLES `tarefas_concluidas` WRITE;
/*!40000 ALTER TABLE `tarefas_concluidas` DISABLE KEYS */;
/*!40000 ALTER TABLE `tarefas_concluidas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tema`
--

DROP TABLE IF EXISTS `tema`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tema` (
  `id` int NOT NULL,
  `cor_padrao` varchar(45) DEFAULT NULL,
  `custom_css` longtext,
  `texto` varchar(45) DEFAULT NULL,
  `status_topheader` int NOT NULL DEFAULT '0',
  `cor_topheader` varchar(48) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tema`
--

LOCK TABLES `tema` WRITE;
/*!40000 ALTER TABLE `tema` DISABLE KEYS */;
INSERT INTO `tema` VALUES (0,'#9BCD10','','#FFFFFF',0,'');
/*!40000 ALTER TABLE `tema` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tokens_recuperacoes`
--

DROP TABLE IF EXISTS `tokens_recuperacoes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tokens_recuperacoes` (
  `id_usuario` int DEFAULT NULL,
  `token` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tokens_recuperacoes`
--

LOCK TABLES `tokens_recuperacoes` WRITE;
/*!40000 ALTER TABLE `tokens_recuperacoes` DISABLE KEYS */;
/*!40000 ALTER TABLE `tokens_recuperacoes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `transacoes`
--

DROP TABLE IF EXISTS `transacoes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `transacoes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `transacao_id` varchar(255) DEFAULT NULL,
  `usuario` int DEFAULT NULL,
  `valor` decimal(10,2) DEFAULT NULL,
  `tipo` enum('deposito','saque') DEFAULT NULL,
  `data_hora` varchar(255) DEFAULT NULL,
  `qrcode` longtext,
  `code` text,
  `status` enum('pago','processamento','expirado') DEFAULT NULL,
  `external_id` varchar(255) DEFAULT NULL,
  `comissao` decimal(10,2) DEFAULT NULL,
  `afiliado_id` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_afiliado` (`afiliado_id`),
  KEY `idx_comissao` (`comissao`)
) ENGINE=InnoDB AUTO_INCREMENT=1117 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `transacoes`
--

LOCK TABLES `transacoes` WRITE;
/*!40000 ALTER TABLE `transacoes` DISABLE KEYS */;
/*!40000 ALTER TABLE `transacoes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `user_activity`
--

DROP TABLE IF EXISTS `user_activity`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `user_activity` (
  `user_id` int NOT NULL,
  `last_activity` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_activity`
--

LOCK TABLES `user_activity` WRITE;
/*!40000 ALTER TABLE `user_activity` DISABLE KEYS */;
/*!40000 ALTER TABLE `user_activity` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `user_free_rounds`
--

DROP TABLE IF EXISTS `user_free_rounds`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `user_free_rounds` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_email` varchar(255) NOT NULL,
  `game_id` int NOT NULL,
  `rounds` int NOT NULL DEFAULT '0',
  `used` tinyint(1) DEFAULT '0' COMMENT 'Se as rodadas foram usadas',
  `used_at` timestamp NULL DEFAULT NULL COMMENT 'Quando as rodadas foram usadas',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `expires_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_game_unique` (`user_email`,`game_id`),
  UNIQUE KEY `unique_user_game` (`user_email`,`game_id`),
  KEY `idx_used` (`used`),
  KEY `idx_expires` (`expires_at`)
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_free_rounds`
--

LOCK TABLES `user_free_rounds` WRITE;
/*!40000 ALTER TABLE `user_free_rounds` DISABLE KEYS */;
/*!40000 ALTER TABLE `user_free_rounds` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `usuarios`
--

DROP TABLE IF EXISTS `usuarios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `usuarios` (
  `id` int NOT NULL AUTO_INCREMENT,
  `mobile` varchar(255) NOT NULL,
  `celular` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `saldo` decimal(10,2) DEFAULT '0.00',
  `saldo_afiliados` decimal(10,2) DEFAULT '0.00',
  `rev` decimal(10,2) NOT NULL DEFAULT '0.00',
  `total_rev` decimal(10,2) NOT NULL DEFAULT '0.00',
  `real_name` varchar(255) NOT NULL,
  `spassword` varchar(255) NOT NULL,
  `url` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `data_cad` datetime DEFAULT NULL,
  `invite_code` varchar(255) NOT NULL,
  `invitation_code` varchar(255) DEFAULT NULL,
  `cpf` varchar(11) DEFAULT NULL,
  `tipo_pagamento` int NOT NULL DEFAULT '0',
  `ip_cadastro` varchar(45) DEFAULT NULL,
  `senha_saque` int NOT NULL DEFAULT '0',
  `senhaparasacar` varchar(255) DEFAULT NULL,
  `pessoas_convidadas` int NOT NULL DEFAULT '0',
  `statusaff` int NOT NULL DEFAULT '0',
  `banido` int DEFAULT '0',
  `historico` text,
  `favoritos` text,
  `vip` int NOT NULL DEFAULT '0',
  `recompensa_vip` decimal(10,2) NOT NULL DEFAULT '0.00',
  `total_recompensa_vip` decimal(10,2) NOT NULL DEFAULT '0.00',
  `data_nascimento` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `avatar` int NOT NULL DEFAULT '1',
  `facebook` varchar(255) DEFAULT NULL,
  `whatsapp` varchar(255) DEFAULT NULL,
  `telegram` varchar(255) DEFAULT NULL,
  `twitter` varchar(255) DEFAULT NULL,
  `birth` varchar(255) DEFAULT NULL,
  `indicador_id` int DEFAULT NULL,
  `tipo_conta` enum('usuario','afiliado') DEFAULT 'usuario',
  `comissao_deposito` decimal(5,2) DEFAULT '0.00',
  `pessoas_convidadas_real` int NOT NULL DEFAULT '0',
  `chanceCpa_individual` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_indicador` (`indicador_id`),
  KEY `idx_tipo_conta` (`tipo_conta`)
) ENGINE=InnoDB AUTO_INCREMENT=928376390 DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `usuarios`
--

LOCK TABLES `usuarios` WRITE;
/*!40000 ALTER TABLE `usuarios` DISABLE KEYS */;
INSERT INTO `usuarios` VALUES (928376389,'alehzin02','79991191459','$2y$12$XKuo6YW/hHQujl7LHrt7SOTXGj0Qw.O.1u/7oMm1hWPIfLxcuDECG',10.00,0.00,0.00,0.00,'alehzin02','$2y$12$XKuo6YW/hHQujl7LHrt7SOTXGj0Qw.O.1u/7oMm1hWPIfLxcuDECG','http://8000-i7xlrubd5k0cinbgij388-672031ce.us1.manus.computer/','c4eb65de48dce4c3fc72817f8bf9c4e00f5478cfcf120e5dff4fbff23100a95a','2026-03-15 14:27:20','8010574','',NULL,1,'191.241.132.174',0,NULL,0,0,0,NULL,NULL,0,0.00,0.00,NULL,NULL,1,NULL,NULL,NULL,NULL,NULL,NULL,'usuario',0.00,0,NULL);
/*!40000 ALTER TABLE `usuarios` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `versell`
--

DROP TABLE IF EXISTS `versell`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `versell` (
  `id` int NOT NULL,
  `url` varchar(255) DEFAULT NULL,
  `client_id` text,
  `client_secret` text,
  `atualizado` varchar(45) DEFAULT NULL,
  `ativo` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `versell`
--

LOCK TABLES `versell` WRITE;
/*!40000 ALTER TABLE `versell` DISABLE KEYS */;
INSERT INTO `versell` VALUES (1,'https://api.versellpay.com','versellpay-48','5d52db13-cff9-4195-920e-87d872087e95','0',0);
/*!40000 ALTER TABLE `versell` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Temporary view structure for view `view_free_rounds_stats`
--

DROP TABLE IF EXISTS `view_free_rounds_stats`;
/*!50001 DROP VIEW IF EXISTS `view_free_rounds_stats`*/;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `view_free_rounds_stats` AS SELECT 
 1 AS `game_code`,
 1 AS `game_name`,
 1 AS `provider`,
 1 AS `rounds_configured`,
 1 AS `unique_users`,
 1 AS `total_rounds_used`,
 1 AS `avg_rounds_per_user`,
 1 AS `first_usage`,
 1 AS `last_usage`*/;
SET character_set_client = @saved_cs_client;

--
-- Temporary view structure for view `view_games_free_rounds`
--

DROP TABLE IF EXISTS `view_games_free_rounds`;
/*!50001 DROP VIEW IF EXISTS `view_games_free_rounds`*/;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `view_games_free_rounds` AS SELECT 
 1 AS `id`,
 1 AS `game_code`,
 1 AS `game_name`,
 1 AS `provider`,
 1 AS `free_bonus_rounds`,
 1 AS `game_original`,
 1 AS `supports_free_spins`,
 1 AS `status`,
 1 AS `users_used_count`*/;
SET character_set_client = @saved_cs_client;

--
-- Temporary view structure for view `view_user_free_rounds_usage`
--

DROP TABLE IF EXISTS `view_user_free_rounds_usage`;
/*!50001 DROP VIEW IF EXISTS `view_user_free_rounds_usage`*/;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `view_user_free_rounds_usage` AS SELECT 
 1 AS `user_email`,
 1 AS `game_id`,
 1 AS `game_code`,
 1 AS `game_name`,
 1 AS `provider`,
 1 AS `rounds`,
 1 AS `max_rounds_available`,
 1 AS `created_at`,
 1 AS `expires_at`,
 1 AS `game_original`,
 1 AS `status_expiracao`*/;
SET character_set_client = @saved_cs_client;

--
-- Table structure for table `visita_site`
--

DROP TABLE IF EXISTS `visita_site`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `visita_site` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nav_os` text COLLATE utf8mb4_unicode_ci,
  `mac_os` text COLLATE utf8mb4_unicode_ci,
  `ip_visita` text COLLATE utf8mb4_unicode_ci,
  `refer_visita` text COLLATE utf8mb4_unicode_ci,
  `data_cad` date DEFAULT NULL,
  `hora_cad` time DEFAULT NULL,
  `id_user` int DEFAULT NULL,
  `pais` text COLLATE utf8mb4_unicode_ci,
  `cidade` text COLLATE utf8mb4_unicode_ci,
  `estado` text COLLATE utf8mb4_unicode_ci,
  `ads_tipo` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6821 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `visita_site`
--

LOCK TABLES `visita_site` WRITE;
/*!40000 ALTER TABLE `visita_site` DISABLE KEYS */;
INSERT INTO `visita_site` VALUES (6820,'Chrome','Windows 10','191.241.132.174','https://manus.im/','2026-03-15','14:26:21',1,'Brazil','Aracaju','Sergipe',NULL);
/*!40000 ALTER TABLE `visita_site` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `webhook`
--

DROP TABLE IF EXISTS `webhook`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `webhook` (
  `id` int NOT NULL,
  `nome` text COLLATE utf8mb4_general_ci NOT NULL,
  `bot_id` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `chat_id` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `status` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `webhook`
--

LOCK TABLES `webhook` WRITE;
/*!40000 ALTER TABLE `webhook` DISABLE KEYS */;
INSERT INTO `webhook` VALUES (1,'Cadastros e Pixs','8107042435:AAH-DDwub4sm1I3CtMk2mEXU4LozIyC8o6Q','-4880683315',1),(2,'Saques','7691515435:AAF4-eKCjnQE-RuLdbIEaih6yuzeEkgfBII','-4952646081',1);
/*!40000 ALTER TABLE `webhook` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Final view structure for view `view_free_rounds_stats`
--

/*!50001 DROP VIEW IF EXISTS `view_free_rounds_stats`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `view_free_rounds_stats` AS select `g`.`game_code` AS `game_code`,`g`.`game_name` AS `game_name`,`g`.`provider` AS `provider`,`g`.`free_bonus_rounds` AS `rounds_configured`,count(distinct `ufr`.`user_email`) AS `unique_users`,sum(`ufr`.`rounds`) AS `total_rounds_used`,avg(`ufr`.`rounds`) AS `avg_rounds_per_user`,min(`ufr`.`created_at`) AS `first_usage`,max(`ufr`.`created_at`) AS `last_usage` from (`games` `g` left join `user_free_rounds` `ufr` on((`ufr`.`game_id` = `g`.`id`))) where ((`g`.`free_bonus_rounds` > 0) and (`g`.`status` = 1)) group by `g`.`id`,`g`.`game_code`,`g`.`game_name`,`g`.`provider`,`g`.`free_bonus_rounds` order by count(distinct `ufr`.`user_email`) desc */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `view_games_free_rounds`
--

/*!50001 DROP VIEW IF EXISTS `view_games_free_rounds`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `view_games_free_rounds` AS select `g`.`id` AS `id`,`g`.`game_code` AS `game_code`,`g`.`game_name` AS `game_name`,`g`.`provider` AS `provider`,`g`.`free_bonus_rounds` AS `free_bonus_rounds`,`g`.`game_original` AS `game_original`,`g`.`supports_free_spins` AS `supports_free_spins`,`g`.`status` AS `status`,(select count(0) from `user_free_rounds` `ufr` where (`ufr`.`game_id` = `g`.`id`)) AS `users_used_count` from `games` `g` where ((`g`.`free_bonus_rounds` > 0) and (`g`.`status` = 1)) order by `g`.`game_name` */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `view_user_free_rounds_usage`
--

/*!50001 DROP VIEW IF EXISTS `view_user_free_rounds_usage`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `view_user_free_rounds_usage` AS select `ufr`.`user_email` AS `user_email`,`ufr`.`game_id` AS `game_id`,`g`.`game_code` AS `game_code`,`g`.`game_name` AS `game_name`,`g`.`provider` AS `provider`,`ufr`.`rounds` AS `rounds`,`g`.`free_bonus_rounds` AS `max_rounds_available`,`ufr`.`created_at` AS `created_at`,`ufr`.`expires_at` AS `expires_at`,`g`.`game_original` AS `game_original`,(case when (`ufr`.`expires_at` is null) then 'Sem expiração' when (`ufr`.`expires_at` > now()) then 'Válido' else 'Expirado' end) AS `status_expiracao` from (`user_free_rounds` `ufr` left join `games` `g` on((`g`.`id` = `ufr`.`game_id`))) order by `ufr`.`created_at` desc */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-03-15 17:38:46
