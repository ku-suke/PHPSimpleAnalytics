-- 2026 PHP Analytics CGI Database Schema

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";

--
-- Table structure for table `raw_events`
-- Short-term storage for incoming hits. Cleaned up after aggregation.
--

CREATE TABLE IF NOT EXISTS `raw_events` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `site_id` varchar(32) NOT NULL DEFAULT 'default',
  `session_id` varchar(64) NOT NULL COMMENT 'Calculated hash or cookie value',
  `timestamp` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `url` text NOT NULL,
  `referrer` text,
  `page_title` text,
  `event_name` varchar(64) NOT NULL DEFAULT 'pageview',
  `event_value` decimal(10,2) DEFAULT NULL COMMENT 'Optional numeric value for events',
  `user_agent` text,
  `ip_partial` varchar(45) NOT NULL COMMENT 'Anonymized IP',
  `screen_width` int(11) DEFAULT NULL,
  `language` varchar(10) DEFAULT NULL,
  `meta_json` text COMMENT 'JSON stored extra params',
  `source` varchar(100) DEFAULT NULL,
  `medium` varchar(50) DEFAULT NULL,
  `campaign` varchar(100) DEFAULT NULL,
  `event_category` varchar(64) DEFAULT NULL,
  `event_label` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_timestamp` (`timestamp`),
  KEY `idx_site_time` (`site_id`, `timestamp`),
  KEY `idx_session` (`session_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Table structure for table `daily_stats`
-- Daily summary of PVs, UVs, Sessions
--

CREATE TABLE IF NOT EXISTS `daily_stats` (
  `date` date NOT NULL,
  `site_id` varchar(32) NOT NULL DEFAULT 'default',
  `pageviews` int(11) UNSIGNED NOT NULL DEFAULT '0',
  `unique_visitors` int(11) UNSIGNED NOT NULL DEFAULT '0',
  `sessions` int(11) UNSIGNED NOT NULL DEFAULT '0',
  PRIMARY KEY (`date`, `site_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Table structure for table `daily_pages`
-- Daily summary by Page URL
--

CREATE TABLE IF NOT EXISTS `daily_pages` (
  `date` date NOT NULL,
  `site_id` varchar(32) NOT NULL DEFAULT 'default',
  `url_hash` char(32) NOT NULL COMMENT 'MD5 hash of URL for indexing',
  `url` text NOT NULL,
  `page_title` text,
  `pageviews` int(11) UNSIGNED NOT NULL DEFAULT '0',
  `unique_visitors` int(11) UNSIGNED NOT NULL DEFAULT '0',
  PRIMARY KEY (`date`, `site_id`, `url_hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Table structure for table `daily_referrers`
-- Daily summary by Source/Medium per Target Page
--

DROP TABLE IF EXISTS `daily_referrers`;
CREATE TABLE `daily_referrers` (
  `date` date NOT NULL,
  `site_id` varchar(32) NOT NULL DEFAULT 'default',
  `target_url_hash` char(32) NOT NULL,
  `source` varchar(100) NOT NULL DEFAULT 'direct',
  `medium` varchar(50) NOT NULL DEFAULT 'none',
  `campaign` varchar(100) DEFAULT NULL,
  `pageviews` int(11) UNSIGNED NOT NULL DEFAULT '0',
  PRIMARY KEY (`date`, `site_id`, `target_url_hash`, `source`, `medium`, `campaign`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Table structure for table `daily_events`
-- Daily summary for Custom Events
--

CREATE TABLE IF NOT EXISTS `daily_events` (
  `date` date NOT NULL,
  `site_id` varchar(32) NOT NULL DEFAULT 'default',
  `target_url_hash` char(32) NOT NULL DEFAULT '',
  `event_name` varchar(64) NOT NULL,
  `event_category` varchar(64) DEFAULT NULL,
  `event_label` varchar(100) DEFAULT NULL,
  `total_count` int(11) UNSIGNED NOT NULL DEFAULT '0',
  `total_value` decimal(15,2) DEFAULT '0.00',
  PRIMARY KEY (`date`, `site_id`, `target_url_hash`, `event_name`, `event_category`, `event_label`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
