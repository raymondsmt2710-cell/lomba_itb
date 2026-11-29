-- ============================================================
-- FlameGuard: Community-Based Forest Fire Reporting Platform
-- Database Schema — MySQL 5.7+ / MariaDB 10.3+
-- ============================================================

CREATE DATABASE IF NOT EXISTS flameguard
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE flameguard;

-- -------------------------------------------------
-- 1. Coordinators (login accounts)
-- -------------------------------------------------
CREATE TABLE IF NOT EXISTS coordinators (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username    VARCHAR(50)  NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,          -- bcrypt hash
    full_name   VARCHAR(100) NOT NULL,
    email       VARCHAR(150) DEFAULT NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -------------------------------------------------
-- 2. Community Posts (equipment stations)
-- -------------------------------------------------
CREATE TABLE IF NOT EXISTS community_posts (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL,
    latitude    DECIMAL(10,7) NOT NULL,
    longitude   DECIMAL(10,7) NOT NULL,
    address     VARCHAR(255) DEFAULT NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -------------------------------------------------
-- 3. Equipment stock at each post
-- -------------------------------------------------
CREATE TABLE IF NOT EXISTS equipment (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    post_id         INT UNSIGNED NOT NULL,
    item_name       VARCHAR(100) NOT NULL,
    quantity        INT UNSIGNED NOT NULL DEFAULT 0,
    FOREIGN KEY (post_id) REFERENCES community_posts(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- -------------------------------------------------
-- 4. Fire reports submitted by residents
-- -------------------------------------------------
CREATE TABLE IF NOT EXISTS fire_reports (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reporter_name   VARCHAR(100) NOT NULL,
    reporter_phone  VARCHAR(20)  DEFAULT NULL,
    latitude        DECIMAL(10,7) NOT NULL,
    longitude       DECIMAL(10,7) NOT NULL,
    severity        ENUM('low','medium','high','critical') NOT NULL DEFAULT 'medium',
    description     TEXT         DEFAULT NULL,
    photo_path      VARCHAR(255) DEFAULT NULL,
    status          ENUM('pending','verified','handled','resolved','false') NOT NULL DEFAULT 'pending',
    nearest_post_id INT UNSIGNED DEFAULT NULL,
    distance_km     DECIMAL(8,3) DEFAULT NULL,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (nearest_post_id) REFERENCES community_posts(id)
        ON DELETE SET NULL
) ENGINE=InnoDB;

-- -------------------------------------------------
-- 5. Dispatched equipment log
-- -------------------------------------------------
CREATE TABLE IF NOT EXISTS dispatched_equipment (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    report_id       INT UNSIGNED NOT NULL,
    post_id         INT UNSIGNED NOT NULL,
    equipment_id    INT UNSIGNED NOT NULL,
    quantity_sent   INT UNSIGNED NOT NULL,
    dispatched_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    dispatched_by   INT UNSIGNED DEFAULT NULL,
    FOREIGN KEY (report_id)    REFERENCES fire_reports(id)    ON DELETE CASCADE,
    FOREIGN KEY (post_id)      REFERENCES community_posts(id) ON DELETE CASCADE,
    FOREIGN KEY (equipment_id) REFERENCES equipment(id)       ON DELETE CASCADE,
    FOREIGN KEY (dispatched_by) REFERENCES coordinators(id)   ON DELETE SET NULL
) ENGINE=InnoDB;
