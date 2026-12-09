-- MySQL dump 10.13  Distrib 8.0.46, for Linux (x86_64)
--
-- Host: localhost    Database: bisoft_cms
-- ------------------------------------------------------
-- Server version	8.0.46-0ubuntu0.24.04.6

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
-- Table structure for table `faqs`
--

DROP TABLE IF EXISTS `faqs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `faqs` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `question` varchar(300) COLLATE utf8mb4_unicode_ci NOT NULL,
  `answer` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `sort_order` int NOT NULL DEFAULT '0',
  `status` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `faqs`
--

LOCK TABLES `faqs` WRITE;
/*!40000 ALTER TABLE `faqs` DISABLE KEYS */;
INSERT INTO `faqs` VALUES (1,'How long does a typical project take?','A company website usually takes 2–4 weeks. Management systems and analytics projects are delivered in phases, with the first working module typically live within 6–8 weeks.',1,1,'2026-11-04 06:55:51'),(2,'Do you work with clients outside Kenya?','Yes. With teams in Kenya and Virginia, we work with clients across Africa, the US and Europe, collaborating remotely with weekly demos.',2,1,'2026-11-04 06:55:51'),(3,'Who owns the source code?','You do. On final payment, full ownership of the source code and documentation is transferred to you.',3,1,'2026-11-04 06:55:51'),(4,'Do you offer support after launch?','Every project includes a free support window, after which you can choose a monthly maintenance plan with guaranteed response times.',4,1,'2026-11-04 06:55:51'),(5,'Can you integrate M-Pesa and other payments?','Absolutely — we regularly integrate M-Pesa (Daraja), card payments, bank APIs, SMS gateways and accounting tools.',5,1,'2026-11-04 06:55:51');
/*!40000 ALTER TABLE `faqs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `messages`
--

DROP TABLE IF EXISTS `messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `messages` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `service` varchar(160) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `budget` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `is_read` (`is_read`,`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `messages`
--

