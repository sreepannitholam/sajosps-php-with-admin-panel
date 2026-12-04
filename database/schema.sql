-- ---------------------------------------------------------------------------
-- SAJOSPS – database schema (MySQL 5.7+ / MariaDB 10.3+)
--
-- Create the database first (adjust the name to match includes/config.php):
--   CREATE DATABASE sajosps CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
--   USE sajosps;
-- then import this file, followed by seed.sql.
-- ---------------------------------------------------------------------------

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS articles;
DROP TABLE IF EXISTS journals;
DROP TABLE IF EXISTS submissions;
DROP TABLE IF EXISTS login_attempts;
DROP TABLE IF EXISTS admins;

SET FOREIGN_KEY_CHECKS = 1;

-- One row per journal issue (e.g. "Vol. XXVI No. 2 – Jan - June 2026").
CREATE TABLE journals (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title            VARCHAR(255) NOT NULL,
    slug             VARCHAR(64)  NOT NULL COMMENT 'Issue code used in URLs, e.g. jan-2026 / dec-2025',
    volume           VARCHAR(20)  NOT NULL COMMENT 'Roman numeral, e.g. XXVI',
    issue_number     TINYINT UNSIGNED NOT NULL DEFAULT 1,
    issue_period     VARCHAR(40)  NOT NULL COMMENT 'Display label, e.g. "Jan - June 2026"',
    period_half      ENUM('jan-jun','jul-dec') NOT NULL,
    period_year      SMALLINT UNSIGNED NOT NULL,
    publication_date DATE NULL,
    summary          TEXT NULL,
    file_path        VARCHAR(255) NULL COMMENT 'Local PDF, relative to the app root',
    external_url     VARCHAR(500) NULL COMMENT 'Optional external link to the full issue',
    cover_image      VARCHAR(255) NULL COMMENT 'Relative to the app root',
    status           ENUM('published','unpublished') NOT NULL DEFAULT 'unpublished',
    created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_journals_slug (slug),
    UNIQUE KEY uq_journals_period (period_year, period_half),
    KEY idx_journals_status_date (status, publication_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Papers / articles listed in an issue's table of contents.
CREATE TABLE articles (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    journal_id  INT UNSIGNED NOT NULL,
    title       VARCHAR(500) NOT NULL,
    authors     TEXT NULL COMMENT 'One author/affiliation per line',
    abstract    MEDIUMTEXT NULL,
    pages       VARCHAR(30) NULL,
    sort_order  SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_articles_journal (journal_id, sort_order),
    CONSTRAINT fk_articles_journal FOREIGN KEY (journal_id)
        REFERENCES journals (id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Admin accounts. Passwords are stored ONLY as password_hash() output.
CREATE TABLE admins (
    id                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    username             VARCHAR(50)  NOT NULL,
    email                VARCHAR(190) NOT NULL,
    password_hash        VARCHAR(255) NOT NULL,
    must_change_password TINYINT(1)   NOT NULL DEFAULT 0,
    last_login_at        DATETIME NULL,
    created_at           TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at           TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_admins_username (username),
    UNIQUE KEY uq_admins_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Failed login tracking for brute-force throttling.
CREATE TABLE login_attempts (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    ip_address   VARCHAR(45)  NOT NULL,
    identifier   VARCHAR(190) NOT NULL,
    attempted_at DATETIME     NOT NULL,
    PRIMARY KEY (id),
    KEY idx_login_attempts_lookup (ip_address, attempted_at),
    KEY idx_login_attempts_ident (identifier, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Messages from the public contact form, order-form requests and newsletter sign-ups.
CREATE TABLE submissions (
    id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    type              ENUM('contact','order','newsletter') NOT NULL,
    name              VARCHAR(150) NULL,
    email             VARCHAR(190) NOT NULL,
    phone             VARCHAR(40)  NULL,
    institution       VARCHAR(255) NULL,
    address           TEXT NULL,
    subscription_type VARCHAR(60)  NULL,
    copies            SMALLINT UNSIGNED NULL,
    subject           VARCHAR(200) NULL,
    message           TEXT NULL,
    status            ENUM('new','read','archived') NOT NULL DEFAULT 'new',
    ip_address        VARCHAR(45)  NULL,
    created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_submissions_type_status (type, status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
