-- MySQL dump 10.13  Distrib 8.4.3, for Win64 (x86_64)
--
-- Host: 127.0.0.1    Database: police_connect
-- ------------------------------------------------------
-- Server version	8.4.3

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
-- Table structure for table `activity_attendances`
--

DROP TABLE IF EXISTS `activity_attendances`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `activity_attendances` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `volunteer_registration_id` bigint unsigned NOT NULL,
  `attended` tinyint(1) NOT NULL DEFAULT '0',
  `is_verified` tinyint(1) NOT NULL DEFAULT '0',
  `verified_minutes` smallint unsigned DEFAULT NULL,
  `verified_by_user_id` bigint unsigned DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `activity_attendances_volunteer_registration_id_unique` (`volunteer_registration_id`),
  KEY `activity_attendances_verified_by_user_id_foreign` (`verified_by_user_id`),
  KEY `activity_attendances_is_verified_index` (`is_verified`),
  CONSTRAINT `activity_attendances_verified_by_user_id_foreign` FOREIGN KEY (`verified_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `activity_attendances_volunteer_registration_id_foreign` FOREIGN KEY (`volunteer_registration_id`) REFERENCES `volunteer_registrations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `activity_attendances`
--

LOCK TABLES `activity_attendances` WRITE;
/*!40000 ALTER TABLE `activity_attendances` DISABLE KEYS */;
/*!40000 ALTER TABLE `activity_attendances` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `attendance_audits`
--

DROP TABLE IF EXISTS `attendance_audits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `attendance_audits` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `activity_attendance_id` bigint unsigned NOT NULL,
  `actor_user_id` bigint unsigned NOT NULL,
  `before_state` json DEFAULT NULL,
  `after_state` json NOT NULL,
  `action` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `attendance_audits_actor_user_id_foreign` (`actor_user_id`),
  KEY `attendance_audits_history_index` (`activity_attendance_id`,`created_at`),
  CONSTRAINT `attendance_audits_activity_attendance_id_foreign` FOREIGN KEY (`activity_attendance_id`) REFERENCES `activity_attendances` (`id`) ON DELETE CASCADE,
  CONSTRAINT `attendance_audits_actor_user_id_foreign` FOREIGN KEY (`actor_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `attendance_audits`
--

LOCK TABLES `attendance_audits` WRITE;
/*!40000 ALTER TABLE `attendance_audits` DISABLE KEYS */;
/*!40000 ALTER TABLE `attendance_audits` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache`
--

DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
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
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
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
-- Table structure for table `campaign_activities`
--

DROP TABLE IF EXISTS `campaign_activities`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `campaign_activities` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `community_campaign_id` bigint unsigned NOT NULL,
  `volunteer_activity_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `campaign_activity_unique` (`community_campaign_id`,`volunteer_activity_id`),
  KEY `campaign_activities_volunteer_activity_id_foreign` (`volunteer_activity_id`),
  CONSTRAINT `campaign_activities_community_campaign_id_foreign` FOREIGN KEY (`community_campaign_id`) REFERENCES `community_campaigns` (`id`) ON DELETE CASCADE,
  CONSTRAINT `campaign_activities_volunteer_activity_id_foreign` FOREIGN KEY (`volunteer_activity_id`) REFERENCES `volunteer_activities` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `campaign_activities`
--

LOCK TABLES `campaign_activities` WRITE;
/*!40000 ALTER TABLE `campaign_activities` DISABLE KEYS */;
INSERT INTO `campaign_activities` VALUES (1,1,1,'2026-12-01 22:44:56','2026-12-01 22:44:56'),(2,2,2,'2026-12-01 22:44:56','2026-12-01 22:44:56');
/*!40000 ALTER TABLE `campaign_activities` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `civic_reward_levels`
--

DROP TABLE IF EXISTS `civic_reward_levels`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `civic_reward_levels` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `level_key` varchar(48) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `minimum_points` int unsigned NOT NULL,
  `sort_order` smallint unsigned NOT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `civic_reward_levels_level_key_unique` (`level_key`),
  UNIQUE KEY `civic_reward_levels_sort_order_unique` (`sort_order`),
  KEY `civic_reward_levels_updated_by_user_id_foreign` (`updated_by_user_id`),
  CONSTRAINT `civic_reward_levels_updated_by_user_id_foreign` FOREIGN KEY (`updated_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `civic_reward_levels`
--

LOCK TABLES `civic_reward_levels` WRITE;
/*!40000 ALTER TABLE `civic_reward_levels` DISABLE KEYS */;
INSERT INTO `civic_reward_levels` VALUES (1,'community_starter','Community Starter',0,1,NULL,'2026-11-25 22:39:56','2026-11-25 22:39:56'),(2,'active_citizen','Active Citizen',100,2,NULL,'2026-11-25 22:39:56','2026-11-25 22:39:56'),(3,'community_champion','Community Champion',300,3,NULL,'2026-11-25 22:39:56','2026-11-25 22:39:56'),(4,'kosovo_impact_leader','Kosovo Impact Leader',600,4,NULL,'2026-11-25 22:39:56','2026-11-25 22:39:56');
/*!40000 ALTER TABLE `civic_reward_levels` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `civic_reward_point_rules`
--

DROP TABLE IF EXISTS `civic_reward_point_rules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `civic_reward_point_rules` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `contribution_type` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `points` smallint unsigned NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `civic_reward_point_rules_contribution_type_unique` (`contribution_type`),
  KEY `civic_reward_point_rules_updated_by_user_id_foreign` (`updated_by_user_id`),
  CONSTRAINT `civic_reward_point_rules_updated_by_user_id_foreign` FOREIGN KEY (`updated_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `civic_reward_point_rules`
--

LOCK TABLES `civic_reward_point_rules` WRITE;
/*!40000 ALTER TABLE `civic_reward_point_rules` DISABLE KEYS */;
INSERT INTO `civic_reward_point_rules` VALUES (1,'community_report_verified',10,1,NULL,'2026-11-25 22:39:56','2026-11-25 22:39:56'),(2,'community_issue_resolved',15,1,NULL,'2026-11-25 22:39:56','2026-11-25 22:39:56'),(3,'volunteer_activity_attended',30,1,NULL,'2026-11-25 22:39:56','2026-11-25 22:39:56'),(4,'community_project_completed',40,1,NULL,'2026-11-25 22:39:56','2026-11-25 22:39:56'),(5,'environmental_campaign_participation',25,1,NULL,'2026-11-25 22:39:56','2026-11-25 22:39:56'),(6,'community_activity_organized',50,1,NULL,'2026-11-25 22:39:56','2026-11-25 22:39:56');
/*!40000 ALTER TABLE `civic_reward_point_rules` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `civic_reward_redemptions`
--

DROP TABLE IF EXISTS `civic_reward_redemptions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `civic_reward_redemptions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reference` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `request_key` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `municipality_id` bigint unsigned DEFAULT NULL,
  `civic_reward_id` bigint unsigned NOT NULL,
  `points_cost` int unsigned NOT NULL,
  `status` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `requested_at` timestamp NOT NULL,
  `reviewed_by_user_id` bigint unsigned DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `review_reason` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `fulfilled_at` timestamp NULL DEFAULT NULL,
  `fulfilled_by_user_id` bigint unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `civic_reward_redemptions_reference_unique` (`reference`),
  UNIQUE KEY `civic_reward_redemptions_request_key_unique` (`request_key`),
  KEY `civic_reward_redemptions_civic_reward_id_foreign` (`civic_reward_id`),
  KEY `civic_reward_redemptions_reviewed_by_user_id_foreign` (`reviewed_by_user_id`),
  KEY `civic_reward_redemptions_user_history` (`user_id`,`requested_at`),
  KEY `civic_reward_redemptions_review_queue` (`municipality_id`,`status`,`requested_at`),
  KEY `civic_reward_redemptions_status_index` (`status`),
  KEY `civic_reward_redemptions_fulfilled_by_user_id_foreign` (`fulfilled_by_user_id`),
  CONSTRAINT `civic_reward_redemptions_civic_reward_id_foreign` FOREIGN KEY (`civic_reward_id`) REFERENCES `civic_rewards` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `civic_reward_redemptions_fulfilled_by_user_id_foreign` FOREIGN KEY (`fulfilled_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `civic_reward_redemptions_municipality_id_foreign` FOREIGN KEY (`municipality_id`) REFERENCES `municipalities` (`id`) ON DELETE SET NULL,
  CONSTRAINT `civic_reward_redemptions_reviewed_by_user_id_foreign` FOREIGN KEY (`reviewed_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `civic_reward_redemptions_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `civic_reward_redemptions`
--

LOCK TABLES `civic_reward_redemptions` WRITE;
/*!40000 ALTER TABLE `civic_reward_redemptions` DISABLE KEYS */;
INSERT INTO `civic_reward_redemptions` VALUES (1,'543d1e5a-1d08-4c58-b012-9819c6df73ae','6f5c21f1-2710-4f9b-8782-a23730e8a360',34,1920,7,60,'pending','2026-12-01 22:44:57',NULL,NULL,NULL,'2026-12-01 22:44:57','2026-12-01 22:44:57',NULL,NULL);
/*!40000 ALTER TABLE `civic_reward_redemptions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `civic_reward_transactions`
--

DROP TABLE IF EXISTS `civic_reward_transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `civic_reward_transactions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `municipality_id` bigint unsigned DEFAULT NULL,
  `points` int NOT NULL,
  `contribution_type` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `source_type` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `source_id` bigint unsigned DEFAULT NULL,
  `reason` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `actor_user_id` bigint unsigned DEFAULT NULL,
  `idempotency_reference` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `civic_reward_transactions_idempotency_reference_unique` (`idempotency_reference`),
  KEY `civic_reward_transactions_actor_user_id_foreign` (`actor_user_id`),
  KEY `civic_reward_transactions_user_history` (`user_id`,`created_at`),
  KEY `civic_reward_transactions_municipality_history` (`municipality_id`,`created_at`),
  KEY `civic_reward_transactions_source` (`source_type`,`source_id`,`contribution_type`),
  KEY `civic_reward_transactions_contribution_type_index` (`contribution_type`),
  CONSTRAINT `civic_reward_transactions_actor_user_id_foreign` FOREIGN KEY (`actor_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `civic_reward_transactions_municipality_id_foreign` FOREIGN KEY (`municipality_id`) REFERENCES `municipalities` (`id`) ON DELETE SET NULL,
  CONSTRAINT `civic_reward_transactions_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `civic_reward_transactions`
--

LOCK TABLES `civic_reward_transactions` WRITE;
/*!40000 ALTER TABLE `civic_reward_transactions` DISABLE KEYS */;
INSERT INTO `civic_reward_transactions` VALUES (1,29,1920,10,'community_report_verified','App\\Models\\PoliceReport',35,'Community report verified by municipal review.',31,'community_report_verified:App\\Models\\PoliceReport:35','2026-11-27 20:51:14'),(2,29,1920,-10,'contribution_reversal','App\\Models\\PoliceReport',35,'Reversal: contribution no longer meets verified eligibility.',31,'correction:community_report_verified:App\\Models\\PoliceReport:35:1','2026-11-27 20:52:16'),(3,29,1920,10,'contribution_reinstatement','App\\Models\\PoliceReport',35,'Reinstatement: contribution again meets verified eligibility.',31,'reinstatement:community_report_verified:App\\Models\\PoliceReport:35:1','2026-11-27 20:54:51'),(4,34,1920,10,'community_report_verified','App\\Models\\PoliceReport',56,'Community report verified by municipal review.',31,'community_report_verified:App\\Models\\PoliceReport:56','2026-12-01 22:44:56'),(5,34,1920,15,'community_issue_resolved','App\\Models\\PoliceReport',56,'Community issue marked resolved by municipal staff.',31,'community_issue_resolved:App\\Models\\PoliceReport:56','2026-12-01 22:44:56'),(6,34,1920,40,'community_project_completed','App\\Models\\CommunityProjectProposal',1,'Approved community project completed.',31,'community_project_completed:App\\Models\\CommunityProjectProposal:1','2026-12-01 22:44:56');
/*!40000 ALTER TABLE `civic_reward_transactions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `civic_rewards`
--

DROP TABLE IF EXISTS `civic_rewards`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `civic_rewards` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(140) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `icon` varchar(48) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'gift',
  `points_required` int unsigned NOT NULL,
  `municipality_id` bigint unsigned DEFAULT NULL,
  `quantity_available` int unsigned DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `eligibility_conditions` json DEFAULT NULL,
  `redemption_instructions` text COLLATE utf8mb4_unicode_ci,
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `image_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `civic_rewards_created_by_user_id_foreign` (`created_by_user_id`),
  KEY `civic_rewards_updated_by_user_id_foreign` (`updated_by_user_id`),
  KEY `civic_rewards_availability` (`municipality_id`,`is_active`),
  KEY `civic_rewards_is_active_index` (`is_active`),
  CONSTRAINT `civic_rewards_created_by_user_id_foreign` FOREIGN KEY (`created_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `civic_rewards_municipality_id_foreign` FOREIGN KEY (`municipality_id`) REFERENCES `municipalities` (`id`) ON DELETE SET NULL,
  CONSTRAINT `civic_rewards_updated_by_user_id_foreign` FOREIGN KEY (`updated_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `civic_rewards`
--

LOCK TABLES `civic_rewards` WRITE;
/*!40000 ALTER TABLE `civic_rewards` DISABLE KEYS */;
INSERT INTO `civic_rewards` VALUES (1,'Kosova360 Civic Impact Certificate','A digital certificate recognizing verified community contributions.','file-text',100,NULL,NULL,1,'{\"text\": \"Issued digitally after administrator review.\", \"fulfillment_type\": \"internal\"}','Requests are reviewed by the responsible administrator. Fulfilment follows the configured eligibility and availability.',NULL,NULL,'2026-11-30 14:35:53','2026-11-30 14:35:53',NULL),(2,'Volunteer Recognition Certificate','A digital certificate recognizing organizer-verified volunteer attendance.','heart-handshake',150,NULL,NULL,1,'{\"text\": \"Issued digitally after administrator review.\", \"fulfillment_type\": \"internal\"}','Requests are reviewed by the responsible administrator. Fulfilment follows the configured eligibility and availability.',NULL,NULL,'2026-11-30 14:35:53','2026-11-30 14:35:53',NULL),(3,'Community Champion Recognition','A digital recognition item for citizens who reach Community Champion status.','sparkles',300,NULL,NULL,1,'{\"text\": \"Recognition is subject to administrator review.\", \"fulfillment_type\": \"internal\"}','Requests are reviewed by the responsible administrator. Fulfilment follows the configured eligibility and availability.',NULL,NULL,'2026-11-30 14:35:53','2026-11-30 14:35:53',NULL),(4,'Educational Voucher','An example catalogue entry. This is inactive until a provider and terms are confirmed.','file-text',250,NULL,NULL,0,'{\"text\": \"Awaiting provider confirmation; no voucher is currently offered.\", \"fulfillment_type\": \"external\", \"fulfillment_state\": \"awaiting_partner\"}','Requests are reviewed by the responsible administrator. Fulfilment follows the configured eligibility and availability.',NULL,NULL,'2026-11-30 14:35:53','2026-11-30 14:35:53',NULL),(5,'Cultural or Sports Event Ticket','An example catalogue entry. This is inactive until an event provider and ticket terms are confirmed.','calendar',200,NULL,NULL,0,'{\"text\": \"Awaiting provider confirmation; no ticket is currently offered.\", \"fulfillment_type\": \"external\", \"fulfillment_state\": \"awaiting_partner\"}','Requests are reviewed by the responsible administrator. Fulfilment follows the configured eligibility and availability.',NULL,NULL,'2026-11-30 14:35:53','2026-11-30 14:35:53',NULL),(6,'Local Partner Discount','An example catalogue entry. This is inactive until a local partner and terms are confirmed.','globe',150,NULL,NULL,0,'{\"text\": \"Awaiting partner confirmation; no discount is currently offered.\", \"fulfillment_type\": \"external\", \"fulfillment_state\": \"awaiting_partner\"}','Requests are reviewed by the responsible administrator. Fulfilment follows the configured eligibility and availability.',NULL,NULL,'2026-11-30 14:35:53','2026-11-30 14:35:53',NULL),(7,'Free Public Transport','Fictional competition demonstration reward representing free public transport access for eligible participating citizens. It is not an actual pass or offer and is not endorsed by Prizren Municipality or any transport operator.','globe',600,1920,NULL,1,NULL,'Submit a request to demonstrate the review workflow. A pending request has no travel value and does not create a pass, booking or payment.',31,31,'2026-12-01 22:44:56','2026-12-01 22:51:41','kosova360-demo/reward-transit.png');
/*!40000 ALTER TABLE `civic_rewards` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `community_campaigns`
--

DROP TABLE IF EXISTS `community_campaigns`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `community_campaigns` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `organizer_user_id` bigint unsigned NOT NULL,
  `municipality_id` bigint unsigned DEFAULT NULL,
  `title` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(210) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `cover_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `starts_on` date NOT NULL,
  `ends_on` date NOT NULL,
  `status` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `approved_by_user_id` bigint unsigned DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `community_campaigns_slug_unique` (`slug`),
  KEY `community_campaigns_organizer_user_id_foreign` (`organizer_user_id`),
  KEY `community_campaigns_municipality_id_foreign` (`municipality_id`),
  KEY `community_campaigns_approved_by_user_id_foreign` (`approved_by_user_id`),
  KEY `community_campaign_listing_index` (`status`,`starts_on`,`municipality_id`),
  KEY `community_campaigns_status_index` (`status`),
  CONSTRAINT `community_campaigns_approved_by_user_id_foreign` FOREIGN KEY (`approved_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `community_campaigns_municipality_id_foreign` FOREIGN KEY (`municipality_id`) REFERENCES `municipalities` (`id`) ON DELETE SET NULL,
  CONSTRAINT `community_campaigns_organizer_user_id_foreign` FOREIGN KEY (`organizer_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `community_campaigns`
--

LOCK TABLES `community_campaigns` WRITE;
/*!40000 ALTER TABLE `community_campaigns` DISABLE KEYS */;
INSERT INTO `community_campaigns` VALUES (1,31,1920,'Fictional Keep Prizren Clean','demo-prizren-campaign-01','A fictional community campaign connecting supervised park cleanups, litter prevention information and public progress updates. Demonstration content only; no official municipal or partner endorsement is implied.','kosova360-demo/campaign-clean-prizren.png','2026-12-08','2027-01-15','published',31,'2026-11-30 23:44:56','2026-12-01 22:44:56','2026-12-01 22:44:56'),(2,31,1920,'Fictional Safer Walkways for Everyone','demo-prizren-campaign-02','A fictional awareness campaign focused on considerate driving, visible crossings and reporting public lighting concerns. Demonstration content only; no official municipal or partner endorsement is implied.','kosova360-demo/campaign-safer-walkways.png','2026-12-08','2027-01-15','published',31,'2026-11-30 23:44:56','2026-12-01 22:44:56','2026-12-01 22:44:56');
/*!40000 ALTER TABLE `community_campaigns` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `community_categories`
--

DROP TABLE IF EXISTS `community_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `community_categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `slug` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name_sq` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name_sr` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name_en` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `sort_order` smallint unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `name_rom` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `name_bs` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `name_tr` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `community_categories_slug_unique` (`slug`),
  KEY `community_categories_is_active_index` (`is_active`)
) ENGINE=InnoDB AUTO_INCREMENT=1021 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `community_categories`
--

LOCK TABLES `community_categories` WRITE;
/*!40000 ALTER TABLE `community_categories` DISABLE KEYS */;
INSERT INTO `community_categories` VALUES (1001,'roads-transportation','Rrugë dhe transport','Putevi i prevoz','Roads and transportation','Road and transportation infrastructure problems.',1,1,'2026-11-24 21:49:47','2026-11-24 21:49:47',NULL,NULL,NULL),(1002,'street-lighting-electricity','Ndriçimi publik dhe energjia elektrike','Ulična rasveta i električna energija','Street lighting and electricity','Street lighting and electricity infrastructure problems.',1,2,'2026-11-24 21:49:47','2026-11-24 21:49:47',NULL,NULL,NULL),(1003,'waste-cleanliness','Mbeturinat dhe pastërtia','Otpad i čistoća','Waste and cleanliness','Waste management and public cleanliness problems.',1,3,'2026-11-24 21:49:47','2026-11-24 21:49:47',NULL,NULL,NULL),(1004,'water-sewage','Uji dhe kanalizimi','Voda i kanalizacija','Water and sewage','Water supply, sewage, drainage, and flooding problems.',1,4,'2026-11-24 21:49:47','2026-11-24 21:49:47',NULL,NULL,NULL),(1005,'parks-public-spaces','Parqet dhe hapësirat publike','Parkovi i javni prostori','Parks and public spaces','Parks, playgrounds, and public recreation spaces.',1,5,'2026-11-24 21:49:47','2026-11-24 21:49:47',NULL,NULL,NULL),(1006,'buildings-infrastructure','Ndërtesat dhe infrastruktura publike','Zgrade i javna infrastruktura','Buildings and public infrastructure','Public buildings, structures, and infrastructure.',1,6,'2026-11-24 21:49:47','2026-11-24 21:49:47',NULL,NULL,NULL),(1007,'environment-nature','Mjedisi dhe natyra','Životna sredina i priroda','Environment and nature','Environmental and nature concerns.',1,7,'2026-11-24 21:49:47','2026-11-24 21:49:47',NULL,NULL,NULL),(1008,'public-services','Shërbimet publike','Javne usluge','Public services','Problems with local public services.',1,8,'2026-11-24 21:49:47','2026-11-24 21:49:47',NULL,NULL,NULL),(1009,'animals-welfare','Kafshët dhe mirëqenia e tyre','Životinje i dobrobit životinja','Animals and animal welfare','Animal welfare and safety concerns.',1,9,'2026-11-24 21:49:47','2026-11-24 21:49:47',NULL,NULL,NULL),(1010,'other-community','Probleme të tjera komunitare','Drugi problemi zajednice','Other community problems','Other community problems that do not fit another category.',1,10,'2026-11-24 21:49:47','2026-11-24 21:49:47',NULL,NULL,NULL),(1011,'damaged-roads','Rrugë të dëmtuara','Oštećeni putevi','Damaged roads','Road surface or public road damage.',1,11,'2026-11-24 21:49:47','2026-11-24 21:49:47',NULL,NULL,NULL),(1012,'broken-streetlights','Ndriçim publik i dëmtuar','Neispravna javna rasveta','Broken streetlights','Damaged or non-working public streetlights.',1,12,'2026-11-24 21:49:47','2026-11-24 21:49:47',NULL,NULL,NULL),(1013,'waste-dumping','Mbeturina dhe hedhje ilegale','Otpad i nelegalno odlaganje','Waste and illegal dumping','Waste collection or suspected illegal dumping.',1,13,'2026-11-24 21:49:47','2026-11-24 21:49:47',NULL,NULL,NULL),(1014,'water-supply','Probleme me furnizimin me ujë','Problemi sa vodosnabdevanjem','Water supply problems','Water supply concerns; responsibility may rest with a utility.',1,14,'2026-11-24 21:49:47','2026-11-24 21:49:47',NULL,NULL,NULL),(1015,'sewage-drainage','Kanalizim dhe drenazh','Kanalizacija i odvodnjavanje','Sewage and drainage problems','Drainage or sewage infrastructure concerns.',1,15,'2026-11-24 21:49:47','2026-11-24 21:49:47',NULL,NULL,NULL),(1016,'parks-playgrounds','Parqe dhe kënde lojërash të dëmtuara','Oštećeni parkovi i igrališta','Damaged parks and playgrounds','Damage to public parks, playgrounds, or recreation areas.',1,16,'2026-11-24 21:49:47','2026-11-24 21:49:47',NULL,NULL,NULL),(1017,'public-infrastructure','Infrastrukturë publike e dëmtuar','Oštećena javna infrastruktura','Damaged public infrastructure','Other damage to public infrastructure.',1,17,'2026-11-24 21:49:47','2026-11-24 21:49:47',NULL,NULL,NULL),(1018,'environmental','Shqetësime mjedisore','Ekološki problemi','Environmental concerns','Environmental issues that may require referral to another institution.',1,18,'2026-11-24 21:49:47','2026-11-24 21:49:47',NULL,NULL,NULL),(1019,'public-space','Mirëmbajtja e hapësirave publike','Održavanje javnih površina','Public-space maintenance','Maintenance of public spaces and facilities.',1,19,'2026-11-24 21:49:47','2026-11-24 21:49:47',NULL,NULL,NULL),(1020,'other-municipal','Çështje të tjera komunale','Drugi opštinski problemi','Other municipal issues','Other local concern requiring municipal or external review.',1,20,'2026-11-24 21:49:47','2026-11-24 21:49:47',NULL,NULL,NULL);
/*!40000 ALTER TABLE `community_categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `community_duplicate_audits`
--

DROP TABLE IF EXISTS `community_duplicate_audits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `community_duplicate_audits` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `municipality_id` bigint unsigned NOT NULL,
  `actor_id` bigint unsigned DEFAULT NULL,
  `group_id` bigint unsigned DEFAULT NULL,
  `match_id` bigint unsigned DEFAULT NULL,
  `event_type` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `previous_state` json DEFAULT NULL,
  `new_state` json DEFAULT NULL,
  `reason` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `community_duplicate_audits_actor_id_foreign` (`actor_id`),
  KEY `community_duplicate_audits_match_id_foreign` (`match_id`),
  KEY `community_duplicate_audits_municipality_id_created_at_index` (`municipality_id`,`created_at`),
  KEY `community_duplicate_audits_group_id_created_at_index` (`group_id`,`created_at`),
  CONSTRAINT `community_duplicate_audits_actor_id_foreign` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `community_duplicate_audits_group_id_foreign` FOREIGN KEY (`group_id`) REFERENCES `community_issue_groups` (`id`) ON DELETE SET NULL,
  CONSTRAINT `community_duplicate_audits_match_id_foreign` FOREIGN KEY (`match_id`) REFERENCES `community_duplicate_matches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `community_duplicate_audits_municipality_id_foreign` FOREIGN KEY (`municipality_id`) REFERENCES `municipalities` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `community_duplicate_audits`
--

LOCK TABLES `community_duplicate_audits` WRITE;
/*!40000 ALTER TABLE `community_duplicate_audits` DISABLE KEYS */;
INSERT INTO `community_duplicate_audits` VALUES (1,1920,31,NULL,4,'match_not_duplicate','{\"group_id\": null, \"review_status\": \"pending\"}','{\"group_id\": null, \"review_status\": \"not_duplicate\"}',NULL,'2026-11-25 21:21:49'),(2,1920,31,NULL,9,'match_not_duplicate','{\"group_id\": null, \"review_status\": \"pending\"}','{\"group_id\": null, \"review_status\": \"not_duplicate\"}',NULL,'2026-11-26 08:46:40'),(3,1920,31,NULL,9,'match_not_duplicate','{\"group_id\": null, \"review_status\": \"not_duplicate\"}','{\"group_id\": null, \"review_status\": \"not_duplicate\"}',NULL,'2026-11-26 08:46:45'),(4,1920,31,NULL,9,'match_not_duplicate','{\"group_id\": null, \"review_status\": \"not_duplicate\"}','{\"group_id\": null, \"review_status\": \"not_duplicate\"}',NULL,'2026-11-26 08:46:49'),(5,1920,31,NULL,11,'match_not_duplicate','{\"group_id\": null, \"review_status\": \"pending\"}','{\"group_id\": null, \"review_status\": \"not_duplicate\"}',NULL,'2026-11-27 20:55:21'),(6,1920,31,NULL,11,'match_not_duplicate','{\"group_id\": null, \"review_status\": \"not_duplicate\"}','{\"group_id\": null, \"review_status\": \"not_duplicate\"}',NULL,'2026-11-27 20:55:26');
/*!40000 ALTER TABLE `community_duplicate_audits` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `community_duplicate_matches`
--

DROP TABLE IF EXISTS `community_duplicate_matches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `community_duplicate_matches` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `municipality_id` bigint unsigned NOT NULL,
  `report_id` bigint unsigned NOT NULL,
  `candidate_report_id` bigint unsigned NOT NULL,
  `group_id` bigint unsigned DEFAULT NULL,
  `category_score` decimal(5,4) NOT NULL DEFAULT '0.0000',
  `text_score` decimal(5,4) NOT NULL DEFAULT '0.0000',
  `semantic_score` decimal(5,4) DEFAULT NULL,
  `geographic_score` decimal(5,4) DEFAULT NULL,
  `locality_score` decimal(5,4) DEFAULT NULL,
  `temporal_score` decimal(5,4) NOT NULL DEFAULT '0.0000',
  `details_score` decimal(5,4) NOT NULL DEFAULT '0.0000',
  `overall_score` decimal(5,4) NOT NULL DEFAULT '0.0000',
  `distance_meters` int unsigned DEFAULT NULL,
  `similarity_level` varchar(12) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'low',
  `explanation` json DEFAULT NULL,
  `ai_status` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'not_requested',
  `review_status` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `reviewed_by` bigint unsigned DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `review_reason` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `warning_report_id` bigint unsigned DEFAULT NULL,
  `citizen_warned_at` timestamp NULL DEFAULT NULL,
  `citizen_proceeded_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `community_duplicate_pair_unique` (`report_id`,`candidate_report_id`),
  KEY `community_duplicate_matches_candidate_report_id_foreign` (`candidate_report_id`),
  KEY `community_duplicate_matches_group_id_foreign` (`group_id`),
  KEY `community_duplicate_matches_reviewed_by_foreign` (`reviewed_by`),
  KEY `community_duplicate_muni_review_created_idx` (`municipality_id`,`review_status`,`created_at`),
  KEY `community_duplicate_muni_similarity_review_idx` (`municipality_id`,`similarity_level`,`review_status`),
  KEY `community_duplicate_matches_similarity_level_index` (`similarity_level`),
  KEY `community_duplicate_matches_review_status_index` (`review_status`),
  KEY `community_duplicate_matches_warning_report_id_foreign` (`warning_report_id`),
  CONSTRAINT `community_duplicate_matches_candidate_report_id_foreign` FOREIGN KEY (`candidate_report_id`) REFERENCES `police_reports` (`id`) ON DELETE CASCADE,
  CONSTRAINT `community_duplicate_matches_group_id_foreign` FOREIGN KEY (`group_id`) REFERENCES `community_issue_groups` (`id`) ON DELETE SET NULL,
  CONSTRAINT `community_duplicate_matches_municipality_id_foreign` FOREIGN KEY (`municipality_id`) REFERENCES `municipalities` (`id`) ON DELETE CASCADE,
  CONSTRAINT `community_duplicate_matches_report_id_foreign` FOREIGN KEY (`report_id`) REFERENCES `police_reports` (`id`) ON DELETE CASCADE,
  CONSTRAINT `community_duplicate_matches_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `community_duplicate_matches_warning_report_id_foreign` FOREIGN KEY (`warning_report_id`) REFERENCES `police_reports` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `community_duplicate_matches`
--

LOCK TABLES `community_duplicate_matches` WRITE;
/*!40000 ALTER TABLE `community_duplicate_matches` DISABLE KEYS */;
INSERT INTO `community_duplicate_matches` VALUES (4,1920,25,28,NULL,1.0000,0.2666,NULL,0.0000,0.0000,0.9987,0.0000,0.3845,1263,'low','{\"method\": \"deterministic_fallback\", \"reasons\": [\"same_category\", \"recent_or_active\"], \"signals\": {\"text\": 0.2666464891041162, \"details\": null, \"category\": 1, \"locality\": 0, \"semantic\": null, \"temporal\": 0.9986508751902587, \"geographic\": 0}, \"score_kind\": \"similarity_index\", \"used_signals\": [\"category\", \"text\", \"geographic\", \"locality\", \"temporal\"]}','consent_not_given','not_duplicate',31,'2026-11-25 21:21:49',NULL,'2026-11-25 21:05:13','2026-11-25 21:21:49',NULL,NULL,NULL),(5,1920,25,29,NULL,1.0000,0.2871,NULL,0.5933,0.0000,0.9986,0.0000,0.4946,61,'medium','{\"method\": \"deterministic_fallback\", \"reasons\": [\"same_category\", \"nearby_coordinates\", \"recent_or_active\"], \"signals\": {\"text\": 0.28714859437751006, \"details\": null, \"category\": 1, \"locality\": 0, \"semantic\": null, \"temporal\": 0.998613457635718, \"geographic\": 0.5933333333333333}, \"score_kind\": \"similarity_index\", \"used_signals\": [\"category\", \"text\", \"geographic\", \"locality\", \"temporal\"]}','consent_not_given','pending',NULL,NULL,NULL,'2026-11-25 21:24:47','2026-11-25 21:24:47',NULL,NULL,NULL),(6,1920,28,29,NULL,1.0000,0.3064,0.9600,0.0000,1.0000,1.0000,0.0000,0.7016,1222,'medium','{\"method\": \"semantic_and_deterministic\", \"reasons\": [\"same_category\", \"similar_meaning\", \"same_locality\", \"recent_or_active\"], \"signals\": {\"text\": 0.30641025641025643, \"details\": null, \"category\": 1, \"locality\": 1, \"semantic\": 0.96, \"temporal\": 0.9999625824454592, \"geographic\": 0}, \"score_kind\": \"similarity_index\", \"used_signals\": [\"category\", \"text\", \"semantic\", \"geographic\", \"locality\", \"temporal\"]}','completed','pending',NULL,NULL,NULL,'2026-11-25 21:24:47','2026-11-25 21:24:47',NULL,NULL,NULL),(7,1920,28,31,NULL,1.0000,0.3713,NULL,NULL,1.0000,1.0000,0.0000,0.6259,NULL,'medium','{\"method\": \"deterministic_fallback\", \"reasons\": [\"same_category\", \"similar_words\", \"same_locality\", \"geography_unavailable\", \"recent_or_active\"], \"signals\": {\"text\": 0.37126509853782586, \"details\": null, \"category\": 1, \"locality\": 1, \"semantic\": null, \"temporal\": 0.9999999999991122, \"geographic\": null}, \"score_kind\": \"similarity_index\", \"used_signals\": [\"category\", \"text\", \"locality\", \"temporal\"]}','not_requested','pending',NULL,NULL,NULL,'2026-11-26 08:44:56','2026-11-26 08:44:56',31,'2026-11-26 08:44:56','2026-11-26 08:44:56'),(8,1920,29,31,NULL,1.0000,0.2539,NULL,NULL,1.0000,1.0000,0.0000,0.5561,NULL,'medium','{\"method\": \"deterministic_fallback\", \"reasons\": [\"same_category\", \"same_locality\", \"geography_unavailable\", \"recent_or_active\"], \"signals\": {\"text\": 0.25387596899224807, \"details\": null, \"category\": 1, \"locality\": 1, \"semantic\": null, \"temporal\": 0.999999999999017, \"geographic\": null}, \"score_kind\": \"similarity_index\", \"used_signals\": [\"category\", \"text\", \"locality\", \"temporal\"]}','not_requested','pending',NULL,NULL,NULL,'2026-11-26 08:44:56','2026-11-26 08:44:56',31,'2026-11-26 08:44:56','2026-11-26 08:44:56'),(9,1920,25,31,NULL,1.0000,0.0563,NULL,NULL,0.0000,1.0000,0.0000,0.3373,NULL,'low','{\"method\": \"deterministic_fallback\", \"reasons\": [\"same_category\", \"geography_unavailable\", \"recent_or_active\"], \"signals\": {\"text\": 0.05625, \"details\": null, \"category\": 1, \"locality\": 0, \"semantic\": null, \"temporal\": 0.9999999999992072, \"geographic\": null}, \"score_kind\": \"similarity_index\", \"used_signals\": [\"category\", \"text\", \"locality\", \"temporal\"]}','not_requested','not_duplicate',31,'2026-11-26 08:46:49',NULL,'2026-11-26 08:44:56','2026-11-26 08:46:49',31,'2026-11-26 08:44:56','2026-11-26 08:44:56'),(10,1920,31,34,NULL,0.6800,0.1160,NULL,NULL,NULL,1.0000,0.0000,0.3247,NULL,'low','{\"method\": \"deterministic_fallback\", \"reasons\": [\"related_category\", \"geography_unavailable\", \"recent_or_active\"], \"signals\": {\"text\": 0.11596119929453262, \"details\": null, \"category\": 0.68, \"locality\": null, \"semantic\": null, \"temporal\": 0.9999999999993976, \"geographic\": null}, \"score_kind\": \"similarity_index\", \"used_signals\": [\"category\", \"text\", \"temporal\"]}','consent_not_given','pending',NULL,NULL,NULL,'2026-11-26 23:09:45','2026-11-26 23:09:45',34,'2026-11-26 23:09:45','2026-11-26 23:09:45'),(11,1920,28,34,NULL,0.6800,0.0841,NULL,NULL,NULL,1.0000,0.0000,0.3036,NULL,'low','{\"method\": \"deterministic_fallback\", \"reasons\": [\"related_category\", \"geography_unavailable\", \"recent_or_active\"], \"signals\": {\"text\": 0.08409477263068424, \"details\": null, \"category\": 0.68, \"locality\": null, \"semantic\": null, \"temporal\": 0.9999999999992388, \"geographic\": null}, \"score_kind\": \"similarity_index\", \"used_signals\": [\"category\", \"text\", \"temporal\"]}','consent_not_given','not_duplicate',31,'2026-11-27 20:55:26',NULL,'2026-11-26 23:09:45','2026-11-27 20:55:26',34,'2026-11-26 23:09:45','2026-11-26 23:09:45');
/*!40000 ALTER TABLE `community_duplicate_matches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `community_issue_group_reports`
--

DROP TABLE IF EXISTS `community_issue_group_reports`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `community_issue_group_reports` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `group_id` bigint unsigned NOT NULL,
  `police_report_id` bigint unsigned NOT NULL,
  `added_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `community_issue_group_reports_police_report_id_unique` (`police_report_id`),
  KEY `community_issue_group_reports_added_by_foreign` (`added_by`),
  KEY `community_issue_group_reports_group_id_created_at_index` (`group_id`,`created_at`),
  CONSTRAINT `community_issue_group_reports_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `community_issue_group_reports_group_id_foreign` FOREIGN KEY (`group_id`) REFERENCES `community_issue_groups` (`id`) ON DELETE CASCADE,
  CONSTRAINT `community_issue_group_reports_police_report_id_foreign` FOREIGN KEY (`police_report_id`) REFERENCES `police_reports` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `community_issue_group_reports`
--

LOCK TABLES `community_issue_group_reports` WRITE;
/*!40000 ALTER TABLE `community_issue_group_reports` DISABLE KEYS */;
/*!40000 ALTER TABLE `community_issue_group_reports` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `community_issue_groups`
--

DROP TABLE IF EXISTS `community_issue_groups`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `community_issue_groups` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `municipality_id` bigint unsigned NOT NULL,
  `community_category_id` bigint unsigned DEFAULT NULL,
  `title` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `locality_text` varchar(160) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_by` bigint unsigned DEFAULT NULL,
  `updated_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `community_issue_groups_community_category_id_foreign` (`community_category_id`),
  KEY `community_issue_groups_created_by_foreign` (`created_by`),
  KEY `community_issue_groups_updated_by_foreign` (`updated_by`),
  KEY `community_issue_groups_municipality_id_status_updated_at_index` (`municipality_id`,`status`,`updated_at`),
  KEY `community_issue_groups_status_index` (`status`),
  CONSTRAINT `community_issue_groups_community_category_id_foreign` FOREIGN KEY (`community_category_id`) REFERENCES `community_categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `community_issue_groups_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `community_issue_groups_municipality_id_foreign` FOREIGN KEY (`municipality_id`) REFERENCES `municipalities` (`id`) ON DELETE CASCADE,
  CONSTRAINT `community_issue_groups_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `community_issue_groups`
--

LOCK TABLES `community_issue_groups` WRITE;
/*!40000 ALTER TABLE `community_issue_groups` DISABLE KEYS */;
/*!40000 ALTER TABLE `community_issue_groups` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `community_project_proposals`
--

DROP TABLE IF EXISTS `community_project_proposals`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `community_project_proposals` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `proposer_user_id` bigint unsigned NOT NULL,
  `municipality_id` bigint unsigned NOT NULL,
  `municipality_locality_id` bigint unsigned DEFAULT NULL,
  `title` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(210) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `category` varchar(48) COLLATE utf8mb4_unicode_ci NOT NULL,
  `goals` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `expected_benefits` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `estimated_timeline` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `photo_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'submitted',
  `reviewed_by_user_id` bigint unsigned DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `community_project_proposals_slug_unique` (`slug`),
  KEY `community_project_proposals_proposer_user_id_foreign` (`proposer_user_id`),
  KEY `community_project_proposals_municipality_locality_id_foreign` (`municipality_locality_id`),
  KEY `community_project_proposals_reviewed_by_user_id_foreign` (`reviewed_by_user_id`),
  KEY `project_proposal_municipality_index` (`municipality_id`,`status`,`created_at`),
  KEY `community_project_proposals_category_index` (`category`),
  KEY `community_project_proposals_status_index` (`status`),
  CONSTRAINT `community_project_proposals_municipality_id_foreign` FOREIGN KEY (`municipality_id`) REFERENCES `municipalities` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `community_project_proposals_municipality_locality_id_foreign` FOREIGN KEY (`municipality_locality_id`) REFERENCES `municipality_localities` (`id`) ON DELETE SET NULL,
  CONSTRAINT `community_project_proposals_proposer_user_id_foreign` FOREIGN KEY (`proposer_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `community_project_proposals_reviewed_by_user_id_foreign` FOREIGN KEY (`reviewed_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `community_project_proposals`
--

LOCK TABLES `community_project_proposals` WRITE;
/*!40000 ALTER TABLE `community_project_proposals` DISABLE KEYS */;
INSERT INTO `community_project_proposals` VALUES (1,34,1920,NULL,'Fictional Green Loop rest area for Parku i Qytetit','demo-prizren-project-01','DEMO — Fictional planning concept only; no municipal approval, procurement or real construction is implied. Illustrative budget estimate: €18,500, subject to a future feasibility review. The concept adds shaded seating, native planting and a refill point on an existing park route.','community','Install two accessible shaded rest stops; add drought tolerant native plants; provide a maintained drinking water refill point.','A more comfortable park route for families, older residents and people walking between nearby neighborhoods.','Illustrative 6-month concept','kosova360-demo/project-green-loop.png','completed',31,'2026-11-11 23:44:56','2026-12-01 22:44:56','2026-12-01 22:44:56'),(2,34,1920,NULL,'Fictional neighborhood sports court refresh in Bazhdarhane','demo-prizren-project-02','DEMO — Fictional planning concept only; no municipal approval, procurement or real construction is implied. Illustrative budget estimate: €24,000, to be assessed through a future accessibility and safety review. The concept renews surface markings, seating and lighting at a neighborhood court.','youth','Assess the existing surface; refresh multi-sport markings; add accessible seating and a lighting maintenance plan.','A safer and more welcoming shared recreation space for young people and nearby residents.','Illustrative 8-month concept','kosova360-demo/project-sports-court.png','under_review',NULL,NULL,'2026-12-01 22:44:56','2026-12-01 22:44:56');
/*!40000 ALTER TABLE `community_project_proposals` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `community_routing_rules`
--

DROP TABLE IF EXISTS `community_routing_rules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `community_routing_rules` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `municipality_id` bigint unsigned NOT NULL,
  `community_category_id` bigint unsigned NOT NULL,
  `municipal_department_id` bigint unsigned DEFAULT NULL,
  `external_institution` varchar(160) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `community_routing_unique` (`municipality_id`,`community_category_id`),
  KEY `community_routing_rules_community_category_id_foreign` (`community_category_id`),
  KEY `community_routing_rules_municipal_department_id_foreign` (`municipal_department_id`),
  KEY `community_routing_rules_is_active_index` (`is_active`),
  CONSTRAINT `community_routing_rules_community_category_id_foreign` FOREIGN KEY (`community_category_id`) REFERENCES `community_categories` (`id`) ON DELETE CASCADE,
  CONSTRAINT `community_routing_rules_municipal_department_id_foreign` FOREIGN KEY (`municipal_department_id`) REFERENCES `municipal_departments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `community_routing_rules_municipality_id_foreign` FOREIGN KEY (`municipality_id`) REFERENCES `municipalities` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `community_routing_rules`
--

LOCK TABLES `community_routing_rules` WRITE;
/*!40000 ALTER TABLE `community_routing_rules` DISABLE KEYS */;
/*!40000 ALTER TABLE `community_routing_rules` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `content_translations`
--

DROP TABLE IF EXISTS `content_translations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `content_translations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `content_type` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `content_id` bigint unsigned NOT NULL,
  `field` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `source_locale` varchar(16) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `target_locale` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL,
  `source_hash` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `generated_translation` longtext COLLATE utf8mb4_unicode_ci,
  `translated_text` longtext COLLATE utf8mb4_unicode_ci,
  `status` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `provider` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'gemini',
  `reviewer_id` bigint unsigned DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `error_code` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `content_translations_unique_source_target` (`content_type`,`content_id`,`field`,`source_hash`,`target_locale`),
  KEY `content_translations_reviewer_id_foreign` (`reviewer_id`),
  KEY `content_translations_content_type_content_id_status_index` (`content_type`,`content_id`,`status`),
  CONSTRAINT `content_translations_reviewer_id_foreign` FOREIGN KEY (`reviewer_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=99 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `content_translations`
--

LOCK TABLES `content_translations` WRITE;
/*!40000 ALTER TABLE `content_translations` DISABLE KEYS */;
INSERT INTO `content_translations` VALUES (7,'community_report',27,'title','sq','sr','cd6ed4d0505434829374610593b48ce2f97f7f66d9fc2533daf7867ae502d734','Rupa u blizini gradske škole',NULL,'needs_review','openai',NULL,NULL,NULL,'2026-11-25 20:37:45','2026-11-25 20:41:08'),(8,'community_report',27,'public_title','sq','sr','82197933b0b0b13b5a31faaa67f8724b95bdf9756708657ef7f258c05fa40ba6','Fiktivni izveštaj: rupa u blizini škole',NULL,'needs_review','openai',NULL,NULL,NULL,'2026-11-25 20:39:08','2026-11-25 20:41:17'),(9,'community_report',27,'description','sq','sr','a71306839398d9b25e5ac1e42fcf80c64557a95884af21b3ddf3c76c1a8f7d54','Postoji velika rupa na putu u blizini škole. Molimo vas da je popravite zbog bezbednosti učenika.',NULL,'needs_review','openai',NULL,NULL,NULL,'2026-11-25 20:41:08','2026-11-25 20:41:10'),(10,'community_report',27,'title','sq','en','cd6ed4d0505434829374610593b48ce2f97f7f66d9fc2533daf7867ae502d734','Pothole near the city school',NULL,'needs_review','openai',NULL,NULL,NULL,'2026-11-25 20:41:10','2026-11-25 20:41:12'),(11,'community_report',27,'description','sq','en','a71306839398d9b25e5ac1e42fcf80c64557a95884af21b3ddf3c76c1a8f7d54','There is a large pothole in the road near the school. Please repair it for the safety of the students.',NULL,'needs_review','openai',NULL,NULL,NULL,'2026-11-25 20:41:12','2026-11-25 20:41:13'),(12,'community_report',27,'public_description','sq','sr','2361aa114f4e52a8e3ce5bea9c54ce3341f67f7ab7667097275711e046d929bc','Fiktivni javni sažetak: rupa na putu u blizini škole zahteva popravku.',NULL,'needs_review','openai',NULL,NULL,NULL,'2026-11-25 20:41:17','2026-11-25 20:41:20'),(13,'community_report',27,'public_title','sq','en','82197933b0b0b13b5a31faaa67f8724b95bdf9756708657ef7f258c05fa40ba6','Fictional report: hole near the school',NULL,'needs_review','openai',NULL,NULL,NULL,'2026-11-25 20:41:20','2026-11-25 20:41:21'),(14,'community_report',27,'public_description','sq','en','2361aa114f4e52a8e3ce5bea9c54ce3341f67f7ab7667097275711e046d929bc','Fictional public summary: a pothole in the road near the school needs repair.',NULL,'needs_review','openai',NULL,NULL,NULL,'2026-11-25 20:41:21','2026-11-25 20:41:22'),(15,'community_report',28,'title','en','sq','e475c168776b873a9a97bdd5c298ed6f8d57e9284703bcb7f17995aa5a43118a','Një gropë vërtet e madhe në rrugë',NULL,'needs_review','openai',NULL,NULL,NULL,'2026-11-25 21:04:56','2026-11-25 21:05:01'),(16,'community_report',28,'description','en','sq','e75c3a0514276460a5cd2650834603e649b3b175e3486d014c62382c41b4710f','Gropa në rrugë është shumë e madhe dhe i dëmton makinat.',NULL,'needs_review','openai',NULL,NULL,NULL,'2026-11-25 21:05:01','2026-11-25 21:05:06'),(17,'community_report',28,'title','en','sr','e475c168776b873a9a97bdd5c298ed6f8d57e9284703bcb7f17995aa5a43118a','Zaista velika udarna rupa',NULL,'needs_review','openai',NULL,NULL,NULL,'2026-11-25 21:05:06','2026-11-25 21:05:08'),(18,'community_report',28,'description','en','sr','e75c3a0514276460a5cd2650834603e649b3b175e3486d014c62382c41b4710f','Rupa na putu je zaista velika i oštećuje automobile.',NULL,'needs_review','openai',NULL,NULL,NULL,'2026-11-25 21:05:08','2026-11-25 21:05:13'),(19,'community_report',29,'title','en','sq','cb8691c0a18de081962f46d0603c66ff0a59640f1317ab6dc70152dfab63022d','gropë në rrugë',NULL,'needs_review','openai',NULL,NULL,NULL,'2026-11-25 21:24:35','2026-11-25 21:24:39'),(20,'community_report',29,'description','en','sq','e70e1c273ca77b8ab17129d1273b036f1ce98c429b436e3a967ccae06ccecac5','një gropë në rrugë që dëmton makinat',NULL,'needs_review','openai',NULL,NULL,NULL,'2026-11-25 21:24:39','2026-11-25 21:24:41'),(21,'community_report',29,'title','en','sr','cb8691c0a18de081962f46d0603c66ff0a59640f1317ab6dc70152dfab63022d','udarna rupa',NULL,'needs_review','openai',NULL,NULL,NULL,'2026-11-25 21:24:41','2026-11-25 21:24:43'),(22,'community_report',29,'description','en','sr','e70e1c273ca77b8ab17129d1273b036f1ce98c429b436e3a967ccae06ccecac5','udarna rupa koja oštećuje automobile',NULL,'needs_review','openai',NULL,NULL,NULL,'2026-11-25 21:24:43','2026-11-25 21:24:45'),(23,'community_report',33,'title','en','sq','44dfc09a406eacb35ce988426793715f366fd9a56410d9f8285b0a824e512efe','Dritat e rrugëve të prishura',NULL,'needs_review','openai',NULL,NULL,NULL,'2026-11-27 20:13:35','2026-11-27 20:13:39'),(24,'community_report',33,'description','en','sq','55de2ae214c1c95c182d2ec1803ed9afbc1cc57090ac74def2015f3052a74293','Rruga nuk ka fare ndriçim; të gjitha dritat janë prishur.',NULL,'needs_review','openai',NULL,NULL,NULL,'2026-11-27 20:13:39','2026-11-27 20:13:42'),(25,'community_report',33,'title','en','sr','44dfc09a406eacb35ce988426793715f366fd9a56410d9f8285b0a824e512efe','Покварена улична светла',NULL,'needs_review','openai',NULL,NULL,NULL,'2026-11-27 20:13:42','2026-11-27 20:13:44'),(26,'community_report',33,'description','en','sr','55de2ae214c1c95c182d2ec1803ed9afbc1cc57090ac74def2015f3052a74293','На путу нема никаквих светала, сва су поломљена.',NULL,'needs_review','openai',NULL,NULL,NULL,'2026-11-27 20:13:44','2026-11-27 20:13:46'),(27,'community_report',33,'title','en','bs','44dfc09a406eacb35ce988426793715f366fd9a56410d9f8285b0a824e512efe','neispravna ulična rasvjeta',NULL,'needs_review','openai',NULL,NULL,NULL,'2026-11-27 20:13:46','2026-11-27 20:13:48'),(28,'community_report',33,'description','en','bs','55de2ae214c1c95c182d2ec1803ed9afbc1cc57090ac74def2015f3052a74293','Na cesti nema nikakve rasvjete; sva rasvjetna tijela su pokvarena.',NULL,'needs_review','openai',NULL,NULL,NULL,'2026-11-27 20:13:48','2026-11-27 20:13:50'),(29,'community_report',33,'title','en','tr','44dfc09a406eacb35ce988426793715f366fd9a56410d9f8285b0a824e512efe','bozuk sokak lambaları',NULL,'needs_review','openai',NULL,NULL,NULL,'2026-11-27 20:13:50','2026-11-27 20:13:52'),(30,'community_report',33,'description','en','tr','55de2ae214c1c95c182d2ec1803ed9afbc1cc57090ac74def2015f3052a74293','Yolda hiç ışık yok, hepsi kırılmış.',NULL,'needs_review','openai',NULL,NULL,NULL,'2026-11-27 20:13:52','2026-11-27 20:13:54'),(31,'community_report',34,'title','en','sq','bf43ad0e9ccbece3c8b3ed3537ef01110d9bf7a2b647151c53bcaaa44ba30bcf','Nuk ka shenja trafiku',NULL,'needs_review','openai',NULL,NULL,NULL,'2026-11-27 20:13:54','2026-11-27 20:13:56'),(32,'community_report',34,'description','en','sq','88572ef7abeaf2de55d3693458afff1995a091093fe9266e888029d11f606a03',NULL,NULL,'failed','openai',NULL,NULL,'translation_unavailable','2026-11-27 20:13:56','2026-11-27 20:13:56'),(33,'community_report',34,'title','en','sr','bf43ad0e9ccbece3c8b3ed3537ef01110d9bf7a2b647151c53bcaaa44ba30bcf',NULL,NULL,'failed','openai',NULL,NULL,'translation_unavailable','2026-11-27 20:13:56','2026-11-27 20:13:56'),(34,'community_report',34,'description','en','sr','88572ef7abeaf2de55d3693458afff1995a091093fe9266e888029d11f606a03',NULL,NULL,'failed','openai',NULL,NULL,'translation_unavailable','2026-11-27 20:13:56','2026-11-27 20:13:56'),(35,'community_report',34,'title','en','bs','bf43ad0e9ccbece3c8b3ed3537ef01110d9bf7a2b647151c53bcaaa44ba30bcf',NULL,NULL,'failed','openai',NULL,NULL,'translation_unavailable','2026-11-27 20:13:56','2026-11-27 20:13:56'),(36,'community_report',34,'description','en','bs','88572ef7abeaf2de55d3693458afff1995a091093fe9266e888029d11f606a03',NULL,NULL,'failed','openai',NULL,NULL,'translation_unavailable','2026-11-27 20:13:56','2026-11-27 20:13:56'),(37,'community_report',34,'title','en','tr','bf43ad0e9ccbece3c8b3ed3537ef01110d9bf7a2b647151c53bcaaa44ba30bcf',NULL,NULL,'failed','openai',NULL,NULL,'translation_unavailable','2026-11-27 20:13:56','2026-11-27 20:13:56'),(38,'community_report',34,'description','en','tr','88572ef7abeaf2de55d3693458afff1995a091093fe9266e888029d11f606a03',NULL,NULL,'failed','openai',NULL,NULL,'translation_unavailable','2026-11-27 20:13:56','2026-11-27 20:13:56'),(39,'community_report',35,'title','en','sq','53d2a5bf91ad7feaecebda68f2416de9cb83a5b1083fb182699c55abe62329fd','Koshat e mbeturinave nuk zbrazen.',NULL,'needs_review','openai',NULL,NULL,NULL,'2026-11-27 20:18:34','2026-11-27 20:18:37'),(40,'community_report',35,'description','en','sq','c903f73fe158db448064efa85578712a12926381799db79aa92bea00fbc49835','Kontejnerët e mbeturinave nuk u zbrazën për nja dy javë dhe mbeturinat po derdhen jashtë.',NULL,'needs_review','openai',NULL,NULL,NULL,'2026-11-27 20:18:37','2026-11-27 20:18:41'),(41,'community_report',35,'title','en','sr','53d2a5bf91ad7feaecebda68f2416de9cb83a5b1083fb182699c55abe62329fd','Канте за смеће се не празне.',NULL,'needs_review','openai',NULL,NULL,NULL,'2026-11-27 20:18:41','2026-11-27 20:18:43'),(42,'community_report',35,'description','en','sr','c903f73fe158db448064efa85578712a12926381799db79aa92bea00fbc49835','Контејнери за смеће нису пражњени неколико недеља, па се смеће прелива.',NULL,'needs_review','openai',NULL,NULL,NULL,'2026-11-27 20:18:43','2026-11-27 20:18:46'),(43,'community_report',35,'title','en','bs','53d2a5bf91ad7feaecebda68f2416de9cb83a5b1083fb182699c55abe62329fd','kante za smeće se ne prazne',NULL,'needs_review','openai',NULL,NULL,NULL,'2026-11-27 20:18:46','2026-11-27 20:18:48'),(44,'community_report',35,'description','en','bs','c903f73fe158db448064efa85578712a12926381799db79aa92bea00fbc49835','Kontejneri za smeće nisu pražnjeni nekoliko sedmica, a smeće se prelijeva.',NULL,'needs_review','openai',NULL,NULL,NULL,'2026-11-27 20:18:48','2026-11-27 20:18:51'),(45,'community_report',35,'title','en','tr','53d2a5bf91ad7feaecebda68f2416de9cb83a5b1083fb182699c55abe62329fd','Çöp kutuları boşaltılmıyor.',NULL,'needs_review','openai',NULL,NULL,NULL,'2026-11-27 20:18:51','2026-11-27 20:18:54'),(46,'community_report',35,'description','en','tr','c903f73fe158db448064efa85578712a12926381799db79aa92bea00fbc49835','Çöp konteynerleri birkaç haftadır boşaltılmadı ve çöpler taşmış durumda.',NULL,'needs_review','openai',NULL,NULL,NULL,'2026-11-27 20:18:54','2026-11-27 20:18:56'),(47,'community_report',35,'public_title','en','sq','52a274f582e1ba1af6ad45b32305f4acb2549a313dd084935dcea95ec5c9c850','Problemi po zgjidhet',NULL,'needs_review','openai',NULL,NULL,NULL,'2026-11-27 20:24:37','2026-11-27 20:24:40'),(48,'community_report',35,'public_description','en','sq','5141ef29b95541732d41eb3003c13ff680584272ccaa453fc8a5aee4aa2eaf2c','Koshat e mbeturinave zbrazen çdo ditë.',NULL,'needs_review','openai',NULL,NULL,NULL,'2026-11-27 20:24:40','2026-11-27 20:24:42'),(49,'community_report',35,'public_title','en','sr','52a274f582e1ba1af6ad45b32305f4acb2549a313dd084935dcea95ec5c9c850','Проблем се решава',NULL,'needs_review','openai',NULL,NULL,NULL,'2026-11-27 20:24:42','2026-11-27 20:24:44'),(50,'community_report',35,'public_description','en','sr','5141ef29b95541732d41eb3003c13ff680584272ccaa453fc8a5aee4aa2eaf2c','Канте за смеће се празне сваког дана.',NULL,'needs_review','openai',NULL,NULL,NULL,'2026-11-27 20:24:45','2026-11-27 20:24:47'),(51,'community_report',35,'public_title','en','bs','52a274f582e1ba1af6ad45b32305f4acb2549a313dd084935dcea95ec5c9c850','Problem se rješava.',NULL,'needs_review','openai',NULL,NULL,NULL,'2026-11-27 20:24:47','2026-11-27 20:24:49'),(52,'community_report',35,'public_description','en','bs','5141ef29b95541732d41eb3003c13ff680584272ccaa453fc8a5aee4aa2eaf2c','Kante za smeće se prazne svaki dan.',NULL,'needs_review','openai',NULL,NULL,NULL,'2026-11-27 20:24:49','2026-11-27 20:24:52'),(53,'community_report',35,'public_title','en','tr','52a274f582e1ba1af6ad45b32305f4acb2549a313dd084935dcea95ec5c9c850','Sorun çözülüyor.',NULL,'needs_review','openai',NULL,NULL,NULL,'2026-11-27 20:24:52','2026-11-27 20:24:54'),(54,'community_report',35,'public_description','en','tr','5141ef29b95541732d41eb3003c13ff680584272ccaa453fc8a5aee4aa2eaf2c','Çöp kutuları her gün boşaltılıyor.',NULL,'needs_review','openai',NULL,NULL,NULL,'2026-11-27 20:24:54','2026-11-27 20:24:56'),(55,'community_report',35,'public_title','en','rom-x-kos','52a274f582e1ba1af6ad45b32305f4acb2549a313dd084935dcea95ec5c9c850','O problem rešinel pes.',NULL,'needs_review','openai',NULL,NULL,NULL,'2026-11-28 12:13:20','2026-11-28 12:13:26'),(56,'community_report',35,'public_description','en','rom-x-kos','5141ef29b95541732d41eb3003c13ff680584272ccaa453fc8a5aee4aa2eaf2c','Sako dives, e kanta šućaren.',NULL,'needs_review','openai',NULL,NULL,NULL,'2026-11-28 12:13:26','2026-11-28 12:13:33'),(57,'community_report',27,'public_title','sq','rom-x-kos','82197933b0b0b13b5a31faaa67f8724b95bdf9756708657ef7f258c05fa40ba6','Raporto fiktivno: xuv paše škola',NULL,'needs_review','openai',NULL,NULL,NULL,'2026-11-28 12:13:33','2026-11-28 12:13:36'),(58,'community_report',27,'public_description','sq','rom-x-kos','2361aa114f4e52a8e3ce5bea9c54ce3341f67f7ab7667097275711e046d929bc','Jekh fiktivno javno vakeripe: jekh jama ando drom paše e sikljovni trubul te popravinelpe.',NULL,'needs_review','openai',NULL,NULL,NULL,'2026-11-28 12:13:36','2026-11-28 12:13:44'),(59,'police_report',37,'description','sq','tr','6fed1bd1d5b5811a1033f5402fff00f98c828f77a366a63081649af019208f45',NULL,'Kurgusal test: kayıp bir eşya test ofisinde bulundu.','approved','openai',NULL,'2026-11-30 15:34:23',NULL,'2026-11-30 15:30:33','2026-11-30 15:34:23'),(60,'police_report',37,'description','sq','en','6fed1bd1d5b5811a1033f5402fff00f98c828f77a366a63081649af019208f45',NULL,'Fictional test: a lost item was found in the testing office.','approved','openai',NULL,'2026-11-30 15:34:28',NULL,'2026-11-30 15:34:25','2026-11-30 15:34:28'),(61,'police_report',43,'title','en','sq','149dca6b4ae67a5131c4139be43a619074b56b5e02f427d10e27dbd3a56e0f66',NULL,'Makina e parkuar në mënyrë të paligjshme','approved','openai',NULL,'2026-11-30 19:49:33',NULL,'2026-11-30 19:49:18','2026-11-30 19:49:33'),(62,'police_report',43,'description','en','sq','1ebc4150d65447359cd69ce6d697a0247890f87aae5280aae44d32c4ed37019a',NULL,'makinë që bllokon trotuarin','approved','openai',NULL,'2026-11-30 19:49:33',NULL,'2026-11-30 19:49:27','2026-11-30 19:49:33'),(63,'police_report',44,'title','en','sq','aede5000472029210f5f58c76b8be71a64b49f49c32158937a602f7ce136a757',NULL,'Makinë që bllokon trotuarin','approved','openai',NULL,'2026-11-30 20:00:45',NULL,'2026-11-30 20:00:38','2026-11-30 20:00:45'),(64,'police_report',44,'description','en','sq','5ff62d024418d0f44ce44f0ff8e7744c5b20a53ea40a74c89588210791d15484',NULL,'Makina e parkuar në mënyrë të paligjshme, duke bllokuar trotuarin për këmbësorët','approved','openai',NULL,'2026-11-30 20:00:46',NULL,'2026-11-30 20:00:42','2026-11-30 20:00:46'),(65,'police_report',47,'title','en','sq','2e99758548972a8e8822ad47fa1017ff72f06f3ff6a016851f45c398732bc50c',NULL,'Ky është një test.','approved','openai',NULL,'2026-11-30 20:23:25',NULL,'2026-11-30 20:23:19','2026-11-30 20:23:25'),(66,'police_report',47,'description','en','sq','3b8b4446e52460ae8d1b8e583de29c0681953fa092de5659d150cef96a5297d0',NULL,'Ky është një test për përkthim.','approved','openai',NULL,'2026-11-30 20:23:25',NULL,'2026-11-30 20:23:23','2026-11-30 20:23:25'),(67,'police_report',49,'title','en','sq','2e99758548972a8e8822ad47fa1017ff72f06f3ff6a016851f45c398732bc50c',NULL,'Ky është një test.','approved','openai',NULL,'2026-12-01 21:02:59',NULL,'2026-12-01 21:02:52','2026-12-01 21:02:59'),(68,'police_report',49,'description','en','sq','3b8b4446e52460ae8d1b8e583de29c0681953fa092de5659d150cef96a5297d0',NULL,'Ky është një test për përkthim.','approved','openai',NULL,'2026-12-01 21:02:59',NULL,'2026-12-01 21:02:57','2026-12-01 21:02:59'),(69,'police_report',50,'title','en','sq','2e99758548972a8e8822ad47fa1017ff72f06f3ff6a016851f45c398732bc50c',NULL,'Ky është një test.','approved','openai',NULL,'2026-12-01 21:14:20',NULL,'2026-12-01 21:14:15','2026-12-01 21:14:20'),(70,'police_report',50,'description','en','sq','3b8b4446e52460ae8d1b8e583de29c0681953fa092de5659d150cef96a5297d0',NULL,'Ky është një test për përkthim.','approved','openai',NULL,'2026-12-01 21:14:20',NULL,'2026-12-01 21:14:18','2026-12-01 21:14:20'),(71,'police_report',51,'title','en','sq','2e99758548972a8e8822ad47fa1017ff72f06f3ff6a016851f45c398732bc50c',NULL,'Ky është një test.','approved','openai',NULL,'2026-12-01 21:24:12',NULL,'2026-12-01 21:24:06','2026-12-01 21:24:12'),(72,'police_report',51,'description','en','sq','3b8b4446e52460ae8d1b8e583de29c0681953fa092de5659d150cef96a5297d0',NULL,'Ky është një test për përkthim.','approved','openai',NULL,'2026-12-01 21:24:12',NULL,'2026-12-01 21:24:08','2026-12-01 21:24:12'),(73,'police_report',52,'title','en','sq','2e99758548972a8e8822ad47fa1017ff72f06f3ff6a016851f45c398732bc50c',NULL,'Ky është një test.','approved','openai',NULL,'2026-12-01 21:26:16',NULL,'2026-12-01 21:26:12','2026-12-01 21:26:16'),(74,'police_report',52,'description','en','sq','3b8b4446e52460ae8d1b8e583de29c0681953fa092de5659d150cef96a5297d0',NULL,'Ky është një test për përkthim.','approved','openai',NULL,'2026-12-01 21:26:16',NULL,'2026-12-01 21:26:14','2026-12-01 21:26:16'),(75,'police_report',52,'title','en','bs','2e99758548972a8e8822ad47fa1017ff72f06f3ff6a016851f45c398732bc50c',NULL,'Ovo je test.','approved','openai',NULL,'2026-12-01 21:26:36',NULL,'2026-12-01 21:26:32','2026-12-01 21:26:36'),(76,'police_report',52,'description','en','bs','3b8b4446e52460ae8d1b8e583de29c0681953fa092de5659d150cef96a5297d0',NULL,'Ovo je test za prijevod.','approved','openai',NULL,'2026-12-01 21:26:36',NULL,'2026-12-01 21:26:34','2026-12-01 21:26:36'),(77,'civic_reward',7,'name','en','en','4fc92304452a76c1bb1b89cbe6ce79733034446332bc2cd798583d909047f844','Free Public Transport','Free Public Transport','approved','manual_demo',NULL,NULL,NULL,'2026-12-01 22:44:56','2026-12-01 22:44:56'),(78,'civic_reward',7,'name','en','sq','4fc92304452a76c1bb1b89cbe6ce79733034446332bc2cd798583d909047f844','Transport publik falas',NULL,'needs_review','manual_demo',NULL,NULL,NULL,'2026-12-01 22:44:56','2026-12-01 22:44:56'),(79,'civic_reward',7,'name','en','sr','4fc92304452a76c1bb1b89cbe6ce79733034446332bc2cd798583d909047f844','Besplatan javni prevoz',NULL,'needs_review','manual_demo',NULL,NULL,NULL,'2026-12-01 22:44:56','2026-12-01 22:44:56'),(80,'civic_reward',7,'name','en','bs','4fc92304452a76c1bb1b89cbe6ce79733034446332bc2cd798583d909047f844','Besplatan javni prijevoz',NULL,'needs_review','manual_demo',NULL,NULL,NULL,'2026-12-01 22:44:56','2026-12-01 22:44:56'),(81,'civic_reward',7,'name','en','tr','4fc92304452a76c1bb1b89cbe6ce79733034446332bc2cd798583d909047f844','Ücretsiz toplu taşıma',NULL,'needs_review','manual_demo',NULL,NULL,NULL,'2026-12-01 22:44:56','2026-12-01 22:44:56'),(82,'civic_reward',7,'name','en','rom-x-kos','4fc92304452a76c1bb1b89cbe6ce79733034446332bc2cd798583d909047f844','Transporto publiko gratis',NULL,'needs_review','manual_demo',NULL,NULL,NULL,'2026-12-01 22:44:56','2026-12-01 22:44:56'),(83,'civic_reward',7,'description','en','en','62a831aaa8ec644f39e286402157da3b2e28bbff086a16e6ff16d5eee6ccf923','Fictional competition demonstration reward representing free public transport access for eligible participating citizens. It is not an actual pass or offer and is not endorsed by Prizren Municipality or any transport operator.','Fictional competition demonstration reward representing free public transport access for eligible participating citizens. It is not an actual pass or offer and is not endorsed by Prizren Municipality or any transport operator.','approved','manual_demo',NULL,NULL,NULL,'2026-12-01 22:44:56','2026-12-01 22:44:56'),(84,'civic_reward',7,'description','en','sq','62a831aaa8ec644f39e286402157da3b2e28bbff086a16e6ff16d5eee6ccf923','Shpërblim fiktiv për demonstrim në garë, që paraqet qasje falas në transport publik për qytetarët pjesëmarrës që plotësojnë kushtet. Nuk është biletë apo ofertë reale dhe nuk mbështetet nga Komuna e Prizrenit apo ndonjë operator transporti.',NULL,'needs_review','manual_demo',NULL,NULL,NULL,'2026-12-01 22:44:56','2026-12-01 22:44:56'),(85,'civic_reward',7,'description','en','sr','62a831aaa8ec644f39e286402157da3b2e28bbff086a16e6ff16d5eee6ccf923','Fiktivna nagrada za demonstraciju na takmičenju koja predstavlja besplatan pristup javnom prevozu za građane koji ispunjavaju uslove. Nije stvarna karta ni ponuda i ne podržavaju je Opština Prizren niti bilo koji prevoznik.',NULL,'needs_review','manual_demo',NULL,NULL,NULL,'2026-12-01 22:44:56','2026-12-01 22:44:56'),(86,'civic_reward',7,'description','en','bs','62a831aaa8ec644f39e286402157da3b2e28bbff086a16e6ff16d5eee6ccf923','Fiktivna nagrada za demonstraciju na takmičenju koja predstavlja besplatan pristup javnom prijevozu za građane koji ispunjavaju uslove. Nije stvarna karta ni ponuda i ne podržavaju je Općina Prizren niti bilo koji prijevoznik.',NULL,'needs_review','manual_demo',NULL,NULL,NULL,'2026-12-01 22:44:56','2026-12-01 22:44:56'),(87,'civic_reward',7,'description','en','tr','62a831aaa8ec644f39e286402157da3b2e28bbff086a16e6ff16d5eee6ccf923','Yarışma sunumu için oluşturulmuş, uygun katılımcılara ücretsiz toplu taşıma erişimini temsil eden kurgusal bir ödüldür. Gerçek bir bilet veya teklif değildir; Prizren Belediyesi ya da herhangi bir ulaşım işletmesi tarafından sunulmamaktadır.',NULL,'needs_review','manual_demo',NULL,NULL,NULL,'2026-12-01 22:44:56','2026-12-01 22:44:56'),(88,'civic_reward',7,'description','en','rom-x-kos','62a831aaa8ec644f39e286402157da3b2e28bbff086a16e6ff16d5eee6ccf923','Fiktivno nagrada pala prezentacija pala konkursi. O reprezentinel javno transporto gratis pala manuša save participirinel thaj keren o uslove. Na si čači karta vaj oferta, thaj na del la o Komuna e Prizrenes ni varesavo transport operatori.',NULL,'needs_review','manual_demo',NULL,NULL,NULL,'2026-12-01 22:44:56','2026-12-01 22:44:56'),(89,'civic_reward',7,'redemption_instructions','en','en','867536cc91ae575a4dca5b148a2486647392f31fc37ab5f5187cf45cc90a93f1','Submit a request to demonstrate the review workflow. A pending request has no travel value and does not create a pass, booking or payment.','Submit a request to demonstrate the review workflow. A pending request has no travel value and does not create a pass, booking or payment.','approved','manual_demo',NULL,NULL,NULL,'2026-12-01 22:44:56','2026-12-01 22:44:56'),(90,'civic_reward',7,'redemption_instructions','en','sq','867536cc91ae575a4dca5b148a2486647392f31fc37ab5f5187cf45cc90a93f1','Dërgoni një kërkesë për të demonstruar procesin e shqyrtimit. Kërkesa në pritje nuk ka vlerë udhëtimi dhe nuk krijon biletë, rezervim apo pagesë.',NULL,'needs_review','manual_demo',NULL,NULL,NULL,'2026-12-01 22:44:56','2026-12-01 22:44:56'),(91,'civic_reward',7,'redemption_instructions','en','sr','867536cc91ae575a4dca5b148a2486647392f31fc37ab5f5187cf45cc90a93f1','Pošaljite zahtev radi prikaza postupka pregleda. Zahtev na čekanju nema vrednost za putovanje i ne stvara kartu, rezervaciju niti plaćanje.',NULL,'needs_review','manual_demo',NULL,NULL,NULL,'2026-12-01 22:44:56','2026-12-01 22:44:56'),(92,'civic_reward',7,'redemption_instructions','en','bs','867536cc91ae575a4dca5b148a2486647392f31fc37ab5f5187cf45cc90a93f1','Pošaljite zahtjev radi prikaza postupka pregleda. Zahtjev na čekanju nema vrijednost za putovanje i ne stvara kartu, rezervaciju niti plaćanje.',NULL,'needs_review','manual_demo',NULL,NULL,NULL,'2026-12-01 22:44:56','2026-12-01 22:44:56'),(93,'civic_reward',7,'redemption_instructions','en','tr','867536cc91ae575a4dca5b148a2486647392f31fc37ab5f5187cf45cc90a93f1','İnceleme sürecini göstermek için bir talep gönderin. Bekleyen talebin ulaşım değeri yoktur; bilet, rezervasyon veya ödeme oluşturmaz.',NULL,'needs_review','manual_demo',NULL,NULL,NULL,'2026-12-01 22:44:56','2026-12-01 22:44:56'),(94,'civic_reward',7,'redemption_instructions','en','rom-x-kos','867536cc91ae575a4dca5b148a2486647392f31fc37ab5f5187cf45cc90a93f1','Bičhaven e mangavipe pala te sikaves o dikhipen. O mangavipe ande ašaribe na del dromutno barvalipe thaj na kerel karta, rezervacija vaj poťinibe.',NULL,'needs_review','manual_demo',NULL,NULL,NULL,'2026-12-01 22:44:56','2026-12-01 22:44:56'),(95,'police_report',58,'title','en','sq','149dca6b4ae67a5131c4139be43a619074b56b5e02f427d10e27dbd3a56e0f66',NULL,'Automjet i parkuar ilegalisht','approved','openai',NULL,'2026-12-02 21:11:21',NULL,'2026-12-02 21:11:12','2026-12-02 21:11:21'),(96,'police_report',58,'description','en','sq','c84b7932e0cf9979994d21d10ebc29cedd127ee8fcb400d99ea7c4ffcdaad570',NULL,'një makinë e parkuar në trotuar që pengon këmbësorët','approved','openai',NULL,'2026-12-02 21:11:21',NULL,'2026-12-02 21:11:17','2026-12-02 21:11:21'),(97,'police_report',61,'title','en','sq','1eb314ded71c261fd4f871b02383d3306eccbd43cfccd2285dac3c187ae8582f',NULL,'Automjet i parkuar në mënyrë të paligjshme','approved','openai',NULL,'2026-12-02 21:27:34',NULL,'2026-12-02 21:27:29','2026-12-02 21:27:34'),(98,'police_report',61,'description','en','sq','4f44b923c05edf04ac337bc21b0d83b8c144e88d27da20ce6f568890aa43c3b0',NULL,'Makinë e parkuar në mënyrë të paligjshme në anë të rrugës','approved','openai',NULL,'2026-12-02 21:27:34',NULL,'2026-12-02 21:27:32','2026-12-02 21:27:34');
/*!40000 ALTER TABLE `content_translations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `failed_jobs`
--

DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
  KEY `failed_jobs_connection_queue_failed_at_index` (`connection`,`queue`,`failed_at`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `failed_jobs`
--

LOCK TABLES `failed_jobs` WRITE;
/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
INSERT INTO `failed_jobs` VALUES (1,'2d93c56c-6b3f-48f8-b750-86df18faf6b3','database','default','{\"uuid\":\"2d93c56c-6b3f-48f8-b750-86df18faf6b3\",\"displayName\":\"App\\\\Jobs\\\\TranslateCommunityReport\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":2,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":240,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Jobs\\\\TranslateCommunityReport\",\"command\":\"O:33:\\\"App\\\\Jobs\\\\TranslateCommunityReport\\\":4:{s:8:\\\"reportId\\\";i:32;s:13:\\\"publicSummary\\\";b:0;s:10:\\\"connection\\\";s:8:\\\"database\\\";s:15:\\\"uniqueLockOwner\\\";s:16:\\\"6oFXRzgz8kx3MVWa\\\";}\",\"batchId\":null},\"createdAt\":1795725893,\"illuminate:log:context\":{\"data\":[],\"hidden\":{\"laravel_unique_job_cache_store\":\"s:5:\\\"redis\\\";\",\"laravel_unique_job_key\":\"s:92:\\\"laravel_unique_job:App\\\\Jobs\\\\TranslateCommunityReport:community-report-translation:32:private\\\";\",\"laravel_unique_job_lock_owner\":\"s:16:\\\"6oFXRzgz8kx3MVWa\\\";\"}},\"delay\":null}','Error: Typed property App\\Jobs\\TranslateCommunityReport::$targetLocale must not be accessed before initialization in C:\\laragon\\www\\Police connect-Kosovo\\app\\Jobs\\TranslateCommunityReport.php:101\nStack trace:\n#0 C:\\laragon\\www\\Police connect-Kosovo\\app\\Jobs\\TranslateCommunityReport.php(52): App\\Jobs\\TranslateCommunityReport->translate(Object(App\\Services\\Language\\TranslationService), Object(App\\Services\\Language\\LanguageDetectionService))\n#1 C:\\laragon\\www\\Police connect-Kosovo\\app\\Services\\AI\\Gateway\\AiExecutionIdentityRegistry.php(44): App\\Jobs\\TranslateCommunityReport->App\\Jobs\\{closure}()\n#2 C:\\laragon\\www\\Police connect-Kosovo\\app\\Jobs\\TranslateCommunityReport.php(51): App\\Services\\AI\\Gateway\\AiExecutionIdentityRegistry->withinTranslationJob(Object(App\\Jobs\\TranslateCommunityReport), Object(Closure))\n#3 C:\\laragon\\www\\Police connect-Kosovo\\vendor\\laravel\\framework\\src\\Illuminate\\Container\\BoundMethod.php(36): App\\Jobs\\TranslateCommunityReport->handle(Object(App\\Services\\Language\\TranslationService), Object(App\\Services\\Language\\LanguageDetectionService), Object(App\\Services\\AI\\Gateway\\AiExecutionIdentityRegistry))\n#4 C:\\laragon\\www\\Police connect-Kosovo\\vendor\\laravel\\framework\\src\\Illuminate\\Container\\Util.php(43): Illuminate\\Container\\BoundMethod::Illuminate\\Container\\{closure}()\n#5 C:\\laragon\\www\\Police connect-Kosovo\\vendor\\laravel\\framework\\src\\Illuminate\\Container\\BoundMethod.php(96): Illuminate\\Container\\Util::unwrapIfClosure(Object(Closure))\n#6 C:\\laragon\\www\\Police connect-Kosovo\\vendor\\laravel\\framework\\src\\Illuminate\\Container\\BoundMethod.php(35): Illuminate\\Container\\BoundMethod::callBoundMethod(Object(Illuminate\\Foundation\\Application), Array, Object(Closure))\n#7 C:\\laragon\\www\\Police connect-Kosovo\\vendor\\laravel\\framework\\src\\Illuminate\\Container\\Container.php(803): Illuminate\\Container\\BoundMethod::call(Object(Illuminate\\Foundation\\Application), Array, Array, NULL)\n#8 C:\\laragon\\www\\Police connect-Kosovo\\vendor\\laravel\\framework\\src\\Illuminate\\Bus\\Dispatcher.php(136): Illuminate\\Container\\Container->call(Array)\n#9 C:\\laragon\\www\\Police connect-Kosovo\\vendor\\laravel\\framework\\src\\Illuminate\\Pipeline\\Pipeline.php(180): Illuminate\\Bus\\Dispatcher->Illuminate\\Bus\\{closure}(Object(App\\Jobs\\TranslateCommunityReport))\n#10 C:\\laragon\\www\\Police connect-Kosovo\\vendor\\laravel\\framework\\src\\Illuminate\\Pipeline\\Pipeline.php(137): Illuminate\\Pipeline\\Pipeline->Illuminate\\Pipeline\\{closure}(Object(App\\Jobs\\TranslateCommunityReport))\n#11 C:\\laragon\\www\\Police connect-Kosovo\\vendor\\laravel\\framework\\src\\Illuminate\\Bus\\Dispatcher.php(140): Illuminate\\Pipeline\\Pipeline->then(Object(Closure))\n#12 C:\\laragon\\www\\Police connect-Kosovo\\vendor\\laravel\\framework\\src\\Illuminate\\Queue\\CallQueuedHandler.php(159): Illuminate\\Bus\\Dispatcher->dispatchNow(Object(App\\Jobs\\TranslateCommunityReport), false)\n#13 C:\\laragon\\www\\Police connect-Kosovo\\vendor\\laravel\\framework\\src\\Illuminate\\Pipeline\\Pipeline.php(180): Illuminate\\Queue\\CallQueuedHandler->Illuminate\\Queue\\{closure}(Object(App\\Jobs\\TranslateCommunityReport))\n#14 C:\\laragon\\www\\Police connect-Kosovo\\vendor\\laravel\\framework\\src\\Illuminate\\Pipeline\\Pipeline.php(137): Illuminate\\Pipeline\\Pipeline->Illuminate\\Pipeline\\{closure}(Object(App\\Jobs\\TranslateCommunityReport))\n#15 C:\\laragon\\www\\Police connect-Kosovo\\vendor\\laravel\\framework\\src\\Illuminate\\Queue\\CallQueuedHandler.php(148): Illuminate\\Pipeline\\Pipeline->then(Object(Closure))\n#16 C:\\laragon\\www\\Police connect-Kosovo\\vendor\\laravel\\framework\\src\\Illuminate\\Queue\\CallQueuedHandler.php(86): Illuminate\\Queue\\CallQueuedHandler->dispatchThroughMiddleware(Object(Illuminate\\Queue\\Jobs\\DatabaseJob), Object(App\\Jobs\\TranslateCommunityReport))\n#17 C:\\laragon\\www\\Police connect-Kosovo\\vendor\\laravel\\framework\\src\\Illuminate\\Queue\\Jobs\\Job.php(102): Illuminate\\Queue\\CallQueuedHandler->call(Object(Illuminate\\Queue\\Jobs\\DatabaseJob), Array)\n#18 C:\\laragon\\www\\Police connect-Kosovo\\vendor\\laravel\\framework\\src\\Illuminate\\Queue\\Worker.php(639): Illuminate\\Queue\\Jobs\\Job->fire()\n#19 C:\\laragon\\www\\Police connect-Kosovo\\vendor\\laravel\\framework\\src\\Illuminate\\Queue\\Worker.php(580): Illuminate\\Queue\\Worker->process(\'database\', Object(Illuminate\\Queue\\Jobs\\DatabaseJob), Object(Illuminate\\Queue\\WorkerOptions))\n#20 C:\\laragon\\www\\Police connect-Kosovo\\vendor\\laravel\\framework\\src\\Illuminate\\Queue\\Worker.php(289): Illuminate\\Queue\\Worker->runJob(Object(Illuminate\\Queue\\Jobs\\DatabaseJob), \'database\', Object(Illuminate\\Queue\\WorkerOptions))\n#21 C:\\laragon\\www\\Police connect-Kosovo\\vendor\\laravel\\framework\\src\\Illuminate\\Queue\\Console\\WorkCommand.php(152): Illuminate\\Queue\\Worker->daemon(\'database\', \'default\', Object(Illuminate\\Queue\\WorkerOptions))\n#22 C:\\laragon\\www\\Police connect-Kosovo\\vendor\\laravel\\framework\\src\\Illuminate\\Queue\\Console\\WorkCommand.php(135): Illuminate\\Queue\\Console\\WorkCommand->runWorker(\'database\', \'default\')\n#23 C:\\laragon\\www\\Police connect-Kosovo\\vendor\\laravel\\framework\\src\\Illuminate\\Container\\BoundMethod.php(36): Illuminate\\Queue\\Console\\WorkCommand->handle()\n#24 C:\\laragon\\www\\Police connect-Kosovo\\vendor\\laravel\\framework\\src\\Illuminate\\Container\\Util.php(43): Illuminate\\Container\\BoundMethod::Illuminate\\Container\\{closure}()\n#25 C:\\laragon\\www\\Police connect-Kosovo\\vendor\\laravel\\framework\\src\\Illuminate\\Container\\BoundMethod.php(96): Illuminate\\Container\\Util::unwrapIfClosure(Object(Closure))\n#26 C:\\laragon\\www\\Police connect-Kosovo\\vendor\\laravel\\framework\\src\\Illuminate\\Container\\BoundMethod.php(35): Illuminate\\Container\\BoundMethod::callBoundMethod(Object(Illuminate\\Foundation\\Application), Array, Object(Closure))\n#27 C:\\laragon\\www\\Police connect-Kosovo\\vendor\\laravel\\framework\\src\\Illuminate\\Container\\Container.php(803): Illuminate\\Container\\BoundMethod::call(Object(Illuminate\\Foundation\\Application), Array, Array, NULL)\n#28 C:\\laragon\\www\\Police connect-Kosovo\\vendor\\laravel\\framework\\src\\Illuminate\\Console\\Command.php(292): Illuminate\\Container\\Container->call(Array)\n#29 C:\\laragon\\www\\Police connect-Kosovo\\vendor\\symfony\\console\\Command\\Command.php(341): Illuminate\\Console\\Command->execute(Object(Symfony\\Component\\Console\\Input\\ArgvInput), Object(Illuminate\\Console\\OutputStyle))\n#30 C:\\laragon\\www\\Police connect-Kosovo\\vendor\\laravel\\framework\\src\\Illuminate\\Console\\Command.php(261): Symfony\\Component\\Console\\Command\\Command->run(Object(Symfony\\Component\\Console\\Input\\ArgvInput), Object(Illuminate\\Console\\OutputStyle))\n#31 C:\\laragon\\www\\Police connect-Kosovo\\vendor\\symfony\\console\\Application.php(1127): Illuminate\\Console\\Command->run(Object(Symfony\\Component\\Console\\Input\\ArgvInput), Object(Symfony\\Component\\Console\\Output\\ConsoleOutput))\n#32 C:\\laragon\\www\\Police connect-Kosovo\\vendor\\symfony\\console\\Application.php(357): Symfony\\Component\\Console\\Application->doRunCommand(Object(Illuminate\\Queue\\Console\\WorkCommand), Object(Symfony\\Component\\Console\\Input\\ArgvInput), Object(Symfony\\Component\\Console\\Output\\ConsoleOutput))\n#33 C:\\laragon\\www\\Police connect-Kosovo\\vendor\\symfony\\console\\Application.php(196): Symfony\\Component\\Console\\Application->doRun(Object(Symfony\\Component\\Console\\Input\\ArgvInput), Object(Symfony\\Component\\Console\\Output\\ConsoleOutput))\n#34 C:\\laragon\\www\\Police connect-Kosovo\\vendor\\laravel\\framework\\src\\Illuminate\\Foundation\\Console\\Kernel.php(205): Symfony\\Component\\Console\\Application->run(Object(Symfony\\Component\\Console\\Input\\ArgvInput), Object(Symfony\\Component\\Console\\Output\\ConsoleOutput))\n#35 C:\\laragon\\www\\Police connect-Kosovo\\vendor\\laravel\\framework\\src\\Illuminate\\Foundation\\Application.php(1243): Illuminate\\Foundation\\Console\\Kernel->handle(Object(Symfony\\Component\\Console\\Input\\ArgvInput), Object(Symfony\\Component\\Console\\Output\\ConsoleOutput))\n#36 C:\\laragon\\www\\Police connect-Kosovo\\artisan(16): Illuminate\\Foundation\\Application->handleCommand(Object(Symfony\\Component\\Console\\Input\\ArgvInput))\n#37 {main}','2026-11-27 20:13:34');
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `job_batches`
--

DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `job_batches` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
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
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` smallint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB AUTO_INCREMENT=69 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jobs`
--

LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
INSERT INTO `jobs` VALUES (6,'translation-e2e-yb6ymjao0b-hold','{\"uuid\":\"4601d2e1-fe18-4a01-b842-03a0faa6bc59\",\"displayName\":\"App\\\\Jobs\\\\DetectCommunityReportDuplicates\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":3,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":\"20,90\",\"timeout\":90,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Jobs\\\\DetectCommunityReportDuplicates\",\"command\":\"O:40:\\\"App\\\\Jobs\\\\DetectCommunityReportDuplicates\\\":3:{s:8:\\\"reportId\\\";i:27;s:10:\\\"connection\\\";s:8:\\\"database\\\";s:15:\\\"uniqueLockOwner\\\";s:16:\\\"QK0p0MVq8KoJiVeS\\\";}\",\"batchId\":null},\"createdAt\":1795642658,\"illuminate:log:context\":{\"data\":[],\"hidden\":{\"laravel_unique_job_cache_store\":\"s:5:\\\"redis\\\";\",\"laravel_unique_job_key\":\"s:99:\\\"laravel_unique_job:App\\\\Jobs\\\\DetectCommunityReportDuplicates:community-report-duplicate-detection:27\\\";\",\"laravel_unique_job_lock_owner\":\"s:16:\\\"QK0p0MVq8KoJiVeS\\\";\"}},\"delay\":null}',0,NULL,1795642658,1795642658),(53,'default','{\"uuid\":\"88d962a2-87e7-4514-80c2-2a1bc0bb1f82\",\"displayName\":\"App\\\\Jobs\\\\TranslateCommunityReport\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":2,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":\"10,30\",\"timeout\":240,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Jobs\\\\TranslateCommunityReport\",\"command\":\"O:33:\\\"App\\\\Jobs\\\\TranslateCommunityReport\\\":5:{s:8:\\\"reportId\\\";i:32;s:13:\\\"publicSummary\\\";b:0;s:12:\\\"targetLocale\\\";s:2:\\\"sq\\\";s:10:\\\"connection\\\";s:8:\\\"database\\\";s:15:\\\"uniqueLockOwner\\\";s:16:\\\"tEJUdfIhx7IegTWE\\\";}\",\"batchId\":null},\"createdAt\":1795995197,\"illuminate:log:context\":{\"data\":[],\"hidden\":{\"laravel_unique_job_cache_store\":\"s:5:\\\"redis\\\";\",\"laravel_unique_job_key\":\"s:95:\\\"laravel_unique_job:App\\\\Jobs\\\\TranslateCommunityReport:community-report-translation:32:private:sq\\\";\",\"laravel_unique_job_lock_owner\":\"s:16:\\\"tEJUdfIhx7IegTWE\\\";\"}},\"delay\":null}',0,NULL,1795995197,1795995197),(54,'default','{\"uuid\":\"a846bee1-af05-47d6-bb38-c8048eec0380\",\"displayName\":\"App\\\\Jobs\\\\TranslateCommunityReport\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":2,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":\"10,30\",\"timeout\":240,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Jobs\\\\TranslateCommunityReport\",\"command\":\"O:33:\\\"App\\\\Jobs\\\\TranslateCommunityReport\\\":5:{s:8:\\\"reportId\\\";i:34;s:13:\\\"publicSummary\\\";b:0;s:12:\\\"targetLocale\\\";s:2:\\\"sr\\\";s:10:\\\"connection\\\";s:8:\\\"database\\\";s:15:\\\"uniqueLockOwner\\\";s:16:\\\"dxCLFzPXylqmYEaN\\\";}\",\"batchId\":null},\"createdAt\":1795996281,\"illuminate:log:context\":{\"data\":[],\"hidden\":{\"laravel_unique_job_cache_store\":\"s:5:\\\"redis\\\";\",\"laravel_unique_job_key\":\"s:95:\\\"laravel_unique_job:App\\\\Jobs\\\\TranslateCommunityReport:community-report-translation:34:private:sr\\\";\",\"laravel_unique_job_lock_owner\":\"s:16:\\\"dxCLFzPXylqmYEaN\\\";\"}},\"delay\":null}',0,NULL,1795996281,1795996281),(55,'default','{\"uuid\":\"0f20327a-c034-443d-96a5-10ee81783dee\",\"displayName\":\"App\\\\Jobs\\\\TranslateCommunityReport\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":2,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":\"10,30\",\"timeout\":240,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Jobs\\\\TranslateCommunityReport\",\"command\":\"O:33:\\\"App\\\\Jobs\\\\TranslateCommunityReport\\\":5:{s:8:\\\"reportId\\\";i:32;s:13:\\\"publicSummary\\\";b:0;s:12:\\\"targetLocale\\\";s:2:\\\"sr\\\";s:10:\\\"connection\\\";s:8:\\\"database\\\";s:15:\\\"uniqueLockOwner\\\";s:16:\\\"fDTQLrGL8ngj2bBx\\\";}\",\"batchId\":null},\"createdAt\":1795996281,\"illuminate:log:context\":{\"data\":[],\"hidden\":{\"laravel_unique_job_cache_store\":\"s:5:\\\"redis\\\";\",\"laravel_unique_job_key\":\"s:95:\\\"laravel_unique_job:App\\\\Jobs\\\\TranslateCommunityReport:community-report-translation:32:private:sr\\\";\",\"laravel_unique_job_lock_owner\":\"s:16:\\\"fDTQLrGL8ngj2bBx\\\";\"}},\"delay\":null}',0,NULL,1795996281,1795996281),(56,'default','{\"uuid\":\"4d6194f6-8325-4b8f-a6d4-001e42b8c7ee\",\"displayName\":\"App\\\\Jobs\\\\TranslateCommunityReport\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":2,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":\"10,30\",\"timeout\":240,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Jobs\\\\TranslateCommunityReport\",\"command\":\"O:33:\\\"App\\\\Jobs\\\\TranslateCommunityReport\\\":5:{s:8:\\\"reportId\\\";i:35;s:13:\\\"publicSummary\\\";b:0;s:12:\\\"targetLocale\\\";s:9:\\\"rom-x-kos\\\";s:10:\\\"connection\\\";s:8:\\\"database\\\";s:15:\\\"uniqueLockOwner\\\";s:16:\\\"Y8hGFZWj0ELFTVMN\\\";}\",\"batchId\":null},\"createdAt\":1795996295,\"illuminate:log:context\":{\"data\":[],\"hidden\":{\"laravel_unique_job_cache_store\":\"s:5:\\\"redis\\\";\",\"laravel_unique_job_key\":\"s:102:\\\"laravel_unique_job:App\\\\Jobs\\\\TranslateCommunityReport:community-report-translation:35:private:rom-x-kos\\\";\",\"laravel_unique_job_lock_owner\":\"s:16:\\\"Y8hGFZWj0ELFTVMN\\\";\"}},\"delay\":null}',0,NULL,1795996295,1795996295),(57,'default','{\"uuid\":\"f68c4f9b-475b-486c-8a68-1e5f8c250234\",\"displayName\":\"App\\\\Jobs\\\\TranslateCommunityReport\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":2,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":\"10,30\",\"timeout\":240,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Jobs\\\\TranslateCommunityReport\",\"command\":\"O:33:\\\"App\\\\Jobs\\\\TranslateCommunityReport\\\":5:{s:8:\\\"reportId\\\";i:34;s:13:\\\"publicSummary\\\";b:0;s:12:\\\"targetLocale\\\";s:9:\\\"rom-x-kos\\\";s:10:\\\"connection\\\";s:8:\\\"database\\\";s:15:\\\"uniqueLockOwner\\\";s:16:\\\"eWOzbcJF20DzKVnV\\\";}\",\"batchId\":null},\"createdAt\":1795996295,\"illuminate:log:context\":{\"data\":[],\"hidden\":{\"laravel_unique_job_cache_store\":\"s:5:\\\"redis\\\";\",\"laravel_unique_job_key\":\"s:102:\\\"laravel_unique_job:App\\\\Jobs\\\\TranslateCommunityReport:community-report-translation:34:private:rom-x-kos\\\";\",\"laravel_unique_job_lock_owner\":\"s:16:\\\"eWOzbcJF20DzKVnV\\\";\"}},\"delay\":null}',0,NULL,1795996295,1795996295),(58,'default','{\"uuid\":\"0e03dbeb-8149-48ab-b76a-bf21b7f4c5c2\",\"displayName\":\"App\\\\Jobs\\\\TranslateCommunityReport\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":2,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":\"10,30\",\"timeout\":240,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Jobs\\\\TranslateCommunityReport\",\"command\":\"O:33:\\\"App\\\\Jobs\\\\TranslateCommunityReport\\\":5:{s:8:\\\"reportId\\\";i:33;s:13:\\\"publicSummary\\\";b:0;s:12:\\\"targetLocale\\\";s:9:\\\"rom-x-kos\\\";s:10:\\\"connection\\\";s:8:\\\"database\\\";s:15:\\\"uniqueLockOwner\\\";s:16:\\\"zA8NWmDyZFL6GXeK\\\";}\",\"batchId\":null},\"createdAt\":1795996295,\"illuminate:log:context\":{\"data\":[],\"hidden\":{\"laravel_unique_job_cache_store\":\"s:5:\\\"redis\\\";\",\"laravel_unique_job_key\":\"s:102:\\\"laravel_unique_job:App\\\\Jobs\\\\TranslateCommunityReport:community-report-translation:33:private:rom-x-kos\\\";\",\"laravel_unique_job_lock_owner\":\"s:16:\\\"zA8NWmDyZFL6GXeK\\\";\"}},\"delay\":null}',0,NULL,1795996295,1795996295),(59,'default','{\"uuid\":\"544db714-1e2d-4616-be23-ff5c93ccdaec\",\"displayName\":\"App\\\\Jobs\\\\TranslateCommunityReport\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":2,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":\"10,30\",\"timeout\":240,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Jobs\\\\TranslateCommunityReport\",\"command\":\"O:33:\\\"App\\\\Jobs\\\\TranslateCommunityReport\\\":5:{s:8:\\\"reportId\\\";i:32;s:13:\\\"publicSummary\\\";b:0;s:12:\\\"targetLocale\\\";s:9:\\\"rom-x-kos\\\";s:10:\\\"connection\\\";s:8:\\\"database\\\";s:15:\\\"uniqueLockOwner\\\";s:16:\\\"HyL7oNsnBrijey8L\\\";}\",\"batchId\":null},\"createdAt\":1795996295,\"illuminate:log:context\":{\"data\":[],\"hidden\":{\"laravel_unique_job_cache_store\":\"s:5:\\\"redis\\\";\",\"laravel_unique_job_key\":\"s:102:\\\"laravel_unique_job:App\\\\Jobs\\\\TranslateCommunityReport:community-report-translation:32:private:rom-x-kos\\\";\",\"laravel_unique_job_lock_owner\":\"s:16:\\\"HyL7oNsnBrijey8L\\\";\"}},\"delay\":null}',0,NULL,1795996295,1795996295),(60,'default','{\"uuid\":\"d6a03d80-c0c8-4028-9dcf-7444d07e53ff\",\"displayName\":\"App\\\\Jobs\\\\TranslateCommunityReport\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":2,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":\"10,30\",\"timeout\":240,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Jobs\\\\TranslateCommunityReport\",\"command\":\"O:33:\\\"App\\\\Jobs\\\\TranslateCommunityReport\\\":5:{s:8:\\\"reportId\\\";i:29;s:13:\\\"publicSummary\\\";b:0;s:12:\\\"targetLocale\\\";s:9:\\\"rom-x-kos\\\";s:10:\\\"connection\\\";s:8:\\\"database\\\";s:15:\\\"uniqueLockOwner\\\";s:16:\\\"5NTsnQbol2YpSdta\\\";}\",\"batchId\":null},\"createdAt\":1795996295,\"illuminate:log:context\":{\"data\":[],\"hidden\":{\"laravel_unique_job_cache_store\":\"s:5:\\\"redis\\\";\",\"laravel_unique_job_key\":\"s:102:\\\"laravel_unique_job:App\\\\Jobs\\\\TranslateCommunityReport:community-report-translation:29:private:rom-x-kos\\\";\",\"laravel_unique_job_lock_owner\":\"s:16:\\\"5NTsnQbol2YpSdta\\\";\"}},\"delay\":null}',0,NULL,1795996295,1795996295),(61,'default','{\"uuid\":\"4e30b124-8553-41e4-b44b-3c0c07bfa90f\",\"displayName\":\"App\\\\Jobs\\\\TranslateCommunityReport\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":2,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":\"10,30\",\"timeout\":240,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Jobs\\\\TranslateCommunityReport\",\"command\":\"O:33:\\\"App\\\\Jobs\\\\TranslateCommunityReport\\\":5:{s:8:\\\"reportId\\\";i:28;s:13:\\\"publicSummary\\\";b:0;s:12:\\\"targetLocale\\\";s:9:\\\"rom-x-kos\\\";s:10:\\\"connection\\\";s:8:\\\"database\\\";s:15:\\\"uniqueLockOwner\\\";s:16:\\\"9D49IJOLKxKL9A6B\\\";}\",\"batchId\":null},\"createdAt\":1795996295,\"illuminate:log:context\":{\"data\":[],\"hidden\":{\"laravel_unique_job_cache_store\":\"s:5:\\\"redis\\\";\",\"laravel_unique_job_key\":\"s:102:\\\"laravel_unique_job:App\\\\Jobs\\\\TranslateCommunityReport:community-report-translation:28:private:rom-x-kos\\\";\",\"laravel_unique_job_lock_owner\":\"s:16:\\\"9D49IJOLKxKL9A6B\\\";\"}},\"delay\":null}',0,NULL,1795996295,1795996295),(62,'default','{\"uuid\":\"2af82544-c6b9-443b-b741-540fea078541\",\"displayName\":\"App\\\\Jobs\\\\TranslateCommunityReport\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":2,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":\"10,30\",\"timeout\":240,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Jobs\\\\TranslateCommunityReport\",\"command\":\"O:33:\\\"App\\\\Jobs\\\\TranslateCommunityReport\\\":5:{s:8:\\\"reportId\\\";i:32;s:13:\\\"publicSummary\\\";b:0;s:12:\\\"targetLocale\\\";s:2:\\\"sq\\\";s:10:\\\"connection\\\";s:8:\\\"database\\\";s:15:\\\"uniqueLockOwner\\\";s:16:\\\"GQpuh7ddWvtgi6mC\\\";}\",\"batchId\":null},\"createdAt\":1796203236,\"illuminate:log:context\":{\"data\":[],\"hidden\":{\"laravel_unique_job_cache_store\":\"s:5:\\\"redis\\\";\",\"laravel_unique_job_key\":\"s:95:\\\"laravel_unique_job:App\\\\Jobs\\\\TranslateCommunityReport:community-report-translation:32:private:sq\\\";\",\"laravel_unique_job_lock_owner\":\"s:16:\\\"GQpuh7ddWvtgi6mC\\\";\"}},\"delay\":null}',0,NULL,1796203236,1796203236),(63,'default','{\"uuid\":\"05831704-6bf5-450b-88ed-f3d067e3777d\",\"displayName\":\"App\\\\Jobs\\\\TranslateCommunityReport\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":2,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":\"10,30\",\"timeout\":240,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Jobs\\\\TranslateCommunityReport\",\"command\":\"O:33:\\\"App\\\\Jobs\\\\TranslateCommunityReport\\\":5:{s:8:\\\"reportId\\\";i:34;s:13:\\\"publicSummary\\\";b:0;s:12:\\\"targetLocale\\\";s:2:\\\"sq\\\";s:10:\\\"connection\\\";s:8:\\\"database\\\";s:15:\\\"uniqueLockOwner\\\";s:16:\\\"gyU9iyAe4Az62v6j\\\";}\",\"batchId\":null},\"createdAt\":1796203241,\"illuminate:log:context\":{\"data\":[],\"hidden\":{\"laravel_unique_job_cache_store\":\"s:5:\\\"redis\\\";\",\"laravel_unique_job_key\":\"s:95:\\\"laravel_unique_job:App\\\\Jobs\\\\TranslateCommunityReport:community-report-translation:34:private:sq\\\";\",\"laravel_unique_job_lock_owner\":\"s:16:\\\"gyU9iyAe4Az62v6j\\\";\"}},\"delay\":null}',0,NULL,1796203241,1796203241),(64,'default','{\"uuid\":\"488678e8-ef60-4bf3-86cc-f86c12307dc0\",\"displayName\":\"App\\\\Jobs\\\\TranslateCommunityReport\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":2,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":\"10,30\",\"timeout\":240,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Jobs\\\\TranslateCommunityReport\",\"command\":\"O:33:\\\"App\\\\Jobs\\\\TranslateCommunityReport\\\":5:{s:8:\\\"reportId\\\";i:57;s:13:\\\"publicSummary\\\";b:0;s:12:\\\"targetLocale\\\";N;s:10:\\\"connection\\\";s:8:\\\"database\\\";s:15:\\\"uniqueLockOwner\\\";s:16:\\\"xhL4HxaH6vNNyxOc\\\";}\",\"batchId\":null},\"createdAt\":1796204977,\"illuminate:log:context\":{\"data\":[],\"hidden\":{\"laravel_unique_job_cache_store\":\"s:5:\\\"redis\\\";\",\"laravel_unique_job_key\":\"s:101:\\\"laravel_unique_job:App\\\\Jobs\\\\TranslateCommunityReport:community-report-translation:57:private:dispatch\\\";\",\"laravel_unique_job_lock_owner\":\"s:16:\\\"xhL4HxaH6vNNyxOc\\\";\"}},\"delay\":null}',0,NULL,1796204977,1796204977),(65,'default','{\"uuid\":\"f685a06c-65d9-4681-9b1b-9c8e90bb8d07\",\"displayName\":\"App\\\\Jobs\\\\DetectCommunityReportDuplicates\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":3,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":\"20,90\",\"timeout\":90,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Jobs\\\\DetectCommunityReportDuplicates\",\"command\":\"O:40:\\\"App\\\\Jobs\\\\DetectCommunityReportDuplicates\\\":3:{s:8:\\\"reportId\\\";i:57;s:10:\\\"connection\\\";s:8:\\\"database\\\";s:15:\\\"uniqueLockOwner\\\";s:16:\\\"2dzE8SNiHo30WJdz\\\";}\",\"batchId\":null},\"createdAt\":1796204977,\"illuminate:log:context\":{\"data\":[],\"hidden\":{\"laravel_unique_job_cache_store\":\"s:5:\\\"redis\\\";\",\"laravel_unique_job_key\":\"s:99:\\\"laravel_unique_job:App\\\\Jobs\\\\DetectCommunityReportDuplicates:community-report-duplicate-detection:57\\\";\",\"laravel_unique_job_lock_owner\":\"s:16:\\\"2dzE8SNiHo30WJdz\\\";\"}},\"delay\":null}',0,NULL,1796204977,1796204977),(66,'default','{\"uuid\":\"e4ac5fc1-c592-4ce9-9515-01c1b763af82\",\"displayName\":\"App\\\\Jobs\\\\TranslateCommunityReport\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":2,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":\"10,30\",\"timeout\":240,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Jobs\\\\TranslateCommunityReport\",\"command\":\"O:33:\\\"App\\\\Jobs\\\\TranslateCommunityReport\\\":5:{s:8:\\\"reportId\\\";i:57;s:13:\\\"publicSummary\\\";b:0;s:12:\\\"targetLocale\\\";s:2:\\\"sq\\\";s:10:\\\"connection\\\";s:8:\\\"database\\\";s:15:\\\"uniqueLockOwner\\\";s:16:\\\"xXZvjZmMZY0WOqYi\\\";}\",\"batchId\":null},\"createdAt\":1796204986,\"illuminate:log:context\":{\"data\":[],\"hidden\":{\"laravel_unique_job_cache_store\":\"s:5:\\\"redis\\\";\",\"laravel_unique_job_key\":\"s:95:\\\"laravel_unique_job:App\\\\Jobs\\\\TranslateCommunityReport:community-report-translation:57:private:sq\\\";\",\"laravel_unique_job_lock_owner\":\"s:16:\\\"xXZvjZmMZY0WOqYi\\\";\"}},\"delay\":null}',0,NULL,1796204986,1796204986),(67,'default','{\"uuid\":\"1e9048ad-4603-4db6-8c19-e43fdea3cde2\",\"displayName\":\"App\\\\Jobs\\\\TranslateCommunityReport\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":2,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":\"10,30\",\"timeout\":240,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Jobs\\\\TranslateCommunityReport\",\"command\":\"O:33:\\\"App\\\\Jobs\\\\TranslateCommunityReport\\\":5:{s:8:\\\"reportId\\\";i:57;s:13:\\\"publicSummary\\\";b:0;s:12:\\\"targetLocale\\\";s:2:\\\"sr\\\";s:10:\\\"connection\\\";s:8:\\\"database\\\";s:15:\\\"uniqueLockOwner\\\";s:16:\\\"QISvLznOiDTCxjAd\\\";}\",\"batchId\":null},\"createdAt\":1796204994,\"illuminate:log:context\":{\"data\":[],\"hidden\":{\"laravel_unique_job_cache_store\":\"s:5:\\\"redis\\\";\",\"laravel_unique_job_key\":\"s:95:\\\"laravel_unique_job:App\\\\Jobs\\\\TranslateCommunityReport:community-report-translation:57:private:sr\\\";\",\"laravel_unique_job_lock_owner\":\"s:16:\\\"QISvLznOiDTCxjAd\\\";\"}},\"delay\":null}',0,NULL,1796204994,1796204994),(68,'default','{\"uuid\":\"bae26ac9-99ff-4571-8b2a-28a22d0258ad\",\"displayName\":\"App\\\\Jobs\\\\TranslateCommunityResponse\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":2,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"deleteWhenMissingModels\":false,\"data\":{\"commandName\":\"App\\\\Jobs\\\\TranslateCommunityResponse\",\"command\":\"O:35:\\\"App\\\\Jobs\\\\TranslateCommunityResponse\\\":5:{s:10:\\\"responseId\\\";i:61;s:12:\\\"sourceLocale\\\";s:2:\\\"en\\\";s:10:\\\"connection\\\";s:8:\\\"database\\\";s:15:\\\"uniqueLockOwner\\\";s:16:\\\"RRPjuinydB36l1wG\\\";s:11:\\\"afterCommit\\\";b:1;}\",\"batchId\":null},\"createdAt\":1796205304,\"illuminate:log:context\":{\"data\":[],\"hidden\":{\"laravel_unique_job_cache_store\":\"s:5:\\\"redis\\\";\",\"laravel_unique_job_key\":\"s:91:\\\"laravel_unique_job:App\\\\Jobs\\\\TranslateCommunityResponse:community-response-translation:61:en\\\";\",\"laravel_unique_job_lock_owner\":\"s:16:\\\"RRPjuinydB36l1wG\\\";\"}},\"delay\":null}',0,NULL,1796205304,1796205304);
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=34 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_11_07_000000_add_role_to_users_table',1),(5,'2026_11_07_000001_create_police_reports_table',1),(6,'2026_11_07_000002_create_police_report_attachments_table',1),(7,'2026_11_07_000003_create_police_report_updates_table',1),(8,'2026_11_07_000004_create_notifications_table',1),(9,'2026_11_07_000005_create_community_reference_tables',1),(10,'2026_11_07_000006_add_community_fields_to_police_reports_table',1),(11,'2026_11_07_000007_create_together_kosovo_tables',1),(12,'2026_11_08_000008_add_notification_preferences_to_users_table',1),(13,'2026_11_08_000009_add_preferred_locale_to_users_table',1),(14,'2026_11_08_000010_add_slug_and_description_to_municipalities',1),(15,'2026_11_08_000011_add_username_and_account_status_to_users',1),(16,'2026_11_08_000012_create_super_admin_audits_table',1),(17,'2026_11_12_205913_add_category_details_to_police_reports_table',1),(18,'2026_11_12_221514_add_flexible_location_and_community_details_to_police_reports_table',1),(19,'2026_11_14_130153_create_report_response_email_deliveries_table',1),(20,'2026_11_14_154553_create_content_translations_table',1),(21,'2026_11_14_154554_create_translation_glossary_terms_table',1),(22,'2026_11_14_154555_add_original_locale_to_community_reports',1),(23,'2026_11_14_161125_create_community_duplicate_intelligence_tables',1),(24,'2026_11_15_002518_add_submission_keys_and_duplicate_warning_metadata',1),(25,'2026_11_16_234033_add_ai_processing_consent_at_to_police_reports_table',1),(26,'2026_11_25_230340_create_civic_reward_tables',2),(27,'2026_11_27_222404_expand_locale_storage_for_kosovo_romani',3),(28,'2026_11_26_112812_add_bosnian_and_turkish_names_to_community_references',4),(29,'2026_11_26_120000_complete_civic_rewards_experience',5),(30,'2026_11_29_003507_add_manual_assignment_names_to_police_reports_table',6),(31,'2026_11_30_134556_add_police_translation_consent_and_locale_to_police_reports_table',7),(32,'2026_12_02_095958_create_traffic_ticket_tables',8),(33,'2026_12_02_111110_create_police_report_action_tables',9);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `municipal_departments`
--

DROP TABLE IF EXISTS `municipal_departments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `municipal_departments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `municipality_id` bigint unsigned NOT NULL,
  `name` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `municipal_departments_municipality_id_name_unique` (`municipality_id`,`name`),
  KEY `municipal_departments_is_active_index` (`is_active`),
  CONSTRAINT `municipal_departments_municipality_id_foreign` FOREIGN KEY (`municipality_id`) REFERENCES `municipalities` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `municipal_departments`
--

LOCK TABLES `municipal_departments` WRITE;
/*!40000 ALTER TABLE `municipal_departments` DISABLE KEYS */;
/*!40000 ALTER TABLE `municipal_departments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `municipalities`
--

DROP TABLE IF EXISTS `municipalities`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `municipalities` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `name_sq` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name_sr` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name_en` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `name_rom` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `name_bs` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `name_tr` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `municipalities_code_unique` (`code`),
  UNIQUE KEY `municipalities_slug_unique` (`slug`),
  KEY `municipalities_is_active_index` (`is_active`)
) ENGINE=InnoDB AUTO_INCREMENT=1939 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `municipalities`
--

LOCK TABLES `municipalities` WRITE;
/*!40000 ALTER TABLE `municipalities` DISABLE KEYS */;
INSERT INTO `municipalities` VALUES (1901,'decan','decan','Deçan','Dečane','Deçan','Municipality of Deçan, Kosovo.',1,'2026-11-23 21:01:31','2026-11-23 21:01:31',NULL,NULL,NULL),(1902,'gjakovë','gjakove','Gjakovë','Đakovica','Gjakova','Municipality of Gjakova, Kosovo.',1,'2026-11-23 21:01:31','2026-11-23 21:01:31',NULL,NULL,NULL),(1903,'drenas','gllogoc-drenas','Gllogoc (Drenas)','Glogovac','Gllogoc (Drenas)','Municipality of Gllogoc (Drenas), Kosovo.',1,'2026-11-23 21:01:31','2026-11-23 21:01:31',NULL,NULL,NULL),(1904,'gjilan','gjilan','Gjilan','Gnjilane','Gjilan','Municipality of Gjilan, Kosovo.',1,'2026-11-23 21:01:31','2026-11-23 21:01:31',NULL,NULL,NULL),(1905,'dragash','dragash','Dragash','Dragaš','Dragash','Municipality of Dragash, Kosovo.',1,'2026-11-23 21:01:31','2026-11-23 21:01:31',NULL,NULL,NULL),(1906,'istog','istog','Istog','Istok','Istog','Municipality of Istog, Kosovo.',1,'2026-11-23 21:01:31','2026-11-23 21:01:31',NULL,NULL,NULL),(1907,'kaçanik','kacanik','Kaçanik','Kačanik','Kaçanik','Municipality of Kaçanik, Kosovo.',1,'2026-11-23 21:01:31','2026-11-23 21:01:31',NULL,NULL,NULL),(1908,'klinë','kline','Klinë','Klina','Klina','Municipality of Klina, Kosovo.',1,'2026-11-23 21:01:31','2026-11-23 21:01:31',NULL,NULL,NULL),(1909,'fushë-kosovë','fushe-kosove','Fushë Kosovë','Kosovo Polje','Kosovo Polje','Municipality of Kosovo Polje, Kosovo.',1,'2026-11-23 21:01:31','2026-11-23 21:01:31',NULL,NULL,NULL),(1910,'kamenicë','kamenice','Kamenicë','Kosovska Kamenica','Kamenica','Municipality of Kamenica, Kosovo.',1,'2026-11-23 21:01:31','2026-11-23 21:01:31',NULL,NULL,NULL),(1911,'mitrovicë-jugut','mitrovice-e-jugut','Mitrovicë e Jugut','Južna Mitrovica','South Mitrovica','Municipality of South Mitrovica, Kosovo.',1,'2026-11-23 21:01:31','2026-11-23 21:01:31',NULL,NULL,NULL),(1912,'leposaviq','leposaviq','Leposaviq','Leposavić','Leposavić','Municipality of Leposavić, Kosovo.',1,'2026-11-23 21:01:31','2026-11-23 21:01:31',NULL,NULL,NULL),(1913,'lipjan','lipjan','Lipjan','Lipljan','Lipjan','Municipality of Lipjan, Kosovo.',1,'2026-11-23 21:01:31','2026-11-23 21:01:31',NULL,NULL,NULL),(1914,'novobërdë','novoberde','Novobërdë','Novo Brdo','Novo Brdo','Municipality of Novo Brdo, Kosovo.',1,'2026-11-23 21:01:31','2026-11-23 21:01:31',NULL,NULL,NULL),(1915,'obiliq','obiliq','Obiliq','Obilić','Obiliq','Municipality of Obiliq, Kosovo.',1,'2026-11-23 21:01:31','2026-11-23 21:01:31',NULL,NULL,NULL),(1916,'rahovec','rahovec','Rahovec','Orahovac','Orahovac','Municipality of Orahovac, Kosovo.',1,'2026-11-23 21:01:31','2026-11-23 21:01:31',NULL,NULL,NULL),(1917,'pejë','peje','Pejë','Peć','Peja','Municipality of Peja, Kosovo.',1,'2026-11-23 21:01:31','2026-11-23 21:01:31',NULL,NULL,NULL),(1918,'podujevë','podujeve','Podujevë','Podujevo','Podujevo','Municipality of Podujevo, Kosovo.',1,'2026-11-23 21:01:31','2026-11-23 21:01:31',NULL,NULL,NULL),(1919,'prishtinë','prishtine','Prishtinë','Priština','Pristina','Municipality of Pristina, Kosovo.',1,'2026-11-23 21:01:31','2026-11-23 21:01:31',NULL,NULL,NULL),(1920,'prizren','prizren','Prizren','Prizren','Prizren','Municipality of Prizren, Kosovo.',1,'2026-11-23 21:01:31','2026-11-23 21:01:31',NULL,NULL,NULL),(1921,'skenderaj','skenderaj','Skenderaj','Srbica','Skenderaj','Municipality of Skenderaj, Kosovo.',1,'2026-11-23 21:01:32','2026-11-23 21:01:32',NULL,NULL,NULL),(1922,'shtime','shtime','Shtime','Štimlje','Shtime','Municipality of Shtime, Kosovo.',1,'2026-11-23 21:01:32','2026-11-23 21:01:32',NULL,NULL,NULL),(1923,'shtërpcë','shterpce','Shtërpcë','Štrpce','Štrpce','Municipality of Štrpce, Kosovo.',1,'2026-11-23 21:01:32','2026-11-23 21:01:32',NULL,NULL,NULL),(1924,'suharekë','suhareke','Suharekë','Suva Reka','Suva Reka','Municipality of Suva Reka, Kosovo.',1,'2026-11-23 21:01:32','2026-11-23 21:01:32',NULL,NULL,NULL),(1925,'ferizaj','ferizaj','Ferizaj','Uroševac','Ferizaj','Municipality of Ferizaj, Kosovo.',1,'2026-11-23 21:01:32','2026-11-23 21:01:32',NULL,NULL,NULL),(1926,'viti','viti','Viti','Vitina','Vitina','Municipality of Vitina, Kosovo.',1,'2026-11-23 21:01:32','2026-11-23 21:01:32',NULL,NULL,NULL),(1927,'vushtrri','vushtrri','Vushtrri','Vučitrn','Vushtrri','Municipality of Vushtrri, Kosovo.',1,'2026-11-23 21:01:32','2026-11-23 21:01:32',NULL,NULL,NULL),(1928,'zubin-potok','zubin-potok','Zubin Potok','Zubin Potok','Zubin Potok','Municipality of Zubin Potok, Kosovo.',1,'2026-11-23 21:01:32','2026-11-23 21:01:32',NULL,NULL,NULL),(1929,'zveçan','zvecan','Zveçan','Zvečan','Zvečan','Municipality of Zvečan, Kosovo.',1,'2026-11-23 21:01:32','2026-11-23 21:01:32',NULL,NULL,NULL),(1930,'malishevë','malisheve','Malishevë','Mališevo','Mališevo','Municipality of Mališevo, Kosovo.',1,'2026-11-23 21:01:32','2026-11-23 21:01:32',NULL,NULL,NULL),(1931,'junik','junik','Junik','Junik','Junik','Municipality of Junik, Kosovo.',1,'2026-11-23 21:01:32','2026-11-23 21:01:32',NULL,NULL,NULL),(1932,'mamushë','mamushe','Mamushë','Mamuša','Mamuša','Municipality of Mamuša, Kosovo.',1,'2026-11-23 21:01:32','2026-11-23 21:01:32',NULL,NULL,NULL),(1933,'hani-i-elezit','hani-i-elezit','Hani i Elezit','Elez Han','Elez Han','Municipality of Elez Han, Kosovo.',1,'2026-11-23 21:01:32','2026-11-23 21:01:32',NULL,NULL,NULL),(1934,'graçanicë','gracanice','Graçanicë','Gračanica','Gračanica','Municipality of Gračanica, Kosovo.',1,'2026-11-23 21:01:32','2026-11-23 21:01:32',NULL,NULL,NULL),(1935,'ranillug','ranillug','Ranillug','Ranilug','Ranillug','Municipality of Ranillug, Kosovo.',1,'2026-11-23 21:01:32','2026-11-23 21:01:32',NULL,NULL,NULL),(1936,'partesh','partesh','Partesh','Parteš','Parteš','Municipality of Parteš, Kosovo.',1,'2026-11-23 21:01:32','2026-11-23 21:01:32',NULL,NULL,NULL),(1937,'kllokot','kllokot','Kllokot','Klokot','Klokot','Municipality of Klokot, Kosovo.',1,'2026-11-23 21:01:32','2026-11-23 21:01:32',NULL,NULL,NULL),(1938,'mitrovicë-veriut','mitrovice-e-veriut','Mitrovicë e Veriut','Severna Mitrovica','North Mitrovica','Municipality of North Mitrovica, Kosovo.',1,'2026-11-23 21:01:32','2026-11-23 21:01:32',NULL,NULL,NULL);
/*!40000 ALTER TABLE `municipalities` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `municipality_announcements`
--

DROP TABLE IF EXISTS `municipality_announcements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `municipality_announcements` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `municipality_id` bigint unsigned NOT NULL,
  `created_by_user_id` bigint unsigned NOT NULL,
  `approved_by_user_id` bigint unsigned DEFAULT NULL,
  `title` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `category` varchar(48) COLLATE utf8mb4_unicode_ci NOT NULL,
  `image_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `published_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `is_published` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `municipality_announcements_created_by_user_id_foreign` (`created_by_user_id`),
  KEY `municipality_announcements_approved_by_user_id_foreign` (`approved_by_user_id`),
  KEY `municipality_announcements_public_index` (`municipality_id`,`is_published`,`published_at`),
  KEY `municipality_announcements_is_published_index` (`is_published`),
  CONSTRAINT `municipality_announcements_approved_by_user_id_foreign` FOREIGN KEY (`approved_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `municipality_announcements_created_by_user_id_foreign` FOREIGN KEY (`created_by_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `municipality_announcements_municipality_id_foreign` FOREIGN KEY (`municipality_id`) REFERENCES `municipalities` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `municipality_announcements`
--

LOCK TABLES `municipality_announcements` WRITE;
/*!40000 ALTER TABLE `municipality_announcements` DISABLE KEYS */;
INSERT INTO `municipality_announcements` VALUES (3,1920,31,31,'[DEMO-K360-PZ-ANN-01] Fictional park volunteer day information','A fictional notice explaining how a supervised public park volunteer day could be presented, including registration guidance, clothing suggestions and water access. Sample content only; this is not an official municipal notice or real scheduled event.','notice',NULL,'2026-11-29 22:44:56','2027-03-01 22:44:56',1,'2026-12-01 22:44:56','2026-12-01 22:44:56'),(4,1920,31,31,'[DEMO-K360-PZ-ANN-02] Fictional neighborhood lighting information','A fictional public information notice describing how residents can report a streetlight concern through the community reporting workflow and follow a reference number. Sample content only; this is not an official municipal notice.','notice',NULL,'2026-11-30 22:44:56','2027-03-01 22:44:56',1,'2026-12-01 22:44:56','2026-12-01 22:44:56');
/*!40000 ALTER TABLE `municipality_announcements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `municipality_localities`
--

DROP TABLE IF EXISTS `municipality_localities`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `municipality_localities` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `municipality_id` bigint unsigned NOT NULL,
  `name` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'neighborhood',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `municipality_localities_municipality_id_name_type_unique` (`municipality_id`,`name`,`type`),
  KEY `municipality_localities_is_active_index` (`is_active`),
  CONSTRAINT `municipality_localities_municipality_id_foreign` FOREIGN KEY (`municipality_id`) REFERENCES `municipalities` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `municipality_localities`
--

LOCK TABLES `municipality_localities` WRITE;
/*!40000 ALTER TABLE `municipality_localities` DISABLE KEYS */;
/*!40000 ALTER TABLE `municipality_localities` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notifications` (
  `id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notifiable_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notifiable_id` bigint unsigned NOT NULL,
  `data` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notifications_notifiable_type_notifiable_id_index` (`notifiable_type`,`notifiable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
INSERT INTO `notifications` VALUES ('0e8a7a15-ab46-493c-9651-f40412bc69fd','App\\Notifications\\PoliceReportSubmitted','App\\Models\\User',29,'{\"event\":\"community_report_submitted\",\"reference\":\"CM-2026-RXOAAURKTXGP\"}','2026-11-26 08:29:04','2026-11-25 19:45:18','2026-11-26 08:29:04'),('14ac63a2-3af6-4533-9d79-e952e0b748e5','App\\Notifications\\PoliceReportSubmitted','App\\Models\\User',29,'{\"event\":\"community_report_submitted\",\"reference\":\"CM-2026-TDDCEZILOGRU\"}','2026-11-27 20:53:13','2026-11-27 20:18:33','2026-11-27 20:53:13'),('249be91a-72b6-4ee7-adaf-bee301994295','App\\Notifications\\PoliceReportSubmitted','App\\Models\\User',29,'{\"event\":\"community_report_submitted\",\"reference\":\"CM-2026-SOGB4TVDLEO2\"}','2026-11-27 20:53:13','2026-11-26 23:09:45','2026-11-27 20:53:13'),('3d59571b-3429-4c8f-8d87-39d18160f1a1','App\\Notifications\\PoliceReportUpdated','App\\Models\\User',32,'{\"event\":\"community_report_status_changed\",\"reference\":\"CM-2026-3XQ07NXFLGXM\",\"status\":\"municipal_review\"}',NULL,'2026-12-02 08:55:04','2026-12-02 08:55:04'),('451267c3-5ae3-4e62-9589-509536d6a580','App\\Notifications\\PoliceReportUpdated','App\\Models\\User',29,'{\"event\":\"community_report_status_changed\",\"reference\":\"CM-2026-SOGB4TVDLEO2\",\"status\":\"work_scheduled\"}','2026-11-27 20:58:58','2026-11-27 20:56:17','2026-11-27 20:58:58'),('569177e4-c52d-4cb3-9859-3ce86c25a7c6','App\\Notifications\\PoliceReportSubmitted','App\\Models\\User',29,'{\"event\":\"_report_submitted\",\"reference\":\"PC-2026-78MNMCETJUOZ\"}',NULL,'2026-11-30 19:48:49','2026-11-30 19:48:49'),('594fc71a-0cc4-489e-a631-0605441e4d4c','App\\Notifications\\PoliceReportSubmitted','App\\Models\\User',29,'{\"event\":\"community_report_submitted\",\"reference\":\"CM-2026-FWJVYUMVWVYQ\"}','2026-11-26 08:29:04','2026-11-25 21:04:55','2026-11-26 08:29:04'),('599e1848-60ac-45e9-9437-3ad6fc7e78c5','App\\Notifications\\PoliceReportSubmitted','App\\Models\\User',29,'{\"event\":\"_report_submitted\",\"reference\":\"PC-2026-Y51HKT9QYBND\"}',NULL,'2026-11-30 19:46:22','2026-11-30 19:46:22'),('5b21edaa-f1ee-4e4f-94e9-97b76af5b316','App\\Notifications\\TogetherKosovoNotification','App\\Models\\User',34,'{\"event\":\"activity.cancelled\",\"activity_id\":2,\"activity_title\":\"Fictional native tree planting session\"}',NULL,'2026-12-01 22:46:57','2026-12-01 22:46:57'),('6e13a13a-451f-4b02-99b6-f186d5e5b07a','App\\Notifications\\PoliceReportSubmitted','App\\Models\\User',31,'{\"event\":\"community_report_submitted\",\"reference\":\"CM-2026-ZC3OGO2XXGQW\"}','2026-11-29 11:14:52','2026-11-26 22:43:15','2026-11-29 11:14:52'),('7420e1e4-e70a-4c23-9a49-1b946e77499c','App\\Notifications\\PoliceReportActionNotification','App\\Models\\User',29,'{\"event\":\"police_report_action_recorded\",\"reference\":\"PC-2026-78MNMCETJUOZ\",\"action_type\":\"traffic_ticket\",\"status\":\"not_sent\"}',NULL,'2026-12-02 20:54:40','2026-12-02 20:54:40'),('76445d35-a578-4ddb-83d2-f06974825486','App\\Notifications\\PoliceReportSubmitted','App\\Models\\User',33,'{\"event\":\"_report_submitted\",\"reference\":\"PC-2026-FZKAZQOLY0SX\"}','2026-11-30 16:06:00','2026-11-30 15:41:32','2026-11-30 16:06:00'),('8f9d2f65-4d14-4f52-83f7-cc5a7fbbfaac','App\\Notifications\\PoliceReportSubmitted','App\\Models\\User',29,'{\"event\":\"community_report_submitted\",\"reference\":\"CM-2026-DO5EI1RCQZT6\"}','2026-11-27 20:53:13','2026-11-26 19:44:53','2026-11-27 20:53:13'),('93c27b60-707a-41ef-bbd3-db73d6abbcef','App\\Notifications\\PoliceReportSubmitted','App\\Models\\User',29,'{\"event\":\"community_report_submitted\",\"reference\":\"CM-2026-8TCNFWEQDHOT\"}','2026-11-26 08:29:04','2026-11-25 21:24:35','2026-11-26 08:29:04'),('9af85eed-c4e1-4c59-819e-553a7e02e892','App\\Notifications\\PoliceReportUpdated','App\\Models\\User',29,'{\"event\":\"community_report_status_changed\",\"reference\":\"CM-2026-TDDCEZILOGRU\",\"status\":\"municipal_review\"}','2026-11-27 20:53:13','2026-11-27 20:50:14','2026-11-27 20:53:13'),('a48685c1-8d27-4b74-9aa2-b826bcf1b191','App\\Notifications\\PoliceReportUpdated','App\\Models\\User',29,'{\"event\":\"community_report_status_changed\",\"reference\":\"CM-2026-TDDCEZILOGRU\",\"status\":\"municipal_review\"}','2026-11-27 20:53:13','2026-11-27 20:52:16','2026-11-27 20:53:13'),('a5fd2b2d-7cea-4650-8966-249d8044db64','App\\Notifications\\PoliceReportUpdated','App\\Models\\User',29,'{\"event\":\"community_report_status_changed\",\"reference\":\"CM-2026-SOGB4TVDLEO2\",\"status\":\"community_closed\"}','2026-11-27 20:58:58','2026-11-27 20:57:11','2026-11-27 20:58:58'),('aeee1420-cbca-43d5-9b43-6f4c803cf84e','App\\Notifications\\ReportMarkedInvalid','App\\Models\\User',29,'{\"event\":\"community_report_invalidated\",\"reference\":\"CM-2026-RXOAAURKTXGP\",\"reason\":\"12wsqdFADFSDFFAS\"}',NULL,'2026-12-01 22:02:49','2026-12-01 22:02:49'),('b299ae3f-82fc-4cfc-895f-cda58d44e752','App\\Notifications\\PoliceReportUpdated','App\\Models\\User',29,'{\"event\":\"community_report_status_changed\",\"reference\":\"CM-2026-RBTCCINGFHBP\",\"status\":\"community_received\"}','2026-11-25 10:37:07','2026-11-25 09:21:35','2026-11-25 10:37:07'),('b7ee2dd7-3a23-495c-b6cc-ad1f1d5d1244','App\\Notifications\\PoliceReportUpdated','App\\Models\\User',29,'{\"event\":\"community_report_status_changed\",\"reference\":\"CM-2026-TDDCEZILOGRU\",\"status\":\"work_scheduled\"}','2026-11-27 20:58:58','2026-11-27 20:54:51','2026-11-27 20:58:58'),('b890b02a-bc97-43f4-98af-f4aa3f29337f','App\\Notifications\\PoliceReportSubmitted','App\\Models\\User',29,'{\"event\":\"community_report_submitted\",\"reference\":\"CM-2026-WFEG7FZR7EAN\"}','2026-11-27 20:53:13','2026-11-26 08:44:56','2026-11-27 20:53:13'),('b891757b-0af0-4fba-bd56-96df6059e899','App\\Notifications\\PoliceReportUpdated','App\\Models\\User',29,'{\"event\":\"community_report_status_changed\",\"reference\":\"CM-2026-SOGB4TVDLEO2\",\"status\":\"community_resolved\"}','2026-11-27 20:58:58','2026-11-27 20:56:57','2026-11-27 20:58:58'),('c1926237-6b7d-4497-bb17-63d6a3052b68','App\\Notifications\\PoliceReportSubmitted','App\\Models\\User',32,'{\"event\":\"community_report_submitted\",\"reference\":\"CM-2026-3XQ07NXFLGXM\"}',NULL,'2026-11-25 20:37:38','2026-11-25 20:37:38'),('c208cbdf-1bbe-40e3-aa76-20ca5b8268db','App\\Notifications\\PoliceReportUpdated','App\\Models\\User',29,'{\"event\":\"community_report_status_changed\",\"reference\":\"CM-2026-SOGB4TVDLEO2\",\"status\":\"municipal_review\"}','2026-11-27 20:58:58','2026-11-27 20:55:47','2026-11-27 20:58:58'),('c2ea6c85-b317-4bbb-815e-c1e98a89b1c4','App\\Notifications\\PoliceReportSubmitted','App\\Models\\User',29,'{\"event\":\"community_report_submitted\",\"reference\":\"CM-2026-RBTCCINGFHBP\"}','2026-11-25 10:37:11','2026-11-25 09:15:49','2026-11-25 10:37:11'),('cbe49b99-b659-47eb-bb30-3bfd827a5bc4','App\\Notifications\\PoliceReportUpdated','App\\Models\\User',29,'{\"event\":\"community_report_status_changed\",\"reference\":\"CM-2026-SOGB4TVDLEO2\",\"status\":\"assigned_to_department\"}','2026-11-27 20:58:58','2026-11-27 20:56:01','2026-11-27 20:58:58'),('dcb94dd3-ef49-42a6-a0bd-025f41360009','App\\Notifications\\PoliceReportUpdated','App\\Models\\User',29,'{\"event\":\"community_report_status_changed\",\"reference\":\"CM-2026-SOGB4TVDLEO2\",\"status\":\"community_in_progress\"}','2026-11-27 20:58:58','2026-11-27 20:56:29','2026-11-27 20:58:58'),('e9c4089b-65c3-4662-956e-8d1e702416f5','App\\Notifications\\ReportMarkedInvalid','App\\Models\\User',29,'{\"event\":\"community_report_invalidated\",\"reference\":\"CM-2026-RBTCCINGFHBP\",\"reason\":\"1234567WERTYUDF\"}',NULL,'2026-12-01 22:05:33','2026-12-01 22:05:33'),('ecb1c8d4-f761-4516-9df2-1d99bc7c52bf','App\\Notifications\\PoliceReportUpdated','App\\Models\\User',29,'{\"event\":\"community_report_status_changed\",\"reference\":\"CM-2026-RBTCCINGFHBP\",\"status\":\"assigned_to_department\"}','2026-11-25 19:41:07','2026-11-25 10:48:03','2026-11-25 19:41:07'),('f27e69c6-2985-4a99-9f55-ab15dcd6ddb5','App\\Notifications\\PoliceReportUpdated','App\\Models\\User',29,'{\"event\":\"community_report_status_changed\",\"reference\":\"CM-2026-TDDCEZILOGRU\",\"status\":\"community_in_progress\"}','2026-11-27 20:53:13','2026-11-27 20:51:14','2026-11-27 20:53:13'),('f9fab22a-9776-4e84-a316-1748292f72bc','App\\Notifications\\PoliceReportSubmitted','App\\Models\\User',35,'{\"event\":\"community_report_submitted\",\"reference\":\"CM-2026-M9NOXDIM2RWS\"}',NULL,'2026-12-02 08:49:37','2026-12-02 08:49:37');
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_reset_tokens`
--

DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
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
-- Table structure for table `police_report_action_attachments`
--

DROP TABLE IF EXISTS `police_report_action_attachments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `police_report_action_attachments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `police_report_action_id` bigint unsigned NOT NULL,
  `police_report_attachment_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `police_report_action_attachment_unique` (`police_report_action_id`,`police_report_attachment_id`),
  KEY `pra_action_attachment_report_file_fk` (`police_report_attachment_id`),
  CONSTRAINT `police_report_action_attachments_police_report_action_id_foreign` FOREIGN KEY (`police_report_action_id`) REFERENCES `police_report_actions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pra_action_attachment_report_file_fk` FOREIGN KEY (`police_report_attachment_id`) REFERENCES `police_report_attachments` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `police_report_action_attachments`
--

LOCK TABLES `police_report_action_attachments` WRITE;
/*!40000 ALTER TABLE `police_report_action_attachments` DISABLE KEYS */;
INSERT INTO `police_report_action_attachments` VALUES (1,1,8);
/*!40000 ALTER TABLE `police_report_action_attachments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `police_report_action_histories`
--

DROP TABLE IF EXISTS `police_report_action_histories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `police_report_action_histories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `police_report_action_id` bigint unsigned NOT NULL,
  `previous_status` varchar(24) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `new_status` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL,
  `changed_by_user_id` bigint unsigned NOT NULL,
  `explanation` text COLLATE utf8mb4_unicode_ci,
  `changed_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `police_report_action_histories_changed_by_user_id_foreign` (`changed_by_user_id`),
  KEY `police_report_action_history_changed_idx` (`police_report_action_id`,`changed_at`),
  CONSTRAINT `police_report_action_histories_changed_by_user_id_foreign` FOREIGN KEY (`changed_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `police_report_action_histories_police_report_action_id_foreign` FOREIGN KEY (`police_report_action_id`) REFERENCES `police_report_actions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `police_report_action_histories`
--

LOCK TABLES `police_report_action_histories` WRITE;
/*!40000 ALTER TABLE `police_report_action_histories` DISABLE KEYS */;
INSERT INTO `police_report_action_histories` VALUES (1,1,NULL,'not_sent',33,NULL,'2026-12-02 21:54:40');
/*!40000 ALTER TABLE `police_report_action_histories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `police_report_actions`
--

DROP TABLE IF EXISTS `police_report_actions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `police_report_actions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `submission_key` varchar(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ticket_key` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `police_report_id` bigint unsigned NOT NULL,
  `municipality_id` bigint unsigned DEFAULT NULL,
  `created_by_user_id` bigint unsigned NOT NULL,
  `type` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL,
  `report_category` varchar(48) COLLATE utf8mb4_unicode_ci NOT NULL,
  `report_subcategory` varchar(48) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `incident_date` date DEFAULT NULL,
  `incident_time` time DEFAULT NULL,
  `incident_location` text COLLATE utf8mb4_unicode_ci,
  `municipality` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `vehicle_registration` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `recipient_name` varchar(160) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `recipient_address` text COLLATE utf8mb4_unicode_ci,
  `fine_amount` decimal(8,2) DEFAULT NULL,
  `rationale` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `internal_note` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `police_report_actions_reference_unique` (`reference`),
  UNIQUE KEY `police_report_actions_submission_key_unique` (`submission_key`),
  UNIQUE KEY `police_report_actions_ticket_key_unique` (`ticket_key`),
  KEY `police_report_actions_created_by_user_id_foreign` (`created_by_user_id`),
  KEY `police_report_action_report_created_idx` (`police_report_id`,`created_at`),
  KEY `police_report_action_municipality_status_idx` (`municipality_id`,`status`,`created_at`),
  CONSTRAINT `police_report_actions_created_by_user_id_foreign` FOREIGN KEY (`created_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `police_report_actions_municipality_id_foreign` FOREIGN KEY (`municipality_id`) REFERENCES `municipalities` (`id`) ON DELETE SET NULL,
  CONSTRAINT `police_report_actions_police_report_id_foreign` FOREIGN KEY (`police_report_id`) REFERENCES `police_reports` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `police_report_actions`
--

LOCK TABLES `police_report_actions` WRITE;
/*!40000 ALTER TABLE `police_report_actions` DISABLE KEYS */;
INSERT INTO `police_report_actions` VALUES (1,'DEMO-01M8WC1AFNW3XVV4CFZ3Q7TKQC','e950c318-bfd3-4d0b-be4e-c0e83393a6a0','43',43,1920,33,'traffic_ticket','not_sent','traffic_violations','illegal_parking',NULL,NULL,NULL,'Prizren','04 777 aa',NULL,'Ahmet Korenica 08, Prizren',40.00,'The car was parked illegaly and the owner was isued a 40 euro fine',NULL,'2026-12-02 20:54:40','2026-12-02 20:54:40');
/*!40000 ALTER TABLE `police_report_actions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `police_report_attachments`
--

DROP TABLE IF EXISTS `police_report_attachments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `police_report_attachments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `police_report_id` bigint unsigned NOT NULL,
  `disk` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'local',
  `path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `original_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mime_type` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `size` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `police_report_attachments_police_report_id_index` (`police_report_id`),
  CONSTRAINT `police_report_attachments_police_report_id_foreign` FOREIGN KEY (`police_report_id`) REFERENCES `police_reports` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `police_report_attachments`
--

LOCK TABLES `police_report_attachments` WRITE;
/*!40000 ALTER TABLE `police_report_attachments` DISABLE KEYS */;
INSERT INTO `police_report_attachments` VALUES (1,31,'local','community-reports/CM-2026-WFEG7FZR7EAN/jlqbibrhsiEhKwFPe6Pik5dqhXsgYxIOGLjf1CDl.png','Kosova360 Civic Connection Logo.png','image/png',1071695,'2026-11-26 08:44:56','2026-11-26 08:44:56'),(2,36,'local','police-reports/PC-2026-5XQGHTCMRFPK/gy4SKJ8MN2ugm38St1QiDpjRS6Y8j0aALyBDUA2N.png','Kosova360 Civic Connection Logo (1).png','image/png',1071695,'2026-11-29 12:06:45','2026-11-29 12:06:45'),(3,38,'local','police-reports/PC-2026-FZKAZQOLY0SX/C65Cbtk27iq5U8BObVjBGPgF4eIdM70vA91qaXDl.png','Kosova360 Civic Connection Logo (1).png','image/png',1071695,'2026-11-30 15:41:32','2026-11-30 15:41:32'),(4,39,'local','police-reports/PC-2026-SXNJO4YWHHVZ/GZgSm2U5gTWEcULetj7eoCMZXS9lBF4mnEnrUaOP.png','Kosova360 Civic Connection Logo (1).png','image/png',1071695,'2026-11-30 15:41:54','2026-11-30 15:41:54'),(5,40,'local','police-reports/PC-2026-2Z4EEYPYY34M/paVgw9AH0wMmsczHyUA9LXPao0GGgttvUYPenT6Y.png','Kosova360 Civic Connection Logo (1).png','image/png',1071695,'2026-11-30 15:45:19','2026-11-30 15:45:19'),(6,41,'local','police-reports/PC-2026-ND5NIAZE2T1M/4KV1EXQGOxiikAUkwa8jJg1TZ8oPotkt63LLyjcm.webp','illegal parking2.webp','image/webp',14762,'2026-11-30 15:50:16','2026-11-30 15:50:16'),(7,42,'local','police-reports/PC-2026-Y51HKT9QYBND/bTvDzm7OLJ2R0e0wjJ7iqNi1DKGJBha99MnoAaLt.webp','illegal parking2.webp','image/webp',14762,'2026-11-30 19:46:22','2026-11-30 19:46:22'),(8,43,'local','police-reports/PC-2026-78MNMCETJUOZ/du7tFcC0j78YoEQymkkpzcWEXy2wGz44jI23pKkk.webp','illegal parking2.webp','image/webp',14762,'2026-11-30 19:48:48','2026-11-30 19:48:48'),(9,44,'local','police-reports/PC-2026-YWDYUJTJHIOG/TKJIvzTZGqErVX8xRJlGM8SUYFLDbLApz0Kizy87.webp','illegal parking2.webp','image/webp',14762,'2026-11-30 20:00:12','2026-11-30 20:00:12'),(10,45,'local','police-reports/PC-2026-UCVLDKDQOCOH/O0s19XyxZFKVF6d5Xl5e2ZHJ9bb0UPw2WTDBTOYj.webp','illegal parking2.webp','image/webp',14762,'2026-11-30 20:08:40','2026-11-30 20:08:40'),(11,46,'local','police-reports/PC-2026-80KYCJIK1WRO/QohDwf4CqDHdyii9FHMB2KgfYsYTy9WigHuCy9Me.webp','illegal parking2.webp','image/webp',14762,'2026-11-30 20:21:06','2026-11-30 20:21:06'),(12,47,'local','police-reports/PC-2026-NFNSD9CPLQDP/P35Iia3QwvZDFi1pymXPx3y8ww84DPxCVdwDoh2d.webp','illegal parking2.webp','image/webp',14762,'2026-11-30 20:22:54','2026-11-30 20:22:54'),(13,48,'local','police-reports/PC-2026-HFGXK038DYQA/IM4IETYKxgBuw5m5JIRC3JmXEgzoaWuQ7NUszbrk.webp','illegal parking2.webp','image/webp',14762,'2026-12-01 20:42:30','2026-12-01 20:42:30'),(14,49,'local','police-reports/PC-2026-YIBMAOYQ826W/uqwAdfQJ1ztdSED1JiXTREhUUEvy9dt0pHI1TjMK.webp','illegal parking2.webp','image/webp',14762,'2026-12-01 21:02:20','2026-12-01 21:02:20'),(15,50,'local','police-reports/PC-2026-7R7ZSQ9YM8N1/42VOIvjh5qqfqtzlzBYJOa1JUctf3xW7rVl4ysAV.webp','illegal parking2.webp','image/webp',14762,'2026-12-01 21:13:51','2026-12-01 21:13:51'),(16,51,'local','police-reports/PC-2026-SMDXHCZVLTAR/CMRQ1OWyfgkNcj1dDsFacjJBfY9AreLRTtB562dx.webp','illegal parking2.webp','image/webp',14762,'2026-12-01 21:23:42','2026-12-01 21:23:42'),(17,52,'local','police-reports/PC-2026-YB1HTZQ0FTDO/LA7x7PGYBjPBdTMs01X7pcap7SDCvN0n33Ivs5lh.webp','illegal parking2.webp','image/webp',14762,'2026-12-01 21:25:48','2026-12-01 21:25:48'),(18,53,'local','kosova360-demo/police-crossing.png','police-crossing.png','image/png',14893,'2026-12-01 22:44:56','2026-12-01 22:44:56'),(19,54,'local','kosova360-demo/police-equipment.png','police-equipment.png','image/png',18251,'2026-12-01 22:44:56','2026-12-01 22:44:56'),(20,55,'local','kosova360-demo/community-waste.png','community-waste.png','image/png',18242,'2026-12-01 22:44:56','2026-12-01 22:44:56'),(21,56,'local','kosova360-demo/community-light.png','community-light.png','image/png',20226,'2026-12-01 22:44:56','2026-12-01 22:44:56'),(22,58,'local','police-reports/PC-2026-EPBV0YFE1GIN/w7Ci7yyybT0FvdU1jkUdzFxDV3JIryrvI6nCkc8e.webp','illegal parking2.webp','image/webp',14762,'2026-12-02 21:06:13','2026-12-02 21:06:13'),(23,59,'local','police-reports/PC-2026-YPPQZ80S1ABF/C86b6pNMV8jctF30FZ6menDPr2K53yZEs4Fm6dQa.webp','illegal parking2.webp','image/webp',14762,'2026-12-02 21:19:35','2026-12-02 21:19:35'),(24,60,'local','police-reports/PC-2026-MYHKVT24TQA6/VStDBTSQQIodDJj4yfRscYNDx6Pr47UrwaI5c9nk.webp','illegal parking2.webp','image/webp',14762,'2026-12-02 21:20:57','2026-12-02 21:20:57'),(25,61,'local','police-reports/PC-2026-NNCJGMMGOCYP/cX9LqfVpiZhliQ2XZD02nilKhYCHGL0IkOdJIAMR.webp','illegal parking2.webp','image/webp',14762,'2026-12-02 21:22:56','2026-12-02 21:22:56');
/*!40000 ALTER TABLE `police_report_attachments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `police_report_updates`
--

DROP TABLE IF EXISTS `police_report_updates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `police_report_updates` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `police_report_id` bigint unsigned NOT NULL,
  `previous_status` varchar(48) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `new_status` varchar(48) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `staff_user_id` bigint unsigned DEFAULT NULL,
  `is_internal` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `action` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'status',
  `municipal_department_id` bigint unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `police_report_updates_staff_user_id_foreign` (`staff_user_id`),
  KEY `police_report_updates_police_report_id_created_at_index` (`police_report_id`,`created_at`),
  KEY `police_report_updates_is_internal_index` (`is_internal`),
  KEY `police_report_updates_municipal_department_id_foreign` (`municipal_department_id`),
  KEY `police_report_updates_action_index` (`action`),
  CONSTRAINT `police_report_updates_municipal_department_id_foreign` FOREIGN KEY (`municipal_department_id`) REFERENCES `municipal_departments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `police_report_updates_police_report_id_foreign` FOREIGN KEY (`police_report_id`) REFERENCES `police_reports` (`id`) ON DELETE CASCADE,
  CONSTRAINT `police_report_updates_staff_user_id_foreign` FOREIGN KEY (`staff_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=66 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `police_report_updates`
--

LOCK TABLES `police_report_updates` WRITE;
/*!40000 ALTER TABLE `police_report_updates` DISABLE KEYS */;
INSERT INTO `police_report_updates` VALUES (2,25,NULL,'community_submitted','Community issue submitted for municipal review.',NULL,0,'2026-11-25 09:15:49','2026-11-25 09:15:49','status',NULL),(3,25,NULL,'community_submitted','Public summary approval recorded.',31,1,'2026-11-25 09:21:26','2026-11-25 09:21:26','public_approval',NULL),(4,25,'community_submitted','community_received','testtesttesttesttesttesttest',31,0,'2026-11-25 09:21:35','2026-11-25 09:21:35','status',NULL),(5,25,'community_received','assigned_to_department','the pot hole is getting fixed and it will be done in two days',31,0,'2026-11-25 10:48:02','2026-11-25 10:48:02','status',NULL),(6,26,NULL,'community_submitted','Problem zajednice je poslat na opštinski pregled.',NULL,0,'2026-11-25 19:45:18','2026-11-25 19:45:18','status',NULL),(7,27,NULL,'community_submitted','Community issue submitted for municipal review.',NULL,0,'2026-11-25 20:37:38','2026-11-25 20:37:38','status',NULL),(8,28,NULL,'community_submitted','Community issue submitted for municipal review.',NULL,0,'2026-11-25 21:04:55','2026-11-25 21:04:55','status',NULL),(9,29,NULL,'community_submitted','Community issue submitted for municipal review.',NULL,0,'2026-11-25 21:24:35','2026-11-25 21:24:35','status',NULL),(10,30,NULL,'submitted','Your submission has been received by the platform.',NULL,0,'2026-11-26 08:16:50','2026-11-26 08:16:50','status',NULL),(11,31,NULL,'community_submitted','Community issue submitted for municipal review.',NULL,0,'2026-11-26 08:44:56','2026-11-26 08:44:56','status',NULL),(12,32,NULL,'community_submitted','Community issue submitted for municipal review.',NULL,0,'2026-11-26 19:44:53','2026-11-26 19:44:53','status',NULL),(13,33,NULL,'community_submitted','Community issue submitted for municipal review.',NULL,0,'2026-11-26 22:43:15','2026-11-26 22:43:15','status',NULL),(14,34,NULL,'community_submitted','Community issue submitted for municipal review.',NULL,0,'2026-11-26 23:09:45','2026-11-26 23:09:45','status',NULL),(15,35,NULL,'community_submitted','Community issue submitted for municipal review.',NULL,0,'2026-11-27 20:18:32','2026-11-27 20:18:32','status',NULL),(16,35,NULL,'community_submitted','Department and responsibility assignment updated.',31,1,'2026-11-27 20:22:58','2026-11-27 20:22:58','assignment',NULL),(17,35,NULL,'community_submitted','Public summary approval recorded.',31,1,'2026-11-27 20:24:37','2026-11-27 20:24:37','public_approval',NULL),(18,35,'community_submitted','municipal_review','the review is done and the action will be taken soon',31,0,'2026-11-27 20:50:14','2026-11-27 20:50:14','status',NULL),(19,35,'municipal_review','community_in_progress','the action was took',31,0,'2026-11-27 20:51:14','2026-11-27 20:51:14','status',NULL),(20,35,'community_in_progress','municipal_review','the action is resolved',31,0,'2026-11-27 20:52:16','2026-11-27 20:52:16','status',NULL),(21,35,'municipal_review','work_scheduled','testest test',31,0,'2026-11-27 20:54:51','2026-11-27 20:54:51','status',NULL),(22,34,'community_submitted','municipal_review','123123123',31,0,'2026-11-27 20:55:47','2026-11-27 20:55:47','status',NULL),(23,34,'municipal_review','assigned_to_department','123123123',31,0,'2026-11-27 20:56:01','2026-11-27 20:56:01','status',NULL),(24,34,'assigned_to_department','work_scheduled','123123123123',31,0,'2026-11-27 20:56:17','2026-11-27 20:56:17','status',NULL),(25,34,'work_scheduled','community_in_progress','123123123',31,0,'2026-11-27 20:56:29','2026-11-27 20:56:29','status',NULL),(26,34,'community_in_progress','community_resolved','12313123123',31,0,'2026-11-27 20:56:57','2026-11-27 20:56:57','status',NULL),(27,34,'community_resolved','community_closed','123123123',31,0,'2026-11-27 20:57:11','2026-11-27 20:57:11','status',NULL),(28,36,NULL,'submitted','Your submission has been received by the platform.',NULL,0,'2026-11-29 12:06:45','2026-11-29 12:06:45','status',NULL),(29,38,NULL,'submitted','Your submission has been received by the platform.',NULL,0,'2026-11-30 15:41:32','2026-11-30 15:41:32','status',NULL),(30,39,NULL,'submitted','Your submission has been received by the platform.',NULL,0,'2026-11-30 15:41:54','2026-11-30 15:41:54','status',NULL),(31,40,NULL,'submitted','Your submission has been received by the platform.',NULL,0,'2026-11-30 15:45:19','2026-11-30 15:45:19','status',NULL),(32,41,NULL,'submitted','Your submission has been received by the platform.',NULL,0,'2026-11-30 15:50:16','2026-11-30 15:50:16','status',NULL),(33,42,NULL,'submitted','Your submission has been received by the platform.',NULL,0,'2026-11-30 19:46:22','2026-11-30 19:46:22','status',NULL),(34,43,NULL,'submitted','Your submission has been received by the platform.',NULL,0,'2026-11-30 19:48:48','2026-11-30 19:48:48','status',NULL),(35,44,NULL,'submitted','Your submission has been received by the platform.',NULL,0,'2026-11-30 20:00:12','2026-11-30 20:00:12','status',NULL),(36,45,NULL,'submitted','Your submission has been received by the platform.',NULL,0,'2026-11-30 20:08:40','2026-11-30 20:08:40','status',NULL),(37,46,NULL,'submitted','Your submission has been received by the platform.',NULL,0,'2026-11-30 20:21:06','2026-11-30 20:21:06','status',NULL),(38,47,NULL,'submitted','Your submission has been received by the platform.',NULL,0,'2026-11-30 20:22:54','2026-11-30 20:22:54','status',NULL),(39,48,NULL,'submitted','Your submission has been received by the platform.',NULL,0,'2026-12-01 20:42:30','2026-12-01 20:42:30','status',NULL),(40,48,'submitted','invalid','tewrexrxdxgfctcytci cucuu uyc c ucuyfc yuc uy',33,0,'2026-12-01 20:52:38','2026-12-01 20:52:38','invalid',NULL),(41,49,NULL,'submitted','Your submission has been received by the platform.',NULL,0,'2026-12-01 21:02:20','2026-12-01 21:02:20','status',NULL),(42,50,NULL,'submitted','Your submission has been received by the platform.',NULL,0,'2026-12-01 21:13:51','2026-12-01 21:13:51','status',NULL),(43,51,NULL,'submitted','Your submission has been received by the platform.',NULL,0,'2026-12-01 21:23:42','2026-12-01 21:23:42','status',NULL),(44,52,NULL,'submitted','Your submission has been received by the platform.',NULL,0,'2026-12-01 21:25:48','2026-12-01 21:25:48','status',NULL),(45,52,'submitted','invalid','uhupbkuhbkvggvuy',33,0,'2026-12-01 21:43:46','2026-12-01 21:43:46','invalid',NULL),(46,51,'submitted','invalid','qweqweqweqeqweqwe',33,0,'2026-12-01 21:44:41','2026-12-01 21:44:41','invalid',NULL),(47,50,'submitted','invalid','23456789asdfghjkl',33,0,'2026-12-01 21:44:57','2026-12-01 21:44:57','invalid',NULL),(48,47,'submitted','invalid','1234567123456123456',33,0,'2026-12-01 21:47:00','2026-12-01 21:47:00','invalid',NULL),(49,49,'submitted','invalid','xdhchgfjgfxhfdxhfdxhfdhfd',33,0,'2026-12-01 21:47:26','2026-12-01 21:47:26','invalid',NULL),(50,26,'community_submitted','community_invalid','12wsqdFADFSDFFAS',31,0,'2026-12-01 22:02:49','2026-12-01 22:02:49','invalid',NULL),(51,25,'assigned_to_department','community_invalid','1234567WERTYUDF',31,0,'2026-12-01 22:05:33','2026-12-01 22:05:33','invalid',NULL),(52,53,NULL,'submitted','Fictional Kosova360 competition data submitted for a software workflow demonstration only.',NULL,1,'2026-11-28 22:44:56','2026-12-01 22:44:56','status',NULL),(53,53,'submitted','under_review','A reviewing officer has been assigned for this fictional demonstration. No real-world action is requested.',33,1,'2026-11-30 22:44:56','2026-12-01 22:44:56','status',NULL),(54,54,NULL,'submitted','Fictional Kosova360 competition data submitted for a software workflow demonstration only.',NULL,1,'2026-11-30 22:44:56','2026-12-01 22:44:56','status',NULL),(55,55,NULL,'community_submitted','Fictional Kosova360 competition data submitted for a public reporting workflow demonstration.',NULL,0,'2026-11-29 22:44:56','2026-12-01 22:44:56','status',NULL),(56,56,NULL,'community_submitted','Fictional Kosova360 competition data submitted for a public reporting workflow demonstration.',NULL,0,'2026-11-19 22:44:56','2026-12-01 22:44:56','status',NULL),(57,56,'community_submitted','assigned_to_department','Fictional sample issue accepted for municipal review.',31,0,'2026-12-01 22:44:56','2026-12-01 22:44:56','status',NULL),(58,56,'assigned_to_department','community_in_progress','Fictional sample inspection recorded.',31,0,'2026-12-01 22:44:56','2026-12-01 22:44:56','status',NULL),(59,56,'community_in_progress','community_resolved','Fictional demonstration only: an illustrative inspection and repair have been marked complete in the sample workflow.',31,0,'2026-12-01 22:44:56','2026-12-01 22:44:56','status',NULL),(60,57,NULL,'community_submitted','Community issue submitted for municipal review.',NULL,0,'2026-12-02 08:49:37','2026-12-02 08:49:37','status',NULL),(61,27,'community_submitted','municipal_review','the problem is under municipal review',37,0,'2026-12-02 08:55:04','2026-12-02 08:55:04','status',NULL),(62,58,NULL,'submitted','Your submission has been received by the platform.',NULL,0,'2026-12-02 21:06:13','2026-12-02 21:06:13','status',NULL),(63,59,NULL,'submitted','Your submission has been received by the platform.',NULL,0,'2026-12-02 21:19:35','2026-12-02 21:19:35','status',NULL),(64,60,NULL,'submitted','Your submission has been received by the platform.',NULL,0,'2026-12-02 21:20:57','2026-12-02 21:20:57','status',NULL),(65,61,NULL,'submitted','Your submission has been received by the platform.',NULL,0,'2026-12-02 21:22:56','2026-12-02 21:22:56','status',NULL);
/*!40000 ALTER TABLE `police_report_updates` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `police_reports`
--

DROP TABLE IF EXISTS `police_reports`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `police_reports` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `assigned_to_user_id` bigint unsigned DEFAULT NULL,
  `assigned_to_name` varchar(160) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `category` varchar(48) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subcategory` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `title` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `incident_date` date DEFAULT NULL,
  `incident_time` time DEFAULT NULL,
  `municipality` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `municipality_id` bigint unsigned DEFAULT NULL,
  `location_description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `additional_context` text COLLATE utf8mb4_unicode_ci,
  `category_details` json DEFAULT NULL,
  `status` varchar(48) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'submitted',
  `is_anonymous` tinyint(1) NOT NULL DEFAULT '0',
  `anonymous_tracking_hash` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `report_type` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'police',
  `community_original_locale` varchar(16) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `municipality_locality_id` bigint unsigned DEFAULT NULL,
  `locality_text` varchar(160) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `street_name` varchar(160) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `community_category_id` bigint unsigned DEFAULT NULL,
  `community_subcategory` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `municipal_department_id` bigint unsigned DEFAULT NULL,
  `municipal_department_name` varchar(160) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `public_location_description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `public_title` varchar(180) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `public_description` text COLLATE utf8mb4_unicode_ci,
  `is_public` tinyint(1) NOT NULL DEFAULT '0',
  `public_approved_by_user_id` bigint unsigned DEFAULT NULL,
  `public_approved_at` timestamp NULL DEFAULT NULL,
  `resolution_details` text COLLATE utf8mb4_unicode_ci,
  `referred_institution` varchar(160) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `submission_key` char(36) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ai_processing_consent_at` timestamp NULL DEFAULT NULL,
  `police_original_locale` varchar(16) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `police_ai_translation_consent_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `police_reports_reference_unique` (`reference`),
  UNIQUE KEY `police_reports_submission_key_unique` (`submission_key`),
  KEY `police_reports_user_id_created_at_index` (`user_id`,`created_at`),
  KEY `police_reports_assigned_to_user_id_status_index` (`assigned_to_user_id`,`status`),
  KEY `police_reports_category_index` (`category`),
  KEY `police_reports_municipality_index` (`municipality`),
  KEY `police_reports_status_index` (`status`),
  KEY `police_reports_is_anonymous_index` (`is_anonymous`),
  KEY `police_reports_municipality_id_foreign` (`municipality_id`),
  KEY `police_reports_municipality_locality_id_foreign` (`municipality_locality_id`),
  KEY `police_reports_community_category_id_foreign` (`community_category_id`),
  KEY `police_reports_municipal_department_id_foreign` (`municipal_department_id`),
  KEY `police_reports_public_approved_by_user_id_foreign` (`public_approved_by_user_id`),
  KEY `police_reports_report_type_municipality_id_status_index` (`report_type`,`municipality_id`,`status`),
  KEY `police_reports_report_type_is_public_created_at_index` (`report_type`,`is_public`,`created_at`),
  KEY `police_reports_report_type_index` (`report_type`),
  KEY `police_reports_is_public_index` (`is_public`),
  KEY `police_reports_subcategory_index` (`subcategory`),
  KEY `police_reports_community_subcategory_index` (`community_subcategory`),
  KEY `police_reports_locality_text_index` (`locality_text`),
  CONSTRAINT `police_reports_assigned_to_user_id_foreign` FOREIGN KEY (`assigned_to_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `police_reports_community_category_id_foreign` FOREIGN KEY (`community_category_id`) REFERENCES `community_categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `police_reports_municipal_department_id_foreign` FOREIGN KEY (`municipal_department_id`) REFERENCES `municipal_departments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `police_reports_municipality_id_foreign` FOREIGN KEY (`municipality_id`) REFERENCES `municipalities` (`id`) ON DELETE SET NULL,
  CONSTRAINT `police_reports_municipality_locality_id_foreign` FOREIGN KEY (`municipality_locality_id`) REFERENCES `municipality_localities` (`id`) ON DELETE SET NULL,
  CONSTRAINT `police_reports_public_approved_by_user_id_foreign` FOREIGN KEY (`public_approved_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `police_reports_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=62 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `police_reports`
--

LOCK TABLES `police_reports` WRITE;
/*!40000 ALTER TABLE `police_reports` DISABLE KEYS */;
INSERT INTO `police_reports` VALUES (25,'CM-2026-RBTCCINGFHBP',29,NULL,NULL,'damaged-roads',NULL,'Pothole in Prizren','There is a pothole in Prizren.','2026-11-12',NULL,'Prizren',1920,NULL,NULL,'{\"affected_road_users\": \"wether\", \"detail_observations\": null}','community_invalid',0,NULL,'2026-11-25 09:15:49','2026-12-01 22:05:33','community','en',NULL,'Prizren',NULL,1011,'potholes',NULL,NULL,42.2282444,20.7200356,'test','test','testtesttesttesttesttest',1,31,'2026-11-25 09:21:26',NULL,NULL,'3d440dbc-83df-4323-ba6b-27f5d0b0c587',NULL,NULL,NULL),(26,'CM-2026-RXOAAURKTXGP',29,NULL,NULL,'waste-cleanliness',NULL,'gume na putu','na ulici se nalaze stare gume',NULL,NULL,'Prizren',1920,NULL,NULL,'{\"waste_type\": \"gume na sred puta\", \"affected_area_size\": \"jedna ulica\", \"detail_observations\": null, \"nearby_public_places\": \"puteva\"}','community_invalid',0,NULL,'2026-11-25 19:45:18','2026-12-01 22:02:48','community','sr',NULL,'ortakol','kosova',1003,'overflowing_containers',NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,'8725a1d8-142f-4202-a0e4-99e4bd334ecb',NULL,NULL,NULL),(27,'CM-2026-3XQ07NXFLGXM',32,NULL,NULL,'damaged-roads',NULL,'Gropë pranë shkollës së qytetit','Ka një gropë të madhe në rrugën pranë shkollës. Ju lutem rregullojeni për sigurinë e nxënësve.',NULL,NULL,'Pristina',1919,'Pranë shkollës publike',NULL,NULL,'municipal_review',0,NULL,'2026-11-25 20:37:38','2026-12-02 08:55:03','community','sq',NULL,'Qendra',NULL,1011,'damaged_roads',NULL,NULL,NULL,NULL,'Pranë një shkolle publike','Raport fiktiv: gropë pranë shkollës','Përmbledhje publike fiktive: një gropë në rrugën pranë shkollës kërkon riparim.',1,NULL,'2026-11-25 20:39:04',NULL,NULL,'c0411aa1-5864-41b0-925e-0a04e95ff06d','2026-11-25 20:37:38',NULL,NULL),(28,'CM-2026-FWJVYUMVWVYQ',29,NULL,NULL,'damaged-roads',NULL,'A really big pothole','The pothole is ly big and it damages the carsreal',NULL,NULL,'Prizren',1920,NULL,NULL,'{\"affected_road_users\": null, \"detail_observations\": null}','community_submitted',0,NULL,'2026-11-25 21:04:55','2026-11-25 21:04:55','community','en',NULL,'ortakol',NULL,1011,'potholes',NULL,NULL,42.2224088,20.7331939,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,'c9af5544-a2da-46d1-b940-f9864c205444','2026-11-25 21:04:55',NULL,NULL),(29,'CM-2026-8TCNFWEQDHOT',29,NULL,NULL,'damaged-roads',NULL,'pothole','a pothole that damages cars',NULL,NULL,'Prizren',1920,NULL,NULL,'{\"affected_road_users\": null, \"detail_observations\": null}','community_submitted',0,NULL,'2026-11-25 21:24:35','2026-11-25 21:24:35','community','en',NULL,'ortakol',NULL,1011,'potholes',NULL,NULL,42.2277080,20.7201857,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,'40140913-6e96-48d4-bcc7-bd7161027adf','2026-11-25 21:24:35',NULL,NULL),(30,'PC-2026-HJQ57FSL6A2W',NULL,NULL,NULL,'traffic_violations','illegal_parking','Car parked on a sidewalk','illegal parking bloking pedestrians on the sidewalk',NULL,NULL,'Prizren',1920,NULL,NULL,'{\"vehicle_make\": \"mercedes\", \"vehicle_type\": \"sedan\", \"extra_details\": null, \"vehicle_model\": \"c 200\", \"vehicle_plate\": \"04 777 aa\", \"vehicle_colour\": \"red\", \"blocks_sidewalk\": \"1\", \"parking_location\": \"sidewalk\", \"vehicle_description\": null, \"parking_violation_type\": \"on the pedestrians sidewalk the pedestrans cant cross\"}','submitted',1,'$2y$12$4tHmdi7/u7Pztx5JF7o1MefufTdwsYfZK4aV7FSqfx//CIHp8VDEa','2026-11-26 08:16:50','2026-11-26 08:16:50','police',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,42.2082257,20.7301181,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),(31,'CM-2026-WFEG7FZR7EAN',29,NULL,NULL,'damaged-roads',NULL,'a big pothole on the road','a big pothole on the road',NULL,NULL,'Prizren',1920,NULL,NULL,'{\"affected_road_users\": null, \"detail_observations\": null}','community_submitted',0,NULL,'2026-11-26 08:44:56','2026-11-26 08:44:56','community','en',NULL,'ortakol',NULL,1011,'potholes',NULL,NULL,42.2298548,20.7222469,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,'4c253015-9bb3-40e6-9353-f865fd9fbdfd',NULL,NULL,NULL),(32,'CM-2026-DO5EI1RCQZT6',29,NULL,NULL,'parks-playgrounds',NULL,'damaged playgrounds','the playground in the park is damaged and kids cant play there',NULL,NULL,'Prizren',1920,NULL,NULL,'{\"facility_type\": null, \"area_accessible\": \"1\", \"detail_observations\": null}','community_submitted',0,NULL,'2026-11-26 19:44:53','2026-11-26 19:44:53','community','en',NULL,NULL,NULL,1016,'playground_equipment',NULL,NULL,42.2202428,20.7480282,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,'bdfe7788-7a4a-4cbb-89f2-b5c7e31cd801','2026-11-26 19:44:53',NULL,NULL),(33,'CM-2026-ZC3OGO2XXGQW',31,NULL,NULL,'street-lighting-electricity',NULL,'broken streets lights','the road doesnt have any lights , they all have been broken',NULL,NULL,'Prizren',1920,NULL,NULL,'{\"area_affected\": null, \"problem_duration\": null, \"detail_observations\": null, \"affected_lights_count\": null}','community_submitted',0,NULL,'2026-11-26 22:43:15','2026-11-27 20:13:34','community','en',NULL,NULL,NULL,1002,'damaged_electrical_infrastructure',NULL,NULL,42.2290262,20.7219034,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,'5c7ed672-e2a8-4133-93ba-d5701728cef8','2026-11-26 22:43:15',NULL,NULL),(34,'CM-2026-SOGB4TVDLEO2',29,NULL,NULL,'roads-transportation',NULL,'no trafic signs','the trafic signs were removed or broken by someone. There are no speed limits or any other signs',NULL,NULL,'Prizren',1920,NULL,NULL,'{\"affected_road_users\": null, \"detail_observations\": null}','community_closed',0,NULL,'2026-11-26 23:09:45','2026-11-27 20:57:11','community','en',NULL,NULL,NULL,1001,'road_signs',NULL,NULL,42.2162099,20.7469813,NULL,NULL,NULL,0,NULL,NULL,'123123123',NULL,'83b48d90-6cbc-4e4f-97da-a7c6d030d694','2026-11-26 23:09:45',NULL,NULL),(35,'CM-2026-TDDCEZILOGRU',29,31,NULL,'waste-dumping',NULL,'the garbage cans are not emptied','the garbage containers were not emptied for a couple off weeks and the tarsh is overflowing',NULL,NULL,'Prizren',1920,NULL,NULL,'{\"waste_type\": null, \"affected_area_size\": null, \"detail_observations\": null, \"nearby_public_places\": null}','work_scheduled',0,NULL,'2026-11-27 20:18:32','2026-11-27 20:54:51','community','en',NULL,NULL,NULL,1013,'uncollected_garbage',NULL,NULL,42.2090144,20.7294611,'prizren','The problem is getting solved','the garbage cans are getting emptied every day',1,31,'2026-11-27 20:24:37','the garbage cans are emtied every day',NULL,'2547dff4-78af-4015-b6bd-17b890d2341d','2026-11-27 20:18:32',NULL,NULL),(36,'PC-2026-5XQGHTCMRFPK',NULL,NULL,NULL,'traffic_violations','reckless_driving','BMW recklesly driving','a black bmw recklesly driving almost crashing',NULL,NULL,'Prizren',1920,NULL,NULL,'{\"direction\": null, \"vehicle_make\": \"BMW\", \"vehicle_type\": \"sedan\", \"extra_details\": null, \"vehicle_model\": \"330i\", \"vehicle_plate\": \"07 234 AD\", \"vehicle_colour\": \"Black\", \"observed_behaviours\": [\"unsafe_speed\", \"dangerous_overtaking\", \"unsafe_driving\"], \"vehicle_description\": null}','submitted',1,'$2y$12$BU4fOV8VigV2GrC.v5Yw6.AovyqCK8fp882IYSHX49n6YIJ.KiPuy','2026-11-29 12:06:45','2026-11-29 12:06:45','police',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,42.2354784,20.7080809,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),(37,'PC-DEMO-RO1Q7HGQ8M2V',NULL,NULL,NULL,'other',NULL,'','Test fiktiv: një send i humbur u gjet në zyrën e testimit.',NULL,NULL,'Prizren',1920,NULL,NULL,NULL,'submitted',0,NULL,'2026-11-30 15:30:33','2026-11-30 15:34:54','police',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,'sq',NULL),(38,'PC-2026-FZKAZQOLY0SX',33,NULL,NULL,'traffic_violations','illegal_parking','A car parked on the sidewalk','Car parked on the sidewalk',NULL,NULL,NULL,NULL,NULL,NULL,'{\"vehicle_make\": \"Audi\", \"vehicle_type\": \"sedan\", \"extra_details\": null, \"vehicle_model\": \"A6\", \"vehicle_plate\": \"03 123 cs\", \"vehicle_colour\": \"black\", \"blocks_sidewalk\": \"1\", \"parking_location\": \"on the sidewalk\", \"vehicle_description\": null, \"parking_violation_type\": null}','submitted',0,NULL,'2026-11-30 15:41:32','2026-11-30 15:41:32','police',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,42.2237668,20.7267840,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,'en','2026-11-30 15:41:32'),(39,'PC-2026-SXNJO4YWHHVZ',NULL,NULL,NULL,'traffic_violations','illegal_parking','A car parked on the sidewalk','Car parked on the sidewalk',NULL,NULL,NULL,NULL,NULL,NULL,'{\"vehicle_make\": \"Audi\", \"vehicle_type\": \"sedan\", \"extra_details\": null, \"vehicle_model\": \"A6\", \"vehicle_plate\": \"03 123 cs\", \"vehicle_colour\": \"black\", \"blocks_sidewalk\": \"1\", \"parking_location\": \"on the sidewalk\", \"vehicle_description\": null, \"parking_violation_type\": null}','submitted',1,'$2y$12$m4aG800gdgtofjSuJuPkbum5Rjdf2MZP./fbxfPqZkrk7WM1cmBvS','2026-11-30 15:41:54','2026-11-30 15:41:54','police',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,42.2237668,20.7267840,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,'en','2026-11-30 15:41:53'),(40,'PC-2026-2Z4EEYPYY34M',NULL,NULL,NULL,'traffic_violations','illegal_parking','Car blocking a sidewalk','car parked illegaly on the sidewalk',NULL,NULL,NULL,NULL,NULL,NULL,'{\"vehicle_make\": \"Audi\", \"vehicle_type\": null, \"extra_details\": null, \"vehicle_model\": \"A6\", \"vehicle_plate\": \"03 123 cs\", \"vehicle_colour\": \"Black\", \"blocks_sidewalk\": \"1\", \"parking_location\": null, \"vehicle_description\": null, \"parking_violation_type\": null}','submitted',1,'$2y$12$b8KrVzyU4yJ0.WkKhCGX/.d934PSPaHI/TBh/shg2vsM2Gkf4quii','2026-11-30 15:45:19','2026-11-30 15:45:19','police',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,42.2009185,20.7513049,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,'en','2026-11-30 15:45:19'),(41,'PC-2026-ND5NIAZE2T1M',NULL,NULL,NULL,'traffic_violations','illegal_parking','car blocking a sidewalk','car illegaly parked on a sidewalk',NULL,NULL,'Prizren',1920,NULL,NULL,'{\"vehicle_make\": \"Opel\", \"vehicle_type\": \"sedan\", \"extra_details\": null, \"vehicle_model\": \"Astra\", \"vehicle_plate\": \"04 777 aa\", \"vehicle_colour\": \"grey\", \"blocks_sidewalk\": \"1\", \"parking_location\": null, \"vehicle_description\": null, \"parking_violation_type\": null}','submitted',1,'$2y$12$Bkb5eE00uSrEfFcpZOolcu.ogZQ4hET7w/jCjWGesqH8LF6morfQm','2026-11-30 15:50:16','2026-11-30 15:50:40','police',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,42.2133639,20.7362929,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,'en',NULL),(42,'PC-2026-Y51HKT9QYBND',29,NULL,NULL,'traffic_violations','illegal_parking','car parked on a sidewalk','car is parked illegaly on a sidewalk that blocks the sidewalk',NULL,NULL,NULL,NULL,NULL,NULL,'{\"vehicle_make\": \"Opel\", \"vehicle_type\": null, \"extra_details\": null, \"vehicle_model\": \"Astra\", \"vehicle_plate\": \"04 777 aa\", \"vehicle_colour\": \"grey\", \"blocks_sidewalk\": \"1\", \"parking_location\": null, \"vehicle_description\": null, \"parking_violation_type\": null}','submitted',0,NULL,'2026-11-30 19:46:22','2026-11-30 19:46:22','police',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,42.2224431,20.7246493,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,'en','2026-11-30 19:46:22'),(43,'PC-2026-78MNMCETJUOZ',29,NULL,NULL,'traffic_violations','illegal_parking','Car illegaly parked','car blocking a sidewalk',NULL,NULL,'Prizren',1920,NULL,NULL,'{\"vehicle_make\": \"Opel\", \"vehicle_type\": null, \"extra_details\": null, \"vehicle_model\": \"Astra\", \"vehicle_plate\": \"04 777 aa\", \"vehicle_colour\": \"grey\", \"blocks_sidewalk\": \"1\", \"parking_location\": null, \"vehicle_description\": null, \"parking_violation_type\": null}','submitted',0,NULL,'2026-11-30 19:48:48','2026-11-30 19:49:34','police',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,42.2192227,20.7314411,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,'en',NULL),(44,'PC-2026-YWDYUJTJHIOG',NULL,NULL,NULL,'traffic_violations','illegal_parking','Car blocking a sidewalk','Car illegaly parked blocking the sidewalk for people',NULL,NULL,'Prizren',1920,NULL,NULL,'{\"vehicle_make\": \"Opel\", \"vehicle_type\": null, \"extra_details\": null, \"vehicle_model\": \"Astra\", \"vehicle_plate\": \"04 777 aa\", \"vehicle_colour\": \"grey\", \"blocks_sidewalk\": \"1\", \"parking_location\": null, \"vehicle_description\": null, \"parking_violation_type\": null}','submitted',1,'$2y$12$FhgQe.w5uwmZWEF24h69keYac6kl/oR3Pysf1vSJC7cPvWgmo3LdK','2026-11-30 20:00:12','2026-11-30 20:00:47','police',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,42.2094939,20.7307541,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,'en',NULL),(45,'PC-2026-UCVLDKDQOCOH',NULL,NULL,NULL,'traffic_violations','illegal_parking','car illegaly parked','car  illegaly parked on a sidewalk',NULL,NULL,NULL,NULL,NULL,NULL,'{\"vehicle_make\": \"Opel\", \"vehicle_type\": null, \"extra_details\": null, \"vehicle_model\": \"Astra\", \"vehicle_plate\": \"07 234 AD\", \"vehicle_colour\": \"grey\", \"blocks_sidewalk\": \"1\", \"parking_location\": null, \"vehicle_description\": null, \"parking_violation_type\": null}','submitted',1,'$2y$12$A/dEfZGfwR0n4bUVnGrwK.bn8Ust1MbWhvaV2rr8YIuzIjqg5kAaG','2026-11-30 20:08:39','2026-11-30 20:08:39','police',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,42.2138056,20.7271568,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,'en','2026-11-30 20:08:39'),(46,'PC-2026-80KYCJIK1WRO',NULL,NULL,NULL,'traffic_violations','blocking_sidewalk','this is a test','this is a test for translation',NULL,NULL,NULL,NULL,NULL,NULL,'{\"extra_details\": null}','submitted',1,'$2y$12$RBnFP9GHu8hXRAJjHMA7JOHpkkRY.7JkWeIVGuIERE7YEiTAdoAci','2026-11-30 20:21:06','2026-11-30 20:21:06','police',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,42.2167987,22.0155067,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,'en','2026-11-30 20:21:06'),(47,'PC-2026-NFNSD9CPLQDP',NULL,NULL,NULL,'traffic_related','other_traffic','this is a test','this is a test for translation',NULL,NULL,'Prizren',1920,NULL,NULL,'{\"extra_details\": null}','invalid',1,'$2y$12$f4/9CH3CMsFC30iJ3kIhlOZWS/pLpUso01LhG75TWEoTxb/rwBmUO','2026-11-30 20:22:54','2026-12-01 21:47:00','police',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,42.1920138,20.7273188,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,'en',NULL),(48,'PC-2026-HFGXK038DYQA',NULL,NULL,NULL,'suspicious_activity','suspicious_vehicle','This is a test','this is a test for the translation',NULL,NULL,'Prizren',1920,NULL,NULL,'{\"extra_details\": null, \"safety_concern\": null, \"incident_ongoing\": \"1\", \"activity_description\": null}','invalid',1,'$2y$12$qfqtJhDT5sLZrIwz2Xp.Jeja3VUk8yOEw0UYacUhcfKeYnqqCzvny','2026-12-01 20:42:30','2026-12-01 20:52:38','police',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,42.2119256,20.7417471,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,'en',NULL),(49,'PC-2026-YIBMAOYQ826W',NULL,NULL,NULL,'theft','theft','this is a test','this is a test for translation',NULL,NULL,'Prizren',1920,NULL,NULL,'{\"extra_details\": null, \"property_type\": null, \"estimated_value\": null, \"property_description\": null}','invalid',1,'$2y$12$tgRvpl9IcNjOejwX3zb5Cutq8qZTndxOk44lPbteVWtgsBa8/ern.','2026-12-01 21:02:20','2026-12-01 21:47:26','police',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,42.2083377,20.7462131,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,'en',NULL),(50,'PC-2026-7R7ZSQ9YM8N1',NULL,NULL,NULL,'cybercrime','general_incident','this is a test','this is a test for translation',NULL,NULL,'Prizren',1920,NULL,NULL,'{\"extra_details\": null, \"safety_concern\": null, \"activity_description\": null}','invalid',1,'$2y$12$ueu9BNC3lpWg5kZs5PyTNeJhIsSxSjL47kRWmYL7XbdBL7Bv0Eol2','2026-12-01 21:13:51','2026-12-01 21:44:57','police',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,42.2094485,20.7386553,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,'en',NULL),(51,'PC-2026-SMDXHCZVLTAR',NULL,NULL,NULL,'traffic_violations','disabled_parking','this is a test','this is a test for translation',NULL,NULL,'Prizren',1920,NULL,NULL,'{\"extra_details\": null}','invalid',1,'$2y$12$K7abzij61tfjlNzKXQtlmOpov9skyxkntUhV.btV.UeOZrRRWZvPi','2026-12-01 21:23:42','2026-12-01 21:44:41','police',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,42.2150730,20.7444954,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,'en',NULL),(52,'PC-2026-YB1HTZQ0FTDO',NULL,NULL,NULL,'traffic_related','other_traffic','this is a test','this is a test for translation',NULL,NULL,'Prizren',1920,NULL,NULL,'{\"extra_details\": null}','invalid',1,'$2y$12$W6xOBRtlXyVl4cp4CBPfEeDUvBYs3k3dgeopNNJYiUyyKw7BRF.TG','2026-12-01 21:25:48','2026-12-01 21:43:46','police',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,42.2020938,20.7424342,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,'en','2026-12-01 21:25:48'),(53,'DEMO-PZ-POLICE-01',34,33,NULL,'traffic_related',NULL,'Fictional near-miss at the Shadervan pedestrian crossing','A fictional competition scenario describes a vehicle failing to yield at the marked pedestrian crossing near Shadervan Square. No collision or injury occurred. No real incident or person is represented.','2026-11-28','16:20:00','Prizren',1920,'Shadervan Square pedestrian crossing, Prizren',NULL,NULL,'under_review',0,NULL,'2026-12-01 22:44:56','2026-12-01 22:44:56','police',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,42.2090500,20.7405200,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,'en',NULL),(54,'DEMO-PZ-POLICE-02',34,NULL,NULL,'vandalism',NULL,'Fictional damage to a notice board beside the City Park path','A fictional demonstration report describes fresh marker writing on a public information board beside the City Park walking path. The report contains no identifying details and does not describe a real event.','2026-11-30','16:20:00','Prizren',1920,'City Park walking path, Prizren',NULL,NULL,'submitted',0,NULL,'2026-12-01 22:44:56','2026-12-01 22:44:56','police',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,42.2069400,20.7266700,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,'en',NULL),(55,'DEMO-PZ-COMMUNITY-01',34,NULL,NULL,'waste-dumping',NULL,'Fictional waste collection concern near Bazhdarhane','A fictional demonstration notes several sealed household bags beside a public collection point in Bazhdarhane. No hazardous material or identifiable person is shown. The entry is illustrative and does not report an actual municipal issue.','2026-11-29',NULL,'Prizren',1920,'Public collection point in Bazhdarhane, Prizren',NULL,NULL,'community_submitted',0,NULL,'2026-12-01 22:44:56','2026-12-01 22:44:56','community','en',NULL,'Bazhdarhane',NULL,1013,'waste-dumping',NULL,NULL,42.2173400,20.7442800,'Bazhdarhane, Prizren','DEMO — Fictional waste collection concern near Bazhdarhane','Fictional competition demonstration; no real event occurred and no municipal endorsement is implied. A fictional demonstration notes several sealed household bags beside a public collection point in Bazhdarhane. No hazardous material or identifiable person is shown. The entry is illustrative and does not report an actual municipal issue.',1,31,'2026-11-30 22:44:56',NULL,NULL,NULL,NULL,NULL,NULL),(56,'DEMO-PZ-COMMUNITY-02',34,NULL,NULL,'broken-streetlights',NULL,'Fictional lighting outage along the City Park path','A fictional demonstration describes two lights appearing unlit along a section of the City Park walking route. The detail is included to show the municipal resolution workflow; no real outage is being reported.','2026-11-19',NULL,'Prizren',1920,'City Park walking route, Prizren',NULL,NULL,'community_resolved',0,NULL,'2026-12-01 22:44:56','2026-12-01 22:44:56','community','en',NULL,'City Park',NULL,1012,'broken-streetlights',NULL,NULL,42.2069400,20.7266700,'City Park, Prizren','DEMO — Fictional lighting outage along the City Park path','Fictional competition demonstration; no real event occurred and no municipal endorsement is implied. A fictional demonstration describes two lights appearing unlit along a section of the City Park walking route. The detail is included to show the municipal resolution workflow; no real outage is being reported.',1,31,'2026-11-30 22:44:56','Fictional demonstration only: an illustrative inspection and repair have been marked complete in the sample workflow.',NULL,NULL,NULL,NULL,NULL),(57,'CM-2026-M9NOXDIM2RWS',35,NULL,NULL,'street-lighting-electricity',NULL,'Dameged street light','Damaged street light, the road doesnt have any lights',NULL,NULL,'Prizren',1920,NULL,NULL,'{\"area_affected\": null, \"problem_duration\": null, \"detail_observations\": null, \"affected_lights_count\": null}','community_submitted',0,NULL,'2026-12-02 08:49:37','2026-12-02 08:49:37','community','en',NULL,NULL,NULL,1002,'damaged_electrical_infrastructure',NULL,NULL,42.2148726,20.7425154,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,'3e5738fa-de92-4992-bdf1-4801db48814d','2026-12-02 08:49:37',NULL,NULL),(58,'PC-2026-EPBV0YFE1GIN',NULL,NULL,NULL,'traffic_violations','illegal_parking','Car illegaly parked','a car parked on the sidewalk blocking pedestrians',NULL,NULL,'Prizren',1920,NULL,NULL,'{\"vehicle_make\": \"Opel\", \"vehicle_type\": null, \"extra_details\": null, \"vehicle_model\": \"Astra\", \"vehicle_plate\": \"04 777 aa\", \"vehicle_colour\": \"grey\", \"blocks_sidewalk\": \"1\", \"parking_location\": null, \"vehicle_description\": null, \"parking_violation_type\": null}','submitted',1,'$2y$12$LSQRJRp7HbmIF9yOtSUa0e7ID.pxg7bGHr5YiQ6VJUonGscaCqUlW','2026-12-02 21:06:13','2026-12-02 21:06:13','police',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,42.2184461,20.7337253,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,'en','2026-12-02 21:06:12'),(59,'PC-2026-YPPQZ80S1ABF',NULL,NULL,NULL,'traffic_violations','illegal_parking','Car is parked illegaly','car parked on the sidewalk',NULL,NULL,'Prizren',1920,NULL,NULL,'{\"vehicle_make\": \"Opel\", \"vehicle_type\": null, \"extra_details\": null, \"vehicle_model\": \"Astra\", \"vehicle_plate\": \"04 777 aa\", \"vehicle_colour\": \"grey\", \"blocks_sidewalk\": \"1\", \"parking_location\": null, \"vehicle_description\": null, \"parking_violation_type\": null}','submitted',1,'$2y$12$Wc311sGC6bJGM7I4SlFHU.l7TrG8pePpZaEfrn5vXeTXyRUe.NpjO','2026-12-02 21:19:35','2026-12-02 21:19:35','police',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,42.2165950,20.7341675,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,'en','2026-12-02 21:19:35'),(60,'PC-2026-MYHKVT24TQA6',NULL,NULL,NULL,'cybercrime','general_incident','cybercrime','example of the cybercrime',NULL,NULL,'Prizren',1920,NULL,NULL,'{\"extra_details\": null, \"safety_concern\": null, \"activity_description\": null}','submitted',1,'$2y$12$29BzpMm4HLT3kHXFfgUaMu5g8zcHqzkyCIi6INhnFrBaBB8Xrd.NC','2026-12-02 21:20:57','2026-12-02 21:20:57','police',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,42.2128153,20.7310784,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,'en','2026-12-02 21:20:57'),(61,'PC-2026-NNCJGMMGOCYP',NULL,NULL,NULL,'traffic_violations','illegal_parking','car illegaly parked','car illegaly parked on the side of the road',NULL,NULL,'Prizren',1920,NULL,NULL,'{\"vehicle_make\": \"Opel\", \"vehicle_type\": null, \"extra_details\": null, \"vehicle_model\": \"Astra\", \"vehicle_plate\": \"04 777 aa\", \"vehicle_colour\": \"grey\", \"blocks_sidewalk\": \"1\", \"parking_location\": null, \"vehicle_description\": null, \"parking_violation_type\": null}','submitted',1,'$2y$12$KpJxXFYsW3TJbmYgbfTKw.WbF/aGxf27Af9Vr2eLaDEPOyTL0wBje','2026-12-02 21:22:56','2026-12-02 21:22:56','police',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,42.2143066,20.7280240,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,'en','2026-12-02 21:22:55');
/*!40000 ALTER TABLE `police_reports` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `project_progress_updates`
--

DROP TABLE IF EXISTS `project_progress_updates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_progress_updates` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `community_project_proposal_id` bigint unsigned NOT NULL,
  `author_user_id` bigint unsigned NOT NULL,
  `title` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `photo_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_public` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `project_progress_updates_author_user_id_foreign` (`author_user_id`),
  KEY `project_progress_public_index` (`community_project_proposal_id`,`is_public`,`created_at`),
  KEY `project_progress_updates_is_public_index` (`is_public`),
  CONSTRAINT `project_progress_updates_author_user_id_foreign` FOREIGN KEY (`author_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `project_progress_updates_community_project_proposal_id_foreign` FOREIGN KEY (`community_project_proposal_id`) REFERENCES `community_project_proposals` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `project_progress_updates`
--

LOCK TABLES `project_progress_updates` WRITE;
/*!40000 ALTER TABLE `project_progress_updates` DISABLE KEYS */;
INSERT INTO `project_progress_updates` VALUES (1,1,31,'Fictional concept review complete','This fictional project record shows the proposal review and public progress display. No real construction or municipal decision is represented.','kosova360-demo/project-green-loop.png',1,'2026-12-01 22:44:56','2026-12-01 22:44:56'),(2,2,31,'Fictional proposal received','This fictional update shows a proposal awaiting review, including its illustrative objectives and next evaluation step.','kosova360-demo/project-sports-court.png',1,'2026-12-01 22:44:56','2026-12-01 22:44:56');
/*!40000 ALTER TABLE `project_progress_updates` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `project_status_history`
--

DROP TABLE IF EXISTS `project_status_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_status_history` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `community_project_proposal_id` bigint unsigned NOT NULL,
  `actor_user_id` bigint unsigned NOT NULL,
  `previous_status` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `new_status` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `public_message` text COLLATE utf8mb4_unicode_ci,
  `internal_note` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `project_status_history_actor_user_id_foreign` (`actor_user_id`),
  KEY `project_status_history_index` (`community_project_proposal_id`,`created_at`),
  CONSTRAINT `project_status_history_actor_user_id_foreign` FOREIGN KEY (`actor_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `project_status_history_community_project_proposal_id_foreign` FOREIGN KEY (`community_project_proposal_id`) REFERENCES `community_project_proposals` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `project_status_history`
--

LOCK TABLES `project_status_history` WRITE;
/*!40000 ALTER TABLE `project_status_history` DISABLE KEYS */;
INSERT INTO `project_status_history` VALUES (1,1,34,NULL,'submitted','Fictional proposal submitted for a competition workflow demonstration.',NULL,'2026-11-01 22:44:56','2026-12-01 22:44:56'),(2,1,31,'submitted','completed','Fictional demonstration proposal shown as completed to illustrate project progress.',NULL,'2026-11-26 22:44:56','2026-12-01 22:44:56'),(3,2,34,NULL,'submitted','Fictional proposal submitted for a competition workflow demonstration.',NULL,'2026-11-01 22:44:56','2026-12-01 22:44:56');
/*!40000 ALTER TABLE `project_status_history` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `project_supporters`
--

DROP TABLE IF EXISTS `project_supporters`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_supporters` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `community_project_proposal_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `project_support_unique` (`community_project_proposal_id`,`user_id`),
  KEY `project_supporters_user_id_foreign` (`user_id`),
  CONSTRAINT `project_supporters_community_project_proposal_id_foreign` FOREIGN KEY (`community_project_proposal_id`) REFERENCES `community_project_proposals` (`id`) ON DELETE CASCADE,
  CONSTRAINT `project_supporters_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `project_supporters`
--

LOCK TABLES `project_supporters` WRITE;
/*!40000 ALTER TABLE `project_supporters` DISABLE KEYS */;
/*!40000 ALTER TABLE `project_supporters` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `report_response_email_deliveries`
--

DROP TABLE IF EXISTS `report_response_email_deliveries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `report_response_email_deliveries` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `police_report_update_id` bigint unsigned NOT NULL,
  `recipient_user_id` bigint unsigned DEFAULT NULL,
  `report_type` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notification_type` varchar(48) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'report_response',
  `language` varchar(2) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'en',
  `status` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'queued',
  `attempts` smallint unsigned NOT NULL DEFAULT '0',
  `last_error` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sent_at` timestamp NULL DEFAULT NULL,
  `failed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `report_response_email_deliveries_police_report_update_id_unique` (`police_report_update_id`),
  KEY `report_response_email_deliveries_recipient_user_id_foreign` (`recipient_user_id`),
  KEY `report_response_email_deliveries_status_index` (`status`),
  CONSTRAINT `report_response_email_deliveries_police_report_update_id_foreign` FOREIGN KEY (`police_report_update_id`) REFERENCES `police_report_updates` (`id`) ON DELETE CASCADE,
  CONSTRAINT `report_response_email_deliveries_recipient_user_id_foreign` FOREIGN KEY (`recipient_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `report_response_email_deliveries`
--

LOCK TABLES `report_response_email_deliveries` WRITE;
/*!40000 ALTER TABLE `report_response_email_deliveries` DISABLE KEYS */;
INSERT INTO `report_response_email_deliveries` VALUES (1,4,29,'community','report_response','en','sent',1,NULL,'2026-11-25 20:51:10',NULL,'2026-11-25 09:21:35','2026-11-25 20:51:10'),(2,5,29,'community','report_response','en','sent',1,NULL,'2026-11-25 20:51:12',NULL,'2026-11-25 10:48:03','2026-11-25 20:51:12'),(3,18,29,'community','report_response','en','sent',1,NULL,'2026-11-27 20:50:18',NULL,'2026-11-27 20:50:14','2026-11-27 20:50:18'),(4,19,29,'community','report_response','en','sent',1,NULL,'2026-11-27 20:51:17',NULL,'2026-11-27 20:51:14','2026-11-27 20:51:17'),(5,20,29,'community','report_response','en','sent',1,NULL,'2026-11-27 20:52:19',NULL,'2026-11-27 20:52:16','2026-11-27 20:52:19'),(6,21,29,'community','report_response','en','sent',1,NULL,'2026-11-27 20:54:54',NULL,'2026-11-27 20:54:51','2026-11-27 20:54:54'),(7,22,29,'community','report_response','en','sent',1,NULL,'2026-11-27 20:55:50',NULL,'2026-11-27 20:55:47','2026-11-27 20:55:50'),(8,23,29,'community','report_response','en','sent',1,NULL,'2026-11-27 20:56:03',NULL,'2026-11-27 20:56:01','2026-11-27 20:56:03'),(9,24,29,'community','report_response','en','sent',1,NULL,'2026-11-27 20:56:19',NULL,'2026-11-27 20:56:17','2026-11-27 20:56:19'),(10,25,29,'community','report_response','en','sent',1,NULL,'2026-11-27 20:56:32',NULL,'2026-11-27 20:56:29','2026-11-27 20:56:32'),(11,26,29,'community','report_response','en','sent',1,NULL,'2026-11-27 20:57:00',NULL,'2026-11-27 20:56:57','2026-11-27 20:57:00'),(12,27,29,'community','report_response','en','sent',1,NULL,'2026-11-27 20:57:14',NULL,'2026-11-27 20:57:11','2026-11-27 20:57:14');
/*!40000 ALTER TABLE `report_response_email_deliveries` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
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
-- Table structure for table `super_admin_audits`
--

DROP TABLE IF EXISTS `super_admin_audits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `super_admin_audits` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `actor_user_id` bigint unsigned NOT NULL,
  `target_user_id` bigint unsigned DEFAULT NULL,
  `action` varchar(48) COLLATE utf8mb4_unicode_ci NOT NULL,
  `context` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `super_admin_audits_actor_user_id_foreign` (`actor_user_id`),
  KEY `super_admin_audits_target_user_id_foreign` (`target_user_id`),
  KEY `super_admin_audits_created_at_action_index` (`created_at`,`action`),
  CONSTRAINT `super_admin_audits_actor_user_id_foreign` FOREIGN KEY (`actor_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `super_admin_audits_target_user_id_foreign` FOREIGN KEY (`target_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `super_admin_audits`
--

LOCK TABLES `super_admin_audits` WRITE;
/*!40000 ALTER TABLE `super_admin_audits` DISABLE KEYS */;
INSERT INTO `super_admin_audits` VALUES (1,30,30,'super_admin_account_provisioned',NULL,'2026-11-25 09:12:04','2026-11-25 09:12:04'),(2,30,31,'municipal_admin_created','{\"municipality_id\": 1920, \"administrator_type\": \"municipal_admin\"}','2026-11-25 09:19:38','2026-11-25 09:19:38'),(3,30,33,'police_admin_created','{\"municipality_id\": 1920, \"administrator_type\": \"police_admin\"}','2026-11-26 08:20:39','2026-11-26 08:20:39'),(4,30,36,'municipal_admin_created','{\"municipality_id\": 1919, \"administrator_type\": \"municipal_admin\"}','2026-12-02 08:51:18','2026-12-02 08:51:18'),(5,30,37,'municipal_admin_created','{\"municipality_id\": 1919, \"administrator_type\": \"municipal_admin\"}','2026-12-02 08:53:36','2026-12-02 08:53:36');
/*!40000 ALTER TABLE `super_admin_audits` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `traffic_ticket_attachments`
--

DROP TABLE IF EXISTS `traffic_ticket_attachments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `traffic_ticket_attachments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `traffic_ticket_id` bigint unsigned NOT NULL,
  `traffic_ticket_dispute_id` bigint unsigned DEFAULT NULL,
  `uploaded_by_user_id` bigint unsigned NOT NULL,
  `disk` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'local',
  `path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `original_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mime_type` varchar(127) COLLATE utf8mb4_unicode_ci NOT NULL,
  `size` bigint unsigned NOT NULL,
  `is_visible_to_citizen` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `traffic_ticket_attachments_uploaded_by_user_id_foreign` (`uploaded_by_user_id`),
  KEY `ticket_attachment_visibility_idx` (`traffic_ticket_id`,`is_visible_to_citizen`),
  KEY `ticket_attachment_dispute_idx` (`traffic_ticket_dispute_id`),
  CONSTRAINT `traffic_ticket_attachments_traffic_ticket_dispute_id_foreign` FOREIGN KEY (`traffic_ticket_dispute_id`) REFERENCES `traffic_ticket_disputes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `traffic_ticket_attachments_traffic_ticket_id_foreign` FOREIGN KEY (`traffic_ticket_id`) REFERENCES `traffic_tickets` (`id`) ON DELETE CASCADE,
  CONSTRAINT `traffic_ticket_attachments_uploaded_by_user_id_foreign` FOREIGN KEY (`uploaded_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `traffic_ticket_attachments`
--

LOCK TABLES `traffic_ticket_attachments` WRITE;
/*!40000 ALTER TABLE `traffic_ticket_attachments` DISABLE KEYS */;
/*!40000 ALTER TABLE `traffic_ticket_attachments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `traffic_ticket_disputes`
--

DROP TABLE IF EXISTS `traffic_ticket_disputes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `traffic_ticket_disputes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `traffic_ticket_id` bigint unsigned NOT NULL,
  `submitted_by_user_id` bigint unsigned NOT NULL,
  `explanation` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'submitted',
  `decision_explanation` text COLLATE utf8mb4_unicode_ci,
  `reviewed_by_user_id` bigint unsigned DEFAULT NULL,
  `submitted_at` datetime NOT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `traffic_ticket_disputes_reviewed_by_user_id_foreign` (`reviewed_by_user_id`),
  KEY `ticket_dispute_ticket_status_idx` (`traffic_ticket_id`,`status`),
  KEY `ticket_dispute_citizen_submitted_idx` (`submitted_by_user_id`,`submitted_at`),
  CONSTRAINT `traffic_ticket_disputes_reviewed_by_user_id_foreign` FOREIGN KEY (`reviewed_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `traffic_ticket_disputes_submitted_by_user_id_foreign` FOREIGN KEY (`submitted_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `traffic_ticket_disputes_traffic_ticket_id_foreign` FOREIGN KEY (`traffic_ticket_id`) REFERENCES `traffic_tickets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `traffic_ticket_disputes`
--

LOCK TABLES `traffic_ticket_disputes` WRITE;
/*!40000 ALTER TABLE `traffic_ticket_disputes` DISABLE KEYS */;
/*!40000 ALTER TABLE `traffic_ticket_disputes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `traffic_ticket_status_histories`
--

DROP TABLE IF EXISTS `traffic_ticket_status_histories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `traffic_ticket_status_histories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `traffic_ticket_id` bigint unsigned NOT NULL,
  `previous_status` varchar(24) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `new_status` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL,
  `changed_by_user_id` bigint unsigned NOT NULL,
  `explanation` text COLLATE utf8mb4_unicode_ci,
  `changed_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `traffic_ticket_status_histories_changed_by_user_id_foreign` (`changed_by_user_id`),
  KEY `ticket_status_history_ticket_changed_idx` (`traffic_ticket_id`,`changed_at`),
  CONSTRAINT `traffic_ticket_status_histories_changed_by_user_id_foreign` FOREIGN KEY (`changed_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `traffic_ticket_status_histories_traffic_ticket_id_foreign` FOREIGN KEY (`traffic_ticket_id`) REFERENCES `traffic_tickets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `traffic_ticket_status_histories`
--

LOCK TABLES `traffic_ticket_status_histories` WRITE;
/*!40000 ALTER TABLE `traffic_ticket_status_histories` DISABLE KEYS */;
/*!40000 ALTER TABLE `traffic_ticket_status_histories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `traffic_tickets`
--

DROP TABLE IF EXISTS `traffic_tickets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `traffic_tickets` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `citizen_id` bigint unsigned NOT NULL,
  `issued_by_user_id` bigint unsigned NOT NULL,
  `assigned_to_user_id` bigint unsigned DEFAULT NULL,
  `municipality_id` bigint unsigned NOT NULL,
  `category` varchar(48) COLLATE utf8mb4_unicode_ci NOT NULL,
  `violation_title` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `violation_at` datetime NOT NULL,
  `location` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `vehicle_registration` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fine_amount` decimal(8,2) unsigned NOT NULL,
  `currency` char(3) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'EUR',
  `status` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'issued',
  `internal_note` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `traffic_tickets_reference_unique` (`reference`),
  KEY `traffic_tickets_issued_by_user_id_foreign` (`issued_by_user_id`),
  KEY `traffic_ticket_municipality_status_created_idx` (`municipality_id`,`status`,`created_at`),
  KEY `traffic_ticket_citizen_created_idx` (`citizen_id`,`created_at`),
  KEY `traffic_ticket_municipality_violation_idx` (`municipality_id`,`violation_at`),
  KEY `traffic_ticket_category_violation_idx` (`category`,`violation_at`),
  KEY `traffic_ticket_assignee_status_idx` (`assigned_to_user_id`,`status`),
  CONSTRAINT `traffic_tickets_assigned_to_user_id_foreign` FOREIGN KEY (`assigned_to_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `traffic_tickets_citizen_id_foreign` FOREIGN KEY (`citizen_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `traffic_tickets_issued_by_user_id_foreign` FOREIGN KEY (`issued_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `traffic_tickets_municipality_id_foreign` FOREIGN KEY (`municipality_id`) REFERENCES `municipalities` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `traffic_tickets`
--

LOCK TABLES `traffic_tickets` WRITE;
/*!40000 ALTER TABLE `traffic_tickets` DISABLE KEYS */;
/*!40000 ALTER TABLE `traffic_tickets` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `translation_glossary_terms`
--

DROP TABLE IF EXISTS `translation_glossary_terms`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `translation_glossary_terms` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `source_locale` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL,
  `target_locale` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL,
  `source_term` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `translated_term` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `translation_glossary_direction_term_unique` (`source_locale`,`target_locale`,`source_term`),
  KEY `translation_glossary_terms_created_by_foreign` (`created_by`),
  KEY `translation_glossary_locale_active_idx` (`source_locale`,`target_locale`,`is_active`),
  CONSTRAINT `translation_glossary_terms_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `translation_glossary_terms`
--

LOCK TABLES `translation_glossary_terms` WRITE;
/*!40000 ALTER TABLE `translation_glossary_terms` DISABLE KEYS */;
INSERT INTO `translation_glossary_terms` VALUES (1,'sq','sr','google','english',0,31,'2026-11-25 19:47:18','2026-11-25 20:21:14');
/*!40000 ALTER TABLE `translation_glossary_terms` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `user_achievements`
--

DROP TABLE IF EXISTS `user_achievements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `user_achievements` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `volunteer_achievement_id` bigint unsigned NOT NULL,
  `awarded_at` datetime NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_achievement_unique` (`user_id`,`volunteer_achievement_id`),
  KEY `user_achievements_volunteer_achievement_id_foreign` (`volunteer_achievement_id`),
  CONSTRAINT `user_achievements_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `user_achievements_volunteer_achievement_id_foreign` FOREIGN KEY (`volunteer_achievement_id`) REFERENCES `volunteer_achievements` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_achievements`
--

LOCK TABLES `user_achievements` WRITE;
/*!40000 ALTER TABLE `user_achievements` DISABLE KEYS */;
/*!40000 ALTER TABLE `user_achievements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `username` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `last_login_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `role` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'citizen',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `municipality_id` bigint unsigned DEFAULT NULL,
  `notification_preferences` json DEFAULT NULL,
  `preferred_locale` varchar(16) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_username_unique` (`username`),
  KEY `users_role_index` (`role`),
  KEY `users_municipality_id_foreign` (`municipality_id`),
  KEY `users_is_active_index` (`is_active`),
  CONSTRAINT `users_municipality_id_foreign` FOREIGN KEY (`municipality_id`) REFERENCES `municipalities` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=38 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (29,'prizren citizen',NULL,'prizrencitizen@gmail.com',NULL,'2026-12-02 21:23:24','$2y$12$AdV9QNh92fmmOUNeDsdX/.QYS0lekRtqu6A1OnNoFJNkeZ2Tn.nB.',NULL,'2026-11-23 21:04:40','2026-12-02 21:23:24','citizen',1,1920,NULL,'en'),(30,'Super Admin','superadmin','superadmin@kosova360.local',NULL,'2026-12-02 21:30:50','$2y$12$PV7Xqf/XyADqyg0WwgJZzuJNUK.Cl4A.fyvunYa09/tt9CY3OiZ4y',NULL,'2026-11-25 09:12:04','2026-12-02 21:30:50','super_admin',1,NULL,NULL,'en'),(31,'prizren-community-admin','prizren-community-admin','prizren-community-admin@gmail.com',NULL,'2026-12-02 21:28:50','$2y$12$AyL703CDdznO2742UvuJw.ZEoyx5Sxth2fPYmC8FUTzX1.yMbw4X6',NULL,'2026-11-25 09:19:38','2026-12-02 21:28:50','municipal_admin',1,1920,NULL,'en'),(32,'Fictional Translation E2E Citizen',NULL,'translation-e2e-55f1338c-6877-4bde-acf9-8d6473903369@example.test','2026-11-25 20:37:37',NULL,'$2y$12$n9kMIla3O2krl/WDbgpHIuQdEBDEINYABBgC6n94dz3/vSFl/g0Su','bkTlWKk1za','2026-11-25 20:37:38','2026-11-25 20:37:38','citizen',1,1919,NULL,'sq'),(33,'prizren-police-admin','prizren-police-admin','prizren-police-admin@gmail.com',NULL,'2026-12-02 21:26:51','$2y$12$uEjofuoBrYiKuQEdrduXV.C/pbYd77jP3qpIVlPN0Td/t5N5Jm50O',NULL,'2026-11-26 08:20:39','2026-12-02 21:27:43','police_admin',1,1920,NULL,'en'),(34,'Kosova360 Demo Citizen','kosova360-demo-citizen','citizen.demo@kosova360.test','2026-12-01 22:44:56','2026-12-01 22:46:26','$2y$12$wBdCXzJZSDIcTZL9wFbUnOJQvOV6gxA6PkkUPuzgUms7hf/EMFvq2',NULL,'2026-12-01 22:44:56','2026-12-01 22:46:26','citizen',1,1920,NULL,'en'),(35,'daris',NULL,'darishodza12@gmail.com',NULL,'2026-12-02 09:06:18','$2y$12$Kflm0pDS/LogcUeoGhe.RO/SLA3V58fh5MauH41pxQWIt1wzy82FS',NULL,'2026-12-02 08:28:38','2026-12-02 09:06:18','citizen',1,1919,NULL,'en'),(36,'prishtina-community-admin','prishtina-community-admin','prishtina-community-admin@gmail.com',NULL,NULL,'$2y$12$HsK21er/qZ.JOS5pGAWB2eeFvFfBrBd9HNQ0rd4Igwm.S9YCRcB2W',NULL,'2026-12-02 08:51:18','2026-12-02 08:51:18','municipal_admin',1,1919,NULL,'en'),(37,'prishtina-community-admin2','prishtina-community-admin2','prishtina-community-admin2@gmail.com',NULL,'2026-12-02 08:54:02','$2y$12$uWjXlCCjLLKSyv2d6QdSFu85UTvv7qbM1Z6iGQ6IP6wQaRmtx.Ss2',NULL,'2026-12-02 08:53:36','2026-12-02 08:54:26','municipal_admin',1,1919,NULL,'en');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `volunteer_achievements`
--

DROP TABLE IF EXISTS `volunteer_achievements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `volunteer_achievements` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `slug` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `icon` varchar(48) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'award',
  `required_minutes` smallint unsigned DEFAULT NULL,
  `category` varchar(48) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `volunteer_achievements_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `volunteer_achievements`
--

LOCK TABLES `volunteer_achievements` WRITE;
/*!40000 ALTER TABLE `volunteer_achievements` DISABLE KEYS */;
/*!40000 ALTER TABLE `volunteer_achievements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `volunteer_activities`
--

DROP TABLE IF EXISTS `volunteer_activities`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `volunteer_activities` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `organizer_user_id` bigint unsigned NOT NULL,
  `municipality_id` bigint unsigned DEFAULT NULL,
  `title` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(210) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `category` varchar(48) COLLATE utf8mb4_unicode_ci NOT NULL,
  `location` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `starts_at` datetime NOT NULL,
  `ends_at` datetime NOT NULL,
  `duration_minutes` smallint unsigned NOT NULL,
  `max_participants` smallint unsigned DEFAULT NULL,
  `required_skills` text COLLATE utf8mb4_unicode_ci,
  `participation_requirements` text COLLATE utf8mb4_unicode_ci,
  `safety_information` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `minimum_age` tinyint unsigned DEFAULT NULL,
  `adult_supervision_required` tinyint(1) NOT NULL DEFAULT '0',
  `registration_deadline` datetime DEFAULT NULL,
  `cover_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `approved_by_user_id` bigint unsigned DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `volunteer_reward_enabled` tinyint(1) NOT NULL DEFAULT '0',
  `volunteer_reward_points` smallint unsigned NOT NULL DEFAULT '0',
  `volunteer_reward_description` varchar(1000) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `volunteer_reward_conditions` varchar(1000) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `volunteer_activities_slug_unique` (`slug`),
  KEY `volunteer_activities_organizer_user_id_foreign` (`organizer_user_id`),
  KEY `volunteer_activities_municipality_id_foreign` (`municipality_id`),
  KEY `volunteer_activities_approved_by_user_id_foreign` (`approved_by_user_id`),
  KEY `volunteer_activities_listing_index` (`status`,`starts_at`,`municipality_id`),
  KEY `volunteer_activities_category_index` (`category`),
  KEY `volunteer_activities_starts_at_index` (`starts_at`),
  KEY `volunteer_activities_status_index` (`status`),
  CONSTRAINT `volunteer_activities_approved_by_user_id_foreign` FOREIGN KEY (`approved_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `volunteer_activities_municipality_id_foreign` FOREIGN KEY (`municipality_id`) REFERENCES `municipalities` (`id`) ON DELETE SET NULL,
  CONSTRAINT `volunteer_activities_organizer_user_id_foreign` FOREIGN KEY (`organizer_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `volunteer_activities`
--

LOCK TABLES `volunteer_activities` WRITE;
/*!40000 ALTER TABLE `volunteer_activities` DISABLE KEYS */;
INSERT INTO `volunteer_activities` VALUES (1,31,1920,'Fictional City Park litter-pick morning','demo-prizren-activity-01','A fictional volunteer opportunity for a supervised park litter-pick demonstration. Participants would use gloves and collection tools supplied for the event. This listing is sample content only; it is not an actual invitation or municipal event.','environment','Parku i Qytetit, Prizren','2026-12-15 09:00:00','2026-12-15 12:00:00',180,20,'No prior experience required.','Register in advance, wear closed-toe shoes and follow organizer instructions.','Fictional event safety plan: organizer briefing, gloves and drinking water; minors require adult supervision.',13,1,'2026-12-13 09:00:00','kosova360-demo/activity-cleanup.png','published',31,'2026-11-30 23:44:56','2026-12-01 22:44:56','2026-12-01 22:50:59',1,30,NULL,NULL),(2,31,1920,'Fictional native tree planting session','demo-prizren-activity-02','A fictional planting activity to demonstrate registration and organizer updates. The sample plan uses locally suitable native trees and supervised planting areas. This listing is sample content only; it is not an actual invitation or municipal event.','tree_planting','City Park western path, Prizren','2026-12-29 09:00:00','2026-12-29 12:00:00',180,16,'No prior experience required.','Register in advance, wear closed-toe shoes and follow organizer instructions.','Fictional event safety plan: organizer briefing, gloves and drinking water; minors require adult supervision.',13,1,'2026-12-27 09:00:00','kosova360-demo/activity-tree-planting.png','published',31,'2026-11-30 23:44:56','2026-12-01 22:44:56','2026-12-01 22:44:56',0,0,NULL,NULL);
/*!40000 ALTER TABLE `volunteer_activities` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `volunteer_activity_updates`
--

DROP TABLE IF EXISTS `volunteer_activity_updates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `volunteer_activity_updates` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `volunteer_activity_id` bigint unsigned NOT NULL,
  `author_user_id` bigint unsigned NOT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_public` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `volunteer_activity_updates_volunteer_activity_id_foreign` (`volunteer_activity_id`),
  KEY `volunteer_activity_updates_author_user_id_foreign` (`author_user_id`),
  KEY `volunteer_activity_updates_is_public_index` (`is_public`),
  CONSTRAINT `volunteer_activity_updates_author_user_id_foreign` FOREIGN KEY (`author_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `volunteer_activity_updates_volunteer_activity_id_foreign` FOREIGN KEY (`volunteer_activity_id`) REFERENCES `volunteer_activities` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `volunteer_activity_updates`
--

LOCK TABLES `volunteer_activity_updates` WRITE;
/*!40000 ALTER TABLE `volunteer_activity_updates` DISABLE KEYS */;
INSERT INTO `volunteer_activity_updates` VALUES (1,1,34,'Fictional organizer update: supplies and safety briefing will be provided.',1,'2026-12-01 22:44:56','2026-12-01 22:44:56'),(2,2,34,'Fictional organizer update: planting areas and supervision plan are included in the sample listing.',1,'2026-12-01 22:44:56','2026-12-01 22:44:56');
/*!40000 ALTER TABLE `volunteer_activity_updates` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `volunteer_certificates`
--

DROP TABLE IF EXISTS `volunteer_certificates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `volunteer_certificates` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `volunteer_activity_id` bigint unsigned DEFAULT NULL,
  `volunteer_achievement_id` bigint unsigned DEFAULT NULL,
  `reference` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `verified_minutes` smallint unsigned DEFAULT NULL,
  `issued_at` datetime NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `volunteer_certificates_reference_unique` (`reference`),
  UNIQUE KEY `activity_certificate_unique` (`user_id`,`volunteer_activity_id`),
  UNIQUE KEY `achievement_certificate_unique` (`user_id`,`volunteer_achievement_id`),
  KEY `volunteer_certificates_volunteer_activity_id_foreign` (`volunteer_activity_id`),
  KEY `volunteer_certificates_volunteer_achievement_id_foreign` (`volunteer_achievement_id`),
  CONSTRAINT `volunteer_certificates_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `volunteer_certificates_volunteer_achievement_id_foreign` FOREIGN KEY (`volunteer_achievement_id`) REFERENCES `volunteer_achievements` (`id`) ON DELETE SET NULL,
  CONSTRAINT `volunteer_certificates_volunteer_activity_id_foreign` FOREIGN KEY (`volunteer_activity_id`) REFERENCES `volunteer_activities` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `volunteer_certificates`
--

LOCK TABLES `volunteer_certificates` WRITE;
/*!40000 ALTER TABLE `volunteer_certificates` DISABLE KEYS */;
/*!40000 ALTER TABLE `volunteer_certificates` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `volunteer_profiles`
--

DROP TABLE IF EXISTS `volunteer_profiles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `volunteer_profiles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `municipality_id` bigint unsigned DEFAULT NULL,
  `photo_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `biography` text COLLATE utf8mb4_unicode_ci,
  `interests` json DEFAULT NULL,
  `is_public` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `volunteer_profiles_user_id_unique` (`user_id`),
  KEY `volunteer_profiles_municipality_id_foreign` (`municipality_id`),
  KEY `volunteer_profiles_is_public_index` (`is_public`),
  CONSTRAINT `volunteer_profiles_municipality_id_foreign` FOREIGN KEY (`municipality_id`) REFERENCES `municipalities` (`id`) ON DELETE SET NULL,
  CONSTRAINT `volunteer_profiles_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `volunteer_profiles`
--

LOCK TABLES `volunteer_profiles` WRITE;
/*!40000 ALTER TABLE `volunteer_profiles` DISABLE KEYS */;
/*!40000 ALTER TABLE `volunteer_profiles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `volunteer_registrations`
--

DROP TABLE IF EXISTS `volunteer_registrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `volunteer_registrations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `volunteer_activity_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'registered',
  `registered_at` datetime NOT NULL,
  `cancelled_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `volunteer_registration_unique` (`volunteer_activity_id`,`user_id`),
  KEY `volunteer_registrations_user_id_foreign` (`user_id`),
  KEY `volunteer_registration_capacity_index` (`volunteer_activity_id`,`status`),
  KEY `volunteer_registrations_status_index` (`status`),
  CONSTRAINT `volunteer_registrations_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `volunteer_registrations_volunteer_activity_id_foreign` FOREIGN KEY (`volunteer_activity_id`) REFERENCES `volunteer_activities` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `volunteer_registrations`
--

LOCK TABLES `volunteer_registrations` WRITE;
/*!40000 ALTER TABLE `volunteer_registrations` DISABLE KEYS */;
INSERT INTO `volunteer_registrations` VALUES (1,1,34,'registered','2026-12-01 18:44:56',NULL,'2026-12-01 22:44:56','2026-12-01 22:44:56'),(2,2,34,'cancelled','2026-12-01 18:44:56','2026-12-01 23:46:57','2026-12-01 22:44:56','2026-12-01 22:46:57');
/*!40000 ALTER TABLE `volunteer_registrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'police_connect'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-08 10:58:33
