-- Database schema for groupereussitesarl
-- Run this on your MySQL server to create the database and tables.

CREATE DATABASE IF NOT EXISTS `groupereussitesarl` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `groupereussitesarl`;

-- Table: contact_messages
CREATE TABLE IF NOT EXISTS `contact_messages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nom` VARCHAR(191) NOT NULL,
  `tel` VARCHAR(60) DEFAULT NULL,
  `email` VARCHAR(191) DEFAULT NULL,
  `message` TEXT,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table: questionnaire_submissions
CREATE TABLE IF NOT EXISTS `questionnaire_submissions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `client_name` VARCHAR(191) NOT NULL,
  `client_email` VARCHAR(191) DEFAULT NULL,
  `client_phone` VARCHAR(60) DEFAULT NULL,
  `payload` LONGTEXT, -- JSON of the submitted form
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
-- Init database and contact table for Groupe Reussite SARL
CREATE DATABASE IF NOT EXISTS groupereussitesarl
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE groupereussitesarl;

CREATE TABLE IF NOT EXISTS contact (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(255) NOT NULL,
  prenom VARCHAR(255) DEFAULT '',
  email VARCHAR(255) NOT NULL,
  tel VARCHAR(50) DEFAULT NULL,
  message TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