LOCK TABLES `messages` WRITE;
/*!40000 ALTER TABLE `messages` DISABLE KEYS */;
INSERT INTO `messages` VALUES (1,'Alice Quinn','alice.seoexpert02@gmail.com','','Custom Software Development','KSh 1M+','Hi http://bisofts.com,\r\n\r\nDo you want to improve your website’s ranking on Google’s 1st page?\r\n\r\nWe specialize in SEO services that help bring more traffic and customers to your website. \r\n\r\nI can send you details of our SEO strategies and pricing.\r\n\r\nMay I send you our SEO packages and cost?\r\n\r\nThank you,\r\nAlice','122.161.69.66',0,'2026-12-04 14:16:41');
/*!40000 ALTER TABLE `messages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pages`
--

DROP TABLE IF EXISTS `pages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pages` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(220) COLLATE utf8mb4_unicode_ci NOT NULL,
  `body` mediumtext COLLATE utf8mb4_unicode_ci,
  `meta_description` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `show_in_footer` tinyint(1) NOT NULL DEFAULT '1',
  `status` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pages`
--

LOCK TABLES `pages` WRITE;
/*!40000 ALTER TABLE `pages` DISABLE KEYS */;
INSERT INTO `pages` VALUES (1,'Privacy Policy','privacy-policy','<p>We collect only the information you submit through our forms and use it solely to respond to your enquiry. We never sell your data. Contact us to access or delete any information we hold about you.</p>','How Bisoft Systems handles your data.',1,1,'2026-11-04 06:55:51',NULL),(2,'Terms of Service','terms','<p>By using this website you agree to these terms. Project-specific terms are set out in each signed proposal.</p>','Terms of using the Bisoft Systems website.',1,1,'2026-11-04 06:55:51',NULL);
/*!40000 ALTER TABLE `pages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `posts`
--

DROP TABLE IF EXISTS `posts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `posts` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(220) COLLATE utf8mb4_unicode_ci NOT NULL,
  `category` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `excerpt` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `body` mediumtext COLLATE utf8mb4_unicode_ci,
  `image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `author` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '1',
  `published_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `status` (`status`,`published_at`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `posts`
--

LOCK TABLES `posts` WRITE;
/*!40000 ALTER TABLE `posts` DISABLE KEYS */;
INSERT INTO `posts` VALUES (1,'Why your business needs a single source of truth','single-source-of-truth','Data','Scattered spreadsheets cost more than you think. Here is how a unified data layer pays for itself.','<p>Most organisations we meet run on a patchwork of spreadsheets, legacy apps and WhatsApp groups. Each tool works on its own, but together they create conflicting numbers and slow decisions.</p><h3>The fix</h3><p>A single source of truth — one governed data store that every report and dashboard reads from. It starts small: pick the three metrics leadership argues about most, and model them properly.</p>',NULL,'Bisoft Team',1,'2026-11-01 06:55:51','2026-11-04 06:55:51',NULL),(2,'Choosing between custom software and off-the-shelf','custom-vs-off-the-shelf','Engineering','A practical framework to decide when to build, when to buy, and when to do both.','<p>Off-the-shelf software is fast to start but forces your process to fit its assumptions. Custom software fits like a glove but needs investment. The right answer depends on how differentiating the process is.</p>',NULL,'Bisoft Team',1,'2026-10-23 06:55:51','2026-11-04 06:55:51',NULL),(3,'5 security basics every SME should have in place','security-basics-for-smes','Security','Backups, MFA, patching, least privilege and training — the five controls that stop most attacks.','<p>You do not need an enterprise budget to be secure. Five fundamentals stop the vast majority of attacks we see in the field.</p>',NULL,'Bisoft Team',1,'2026-10-10 06:55:51','2026-11-04 06:55:51',NULL);
/*!40000 ALTER TABLE `posts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pricing`
--

DROP TABLE IF EXISTS `pricing`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pricing` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `price` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `period` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `features` text COLLATE utf8mb4_unicode_ci,
  `cta_label` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT 'Start a project',
  `is_popular` tinyint(1) NOT NULL DEFAULT '0',
  `sort_order` int NOT NULL DEFAULT '0',
  `status` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pricing`
--

LOCK TABLES `pricing` WRITE;
/*!40000 ALTER TABLE `pricing` DISABLE KEYS */;
INSERT INTO `pricing` VALUES (1,'Website','KSh 15,000','starting from','Modern, responsive company websites with a CMS you control.','Responsive design\nSEO optimisation\nContent management system\nCustom features\n3 months free support','Start a website',0,1,1,'2026-11-04 06:55:51'),(2,'Systems','KSh 20,000','per module','ERP, CRM and management systems built module by module.','School management\nHospital management\nProperty management\nCustom ERP & CRM\nTraining & onboarding','Plan my system',1,2,1,'2026-11-04 06:55:51'),(3,'Data & AI','KSh 30,000','starting from','Analytics pipelines, dashboards and predictive models.','Data cleaning & preparation\nCustom dashboards\nPredictive analytics\nAutomated reports\nQuarterly insights review','Analyse my data',0,3,1,'2026-11-04 06:55:51');
/*!40000 ALTER TABLE `pricing` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `projects`
--

DROP TABLE IF EXISTS `projects`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `projects` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `client` varchar(160) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `category` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `excerpt` varchar(400) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `body` mediumtext COLLATE utf8mb4_unicode_ci,
  `tech_stack` varchar(400) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_featured` tinyint(1) NOT NULL DEFAULT '0',
  `sort_order` int NOT NULL DEFAULT '0',
  `status` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `projects`
--

LOCK TABLES `projects` WRITE;
/*!40000 ALTER TABLE `projects` DISABLE KEYS */;
INSERT INTO `projects` VALUES (1,'EduCore School ERP','educore-school-erp','Private school network','ERP','A multi-campus school management platform handling admissions, fees, exams and parent communication.','<p>EduCore replaced five disconnected tools with one platform. Fee collection is reconciled automatically with M-Pesa, and parents receive results by SMS the moment they are approved.</p>','PHP,MySQL,M-Pesa API,SMS Gateway',NULL,NULL,1,1,1,'2026-11-04 06:55:51',NULL),(2,'MediTrack Hospital System','meditrack-hospital-system','HealthPlus','Healthcare','Patient records, pharmacy, lab and billing unified for a busy outpatient hospital.','<p>MediTrack cut patient waiting time by streamlining triage, lab requests and billing into a single flow with role-based access.</p>','Laravel,Vue,MySQL,Docker',NULL,NULL,1,2,1,'2026-11-04 06:55:51',NULL),(3,'RetailPulse Analytics','retailpulse-analytics','Regional retailer','Data Analytics','Sales forecasting and live dashboards across 14 branches.','<p>We built a nightly data pipeline and a forecasting model that predicts stock demand per branch, reducing stock-outs significantly.</p>','Python,Pandas,Power BI,PostgreSQL',NULL,NULL,1,3,1,'2026-11-04 06:55:51',NULL),(4,'Nyumba Property Manager','nyumba-property-manager','RealEstatePro','SaaS','Tenant, lease and rent management with automated reminders and owner statements.','<p>Landlords see occupancy, arrears and maintenance tickets in real time while tenants pay via M-Pesa and get instant receipts.</p>','PHP,MySQL,Flutter,M-Pesa API',NULL,NULL,0,4,1,'2026-11-04 06:55:51',NULL);
/*!40000 ALTER TABLE `projects` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `services`
--

DROP TABLE IF EXISTS `services`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `services` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `icon` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'ri-code-s-slash-line',
  `excerpt` varchar(400) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `body` mediumtext COLLATE utf8mb4_unicode_ci,
  `features` text COLLATE utf8mb4_unicode_ci,
  `image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_featured` tinyint(1) NOT NULL DEFAULT '0',
  `sort_order` int NOT NULL DEFAULT '0',
  `status` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `services`
--

LOCK TABLES `services` WRITE;
/*!40000 ALTER TABLE `services` DISABLE KEYS */;
INSERT INTO `services` VALUES (1,'Custom Software Development','custom-software-development','ri-code-box-line','Bespoke web, desktop and cloud software engineered around the way your business actually works.','<p>We design and build bespoke software that removes friction from your operations. From discovery workshops to production deployment, our engineers own the full lifecycle — architecture, UX, code, testing and support.</p><h3>How we work</h3><p>Short iterations, weekly demos and a staging environment you can click through from week one. You always know where your project stands.</p>','Requirements & solution architecture\nAPI-first, scalable back-ends\nAutomated testing & CI/CD\nOngoing maintenance & SLAs',NULL,1,1,1,'2026-11-04 06:55:51',NULL),(2,'Data Analytics & BI','data-analytics','ri-bar-chart-box-line','Turn scattered spreadsheets and databases into live dashboards, forecasts and decisions.','<p>We build data pipelines that clean, unify and model your data, then surface it through dashboards your team will actually use. Need to look ahead? Our predictive models forecast demand, churn and cash flow.</p>','Data cleaning & warehousing\nInteractive dashboards (Power BI, custom)\nPredictive & statistical modelling\nAutomated reporting',NULL,1,2,1,'2026-11-04 06:55:51',NULL),(3,'ERP, CRM & Management Systems','erp-crm-systems','ri-stack-line','Modular platforms for schools, hospitals, property managers and enterprises.','<p>Our modular management platforms digitise the core of your organisation: finance, inventory, HR, students, patients, tenants and customers — all in one secure system.</p>','School management systems\nHospital management systems\nProperty management systems\nCustom ERP & CRM modules',NULL,1,3,1,'2026-11-04 06:55:51',NULL),(4,'Web & Mobile Apps','web-mobile-apps','ri-smartphone-line','Fast, beautiful websites and cross-platform apps that convert visitors into customers.','<p>From company portfolios to complex SaaS products and Android/iOS apps, we ship polished digital products with SEO, performance and accessibility built in.</p>','Responsive websites with CMS\nAndroid & iOS apps (Flutter)\nE-commerce & payments (M-Pesa, Stripe)\nSEO & performance tuning',NULL,1,4,1,'2026-11-04 06:55:51',NULL),(5,'Cyber Security','cyber-security','ri-shield-keyhole-line','Audits, hardening and monitoring that keep your systems and data out of the headlines.','<p>We assess, harden and monitor your infrastructure — from firewalls and access control to secure coding reviews and staff awareness training.</p>','Vulnerability assessments\nFirewall & endpoint hardening\nBackup & disaster recovery\nSecurity awareness training',NULL,0,5,1,'2026-11-04 06:55:51',NULL),(6,'Networking, CCTV & IT Support','networking-cctv-support','ri-router-line','Structured cabling, Wi-Fi, CCTV and responsive support for offices of every size.','<p>Our technicians design and install reliable networks and surveillance systems, then keep them running with proactive support.</p>','Structured cabling & Wi-Fi\nCCTV design & installation\nServer & cloud setup\n24/7 remote support',NULL,0,6,1,'2026-11-04 06:55:51',NULL);
/*!40000 ALTER TABLE `services` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `settings`
--

DROP TABLE IF EXISTS `settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `settings` (
  `key` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `settings`
--

LOCK TABLES `settings` WRITE;
/*!40000 ALTER TABLE `settings` DISABLE KEYS */;
INSERT INTO `settings` VALUES ('about_body','<p>Bisoft Systems Limited is a premier ICT company with a presence in Kenya and Virginia. Our mission is to deliver stable, easy-to-use and affordable custom software tailored to the unique needs of each client.</p><p>We combine product engineering, data science and hands-on infrastructure work, so the same team that designs your platform can also wire your office, secure your network and turn your raw data into decisions.</p>'),('about_title','A decade of shipping systems that just work.'),('address','Thika Road, Ruiru, Kenya'),('cta_body','Tell us what you are building. We reply within 24 hours with a plan, a timeline and a transparent quote.'),('cta_title','Have a system in mind? Let\'s compile it.'),('email','bisoftsystemsltd@gmail.com'),('footer_about','Custom software, data analytics and secure infrastructure — engineered in Kenya, deployed anywhere.'),('hero_eyebrow','Software · Data · Infrastructure'),('hero_rotating','ERP platforms,Data pipelines,Web applications,Mobile apps,BI dashboards,Secure networks'),('hero_subtitle','Bisoft Systems designs, builds and runs custom software, analytics and infrastructure for ambitious organisations — from Ruiru to Virginia.'),('hero_title','We engineer software that thinks in data.'),('hours','Mon – Sat · 08:00 – 18:00 EAT'),('map_embed','https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3989.011948250082!2d36.92428857874625!3d-1.1519566324718002!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x182f39bf82d514ab%3A0x8b5a33291288285c!2sruiru%20town!5e0!3m2!1sen!2ske!4v1722896087126!5m2!1sen!2ske'),('meta_description','Bisoft Systems Limited builds custom software, ERP/CRM platforms, data analytics pipelines and secure infrastructure for businesses in Kenya and the US.'),('mission','Deliver stable, easy-to-use and affordable software that gives every client an unfair advantage.'),('notify_email','bisoftsystemsltd@gmail.com'),('offices','Ruiru, KE · Virginia, US'),('phone','+254 721 553 135'),('site_name','Bisoft Systems'),('site_tagline','Software engineering & data intelligence'),('social_facebook','#'),('social_github','#'),('social_instagram','#'),('social_linkedin','#'),('social_twitter','#'),('tech_stack','PHP,Laravel,Python,Pandas,Power BI,MySQL,PostgreSQL,React,Vue,Flutter,Node.js,Docker,AWS,Linux,TensorFlow,Tableau'),('vision','To be East Africa\'s most trusted engineering partner for data-driven organisations.'),('whatsapp','254721553135');
/*!40000 ALTER TABLE `settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stats`
--

DROP TABLE IF EXISTS `stats`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `stats` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `label` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` int NOT NULL DEFAULT '0',
  `suffix` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sort_order` int NOT NULL DEFAULT '0',
  `status` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stats`
--

LOCK TABLES `stats` WRITE;
/*!40000 ALTER TABLE `stats` DISABLE KEYS */;
INSERT INTO `stats` VALUES (1,'Projects shipped',150,'+',1,1,'2026-11-04 06:55:51'),(2,'Happy clients',100,'+',2,1,'2026-11-04 06:55:51'),(3,'Years of engineering',10,'',3,1,'2026-11-04 06:55:51'),(4,'Uptime on managed systems',99,'%',4,1,'2026-11-04 06:55:51');
/*!40000 ALTER TABLE `stats` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `subscribers`
--

DROP TABLE IF EXISTS `subscribers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `subscribers` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `email` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `subscribers`
--

LOCK TABLES `subscribers` WRITE;
/*!40000 ALTER TABLE `subscribers` DISABLE KEYS */;
INSERT INTO `subscribers` VALUES (1,'faz.uvo.yig.i.di64@gmail.com','2026-12-03 15:07:32'),(2,'iqel.iboyuh.3.8@gmail.com','2026-12-08 03:59:09');
/*!40000 ALTER TABLE `subscribers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `team`
--

DROP TABLE IF EXISTS `team`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `team` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bio` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `photo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `linkedin` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `twitter` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `github` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sort_order` int NOT NULL DEFAULT '0',
  `status` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `team`
--

LOCK TABLES `team` WRITE;
/*!40000 ALTER TABLE `team` DISABLE KEYS */;
INSERT INTO `team` VALUES (1,'Douglas Mungai','CEO & Director','Leads strategy and client partnerships with a decade of experience delivering enterprise systems.',NULL,NULL,NULL,NULL,1,1,'2026-11-04 06:55:51'),(2,'Sylvia Akinyi','HR Manager','Builds the culture and the team behind every Bisoft project.',NULL,NULL,NULL,NULL,2,1,'2026-11-04 06:55:51'),(3,'Alphaxard Mwangi','Software Engineer','Full-stack engineer focused on scalable back-ends and clean, tested code.',NULL,NULL,NULL,NULL,3,1,'2026-11-04 06:55:51');
/*!40000 ALTER TABLE `team` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `testimonials`
--

DROP TABLE IF EXISTS `testimonials`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `testimonials` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `company` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `quote` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `photo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `rating` tinyint NOT NULL DEFAULT '5',
  `sort_order` int NOT NULL DEFAULT '0',
  `status` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `testimonials`
--

LOCK TABLES `testimonials` WRITE;
/*!40000 ALTER TABLE `testimonials` DISABLE KEYS */;
INSERT INTO `testimonials` VALUES (1,'Jane Muriuki','CEO','TechCorp','Bisoft Systems transformed our website into a sleek, user-friendly platform. Their team is highly professional and delivered exactly what we needed.',NULL,5,1,1,'2026-11-04 06:55:51'),(2,'John Mormont','Manager','HealthPlus','The custom ERP solution provided by Bisoft Systems has greatly improved our hospital\'s operational efficiency. Highly recommend their services!',NULL,5,2,1,'2026-11-04 06:55:51'),(3,'Michael Brown','Owner','RealEstatePro','Their property management system has streamlined our processes and enhanced our productivity. Excellent service and support.',NULL,5,3,1,'2026-11-04 06:55:51'),(4,'Emily Johnson','Director','EduTech','Bisoft\'s data analytics service has given us invaluable insight into our operations. Knowledgeable, responsive and reliable.',NULL,5,4,1,'2026-11-04 06:55:51');
/*!40000 ALTER TABLE `testimonials` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('admin','editor') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'admin',
  `last_login` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Bisoft','bisoftsystems@gmail.com','$2y$10$1XWe0wpUA7M9dr2ZsEveu.c5uI9ePyh1L8c0LvOFbXUdm6j/c3O9y','admin','2026-11-04 07:18:36','2026-11-04 06:55:51');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-09  8:59:13
