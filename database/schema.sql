CREATE DATABASE IF NOT EXISTS safezone_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE safezone_db;

CREATE TABLE IF NOT EXISTS users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(191) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    province_id VARCHAR(10) DEFAULT NULL,
    province_name VARCHAR(100) DEFAULT NULL,
    regency_id VARCHAR(10) DEFAULT NULL,
    regency_name VARCHAR(100) DEFAULT NULL,
    district_id VARCHAR(10) DEFAULT NULL,
    district_name VARCHAR(100) DEFAULT NULL,
    village_id VARCHAR(20) DEFAULT NULL,
    village_name VARCHAR(100) DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS categories (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    slug VARCHAR(100) NOT NULL UNIQUE,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS reports (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    category_id BIGINT UNSIGNED NOT NULL,
    title VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    photo_path VARCHAR(255) DEFAULT NULL,
    latitude DECIMAL(10, 7) NOT NULL,
    longitude DECIMAL(10, 7) NOT NULL,
    location_label VARCHAR(255) DEFAULT NULL,
    province VARCHAR(100) DEFAULT NULL,
    regency VARCHAR(100) DEFAULT NULL,
    district VARCHAR(100) DEFAULT NULL,
    village VARCHAR(100) DEFAULT NULL,
    administrative_label VARCHAR(255) DEFAULT NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'pending_verification',
    rejection_reason TEXT DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_reports_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_reports_category
        FOREIGN KEY (category_id) REFERENCES categories (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    INDEX idx_reports_status_created (status, created_at),
    INDEX idx_reports_location (latitude, longitude)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS report_status_history (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    report_id BIGINT UNSIGNED NOT NULL,
    changed_by BIGINT UNSIGNED DEFAULT NULL,
    old_status VARCHAR(30) DEFAULT NULL,
    new_status VARCHAR(30) NOT NULL,
    note TEXT DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_status_history_report
        FOREIGN KEY (report_id) REFERENCES reports (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_status_history_user
        FOREIGN KEY (changed_by) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    INDEX idx_status_history_report_created (report_id, created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS report_comments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    report_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    body TEXT NOT NULL,
    photo_path VARCHAR(255) DEFAULT NULL,
    status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    moderated_by BIGINT UNSIGNED DEFAULT NULL,
    moderated_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_report_comments_report
        FOREIGN KEY (report_id) REFERENCES reports (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_report_comments_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_report_comments_moderator
        FOREIGN KEY (moderated_by) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    INDEX idx_report_comments_report_status_created (report_id, status, created_at),
    INDEX idx_report_comments_status_created (status, created_at)
) ENGINE=InnoDB;

INSERT IGNORE INTO categories (name, slug) VALUES
    ('Jalan rusak', 'jalan-rusak'),
    ('Banjir', 'banjir'),
    ('Sampah', 'sampah'),
    ('Drainase', 'drainase'),
    ('Lampu jalan', 'lampu-jalan'),
    ('Pohon tumbang', 'pohon-tumbang'),
    ('Fasilitas umum lainnya', 'fasilitas-umum-lainnya');
