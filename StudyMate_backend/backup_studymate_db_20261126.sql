-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: studymate_db
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `activity_logs`
--

DROP TABLE IF EXISTS `activity_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `activity_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `description` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `activity_logs_created_at_index` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=42 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `activity_logs`
--

LOCK TABLES `activity_logs` WRITE;
/*!40000 ALTER TABLE `activity_logs` DISABLE KEYS */;
INSERT INTO `activity_logs` VALUES (1,'Banner \"porogapit sd\" berhasil dihapus.','2026-11-22 18:08:41','2026-11-22 18:08:41'),(2,'Tempat bimbel \"GANESHA OPERATION\" berhasil ditambahkan.','2026-11-22 18:12:22','2026-11-22 18:12:22'),(3,'Tempat bimbel \"les pak ahmad\" berhasil ditambahkan.','2026-11-22 18:17:24','2026-11-22 18:17:24'),(4,'Berita \"Ukir Prestasi di Tingkat Nasional, Murid MTsN 1 Palu Abian, Raih Medali Perak Bidang IPS\" berhasil ditambahkan.','2026-11-22 18:57:32','2026-11-22 18:57:32'),(5,'Materi video \"contoh\" berhasil ditambahkan.','2026-11-22 19:01:11','2026-11-22 19:01:11'),(6,'Materi video \"contoh\" berhasil dihapus.','2026-11-22 19:01:30','2026-11-22 19:01:30'),(7,'Materi video \"contoh\" berhasil ditambahkan.','2026-11-22 19:02:34','2026-11-22 19:02:34'),(8,'Materi video \"contoh 2\" berhasil diperbarui.','2026-11-22 19:07:34','2026-11-22 19:07:34'),(9,'Banner \"tempat les baru di sidoarjo, gratis lho\" berhasil ditambahkan.','2026-11-22 19:09:58','2026-11-22 19:09:58'),(10,'Banner \"tempat les baru di sidoarjo, gratis lho\" berhasil diperbarui.','2026-11-22 19:50:55','2026-11-22 19:50:55'),(11,'Berita \"Kebijakan Naik Kelas Otomatis Dihapus Mulai Tahun Ajaran 2027/2028\" berhasil diperbarui.','2026-11-22 19:51:33','2026-11-22 19:51:33'),(12,'Banner \"tempat les baru di sidoarjo, gratis lho\" berhasil diperbarui.','2026-11-22 20:05:12','2026-11-22 20:05:12'),(13,'Berita \"Di Balik Prestasi Murid, Ada Hati Seorang Ibu\" berhasil ditambahkan.','2026-11-22 20:08:40','2026-11-22 20:08:40'),(14,'Materi video \"contoh 2\" berhasil diperbarui.','2026-11-22 20:09:22','2026-11-22 20:09:22'),(15,'Admin berhasil logout.','2026-11-22 20:31:00','2026-11-22 20:31:00'),(16,'Admin berhasil login.','2026-11-22 20:34:08','2026-11-22 20:34:08'),(17,'Admin berhasil logout.','2026-11-22 20:40:02','2026-11-22 20:40:02'),(18,'Admin berhasil login.','2026-11-22 20:45:36','2026-11-22 20:45:36'),(19,'Admin berhasil logout.','2026-11-22 21:03:58','2026-11-22 21:03:58'),(20,'Admin berhasil login.','2026-11-22 21:13:41','2026-11-22 21:13:41'),(21,'Admin berhasil logout.','2026-11-22 21:58:05','2026-11-22 21:58:05'),(22,'Admin berhasil login.','2026-11-22 21:58:19','2026-11-22 21:58:19'),(23,'Tempat bimbel \"les pak ahmad\" berhasil diperbarui.','2026-11-22 22:45:07','2026-11-22 22:45:07'),(24,'Tempat bimbel \"GANESHA OPERATION\" berhasil diperbarui.','2026-11-22 22:46:58','2026-11-22 22:46:58'),(25,'Admin berhasil logout.','2026-11-22 22:50:16','2026-11-22 22:50:16'),(26,'Admin berhasil login.','2026-11-22 22:51:05','2026-11-22 22:51:05'),(27,'Admin berhasil login.','2026-11-23 04:05:01','2026-11-23 04:05:01'),(28,'Tempat bimbel \"Bimbel Cerdas\" berhasil ditambahkan.','2026-11-23 04:22:40','2026-11-23 04:22:40'),(29,'Admin berhasil logout.','2026-11-23 04:23:19','2026-11-23 04:23:19'),(30,'Admin berhasil login.','2026-11-23 04:23:35','2026-11-23 04:23:35'),(31,'Tempat bimbel \"les pak ahmad\" berhasil dihapus.','2026-11-23 04:24:04','2026-11-23 04:24:04'),(32,'Tempat bimbel \"GANESHA OPERATION\" berhasil dihapus.','2026-11-23 04:24:09','2026-11-23 04:24:09'),(33,'Tempat bimbel \"GANESHA OPERATION\" berhasil ditambahkan.','2026-11-23 04:25:09','2026-11-23 04:25:09'),(34,'Banner \"tempat les baru di sidoarjo, gratis lho\" berhasil diperbarui.','2026-11-23 04:28:06','2026-11-23 04:28:06'),(35,'Banner \"tempat les baru di sidoarjo, gratis lho\" berhasil diperbarui.','2026-11-23 04:28:21','2026-11-23 04:28:21'),(36,'Materi video \"contoh 2\" berhasil diperbarui.','2026-11-23 04:45:07','2026-11-23 04:45:07'),(37,'Materi video \"contoh 2\" berhasil diperbarui.','2026-11-23 04:45:26','2026-11-23 04:45:26'),(38,'Materi video \"contoh\" berhasil diperbarui.','2026-11-23 04:45:41','2026-11-23 04:45:41'),(39,'Materi video \"contoh\" berhasil diperbarui.','2026-11-23 04:46:06','2026-11-23 04:46:06'),(40,'Admin berhasil login.','2026-11-23 05:35:31','2026-11-23 05:35:31'),(41,'Admin berhasil login.','2026-11-25 18:04:40','2026-11-25 18:04:40');
/*!40000 ALTER TABLE `activity_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `banner_click_activities`
--

DROP TABLE IF EXISTS `banner_click_activities`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `banner_click_activities` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `banner_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `clicked_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `banner_click_activities_banner_id_clicked_at_index` (`banner_id`,`clicked_at`),
  KEY `banner_click_activities_user_id_clicked_at_index` (`user_id`,`clicked_at`),
  CONSTRAINT `banner_click_activities_banner_id_foreign` FOREIGN KEY (`banner_id`) REFERENCES `banners` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `banner_click_activities`
--

LOCK TABLES `banner_click_activities` WRITE;
/*!40000 ALTER TABLE `banner_click_activities` DISABLE KEYS */;
/*!40000 ALTER TABLE `banner_click_activities` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `banners`
--

DROP TABLE IF EXISTS `banners`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `banners` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `image_path` varchar(255) NOT NULL,
  `position` varchar(100) NOT NULL,
  `status` enum('draft','published') NOT NULL,
  `display_order` int(10) unsigned NOT NULL,
  `target_type` varchar(30) DEFAULT NULL,
  `target_id` bigint(20) unsigned DEFAULT NULL,
  `target_url` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `banners`
--

LOCK TABLES `banners` WRITE;
/*!40000 ALTER TABLE `banners` DISABLE KEYS */;
INSERT INTO `banners` VALUES (3,'ingin lolos snbt 2027?','banners/AaYrKvTaqm6b0QOW9uY0gRTivwXczti2MVGkBiZe.jpg','Home Hero','published',1,'video',1,NULL,'2026-11-22 07:29:37','2026-11-22 07:29:37'),(5,'tempat les baru di sidoarjo, gratis lho','banners/TMsXT76X4uUl6ogokPGAJM0XgiRv2XHyRMZlgJ2q.png','Home Hero','published',1,'bimbel',8,NULL,'2026-11-22 19:09:58','2026-11-23 04:28:21');
/*!40000 ALTER TABLE `banners` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bimbel_education_levels`
--

DROP TABLE IF EXISTS `bimbel_education_levels`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bimbel_education_levels` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `bimbel_id` bigint(20) unsigned NOT NULL,
  `education_level` enum('SD','SMP','SMA','SMK','Universitas','UTBK','Persiapan Ujian Lainnya') NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `bimbel_education_levels_bimbel_level_unique` (`bimbel_id`,`education_level`),
  CONSTRAINT `bimbel_education_levels_bimbel_id_foreign` FOREIGN KEY (`bimbel_id`) REFERENCES `bimbels` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bimbel_education_levels`
--

LOCK TABLES `bimbel_education_levels` WRITE;
/*!40000 ALTER TABLE `bimbel_education_levels` DISABLE KEYS */;
/*!40000 ALTER TABLE `bimbel_education_levels` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bimbels`
--

DROP TABLE IF EXISTS `bimbels`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bimbels` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `name_normalized` varchar(255) NOT NULL,
  `phone` varchar(30) NOT NULL,
  `phone_normalized` varchar(30) NOT NULL,
  `category` enum('offline','online','hybrid') NOT NULL,
  `description` text NOT NULL,
  `logo_path` varchar(255) DEFAULT NULL,
  `province` varchar(100) NOT NULL,
  `city` varchar(100) NOT NULL,
  `address` text NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `website_url` varchar(255) DEFAULT NULL,
  `google_maps_url` text DEFAULT NULL,
  `minimum_price` bigint(20) unsigned DEFAULT NULL,
  `maximum_price` bigint(20) unsigned DEFAULT NULL,
  `status` enum('draft','published') NOT NULL DEFAULT 'draft',
  `display_order` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `bimbels_name_phone_unique` (`name_normalized`,`phone_normalized`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bimbels`
--

LOCK TABLES `bimbels` WRITE;
/*!40000 ALTER TABLE `bimbels` DISABLE KEYS */;
/*!40000 ALTER TABLE `bimbels` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache`
--

DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache`
--

LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache_locks`
--

DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache_locks`
--

LOCK TABLES `cache_locks` WRITE;
/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `failed_jobs`
--

DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `failed_jobs`
--

LOCK TABLES `failed_jobs` WRITE;
/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `job_batches`
--

DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `job_batches`
--

LOCK TABLES `job_batches` WRITE;
/*!40000 ALTER TABLE `job_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_batches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `jobs`
--

DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) unsigned NOT NULL,
  `reserved_at` int(10) unsigned DEFAULT NULL,
  `available_at` int(10) unsigned NOT NULL,
  `created_at` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jobs`
--

LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'2026_11_15_113134_create_banners_table',1),(2,'2026_11_15_115013_create_news_table',2),(3,'2026_11_15_123426_create_videos_table',3),(4,'2026_11_15_123813_create_video_subjects_table',4),(5,'2026_11_15_130715_create_bimbels_table',5),(6,'2026_11_15_131325_create_bimbel_education_levels_table',6),(7,'0001_01_01_000000_create_users_table',7),(8,'0001_01_01_000001_create_cache_table',8),(9,'0001_01_01_000002_create_jobs_table',8),(10,'2026_11_16_120000_add_article_title_to_news_table',8),(11,'2026_11_16_121000_make_legacy_news_title_nullable',9),(12,'2026_11_17_190000_add_youtube_title_to_videos_table',10),(13,'2026_11_22_000001_add_banner_targets_and_clicks_table',11),(14,'2026_11_23_000001_create_activity_logs_table',12);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `news`
--

DROP TABLE IF EXISTS `news`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `news` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) DEFAULT NULL,
  `article_title` varchar(255) NOT NULL,
  `summary` text DEFAULT NULL,
  `category` varchar(100) DEFAULT NULL,
  `thumbnail_url` varchar(255) NOT NULL,
  `source_name` varchar(255) DEFAULT NULL,
  `source_url` text NOT NULL,
  `source_url_hash` char(64) NOT NULL,
  `status` enum('draft','published') NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `news_source_url_hash_unique` (`source_url_hash`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `news`
--

LOCK TABLES `news` WRITE;
/*!40000 ALTER TABLE `news` DISABLE KEYS */;
INSERT INTO `news` VALUES (1,NULL,'Pemerintah Jamin Beasiswa Sekolah Anak Relawan Karhutla yang Gugur',NULL,NULL,'https://akcdn.detik.net.id/visual/2026/11/13/presiden-prabowo-subianto-1794565587332_169.png?w=1200',NULL,'https://www.cnnindonesia.com/nasional/20261113194724-20-1427029/pemerintah-jamin-beasiswa-sekolah-anak-relawan-karhutla-yang-gugur','db1ca6c262b19f7f814adddf8b35d059f3eb685b13431b622f1c3cc6bf5eaad3','published'),(9,'Kebijakan Naik Kelas Otomatis Dihapus Mulai Tahun Ajaran 2027/2028','Kebijakan Naik Kelas Otomatis Dihapus Mulai Tahun Ajaran 2027/2028',NULL,NULL,'https://img.inews.id/media/600/files/inews_new/2026/10/20/mendikdasmen_abdul_muti.jpg','www.inews.id','https://www.inews.id/news/nasional/kebijakan-naik-kelas-otomatis-dihapus-mulai-tahun-ajaran-20272028','488640cfb20c2f38f007641fe1ab2afdbf861178cdf6cb3bb8483d20fc053478','published'),(10,'Persiapan SPMB 2027, Cek Data dan Syarat Dokumen yang Dibutuhkan','Persiapan SPMB 2027, Cek Data dan Syarat Dokumen yang Dibutuhkan',NULL,NULL,'https://asset.kompas.com/crops/RA2xiD9Qk5EtDynXilGCItUXpu8=/0x0:0x0/1200x675/filters:watermark(data/photo/2026/01/30/697c819b2dbec.png,0,-0,1)/data/photo/2026/07/23/6a61c6ba3db9b.jpg','www.kompas.com','https://www.kompas.com/edu/read/2026/11/12/162900371/persiapan-spmb-2027-cek-data-dan-syarat-dokumen-yang-dibutuhkan?utm_source=Various&utm_medium=Referral&utm_campaign=Top_Desktop','59b009997bb71a32660a11d54d9769d48ae90271be23d9c3e854ba19e0c8b6fb','published'),(11,'Cerita Oktovianus Halla: Menghidupkan Semangat Murid Papua','Cerita Oktovianus Halla: Menghidupkan Semangat Murid Papua',NULL,NULL,'https://puslapdik.kemendikdasmen.go.id/wp-content/uploads/2026/11/octavianus-Halla-1.png','puslapdik.kemendikdasmen.go.id','https://puslapdik.kemendikdasmen.go.id/cerita-oktovianus-halla-menghidupkan-semangat-murid-papua/','40aaddd33c3f85df2ccdeb3c4c304dc531943912032decd0e11c09939b05f2fc','published'),(12,'Kata Guru Tentang \"Guru Hebat\" (2)','Kata Guru Tentang \"Guru Hebat\" (2)',NULL,NULL,'https://puslapdik.kemendikdasmen.go.id/wp-content/uploads/2025/09/warman-di-kelas.jpg','puslapdik.kemendikdasmen.go.id','https://puslapdik.kemendikdasmen.go.id/kata-guru-tentang-guru-hebat-2/','e77f676a927445f408d0491b1c5a32988e0cf267da3240fa08a1324ca0073a5f','published'),(16,'Memaknai Literasi Di Era Digital:Bukan Sekedar Membaca','Memaknai Literasi Di Era Digital:Bukan Sekedar Membaca',NULL,NULL,'https://puslapdik.kemendikdasmen.go.id/wp-content/uploads/2026/09/siswa-sma-membaca-buku.jpg','puslapdik.kemendikdasmen.go.id','https://puslapdik.kemendikdasmen.go.id/memaknai-literasi-di-era-digitalbukan-sekedar-membaca/','65e4c2ed9935bea49d0daf2ab44da84bc875acbbc31e3adec4bbe1093e458a9b','published'),(17,'Ukir Prestasi di Tingkat Nasional, Murid MTsN 1 Palu Abian, Raih Medali Perak Bidang IPS','Ukir Prestasi di Tingkat Nasional, Murid MTsN 1 Palu Abian, Raih Medali Perak Bidang IPS',NULL,NULL,'https://sulteng.kemenag.go.id/storage/files/aab47327-37b1-4106-bc17-6803c2c854f3/43.jpg','sulteng.kemenag.go.id','https://sulteng.kemenag.go.id/berita/8e9w9/20-11-2026-ukir-prestasi-di-tingkat-nasional-murid-mtsn-1-palu-abian-raih-medali-perak-bidang-ips','1321a9e01807835302fe919adf766078e5e8132844e175ee88560c77e6a5cce0','published'),(18,'Di Balik Prestasi Murid, Ada Hati Seorang Ibu','Di Balik Prestasi Murid, Ada Hati Seorang Ibu',NULL,NULL,'https://cdn2.timesmedia.co.id/cdn-times/uploads/kopi-times/2026/11/22/kopi-times-ktpvvhrdv0-mo5bwyfq.webp','timesindonesia.co.id','https://timesindonesia.co.id/kopi-times-forum-guru/618864/di-balik-prestasi-murid-ada-hati-seorang-ibu','36fd36a9c65ed257158c9977867f21bb3af0815cd0e39a385c1621bd9a074836','draft');
/*!40000 ALTER TABLE `news` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_reset_tokens`
--

DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_reset_tokens`
--

LOCK TABLES `password_reset_tokens` WRITE;
/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sessions`
--

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `full_name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `google_id` varchar(255) DEFAULT NULL,
  `facebook_id` varchar(255) DEFAULT NULL,
  `role` enum('admin','user') NOT NULL DEFAULT 'user',
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `profile_photo_path` varchar(255) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `education_level` varchar(100) DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `deletion_scheduled_at` timestamp NULL DEFAULT NULL,
  `deletion_reminder_sent_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_google_id_unique` (`google_id`),
  UNIQUE KEY `users_facebook_id_unique` (`facebook_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `video_subjects`
--

DROP TABLE IF EXISTS `video_subjects`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `video_subjects` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `video_id` bigint(20) unsigned NOT NULL,
  `subject` varchar(100) NOT NULL,
  `subject_normalized` varchar(100) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `video_subjects_video_subject_unique` (`video_id`,`subject_normalized`),
  CONSTRAINT `video_subjects_video_id_foreign` FOREIGN KEY (`video_id`) REFERENCES `videos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `video_subjects`
--

LOCK TABLES `video_subjects` WRITE;
/*!40000 ALTER TABLE `video_subjects` DISABLE KEYS */;
INSERT INTO `video_subjects` VALUES (1,1,'Matematika','matematika'),(2,2,'IPA','ipa'),(4,4,'Matematika','matematika'),(5,5,'Rekayasa Perangkat Lunak','rekayasa perangkat lunak'),(6,6,'Matematika','matematika'),(7,7,'Pendidikan Pancasila dan Kewarganegaraan (PPKn) / Pancasila','pendidikan pancasila dan kewarganegaraan (ppkn) / pancasila'),(9,9,'Informatika / TIK','informatika / tik');
/*!40000 ALTER TABLE `video_subjects` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `videos`
--

DROP TABLE IF EXISTS `videos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `videos` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `youtube_title` varchar(255) DEFAULT NULL,
  `youtube_url` varchar(255) NOT NULL,
  `youtube_video_id` varchar(50) NOT NULL,
  `education_level` enum('SD','SMP','SMA','SMK','Universitas','UTBK','Persiapan Ujian Lainnya') NOT NULL,
  `thumbnail_url` varchar(255) DEFAULT NULL,
  `custom_thumbnail_path` varchar(255) DEFAULT NULL,
  `status` enum('draft','published','archived') NOT NULL DEFAULT 'draft',
  `availability_status` enum('pending','available','unavailable') NOT NULL DEFAULT 'pending',
  `display_order` int(10) unsigned DEFAULT NULL,
  `last_checked_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `videos_youtube_video_id_unique` (`youtube_video_id`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `videos`
--

LOCK TABLES `videos` WRITE;
/*!40000 ALTER TABLE `videos` DISABLE KEYS */;
INSERT INTO `videos` VALUES (1,'matematika sd 1','Bangun Ruang | Matematika SD','https://www.youtube.com/watch?v=I0lhxppFlsc','I0lhxppFlsc','SD','https://i.ytimg.com/vi/I0lhxppFlsc/hqdefault.jpg',NULL,'published','available',NULL,NULL,'2026-11-17 05:25:26','2026-11-17 05:25:26'),(2,'contoh','MATERI SEL IPA SMA','https://www.youtube.com/watch?v=-1iU8EKV6iY','-1iU8EKV6iY','SMA','https://i.ytimg.com/vi/-1iU8EKV6iY/hqdefault.jpg',NULL,'published','available',NULL,NULL,'2026-11-18 05:56:21','2026-11-18 05:56:21'),(4,'porogapit sd','CARA PEMBAGIAN BERSUSUN (POROGAPIT) YANG BENAR','https://www.youtube.com/watch?v=AERcrqaymtQ','AERcrqaymtQ','SD','https://i.ytimg.com/vi/AERcrqaymtQ/hqdefault.jpg',NULL,'published','available',NULL,NULL,'2026-11-18 20:42:57','2026-11-18 20:42:57'),(5,'contoh','Review Aplikasi kasir konter super mudah by KomputerKit','https://www.youtube.com/watch?v=aH9YPfrWgQQ','aH9YPfrWgQQ','SMK','https://i.ytimg.com/vi/aH9YPfrWgQQ/hqdefault.jpg',NULL,'published','available',NULL,NULL,'2026-11-18 21:14:56','2026-11-23 04:46:06'),(6,'contoh 2','Arshavin HITS FOUR! | Liverpool 4-4 Arsenal | Classic Premier League Highlights','https://www.youtube.com/watch?v=uBXH6VUCtSk','uBXH6VUCtSk','SD','https://i.ytimg.com/vi/uBXH6VUCtSk/hqdefault.jpg',NULL,'draft','available',NULL,NULL,'2026-11-18 21:19:04','2026-11-22 19:07:34'),(7,'contoh 2','USA vs Haiti - ALL GOALS & HIGHLIGHTS | 2026 Nations League Quarterfinal 2🔥','https://www.youtube.com/watch?v=NnMR50P7YKQ','NnMR50P7YKQ','SD','https://i.ytimg.com/vi/NnMR50P7YKQ/hqdefault.jpg',NULL,'published','available',NULL,NULL,'2026-11-18 21:25:34','2026-11-22 20:09:22'),(9,'contoh','An Anfield Classic | Liverpool 3-3 Arsenal | Classic Premier League Highlights','https://www.youtube.com/watch?v=SbyG06hIm8U','SbyG06hIm8U','SMP','https://i.ytimg.com/vi/SbyG06hIm8U/hqdefault.jpg',NULL,'draft','available',NULL,NULL,'2026-11-22 19:02:34','2026-11-22 19:02:34');
/*!40000 ALTER TABLE `videos` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-11-26 11:45:49
