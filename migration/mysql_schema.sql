-- ============================================
-- MySQL Schema for MPC1 Application
-- Migration from SQLite to MySQL
-- Created: 2026-02-28
-- ============================================

-- Set character set and collation
SET NAMES utf8mb4;
SET CHARACTER SET utf8mb4;

-- ============================================
-- DATABASE CREATION (Optional - run separately if needed)
-- ============================================
-- CREATE DATABASE IF NOT EXISTS mpc1_db 
--   CHARACTER SET utf8mb4 
--   COLLATE utf8mb4_unicode_ci;
-- USE mpc1_db;

-- ============================================
-- TABLE: articles
-- ============================================
CREATE TABLE IF NOT EXISTS articles (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(500) NOT NULL,
    content LONGTEXT,
    hashtags VARCHAR(500),
    date_add DATETIME DEFAULT CURRENT_TIMESTAMP,
    date_update DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    is_publish TINYINT(1) NOT NULL DEFAULT 0,
    allow_comments TINYINT(1) NOT NULL DEFAULT 0,
    views INT UNSIGNED NOT NULL DEFAULT 0,
    slug VARCHAR(500),
    reference_for TEXT,
    token VARCHAR(100),
    byte_size INT UNSIGNED NOT NULL DEFAULT 0,
    is_replicated TINYINT(1) NOT NULL DEFAULT 0,
    replicated_at DATETIME,
    related TEXT COMMENT 'Comma-separated article IDs: 123,456,789',
    
    INDEX idx_title (title(255)),
    INDEX idx_slug (slug(255)),
    INDEX idx_token (token),
    INDEX idx_is_publish (is_publish),
    INDEX idx_date_add (date_add),
    INDEX idx_hashtags (hashtags(255)),
    INDEX idx_is_replicated (is_replicated)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: hashtags
-- ============================================
CREATE TABLE IF NOT EXISTS hashtags (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    hashtag VARCHAR(255) NOT NULL UNIQUE,
    num_article INT UNSIGNED DEFAULT 0,
    num_search INT UNSIGNED DEFAULT 0,
    is_allow TINYINT(1) NOT NULL DEFAULT 1,
    
    INDEX idx_hashtag (hashtag),
    INDEX idx_is_allow (is_allow)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: empty_title
-- ============================================
CREATE TABLE IF NOT EXISTS empty_title (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(500) NOT NULL UNIQUE,
    
    INDEX idx_title (title(255))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: articles_group
-- ============================================
CREATE TABLE IF NOT EXISTS articles_group (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    article_id INT UNSIGNED NOT NULL,
    group_name VARCHAR(255) NOT NULL UNIQUE,
    sequence INT UNSIGNED NOT NULL,
    
    FOREIGN KEY (article_id) REFERENCES articles(id) ON DELETE CASCADE,
    INDEX idx_article_id (article_id),
    INDEX idx_group_name (group_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: comments
-- ============================================
CREATE TABLE IF NOT EXISTS comments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    article_id INT UNSIGNED NOT NULL,
    parent_id INT UNSIGNED DEFAULT NULL,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    is_approved TINYINT(1) NOT NULL DEFAULT 0,
    date_add DATETIME DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (article_id) REFERENCES articles(id) ON DELETE CASCADE,
    FOREIGN KEY (parent_id) REFERENCES comments(id) ON DELETE CASCADE,
    INDEX idx_article_id (article_id),
    INDEX idx_parent_id (parent_id),
    INDEX idx_is_approved (is_approved)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: article_visit_log (LOG KUNJUNGAN HARIAN — statistik tren per-hari)
-- ============================================
CREATE TABLE IF NOT EXISTS article_visit_log (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    article_id INT UNSIGNED NOT NULL,
    visit_date DATE NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (article_id) REFERENCES articles(id) ON DELETE CASCADE,
    INDEX idx_visit_log_date (visit_date),
    INDEX idx_visit_log_article (article_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: article_action_log (LOG AKSI ARTIKEL — copy markdown / unduh PDF / unduh markdown)
-- 1 insert per aksi; agregasi per artikel dihitung saat panel statistik dibuka
-- ============================================
CREATE TABLE IF NOT EXISTS article_action_log (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    article_id INT UNSIGNED NOT NULL,
    action VARCHAR(20) NOT NULL,
    action_date DATE NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (article_id) REFERENCES articles(id) ON DELETE CASCADE,
    INDEX idx_action_log_article (article_id, action),
    INDEX idx_action_log_date (action_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: article_votes (VOTING PEMBACA — 'benar' / 'meragukan' / 'salah_total',
-- 1 vote per user per artikel, WAJIB sesi login; user_id TANPA FK karena users
-- ada di database terpisah /users.db)
-- ============================================
CREATE TABLE IF NOT EXISTS article_votes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    article_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    vote VARCHAR(20) NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (article_id) REFERENCES articles(id) ON DELETE CASCADE,
    UNIQUE KEY uk_article_user (article_id, user_id),
    INDEX idx_votes_article (article_id),
    INDEX idx_votes_vote (vote)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: commenter_deletion_stats (PENANDAAN EMAIL KOMENTATOR —
-- jumlah komentar yang telah dihapus per email; 1 kenaikan per komentar terhapus)
-- ============================================
CREATE TABLE IF NOT EXISTS commenter_deletion_stats (
    email VARCHAR(255) PRIMARY KEY,
    deleted_count INT UNSIGNED NOT NULL DEFAULT 0,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: users
-- ============================================
CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    email VARCHAR(255),
    roles INT UNSIGNED DEFAULT 0,
    date_add DATETIME DEFAULT CURRENT_TIMESTAMP,
    date_update DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_email (email),
    INDEX idx_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: online_users
-- ============================================
CREATE TABLE IF NOT EXISTS online_users (
    session_id VARCHAR(255) PRIMARY KEY,
    user_id INT UNSIGNED,
    last_activity DATETIME DEFAULT CURRENT_TIMESTAMP,
    ip_address VARCHAR(45),
    
    INDEX idx_user_id (user_id),
    INDEX idx_last_activity (last_activity)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: owners
-- ============================================
CREATE TABLE IF NOT EXISTS owners (
    idowner INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    iduser INT UNSIGNED NOT NULL,
    idarticle INT UNSIGNED NOT NULL,
    date_add DATETIME DEFAULT CURRENT_TIMESTAMP,
    
    UNIQUE KEY unique_owner (iduser, idarticle),
    INDEX idx_iduser (iduser),
    INDEX idx_idarticle (idarticle)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: login_tokens
-- ============================================
CREATE TABLE IF NOT EXISTS login_tokens (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    token CHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    used TINYINT(1) DEFAULT 0,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_token (token),
    INDEX idx_expires (expires_at),
    INDEX idx_user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- NOTES:
-- ============================================
-- 1. INTEGER -> INT UNSIGNED (for better MySQL optimization)
-- 2. TEXT -> VARCHAR with appropriate length or TEXT/LONGTEXT
-- 3. AUTOINCREMENT -> AUTO_INCREMENT
-- 4. datetime('now', 'localtime') -> CURRENT_TIMESTAMP
-- 5. Added proper indexes for performance
-- 6. Added ENGINE=InnoDB for foreign key support
-- 7. Added utf8mb4 for emoji and international character support
-- ============================================
